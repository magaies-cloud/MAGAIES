/* Bundled 9 screen scripts for 2G speed */

/* === js/screens/purchase-j1.js === */
// Real-time synchronization of local and foreign adjustments
        window.syncFc = function(name) {
            let localId = '';
            let fcId = '';
            if (name === 'transport') { localId = 't-transport'; fcId = 't-transport-fc'; }
            else if (name === 'labor') { localId = 't-labor'; fcId = 't-labor-fc'; }
            else if (name === 'additions') { localId = 't-additions-loc'; fcId = 't-additions-fc'; }
            else if (name === 'tax') { localId = 't-tax-loc'; fcId = 't-tax-fc'; }
            else if (name === 'discount') { localId = 't-discount-loc'; fcId = 't-discount-fc'; }

            if (!localId || !fcId) return;

            const rateInput = document.getElementById('hdr-exchange-rate');
            let rate = rateInput ? (parseFloat(rateInput.value) || 1) : 1;
            const curEl = document.getElementById('hdr-currency');
            const isBaseSDG = !curEl || curEl.value === 'SDG';

            // If invoice is in SDG, the rate input is locked to 1. Fetch real USD rate for the foreign column.
            if (isBaseSDG && rate === 1) {
                try {
                    const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                    if (cfg.rateUSD) rate = parseFloat(cfg.rateUSD) || 1;
                } catch(e) {}
            }

            const localEl = document.getElementById(localId);
            const fcEl = document.getElementById(fcId);
            
            if (localEl && fcEl) {
                const pNum = typeof window.parseNum === 'function' ? window.parseNum : function(v) { return parseFloat(v.toString().replace(/,/g, '')) || 0; };
                const fNum = typeof window.fmtNum === 'function' ? window.fmtNum : function(v) { return v % 1 === 0 ? v : parseFloat(v.toFixed(4)); };
                
                const col1Val = pNum(localEl.value);
                const col2Val = isBaseSDG ? (rate > 0 ? col1Val / rate : 0) : (col1Val * rate);
                
                fcEl.value = fNum(col2Val);
                if (typeof window.recalcAll === 'function') window.recalcAll();
            }
        };

        window.syncLocal = function(name) {
            let localId = '';
            let fcId = '';
            if (name === 'transport') { localId = 't-transport'; fcId = 't-transport-fc'; }
            else if (name === 'labor') { localId = 't-labor'; fcId = 't-labor-fc'; }
            else if (name === 'additions') { localId = 't-additions-loc'; fcId = 't-additions-fc'; }
            else if (name === 'tax') { localId = 't-tax-loc'; fcId = 't-tax-fc'; }
            else if (name === 'discount') { localId = 't-discount-loc'; fcId = 't-discount-fc'; }

            if (!localId || !fcId) return;

            const rateInput = document.getElementById('hdr-exchange-rate');
            let rate = rateInput ? (parseFloat(rateInput.value) || 1) : 1;
            const curEl = document.getElementById('hdr-currency');
            const isBaseSDG = !curEl || curEl.value === 'SDG';

            // If invoice is in SDG, the rate input is locked to 1. Fetch real USD rate for the foreign column.
            if (isBaseSDG && rate === 1) {
                try {
                    const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                    if (cfg.rateUSD) rate = parseFloat(cfg.rateUSD) || 1;
                } catch(e) {}
            }

            const localEl = document.getElementById(localId);
            const fcEl = document.getElementById(fcId);
            
            if (localEl && fcEl) {
                const pNum = typeof window.parseNum === 'function' ? window.parseNum : function(v) { return parseFloat(v.toString().replace(/,/g, '')) || 0; };
                const fNum = typeof window.fmtNum === 'function' ? window.fmtNum : function(v) { return v % 1 === 0 ? v : parseFloat(v.toFixed(4)); };
                
                const col2Val = pNum(fcEl.value);
                const col1Val = isBaseSDG ? (col2Val * rate) : (rate > 0 ? col2Val / rate : 0);
                
                localEl.value = fNum(col1Val);
                if (typeof window.recalcAll === 'function') window.recalcAll();
            }
        };

        // Purchase Hub Logic
        let currentPurchaseView = 'hub';

        function handleCurrencyChange(val) {
            const rateInput = document.getElementById('hdr-exchange-rate');
            const curSelect = document.getElementById('hdr-currency');
            const prevCurrency = curSelect ? (curSelect.dataset.prevVal || 'SDG') : 'SDG';
            if (curSelect) curSelect.dataset.prevVal = val;
            
            if (!rateInput) return;
            
            // Always enable editing for all currencies (including SDG)
            rateInput.disabled = false;

            // When switching to USD, delete / clear previous SDG prices from existing rows
            if (val === 'USD' && prevCurrency !== 'USD') {
                if (typeof rows !== 'undefined' && Array.isArray(rows)) {
                    rows.forEach(r => {
                        r.price = '';
                        r.fcPrice = '';
                    });
                }
            }
            
            // If current rate is already valid and > 1, and we are switching between SDG and USD, keep it!
            const currentVal = parseFloat(rateInput.value) || 0;
            if (currentVal > 1 && currentVal !== 3000 && rateInput.dataset.userEdited === '1' && (val === 'SDG' || val === 'USD') && (prevCurrency === 'SDG' || prevCurrency === 'USD')) {
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                return;
            }

            // For SDG, show USD exchange rate (e.g. 3000)
            const targetCurr = (val === 'SDG' ? 'USD' : val);
            
            // Step 1: Try to get rate from local settings function
            let rate = 0;
            if (window.getExchangeRateForCurrency) {
                rate = window.getExchangeRateForCurrency(targetCurr);
            }
            
            if (rate > 0) {
                rateInput.value = rate;
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                return;
            }
            
            // Step 2: Try to read directly from localStorage settings (any mode)
            try {
                const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                if (targetCurr === 'USD' && cfg.rateUSD) { rateInput.value = cfg.rateUSD; if (typeof renderGrid === 'function') renderGrid(); if (typeof recalcAll === 'function') recalcAll(); return; }
                if (targetCurr === 'SAR' && cfg.rateSAR) { rateInput.value = cfg.rateSAR; if (typeof renderGrid === 'function') renderGrid(); if (typeof recalcAll === 'function') recalcAll(); return; }
                if (targetCurr === 'AED' && cfg.rateAED) { rateInput.value = cfg.rateAED; if (typeof renderGrid === 'function') renderGrid(); if (typeof recalcAll === 'function') recalcAll(); return; }
                const dedicatedUsd = parseFloat(localStorage.getItem('erp_rate_usd'));
                if (targetCurr === 'USD' && dedicatedUsd > 0) { rateInput.value = dedicatedUsd; if (typeof renderGrid === 'function') renderGrid(); if (typeof recalcAll === 'function') recalcAll(); return; }
            } catch(e) {}
            
            // Step 3: Use server-injected SYSTEM_USD_RATE immediately without network roundtrip if available
            if (window.SYSTEM_USD_RATE && parseFloat(window.SYSTEM_USD_RATE) > 0) {
                const usdRate = parseFloat(window.SYSTEM_USD_RATE);
                window._cachedGlobalRate = usdRate;
                let finalRate = usdRate;
                if (targetCurr === 'SAR') finalRate = parseFloat((usdRate / 3.75).toFixed(4));
                if (targetCurr === 'AED') finalRate = parseFloat((usdRate / 3.67).toFixed(4));
                if (targetCurr === 'EGP') finalRate = parseFloat((usdRate / 50.0).toFixed(4));
                rateInput.value = finalRate;
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                return;
            }
            rateInput.placeholder = '⏳ جاري التحميل...';
            
            fetch('api_index.php/exchange-rate')
                .then(r => r.json())
                .then(data => {
                    if (data && data.rate) {
                        const usdRate = parseFloat(data.rate);
                        if (usdRate > 0) {
                            window._cachedGlobalRate = usdRate;
                            let finalRate = usdRate;
                            if (targetCurr === 'SAR') finalRate = parseFloat((usdRate / 3.75).toFixed(4));
                            if (targetCurr === 'AED') finalRate = parseFloat((usdRate / 3.67).toFixed(4));
                            if (targetCurr === 'EGP') finalRate = parseFloat((usdRate / 50.0).toFixed(4));
                            
                            rateInput.value = finalRate;
                            if (typeof renderGrid === 'function') renderGrid();
                            if (typeof recalcAll === 'function') recalcAll();
                            return;
                        }
                    }
                    if (!rateInput.value || parseFloat(rateInput.value) <= 0) {
                        rateInput.value = window.SYSTEM_USD_RATE || 5999;
                    }
                    if (typeof renderGrid === 'function') renderGrid();
                    if (typeof recalcAll === 'function') recalcAll();
                })
                .catch(() => {
                    if (!rateInput.value || parseFloat(rateInput.value) <= 0) {
                        rateInput.value = window.SYSTEM_USD_RATE || 5999;
                    }
                    if (typeof renderGrid === 'function') renderGrid();
                    if (typeof recalcAll === 'function') recalcAll();
                });
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadHubTransactions();
            const curEl = document.getElementById('hdr-currency');
            if (curEl && typeof handleCurrencyChange === 'function') {
                handleCurrencyChange(curEl.value || 'SDG');
            }
        });

        if (window.APP_READY) {
            loadHubTransactions();
        } else {
            document.addEventListener('DBReady', () => {
                loadHubTransactions();
            });
        }

        window.addEventListener('storage', (ev) => {
            if (!ev.key || ev.key.includes('erp_purchase_invoices_v1')) {
                loadHubTransactions();
            }
        });


        function showPurchaseHub() {
            document.getElementById('purchase-editor-view').style.display = 'none';
            document.getElementById('purchase-hub-view').style.display = 'flex';
            currentPurchaseView = 'hub';
            document.body.classList.remove('proforma-mode');
            loadHubTransactions();
            
            const pageTitleEl = document.querySelector('.header-page-title');
            if (pageTitleEl && window.originalPageTitleHTML) {
                pageTitleEl.innerHTML = window.originalPageTitleHTML;
            }
            
            const backBtn = document.querySelector('button[title="رجوع"]');
            if (backBtn) {
                backBtn.onclick = function() { 
                    if (document.referrer && document.referrer.indexOf('general-ledger.php') !== -1) { 
                        history.back(); 
                    } else { 
                        window.location.href = 'magaiees_unified_dashboard.php'; 
                    } 
                };
                backBtn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><polyline points="12 19 5 12 12 5"></polyline></svg>';
            }
        }

        function openPurchaseEditor(type = 'direct', isEdit = false) {
            document.getElementById('purchase-hub-view').style.display = 'none';
            document.getElementById('purchase-editor-view').style.display = 'flex';
            currentPurchaseView = 'editor';
            
            const pageTitleEl = document.querySelector('.header-page-title');
            if (pageTitleEl) {
                if (!window.originalPageTitleHTML) {
                    window.originalPageTitleHTML = pageTitleEl.innerHTML;
                }
                let badge = document.getElementById('current-sale-type-badge');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.id = 'current-sale-type-badge';
                    badge.style.background = 'rgba(132, 204, 22, 0.15)';
                    badge.style.border = '1px solid rgba(132, 204, 22, 0.3)';
                    badge.style.padding = '4px 12px';
                    badge.style.borderRadius = '20px';
                    badge.style.fontSize = '0.9rem';
                    badge.style.color = '#bef264';
                    badge.style.boxShadow = '0 0 10px rgba(132, 204, 22, 0.2)';
                    badge.style.marginLeft = '10px';
                    badge.style.marginRight = '10px';
                    badge.style.display = 'none';
                }
            }
            
            const backBtn = document.querySelector('button[title="رجوع"]');
            if (backBtn) {
                backBtn.onclick = function() { showPurchaseHub(); };
                backBtn.innerHTML = '<span style="font-weight:bold; font-size:0.8rem; padding: 0 4px;">العودة للقائمة</span>';
                backBtn.style.width = 'auto';
                backBtn.style.padding = '0 10px';
            }

            if (type === 'proforma') {
                document.body.classList.add('proforma-mode');
            } else {
                document.body.classList.remove('proforma-mode');
            }
            
            setSaleType(type);
            
            if (!isEdit) {
                if (typeof onSuccessNewInvoice === 'function') {
                    onSuccessNewInvoice(false);
                }
                if (!window.__mdInteractiveGuideActive) {
                    setTimeout(() => {
                        const firstInp = document.getElementById('hdr-customer-search') || document.getElementById('quick-item-search');
                        if (firstInp) {
                            try { firstInp.focus(); } catch (_e) {}
                        }
                    }, 60);
                }
            }
            
            window.dispatchEvent(new Event('resize'));
            // Guaranteed post-paint lifecycle sync once #purchase-editor-view transitions from display:none -> display:flex
            const _syncEditorAfterShow = () => {
                if (typeof window.normalizePurchaseTfootLayout === 'function') window.normalizePurchaseTfootLayout();
                if (typeof window.applyGridSettings === 'function') window.applyGridSettings();
                if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
                if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
                if (typeof window.recalcAll === 'function') window.recalcAll();
                if (typeof window.formatGrandTotalsDualSdgUsd === 'function') window.formatGrandTotalsDualSdgUsd();
                if (typeof window.alignGrandTotalUnderTotalColumn === 'function') window.alignGrandTotalUnderTotalColumn();
            };
            requestAnimationFrame(() => requestAnimationFrame(_syncEditorAfterShow));
            setTimeout(_syncEditorAfterShow, 120);
            setTimeout(_syncEditorAfterShow, 360);
        }

        // ═══════════════════════════════════════
        // ═══════════════════════════════════════
        //  HUB TRANSACTIONS — Enhanced with Pagination + Dynamic Dual Filters
        // ═══════════════════════════════════════
        let hubCurrentPage = 1;
        const HUB_PAGE_SIZE = 50;
        let hubFilteredInvoices = [];
        let hubTimePeriod = 'all';

        function updateHubFilterValueUI() {
            const filterType = document.getElementById('hub-filter-type').value;
            const container = document.getElementById('hub-filter-value-container');
            if (!container) return;

            container.innerHTML = '';

            const elementWidth = '220px';

            if (filterType === 'all' || filterType === 'invoiceNo') {
                const input = document.createElement('input');
                input.type = 'text';
                input.id = 'hub-filter-value';
                input.className = 'v-input ctrl-input';
                input.style.width = elementWidth;
                input.placeholder = filterType === 'all' ? 'بحث عام...' : 'أدخل رقم الفاتورة...';
                input.oninput = filterHubTransactions;
                container.appendChild(input);
            } else if (filterType === 'warehouse') {
                const select = document.createElement('select');
                select.id = 'hub-filter-value';
                select.className = 'v-input ctrl-input';
                select.style.width = elementWidth;
                select.style.cursor = 'pointer';
                select.onchange = filterHubTransactions;

                let warehouses = [];
                try { warehouses = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || []; } catch(e) {}
                
                let html = '<option value="">كل المخازن</option>';
                html += '<option value="PENDING_RECEIPT">⏳ قيد الاستلام</option>';
                warehouses.forEach(w => {
                    html += `<option value="${w.id}">📦 ${w.name}</option>`;
                });
                select.innerHTML = html;
                container.appendChild(select);
            } else if (filterType === 'status') {
                const select = document.createElement('select');
                select.id = 'hub-filter-value';
                select.className = 'v-input ctrl-input';
                select.style.width = elementWidth;
                select.style.cursor = 'pointer';
                select.onchange = filterHubTransactions;

                select.innerHTML = `
                    <option value="">كل الحالات</option>
                    <option value="posted">🔒 مرحلة</option>
                    <option value="confirmed">⏳ مؤكدة</option>
                    <option value="draft">📝 مسودة</option>
                `;
                container.appendChild(select);
            } else if (filterType === 'supplier') {
                const select = document.createElement('select');
                select.id = 'hub-filter-value';
                select.className = 'v-input ctrl-input';
                select.style.width = elementWidth;
                select.style.cursor = 'pointer';
                select.onchange = filterHubTransactions;

                let suppliers = [];
                try { suppliers = JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []; } catch(e) {}
                
                let html = '<option value="">كل الموردين</option>';
                suppliers.forEach(s => {
                    if (!s.deleted) html += `<option value="${s.id}">👤 ${s.name}</option>`;
                });
                select.innerHTML = html;
                container.appendChild(select);
            } else if (filterType === 'item') {
                const select = document.createElement('select');
                select.id = 'hub-filter-value';
                select.className = 'v-input ctrl-input';
                select.style.width = elementWidth;
                select.style.cursor = 'pointer';
                select.onchange = filterHubTransactions;

                let items = [];
                try { items = JSON.parse(localStorage.getItem('erp_items_v1')) || []; } catch(e) {}
                
                let html = '<option value="">كل الأصناف</option>';
                items.forEach(i => {
                    if (!i.deleted) html += `<option value="${i.id}">🏷️ ${i.name}</option>`;
                });
                select.innerHTML = html;
                container.appendChild(select);
            } else if (filterType === 'date') {
                const input = document.createElement('input');
                input.type = 'date';
                input.id = 'hub-filter-value';
                input.className = 'v-input ctrl-input';
                input.style.width = elementWidth;
                input.onchange = filterHubTransactions;
                container.appendChild(input);
            }
        }

        if (typeof window.fmtNum !== 'function') {
            window.fmtNum = function(val) {
                const n = parseFloat(val) || 0;
                return n.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            };
        }

        function loadHubTransactions() {
            const tbody = document.getElementById('hub-transactions-body');
            const emptyState = document.getElementById('hub-empty-state');
            if (!tbody) return;
            
            const savedData = localStorage.getItem('erp_purchase_invoices_v1');
            let invoices = [];
            if (savedData) {
                try { 
                    let parsed = typeof savedData === 'string' ? JSON.parse(savedData) : savedData; 
                    if (Array.isArray(parsed)) {
                        invoices = parsed.filter(inv => inv && !inv.deleted && !inv.isGRN && !inv.isReturn);
                    }
                } catch(e) { invoices = []; }
            }
            
            invoices = [...invoices];
            
            // Apply time period filter
            if (hubTimePeriod !== 'all') {
                const now = new Date();
                const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                invoices = invoices.filter(inv => {
                    const invDate = new Date(inv.timestamp || inv.date);
                    if (isNaN(invDate.getTime())) return false;
                    if (hubTimePeriod === 'today') return invDate >= todayStart;
                    if (hubTimePeriod === 'week') {
                        const weekStart = new Date(todayStart);
                        weekStart.setDate(weekStart.getDate() - 7);
                        return invDate >= weekStart;
                    }
                    if (hubTimePeriod === 'month') {
                        const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
                        return invDate >= monthStart;
                    }
                    return true;
                });
            }

            // Load lookup data
            window._hubSuppCache = window._hubSuppCache || { raw: null, obj: [] };
            let suppliers = window._hubSuppCache.obj;
            let rawSupps = localStorage.getItem('erp_suppliers_v1');
            if (rawSupps !== null && window._hubSuppCache.raw !== rawSupps) {
                try { suppliers = typeof rawSupps === 'string' ? JSON.parse(rawSupps) : rawSupps; } catch(e) { suppliers = []; }
                window._hubSuppCache.raw = rawSupps;
                window._hubSuppCache.obj = suppliers || [];
            }
            function getSupplierName(id) { const s = suppliers.find(x => String(x.id) === String(id)); return s ? s.name : id; }

            window._hubWhCache = window._hubWhCache || { raw: null, obj: [] };
            let warehouses = window._hubWhCache.obj;
            let rawWh = localStorage.getItem('erp_warehouses_v1');
            if (rawWh !== null && window._hubWhCache.raw !== rawWh) {
                try { warehouses = typeof rawWh === 'string' ? JSON.parse(rawWh) : rawWh; } catch(e) { warehouses = []; }
                window._hubWhCache.raw = rawWh;
                window._hubWhCache.obj = warehouses || [];
            }
            function getWarehouseName(id) {
                if (id === 'PENDING_RECEIPT' || !id) return '<span style="color: #f97316; font-weight: 700;">قيد الاستلام</span>';
                const w = warehouses.find(x => x.id === id); return w ? w.name : id;
            }

            let items = [];
            try { let rawItems = localStorage.getItem('erp_items_v1'); if (typeof rawItems === 'string') items = JSON.parse(rawItems) || []; } catch(e) {}
            function getItemName(id) { const item = items.find(x => x.id === id); return item ? item.name : id || 'صنف غير معروف'; }

            if (!invoices || invoices.length === 0) {
                tbody.innerHTML = '';
                emptyState.style.display = 'flex';
                updateHubSummary([], 0, 0);
                updateHubPagination(0);
                return;
            }

            // Apply search/filter options
            const filterType = document.getElementById('hub-filter-type')?.value || 'all';
            const filterVal = document.getElementById('hub-filter-value')?.value || '';

            if (filterVal) {
                const normHubAr = (s) => String(s || '').toLowerCase()
                    .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
                    .replace(/[أإآٱ]/g, 'ا')
                    .replace(/ة/g, 'ه')
                    .replace(/[ىئ]/g, 'ي')
                    .replace(/ؤ/g, 'و')
                    .trim();
                if (filterType === 'all') {
                    const query = normHubAr(filterVal);
                    invoices = invoices.filter(inv => {
                        const itemNames = Array.isArray(inv.items) ? inv.items.map(r => r.itemName || r.name || getItemName(r.itemId)).join(' ') : '';
                        const text = normHubAr([inv.invoiceNo, inv.supplierName, getSupplierName(inv.customer || inv.customerId), itemNames, inv.notes, inv.date].join(' '));
                        return text.includes(query);
                    });
                } else if (filterType === 'invoiceNo') {
                    const query = normHubAr(filterVal);
                    invoices = invoices.filter(inv => normHubAr(inv.invoiceNo).includes(query));
                } else if (filterType === 'status') {
                    invoices = invoices.filter(inv => (inv.status || 'confirmed') === filterVal);
                } else if (filterType === 'warehouse') {
                    invoices = invoices.filter(inv => {
                        if (filterVal === 'PENDING_RECEIPT') {
                            return !inv.warehouse || inv.warehouse === 'PENDING_RECEIPT';
                        }
                        return inv.warehouse === filterVal;
                    });
                } else if (filterType === 'supplier') {
                    invoices = invoices.filter(inv => String(inv.customer || inv.customerId || inv.supplierId) === filterVal);
                } else if (filterType === 'item') {
                    invoices = invoices.filter(inv => {
                        const itemsList = inv.items || [];
                        return itemsList.some(row => String(row.itemId) === filterVal);
                    });
                } else if (filterType === 'date') {
                    invoices = invoices.filter(inv => {
                        const invDate = inv.date || '';
                        return invDate.includes(filterVal);
                    });
                }
            }

            emptyState.style.display = 'none';
            
            // Sort by date descending
            invoices.sort((a,b) => {
                const dateA = new Date(a.timestamp || a.date || 0).getTime();
                const dateB = new Date(b.timestamp || b.date || 0).getTime();
                return (isNaN(dateB) ? 0 : dateB) - (isNaN(dateA) ? 0 : dateA);
            });

            hubFilteredInvoices = invoices;

            // Calculate summary
            const postedCount = invoices.filter(i => i.status === 'posted').length;
            const pendingCount = invoices.filter(i => i.status === 'confirmed').length;
            updateHubSummary(invoices, postedCount, pendingCount);

            // Pagination
            const totalPages = Math.ceil(invoices.length / HUB_PAGE_SIZE);
            if (hubCurrentPage > totalPages) hubCurrentPage = totalPages || 1;
            const startIdx = (hubCurrentPage - 1) * HUB_PAGE_SIZE;
            const pageInvoices = invoices.slice(startIdx, startIdx + HUB_PAGE_SIZE);
            
            updateHubPagination(totalPages);

            // Render rows
            tbody.innerHTML = '';
            const fragment = document.createDocumentFragment();
            pageInvoices.forEach(inv => {
                const tr = document.createElement('tr');
                
                let itemText = 'بدون أصناف';
                const lines = inv.items || [];
                if (lines.length === 1) {
                    itemText = lines[0].itemName || lines[0].name || getItemName(lines[0].itemId);
                } else if (lines.length > 1) {
                    itemText = lines.length + ' أصناف';
                }

                // Status badge
                let statusBadge = '';
                const st = inv.status || 'confirmed';
                const recSt = inv.receiptStatus || '';
                const isProforma = inv.saleType === 'proforma' || String(inv.invoiceNo || '').startsWith('PF');
                if (isProforma) {
                    statusBadge = '<span style="background:rgba(168,85,247,0.18); color:#d8b4fe; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:700; border:1px solid rgba(168,85,247,0.4);">📋 مبدئية</span>';
                } else if (st === 'received' || recSt === 'received') {
                    statusBadge = '<span style="background:rgba(16,185,129,0.2); color:#34d399; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:800; border:1px solid rgba(16,185,129,0.45);">✅ مستلمة بالكامل</span>';
                } else if (st === 'partial_received' || recSt === 'partial_received' || recSt === 'partially_received') {
                    statusBadge = '<span style="background:rgba(56,189,248,0.18); color:#38bdf8; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:800; border:1px solid rgba(56,189,248,0.45);">📦 مستلمة جزئياً</span>';
                } else if (st === 'posted') {
                    statusBadge = '<span style="background:rgba(16,185,129,0.15); color:#34d399; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:700; border:1px solid rgba(16,185,129,0.3);">🔒 مرحلة</span>';
                } else if (st === 'confirmed') {
                    statusBadge = '<span style="background:rgba(251,191,36,0.15); color:#fbbf24; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:700; border:1px solid rgba(251,191,36,0.3);">⏳ مؤكدة</span>';
                } else if (st === 'draft') {
                    statusBadge = '<span style="background:rgba(148,163,184,0.15); color:#94a3b8; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:700; border:1px solid rgba(148,163,184,0.3);">📝 مسودة</span>';
                } else {
                    statusBadge = `<span style="background:rgba(148,163,184,0.15); color:#e2e8f0; padding:3px 10px; border-radius:12px; font-size:0.75rem; font-weight:700;">${st}</span>`;
                }

                const invCurrency = inv.currency || 'SDG';
                const convertBtnHtml = isProforma
                    ? `<button onclick="convertHubProformaToDirect('${inv.invoiceNo}')" style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.45); color:#34d399; border-radius:6px; width:32px; height:32px; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center; justify-content:center;" title="تحويل لفاتورة مشتريات">🔄</button>`
                    : `<button onclick="window.location.href='smart-logistics.php?mode=purchases&inv=${encodeURIComponent(inv.invoiceNo)}'" style="background:rgba(14,165,233,0.15); border:1px solid rgba(56,189,248,0.45); color:#38bdf8; border-radius:6px; width:32px; height:32px; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center; justify-content:center;" title="فتح في بوابة استلام المشتريات الذكية">📥</button>
                       <button onclick="window.location.href='purchase-receipt.php?inv=${encodeURIComponent(inv.invoiceNo)}'" style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.4); color:#34d399; border-radius:6px; width:32px; height:32px; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center; justify-content:center;" title="إصدار إذن استلام مخزني (GRN)">🚛</button>
                       <button onclick="window.location.href='purchase-return.php?inv=${encodeURIComponent(inv.invoiceNo)}'" style="background:rgba(244,63,94,0.12); border:1px solid rgba(244,63,94,0.35); color:#fb7185; border-radius:6px; width:32px; height:32px; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center; justify-content:center;" title="مرتجع مشتريات">↩️</button>`;

                const rawGrand = parseFloat(inv.totals?.grandTotal || inv.grandTotal || 0) || 0;
                const exRate = (typeof window.getHubExchangeRate === 'function' ? window.getHubExchangeRate() : 2650) || 2650;
                const dispGrand = window._hubShowInUsd
                    ? ('$' + (invCurrency === 'USD' ? rawGrand : rawGrand / exRate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
                    : (fmtNum(invCurrency === 'USD' ? rawGrand * exRate : rawGrand) + ' <span class="hub-curr-tag" style="color:#a855f7; font-weight:900;">ج.س</span>');
                const supResolvedName = inv.supplierName || getSupplierName(inv.customer || inv.customerId || inv.supplierId) || 'مورد غير محدد';
                const supResolvedId = inv.customer || inv.customerId || inv.supplierId || '';

                tr.innerHTML = `
                    <td class="hub-col-invno" style="text-align:right; font-weight:900; font-size:1.22rem; font-family:'Outfit','Cairo',sans-serif; color:var(--gold-primary);">${inv.invoiceNo}</td>
                    <td class="hub-col-date" style="text-align:right; font-weight:900; font-size:1.05rem; font-family:'Outfit','Cairo',sans-serif;">${new Date(inv.timestamp || inv.date).toLocaleString('ar-EG-u-nu-latn')}</td>
                    <td class="hub-col-supplier" style="text-align:right; font-weight:900; font-size:1.02rem;">
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                            <span>${supResolvedName}</span>
                            <button type="button" onclick="event.stopPropagation(); window.open('account-statement.php?id=${encodeURIComponent(supResolvedId)}','_blank');" title="كشف حساب المورد (أستاذ)" style="height:26px; padding:0 8px; border-radius:6px; background:linear-gradient(135deg,#0284c7,#0369a1); border:1.5px solid #38bdf8; color:#fff !important; font-size:0.74rem; font-weight:900; cursor:pointer; flex-shrink:0;">📖 أستاذ</button>
                        </div>
                    </td>
                    <td class="hub-col-items" style="text-align:right; font-weight:800;">${itemText}</td>
                    <td class="hub-col-total" style="text-align:center; font-weight:900; font-size:1.18rem; font-family:'Outfit','Cairo',sans-serif; direction:ltr;">
                        <span style="display:inline-flex; align-items:center; gap:6px;">
                            <span class="pur-price-lamp ${rawGrand > 0 ? 'lamp-green' : 'lamp-amber'}" style="width:16px !important; height:16px !important; min-width:16px !important;"></span>
                            <span>${dispGrand}</span>
                        </span>
                    </td>
                    <td style="text-align:center;">${statusBadge}</td>
                    <td class="hub-col-wh" style="text-align:center; font-weight:900;">${getWarehouseName(inv.warehouse)}${inv.grnNo ? `<div style="font-size:0.72rem; color:#10b981; font-weight:900;">GRN: ${inv.grnNo}</div>` : ''}</td>
                    <td style="text-align:center; white-space:nowrap;">
                        ${convertBtnHtml}
                        <button onclick="editHubTransaction('${inv.invoiceNo}')" style="background:rgba(56,189,248,0.16); border:1.5px solid rgba(56,189,248,0.45); color:#38bdf8; border-radius:6px; width:32px; height:32px; cursor:pointer; margin-left:3px; display:inline-flex; align-items:center; justify-content:center;" title="تعديل / عرض">👁️</button>
                        <button onclick="deleteHubTransaction('${inv.invoiceNo}')" style="background:rgba(239,68,68,0.16); border:1.5px solid rgba(239,68,68,0.45); color:#ef4444; border-radius:6px; width:32px; height:32px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center;" title="حذف">🗑️</button>
                    </td>
                `;
                fragment.appendChild(tr);
            });
            tbody.appendChild(fragment);
        }

        function updateHubSummary(invoices, postedCount, pendingCount) {
            let summaryEl = document.getElementById('hub-summary-bar');
            if (!summaryEl) return;
            const total = invoices.length;
            const totalAmount = invoices.reduce((sum, inv) => sum + (parseFloat(inv.totals?.grandTotal || inv.grandTotal) || 0), 0);
            const exRate = (typeof window.getHubExchangeRate === 'function' ? window.getHubExchangeRate() : 2650) || 2650;
            const totalUsd = totalAmount / exRate;
            const currBtnLbl = window._hubShowInUsd ? 'دولار ⇄' : 'جنيه ⇄';
            summaryEl.innerHTML = `
                <span class="hub-sum-cap" style="background:linear-gradient(135deg,#334155,#1e293b); border:2px solid #94a3b8; color:#fff !important; padding:4px 11px; border-radius:9px; display:inline-flex; align-items:center; gap:5px; font-weight:900;">📊 الفواتير: <strong style="color:#fff !important; font-size:1.1rem; font-family:'Outfit';">${total}</strong></span>
                <span class="hub-sum-cap" style="background:linear-gradient(135deg,#059669,#047857); border:2px solid #6ee7b7; color:#fff !important; padding:4px 11px; border-radius:9px; display:inline-flex; align-items:center; gap:5px; font-weight:900;">🔒 المرحلة: <strong style="color:#fff !important; font-size:1.1rem; font-family:'Outfit';">${postedCount}</strong></span>
                <span class="hub-sum-cap" style="background:linear-gradient(135deg,#d97706,#b45309); border:2px solid #fcd34d; color:#fff !important; padding:4px 11px; border-radius:9px; display:inline-flex; align-items:center; gap:5px; font-weight:900;">⏳ الانتظار: <strong style="color:#fff !important; font-size:1.1rem; font-family:'Outfit';">${pendingCount}</strong></span>
                <span class="hub-sum-cap" style="background:linear-gradient(135deg,#e11d48,#be123c); border:2px solid #fda4af; color:#fff !important; padding:4px 12px; border-radius:9px; display:inline-flex; align-items:center; gap:5px; font-weight:900;">💰 الجملة (ج.س): <strong style="color:#fff !important; font-size:1.18rem; font-family:'Outfit';">${fmtNum(totalAmount)}</strong></span>
                <span class="hub-sum-cap" style="background:linear-gradient(135deg,#0284c7,#0369a1); border:2px solid #7dd3fc; color:#fff !important; padding:4px 12px; border-radius:9px; display:inline-flex; align-items:center; gap:5px; font-weight:900;">💵 بالدولار ($): <strong style="color:#fff !important; font-size:1.18rem; font-family:'Outfit';">$${totalUsd.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}</strong></span>
                <button type="button" id="hub-fin-curr-toggle-btn" onclick="window.toggleHubSummaryCurrency && window.toggleHubSummaryCurrency()" style="height:32px; padding:0 12px; border-radius:9px; background:linear-gradient(135deg,#7c3aed,#5b21b6); border:2px solid #c4b5fd; color:#fff !important; font-weight:900; font-size:0.84rem; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">💱 ${currBtnLbl}</button>
            `;
        }

        function updateHubPagination(totalPages) {
            let pagEl = document.getElementById('hub-pagination-bar');
            if (!pagEl) return;
            if (totalPages <= 1) { pagEl.style.display = 'none'; return; }
            pagEl.style.display = 'flex';
            pagEl.innerHTML = `
                <button onclick="hubGoToPage(${hubCurrentPage - 1})" ${hubCurrentPage <= 1 ? 'disabled style="opacity:0.3;"' : ''} style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:6px 14px; border-radius:8px; cursor:pointer; font-family:'Tajawal',sans-serif;">→ السابق</button>
                <span style="color:#94a3b8; font-size:0.9rem;">صفحة <strong style="color:#fff;">${hubCurrentPage}</strong> من <strong style="color:#fff;">${totalPages}</strong></span>
                <button onclick="hubGoToPage(${hubCurrentPage + 1})" ${hubCurrentPage >= totalPages ? 'disabled style="opacity:0.3;"' : ''} style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:6px 14px; border-radius:8px; cursor:pointer; font-family:'Tajawal',sans-serif;">التالي ←</button>
            `;
        }

        function hubGoToPage(page) {
            if (page < 1) return;
            hubCurrentPage = page;
            loadHubTransactions();
        }

        function setHubTimePeriod(period) {
            hubTimePeriod = period;
            hubCurrentPage = 1;
            // Update active button
            document.querySelectorAll('.hub-time-btn').forEach(btn => {
                const isActive = btn.dataset.period === period;
                if (isActive) {
                    btn.style.background = 'rgba(56,189,248,0.15)';
                    btn.style.color = '#38bdf8';
                } else {
                    btn.style.background = 'transparent';
                    btn.style.color = '#94a3b8';
                }
            });
            loadHubTransactions();
        }
        
        function filterHubTransactions() {
            hubCurrentPage = 1;
            loadHubTransactions();
        }

        function editHubTransaction(invNo) {
            openPurchaseEditor('direct', true);
            if(typeof loadInvoiceFromStorage === 'function') {
                setTimeout(() => loadInvoiceFromStorage(invNo), 100);
            }
        }
        
        function deleteHubTransaction(invNo) {
            // Check if invoice is posted — must unpost first
            let invStr = localStorage.getItem('erp_pur_' + invNo);
            let inv = null;
            if (invStr) try { inv = JSON.parse(invStr); } catch(e) {}
            if (!inv) {
                let savedData = localStorage.getItem('erp_purchase_invoices_v1');
                if (savedData) {
                    try {
                        let invoices = JSON.parse(savedData);
                        inv = invoices.find(i => String(i.invoiceNo) === String(invNo) || String(i.id) === String(invNo));
                    } catch(e) {}
                }
            }
            
            if (inv && inv.status === 'posted') {
                showToast('⛔ لا يمكن حذف فاتورة مرحلة — يجب عكس الترحيل أولاً', 'error', 4000);
                return;
            }
            // Check if any GRN warehouse receipt is linked to this invoice
            try {
                const grnList = JSON.parse(localStorage.getItem('erp_grn_v1') || '[]');
                const hasLinkedGrn = Array.isArray(grnList) && grnList.some(g => g && !g.deleted && g.status !== 'cancelled' && (String(g.invoiceNo) === String(invNo) || String(g.refInvoice) === String(invNo)));
                if (hasLinkedGrn) {
                    showToast('⛔ لا يمكن حذف فاتورة مرتبطة بإذن استلام مخزني (GRN) معتمد', 'error', 4000);
                    return;
                }
            } catch (_eg) {}

            if (window._pendingHubDeleteInvNo !== String(invNo)) {
                window._pendingHubDeleteInvNo = String(invNo);
                if (typeof showToast === 'function') {
                    showToast('⚠️ اضغط زر الحذف مرة أخرى خلال 3 ثوانٍ لتأكيد حذف الفاتورة ' + invNo, 'warning', 2800);
                }
                clearTimeout(window._pendingHubDeleteTimer);
                window._pendingHubDeleteTimer = setTimeout(() => { window._pendingHubDeleteInvNo = null; }, 3200);
                return;
            }
            window._pendingHubDeleteInvNo = null;

            // Revert accounting effects if invoice was posted (auto mode)
            if (inv && (inv.status === 'posted' || inv.status === 'confirmed')) {
                if (typeof revertOldInvoiceEffects === 'function') {
                    revertOldInvoiceEffects(invNo);
                }
            }
            
            // Remove individual record
            localStorage.removeItem('erp_pur_' + invNo);
            localStorage.removeItem('erp_draft_' + invNo);

            // Remove from global array
            let savedData = localStorage.getItem('erp_purchase_invoices_v1');
            if (savedData) {
                let invoices = JSON.parse(savedData);
                invoices = invoices.filter(i => i.invoiceNo !== invNo);
                localStorage.setItem('erp_purchase_invoices_v1', JSON.stringify(invoices));
            }
            window._cachedPurchaseInvoicesRaw = null;
            window._cachedPurchaseList = null;
            try {
                if (typeof window.recordPurchaseAuditFingerprint === 'function') {
                    window.recordPurchaseAuditFingerprint('DELETE_INVOICE', invNo);
                }
                if (typeof BroadcastChannel !== 'undefined') {
                    const bc = new BroadcastChannel('magaiees_sync_channel');
                    bc.postMessage({ type: 'purchase_invoice_deleted', module: 'purchase', invoiceNo: invNo, timestamp: Date.now() });
                    bc.close();
                }
            } catch (_ebc) {}
            if (typeof window.pushToCloud === 'function') {
                window.pushToCloud(true).catch(e => console.warn("Delete push failed:", e));
            }
            
            showToast('🗑️ تم حذف الفاتورة وعكس تأثيراتها بنجاح', 'success');
            loadHubTransactions();
        }

        document.addEventListener('DBReady', () => {
            setTimeout(() => {
                const urlParams = new URLSearchParams(window.location.search);
                const actionParam = urlParams.get('action');
                const idParam = urlParams.get('id');
                if (idParam || localStorage.getItem('cfo_order_draft')) {
                    return;
                }
                if (actionParam === 'direct' || actionParam === 'proforma') {
                    openPurchaseEditor(actionParam);
                } else {
                    showPurchaseHub();
                }
            }, 50);
        });

        // Refresh invoice list after cloud sync completes (smart merge may add records)
        window.addEventListener('cloudDataRestored', () => {
            if (currentPurchaseView === 'hub') {
                loadHubTransactions();
            }
        });
;

/* === js/screens/purchase-inline-22.js === */
async function sendInvoiceWA(invoiceNo) {
    try {
        const userId = typeof getWAUserId === 'function' ? getWAUserId() : (window.getWAUserId ? window.getWAUserId() : (localStorage.getItem('erp_wa_user_id') || 'wa_tenant_12'));
        const res = await fetch(`api_index.php?r=wa-tenant&endpoint=status&userId=${userId}`);
        const data = await res.json();
        
        if (data.status !== 'CONNECTED' && data.status !== 'AUTHENTICATED') {
            const wantsToConnect = typeof showWAConnectPrompt === 'function' ? await showWAConnectPrompt() : true;
            if (wantsToConnect) {
                if (typeof openWAModal === 'function') {
                    openWAModal();
                } else if (typeof showToast === 'function') {
                    showToast('⚠️ يرجى الذهاب إلى شاشة الإعدادات لربط الواتساب.', 'warning');
                }
            }
            return;
        }
    } catch (err) {
        if (typeof showToast === 'function') showToast('⚠️ خدمة الواتساب غير متاحة حالياً. تأكد من تشغيل الخادم.', 'warning');
        return;
    }

    let allSales = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
    let inv = allSales.find(i => i.invoiceNo === invoiceNo);
    if (!inv) {
        if (typeof showToast === 'function') showToast('⚠️ لم يتم العثور على الفاتورة المطلوبة', 'warning');
        return;
    }

    let defaultPhone = '';
    let supplierName = inv.supplierName || (typeof getSupplierName === 'function' ? getSupplierName(inv.customer || inv.customerId || inv.supplierId) : '') || 'مورد غير محدد';
    const supplierId = inv.customer || inv.customerId || inv.supplierId;
    if (supplierId && supplierId !== 'walk-in') {
        let suppliers = JSON.parse(localStorage.getItem('erp_suppliers_v1')) || [];
        let sup = suppliers.find(s => String(s.id) === String(supplierId));
        if(sup) {
            defaultPhone = sup.whatsapp || sup.phone || '';
            supplierName = sup.name || supplierName;
        }
    }

    const phone = defaultPhone ? defaultPhone : await new Promise((resolve) => {
        const overlayId = 'wa-phone-prompt-overlay';
        if (document.getElementById(overlayId)) document.getElementById(overlayId).remove();

        window.toggleEditPhone = function() {
            const displayWrap = document.getElementById('wa-phone-display-wrap');
            const inputWrap = document.getElementById('wa-phone-input-wrap');
            if (displayWrap && inputWrap) {
                if (displayWrap.style.display !== 'none') {
                    displayWrap.style.display = 'none';
                    inputWrap.style.display = 'block';
                    const inp = document.getElementById('wa-prompt-input');
                    if (inp) {
                        inp.focus();
                        inp.select();
                    }
                } else {
                    displayWrap.style.display = 'flex';
                    inputWrap.style.display = 'none';
                }
            }
        };
        
        const html = `
        <div id="${overlayId}" style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.8); z-index:999999; display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity 0.3s ease;  ">
            <div style="background:linear-gradient(145deg, rgba(30,41,59,0.9), rgba(15,23,42,0.95)); border:1px solid rgba(37,211,102,0.4); border-radius:24px; padding:35px; width:90%; max-width:450px; text-align:center; transform:translateY(40px) scale(0.9); transition:all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow:0 25px 50px -12px rgba(37,211,102,0.2), inset 0 1px 0 rgba(255,255,255,0.1);">
                
                <div style="width:80px; height:80px; background:linear-gradient(135deg, #25D366, #128C7E); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px auto; color:#fff; box-shadow:0 10px 20px rgba(37,211,102,0.4); border:3px solid rgba(255,255,255,0.2);">
                    <svg viewBox="0 0 24 24" width="45" height="45" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                
                <h3 style="color:#f8fafc; font-size:1.6rem; font-family:'Tajawal',sans-serif; margin-bottom:10px; margin-top:0; font-weight:800;">إرسال الفاتورة عبر واتساب</h3>
                <p style="color:#94a3b8; font-size:0.95rem; margin-bottom:20px; line-height:1.6; font-family:'Tajawal',sans-serif;">يرجى تأكيد إرسال الفاتورة إلى المورد:</p>
                
                <!-- Display card -->
                <div id="wa-phone-display-wrap" style="display: flex; align-items: center; justify-content: space-between; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 15px 20px; margin-bottom: 25px; text-align: right;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">👤 مورد الفاتورة:</span>
                        <span style="font-size: 1.15rem; color: #25d366; font-weight: 800;">${supplierName}</span>
                        <span style="font-size: 0.95rem; color: #38bdf8; font-weight: 700; direction: ltr; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px;">
                            <span>📞</span> <span id="wa-display-phone-text">${defaultPhone || 'لا يوجد رقم مسجل'}</span>
                        </span>
                    </div>
                    <button type="button" onclick="toggleEditPhone()" style="background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); color: #38bdf8; border-radius: 12px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(56, 189, 248, 0.2)'; this.style.transform='scale(1.05)';" onmouseout="this.style.background='rgba(56, 189, 248, 0.1)'; this.style.transform='scale(1)';" title="إرسال لرقم آخر">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- Input container (Hidden by default) -->
                <div id="wa-phone-input-wrap" style="display: none; margin-bottom: 25px; animation: wa-scale-up 0.3s ease-out; text-align: right;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">✏️ إرسال إلى رقم هاتف آخر:</span>
                        <button type="button" onclick="toggleEditPhone()" style="background: transparent; border: none; color: #cbd5e1; font-size: 0.75rem; cursor: pointer; text-decoration: underline; outline: none;">رجوع</button>
                    </div>
                    <div style="position: relative;">
                        <input type="tel" id="wa-prompt-input" placeholder="رقم الهاتف الجديد..." value="${defaultPhone}" oninput="document.getElementById('wa-display-phone-text').textContent = this.value;" style="width:100%; background:rgba(0,0,0,0.4); border:2px solid rgba(255,255,255,0.1); color:#fff; padding:12px 15px; border-radius:12px; font-size:1.15rem; text-align:center; transition:all 0.3s; outline:none; font-family:'Inter',sans-serif;" onfocus="this.style.borderColor='#25d366'; this.style.boxShadow='0 0 12px rgba(37,211,102,0.2)';" onblur="this.style.borderColor='rgba(255,255,255,0.1)'; this.style.boxShadow='none';">
                    </div>
                </div>

                <div style="display:flex; gap:15px; justify-content:center;">
                    <button id="wa-prompt-send" style="background:linear-gradient(135deg, #25d366, #1da851); color:#fff; border:none; padding:12px 30px; border-radius:12px; font-weight:bold; font-size:1.1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.3s; box-shadow:0 4px 15px rgba(37,211,102,0.4); display:flex; align-items:center; gap:8px;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(37,211,102,0.5)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(37,211,102,0.4)';">
                        <span>إرسال</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                    <button id="wa-prompt-cancel" style="background:rgba(255,255,255,0.05); color:#cbd5e1; border:1px solid rgba(255,255,255,0.1); padding:12px 25px; border-radius:12px; font-weight:bold; font-size:1.1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">إلغاء</button>
                </div>
            </div>
        </div>
        `;
        document.body.insertAdjacentHTML('beforeend', html);
        
        const overlay = document.getElementById(overlayId);
        const modal = overlay.children[0];
        const input = document.getElementById('wa-prompt-input');
        input.value = defaultPhone;

        // Animate in
        requestAnimationFrame(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateY(0) scale(1)';
            setTimeout(() => input.focus(), 400); // Focus input after animation
        });

        const closePrompt = (resultVal) => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateY(40px) scale(0.9)';
            setTimeout(() => {
                overlay.remove();
                resolve(resultVal);
            }, 400);
        };

        document.getElementById('wa-prompt-send').onclick = () => closePrompt(input.value.trim());
        document.getElementById('wa-prompt-cancel').onclick = () => closePrompt(null);
        input.addEventListener('keyup', (e) => {
            if(e.key === 'Enter') closePrompt(input.value.trim());
        });
    });

    if (!phone) return;

    const htmlContent = window.InvoicePrinter.buildHTML(inv, 'نسخة العميل');
    
    // Create a fullscreen overlay to display the document clearly while sending
    const overlayWrapper = document.createElement('div');
    overlayWrapper.style.position = 'fixed';
    overlayWrapper.style.top = '0';
    overlayWrapper.style.left = '0';
    overlayWrapper.style.width = '100vw';
    overlayWrapper.style.height = '100vh';
    overlayWrapper.style.background = 'rgba(15, 23, 42, 0.85)';
    overlayWrapper.style.backdropFilter = 'blur(10px)';
    overlayWrapper.style.zIndex = '999999999';
    overlayWrapper.style.display = 'flex';
    overlayWrapper.style.flexDirection = 'column';
    overlayWrapper.style.alignItems = 'center';
    overlayWrapper.style.justifyContent = 'center';
    overlayWrapper.style.overflowY = 'auto';
    overlayWrapper.style.padding = '40px 20px';

    const statusHeader = document.createElement('div');
    statusHeader.innerHTML = `
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:20px;">
            <div style="width:30px; height:30px; border:3px solid #25d366; border-top-color:transparent; border-radius:50%; animation:spin 1s linear infinite;"></div>
            <h3 style="color:#25d366; font-family:'Tajawal', sans-serif; font-size:1.6rem; margin:0; font-weight:bold;">جاري الإرسال عبر واتساب...</h3>
        </div>
    `;
    
    const printContainer = document.createElement('div');
    printContainer.className = 'print-preview-wrapper';
    printContainer.style.width = '800px';
    printContainer.style.maxWidth = '100%';
    printContainer.style.background = '#f0f4f8';
    printContainer.style.padding = '24px';
    printContainer.style.borderRadius = '16px';
    printContainer.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.5)';
    printContainer.style.transform = 'scale(0.85)';
    
    printContainer.innerHTML = htmlContent;
    
    overlayWrapper.appendChild(statusHeader);
    overlayWrapper.appendChild(printContainer);
    document.body.appendChild(overlayWrapper);

    const message = `مرحباً، مرفق فاتورتكم المرجعية رقم ${invoiceNo} من ${JSON.parse(localStorage.getItem('user'))?.company_name || 'مؤسستنا'}.`;
    
    try {
        await sendPDFViaWhatsApp(printContainer, phone, message);
    } catch (e) {
        console.error(e);
    } finally {
        overlayWrapper.remove();
    }
}

function updateActionButtonsVisibility() {
    const previewBtn = document.getElementById('btn-preview-invoice');
    const invNo = (typeof currentViewedInvoiceNo !== 'undefined' && currentViewedInvoiceNo) ? currentViewedInvoiceNo : window.currentViewedInvoiceNo;
    if (invNo && invNo !== '---' && invNo !== 'PUR-NEW' && invNo !== 'جديد') {
        if (previewBtn) previewBtn.style.display = 'flex';
    } else {
        if (previewBtn) previewBtn.style.display = 'none';
    }
    // Share button is permanently visible
}

// ═══════════════════════════════════════
//  SHARE MENU TOGGLE
// ═══════════════════════════════════════
let shareMenuOpen = false;

function toggleShareMenu(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('share-popup-menu');
    if (!menu) return;
    
    if (shareMenuOpen) {
        closeShareMenu();
    } else {
        if (menu.parentElement !== document.body) {
            document.body.appendChild(menu);
            menu.style.position = 'fixed';
            menu.style.zIndex = '999999999';
        }
        const btn = document.getElementById('btn-share-invoice');
        if (btn) {
            const rect = btn.getBoundingClientRect();
            menu.style.bottom = (window.innerHeight - rect.top + 10) + 'px';
            menu.style.left = (rect.left + rect.width / 2) + 'px';
        }
        menu.style.display = 'block';
        // Trigger reflow for animation
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                menu.style.opacity = '1';
                menu.style.transform = 'translateX(-50%) scale(1)';
            });
        });
        shareMenuOpen = true;
    }
}

function closeShareMenu() {
    const menu = document.getElementById('share-popup-menu');
    if (!menu) return;
    menu.style.opacity = '0';
    menu.style.transform = 'translateX(-50%) scale(0.9)';
    setTimeout(() => {
        menu.style.display = 'none';
    }, 250);
    shareMenuOpen = false;
}

// Close share menu on outside click
document.addEventListener('click', function(e) {
    if (shareMenuOpen) {
        const wrapper = document.getElementById('share-btn-wrapper');
        if (wrapper && !wrapper.contains(e.target)) {
            closeShareMenu();
        }
    }
});

async function sendCurrentInvoiceWA() {
    let invNo = (typeof currentViewedInvoiceNo !== 'undefined' && currentViewedInvoiceNo) ? currentViewedInvoiceNo : (window.currentViewedInvoiceNo || window._lastSubmittedPurchaseInvoiceNo || document.getElementById('hdr-inv-no')?.value);
    if (invNo && invNo !== '---' && invNo !== 'PUR-NEW' && invNo !== 'جديد') {
        await sendInvoiceWA(invNo);
    } else {
        showToast('⚠️ يرجى حفظ وتأكيد الفاتورة أولاً', 'warning');
    }
}

async function sendCurrentInvoiceEmail() {
    let invNo = (typeof currentViewedInvoiceNo !== 'undefined' && currentViewedInvoiceNo) ? currentViewedInvoiceNo : (window.currentViewedInvoiceNo || window._lastSubmittedPurchaseInvoiceNo || document.getElementById('hdr-inv-no')?.value);
    if (invNo && invNo !== '---' && invNo !== 'PUR-NEW' && invNo !== 'جديد') {
        showToast('جاري تجهيز الفاتورة للإرسال عبر البريد الإلكتروني...', 'success');
        // Fallback for Email if no backend email API exists
        const mailtoLink = `mailto:?subject=فاتورة مشتريات رقم ${invNo}&body=مرحباً، مرفق تفاصيل الفاتورة.`;
        window.location.href = mailtoLink;
    } else {
        showToast('⚠️ يرجى حفظ وتأكيد الفاتورة أولاً', 'warning');
    }
}
;

/* === js/screens/purchase-inline-23.js === */
let html5QrcodeScanner = null;

function startCameraScanner(targetInputId) {
    document.getElementById('barcode-scanner-modal').style.display = 'flex';
    document.getElementById('scanner-status').innerText = 'جاري تشغيل الكاميرا...';
    document.getElementById('scanner-status').style.color = '#fbbf24';

    loadScannerLibrary(() => {
        if (html5QrcodeScanner) {
            html5QrcodeScanner.clear().catch(() => {});
        }
        
        html5QrcodeScanner = new Html5Qrcode("scanner-viewport");
        const config = { fps: 15, qrbox: { width: 280, height: 180 } };
        
        html5QrcodeScanner.start(
            { facingMode: "environment" },
            config,
            (decodedText, decodedResult) => {
                const items = JSON.parse(localStorage.getItem('erp_items_v1') || '[]');
                const matchedItem = items.find(item => {
                    if (item.barcode === decodedText) return true;
                    if (item.units && Array.isArray(item.units)) {
                        return item.units.some(u => u.barcode === decodedText);
                    }
                    return false;
                });
                
                if (matchedItem) {
                    playScanBeep();
                    if (typeof selectQuickItem === 'function') {
                        selectQuickItem(matchedItem.id);
                    } else {
                        const input = document.getElementById(targetInputId);
                        if (input) {
                            input.value = decodedText;
                            input.dispatchEvent(new Event('input'));
                        }
                    }
                    stopCameraScanner();
                } else {
                    playScanBeep();
                    const input = document.getElementById(targetInputId);
                    if (input) {
                        input.value = decodedText;
                        input.dispatchEvent(new Event('input'));
                    }
                    if (typeof window.focusRequiredPurchaseField === 'function') {
                        window.focusRequiredPurchaseField('#' + targetInputId, `⚠️ لم يتم العثور على صنف بالباركود: ${decodedText}`);
                    } else if (typeof showToast === 'function') {
                        showToast(`⚠️ لم يتم العثور على صنف بالباركود: ${decodedText}`, 'warning');
                    }
                    stopCameraScanner();
                }
            },
            (errorMessage) => {}
        ).then(() => {
            document.getElementById('scanner-status').innerText = '🟢 الكاميرا متصلة وتعمل حالياً';
            document.getElementById('scanner-status').style.color = '#34d399';
        }).catch(err => {
            document.getElementById('scanner-status').innerText = '❌ تعذر الوصول للكاميرا: يرجى إعطاء الصلاحية';
            document.getElementById('scanner-status').style.color = '#f43f5e';
            console.error("Camera access failed", err);
        });
    });
}

function stopCameraScanner() {
    document.getElementById('barcode-scanner-modal').style.display = 'none';
    if (html5QrcodeScanner) {
        html5QrcodeScanner.stop().then(() => {
            return html5QrcodeScanner.clear();
        }).catch(err => {
            console.error("Failed to stop scanner", err);
        }).finally(() => {
            html5QrcodeScanner = null;
        });
    }
}

function loadScannerLibrary(callback) {
    if (window.Html5Qrcode) {
        callback();
        return;
    }
    const script = document.createElement('script');
    script.src = 'js/vendor/html5-qrcode.min.js';
    script.onload = callback;
    document.head.appendChild(script);
}

function playScanBeep() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1000, audioCtx.currentTime);
        gain.gain.setValueAtTime(0.1, audioCtx.currentTime);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.15);
    } catch(e) {
        console.error("Failed to play audio", e);
    }
}
;

/* === js/screens/purchase-inline-24.js === */
function applyStylingPrefs() {
        const prefs = JSON.parse(localStorage.getItem('num_style_prefs') || '{}');
        const color = prefs.color || '';
        const size = prefs.size || '';
        const font = prefs.font || '';

        let css = '';
        if (color) {
            css += `.amount, .val, .g-input, .g-readonly, .ctrl-input, .tot-input { color: ${color}; }\n`;
        }
        if (size) {
            css += `.amount, .val, .g-input, .g-readonly, .ctrl-input, .tot-input { font-size: ${size}; }\n`;
        }
        if (font) {
            let fontStack = '';
            if (font === 'Inter') fontStack = "'Inter', sans-serif";
            else if (font === 'Outfit') fontStack = "'Outfit', sans-serif";
            else if (font === 'JetBrains Mono') fontStack = "'JetBrains Mono', monospace";
            
            if (fontStack) {
                css += `.amount, .val, .g-input, .g-readonly, .ctrl-input, .tot-input { font-family: ${fontStack}; }\n`;
            }
        }

        let styleEl = document.getElementById('custom-num-styles');
        if (!styleEl) {
            styleEl = document.createElement('style');
            styleEl.id = 'custom-num-styles';
            document.head.appendChild(styleEl);
        }
        styleEl.innerHTML = css;
    }

    window.setNumStyle = function(prop, val) {
        const prefs = JSON.parse(localStorage.getItem('num_style_prefs') || '{}');
        prefs[prop] = val;
        localStorage.setItem('num_style_prefs', JSON.stringify(prefs));
        applyStylingPrefs();
    };

    window.setNumFormat = function(prop, val) {
        const prefs = JSON.parse(localStorage.getItem('num_format_prefs') || '{}');
        prefs[prop] = val;
        localStorage.setItem('num_format_prefs', JSON.stringify(prefs));
        if (typeof window.recalcAll === 'function') window.recalcAll();
    };

    window.openNumContextMenu = function(e) {
        e.preventDefault();
        const menu = document.getElementById('num-context-menu');
        if (!menu) return;

        menu.style.display = 'block';
        
        let left = e.clientX;
        let top = e.clientY;
        if (left + 280 > window.innerWidth) left = window.innerWidth - 290;
        if (top + 380 > window.innerHeight) top = window.innerHeight - 390;
        
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';

        const formatPrefs = JSON.parse(localStorage.getItem('num_format_prefs') || '{}');
        const stylePrefs = JSON.parse(localStorage.getItem('num_style_prefs') || '{}');

        const sizeSelect = menu.querySelector('select[onchange*="size"]');
        if (sizeSelect && stylePrefs.size !== undefined) sizeSelect.value = stylePrefs.size;

        const fontSelect = menu.querySelector('select[onchange*="font"]');
        if (fontSelect && stylePrefs.font !== undefined) fontSelect.value = stylePrefs.font;

        const thousandSelect = menu.querySelector('select[onchange*="thousandSep"]');
        if (thousandSelect && formatPrefs.thousandSep !== undefined) thousandSelect.value = formatPrefs.thousandSep;

        const decimalSelect = menu.querySelector('select[onchange*="decimalSep"]');
        if (decimalSelect && formatPrefs.decimalSep !== undefined) decimalSelect.value = formatPrefs.decimalSep;

        const decimalsSelect = menu.querySelector('select[onchange*="decimals"]');
        if (decimalsSelect && formatPrefs.decimals !== undefined) decimalsSelect.value = formatPrefs.decimals;
    };

    // Context menu for number style customization disabled per user request
    document.addEventListener('contextmenu', function(e) {
        const menu = document.getElementById('num-context-menu');
        if (menu) menu.style.display = 'none';
    });

    document.addEventListener('click', function(e) {
        const menu = document.getElementById('num-context-menu');
        if (menu && !menu.contains(e.target)) {
            menu.style.display = 'none';
        }
    });

    applyStylingPrefs();

    window.toggleTotRow = function(type) {
        const btn = document.getElementById('btn-toggle-' + type);
        const row = document.getElementById('row-tot-' + type);
        if(!btn || !row) return;

        if (row.style.display === 'none' || row.style.display === '') {
            row.style.display = 'table-row';
            btn.classList.add('active');
            // focus the local input
            const inputLoc = document.getElementById('t-' + type);
            if(inputLoc) inputLoc.focus();
        } else {
            row.style.display = 'none';
            btn.classList.remove('active');
            // reset values to zero when hidden
            const inputLoc = document.getElementById('t-' + type);
            const inputFc = document.getElementById('t-' + type + '-fc') || document.getElementById('t-' + type + '-loc');
            
            if(inputLoc) { inputLoc.value = '0'; }
            if(inputFc && type !== 'transport' && type !== 'labor') { 
                // tax, discount, additions use -loc/-fc in IDs
                const locTax = document.getElementById('t-' + type + '-loc');
                const fcTax = document.getElementById('t-' + type + '-fc');
                if(locTax) locTax.value = '0';
                if(fcTax) fcTax.value = '0';
            } else if (inputFc) {
                inputFc.value = '0';
            }
            if(typeof recalcAll === 'function') recalcAll();
        }
        // Reposition grand total based on visible expenses
        repositionGrandTotal();
    };

    // Dynamically update grand total border when expenses are visible
    window.repositionGrandTotal = function() {
        const grandRow = document.getElementById('row-grand-total') || document.getElementById('grand-total-row');
        if (!grandRow) return;

        const visibleRows = document.querySelectorAll('#grid-foot .tot-row');
        let anyVisible = false;
        visibleRows.forEach(r => { if (r.style.display === 'table-row') anyVisible = true; });

        if (anyVisible) {
            grandRow.style.borderTop = '1px solid rgba(255, 255, 255, 0.08)';
        } else {
            grandRow.style.borderTop = 'none';
        }
    };

    window.syncTotalsVisibility = function() {
        const curEl = document.getElementById('hdr-currency');
        const isSDG = (curEl && curEl.value === 'SDG');
        
        // Hide/Show FC columns in tfoot via CSS class on body
        if (isSDG) {
            document.body.classList.add('cur-sdg');
        } else {
            document.body.classList.remove('cur-sdg');
        }

        // Update Dynamic Grand Total
        const dynLoc = document.getElementById('t-grand-dynamic-loc');
        const dynFc = document.getElementById('t-grand-dynamic-fc');
        const tLocal = document.getElementById('t-grand-local');
        const tFc = document.getElementById('t-grand-fc');
        
        if (tLocal && tFc) {
            if (dynLoc && dynLoc.textContent !== tLocal.textContent) {
                dynLoc.textContent = tLocal.textContent;
            }
            if (dynFc && dynFc.textContent !== tFc.textContent) {
                dynFc.textContent = tFc.textContent;
            }
        }
    };

    // Override the global recalcAll to call syncTotalsVisibility after it runs.
    // recalcAll is a global function declaration in purchase-pro-v5.js, so it's on window.
    // We need to wait for it to be defined, then wrap it.
    function wrapRecalcAll() {
        if (typeof recalcAll === 'function' && !recalcAll._wrapped) {
            const origRecalc = recalcAll;
            // Override the global function
            window.recalcAll = function() {
                origRecalc();
                if (typeof window.syncTotalsVisibility === 'function') {
                    window.syncTotalsVisibility();
                }
            };
            window.recalcAll._wrapped = true;
            // Also call sync now
            window.syncTotalsVisibility();
        }
    }

    // Try immediately (no multi-second timer lag)
    wrapRecalcAll();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', wrapRecalcAll, { once: true });

    // Fallback: MutationObserver on the hidden spans so we always catch changes
    const observeTarget = document.getElementById('t-grand-local');
    if (observeTarget) {
        const observer = new MutationObserver(() => {
            if (typeof window.syncTotalsVisibility === 'function') {
                window.syncTotalsVisibility();
            }
        });
        observer.observe(observeTarget, { childList: true, characterData: true, subtree: true });
    }
    const observeTargetFc = document.getElementById('t-grand-fc');
    if (observeTargetFc) {
        const observer2 = new MutationObserver(() => {
            if (typeof window.syncTotalsVisibility === 'function') {
                window.syncTotalsVisibility();
            }
        });
        observer2.observe(observeTargetFc, { childList: true, characterData: true, subtree: true });
    }

    // Sync immediately once DOM is ready (no 500ms artificial delay)
    if (typeof window.syncTotalsVisibility === 'function') window.syncTotalsVisibility();
;

/* === js/screens/purchase-inline-25.js === */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mouse move first time: focus on Supplier (hdr-customer-search) only when inside editor
    const initialFocusHandler = () => {
        const editorView = document.getElementById('purchase-editor-view');
        if (!editorView || editorView.style.display === 'none') return;
        const supInput = document.getElementById('hdr-customer-search');
        if (supInput && document.activeElement !== supInput && (!document.activeElement || document.activeElement === document.body)) {
            supInput.focus();
            if (typeof showCustomerDropdown === 'function') {
                showCustomerDropdown();
            }
        }
        document.removeEventListener('mousemove', initialFocusHandler);
    };
    document.addEventListener('mousemove', initialFocusHandler);

    // 2. Keyboard flow
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            const target = e.target;
            
            // From Supplier -> Item Code (Bypassing Warehouse)
            if (target.id === 'hdr-customer-search') {
                e.preventDefault();
                setTimeout(() => {
                    if (typeof rows !== 'undefined' && rows.length > 0) {
                        const firstSearch = document.getElementById('item-search-' + rows[0].id) || document.getElementById('m-item-search-' + rows[0].id);
                        if (firstSearch) {
                            firstSearch.focus();
                        }
                    }
                }, 100);
            }
            // From Warehouse -> Item Code (If they click it manually)
            else if (target.id === 'hdr-warehouse') {
                e.preventDefault();
                setTimeout(() => {
                    if (typeof rows !== 'undefined' && rows.length > 0) {
                        const firstSearch = document.getElementById('item-search-' + rows[0].id) || document.getElementById('m-item-search-' + rows[0].id);
                        if (firstSearch) {
                            firstSearch.focus();
                        }
                    }
                }, 100);
            }
        }
    });
});
;

/* === js/screens/purchase-j2.js === */
// ══════════════════════════════════════════════════════════════════════════
    //  INTERACTIVE DATABASE-PERSISTENT GRID CUSTOMIZER SYSTEM (purchase_grid)
    // ══════════════════════════════════════════════════════════════════════════

    const GRID_ID = 'purchase_grid';

    const DEFAULT_GRID_CONFIG = {
        "grid_id": "purchase_grid",
        "fontSize": 16,
        "fontWeight": "normal",
        "fontFamily": "'Cairo', sans-serif",
        "fontColor": "#ffffff",
        "align": "center",
        "decimalPlaces": 2,
        "thousandSep": ",",
        "columns": [
            {
                "id": "col_index",
                "name": "#",
                "visible": true,
                "width": "45px",
                "align": "center",
                "color": "#94a3b8",
                "fontSize": 15
            },
            {
                "id": "available",
                "name": "المتاح",
                "visible": true,
                "width": "90px",
                "align": "center",
                "color": "#38bdf8",
                "fontSize": 20,
                "decimals": 2
            },
            {
                "id": "warehouse",
                "name": "المخزن",
                "visible": true,
                "width": "130px",
                "align": "center",
                "color": "#ffffff",
                "fontSize": 22,
                "fontWeight": "800"
            },
            {
                "id": "item",
                "name": "الصنف",
                "visible": true,
                "width": "324px",
                "align": "right",
                "color": "#ffdc7a",
                "fontSize": 26,
                "fontWeight": "800"
            },
            {
                "id": "unit",
                "name": "الوحدة",
                "visible": true,
                "width": "107px",
                "align": "center",
                "color": "#ffffff",
                "fontSize": 20,
                "fontWeight": "bold"
            },
            {
                "id": "quantity",
                "name": "الكمية",
                "visible": true,
                "width": "121px",
                "align": "center",
                "color": "#facc15",
                "fontSize": 36,
                "fontWeight": "800",
                "decimals": 2
            },
            {
                "id": "price",
                "name": "السعر",
                "visible": true,
                "width": "206px",
                "align": "center",
                "color": "#ffffff",
                "fontSize": 36,
                "fontWeight": "800",
                "decimals": 0,
                "thousandSep": "default"
            },
            {
                "id": "total",
                "name": "الجملة",
                "visible": true,
                "width": "240px",
                "align": "center",
                "color": "#fe9095",
                "fontSize": 36,
                "fontWeight": "800",
                "decimals": 0,
                "thousandSep": ","
            },
            {
                "id": "action",
                "name": "إجراء",
                "visible": true,
                "width": "90px",
                "align": "center",
                "color": "#ffffff",
                "fontSize": 14
            }
        ]
    };

    let tempGridConfig = null;
    let selectedColIndex = 0;

    function renderModalColumnsList() {
        const listEl = document.getElementById('col-settings-list');
        listEl.innerHTML = '';
        
        tempGridConfig.columns.forEach((col, index) => {
            const item = document.createElement('div');
            const isSelected = (index === selectedColIndex);
            
            item.style.cssText = `
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 9px 12px;
                border-radius: 10px;
                cursor: pointer;
                transition: all 0.2s;
                background: ${isSelected ? 'rgba(56, 189, 248, 0.18)' : 'rgba(255,255,255,0.03)'};
                border: ${isSelected ? '2px solid #38bdf8' : '1px solid rgba(255,255,255,0.07)'};
                box-shadow: ${isSelected ? '0 0 12px rgba(56,189,248,0.3)' : 'none'};
            `;
            
            item.onclick = (e) => {
                if (e.target.tagName === 'BUTTON' || e.target.tagName === 'INPUT') return;
                selectedColIndex = index;
                renderModalColumnsList();
                populateSelectedColPanel();
            };

            const isLightNow = document.documentElement.classList.contains('light-theme');
            const colColor = col.color || tempGridConfig.fontColor || '#ffffff';
            const displayColColor = (isLightNow && ['#ffffff', '#fff'].includes(String(colColor).toLowerCase())) ? '#000000' : colColor;
            const colSize = col.fontSize || tempGridConfig.fontSize || 16;
            const colWidth = col.width || '100px';
            const btnBg = isLightNow ? '#dfd2bc' : 'rgba(255,255,255,0.1)';
            const btnClr = isLightNow ? '#000000' : '#ffffff';
            const btnBrd = isLightNow ? '1.5px solid #78350f' : 'none';

            item.innerHTML = `
                <!-- Move ▲ ▼ & Checkbox & Name -->
                <div style="display:flex; align-items:center; gap:8px; flex:1;">
                    <div style="display:flex; flex-direction:column; gap:2px;">
                        <button type="button" class="col-move-arrow-btn" onclick="moveModalColumn(${index}, 'up'); event.stopPropagation();" style="background:${btnBg}; border:${btnBrd}; border-radius:4px; width:24px; height:19px; cursor:pointer; color:${btnClr}; -webkit-text-fill-color:${btnClr}; font-weight:900; font-size:0.72rem; display:flex; align-items:center; justify-content:center; ${index === 0 ? 'opacity:0.25;' : ''}" ${index === 0 ? 'disabled' : ''}>▲</button>
                        <button type="button" class="col-move-arrow-btn" onclick="moveModalColumn(${index}, 'down'); event.stopPropagation();" style="background:${btnBg}; border:${btnBrd}; border-radius:4px; width:24px; height:19px; cursor:pointer; color:${btnClr}; -webkit-text-fill-color:${btnClr}; font-weight:900; font-size:0.72rem; display:flex; align-items:center; justify-content:center; ${index === tempGridConfig.columns.length - 1 ? 'opacity:0.25;' : ''}" ${index === tempGridConfig.columns.length - 1 ? 'disabled' : ''}>▼</button>
                    </div>
                    
                    <input type="checkbox" id="modal-col-chk-${col.id}" ${col.visible ? 'checked' : ''} onchange="toggleModalColVis(${index}, this.checked); event.stopPropagation();" style="cursor:pointer; width:17px; height:17px; accent-color:#10b981;">
                    <div style="display:flex; flex-direction:column;">
                        <span class="col-custom-color-preview" style="font-weight:900; font-size:0.95rem; color:${displayColColor}; -webkit-text-fill-color:${displayColColor};">${col.name}</span>
                        <span style="font-size:0.75rem; color:${isLightNow ? '#334155' : '#94a3b8'};">${colWidth} | ${colSize}px</span>
                    </div>
                </div>

                <!-- Active Indicator Badge -->
                <div style="display:flex; align-items:center; gap:6px;">
                    <div style="width:14px; height:14px; border-radius:50%; background:${colColor}; border:1.5px solid ${isLightNow ? '#000' : 'rgba(255,255,255,0.4)'};" title="لون الخط"></div>
                    ${isSelected ? '<span style="font-size:0.75rem; color:#38bdf8; font-weight:bold; background:rgba(56,189,248,0.2); padding:2px 6px; border-radius:4px;">👈 محدد</span>' : ''}
                </div>
            `;
            listEl.appendChild(item);
        });
    }

    function populateSelectedColPanel() {
        const col = tempGridConfig.columns[selectedColIndex];
        if (!col) return;

        document.getElementById('lbl-selected-col-name').textContent = col.name;
        document.getElementById('badge-selected-col-id').textContent = col.id;
        document.getElementById('sel-col-name').value = col.name || '';
        
        const fSize = col.fontSize || tempGridConfig.fontSize || 16;
        document.getElementById('sel-col-fontsize').value = fSize;
        document.getElementById('sel-col-fontsize-range').value = fSize;
        
        document.getElementById('sel-col-fontweight').value = col.fontWeight || '';
        
        const fColor = col.color || tempGridConfig.fontColor || '#ffffff';
        document.getElementById('sel-col-color').value = fColor;
        document.getElementById('sel-col-color-text').value = fColor;
        
        document.getElementById('sel-col-align').value = col.align || tempGridConfig.align || 'center';
        
        const widthVal = parseInt(col.width) || (col.id === 'item' || col.id === 'col_item' ? 260 : 100);
        document.getElementById('sel-col-width').value = widthVal;
        document.getElementById('sel-col-width-range').value = widthVal;
        
        document.getElementById('sel-col-decimals').value = col.decimals !== undefined ? col.decimals : '';
        document.getElementById('sel-col-thousandsep').value = col.thousandSep || 'default';
    }

    window.onSelectedColPropChange = function(prop, val) {
        const col = tempGridConfig.columns[selectedColIndex];
        if (!col) return;

        col[prop] = val;
        if (prop === 'color') col.customColor = true;
        if (prop === 'fontSize') {
            const rEl = document.getElementById('sel-col-fontsize-range');
            const nEl = document.getElementById('sel-col-fontsize');
            if (rEl && String(rEl.value) !== String(val)) rEl.value = val;
            if (nEl && String(nEl.value) !== String(val)) nEl.value = val;
        }
        renderModalColumnsList();
        window.CurrentGridConfig = JSON.parse(JSON.stringify(tempGridConfig));
        if (typeof applyGridSettings === 'function') applyGridSettings();
        if (prop === 'decimals' || prop === 'thousandSep' || prop === 'name') {
            if (typeof renderGrid === 'function') renderGrid();
            if (typeof recalcAll === 'function') recalcAll();
        }
    };

    window.applySelectedColStyleToAll = function() {
        const sourceCol = tempGridConfig.columns[selectedColIndex];
        if (!sourceCol) return;

        tempGridConfig.columns.forEach(col => {
            if (sourceCol.fontSize) col.fontSize = sourceCol.fontSize;
            if (sourceCol.fontWeight) col.fontWeight = sourceCol.fontWeight;
            if (sourceCol.color) { col.color = sourceCol.color; col.customColor = true; }
            if (sourceCol.align) col.align = sourceCol.align;
        });

        renderModalColumnsList();
        populateSelectedColPanel();
        window.CurrentGridConfig = JSON.parse(JSON.stringify(tempGridConfig));
        if (typeof applyGridSettings === 'function') applyGridSettings();
        showToast("⚡ تم نسخ حجم وسُمك ولون ومحاذاة العمود المحدد إلى كافة الأعمدة بنجاح", "info", 3000);
    };

    window.toggleModalColVis = function(index, checked) {
        tempGridConfig.columns[index].visible = checked;
        renderModalColumnsList();
    };

    window.moveModalColumn = function(index, direction) {
        const list = tempGridConfig.columns;
        if (direction === 'up' && index > 0) {
            const temp = list[index];
            list[index] = list[index - 1];
            list[index - 1] = temp;
            if (selectedColIndex === index) selectedColIndex = index - 1;
            else if (selectedColIndex === index - 1) selectedColIndex = index;
        } else if (direction === 'down' && index < list.length - 1) {
            const temp = list[index];
            list[index] = list[index + 1];
            list[index + 1] = temp;
            if (selectedColIndex === index) selectedColIndex = index + 1;
            else if (selectedColIndex === index + 1) selectedColIndex = index;
        }
        renderModalColumnsList();
        populateSelectedColPanel();
    };

    function readModalGeneralSettings() {
        const col = tempGridConfig && tempGridConfig.columns ? tempGridConfig.columns[selectedColIndex] : null;
        if (col) {
            const nmEl = document.getElementById('sel-col-name');
            const fsEl = document.getElementById('sel-col-fontsize');
            const fwEl = document.getElementById('sel-col-fontweight');
            const clTxtEl = document.getElementById('sel-col-color-text');
            const clEl = document.getElementById('sel-col-color');
            const alEl = document.getElementById('sel-col-align');
            const wdEl = document.getElementById('sel-col-width');
            const dcEl = document.getElementById('sel-col-decimals');
            const tsEl = document.getElementById('sel-col-thousandsep');
            if (nmEl && nmEl.value.trim()) col.name = nmEl.value.trim();
            if (fsEl && parseInt(fsEl.value)) col.fontSize = parseInt(fsEl.value);
            if (fwEl) col.fontWeight = fwEl.value;
            const pickedClr = (clTxtEl && clTxtEl.value.trim()) ? clTxtEl.value.trim() : (clEl ? clEl.value : '');
            if (pickedClr) {
                if (col.color !== pickedClr) col.customColor = true;
                col.color = pickedClr;
            }
            if (alEl && alEl.value) col.align = alEl.value;
            if (wdEl && parseInt(wdEl.value)) col.width = parseInt(wdEl.value) + 'px';
            if (dcEl) col.decimals = dcEl.value !== '' ? parseInt(dcEl.value) : '';
            if (tsEl && tsEl.value) col.thousandSep = tsEl.value;
        }
        tempGridConfig.grid_id = 'purchase_grid';
        tempGridConfig.fontFamily = document.getElementById('grid-setting-font-family').value;
        tempGridConfig.fontSize = parseInt(document.getElementById('grid-setting-font-size').value) || 16;
        tempGridConfig.fontWeight = document.getElementById('grid-setting-font-weight').value;
        tempGridConfig.fontColor = document.getElementById('grid-setting-font-color').value;
        tempGridConfig.align = document.getElementById('grid-setting-align').value;
        tempGridConfig.decimalPlaces = parseInt(document.getElementById('grid-setting-decimals').value);
        tempGridConfig.thousandSep = document.getElementById('grid-setting-thousand-sep').value;
    }

    window.previewGridSettings = function() {
        readModalGeneralSettings();
        window.CurrentGridConfig = JSON.parse(JSON.stringify(tempGridConfig));
        try { localStorage.setItem('erp_grid_config_purchase_grid', JSON.stringify(window.CurrentGridConfig)); } catch (_e) {}
        applyGridSettings();
        if (typeof renderGrid === 'function') renderGrid();
        if (typeof recalcAll === 'function') recalcAll();
        showToast("👁️ تم تطبيق التنسيق للمعاينة المباشرة على الجدول", "info", 2000);
    };

    window.saveAndApplyGridSettingsToDB = async function() {
        readModalGeneralSettings();
        window.CurrentGridConfig = JSON.parse(JSON.stringify(tempGridConfig));
        window.CurrentGridConfig.grid_id = 'purchase_grid';
        try { localStorage.setItem('erp_grid_config_purchase_grid', JSON.stringify(window.CurrentGridConfig)); } catch (_e) {}
        
        applyGridSettings();
        if (typeof renderGrid === 'function') renderGrid();
        if (typeof recalcAll === 'function') recalcAll();
        
        closeGridSettingsModal();
        await saveGridConfigToDB(window.CurrentGridConfig);
        if (typeof showToast === 'function') showToast("✅ تم حفظ وتطبيق تخصيص الجدول نهائياً بنجاح", "success", 2500);
    };

    window.loadGridConfigFromDB = async function(forceRemote) {
        try {
            window._mgGridCfgMeta = window._mgGridCfgMeta || {};
            const meta = window._mgGridCfgMeta.purchase_grid || (window._mgGridCfgMeta.purchase_grid = { ts: 0, promise: null, appliedSsr: false });

            if (!forceRemote) {
                // Fast-path 1: PHP SSR pre-rendered MySQL grid config (zero network + zero double render)
                if (window.CurrentGridConfig && Array.isArray(window.CurrentGridConfig.columns) && window.CurrentGridConfig.columns.length > 0) {
                    if (!meta.appliedSsr) {
                        meta.appliedSsr = true;
                        meta.ts = Date.now();
                        try { localStorage.setItem('erp_grid_config_purchase_grid', JSON.stringify(window.CurrentGridConfig)); } catch (_e) {}
                        if (typeof applyGridSettings === 'function') applyGridSettings();
                        if (typeof renderGrid === 'function') renderGrid();
                        if (typeof recalcAll === 'function') recalcAll();
                    }
                    return;
                }
                const cachedCfg = localStorage.getItem('erp_grid_config_purchase_grid');
                if (cachedCfg) {
                    const parsed = JSON.parse(cachedCfg);
                    if (parsed && Array.isArray(parsed.columns)) {
                        window.CurrentGridConfig = parsed;
                        if (!meta.appliedSsr) {
                            meta.appliedSsr = true;
                            meta.ts = Date.now();
                            if (typeof applyGridSettings === 'function') applyGridSettings();
                            if (typeof renderGrid === 'function') renderGrid();
                            if (typeof recalcAll === 'function') recalcAll();
                        }
                        return;
                    }
                }
                if (meta.ts && (Date.now() - meta.ts) < 15000) return;
            }
            if (!meta.promise) {
                meta.promise = fetch('api/get_grid_config.php?grid_id=purchase_grid')
                    .then(r => r.json())
                    .finally(() => { meta.promise = null; });
            }
            const data = await meta.promise;
            meta.ts = Date.now();
            meta.appliedSsr = true;
            if (data && data.config) {
                window.CurrentGridConfig = data.config;
                try { localStorage.setItem('erp_grid_config_purchase_grid', JSON.stringify(data.config)); } catch (_e) {}
            } else if (!window.CurrentGridConfig) {
                window.CurrentGridConfig = JSON.parse(JSON.stringify(DEFAULT_GRID_CONFIG));
            }
            if (typeof applyGridSettings === 'function') applyGridSettings();
            if (typeof renderGrid === 'function') renderGrid();
            if (typeof recalcAll === 'function') recalcAll();
        } catch (e) {
            if (!window.CurrentGridConfig) {
                window.CurrentGridConfig = JSON.parse(JSON.stringify(DEFAULT_GRID_CONFIG));
                if (typeof applyGridSettings === 'function') applyGridSettings();
            }
        }
    };
    // Smart Auto-Fit Engine for Header Inputs (Supplier, Exchange Rate, Warehouse, Cost Center, Invoice No)
    let _headerMeasureCanvas = null;
    function measureTextWidthPx(text, fontStr) {
        try {
            if (!_headerMeasureCanvas) _headerMeasureCanvas = document.createElement('canvas');
            const ctx = _headerMeasureCanvas.getContext('2d');
            ctx.font = fontStr;
            return ctx.measureText(text || '').width;
        } catch (e) {
            return (text ? text.length : 0) * 10;
        }
    }

    window.autoFitHeaderFields = function() {
        try {
            // 1. Invoice Number (#inv-number) — Crisp 16px for 5-digit serials (+ prefix), gentle shrink only for legacy long IDs
            const invEl = document.getElementById('inv-number');
            if (invEl) {
                const invTxt = (invEl.textContent || '').trim();
                const len = invTxt.length || 7;
                let invPx = len <= 7 ? 15.5 : Math.max(10.5, Number((110 / len).toFixed(1)));
                invEl.style.setProperty('--inv-dyn-fs', invPx + 'px');
                invEl.style.setProperty('font-size', invPx + 'px', 'important');
            }

            // 2. Supplier Input (#hdr-customer-search) - Auto-fit based on supplier name length & box width
            const supInput = document.getElementById('hdr-customer-search');
            if (supInput) {
                const val = (supInput.value || '').trim();
                const availW = Math.max(120, (supInput.clientWidth || 260) - 72);
                let px = 19.5;
                if (val) {
                    while (px > 12.5 && measureTextWidthPx(val, `900 ${px}px 'Cairo', 'Tajawal', sans-serif`) > availW) {
                        px -= 0.5;
                    }
                }
                supInput.style.setProperty('font-size', px + 'px', 'important');
            }

            // 3. Exchange Rate (#hdr-exchange-rate) - Prominent bold number fitted to compact box
            const exInput = document.getElementById('hdr-exchange-rate');
            if (exInput) {
                const val = (exInput.value || '').trim();
                const availW = Math.max(54, (exInput.clientWidth || 82) - 10);
                let px = 19.5;
                if (val) {
                    while (px > 13.5 && measureTextWidthPx(val, `900 ${px}px 'Outfit', sans-serif`) > availW) {
                        px -= 0.5;
                    }
                }
                exInput.style.setProperty('font-size', px + 'px', 'important');
            }

            // 4. Warehouse (#hdr-warehouse) & Cost Center (#hdr-cost-center) selects
            ['hdr-warehouse', 'hdr-cost-center'].forEach(selId => {
                const sel = document.getElementById(selId);
                if (!sel) return;
                const optText = (sel.options && sel.selectedIndex >= 0) ? (sel.options[sel.selectedIndex].text || '').trim() : '';
                const availW = Math.max(85, (sel.clientWidth || 175) - 32);
                let px = 16.5;
                if (optText) {
                    while (px > 12 && measureTextWidthPx(optText, `900 ${px}px 'Cairo', 'Tajawal', sans-serif`) > availW) {
                        px -= 0.5;
                    }
                }
                sel.style.setProperty('font-size', px + 'px', 'important');
            });

            // 4b. Auto-fit Financial Strip (#customer-financial-card .fin-strip-inner) so all metrics (الرصيد، المديونية، شيكات، الحد، المتاح) are 100% visible
            const finInner = document.querySelector('#customer-financial-card .fin-strip-inner');
            if (finInner && finInner.clientWidth > 100) {
                const pills = Array.from(finInner.querySelectorAll('.fin-metric-pill'));
                const curBtn = document.getElementById('fin-strip-currency-btn');
                const curBtnW = (curBtn && curBtn.offsetParent) ? (curBtn.offsetWidth || 68) : 0;
                const totalAvail = Math.max(260, finInner.clientWidth - curBtnW - 30);
                const equalAllocW = Math.max(54, Math.floor(totalAvail / Math.max(1, pills.length)));
                finInner.style.setProperty('gap', '5px', 'important');
                finInner.style.setProperty('padding', '2px 5px', 'important');
                pills.forEach(pill => {
                    const lbl = pill.querySelector('.fin-lbl');
                    const val = pill.querySelector('.fin-val');
                    const lblTxt = lbl ? (lbl.textContent || '').trim() : '';
                    const valTxt = val ? (val.textContent || '').trim() : '';
                    let lblPx = 10.5;
                    let valPx = pill.id === 'fin-wrap-remaining' ? 16.0 : 15.0;
                    const maxTxtW = Math.max(44, (pill.clientWidth || equalAllocW) - 10);
                    while (valPx > 9.0 && Math.max(measureTextWidthPx(lblTxt, `900 ${lblPx}px 'Cairo', sans-serif`), measureTextWidthPx(valTxt, `900 ${valPx}px 'Outfit', sans-serif`)) > maxTxtW) {
                        valPx -= 0.5;
                        if (lblPx > 8.5) lblPx -= 0.2;
                    }
                    if (lbl) lbl.style.setProperty('font-size', lblPx + 'px', 'important');
                    if (val) val.style.setProperty('font-size', valPx + 'px', 'important');
                });
            }

            // 5. Auto-Fit Bottom Action Buttons (Scales text up & down automatically with button width/height)
            if (typeof window.autoFitPurchaseBottomButtons === 'function') {
                window.autoFitPurchaseBottomButtons();
            }
        } catch (e) {}
    };

    window.autoFitPurchaseBottomButtons = function() {
        try {
            const buttons = document.querySelectorAll('#purchase-editor-view .items-toolbar .toolbar-actions button.btn-action, #purchase-editor-view #btn-toggle-auto-send-purchase');
            buttons.forEach(btn => {
                const btnW = btn.clientWidth;
                if (!btnW || btnW < 30) return;

                const labelSpan = btn.querySelector('.btn-fit-label') || btn.querySelector('span:not([id*="icon"]):not([id*="pill"])');
                const text = (labelSpan ? labelSpan.textContent : btn.textContent || '').trim();
                if (!text) return;

                // Calculate fixed width taken by icons, kbd badges, pills, gaps & horizontal padding
                let fixedExtra = 20; // left + right padding (~18px) + safety margin
                btn.querySelectorAll('svg').forEach(svg => {
                    fixedExtra += (svg.classList.contains('share-chevron-svg') ? 12 : 16) + 5;
                });
                btn.querySelectorAll('kbd').forEach(k => {
                    fixedExtra += (k.offsetWidth || 24) + 5;
                });
                if (btn.id === 'btn-toggle-auto-send-purchase') {
                    const pill = document.getElementById('auto-send-purchase-status-pill');
                    const ico = document.getElementById('auto-send-purchase-icon');
                    fixedExtra += (pill ? (pill.offsetWidth || 48) : 48) + (ico ? (ico.offsetWidth || 16) : 16) + 10;
                } else {
                    btn.querySelectorAll('span').forEach(sp => {
                        if (sp !== labelSpan && sp.textContent.trim().length <= 3) {
                            fixedExtra += (sp.offsetWidth || 16) + 5;
                        }
                    });
                }

                const availTextW = Math.max(24, btnW - fixedExtra);
                // Scale target max font-size proportionally with button width (grows when button is wide, shrinks when narrow)
                let px = Math.min(16.5, Math.max(11, btnW * 0.135));
                while (px > 10.5 && measureTextWidthPx(text, `900 ${px}px 'Tajawal', 'Cairo', sans-serif`) > availTextW) {
                    px -= 0.5;
                }
                btn.style.setProperty('font-size', px + 'px', 'important');
                if (labelSpan) {
                    labelSpan.style.setProperty('font-size', px + 'px', 'important');
                }
            });
        } catch (_e) {}
    };

    if (typeof ResizeObserver !== 'undefined') {
        const _purBtnResizeObs = new ResizeObserver(() => {
            if (typeof window.autoFitPurchaseBottomButtons === 'function') {
                window.autoFitPurchaseBottomButtons();
            }
        });
        window.addEventListener('DOMContentLoaded', () => {
            const tb = document.querySelector('#purchase-editor-view .items-toolbar .toolbar-actions');
            if (tb) _purBtnResizeObs.observe(tb);
            document.querySelectorAll('#purchase-editor-view .items-toolbar .toolbar-actions button').forEach(b => _purBtnResizeObs.observe(b));
            setTimeout(() => { if (window.autoFitPurchaseBottomButtons) window.autoFitPurchaseBottomButtons(); }, 80);
        });
    }

    // Smart Auto-Fit Engine for Grid Cells (Scales with Column Font Size + Auto-Shrinks Long Item/Warehouse Names)
    window.autoFitGridCells = function() {
        try {
            const cfg = window.CurrentGridConfig;
            const table = document.getElementById('pos-grid');
            if (!cfg || !cfg.columns || !table) return;
            const fontFam = cfg.fontFamily || "'Cairo', sans-serif";

            cfg.columns.forEach(col => {
                if (col.visible === false || col.visible === 'false' || col.visible === 0) return;
                const isNumCol = ['quantity', 'price', 'available', 'total', 'shila', 'shilaRem', 'fcPrice', 'totalFc'].includes(String(col.id));
                const rawBase = parseFloat(col.fontSize) || parseFloat(cfg.fontSize) || 18;
                const basePx = rawBase;
                const weight = col.fontWeight || cfg.fontWeight || '800';

                // 1. Fit Column Header (th) to basePx (scale down slightly only if column is too narrow for header word)
                const th = table.querySelector(`thead th[data-col-id="${col.id}"]`);
                if (th && col.id !== 'action') {
                    const thText = (th.textContent || col.name || '').trim();
                    const thAvailW = Math.max(40, (th.clientWidth || parseInt(col.width) || 100) - 10);
                    let thPx = Math.min(rawBase, 36);
                    if (thText && thAvailW > 25) {
                        while (thPx > 12 && measureTextWidthPx(thText, `800 ${thPx}px ${fontFam}`) > thAvailW) {
                            thPx -= 0.5;
                        }
                    }
                    th.style.setProperty('font-size', thPx + 'px', 'important');
                }

                // 2. Fit Cells (td inputs, selects, spans) TOGETHER with header to basePx (only shrink if text truly overflows cell width)
                const tds = table.querySelectorAll(`tbody td[data-col-id="${col.id}"]`);
                const cellMinH = Math.max(44, Math.ceil(basePx * 1.65));
                tds.forEach(td => {
                    const ctrl = td.querySelector('input.g-input, select.g-select, .avail-val, .total-val, .row-num');
                    if (!ctrl) return;
                    let textVal = '';
                    if (ctrl.tagName === 'SELECT') {
                        textVal = (ctrl.options && ctrl.selectedIndex >= 0) ? (ctrl.options[ctrl.selectedIndex].text || '').trim() : '';
                    } else if (ctrl.tagName === 'INPUT') {
                        textVal = (ctrl.value || '').trim();
                    } else {
                        textVal = (ctrl.textContent || '').trim();
                    }

                    const tdW = ctrl.clientWidth || td.clientWidth || parseInt(col.width) || 140;
                    const paddingOffset = (col.id === 'item') ? 22 : (ctrl.tagName === 'SELECT' ? 16 : (col.id === 'price' ? 24 : 8));
                    const availW = Math.max(36, tdW - paddingOffset);

                    let targetPx = basePx;
                    if (textVal && availW > 20) {
                        while (targetPx > 9 && (measureTextWidthPx(textVal, `${weight} ${targetPx}px 'Outfit', ${fontFam}`) * 1.02) > availW) {
                            targetPx -= 0.5;
                        }
                    }
                    ctrl.style.setProperty('font-size', targetPx + 'px', 'important');
                    ctrl.style.setProperty('height', cellMinH + 'px', 'important');
                    ctrl.style.setProperty('min-height', cellMinH + 'px', 'important');
                });
            });
            ['pay-credit-amount'].forEach(id => {
                const el = document.getElementById(id);
                if (el && typeof window.autoFitSingleInput === 'function') window.autoFitSingleInput(el);
            });
        } catch (e) {}
    };

    window.autoFitSingleInput = function(el, maxPx, minPx) {
        try {
            if (!el || (el.classList && el.classList.contains('dynamic-focus-input'))) return;
            const val = (el.value !== undefined ? String(el.value) : (el.textContent || '')).trim();
            const isPaymentBig = (el.id === 'pay-cash-amount');
            const isCreditAmt = (el.id === 'pay-credit-amount');
            let base = maxPx || (isPaymentBig ? 32 : (isCreditAmt ? 25 : 24.5));
            let colId = '';
            if (el.classList && el.classList.contains('g-input')) {
                const td = el.closest('td[data-col-id]');
                colId = td ? td.getAttribute('data-col-id') : '';
                const cfg = window.CurrentGridConfig;
                const colCfg = (cfg && cfg.columns) ? cfg.columns.find(c => String(c.id) === String(colId)) : null;
                const rawBase = parseFloat(colCfg?.fontSize) || parseFloat(cfg?.fontSize) || 18;
                base = rawBase;
            }
            const floorPx = minPx || 7.5;
            const boxW = el.clientWidth || (el.parentElement ? el.parentElement.clientWidth : 150) || 150;
            const padDeduct = (colId === 'price') ? 38 : 16;
            const availW = Math.max(32, boxW - padDeduct);
            let px = base;
            if (val && availW > 20) {
                while (px > floorPx && (measureTextWidthPx(val, `900 ${px}px 'Outfit', 'Cairo', 'Tajawal', sans-serif`) * 1.12) > availW) {
                    px -= 0.5;
                }
            }
            el.style.setProperty('font-size', px + 'px', 'important');
        } catch (_e) {}
    };

    window.applyGridSettings = function() {
        let cfg = window.CurrentGridConfig;
        if (!cfg || !cfg.columns) return;
        
        // Clear server-side pre-rendered style tag so live changes take immediate priority
        const ssrStyle = document.getElementById('dynamic-pos-grid-style');
        if (ssrStyle) ssrStyle.innerHTML = '';

        let style = document.getElementById('dynamic-grid-style');
        if (!style) {
            style = document.createElement('style');
            style.id = 'dynamic-grid-style';
        }
        (document.body || document.head).appendChild(style);
        
        const globalFont = cfg.fontFamily || "'Cairo', sans-serif";
        const globalSize = (cfg.fontSize || 16) + 'px';
        const globalWeight = cfg.fontWeight || 'normal';
        const globalColorRaw = cfg.fontColor || '#ffffff';
        const globalColor = (globalColorRaw.toLowerCase() === '#ffffff' || globalColorRaw.toLowerCase() === '#fff') ? 'var(--text-primary, #ffffff)' : globalColorRaw;
        const globalAlign = cfg.align || 'center';

        let css = `
            body #pos-grid,
            body #pos-grid thead th,
            body #pos-grid tbody td,
            body #pos-grid tbody td input,
            body #pos-grid tbody td select,
            body #pos-grid tbody td span {
                font-family: ${globalFont} !important;
            }
            html body #purchase-editor-view #pos-grid#pos-grid {
                table-layout: fixed !important;
                width: 100% !important;
                font-size: ${globalSize} !important;
                font-weight: ${globalWeight} !important;
                color: ${globalColor} !important;
            }
            html body #purchase-editor-view #pos-grid#pos-grid tbody tr td > * {
                max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important;
            }
        `;
        
        const visCols = cfg.columns.filter(c => !(c.visible === false || c.visible === "false" || c.visible === 0));
        const colPxMap = {};
        let totalPxW = 0;
        visCols.forEach(c => {
            const raw = (c.width && c.width !== 'auto') ? parseFloat(String(c.width).replace(/[^\d.]/g, '')) : 0;
            const px = (raw > 20) ? raw : ((c.id === 'item' || c.id === 'col_item') ? 260 : ((c.id === 'index' || c.id === 'actions' || c.id === 'col_actions') ? 54 : 95));
            colPxMap[c.id] = px;
            totalPxW += px;
        });
        if (totalPxW <= 0) totalPxW = 1000;

        cfg.columns.forEach(col => {
            if (col.visible === false || col.visible === "false" || col.visible === 0) {
                css += `
                    body #pos-grid th[data-col-id="${col.id}"],
                    body #pos-grid td[data-col-id="${col.id}"] {
                        display: none !important;
                    }
                `;
            } else {
                let pctW = ((colPxMap[col.id] || 95) / totalPxW * 100).toFixed(2) + '%';
                let widthCss = `width: ${pctW} !important; min-width: 0 !important; max-width: ${pctW} !important;`;
                let align = (col.id === 'item' || col.id === 'col_item') ? 'center' : (col.align ? col.align : globalAlign);
                let fontSize = col.fontSize ? (String(col.fontSize).replace('px','') + 'px') : globalSize;
                let colColorRaw = String(col.color ? col.color : globalColorRaw).trim();
                let colColorLc = colColorRaw.toLowerCase();
                let isDefDarkClr = ['#ffffff', '#fff', '#ffdc7a', '#facc15', '#fe9095', '#38bdf8', '#94a3b8'].includes(colColorLc) && !col.customColor;
                let darkColor = (colColorLc === '#ffffff' || colColorLc === '#fff') ? '#ffffff' : colColorRaw;
                let lightColor = isDefDarkClr ? '#120500' : ((colColorLc === '#ffffff' || colColorLc === '#fff') ? '#120500' : colColorRaw);
                let fontWeight = col.fontWeight ? col.fontWeight : globalWeight;
                let flexJustify = (align === 'center') ? 'center' : ((align === 'right') ? 'flex-start' : 'flex-end');
                
                css += `
                    html body #purchase-editor-view #pos-grid#pos-grid thead tr th[data-col-id="${col.id}"],
                    html body #purchase-editor-view #pos-grid#pos-grid thead tr th[data-col-id="${col.id}"] span {
                        display: table-cell !important; ${widthCss} text-align: ${align} !important;
                        color: ${darkColor} !important; -webkit-text-fill-color: ${darkColor} !important;
                        font-size: ${fontSize} !important; font-weight: ${fontWeight === 'normal' ? '800' : fontWeight} !important;
                    }
                    html body #purchase-editor-view #pos-grid#pos-grid thead tr th[data-col-id="${col.id}"] span { display: inline !important; width: auto !important; max-width: none !important; }
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] {
                        display: table-cell !important; ${widthCss} text-align: ${align} !important;
                        color: ${darkColor} !important; -webkit-text-fill-color: ${darkColor} !important;
                        font-size: ${fontSize} !important; font-weight: ${fontWeight} !important;
                    }
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input.is-zero-val:not(:focus),
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input:hover,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input:focus,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select.is-default-hint:not(:focus),
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select:hover,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select:focus,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .avail-val,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .avail-val.is-zero-val,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .total-val,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .total-val.is-zero-val,
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .row-num {
                        text-align: ${align} !important; text-align-last: ${align} !important; justify-content: ${flexJustify} !important;
                        color: ${darkColor} !important; -webkit-text-fill-color: ${darkColor} !important;
                        font-size: ${fontSize} !important; font-weight: ${fontWeight} !important;
                        width: 100% !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box !important;
                    }
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid thead tr th[data-col-id="${col.id}"],
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid thead tr th[data-col-id="${col.id}"] span {
                        color: ${lightColor} !important; -webkit-text-fill-color: ${lightColor} !important;
                        font-size: ${fontSize} !important; font-weight: ${fontWeight === 'normal' ? '900' : fontWeight} !important; text-align: ${align} !important;
                    }
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"],
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input.is-zero-val:not(:focus),
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input:hover,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] input.g-input:focus,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select.is-default-hint:not(:focus),
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select:hover,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] select.g-select:focus,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .total-val,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .total-val.is-zero-val,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .avail-val,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .avail-val.is-zero-val,
                    :root.light-theme body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"] .row-num {
                        color: ${lightColor} !important; -webkit-text-fill-color: ${lightColor} !important;
                        font-size: ${fontSize} !important; font-weight: ${fontWeight === 'normal' ? '400' : fontWeight} !important;
                        text-align: ${align} !important; text-align-last: ${align} !important; justify-content: ${flexJustify} !important;
                    }
                    html body #purchase-editor-view #pos-grid#pos-grid tbody tr td[data-col-id="${col.id}"]:not([data-col-id="item"]):not([data-col-id="action"]) > div {
                        display: flex; justify-content: ${flexJustify} !important; align-items: center;
                    }
                `;
            }
        });
        
        style.innerHTML = css;
        if (document.body) document.body.appendChild(style);
        if (window.syncInvoiceFaintHintsAndZeros) window.syncInvoiceFaintHintsAndZeros(document);

        // DOM Reordering & Header Name Synchronization
        const table = document.getElementById('pos-grid');
        if (!table) return;
        cfg.columns.forEach(col => {
            const fSz = col.fontSize ? (String(col.fontSize).replace('px','') + 'px') : globalSize;
            const fWt = col.fontWeight ? col.fontWeight : globalWeight;
            table.querySelectorAll(`tbody td[data-col-id="${col.id}"], tbody td[data-col-id="${col.id}"] input, tbody td[data-col-id="${col.id}"] select, tbody td[data-col-id="${col.id}"] .total-val, tbody td[data-col-id="${col.id}"] .avail-val, tbody td[data-col-id="${col.id}"] .g-readonly, tbody td[data-col-id="${col.id}"] .row-num`).forEach(el => {
                el.style.setProperty('font-size', fSz, 'important');
                el.style.setProperty('font-weight', fWt, 'important');
            });
        });

        // Reorder thead & sync column header names
        const theadTr = table.querySelector('thead tr');
        if (theadTr) {
            cfg.columns.forEach(col => {
                const th = theadTr.querySelector(`th[data-col-id="${col.id}"]`);
                if (th) {
                    if (col.name && col.id !== 'price' && col.id !== 'total') {
                        const resizer = th.querySelector('.col-resizer');
                        th.textContent = col.name;
                        if (resizer) th.appendChild(resizer);
                    }
                    theadTr.appendChild(th);
                }
            });
        }

        // Reorder tbody
        const tbodyRows = table.querySelectorAll('tbody tr');
        tbodyRows.forEach(tr => {
            if (tr.children.length === 1 && tr.children[0].colSpan > 1) return;
            cfg.columns.forEach(col => {
                const td = tr.querySelector(`td[data-col-id="${col.id}"]`);
                if (td) {
                    tr.appendChild(td);
                }
            });
        });
        
        // Reorder tfoot (if any)
        const tfootTr = table.querySelector('tfoot tr');
        if (tfootTr && tfootTr.children.length > 1) {
            cfg.columns.forEach(col => {
                const td = tfootTr.querySelector(`th[data-col-id="${col.id}"], td[data-col-id="${col.id}"]`);
                if (td) {
                    tfootTr.appendChild(td);
                }
            });
        }

        if (typeof makeTableResizable === 'function') makeTableResizable();
        if (typeof window.autoFitGridCells === 'function') {
            requestAnimationFrame(() => {
                window.autoFitGridCells();
                if (typeof window.alignGrandTotalUnderTotalColumn === 'function') window.alignGrandTotalUnderTotalColumn();
            });
        }
    };

    window.addEventListener('resize', () => {
        if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
        if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
    });
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => {
            if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
            if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
        }, 180);
    });





    window.saveGridConfigToDB = async function(config) {
        if (!config || !config.grid_id) return;
        try {
            const res = await fetch('api/save_grid_config.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ grid_id: config.grid_id, config: config })
            });
            const data = await res.json();
            if (data && data.status === 'success') {
                console.log("Grid config saved to DB.");
                // Update localStorage backup if you want
                localStorage.setItem('erp_grid_config_' + config.grid_id, JSON.stringify(config));
            } else {
                console.error("Failed to save grid config", data);
            }
        } catch (e) {
            console.error("Error saving grid config:", e);
        }
    };



        window.openGridSettingsModal = function(targetColId) {
        const ctxMenu = document.getElementById('col-context-menu');
        if (ctxMenu) ctxMenu.style.display = 'none';
        if (!window.CurrentGridConfig || !Array.isArray(window.CurrentGridConfig.columns) || !window.CurrentGridConfig.columns.length) {
            window.CurrentGridConfig = JSON.parse(JSON.stringify(DEFAULT_GRID_CONFIG));
        }
        window.CurrentGridConfig.columns = window.CurrentGridConfig.columns.filter(c => c && !['fcprice', 'fctotal'].includes(String(c.id)));
        tempGridConfig = JSON.parse(JSON.stringify(window.CurrentGridConfig));
        try {
            if(document.getElementById('grid-setting-font-family')) document.getElementById('grid-setting-font-family').value = tempGridConfig.fontFamily || "'Cairo', sans-serif";
            if(document.getElementById('grid-setting-font-size')) document.getElementById('grid-setting-font-size').value = tempGridConfig.fontSize || 16;
            if(document.getElementById('grid-setting-font-weight')) document.getElementById('grid-setting-font-weight').value = tempGridConfig.fontWeight || 'normal';
            if(document.getElementById('grid-setting-font-color')) document.getElementById('grid-setting-font-color').value = tempGridConfig.fontColor || '#ffffff';
            if(document.getElementById('grid-setting-align')) document.getElementById('grid-setting-align').value = tempGridConfig.align || 'center';
            if(document.getElementById('grid-setting-decimals')) document.getElementById('grid-setting-decimals').value = tempGridConfig.decimalPlaces !== undefined ? tempGridConfig.decimalPlaces : 2;
            if(document.getElementById('grid-setting-thousand-sep')) document.getElementById('grid-setting-thousand-sep').value = tempGridConfig.thousandSep || ',';
            const pickId = targetColId || window._lastRightClickedColId || '';
            const foundIdx = pickId ? tempGridConfig.columns.findIndex(c => String(c.id) === String(pickId)) : -1;
            selectedColIndex = foundIdx >= 0 ? foundIdx : 0;
            if (typeof renderModalColumnsList === 'function') renderModalColumnsList();
            if (typeof populateSelectedColPanel === 'function') populateSelectedColPanel();
        } catch (_mErr) { console.warn('Grid modal populate warn:', _mErr); }
        const mEl = document.getElementById('grid-settings-modal');
        if (mEl) {
            if (mEl.parentElement !== document.body) document.body.appendChild(mEl);
            mEl.classList.add('active', 'visible');
            mEl.style.setProperty('display', 'flex', 'important');
            mEl.style.setProperty('justify-content', 'center', 'important');
            mEl.style.setProperty('align-items', 'center', 'important');
            mEl.style.setProperty('padding', '10px 14px', 'important');
            mEl.style.setProperty('background', 'rgba(2,6,23,0.45)', 'important');
            mEl.style.setProperty('opacity', '1', 'important');
            mEl.style.setProperty('visibility', 'visible', 'important');
            mEl.style.setProperty('pointer-events', 'auto', 'important');
            mEl.style.setProperty('z-index', '2147483640', 'important');
            const panel = mEl.querySelector('.glass-panel');
            if (panel) {
                panel.style.setProperty('pointer-events', 'auto', 'important');
                panel.style.setProperty('width', 'min(920px, 95vw)', 'important');
                panel.style.setProperty('max-width', '95vw', 'important');
                panel.style.setProperty('max-height', '90vh', 'important');
                panel.style.setProperty('padding', '12px 16px', 'important');
                panel.style.setProperty('overflow', 'hidden', 'important');
                panel.style.setProperty('display', 'flex', 'important');
                panel.style.setProperty('flex-direction', 'column', 'important');
                panel.style.setProperty('box-shadow', '0 16px 45px rgba(0,0,0,0.52)', 'important');
                const hdr = panel.firstElementChild;
                if (hdr && !hdr._dragBound) {
                    hdr._dragBound = true;
                    hdr.style.cursor = 'move';
                    hdr.title = 'اسحب لتحريك النافذة بعيداً عن الجدول';
                    hdr.addEventListener('mousedown', function(ev) {
                        if (ev.target && ev.target.closest && ev.target.closest('button,input,select')) return;
                        ev.preventDefault();
                        const r = panel.getBoundingClientRect();
                        panel.style.setProperty('position', 'fixed', 'important');
                        panel.style.setProperty('left', r.left + 'px', 'important');
                        panel.style.setProperty('top', r.top + 'px', 'important');
                        panel.style.setProperty('right', 'auto', 'important');
                        panel.style.setProperty('bottom', 'auto', 'important');
                        const offX = ev.clientX - r.left, offY = ev.clientY - r.top;
                        const onMove = (mv) => {
                            panel.style.setProperty('left', Math.max(4, Math.min(window.innerWidth - 120, mv.clientX - offX)) + 'px', 'important');
                            panel.style.setProperty('top', Math.max(4, Math.min(window.innerHeight - 60, mv.clientY - offY)) + 'px', 'important');
                        };
                        const onUp = () => { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); };
                        document.addEventListener('mousemove', onMove);
                        document.addEventListener('mouseup', onUp);
                    });
                }
            }
            const bodyGrid = mEl.querySelector('.glass-panel > div:nth-child(2)');
            if (bodyGrid) {
                bodyGrid.style.setProperty('grid-template-columns', '0.9fr 1.35fr', 'important');
                bodyGrid.style.setProperty('gap', '12px', 'important');
                bodyGrid.style.setProperty('overflow-y', 'auto', 'important');
            }
        }
    };



    window.closeGridSettingsModal = function() {
        const mEl = document.getElementById('grid-settings-modal');
        if (mEl) {
            mEl.classList.remove('active', 'visible');
            mEl.style.setProperty('display', 'none', 'important');
        }
    };

    window.quickAlignGrid = function(alignMode) {
        window.CurrentGridConfig.align = alignMode;
        window.CurrentGridConfig.columns.forEach(col => {
            col.align = alignMode;
        });
        applyGridSettings();
        if (typeof renderGrid === 'function') renderGrid();
        saveGridConfigToDB(window.CurrentGridConfig);
        const menu = document.getElementById('col-context-menu');
        if (menu) menu.style.display = 'none';
        showToast(`تم ضبط المحاذاة إلى ${alignMode === 'right' ? 'اليمين' : alignMode === 'center' ? 'الوسط' : 'اليسار'}`, "success");
    };

    window.quickResetGrid = async function() {
        const menu = document.getElementById('col-context-menu');
        if (menu) menu.style.display = 'none';
        try {
            const res = await fetch('api/get_grid_config.php?grid_id=purchase_grid_default&_t=' + Date.now());
            const data = await res.json();
            if (data && data.config) {
                window.CurrentGridConfig = data.config;
                window.CurrentGridConfig.grid_id = 'purchase_grid';
            } else {
                window.CurrentGridConfig = JSON.parse(JSON.stringify(DEFAULT_GRID_CONFIG));
            }
        } catch(e) {
            window.CurrentGridConfig = JSON.parse(JSON.stringify(DEFAULT_GRID_CONFIG));
        }
        applyGridSettings();
        if (typeof renderGrid === 'function') renderGrid();
        if (typeof recalcAll === 'function') recalcAll();
        saveGridConfigToDB(window.CurrentGridConfig);
        if (tempGridConfig) {
            tempGridConfig = JSON.parse(JSON.stringify(window.CurrentGridConfig));
            if (typeof renderModalColumnsList === 'function') renderModalColumnsList();
            if (typeof populateSelectedColPanel === 'function') populateSelectedColPanel();
        }
        showToast("تم استعادة الضبط الافتراضي وحفظه في قاعدة البيانات بنجاح ✅", "success");
    };

    // 7. Column Header Dragging and Resizing
    function makeTableResizable() {
        const table = document.getElementById('pos-grid');
        if (!table) return;
        const row = table.querySelector('thead tr');
        const cols = row ? row.children : [];
        if (!cols) return;

        table.querySelectorAll('.col-resizer').forEach(r => r.remove());

        for (let i = 0; i < cols.length; i++) {
            const th = cols[i];
            const colId = th.getAttribute('data-col-id');
            if (colId === "col_del" || colId === "action") continue;

            const resizer = document.createElement('div');
            resizer.className = 'col-resizer';
            resizer.style.cssText = 'position:absolute; left:0; top:0; width:7px; height:100%; cursor:col-resize; user-select:none; z-index:15; transition: background-color 0.2s;';
            resizer.addEventListener('mouseenter', () => resizer.style.backgroundColor = 'rgba(56, 189, 248, 0.6)');
            resizer.addEventListener('mouseleave', () => resizer.style.backgroundColor = 'transparent');
            th.appendChild(resizer);

            let startX, startWidth;

            resizer.addEventListener('mousedown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                startX = e.clientX;
                startWidth = th.offsetWidth;

                function doDrag(ev) {
                    const dx = ev.clientX - startX;
                    const newWidth = Math.max(40, startWidth - dx); // RTL
                    
                    th.style.width = newWidth + 'px';
                    th.style.minWidth = newWidth + 'px';
                    th.style.maxWidth = newWidth + 'px';

                    const tds = table.querySelectorAll(`tbody td[data-col-id="${colId}"]`);
                    tds.forEach(td => {
                        td.style.width = newWidth + 'px';
                        td.style.minWidth = newWidth + 'px';
                        td.style.maxWidth = newWidth + 'px';
                    });
                }

                function stopDrag() {
                    document.removeEventListener('mousemove', doDrag);
                    document.removeEventListener('mouseup', stopDrag);

                    const cfg = window.CurrentGridConfig;
                    const colSetting = cfg.columns.find(c => String(c.id) === String(colId));
                    if (colSetting) {
                        colSetting.width = th.style.width;
                        applyGridSettings();
                        saveGridConfigToDB(cfg);
                    }
                }

                document.addEventListener('mousemove', doDrag);
                document.addEventListener('mouseup', stopDrag);
            });

            // Context Menu on Right Click (auto-select clicked column)
            th.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                window._lastRightClickedColId = colId;
                const menu = document.getElementById('col-context-menu');
                if (menu) {
                    const tEl = menu.querySelector('.grid-context-title');
                    const colObj = (window.CurrentGridConfig && window.CurrentGridConfig.columns || []).find(c => String(c.id) === String(colId));
                    if (tEl) tEl.textContent = '🛠️ تخصيص عمود: ' + ((colObj && colObj.label) || th.textContent.trim() || colId);
                    menu.style.display = 'block';
                    menu.style.left = Math.min(window.innerWidth - 260, e.clientX) + 'px';
                    menu.style.top = Math.min(window.innerHeight - 210, e.clientY) + 'px';
                }
            });
        }
        if (!table._tdCtxBound) {
            table._tdCtxBound = true;
            table.addEventListener('contextmenu', function(e) {
                const cell = e.target && e.target.closest ? e.target.closest('td[data-col-id]') : null;
                if (!cell) return;
                e.preventDefault();
                const cid = cell.getAttribute('data-col-id');
                window._lastRightClickedColId = cid;
                const menu = document.getElementById('col-context-menu');
                if (menu) {
                    const tEl = menu.querySelector('.grid-context-title');
                    const colObj = (window.CurrentGridConfig && window.CurrentGridConfig.columns || []).find(c => String(c.id) === String(cid));
                    if (tEl) tEl.textContent = '🛠️ تخصيص عمود: ' + ((colObj && colObj.label) || cid);
                    menu.style.display = 'block';
                    menu.style.left = Math.min(window.innerWidth - 260, e.clientX) + 'px';
                    menu.style.top = Math.min(window.innerHeight - 210, e.clientY) + 'px';
                }
            });
        }
    }

    // Close Context Menu on outside click
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('col-context-menu');
        if (menu && !menu.contains(e.target)) {
            menu.style.display = 'none';
        }
    });

    // Initialize Grid Config from SSR/DB once on page load (deduplicated)
    document.addEventListener('DOMContentLoaded', () => {
        loadGridConfigFromDB(false);
    });

    // Fallback on DBReady only if not yet hydrated
    document.addEventListener('DBReady', () => {
        if (!window._mgGridCfgMeta || !window._mgGridCfgMeta.purchase_grid || !window._mgGridCfgMeta.purchase_grid.appliedSsr) {
            loadGridConfigFromDB(false);
        }
    });
;

/* === js/screens/purchase-j3.js === */
(function initDesktopPurchaseMirrorSync() {
        let isSyncing = false;
        async function syncPurchaseWithMariaDB() {
            if (isSyncing) return;
            const purInput = document.getElementById('hdr-inv-no');
            const purSpan = document.getElementById('inv-number');
            const isCreatingNew = !window.currentViewedInvoiceNo || window.currentViewedInvoiceNo === '---';
            if (!navigator.onLine) {
                if (isCreatingNew && window.MagaiesOffline && typeof window.MagaiesOffline.peekNextSequentialNumber === 'function' && purInput && purSpan) {
                    if (!purInput.value || purInput.value === '---') {
                        const offNext = window.MagaiesOffline.peekNextSequentialNumber('purchase');
                        purInput.value = offNext;
                        purSpan.textContent = offNext;
                        if (typeof window.autoFitVoucherNumbers === 'function') window.autoFitVoucherNumbers();
                    }
                }
                return;
            }
            isSyncing = true;
            const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const timeoutId = controller ? setTimeout(() => controller.abort(), 6000) : null;
            try {
                if (window.MagaiesOffline && typeof window.MagaiesOffline.flushQueue === 'function') {
                    await window.MagaiesOffline.flushQueue();
                }
                const res = await fetch('api/mirror_sync.php?action=get_recent_purchases&_t=' + Date.now(), {
                    signal: controller ? controller.signal : undefined
                });
                if (timeoutId) clearTimeout(timeoutId);
                const data = await res.json();
                if (data && data.success && Array.isArray(data.purchases)) {
                    let localPurchases = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
                    if (!Array.isArray(localPurchases)) localPurchases = [];
                    let localMap = new Map();
                    localPurchases.forEach(inv => {
                        const no = inv && (inv.invoiceNo || inv.id);
                        if (no) localMap.set(String(no), inv);
                    });

                    let hasChanges = false;
                    data.purchases.forEach(serverInv => {
                        if (!serverInv || typeof serverInv !== 'object') return;
                        const pNo = String(serverInv.invoiceNo || serverInv.id || '').trim();
                        if (!pNo) return;
                        if (!localMap.has(pNo)) {
                            localPurchases.push(serverInv);
                            localMap.set(pNo, serverInv);
                            try { localStorage.setItem('erp_pur_' + pNo, JSON.stringify(serverInv)); } catch(e) {}
                            hasChanges = true;
                        } else {
                            const existing = localMap.get(pNo);
                            const merged = Object.assign({}, serverInv, existing);
                            if ((!merged.items || !merged.items.length) && Array.isArray(serverInv.items) && serverInv.items.length) {
                                merged.items = serverInv.items;
                                hasChanges = true;
                            }
                            if (existing.isOffline) {
                                merged.isOffline = false;
                                hasChanges = true;
                            }
                            localMap.set(pNo, merged);
                            try { localStorage.setItem('erp_pur_' + pNo, JSON.stringify(merged)); } catch(e) {}
                        }
                    });

                    if (hasChanges) {
                        const finalArr = Array.from(localMap.values());
                        localStorage.setItem('erp_purchase_invoices_v1', JSON.stringify(finalArr));
                        localStorage.setItem('erp_purchases_v1', JSON.stringify(finalArr));
                        localStorage.setItem('magaies_local_purchase_invoices_v1', JSON.stringify(finalArr));
                        window._cachedPurchaseInvoicesRaw = null;
                        window._cachedPurchaseList = null;
                        if (typeof loadHubTransactions === 'function' && typeof currentPurchaseView !== 'undefined' && currentPurchaseView === 'hub') {
                            loadHubTransactions();
                        }
                    }

                    if (data.nextPurchaseNo) {
                        window._mirrorNextPurchaseNo = data.nextPurchaseNo;
                    }
                    const bestNextPurNo = (typeof peekNextInvoiceNumber === 'function') ? peekNextInvoiceNumber() : (data.nextPurchaseNo || '');
                    if (isCreatingNew && bestNextPurNo && purInput && purSpan) {
                        if (purInput.value !== bestNextPurNo) {
                            purInput.value = bestNextPurNo;
                            purSpan.textContent = bestNextPurNo;
                            if (typeof window.autoFitVoucherNumbers === 'function') window.autoFitVoucherNumbers();
                        }
                    }
                }
            } catch(e) {
                console.warn('Desktop purchase mirror sync check:', e);
            } finally {
                isSyncing = false;
            }
        }
        window.initDesktopPurchaseMirrorSync = syncPurchaseWithMariaDB;

        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(syncPurchaseWithMariaDB, 400);
        });
                window.addEventListener('online', syncPurchaseWithMariaDB);
    })();

    // ═══════════════════════════════════════════════════════════════════════════════
    // 🏛️ الدستور الحاكم الشامل لشاشة المشتريات (purchase.php?action=direct)
    // 1. مرشد الشاشة المعزول والمفصل من الألف إلى الياء (خانات + أزرار + مسار التسميع)
    // 2. انسيابية المؤشر 60fps والتنقل بزر Enter واختصارات الكيبورد (Ctrl+S / F2)
    // 3. منع النقرات المزدوجة + طابور عدم الاتصال الذكي + التسميع اللحظي عبر BroadcastChannel
    // ═══════════════════════════════════════════════════════════════════════════════
    (function initPurchaseConstitutionEngine() {
        const headerOrder = [
            '#hdr-date',
            '#hdr-customer-search',
            '#hdr-currency',
            '#hdr-exchange-rate',
            '#hdr-warehouse',
            '#hdr-cost-center',
            '#hdr-description',
            '#quick-item-search'
        ];
        const addSuppOrder = ['#new-cust-name', '#new-cust-phone', '#new-cust-credit'];

        const addCustModalEl = document.getElementById('add-customer-modal');
        if (addCustModalEl && typeof MutationObserver !== 'undefined') {
            new MutationObserver(() => {
                if (addCustModalEl.classList.contains('active') || addCustModalEl.style.display === 'flex' || addCustModalEl.style.display === 'block') {
                    setTimeout(() => {
                        const nm = document.getElementById('new-cust-name');
                        if (nm) { try { nm.focus(); } catch (_e) {} }
                    }, 50);
                }
            }).observe(addCustModalEl, { attributes: true, attributeFilter: ['class', 'style'] });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const openModals = [
                    'add-customer-modal',
                    'grid-settings-modal',
                    'ocr-review-modal',
                    'barcode-scanner-modal',
                    'success-modal-overlay'
                ];
                for (const mId of openModals) {
                    const mEl = document.getElementById(mId);
                    if (mEl && (mEl.classList.contains('active') || (mEl.style.display && mEl.style.display !== 'none'))) {
                        e.preventDefault();
                        if (mId === 'barcode-scanner-modal' && typeof stopCameraScanner === 'function') {
                            stopCameraScanner();
                        } else if (typeof closeModal === 'function' && mEl.classList.contains('active')) {
                            closeModal(mId);
                        } else {
                            mEl.style.display = 'none';
                            mEl.classList.remove('active');
                        }
                        return;
                    }
                }
                ['customer-dropdown-list', 'quick-item-dropdown-list', 'share-popup-menu', 'auto-send-purchase-dropdown-menu'].forEach(ddId => {
                    const dd = document.getElementById(ddId);
                    if (dd && dd.style.display !== 'none') dd.style.display = 'none';
                });
                return;
            }

            if (addCustModalEl && (addCustModalEl.classList.contains('active') || addCustModalEl.style.display === 'flex')) {
                if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.altKey) {
                    const t = e.target;
                    const idx = addSuppOrder.findIndex(sel => t && t.matches(sel));
                    if (idx !== -1) {
                        e.preventDefault();
                        if (idx < addSuppOrder.length - 1) {
                            const nxt = document.querySelector(addSuppOrder[idx + 1]);
                            if (nxt) { nxt.focus(); if (typeof nxt.select === 'function') nxt.select(); }
                        } else if (typeof addNewCustomer === 'function') {
                            addNewCustomer();
                        }
                        return;
                    }
                }
                if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.key === 'س')) {
                    e.preventDefault();
                    if (typeof addNewCustomer === 'function') addNewCustomer();
                    return;
                }
            }

            const editorView = document.getElementById('purchase-editor-view');
            const isEditorVisible = editorView && editorView.style.display !== 'none';
            if (!isEditorVisible) return;

            // F10 or Ctrl+S => Save & Approve Invoice (with smooth mandatory field focus)
            if (e.key === 'F10' || ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.key === 'س'))) {
                e.preventDefault();
                if (typeof window.smartValidateAndSubmitPurchase === 'function') {
                    window.smartValidateAndSubmitPurchase();
                } else if (typeof submitInvoice === 'function') {
                    submitInvoice();
                }
                return;
            }
            // F2 => Focus Quick Item Search
            if (e.key === 'F2') {
                e.preventDefault();
                const qSearch = document.getElementById('quick-item-search');
                if (qSearch) { qSearch.focus(); qSearch.select(); }
                return;
            }
            // F4 => Quick Add Supplier Modal
            if (e.key === 'F4') {
                e.preventDefault();
                if (typeof openModal === 'function') openModal('add-customer-modal');
                return;
            }
            // F8 => Print Current Ezn (No Prices)
            if (e.key === 'F8') {
                e.preventDefault();
                if (typeof window.printPurchaseEznNoPrices === 'function') window.printPurchaseEznNoPrices();
                else if (typeof printCurrentInvoice === 'function') printCurrentInvoice();
                return;
            }
            // Enter Navigation across Header Fields
            if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.altKey) {
                const t = e.target;
                if (!t) return;
                const curIdx = headerOrder.findIndex(sel => t.matches(sel));
                if (curIdx !== -1 && curIdx < headerOrder.length - 1) {
                    // Allow customer dropdown selection if open, then move next
                    setTimeout(() => {
                        for (let i = curIdx + 1; i < headerOrder.length; i++) {
                            const nextEl = document.querySelector(headerOrder[i]);
                            if (nextEl && !nextEl.disabled && nextEl.offsetParent !== null) {
                                nextEl.focus();
                                if (typeof nextEl.select === 'function' && nextEl.tagName === 'INPUT') nextEl.select();
                                break;
                            }
                        }
                    }, 40);
                }
            }
        });

        // 🎯 Smooth Mandatory Field Auto-Focus & Visual Save Pulse (Order 4 & Order 8)
        window.smartValidateAndSubmitPurchase = function() {
            const custId = (document.getElementById('hdr-customer')?.value || '').trim();
            const custSearch = document.getElementById('hdr-customer-search');
            if (!custId && custSearch && !(custSearch.value || '').trim()) {
                custSearch.focus();
                custSearch.classList.add('input-error-shake');
                setTimeout(() => custSearch.classList.remove('input-error-shake'), 600);
                if (typeof showCustomerDropdown === 'function') showCustomerDropdown();
                if (typeof showToast === 'function') showToast('👤 يرجى اختيار المورد أولاً', 'warning', 2200);
                return;
            }
            const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];
            if (activeRows.length === 0) {
                const firstItemInp = document.querySelector('#pos-grid input[id^="item-search-"]') || document.getElementById('quick-item-search');
                if (firstItemInp) {
                    firstItemInp.focus();
                    if (typeof firstItemInp.select === 'function') firstItemInp.select();
                }
                if (typeof showToast === 'function') showToast('📦 يرجى اختيار صنف واحد على الأقل وتحديد الكمية', 'warning', 2200);
                return;
            }
            const saveBtn = document.getElementById('btn-submit-purchase-invoice');
            if (saveBtn) {
                saveBtn.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
                saveBtn.style.transform = 'scale(0.97)';
                saveBtn.style.boxShadow = '0 0 0 4px rgba(16, 185, 129, 0.55), 0 0 25px rgba(16, 185, 129, 0.8)';
                setTimeout(() => {
                    saveBtn.style.transform = '';
                    saveBtn.style.boxShadow = '';
                }, 500);
            }
            if (typeof submitInvoice === 'function') submitInvoice();
        };

        // 🔢 Auto-Select ANY Numeric Field on Focus (Order 4: التظليل التلقائي للأرقام)
        document.addEventListener('focusin', function(e) {
            const t = e.target;
            if (!t || t.tagName !== 'INPUT') return;
            const isNumericField = t.type === 'number' ||
                t.getAttribute('inputmode') === 'decimal' ||
                t.hasAttribute('data-qty-input') ||
                t.hasAttribute('data-price-input') ||
                t.classList.contains('num-input') ||
                t.classList.contains('tot-input') ||
                t.id === 'pay-cash-amount' ||
                t.id === 'new-cust-credit' ||
                t.id === 'hdr-exchange-rate' ||
                t.id.startsWith('t-') ||
                t.id.startsWith('pay-');
            if (isNumericField && !t.readOnly) {
                setTimeout(() => { try { t.select(); } catch(_e){} }, 10);
            }
        });

        // 🛡️ Double-Click Prevention across Purchase Action Buttons
        document.addEventListener('click', function(e) {
            const btn = e.target && e.target.closest('button[onclick*="submitInvoice"], button[onclick*="executeDeleteTransaction"], button[onclick*="postInvoice"]');
            if (!btn) return;
            if (btn.dataset.purBusy === '1') {
                e.stopImmediatePropagation();
                e.preventDefault();
                return;
            }
            btn.dataset.purBusy = '1';
            setTimeout(() => { delete btn.dataset.purBusy; }, 1400);
        }, true);

        // 🌐 Weak Internet (2G) Micro-Packet Auto-Flush & Sub-Second Mobile ↔ Laptop Live Sync (Order 2 & 3)
        let _isFlushingPurOffline = false;
        async function flushPurchaseOfflineQueue() {
            if (!navigator.onLine || _isFlushingPurOffline) return;
            _isFlushingPurOffline = true;
            try {
                if (window.MagaiesOffline && typeof window.MagaiesOffline.flushQueue === 'function') {
                    await window.MagaiesOffline.flushQueue();
                }
                let pq = JSON.parse(localStorage.getItem('erp_purchase_offline_queue_v1') || '[]');
                if (Array.isArray(pq) && pq.length > 0) {
                    const remaining = [];
                    for (const item of pq) {
                        if (!item || !item.payload) continue;
                        try {
                            const action = item.type === 'purchase_split' ? 'save_purchase_split' : 'save_purchase_invoice';
                            const res = await fetch('api/mirror_sync.php?action=' + action, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                keepalive: true,
                                body: JSON.stringify(item.payload)
                            }).then(r => r.json());
                            if (!res || !res.success) remaining.push(item);
                        } catch (_ef) {
                            remaining.push(item);
                        }
                    }
                    localStorage.setItem('erp_purchase_offline_queue_v1', JSON.stringify(remaining));
                    if (remaining.length === 0 && typeof showToast === 'function') {
                        showToast('☁️ تم مزامنة الفواتير المحفوظة أوفلاين مع السيرفر تلقائياً', 'success', 2000);
                    }
                }
                if (typeof window.initDesktopPurchaseMirrorSync === 'function') {
                    window.initDesktopPurchaseMirrorSync();
                }
            } catch (_eFlush) {} finally {
                _isFlushingPurOffline = false;
            }
        }
        window.addEventListener('online', flushPurchaseOfflineQueue);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) flushPurchaseOfflineQueue(); });
        if (navigator.connection && typeof navigator.connection.addEventListener === 'function') {
            navigator.connection.addEventListener('change', flushPurchaseOfflineQueue);
        }
        window.addEventListener('storage', function(ev) {
            if (!ev || !ev.key) return;
            if (ev.key.includes('erp_purchase') || ev.key.includes('erp_suppliers') || ev.key.includes('erp_items')) {
                window._cachedPurchaseInvoicesRaw = null;
                window._cachedPurchaseList = null;
                if (typeof loadHubTransactions === 'function' && typeof currentPurchaseView !== 'undefined' && currentPurchaseView === 'hub') {
                    loadHubTransactions();
                }
            }
        });
        setTimeout(flushPurchaseOfflineQueue, 2000);

        // ⚖️ Landed Cost Allocation Mode Toggle (Value vs Quantity)
        window.toggleLandedCostAllocationMode = function(forceMode) {
            const inp = document.getElementById('hdr-landed-cost-mode');
            const lbl = document.getElementById('lbl-landed-cost-mode');
            const btn = document.getElementById('btn-landed-cost-mode');
            if (!inp || !lbl) return;
            const nextMode = forceMode || (inp.value === 'qty' ? 'value' : 'qty');
            inp.value = nextMode;
            if (nextMode === 'qty') {
                lbl.textContent = 'بالكمية 📦';
                lbl.style.color = '#34d399';
                if (btn) {
                    btn.style.background = 'rgba(16, 185, 129, 0.14)';
                    btn.style.borderColor = 'rgba(16, 185, 129, 0.45)';
                    btn.style.color = '#a7f3d0';
                }
                if (!forceMode && typeof showToast === 'function') {
                    showToast('📦 تم ضبط توزيع مصاريف الترحيل والعمالة على الأصناف حسب (الكمية)', 'info', 2800);
                }
            } else {
                lbl.textContent = 'بالقيمة 💰';
                lbl.style.color = '#fde68a';
                if (btn) {
                    btn.style.background = 'rgba(56, 189, 248, 0.12)';
                    btn.style.borderColor = 'rgba(56, 189, 248, 0.35)';
                    btn.style.color = '#38bdf8';
                }
                if (!forceMode && typeof showToast === 'function') {
                    showToast('💰 تم ضبط توزيع مصاريف الترحيل والعمالة على الأصناف حسب (القيمة المالية)', 'info', 2800);
                }
            }
        };

        // 🛡️ Live 3-Way Matching Engine (Invoice vs GRN / Split Deliveries)
        window.updatePurchaseThreeWayMatchBadge = function() {
            const badge = document.getElementById('purchase-3way-match-badge');
            const iconEl = document.getElementById('purchase-3way-match-icon');
            const textEl = document.getElementById('purchase-3way-match-text');
            if (!badge || !textEl) return;

            const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim();
            const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];
            const invTotalQty = activeRows.reduce((s, r) => s + (parseFloat(r.quantity) || 0), 0);

            let linkedGrns = [];
            ['erp_grn_v1', 'erp_purchase_grn_v1', 'erp_split_deliveries_v1', 'erp_warehouse_receipts_v1'].forEach(k => {
                try {
                    const arr = JSON.parse(localStorage.getItem(k) || '[]');
                    if (Array.isArray(arr) && invNo && invNo !== '---') {
                        arr.forEach(g => {
                            if (g && !g.deleted && g.status !== 'cancelled' && (
                                String(g.invoiceNo) === invNo ||
                                String(g.refInvoice) === invNo ||
                                String(g.parentInvoiceNo) === invNo ||
                                String(g.purchaseInvoiceNo) === invNo
                            )) {
                                linkedGrns.push(g);
                            }
                        });
                    }
                } catch (_e) {}
            });

            if (linkedGrns.length > 0) {
                let grnTotalQty = 0;
                linkedGrns.forEach(g => {
                    if (Array.isArray(g.items)) {
                        g.items.forEach(it => { grnTotalQty += (parseFloat(it.receivedQty ?? it.qty ?? it.quantity ?? 0) || 0); });
                    } else {
                        grnTotalQty += (parseFloat(g.totalQty ?? g.qty ?? 0) || 0);
                    }
                });
                const diff = Math.abs(invTotalQty - grnTotalQty);
                if (diff < 0.001 || grnTotalQty === 0) {
                    badge.style.background = 'rgba(16, 185, 129, 0.16)';
                    badge.style.borderColor = 'rgba(16, 185, 129, 0.45)';
                    badge.style.color = '#34d399';
                    if (iconEl) iconEl.textContent = '✅';
                    textEl.textContent = `المطابقة الثلاثية: مطابقة مع إذن الاستلام (${linkedGrns.length}) بنسبة 100%`;
                } else {
                    badge.style.background = 'rgba(245, 158, 11, 0.18)';
                    badge.style.borderColor = 'rgba(245, 158, 11, 0.5)';
                    badge.style.color = '#fbbf24';
                    if (iconEl) iconEl.textContent = '⚠️';
                    textEl.textContent = `المطابقة الثلاثية: الفاتورة (${invTotalQty}) ≠ المستلم مخزنياً (${grnTotalQty})`;
                }
            } else {
                badge.style.background = 'rgba(16, 185, 129, 0.12)';
                badge.style.borderColor = 'rgba(16, 185, 129, 0.35)';
                badge.style.color = '#34d399';
                if (iconEl) iconEl.textContent = '🛡️';
                textEl.textContent = activeRows.length > 0
                    ? `المطابقة الثلاثية: توريد مخزني مباشر (${activeRows.length} صنف / إجمالي كمية ${invTotalQty} متطابق 100%)`
                    : 'المطابقة الثلاثية: توريد مخزني مباشر (متطابق 100%)';
            }
        };

        window.inspectThreeWayMatchDetails = function() {
            window.updatePurchaseThreeWayMatchBadge();
            const txt = document.getElementById('purchase-3way-match-text')?.textContent || '';
            if (typeof showToast === 'function') {
                showToast(`🛡️ ${txt}`, 'info', 4000);
            }
        };

        document.addEventListener('input', function(e) {
            if (e.target && e.target.closest('#purchase-editor-view')) {
                window.updatePurchaseThreeWayMatchBadge();
            }
        });

        // 📈 Smart Purchase Price Variance Alert (>10% above lastPurchaseCost)
        document.addEventListener('change', function(e) {
            const inp = e.target;
            if (!inp || !inp.closest('#pos-grid td[data-col-id="price"]')) return;
            try {
                const tr = inp.closest('tr');
                if (!tr) return;
                const rowIdx = Array.from(tr.parentElement.children).indexOf(tr);
                const rowObj = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows[rowIdx] : null;
                if (!rowObj || !rowObj.itemId) return;
                const itemsList = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS : JSON.parse(localStorage.getItem('erp_items_v1') || '[]');
                const itemObj = itemsList.find(i => String(i.id) === String(rowObj.itemId));
                if (!itemObj) return;
                const prevCost = parseFloat(itemObj.lastPurchaseCost || itemObj.costPrice || itemObj.cost || 0) || 0;
                const newPrice = parseFloat(String(inp.value).replace(/,/g, '')) || 0;
                if (prevCost > 0 && newPrice > prevCost * 1.10) {
                    const diffPct = Math.round(((newPrice - prevCost) / prevCost) * 100);
                    if (typeof showToast === 'function') {
                        showToast(`⚠️ تنبيه انحراف سعر: سعر شراء (${itemObj.name}) زاد بنسبة +${diffPct}% عن آخر تكلفة (${prevCost.toLocaleString()})`, 'warning', 4200);
                    }
                }
            } catch (_eVar) {}
        });

        // 🔄 One-Click Proforma-to-Direct Purchase Invoice Converter
        window.convertProformaToDirectInvoice = function() {
            if (typeof currentPurchaseType !== 'undefined') currentPurchaseType = 'direct';
            window.currentViewedInvoiceNo = null;
            const nextNo = (typeof peekNextInvoiceNumber === 'function') ? peekNextInvoiceNumber('direct') : (window._mirrorNextPurchaseNo || 'P2600001');
            const invSpan = document.getElementById('inv-number');
            const invInput = document.getElementById('hdr-inv-no');
            const invLbl = document.getElementById('hdr-inv-label');
            if (invSpan) invSpan.textContent = nextNo;
            if (invInput) invInput.value = nextNo;
            if (invLbl) invLbl.textContent = 'الرقم:';
            const payPanel = document.getElementById('payment-panel');
            if (payPanel) payPanel.style.display = 'block';
            if (typeof showToast === 'function') {
                showToast(`✅ تم تحويل العرض المبدئي إلى فاتورة مشتريات فعلية رقم #${nextNo} — جاهزة للحفظ والاعتماد`, 'success', 3800);
            }
        };

        window.convertHubProformaToDirect = function(invNo) {
            if (typeof editHubTransaction === 'function') {
                editHubTransaction(invNo);
                setTimeout(() => {
                    if (typeof window.convertProformaToDirectInvoice === 'function') {
                        window.convertProformaToDirectInvoice();
                    }
                }, 120);
            }
        };

        setTimeout(window.updatePurchaseThreeWayMatchBadge, 900);

        // 🛡️ Inline Non-Blocking Delete / Clear Confirmation (Zero native confirm/alert)
        window.handleSafePurchaseDeleteOrClear = function(btn) {
            const curNo = String(window.currentViewedInvoiceNo || (typeof currentViewedInvoiceNo !== 'undefined' ? currentViewedInvoiceNo : '') || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
            const isSavedExisting = !!(window.currentViewedInvoiceNo || (typeof currentViewedInvoiceNo !== 'undefined' && currentViewedInvoiceNo) || (curNo && curNo !== '---' && typeof getPurchaseInvoicesList === 'function' && (getPurchaseInvoicesList() || []).some(inv => inv && (String(inv.invoiceNo) === curNo || String(inv.id) === curNo))));
            if (isSavedExisting && typeof confirmDeleteTransaction === 'function') {
                if (!window.currentViewedInvoiceNo && curNo && curNo !== '---') window.currentViewedInvoiceNo = curNo;
                confirmDeleteTransaction();
                return;
            }
            const lbl = btn ? btn.querySelector('.del-btn-label') : null;
            if (btn && btn.dataset.confirmClear !== '1') {
                btn.dataset.confirmClear = '1';
                if (lbl) lbl.textContent = 'تأكيد المسح؟';
                if (typeof showToast === 'function') {
                    showToast('⚠️ اضغط مرة أخرى خلال 3 ثوانٍ لتأكيد تفريغ الفاتورة الحالية', 'warning', 2800);
                }
                setTimeout(() => {
                    if (btn) delete btn.dataset.confirmClear;
                    if (lbl) lbl.textContent = 'حذف';
                }, 3200);
                return;
            }
            if (btn) delete btn.dataset.confirmClear;
            if (lbl) lbl.textContent = 'حذف';
            if (typeof onSuccessNewInvoice === 'function') {
                onSuccessNewInvoice(false);
            }
            if (typeof showToast === 'function') {
                showToast('🧹 تم تفريغ حقول الفاتورة وتجهيز فاتورة جديدة', 'info', 2200);
            }
        };

        // 🛡️ Unsaved Invoice Guard (beforeunload protection when active rows exist)
        window.addEventListener('beforeunload', function(e) {
            try {
                const editorEl = document.getElementById('purchase-editor-view');
                if (!editorEl || editorEl.style.display === 'none') return;
                if (window.currentViewedInvoiceNo) return;
                const hasUnsavedRows = (typeof rows !== 'undefined' && Array.isArray(rows)) &&
                    rows.some(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0);
                if (hasUnsavedRows) {
                    try { if (typeof saveDraft === 'function') saveDraft(true); } catch (_ed) {}
                    e.preventDefault();
                    e.returnValue = '';
                }
            } catch (_eb) {}
        });

        if (typeof BroadcastChannel !== 'undefined') {
            try {
                const purSyncChannel = new BroadcastChannel('magaiees_sync_channel');
                purSyncChannel.onmessage = function(ev) {
                    const msg = ev && ev.data;
                    if (!msg) return;
                    if (msg.module === 'master_data' || msg.type === 'master_data_saved' || msg.type === 'purchase_invoice_saved' || msg.type === 'purchase_invoice_deleted') {
                        window._cachedPurchaseInvoicesRaw = null;
                        window._cachedPurchaseList = null;
                        if (typeof loadHubTransactions === 'function' && typeof currentPurchaseView !== 'undefined' && currentPurchaseView === 'hub') {
                            loadHubTransactions();
                        }
                    }
                };
            } catch (_ebc) {}
        }

        // === 8. Smart Supplier Proposals: Last Supply Badge, 1-Click Clone Last Invoice & Credit Limit Scheduler ===
        window.getPurchaseHistoryPool = function() {
            if (typeof getPurchaseInvoicesList === 'function') {
                const list = getPurchaseInvoicesList();
                if (Array.isArray(list) && list.length > 0) return list;
            }
            let pool = [];
            ['erp_purchase_invoices_v1', 'erp_purchases_v5', 'magaies_local_purchase_invoices_v1'].forEach(k => {
                try {
                    const arr = JSON.parse(localStorage.getItem(k) || '[]');
                    if (Array.isArray(arr)) pool = pool.concat(arr);
                } catch (_e) {}
            });
            return pool;
        };

        window.resolvePurItemMeta = function(row) {
            if (!row) return { id: '', code: '', name: '', unit: 'قطعة', cost: 0 };
            const itemsList = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS : [];
            const found = itemsList.find(i => String(i.id) === String(row.itemId));
            return {
                id: row.itemId || (found ? found.id : ''),
                code: row.itemCode || (found ? (found.code || found.id) : ''),
                name: row.itemName || (found ? found.name : ''),
                unit: row.selectedUnit || row.unitName || (found ? (found.baseUnit || found.mainUnit || found.unit || 'قطعة') : 'قطعة'),
                cost: parseFloat(found ? (found.lastPurchaseCost || found.costPrice || found.price || 0) : 0) || 0
            };
        };

        window.findSupplierLastItemHistory = function(supplierId, supplierName, itemId, itemName) {
            const pool = window.getPurchaseHistoryPool();
            const norm = window.normHubAr || function(t) { return String(t || '').trim().toLowerCase(); };
            const targetSupName = norm(supplierName);
            const targetItemName = norm(itemName);

            let bestSameSupplier = null;
            let bestAnySupplier = null;

            for (let i = pool.length - 1; i >= 0; i--) {
                const inv = pool[i];
                if (!inv || !Array.isArray(inv.items)) continue;
                const invSupId = inv.supplierId || inv.vendorId || inv.customerId || inv.supplier_id || '';
                const invSupName = norm(inv.supplierName || inv.supplier || inv.vendorName || inv.customerName || '');
                const isSameSup = (supplierId && String(invSupId) === String(supplierId)) ||
                                  (targetSupName && invSupName && invSupName === targetSupName);
                const invDate = String(inv.date || inv.invoiceDate || inv.invoice_date || inv.created_at || '').split(' ')[0] || '—';

                for (let j = 0; j < inv.items.length; j++) {
                    const it = inv.items[j];
                    if (!it) continue;
                    const itId = it.itemId || it.item_id || it.id || '';
                    const itName = norm(it.itemName || it.item_name || it.name || '');
                    const matchItem = (itemId && String(itId) === String(itemId)) ||
                                      (targetItemName && itName && itName === targetItemName);
                    if (!matchItem) continue;
                    const price = parseFloat(it.price || it.unit_price || it.cost || 0) || 0;
                    if (price <= 0) continue;
                    const rec = {
                        price: price,
                        date: invDate,
                        qty: parseFloat(it.quantity || it.qty || 1) || 1,
                        unit: it.selectedUnit || it.unitName || it.unit || '',
                        invoiceNo: inv.invoiceNo || inv.invoice_number || inv.id || '',
                        sameSupplier: isSameSup
                    };
                    if (isSameSup && !bestSameSupplier) bestSameSupplier = rec;
                    if (!bestAnySupplier) bestAnySupplier = rec;
                    if (bestSameSupplier) break;
                }
                if (bestSameSupplier) break;
            }
            return bestSameSupplier || bestAnySupplier || null;
        };

        window.refreshSupplierLastSupplyHints = function() {
            if (typeof rows === 'undefined' || !Array.isArray(rows)) return;
            const supId = document.getElementById('hdr-customer')?.value || '';
            const supName = document.getElementById('hdr-customer-search')?.value || '';

            rows.forEach(function(row) {
                if (!row) return;
                const itemInput = document.getElementById('item-search-' + row.id);
                if (!itemInput || !itemInput.parentElement) return;
                let badge = itemInput.parentElement.querySelector('.supplier-last-supply-badge');

                const meta = window.resolvePurItemMeta(row);
                if (!meta.id && !meta.name) {
                    if (badge) badge.style.display = 'none';
                    return;
                }

                const hist = window.findSupplierLastItemHistory(supId, supName, meta.id, meta.name);
                const fallbackPrice = meta.cost;

                if (!hist && !(fallbackPrice > 0)) {
                    if (badge) badge.style.display = 'none';
                    return;
                }

                if (!badge) {
                    badge = document.createElement('div');
                    badge.className = 'supplier-last-supply-badge';
                    badge.style.cssText = 'display:flex; align-items:center; gap:6px; margin-top:3px; padding:2px 7px; border-radius:6px; font-size:0.71rem; font-weight:900; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.35); color:#10b981; cursor:pointer; width:fit-content; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;';
                    itemInput.parentElement.appendChild(badge);
                }

                const lastPrice = hist ? hist.price : parseFloat(fallbackPrice);
                const lastDate = hist ? hist.date : 'سعر أساسي';
                const tagLabel = (hist && hist.sameSupplier) ? 'من نفس المورد' : (hist ? 'آخر توريد عام' : 'تكلفة البطاقة');
                const fmtPrice = (typeof fmtNum === 'function') ? fmtNum(lastPrice) : lastPrice.toLocaleString('en-US');

                badge.style.display = 'inline-flex';
                badge.title = 'اضغط لتطبيق سعر آخر شراء (' + fmtPrice + ')';
                badge.innerHTML = '<span>📅 ' + lastDate + ' (' + tagLabel + ')</span><span>•</span><span>💰 آخر شراء: <b>' + fmtPrice + '</b></span>';
                badge.onclick = function(ev) {
                    ev.stopPropagation();
                    if (typeof updateRow === 'function') {
                        updateRow(row.id, 'price', lastPrice);
                    } else {
                        row.price = lastPrice;
                    }
                    if (typeof renderGrid === 'function') renderGrid();
                    if (typeof recalcAll === 'function') recalcAll();
                    if (typeof showToast === 'function') showToast('تم تطبيق سعر آخر شراء: ' + fmtPrice, 'success');
                };
            });
        };

        window.cloneLastSupplierPurchaseInvoice = async function() {
            const supId = document.getElementById('hdr-customer')?.value || '';
            const supName = (document.getElementById('hdr-customer-search')?.value || '').trim();
            if (!supId && !supName) {
                if (typeof showToast === 'function') showToast('يرجى اختيار المورد أولاً لنسخ أصناف آخر فاتورة له', 'warning');
                const sInp = document.getElementById('hdr-customer-search');
                if (sInp) sInp.focus();
                return;
            }

            let pool = window.getPurchaseHistoryPool();
            const norm = window.normHubAr || function(t) { return String(t || '').trim().toLowerCase(); };
            const targetSupName = norm(supName);
            const defaultWh = document.getElementById('hdr-warehouse')?.value || '';

            let lastInv = null;
            for (let i = pool.length - 1; i >= 0; i--) {
                const inv = pool[i];
                if (!inv || !Array.isArray(inv.items) || inv.items.length === 0) continue;
                const invSupId = inv.supplierId || inv.vendorId || inv.customerId || inv.supplier_id || '';
                const invSupName = norm(inv.supplierName || inv.supplier || inv.vendorName || inv.customerName || '');
                if ((supId && String(invSupId) === String(supId)) || (targetSupName && invSupName && invSupName === targetSupName)) {
                    lastInv = inv;
                    break;
                }
            }

            if (!lastInv || !Array.isArray(lastInv.items) || lastInv.items.length === 0) {
                if (typeof showToast === 'function') showToast('لا توجد فاتورة مشتريات سابقة مسجلة لهذا المورد', 'info');
                return;
            }

            if (typeof rows !== 'undefined' && Array.isArray(rows)) {
                rows.length = 0;
                const itemsList = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS : [];
                lastInv.items.forEach(function(it) {
                    const rawId = it.itemId || it.item_id || it.id || '';
                    const rawName = norm(it.itemName || it.item_name || it.name || '');
                    let matchedItem = itemsList.find(x => String(x.id) === String(rawId));
                    if (!matchedItem && rawName) {
                        matchedItem = itemsList.find(x => norm(x.name) === rawName);
                    }
                    const finalItemId = matchedItem ? matchedItem.id : rawId;
                    const priceVal = parseFloat(it.price || it.unit_price || it.cost || (matchedItem ? matchedItem.costPrice || matchedItem.price : 0) || 0) || 0;
                    const qtyVal = parseFloat(it.quantity || it.qty || 1) || 1;
                    const unitVal = it.selectedUnit || it.unitName || it.unit || (matchedItem ? (matchedItem.baseUnit || matchedItem.mainUnit || matchedItem.unit || '') : '');
                    if (typeof rowIdCounter !== 'undefined') rowIdCounter++;
                    rows.push({
                        id: (typeof rowIdCounter !== 'undefined') ? rowIdCounter : (Date.now() + Math.floor(Math.random() * 1000)),
                        itemId: finalItemId,
                        quantity: qtyVal,
                        price: priceVal,
                        warehouseId: it.warehouseId || defaultWh,
                        costCenterId: it.costCenterId || '',
                        qrCode: it.qrCode || '',
                        selectedUnit: unitVal
                    });
                });
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                setTimeout(function() {
                    window.refreshSupplierLastSupplyHints();
                    window.checkSupplierCreditLimitAndSchedule();
                    const firstQty = document.querySelector('#grid-body [data-qty-input], #grid-body td[data-col-id="quantity"] input');
                    if (firstQty) { firstQty.focus(); firstQty.select(); }
                }, 60);
                if (typeof showToast === 'function') {
                    showToast('📋 تم نسخ (' + lastInv.items.length + ') أصناف من آخر فاتورة للمورد — عدّل الكميات فقط', 'success');
                }
            }
        };

        window.checkSupplierCreditLimitAndSchedule = function() {
            const alertBar = document.getElementById('supplier-credit-limit-alert-bar');
            if (!alertBar) return;

            const supId = document.getElementById('hdr-customer')?.value || '';
            const vendorsList = (typeof VENDORS !== 'undefined' && Array.isArray(VENDORS)) ? VENDORS : [];
            if (!supId || vendorsList.length === 0) {
                alertBar.style.display = 'none';
                return;
            }

            const sup = vendorsList.find(c => String(c.id) === String(supId));
            if (!sup) {
                alertBar.style.display = 'none';
                return;
            }

            const creditLimit = parseFloat(sup.creditLimit || sup.credit_limit || 0) || 0;
            const currentDebt = Math.max(0, parseFloat(sup.totalDebt || sup.balance || 0) || 0);
            const grandTotalText = (document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('t-grand-local')?.textContent || '0').replace(/[^0-9.-]/g, '');
            const grandTotal = parseFloat(grandTotalText) || 0;
            const paidCash = parseFloat(String(document.getElementById('pay-cash-amount')?.value || '0').replace(/,/g, '')) || 0;
            let paidBank = 0;
            document.querySelectorAll('#bank-transfers-list input[type="number"], #bank-transfers-list .bank-amount-input').forEach(el => {
                paidBank += (parseFloat(el.value) || 0);
            });
            const newCreditRemainder = Math.max(0, grandTotal - paidCash - paidBank);
            const projectedDebt = currentDebt + newCreditRemainder;

            if (creditLimit > 0 && projectedDebt > creditLimit && newCreditRemainder > 0) {
                const excess = projectedDebt - creditLimit;
                const fmtExcess = (typeof fmtNum === 'function') ? fmtNum(excess) : excess.toLocaleString('en-US');
                const fmtLimit = (typeof fmtNum === 'function') ? fmtNum(creditLimit) : creditLimit.toLocaleString('en-US');
                alertBar.style.display = 'flex';
                alertBar.innerHTML =
                    '<span>⚠️ تنبيه ائتماني: المديونية المتوقعة تتجاوز السقف الائتماني للمورد (' + fmtLimit + ') بمقدار <b>' + fmtExcess + '</b></span>' +
                    '<button type="button" onclick="window.scheduleSupplierCreditExcess(' + excess + ')" style="background:#ef4444; color:#fff; border:none; border-radius:6px; padding:3px 9px; font-size:0.73rem; font-weight:900; cursor:pointer;">📅 جدولة الدفعة وتغطية الفارق</button>';
            } else {
                alertBar.style.display = 'none';
            }
        };

        window.scheduleSupplierCreditExcess = function(excessAmount) {
            const payPanel = document.getElementById('payment-panel');
            if (payPanel) payPanel.style.display = 'block';
            const payLayout = document.getElementById('payment-layout');
            if (payLayout) payLayout.style.display = 'flex';
            const creditBtn = document.getElementById('toggle-credit');
            if (creditBtn && !creditBtn.classList.contains('active') && typeof togglePaymentSection === 'function') {
                togglePaymentSection('credit');
            }
            const cashBtn = document.getElementById('toggle-cash');
            if (cashBtn && !cashBtn.classList.contains('active') && typeof togglePaymentSection === 'function') {
                togglePaymentSection('cash');
            }
            const cashInp = document.getElementById('pay-cash-amount');
            if (cashInp && excessAmount > 0) {
                cashInp.value = Math.ceil(excessAmount);
                if (typeof onPaymentAmountInput === 'function') onPaymentAmountInput();
            }
            const dueDateInp = document.getElementById('pay-credit-due-date');
            if (dueDateInp) {
                const d = new Date();
                d.setDate(d.getDate() + 30);
                dueDateInp.value = d.toISOString().split('T')[0];
            }
            window.checkSupplierCreditLimitAndSchedule();
            if (typeof showToast === 'function') {
                showToast('📅 تم فتح جدولة الدفعة وتخصيص الفارق الائتماني وتحديد الاستحقاق (+30 يوماً)', 'success');
            }
        };

        const _origOnCustomerChange = window.onCustomerChange;
        if (typeof _origOnCustomerChange === 'function' && !_origOnCustomerChange._wrappedProposals) {
            window.onCustomerChange = function() {
                const r = _origOnCustomerChange.apply(this, arguments);
                setTimeout(function() {
                    window.refreshSupplierLastSupplyHints();
                    window.checkSupplierCreditLimitAndSchedule();
                }, 40);
                return r;
            };
            window.onCustomerChange._wrappedProposals = true;
        }

        setTimeout(function() {
            window.refreshSupplierLastSupplyHints();
            window.checkSupplierCreditLimitAndSchedule();
        }, 400);

        // === 10. Excel/CSV Export, A4 & 80mm Thermal Print, Barcode Labels & Journal Preview ===
        window.exportCurrentPurchaseInvoiceExcel = function() {
            const invNo = (document.getElementById('inv-number')?.textContent || 'PUR').trim();
            const supName = (document.getElementById('hdr-customer-search')?.value || 'مورد عام').trim();
            const invDate = (document.getElementById('hdr-date')?.value || '').trim();
            const cur = (document.getElementById('hdr-currency')?.value || 'SDG').trim();
            const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];
            if (activeRows.length === 0) {
                if (typeof showToast === 'function') showToast('لا توجد أصناف في الفاتورة لتصديرها إلى Excel', 'warning');
                return;
            }
            const csvRows = [
                ['رقم الفاتورة', invNo, 'التاريخ', invDate, 'المورد', supName, 'العملة', cur],
                [],
                ['#', 'كود الصنف', 'اسم الصنف', 'الوحدة', 'الكمية', 'سعر الوحدة', 'الإجمالي']
            ];
            activeRows.forEach((r, idx) => {
                const meta = window.resolvePurItemMeta(r);
                const q = parseFloat(r.quantity) || 0;
                const p = parseFloat(r.price) || 0;
                csvRows.push([
                    idx + 1,
                    meta.code,
                    meta.name,
                    meta.unit,
                    q,
                    p,
                    (q * p).toFixed(2)
                ]);
            });
            const grandTxt = (document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('t-grand-local')?.textContent || '0').trim();
            csvRows.push([]);
            csvRows.push(['', '', '', '', '', 'صافي الفاتورة الكلي', grandTxt]);

            const csvContent = '\uFEFF' + csvRows.map(row => row.map(c => '"' + String(c ?? '').replace(/"/g, '""') + '"').join(',')).join('\r\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Purchase_Invoice_' + invNo + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            if (typeof showToast === 'function') showToast('📊 تم تصدير فاتورة المشتريات إلى ملف Excel بنجاح', 'success');
        };

        window.exportPurchaseHubToExcel = function() {
            const trs = Array.from(document.querySelectorAll('#hub-transactions-body tr'));
            if (trs.length === 0) {
                if (typeof showToast === 'function') showToast('لا توجد فواتير معروضة حالياً لتصديرها', 'warning');
                return;
            }
            const csvRows = [['رقم الفاتورة', 'التاريخ', 'المورد', 'الأصناف', 'الإجمالي', 'الحالة', 'المخزن']];
            trs.forEach(tr => {
                const tds = tr.querySelectorAll('td');
                if (tds.length >= 7) {
                    csvRows.push([
                        tds[0].innerText.trim(),
                        tds[1].innerText.trim(),
                        tds[2].innerText.trim(),
                        tds[3].innerText.replace(/\s+/g, ' ').trim(),
                        tds[4].innerText.trim(),
                        tds[5].innerText.trim(),
                        tds[6].innerText.trim()
                    ]);
                }
            });
            const csvContent = '\uFEFF' + csvRows.map(row => row.map(c => '"' + String(c ?? '').replace(/"/g, '""') + '"').join(',')).join('\r\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Purchase_Registry_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            if (typeof showToast === 'function') showToast('📊 تم تصدير سجل المشتريات إلى Excel بنجاح', 'success');
        };

        window.printPurchaseHubReportA4 = function() {
            window.print();
        };

        window.printThermalPurchaseReceipt80mm = function() {
            const invNo = (document.getElementById('inv-number')?.textContent || 'PUR').trim();
            const supName = (document.getElementById('hdr-customer-search')?.value || 'مورد عام').trim();
            const invDate = (document.getElementById('hdr-date')?.value || '').trim();
            const cur = (document.getElementById('hdr-currency')?.value || 'SDG').trim();
            const grandTxt = (document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('t-grand-local')?.textContent || '0').trim();
            const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];

            const w = window.open('', '_blank', 'width=360,height=640');
            if (!w) {
                if (typeof printCurrentInvoice === 'function') printCurrentInvoice();
                return;
            }
            const rowsHtml = activeRows.map(r => {
                const meta = window.resolvePurItemMeta(r);
                const q = parseFloat(r.quantity) || 0;
                const p = parseFloat(r.price) || 0;
                return `<tr>
                    <td style="padding:4px 2px; border-bottom:1px dashed #94a3b8;">${meta.name}</td>
                    <td style="padding:4px 2px; text-align:center; border-bottom:1px dashed #94a3b8;">${q} ${meta.unit}</td>
                    <td style="padding:4px 2px; text-align:left; border-bottom:1px dashed #94a3b8; font-weight:800;">${(q * p).toLocaleString('en-US')}</td>
                </tr>`;
            }).join('');
            w.document.write(`<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><title>إيصال مشتريات #${invNo}</title>
                <style>
                    @page { size: 80mm auto; margin: 3mm; }
                    body { font-family: 'Cairo', 'Tajawal', sans-serif; width: 74mm; margin: 0 auto; color: #000; font-size: 12px; }
                    h3 { margin: 4px 0; text-align: center; font-size: 15px; }
                    .meta { font-size: 11px; border-top: 1.5px solid #000; border-bottom: 1.5px solid #000; padding: 5px 0; margin: 6px 0; }
                    table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
                    th { border-bottom: 1.5px solid #000; padding: 4px 2px; text-align: right; }
                    .tot { margin-top: 8px; padding-top: 6px; border-top: 2px solid #000; font-size: 14px; font-weight: 900; display: flex; justify-content: space-between; }
                </style></head><body onload="window.print(); setTimeout(()=>window.close(), 600);">
                <h3>🧾 إيصال فاتورة مشتريات</h3>
                <div class="meta">
                    <div><b>رقم الفاتورة:</b> ${invNo}</div>
                    <div><b>التاريخ:</b> ${invDate}</div>
                    <div><b>المورد:</b> ${supName}</div>
                </div>
                <table>
                    <thead><tr><th>الصنف</th><th style="text-align:center;">الكمية</th><th style="text-align:left;">الإجمالي</th></tr></thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
                <div class="tot"><span>الصافي (${cur}):</span><span>${grandTxt}</span></div>
            </body></html>`);
            w.document.close();
        };

        window.printPurchaseItemsBarcodeLabels = function() {
            const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows))
                ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0)
                : [];
            if (activeRows.length === 0) {
                if (typeof showToast === 'function') showToast('أضف أصنافاً أولاً لطباعة ملصقات الباركود الخاصة بها', 'warning');
                return;
            }
            const cur = (document.getElementById('hdr-currency')?.value || 'SDG').trim();
            const w = window.open('', '_blank', 'width=420,height=640');
            if (!w) return;
            const labelsHtml = activeRows.map(r => {
                const meta = window.resolvePurItemMeta(r);
                const code = String(meta.code || '1001').slice(0, 14);
                const qty = Math.max(1, Math.min(20, Math.round(parseFloat(r.quantity) || 1)));
                const price = (parseFloat(r.price) || 0).toLocaleString('en-US');
                return `<div style="border:1.5px solid #000; border-radius:6px; padding:6px 8px; margin:6px auto; width:52mm; text-align:center; page-break-inside:avoid;">
                    <div style="font-size:11px; font-weight:900; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${meta.name}</div>
                    <div style="font-family:monospace; font-size:15px; letter-spacing:3px; font-weight:900; margin:4px 0; border-top:2px solid #000; border-bottom:2px solid #000; padding:2px 0;">||| |||| || |||</div>
                    <div style="font-size:10px; font-weight:800;">#${code} • الكمية: ${qty} ${meta.unit}</div>
                    <div style="font-size:11px; font-weight:900; margin-top:2px;">السعر: ${price} ${cur}</div>
                </div>`;
            }).join('');
            w.document.write(`<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><title>ملصقات باركود المشتريات</title>
                <style>body{font-family:'Cairo','Tajawal',sans-serif; margin:0; padding:6px; color:#000;}</style>
                </head><body onload="window.print(); setTimeout(()=>window.close(), 600);">${labelsHtml}</body></html>`);
            w.document.close();
        };
    })();
;

/* === js/screens/purchase-j4.js === */
(function() {
            window._finStripCurrency = localStorage.getItem('pur_fin_strip_cur') || 'SDG';
            window.getFinStripCurrency = function() {
                const sel = document.getElementById('hdr-currency');
                return (sel && sel.value === 'USD') ? 'USD' : (window._finStripCurrency === 'USD' ? 'USD' : 'SDG');
            };
            window.convFinStripVal = function(sdgVal) {
                const n = parseFloat(sdgVal) || 0;
                if (window.getFinStripCurrency() === 'USD') {
                    const exRate = parseFloat(document.getElementById('hdr-exchange-rate')?.value) || parseFloat(window.SYSTEM_USD_RATE) || 5999;
                    return exRate > 0 ? parseFloat((n / exRate).toFixed(2)) : n;
                }
                return n;
            };
            window.syncFinStripCurrencyBtnUI = function(cur) {
                const btn = document.getElementById('fin-strip-currency-btn');
                if (!btn) return;
                const c = cur || window.getFinStripCurrency();
                btn.setAttribute('data-cur-mode', c);
                if (c === 'USD') {
                    btn.textContent = 'دولار ⇄';
                } else {
                    btn.textContent = 'جنيه ⇄';
                }
            };
            window.toggleFinStripCurrency = function() {
                window._finStripCurrency = (window.getFinStripCurrency() === 'SDG') ? 'USD' : 'SDG';
                try { localStorage.setItem('pur_fin_strip_cur', window._finStripCurrency); } catch (_e) {}
                window.syncFinStripCurrencyBtnUI(window._finStripCurrency);
                if (typeof window.onCustomerChange === 'function') window.onCustomerChange();
                if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
            };

            // 🛡️ Silent 3-Way Match Monitor: Badge stays hidden; alerts via toast ONLY on actual discrepancy
            let _last3WayMismatchKey = '';
            window.updatePurchaseThreeWayMatchBadge = function() {
                const badge = document.getElementById('purchase-3way-match-badge');
                if (badge) badge.style.setProperty('display', 'none', 'important');

                const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim();
                const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];
                const invTotalQty = activeRows.reduce((s, r) => s + (parseFloat(r.quantity) || 0), 0);

                let linkedGrns = [];
                ['erp_grn_v1', 'erp_purchase_grn_v1', 'erp_split_deliveries_v1', 'erp_warehouse_receipts_v1'].forEach(k => {
                    try {
                        const arr = JSON.parse(localStorage.getItem(k) || '[]');
                        if (Array.isArray(arr) && invNo && invNo !== '---') {
                            arr.forEach(g => {
                                if (g && !g.deleted && g.status !== 'cancelled' && (
                                    String(g.invoiceNo) === invNo ||
                                    String(g.refInvoice) === invNo ||
                                    String(g.parentInvoiceNo) === invNo ||
                                    String(g.purchaseInvoiceNo) === invNo
                                )) {
                                    linkedGrns.push(g);
                                }
                            });
                        }
                    } catch (_e) {}
                });

                if (linkedGrns.length > 0 && invTotalQty > 0) {
                    let grnTotalQty = 0;
                    linkedGrns.forEach(g => {
                        if (Array.isArray(g.items)) {
                            g.items.forEach(it => { grnTotalQty += (parseFloat(it.receivedQty ?? it.qty ?? it.quantity ?? 0) || 0); });
                        } else {
                            grnTotalQty += (parseFloat(g.totalQty ?? g.qty ?? 0) || 0);
                        }
                    });
                    const diff = Math.abs(invTotalQty - grnTotalQty);
                    if (grnTotalQty > 0 && diff >= 0.001) {
                        const key = `${invNo}:${invTotalQty}:${grnTotalQty}`;
                        if (_last3WayMismatchKey !== key && typeof showToast === 'function') {
                            _last3WayMismatchKey = key;
                            showToast(`⚠️ تنبيه خطأ في المطابقة الثلاثية: كمية الفاتورة (${invTotalQty}) لا تطابق المستلم مخزنياً (${grnTotalQty})`, 'warning', 4500);
                        }
                    } else {
                        _last3WayMismatchKey = '';
                    }
                }
            };

            // 🎯 Align Primary Grand Total Directly Underneath the Invoice "الجملة / الإجمالي" (data-col-id="total") Column
            let _purAlignRaf = 0, _purLastPadLeft = -1, _purLastColW = -1;
            window.alignGrandTotalUnderTotalColumn = function(immediate) {
                const runAlign = () => {
                    _purAlignRaf = 0;
                    try {
                        const table = document.getElementById('pos-grid');
                        const card = document.querySelector('#grid-foot .pur-compact-tot-card');
                        const dynLoc = document.getElementById('t-grand-dynamic-loc');
                        const dynFc = document.getElementById('t-grand-dynamic-fc');
                        if (!table || !card || !dynLoc || !dynFc) return;

                        const curEl = document.getElementById('hdr-currency');
                        const isSDG = (!curEl || curEl.value === 'SDG');
                        const primaryBox = isSDG ? dynLoc : dynFc;

                        const totalCol = table.querySelector('tbody tr td[data-col-id="total"]') || table.querySelector('thead tr th[data-col-id="total"]');
                        if (!totalCol) return;

                        const cardRect = card.getBoundingClientRect();
                        const totalRect = totalCol.getBoundingClientRect();
                        if (!cardRect.width || !totalRect.width) return;

                        const colW = Math.max(130, Math.round(totalRect.width));
                        if (colW !== _purLastColW) {
                            _purLastColW = colW;
                            primaryBox.style.setProperty('min-width', colW + 'px', 'important');
                        }
                        const boxW = primaryBox.offsetWidth || colW;
                        const targetBoxLeft = totalRect.left + ((totalRect.width - boxW) / 2);
                        const padLeft = Math.max(6, Math.round(targetBoxLeft - cardRect.left));
                        if (Math.abs(padLeft - _purLastPadLeft) >= 1) {
                            _purLastPadLeft = padLeft;
                            card.style.setProperty('padding-left', padLeft + 'px', 'important');
                        }
                    } catch (_e) {}
                };
                if (immediate === true) { if (_purAlignRaf) { cancelAnimationFrame(_purAlignRaf); _purAlignRaf = 0; } runAlign(); return; }
                if (!_purAlignRaf) _purAlignRaf = requestAnimationFrame(runAlign);
            };

            window.formatGrandTotalsDualSdgUsd = function() {
                const curEl = document.getElementById('hdr-currency');
                const isSDG = (!curEl || curEl.value === 'SDG');
                const exRate = parseFloat(document.getElementById('hdr-exchange-rate')?.value) || parseFloat(window.SYSTEM_USD_RATE) || 1;
                if (isSDG) document.body.classList.add('cur-sdg');
                else document.body.classList.remove('cur-sdg');

                const dynLoc = document.getElementById('t-grand-dynamic-loc');
                const dynFc = document.getElementById('t-grand-dynamic-fc');
                const tLocal = document.getElementById('t-grand-local');
                const tFc = document.getElementById('t-grand-fc');
                if (!dynLoc || !dynFc) return;

                const parseRaw = (txt) => parseFloat(String(txt || '0').replace(/[^0-9.-]/g, '')) || 0;
                let rawLocal = parseRaw(tLocal ? tLocal.textContent : '0');
                const rawFc = parseRaw(tFc ? tFc.textContent : '0');
                if (rawLocal === 0 && typeof rows !== 'undefined' && Array.isArray(rows) && rows.length) {
                    const rowsSum = rows.reduce((s, r) => s + ((parseFloat(r.price) || 0) * (parseFloat(r.quantity) || 0)), 0);
                    if (rowsSum > 0) rawLocal = rowsSum;
                }

                const sdgVal = isSDG ? rawLocal : (rawFc > 0 ? rawFc : (rawLocal * exRate));
                const usdVal = isSDG ? (rawFc > 0 ? rawFc : (exRate > 0 ? rawLocal / exRate : 0)) : rawLocal;

                const fmtSDG = Math.round(sdgVal).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                const fmtUSD = usdVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                dynLoc.classList.remove('hide-if-sdg');
                dynLoc.setAttribute('data-cur-unit', 'ج.س');
                if (dynLoc.textContent !== fmtSDG) {
                    dynLoc.textContent = fmtSDG;
                }
                const lenSdg = fmtSDG.length;
                const sdgPx = lenSdg > 15 ? 20 : (lenSdg > 11 ? 24 : 27);
                dynLoc.style.setProperty('font-size', sdgPx + 'px', 'important');

                dynFc.classList.remove('hide-if-sdg');
                dynFc.setAttribute('data-cur-unit', '$');
                if (dynFc.textContent !== fmtUSD) {
                    dynFc.textContent = fmtUSD;
                }
                const lenUsd = fmtUSD.length;
                const usdPx = lenUsd > 13 ? 19 : (lenUsd > 10 ? 22 : (isSDG ? 24 : 27));
                dynFc.style.setProperty('font-size', usdPx + 'px', 'important');

                // Order in RTL:
                // - When invoice is SDG: first USD (dynFc), then at the end directly under "الجملة" column -> SDG (dynLoc)
                // - When invoice is USD (or non-SDG): reversed -> first SDG (dynLoc), then at the end directly under "الجملة" column -> USD (dynFc)
                const valsWrap = dynLoc.parentElement;
                if (valsWrap && valsWrap === dynFc.parentElement) {
                    if (isSDG) {
                        if (valsWrap.firstElementChild !== dynFc) {
                            valsWrap.appendChild(dynFc);
                            valsWrap.appendChild(dynLoc);
                        }
                    } else {
                        if (valsWrap.firstElementChild !== dynLoc) {
                            valsWrap.appendChild(dynLoc);
                            valsWrap.appendChild(dynFc);
                        }
                    }
                }
                window.alignGrandTotalUnderTotalColumn();
            };
            window.syncTotalsVisibility = window.formatGrandTotalsDualSdgUsd;

            window.normalizePurchaseTfootLayout = function() {
                const tfoot = document.getElementById('grid-foot');
                if (!tfoot) return;
                const grandRow = document.getElementById('row-grand-total');
                const existingCardFast = grandRow ? grandRow.querySelector('.pur-compact-tot-card') : null;
                const togglesFast = document.getElementById('toggles-area');
                if (grandRow && grandRow.dataset.compactNormalized === '1' && existingCardFast && (!togglesFast || existingCardFast.contains(togglesFast))) {
                    window.formatGrandTotalsDualSdgUsd();
                    return;
                }
                tfoot.querySelectorAll('tr > td.hide-if-sdg').forEach(td => td.remove());
                tfoot.querySelectorAll('tr > td[colspan="13"]').forEach(td => td.setAttribute('colspan', '9'));
                if (grandRow) {
                    const existingCard = grandRow.querySelector('.pur-compact-tot-card');
                    const toggles = document.getElementById('toggles-area');
                    if (toggles) {
                        toggles.style.setProperty('display', 'flex', 'important');
                        toggles.style.setProperty('visibility', 'visible', 'important');
                        toggles.style.setProperty('opacity', '1', 'important');
                    }
                    if (!grandRow.dataset.compactNormalized || !existingCard) {
                        const lbl = document.getElementById('lbl-grand-dynamic');
                        const loc = document.getElementById('t-grand-dynamic-loc');
                        const fc = document.getElementById('t-grand-dynamic-fc');
                        if (lbl && loc && fc) {
                            loc.classList.remove('hide-if-sdg');
                            fc.classList.remove('hide-if-sdg');
                            loc.setAttribute('data-cur-unit', 'ج.س');
                            fc.setAttribute('data-cur-unit', '$');
                            grandRow.innerHTML = '';
                            const tdFull = document.createElement('td');
                            tdFull.colSpan = 9;
                            tdFull.style.cssText = 'border: none !important; padding: 10px 0 4px 0 !important; text-align: left !important; vertical-align: middle !important;';
                            const card = document.createElement('div');
                            card.className = 'pur-compact-tot-card';
                            if (toggles) card.appendChild(toggles);
                            card.appendChild(lbl);
                            const valsWrap = document.createElement('div');
                            valsWrap.style.cssText = 'display: inline-flex; direction: rtl; flex-wrap: nowrap; gap: 14px; align-items: center; justify-content: flex-end;';
                            valsWrap.appendChild(fc);
                            valsWrap.appendChild(loc);
                            card.appendChild(valsWrap);
                            tdFull.appendChild(card);
                            grandRow.appendChild(tdFull);
                            grandRow.dataset.compactNormalized = '1';
                        }
                    } else if (toggles && !existingCard.contains(toggles)) {
                        existingCard.insertBefore(toggles, existingCard.firstChild);
                    }
                }
                tfoot.querySelectorAll('tr.tot-row').forEach(tr => {
                    if (tr.dataset.compactNormalized) return;
                    const tds = Array.from(tr.children);
                    if (tds.length >= 4) {
                        tds[0].colSpan = 4;
                        tds[1].colSpan = 2;
                        tds[2].colSpan = 2;
                        tds[2].style.minWidth = '170px';
                        tds[3].colSpan = 1;
                        tr.dataset.compactNormalized = '1';
                    }
                });
                window.formatGrandTotalsDualSdgUsd();
            };

            document.addEventListener('DOMContentLoaded', function() {
                window.syncFinStripCurrencyBtnUI();
                window.normalizePurchaseTfootLayout();
                if (typeof window.onCustomerChange === 'function') {
                    setTimeout(() => window.onCustomerChange(), 80);
                }
                const exInput = document.getElementById('hdr-exchange-rate');
                if (exInput) {
                    exInput.addEventListener('change', () => {
                        if (typeof window.onCustomerChange === 'function') window.onCustomerChange();
                        window.formatGrandTotalsDualSdgUsd();
                    });
                    exInput.addEventListener('input', () => {
                        if (typeof window.onCustomerChange === 'function') window.onCustomerChange();
                        window.formatGrandTotalsDualSdgUsd();
                    });
                }
                const curSel = document.getElementById('hdr-currency');
                if (curSel) {
                    curSel.addEventListener('change', () => setTimeout(() => window.formatGrandTotalsDualSdgUsd(), 30));
                }
                window.addEventListener('resize', () => window.alignGrandTotalUnderTotalColumn());
                const tableEl = document.getElementById('pos-grid');
                if (tableEl && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(() => window.alignGrandTotalUnderTotalColumn()).observe(tableEl);
                }
                // Redirect Enter key from #hdr-description / #hdr-cost-center and F2 key to first grid item input
                document.addEventListener('keydown', function(ev) {
                    if (ev.key === 'F2') {
                        const firstItem = document.querySelector('#pos-grid input[id^="item-search-"]');
                        if (firstItem) {
                            ev.preventDefault();
                            ev.stopImmediatePropagation();
                            firstItem.focus();
                            if (typeof firstItem.select === 'function') firstItem.select();
                        }
                    } else if (ev.key === 'Enter' && !ev.shiftKey && !ev.ctrlKey && !ev.altKey) {
                        if (ev.target && (ev.target.id === 'hdr-description' || ev.target.id === 'hdr-cost-center')) {
                            setTimeout(() => {
                                if (document.activeElement === document.getElementById('quick-item-search') || document.activeElement === ev.target) {
                                    const firstItem = document.querySelector('#pos-grid input[id^="item-search-"]');
                                    if (firstItem) {
                                        firstItem.focus();
                                        if (typeof firstItem.select === 'function') firstItem.select();
                                    }
                                }
                            }, 50);
                        }
                    }
                }, true);
            });
            window.syncFinStripCurrencyBtnUI();
            window.normalizePurchaseTfootLayout();
            // Guarantee zero race condition on very first entry (re-apply grid settings, recalc totals, and align grand total under "الجملة")
            const _purLiveInit = () => {
                if (typeof window.normalizePurchaseTfootLayout === 'function') window.normalizePurchaseTfootLayout();
                if (typeof window.applyGridSettings === 'function') window.applyGridSettings();
                if (typeof window.recalcAll === 'function') window.recalcAll();
                if (typeof window.formatGrandTotalsDualSdgUsd === 'function') window.formatGrandTotalsDualSdgUsd();
                if (typeof window.alignGrandTotalUnderTotalColumn === 'function') window.alignGrandTotalUnderTotalColumn();
            };
            window.addEventListener('load', () => setTimeout(_purLiveInit, 60));
            window.addEventListener('pageshow', () => setTimeout(_purLiveInit, 40));
            setTimeout(_purLiveInit, 250);
        })();
        (function() {
            const TONES = [
                { id: 'dark_midnight',   name: 'داكن كحلي ملكي (Dark)',         bg: '#0f172a', fg: '#1e293b', brd: '#38bdf8', isDark: true, themeKey: 'midnight_obsidian' },
                { id: 'pure_oled',       name: 'أسود ناصع للشاشات (OLED)',      bg: '#010308', fg: '#090d16', brd: '#0284c7', isDark: true, themeKey: 'pure_oled' },
                { id: 'mocha_brown',     name: 'بني قهوة فخم (Mocha Dark)',     bg: '#1f120d', fg: '#3e2723', brd: '#f59e0b', isDark: true, themeKey: 'mocha_brown' },
                { id: 'slate_twilight',  name: 'رمادي معدني داكن (Slate)',       bg: '#1e293b', fg: '#334155', brd: '#94a3b8', isDark: true, themeKey: 'slate_twilight' },
                { id: 'ivory_default',   name: 'عاجي دافئ (فاتح افتراضي)',       bg: '#d9c39e', fg: '#f3e5ab', brd: '#854d0e', themeKey: 'warm_cream' },
                { id: 'royal_bronze',    name: '👑 الذهبي الملكي (برونزي فاخر)', bg: '#b07239', fg: '#d9a066', brd: '#78350f', themeKey: 'warm_cream' },
                { id: 'platinum_gray',   name: 'رمادي بلاتيني احترافي',          bg: '#64748b', fg: '#94a3b8', brd: '#334155', themeKey: 'exec_gray' },
                { id: 'crystal_silver',  name: 'فضي جليدي ناصع',                 bg: '#cbd5e1', fg: '#e2e8f0', brd: '#64748b', themeKey: 'ultra_white' },
                { id: 'sage_pearl',      name: 'لؤلؤي زمردي هادئ',               bg: '#10b981', fg: '#6ee7b7', brd: '#047857', themeKey: 'warm_cream' },
                { id: 'sky_alabaster',   name: 'سماوي لازوردي فاتح',             bg: '#0284c7', fg: '#38bdf8', brd: '#0369a1', themeKey: 'ultra_white' },
                { id: 'rose_blossom',    name: 'زهري ملكي ناعم (Rose)',          bg: '#ec4899', fg: '#fbcfe8', brd: '#9d174d', themeKey: 'warm_cream' },
                { id: 'warm_mocha_dark', name: 'موكا صحراوي غامق',               bg: '#6b4226', fg: '#9c6b43', brd: '#451a03', themeKey: 'warm_cream' },
                { id: 'deep_slate_dark', name: 'رصاصي فحمي غامق',                bg: '#334155', fg: '#475569', brd: '#0f172a', themeKey: 'exec_gray' }
            ];
            window.applyPurchaseLightTone = function(toneId, notify) {
                const t = TONES.find(x => x.id === toneId) || (['dark_midnight','midnight_obsidian','dark','pure_oled','mocha_brown','slate_twilight'].includes(toneId) ? TONES[0] : TONES[4]);
                const targetTheme = t.themeKey || (t.isDark ? 'midnight_obsidian' : 'warm_cream');
                document.documentElement.setAttribute('data-light-tone', t.id);
                document.documentElement.setAttribute('data-theme', targetTheme);
                document.documentElement.classList.toggle('light-theme', !t.isDark);
                document.documentElement.classList.toggle('dark-theme', !!t.isDark);
                if (document.body) {
                    document.body.setAttribute('data-light-tone', t.id);
                    document.body.setAttribute('data-theme', targetTheme);
                    document.body.classList.toggle('light-theme', !t.isDark);
                    document.body.classList.toggle('dark-theme', !!t.isDark);
                }
                try {
                    document.cookie = 'magaies_light_tone=' + encodeURIComponent(t.id) + '; path=/; max-age=315360000; SameSite=Lax';
                    document.cookie = 'magaies_active_theme=' + encodeURIComponent(targetTheme) + '; path=/; max-age=315360000; SameSite=Lax';
                } catch (_e) {}
                const _s = (k, v) => { try { localStorage.setItem(k, v); } catch(_e) { try { ['erp_items_v1','erp_global_units_v1','erp_auto_backups'].forEach(rk => localStorage.removeItem(rk)); localStorage.setItem(k, v); } catch(_e2) {} } };
                _s('pur_light_tone_palette', t.id);
                _s('magaies_light_tone', t.id);
                ['magaies_active_theme','magaiees_global_theme','magaiees_mobile_theme','ui_theme'].forEach(k => _s(k, targetTheme));
                _s('erp_theme', t.isDark ? 'dark' : 'light');
                if (notify) {
                    if (typeof window.applyMasterTheme === 'function') window.applyMasterTheme(targetTheme, false);
                    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: targetTheme, tone: t.id, isLight: !t.isDark } }));
                    if (typeof showToast === 'function') showToast((t.isDark ? '🌙 ' : '🎨 ') + 'تم تثبيت المظهر في كل البرنامج: ' + t.name, 'success', 2600);
                }
            };
            const getCkTone = () => { const m = document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/); return m ? decodeURIComponent(m[1]) : ''; };
            const savedTone = getCkTone() || localStorage.getItem('magaies_light_tone') || localStorage.getItem('pur_light_tone_palette') || document.documentElement.getAttribute('data-light-tone') || 'ivory_default';
            window.applyPurchaseLightTone(savedTone, false);
            window.openPurchaseLightTonePopover = function(anchorEl) {
                if (typeof window.openUniversalErpTonePopover === 'function' && window.openUniversalErpTonePopover !== window.openPurchaseLightTonePopover) {
                    window.openUniversalErpTonePopover(anchorEl);
                    return;
                }
                let pop = document.getElementById('pur-light-tone-popover');
                if (!pop) {
                    pop = document.createElement('div');
                    pop.id = 'pur-light-tone-popover';
                    document.body.appendChild(pop);
                    document.addEventListener('click', (e) => {
                        const isThemeBtn = e.target && e.target.closest && e.target.closest('.msg-quartet-qtheme, .theme-toggle-btn, .msg-quartet-themes, #magaiees-master-themes-btn');
                        if (pop.style.display !== 'none' && !pop.contains(e.target) && !isThemeBtn) pop.style.display = 'none';
                    });
                }
                if (pop.style.display === 'block') { pop.style.display = 'none'; return; }
                const isDarkNow = !document.documentElement.classList.contains('light-theme');
                pop.style.cssText = 'position:fixed;z-index:9999999;background:' + (isDarkNow ? 'linear-gradient(145deg,#0f172a,#1e293b)' : 'linear-gradient(145deg,#fffbf2,#f3ead8)') + ';border:2px solid #fbbf24;border-radius:14px;padding:10px;box-shadow:0 18px 42px rgba(0,0,0,0.65),0 0 22px rgba(245,158,11,0.35);min-width:270px;max-height:86vh;overflow-y:auto;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
                const rawToneAttr = document.documentElement.getAttribute('data-light-tone') || localStorage.getItem('magaies_light_tone') || (isDarkNow ? 'dark_midnight' : 'ivory_default');
                const cur = TONES.some(x => x.id === rawToneAttr) ? rawToneAttr : (isDarkNow ? 'dark_midnight' : 'ivory_default');
                const hdrCol = isDarkNow ? '#fde047' : '#000000';
                pop.innerHTML = `<div style="color:${hdrCol}!important;-webkit-text-fill-color:${hdrCol}!important;font-weight:900;font-size:0.92rem;margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid rgba(148,163,184,0.35);display:flex;justify-content:space-between;align-items:center;"><span>🎨 المظهر ونغمات النظام (13 لوناً)</span><span style="font-size:0.75rem;color:${isDarkNow?'#94a3b8':'#000000'}!important;-webkit-text-fill-color:${isDarkNow?'#94a3b8':'#000000'}!important;">0ms موحد 100%</span></div>` +
                    TONES.map(t => {
                        const txtCol = t.isDark ? '#ffffff' : '#000000';
                        const btnBg = t.isDark ? `linear-gradient(135deg,${t.fg} 0%,${t.bg} 100%)` : `linear-gradient(135deg,#ffffff 0%,${t.fg} 100%)`;
                        return `<button type="button" data-tone-dark="${t.isDark?'1':'0'}" onclick="window.applyPurchaseLightTone('${t.id}',true);if(window.playGlobalErpSystemSoundTone)window.playGlobalErpSystemSoundTone();document.getElementById('pur-light-tone-popover').style.display='none';" style="width:100%;display:flex;align-items:center;gap:10px;padding:7px 10px;margin-bottom:5px;border-radius:9px;cursor:pointer;background:${btnBg}!important;border:${cur===t.id?'2.5px solid #d97706':'1.5px solid '+t.brd}!important;color:${txtCol}!important;-webkit-text-fill-color:${txtCol}!important;font-weight:900;font-size:0.88rem;text-align:right;"><span style="width:28px;height:28px;border-radius:7px;background:linear-gradient(135deg,${t.fg} 0%,${t.bg} 100%);border:2px solid ${t.brd};flex-shrink:0;"></span><span style="flex:1;color:${txtCol}!important;-webkit-text-fill-color:${txtCol}!important;">${t.name}</span>${cur===t.id?`<span style="color:${t.isDark?'#fde047':'#047857'}!important;-webkit-text-fill-color:${t.isDark?'#fde047':'#047857'}!important;">✓</span>`:''}</button>`;
                    }).join('');
                const r = anchorEl ? anchorEl.getBoundingClientRect() : { bottom: 60, left: 20 };
                pop.style.top = Math.max(10, Math.min(window.innerHeight - 450, r.bottom + 8)) + 'px';
                pop.style.left = Math.max(12, Math.min(window.innerWidth - 280, r.left)) + 'px';
                pop.style.display = 'block';
            };
            document.addEventListener('click', function(e) {
                const btn = e.target && e.target.closest && e.target.closest('.msg-quartet-qtheme, .theme-toggle-btn, .msg-quartet-themes, #magaiees-master-themes-btn');
                if (!btn) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                window.openPurchaseLightTonePopover(btn);
            }, true);
            document.addEventListener('contextmenu', function(e) {
                const btn = e.target.closest && e.target.closest('.msg-quartet-qtheme, .theme-toggle-btn');
                if (btn) { e.preventDefault(); window.openPurchaseLightTonePopover(btn); }
            }, true);
            // Interactive Kinetic Light Gestures (Cursor Specular Spotlight & Tactile Light Wave Burst)
            let _rafLight = 0;
            /* pointermove spotlight disabled */
            const triggerKineticPulse = (el) => {
                if (!el) return;
                el.classList.remove('pur-kinetic-pulse');
                void el.offsetWidth;
                el.classList.add('pur-kinetic-pulse');
            };
            document.addEventListener('pointerdown', function(e) {
                const t = e.target && e.target.closest && e.target.closest('#purchase-editor-view button, .fin-metric-pill, .h-form-group, #pos-grid td[data-col-id="available"], #pos-grid td[data-col-id="warehouse"], #pos-grid td[data-col-id="unit"], #pos-grid td[data-col-id="price"]');
                if (t) triggerKineticPulse(t);
            }, { passive: true });
            document.addEventListener('change', function(e) {
                const z = e.target && e.target.closest && e.target.closest('.group-currency, .group-warehouse, #pos-grid td[data-col-id="warehouse"], #pos-grid td[data-col-id="unit"], #pos-grid td[data-col-id="price"]');
                if (z) triggerKineticPulse(z);
            }, { passive: true });
        })();

(function initPurchaseFinancialMovementBridge() {
    window.computeNextPurchaseFinVoucherNo = function() {
        const rx = /^E-(\d{1,5})$/i;
        const extractSeq = (raw) => {
            const m = String(raw || '').trim().match(rx);
            if (!m) return 0;
            const n = parseInt(m[1], 10);
            return (!isNaN(n) && n > 0 && n < 100000) ? n : 0;
        };
        let max = 0;
        if (window.DB_NEXT_FIN_VOUCHER_NO) {
            const dbSq = extractSeq(window.DB_NEXT_FIN_VOUCHER_NO);
            if (dbSq - 1 > max) max = dbSq - 1;
        }
        const getTK = window.getTenantKey || ((k) => k);
        Array.from(new Set([getTK('erp_single_payments_v1'), 'erp_single_payments_v1'])).forEach(k => {
            try {
                const arr = JSON.parse(localStorage.getItem(k) || '[]');
                if (Array.isArray(arr)) arr.forEach(v => { if (v && !v.deleted) { const sq = extractSeq(v.voucherNo || v.id); if (sq > max) max = sq; } });
            } catch (_) {}
        });
        return 'E-' + (max + 1);
    };

    window.findPurchaseLinkedFinRecord = function(invNo) {
        const cleanInv = String(invNo || '').trim().replace(/^#/, '');
        if (!cleanInv || cleanInv === '---') return { isSavedInvoice: false, voucherNo: '', record: null };
        const getTK = window.getTenantKey || ((k) => k);
        let isSavedInvoice = (typeof window.currentViewedInvoiceNo !== 'undefined' && String(window.currentViewedInvoiceNo || '').trim().replace(/^#/, '') === cleanInv);
        let foundInv = null;
        try {
            const directRaw = localStorage.getItem('erp_pur_' + cleanInv);
            if (directRaw) { foundInv = JSON.parse(directRaw); isSavedInvoice = true; }
        } catch (_) {}
        if (!foundInv) {
            for (const k of ['erp_purchase_invoices_v1', 'erp_purchases_v1', 'magaies_local_purchase_invoices_v1']) {
                try {
                    const invs = JSON.parse(localStorage.getItem(k) || '[]');
                    if (Array.isArray(invs)) {
                        const m = invs.find(x => x && (String(x.invoiceNo || '').trim().replace(/^#/, '') === cleanInv || String(x.id || '').trim().replace(/^#/, '') === cleanInv));
                        if (m) { foundInv = m; isSavedInvoice = true; break; }
                    }
                } catch (_) {}
            }
        }
        let linkedNo = (foundInv && foundInv.linkedFinancialVoucherNo) ? String(foundInv.linkedFinancialVoucherNo).trim() : '';
        let linkedRec = null;
        const payKeys = Array.from(new Set([getTK('erp_single_payments_v1'), 'erp_single_payments_v1', 'magaies_vouchers_cache', 'erp_payments_v1']));
        for (const k of payKeys) {
            try {
                const pLog = JSON.parse(localStorage.getItem(k) || '[]');
                if (!Array.isArray(pLog)) continue;
                const pFound = pLog.find(p => {
                    if (!p || p.deleted) return false;
                    const pNo = String(p.voucherNo || p.id || '').trim();
                    const pRef = String(p.refInvoice || p.invoiceNo || '').trim().replace(/^#/, '');
                    if (linkedNo && pNo === linkedNo) return true;
                    if (pRef && pRef === cleanInv) return true;
                    if (p.autoFromPurchase && String(p.statement || '').includes('#' + cleanInv)) return true;
                    return false;
                });
                if (pFound) {
                    linkedRec = pFound;
                    if (!linkedNo) linkedNo = String(pFound.voucherNo || pFound.id || '').trim();
                    break;
                }
            } catch (_) {}
        }
        return { isSavedInvoice, voucherNo: linkedNo, record: linkedRec };
    };

    window.refreshPurchaseFinSeqBadge = function() {
        const valEl = document.getElementById('pur-fin-mov-seq-val');
        const btnEl = document.getElementById('pur-fin-mov-seq-badge');
        if (!valEl) return;
        const curInvNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim();
        const info = window.findPurchaseLinkedFinRecord(curInvNo);
        if (info.isSavedInvoice) {
            if (info.voucherNo) {
                valEl.textContent = info.voucherNo;
                if (btnEl) {
                    btnEl.dataset.targetVoucher = info.voucherNo;
                    btnEl.dataset.hasVoucher = '1';
                    btnEl.style.opacity = '1';
                    btnEl.title = 'حركة مالية مرتبطة بالفاتورة — اضغط للفتح: ' + info.voucherNo;
                }
            } else {
                valEl.textContent = '—';
                if (btnEl) {
                    btnEl.dataset.targetVoucher = '';
                    btnEl.dataset.hasVoucher = '0';
                    btnEl.style.opacity = '0.68';
                    btnEl.title = 'هذه الفاتورة ليس لها حركة سداد مسجلة من شاشة المشتريات';
                }
            }
            return;
        }
        const nextNo = window.computeNextPurchaseFinVoucherNo();
        valEl.textContent = nextNo;
        if (btnEl) {
            btnEl.dataset.targetVoucher = nextNo;
            btnEl.dataset.hasVoucher = 'new';
            btnEl.style.opacity = '1';
            btnEl.title = 'رقم الحركة المالية القادمة عند السداد من هذه الفاتورة: ' + nextNo;
        }
    };

    window.openPurchaseLinkedFinMovement = function(forInvoiceNo = '', allowFallbackToPaymentScreen = false) {
        const btnEl = document.getElementById('pur-fin-mov-seq-badge');
        let vNo = '';
        let linkedRec = null;
        if (forInvoiceNo && typeof window.findPurchaseLinkedFinRecord === 'function') {
            const info = window.findPurchaseLinkedFinRecord(forInvoiceNo);
            if (info && info.voucherNo) { vNo = info.voucherNo; linkedRec = info.record || null; }
        }
        if (!vNo) {
            if (!allowFallbackToPaymentScreen && btnEl && btnEl.dataset.hasVoucher === '0') {
                if (typeof showToast === 'function') showToast('ℹ️ هذه الفاتورة لا تحتوي على سداد مسجل من شاشة المشتريات', 'info', 3000);
                return;
            }
            vNo = (btnEl && btnEl.dataset.targetVoucher) || document.getElementById('pur-fin-mov-seq-val')?.textContent?.trim() || '';
        }
        if (vNo && vNo !== '---' && vNo !== '—') {
            try {
                let found = linkedRec ? Object.assign({}, linkedRec) : null;
                if (!found) {
                    const getTK = window.getTenantKey || ((k) => k);
                    const keys = [getTK('erp_single_payments_v1'), 'erp_single_payments_v1', 'magaies_vouchers_cache'];
                    for (const k of keys) {
                        const arr = JSON.parse(localStorage.getItem(k) || '[]');
                        if (Array.isArray(arr)) {
                            const hit = arr.find(p => p && (String(p.voucherNo) === vNo || String(p.id) === vNo));
                            if (hit) { found = Object.assign({}, hit); break; }
                        }
                    }
                }
                const curInvNo = String(forInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
                if (found && curInvNo) {
                    let srcInv = null;
                    try { const rawInv = localStorage.getItem('erp_pur_' + curInvNo); if (rawInv) srcInv = JSON.parse(rawInv); } catch (_) {}
                    if (!srcInv) {
                        for (const ik of ['erp_purchase_invoices_v1', 'erp_purchases_v1', 'magaies_local_purchase_invoices_v1']) {
                            try {
                                const arr = JSON.parse(localStorage.getItem(ik) || '[]');
                                if (Array.isArray(arr)) { srcInv = arr.find(x => x && String(x.invoiceNo || x.id || '').trim().replace(/^#/, '') === curInvNo); if (srcInv) break; }
                            } catch (_) {}
                        }
                    }
                    if (srcInv) {
                        if ((!Array.isArray(found.bankTransfers) || found.bankTransfers.length === 0) && Array.isArray(srcInv.bankTransfers) && srcInv.bankTransfers.length > 0) {
                            found.bankTransfers = srcInv.bankTransfers.map(bt => ({ bankAccountId: bt.bankAccountId || '', bankName: bt.bankName || '', note: bt.bankName || bt.note || '', transferNo: String(bt.reference || bt.transferNo || '').trim(), reference: String(bt.reference || bt.transferNo || '').trim(), amount: parseFloat(bt.amount) || 0, statement: bt.notes || found.statement || '' }));
                        }
                        if ((!Array.isArray(found.cheques) || found.cheques.length === 0) && Array.isArray(srcInv.cheques) && srcInv.cheques.length > 0) {
                            found.cheques = srcInv.cheques.map(ch => ({ bankAccountId: ch.bankAccountId || '', checkBank: ch.bankName || ch.checkBank || '', checkBranch: ch.bankName || ch.checkBranch || '', checkNo: ch.chequeNo || ch.checkNo || '', chequeNo: ch.chequeNo || ch.checkNo || '', checkDate: ch.dueDate || ch.checkDate || '', dueDate: ch.dueDate || ch.checkDate || '', amount: parseFloat(ch.amount) || 0, statement: found.statement || '' }));
                        }
                        if (!(parseFloat(found.cashAmount) > 0) && parseFloat(srcInv.cashAmount || 0) > 0) {
                            found.cashAmount = parseFloat(srcInv.cashAmount) || 0;
                        }
                    }
                }
                if (found) sessionStorage.setItem('_edit_voucher_data', JSON.stringify(found));
            } catch (_) {}
            window.location.href = 'single-cash-payment.php?id=' + encodeURIComponent(vNo);
            return;
        }
        window.location.href = 'single-cash-payment.php';
    };

    window.openPurchaseInboundReceiptsDrawer = function() {
        const ov = document.getElementById('inbound-bankak-drawer-overlay');
        if (ov && ov.parentElement !== document.body) document.body.appendChild(ov);
        if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') {
            window.InboundBankakManager.openDrawer();
            return;
        }
        if (ov) ov.style.display = 'flex';
        let sc = document.querySelector('script[src*="inbound-bankak-drawer-core.js"]');
        if (!sc) {
            sc = document.createElement('script');
            sc.src = 'js/inbound-bankak-drawer-core.js?v=' + Date.now();
            sc.onload = () => { if (window.InboundBankakManager && window.InboundBankakManager.openDrawer) window.InboundBankakManager.openDrawer(); };
            document.body.appendChild(sc);
        } else {
            setTimeout(() => { if (window.InboundBankakManager && window.InboundBankakManager.openDrawer) window.InboundBankakManager.openDrawer(); }, 180);
        }
    };

    // Pull latest live server finance sequence once on load & merge cleanly without wiping local linked vouchers
    fetch('single-cash-payment.php?api=flash_delta_sync', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' })
        .then(r => r.json()).then(d => {
            if (d && d.nextVoucherNo) window.DB_NEXT_FIN_VOUCHER_NO = d.nextVoucherNo;
            if (d && Array.isArray(d.records)) {
                const getTK = window.getTenantKey || ((k) => k);
                const tkSP = getTK('erp_single_payments_v1');
                let localArr = [];
                try { localArr = JSON.parse(localStorage.getItem(tkSP) || '[]') || []; } catch (_) {}
                const byId = new Map();
                localArr.forEach(r => { if (r && (r.voucherNo || r.id)) byId.set(String(r.voucherNo || r.id), r); });
                d.records.forEach(r => {
                    if (!r || !(r.voucherNo || r.id)) return;
                    const k = String(r.voucherNo || r.id);
                    const prev = byId.get(k);
                    if (!prev || (Number(r.updatedAtMs || 0) >= Number(prev.updatedAtMs || 0))) byId.set(k, Object.assign({}, prev || {}, r));
                });
                const mergedArr = Array.from(byId.values());
                localStorage.setItem('erp_single_payments_v1', JSON.stringify(mergedArr));
                if (tkSP !== 'erp_single_payments_v1') localStorage.setItem(tkSP, JSON.stringify(mergedArr));
                window.refreshPurchaseFinSeqBadge();
            }
        }).catch(() => {});

    document.addEventListener('DOMContentLoaded', () => {
        window.refreshPurchaseFinSeqBadge();
        const invSpan = document.getElementById('inv-number');
        if (invSpan && typeof MutationObserver !== 'undefined') {
            new MutationObserver(() => setTimeout(window.refreshPurchaseFinSeqBadge, 30)).observe(invSpan, { childList: true, characterData: true, subtree: true });
        }
    });
    setTimeout(window.refreshPurchaseFinSeqBadge, 50);

    // ═══ طباعة الإذن (ترويسة الشركة + الأصناف والكميات فقط بدون أسعار) + كشف الحساب المالي الكامل ═══
    function _getPurchaseCompanyLetterhead() {
        let cfg = {};
        for (const k of ['erp_settings_v1', 'erp_company_info_v1', 'magaies_company_settings']) {
            try { const o = JSON.parse(localStorage.getItem(k) || '{}'); if (o && typeof o === 'object') cfg = Object.assign(cfg, o); } catch (_) {}
        }
        return {
            name: cfg.companyName || cfg.company_name || cfg.name || 'شركة السجانة لمواد البناء والتجارة',
            sub: cfg.companySubtitle || cfg.tagline || cfg.activity || 'تجارة الحديد والأسمنت ومواد البناء',
            phone: cfg.companyPhone || cfg.phone || cfg.mobile || '',
            address: cfg.companyAddress || cfg.address || '',
            logo: cfg.companyLogo || cfg.logo || cfg.logoUrl || ''
        };
    }
    function _collectCurrentPurchasePrintData() {
        const pn = (v) => { const n = parseFloat(String(v || '0').replace(/,/g, '')); return isNaN(n) ? 0 : n; };
        const fn = (n) => (Math.round((parseFloat(n) || 0) * 100) / 100).toLocaleString('en-US');
        const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '---').trim();
        const date = document.getElementById('hdr-date')?.value || new Date().toISOString().split('T')[0];
        const supplier = (document.getElementById('hdr-customer-search')?.value || 'مورد عام').trim();
        const whEl = document.getElementById('hdr-warehouse');
        const warehouse = whEl && whEl.selectedOptions && whEl.selectedOptions[0] ? whEl.selectedOptions[0].textContent.trim() : (whEl?.value || 'المستودع الرئيسي');
        const ccEl = document.getElementById('hdr-cost-center');
        const costCenter = ccEl && ccEl.selectedOptions && ccEl.selectedOptions[0] ? ccEl.selectedOptions[0].textContent.trim() : '';
        const currency = document.getElementById('hdr-currency')?.value || 'SDG';
        const curLabel = currency === 'USD' ? 'دولار ($)' : (currency === 'SDG' ? 'جنيه (ج.س)' : currency);
        const rate = pn(document.getElementById('hdr-exchange-rate')?.value || 1) || 1;
        const desc = (document.getElementById('hdr-description')?.value || document.getElementById('inv-notes')?.value || '').trim();
        const finMovNo = (document.getElementById('pur-fin-mov-seq-val')?.textContent || '').trim();
        const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows) ? rows : []).filter(r => r && (r.itemId || r.itemName || r.name) && (parseFloat(r.quantity) || 0) > 0).map(r => {
            const itm = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS.find(x => String(x.id) === String(r.itemId)) : null;
            const name = r.itemName || r.name || (itm ? itm.name : String(r.itemId || 'صنف'));
            const unit = r.selectedUnit || r.unit || (itm ? itm.unit : 'وحدة');
            const qty = parseFloat(r.quantity) || 0;
            const price = parseFloat(r.price) || 0;
            const total = qty * price;
            const whM = (typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) ? WAREHOUSES.find(w => String(w.id) === String(r.warehouseId || r.warehouse)) : null;
            return { name, unit, qty, price, total, warehouse: whM ? whM.name : (r.warehouse || warehouse), note: r.note || r.notes || '' };
        });
        const itemsSub = activeRows.reduce((s, r) => s + r.total, 0);
        const transport = pn(document.getElementById('t-transport')?.value);
        const labor = pn(document.getElementById('t-labor')?.value);
        const additions = pn(document.getElementById('t-additions-loc')?.value);
        const tax = pn(document.getElementById('t-tax-loc')?.value);
        const discount = pn(document.getElementById('t-discount-loc')?.value);
        const grand = pn(document.getElementById('t-grand-local')?.textContent) || (itemsSub + transport + labor + additions + tax - discount);
        const cashAmt = document.getElementById('toggle-cash')?.classList.contains('active') ? pn(document.getElementById('pay-cash-amount')?.value) : 0;
        const creditAmt = pn(document.getElementById('pay-credit-amount')?.value);
        const transfers = [];
        if (document.getElementById('toggle-bank')?.classList.contains('active')) {
            document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
                const amt = pn(row.querySelector('.bt-amount-input')?.value);
                if (amt > 0) {
                    const sel = row.querySelector('.bt-bank-select');
                    const bank = sel && sel.selectedOptions && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    const ref = (row.querySelector('.bt-ref-input')?.value || '').trim();
                    const note = (row.querySelector('.bt-note-input')?.value || '').trim();
                    transfers.push({ amt, bank, ref, note });
                }
            });
        }
        const cheques = [];
        if (document.getElementById('toggle-cheque')?.classList.contains('active')) {
            document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
                const amt = pn(row.querySelector('.ch-amount-input')?.value);
                if (amt > 0) {
                    const sel = row.querySelector('.ch-bank-select');
                    const bank = sel && sel.selectedOptions && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    const no = (row.querySelector('.ch-no-input')?.value || '').trim();
                    const due = (row.querySelector('.ch-date-input')?.value || '').trim();
                    cheques.push({ amt, bank, no, due });
                }
            });
        }
        return { invNo, date, supplier, warehouse, costCenter, currency, curLabel, rate, desc, finMovNo, items: activeRows, itemsSub, transport, labor, additions, tax, discount, grand, cashAmt, creditAmt, transfers, cheques, fn };
    }
    function _openPurchasePrintDoc(title, bodyHtml) {
        const w = window.open('', '_blank', 'width=940,height=780');
        if (!w) { if (typeof showToast === 'function') showToast('⚠️ يرجى السماح بالنوافذ المنبثقة للطباعة', 'warning'); return; }
        w.document.open();
        w.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>${title}</title>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800;900&display=swap" rel="stylesheet">
        <style>
            *{box-sizing:border-box} body{margin:0;padding:18px;background:#eef2f7;font-family:'Cairo',Tahoma,sans-serif;color:#0f172a;direction:rtl}
            .sheet{max-width:820px;margin:0 auto;background:#fff;border:2px solid #0f172a;border-radius:12px;padding:22px 26px;box-shadow:0 12px 35px rgba(15,23,42,0.14)}
            .lh{display:flex;align-items:center;justify-content:space-between;gap:14px;border-bottom:3px double #0f172a;padding-bottom:12px;margin-bottom:14px}
            .lh-logo{width:72px;height:72px;object-fit:contain;border-radius:10px;border:1.5px solid #cbd5e1;padding:4px}
            .lh-name{font-size:1.45rem;font-weight:900;color:#0f172a;margin:0}
            .lh-sub{font-size:0.86rem;font-weight:700;color:#475569;margin-top:2px}
            .doc-badge{background:#0f172a;color:#fff;padding:7px 18px;border-radius:10px;font-size:1.05rem;font-weight:900;text-align:center;white-space:nowrap}
            .meta{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:10px;padding:10px 12px;font-size:0.88rem}
            .meta b{color:#0f172a}
            table{width:100%;border-collapse:collapse;margin-bottom:14px;font-size:0.9rem}
            th{background:#0f172a;color:#fff;padding:9px 8px;font-weight:900;border:1px solid #0f172a;text-align:center}
            td{padding:8px;border:1px solid #cbd5e1;font-weight:700;text-align:center}
            tbody tr:nth-child(even){background:#f8fafc}
            .tot-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:10px}
            .box{border:1.5px solid #0f172a;border-radius:10px;padding:10px 14px;background:#f8fafc}
            .box h4{margin:0 0 8px;font-size:0.95rem;border-bottom:1.5px solid #cbd5e1;padding-bottom:4px}
            .row-kv{display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px dashed #cbd5e1;font-size:0.88rem;font-weight:800}
            .row-kv.grand{border-bottom:none;border-top:2px solid #0f172a;margin-top:6px;padding-top:8px;font-size:1.08rem;color:#0f172a}
            .sigs{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:28px;text-align:center;font-weight:800;font-size:0.88rem}
            .sigs div{border-top:1.5px dashed #475569;padding-top:8px}
            .actions{max-width:820px;margin:0 auto 14px;display:flex;justify-content:center;gap:10px}
            .actions button{height:40px;padding:0 22px;border-radius:9px;border:none;font-family:'Cairo',sans-serif;font-weight:900;font-size:0.95rem;cursor:pointer}
            .btn-p{background:#0284c7;color:#fff} .btn-c{background:#475569;color:#fff}
            @media print{body{background:#fff;padding:0}.actions{display:none!important}.sheet{border:none;box-shadow:none;max-width:100%;padding:8px}}
        </style></head><body>
        <div class="actions"><button class="btn-p" onclick="window.print()">🖨️ طباعة الآن</button><button class="btn-c" onclick="window.close()">✖ إغلاق</button></div>
        <div class="sheet">${bodyHtml}</div></body></html>`);
        w.document.close();
    }

    window.printPurchaseEznNoPrices = function() {
        const d = _collectCurrentPurchasePrintData();
        if (!d.items.length) { if (typeof showToast === 'function') showToast('⚠️ لا توجد أصناف لطباعة الإذن', 'warning'); return; }
        const co = _getPurchaseCompanyLetterhead();
        const totalQty = d.items.reduce((s, r) => s + r.qty, 0);
        const rowsHtml = d.items.map((r, i) => `<tr><td>${i + 1}</td><td style="text-align:right;font-weight:900;">${r.name}</td><td>${r.unit}</td><td style="font-size:1.02rem;font-weight:900;">${d.fn(r.qty)}</td><td>${r.warehouse}</td><td>${r.note || '—'}</td></tr>`).join('');
        const html = `
            <div class="lh">
                <div style="display:flex;align-items:center;gap:12px;">
                    ${co.logo ? `<img class="lh-logo" src="${co.logo}" alt="logo">` : ''}
                    <div><h1 class="lh-name">${co.name}</h1><div class="lh-sub">${co.sub}${co.phone ? ' | ' + co.phone : ''}${co.address ? ' | ' + co.address : ''}</div></div>
                </div>
                <div class="doc-badge">📄 إذن استلام بضاعة<div style="font-size:0.82rem;font-weight:700;margin-top:2px;direction:ltr;">#${d.invNo}</div></div>
            </div>
            <div class="meta">
                <div><b>المورد:</b> ${d.supplier}</div>
                <div><b>التاريخ:</b> <span style="direction:ltr;display:inline-block;">${d.date}</span></div>
                <div><b>المخزن:</b> ${d.warehouse}</div>
                ${d.costCenter ? `<div><b>مركز الكلفة:</b> ${d.costCenter}</div>` : ''}
                ${d.desc ? `<div style="grid-column:span 2;"><b>البيان:</b> ${d.desc}</div>` : ''}
            </div>
            <table>
                <thead><tr><th style="width:42px;">#</th><th style="text-align:right;">الصنف</th><th style="width:110px;">الوحدة</th><th style="width:110px;">الكمية</th><th style="width:130px;">المخزن</th><th>ملاحظات</th></tr></thead>
                <tbody>${rowsHtml}</tbody>
                <tfoot><tr style="background:#e2e8f0;font-weight:900;"><td colspan="3">إجمالي الأصناف (${d.items.length} صنف)</td><td style="font-size:1.05rem;">${d.fn(totalQty)}</td><td colspan="2">إذن كميات فقط — بدون أسعار</td></tr></tfoot>
            </table>
            <div class="sigs"><div>أمين المخزن</div><div>المستلم / السائق</div><div>الإدارة والاعتماد</div></div>`;
        _openPurchasePrintDoc('إذن بضاعة #' + d.invNo, html);
    };

    window.printPurchaseFinancialStatement = function() {
        const d = _collectCurrentPurchasePrintData();
        if (!d.items.length) { if (typeof showToast === 'function') showToast('⚠️ لا توجد أصناف لطباعة كشف الحساب المالي', 'warning'); return; }
        const co = _getPurchaseCompanyLetterhead();
        const rowsHtml = d.items.map((r, i) => `<tr><td>${i + 1}</td><td style="text-align:right;font-weight:900;">${r.name}</td><td>${r.unit}</td><td>${d.fn(r.qty)}</td><td>${d.fn(r.price)}</td><td style="font-weight:900;">${d.fn(r.total)}</td></tr>`).join('');
        const payLines = [];
        if (d.cashAmt > 0) payLines.push(`<div class="row-kv"><span>💵 سداد نقدي (كاش):</span><span>${d.fn(d.cashAmt)} ${d.curLabel}</span></div>`);
        d.transfers.forEach((t, i) => payLines.push(`<div class="row-kv"><span>🏦 تحويلة #${i + 1} (${t.bank}${t.ref ? ' — ' + t.ref : ''}):</span><span>${d.fn(t.amt)} ${d.curLabel}</span></div>`));
        d.cheques.forEach((c, i) => payLines.push(`<div class="row-kv"><span>✍️ شيك #${i + 1} (${c.bank}${c.no ? ' — ' + c.no : ''}):</span><span>${d.fn(c.amt)} ${d.curLabel}</span></div>`));
        if (d.creditAmt > 0) payLines.push(`<div class="row-kv"><span>⏳ المتبقي آجل على الحساب:</span><span>${d.fn(d.creditAmt)} ${d.curLabel}</span></div>`);
        const totalPaid = d.cashAmt + d.transfers.reduce((s, t) => s + t.amt, 0) + d.cheques.reduce((s, c) => s + c.amt, 0);
        const usdNote = (d.currency === 'SDG' && d.rate > 1) ? `<div class="row-kv"><span>المعادل بالدولار (صرف ${d.fn(d.rate)}):</span><span>$${d.fn(d.grand / d.rate)}</span></div>` : '';
        const html = `
            <div class="lh">
                <div style="display:flex;align-items:center;gap:12px;">
                    ${co.logo ? `<img class="lh-logo" src="${co.logo}" alt="logo">` : ''}
                    <div><h1 class="lh-name">${co.name}</h1><div class="lh-sub">${co.sub}${co.phone ? ' | ' + co.phone : ''}${co.address ? ' | ' + co.address : ''}</div></div>
                </div>
                <div class="doc-badge">📊 كشف حساب مالي<div style="font-size:0.82rem;font-weight:700;margin-top:2px;direction:ltr;">#${d.invNo}</div></div>
            </div>
            <div class="meta">
                <div><b>المورد:</b> ${d.supplier}</div>
                <div><b>التاريخ:</b> <span style="direction:ltr;display:inline-block;">${d.date}</span></div>
                <div><b>العملة / الصرف:</b> ${d.curLabel} (${d.fn(d.rate)})</div>
                <div><b>المخزن:</b> ${d.warehouse}</div>
                <div><b>حركة مالية:</b> ${d.finMovNo && d.finMovNo !== '—' ? d.finMovNo : 'بدون سداد فوري'}</div>
                <div><b>البيان:</b> ${d.desc || '—'}</div>
            </div>
            <table>
                <thead><tr><th style="width:40px;">#</th><th style="text-align:right;">الصنف</th><th style="width:95px;">الوحدة</th><th style="width:85px;">الكمية</th><th style="width:110px;">السعر</th><th style="width:125px;">الجملة</th></tr></thead>
                <tbody>${rowsHtml}</tbody>
            </table>
            <div class="tot-grid">
                <div class="box">
                    <h4>💰 الملخص المالي والمصروفات</h4>
                    <div class="row-kv"><span>إجمالي الأصناف:</span><span>${d.fn(d.itemsSub)}</span></div>
                    <div class="row-kv"><span>🚚 الترحيل:</span><span>${d.fn(d.transport)}</span></div>
                    <div class="row-kv"><span>👷 العتالة / العمالة:</span><span>${d.fn(d.labor)}</span></div>
                    <div class="row-kv"><span>➕ إضافات أخرى:</span><span>${d.fn(d.additions)}</span></div>
                    <div class="row-kv"><span>🏛️ الضريبة:</span><span>${d.fn(d.tax)}</span></div>
                    <div class="row-kv"><span>🏷️ الخصم:</span><span>- ${d.fn(d.discount)}</span></div>
                    <div class="row-kv grand"><span>الإجمالي النهائي الصافي:</span><span>${d.fn(d.grand)} ${d.curLabel}</span></div>
                    ${usdNote}
                </div>
                <div class="box">
                    <h4>💳 تفاصيل السداد والحركة المالية</h4>
                    ${payLines.length ? payLines.join('') : '<div class="row-kv"><span>آجل بالكامل على حساب المورد:</span><span>' + d.fn(d.grand) + ' ' + d.curLabel + '</span></div>'}
                    <div class="row-kv grand"><span>إجمالي المدفوع الآن:</span><span>${d.fn(totalPaid)} ${d.curLabel}</span></div>
                </div>
            </div>
            <div class="sigs"><div>المحاسب</div><div>المورد / المستلم</div><div>المدير المالي</div></div>`;
        _openPurchasePrintDoc('كشف حساب مالي #' + d.invNo, html);
    };
})();
;

/* === js/screens/purchase-inline-26.js === */
(function() {
        window._hubShowInUsd = false;
        window.getHubExchangeRate = function() {
            const elRate = document.getElementById('hdr-exchange-rate');
            if (elRate && parseFloat(elRate.value) > 1) return parseFloat(elRate.value);
            const saved = parseFloat(localStorage.getItem('magaies_usd_exchange_rate') || localStorage.getItem('usd_exchange_rate') || '2650');
            return (saved && saved > 1) ? saved : 2650;
        };
        window.toggleHubSummaryCurrency = function() {
            window._hubShowInUsd = !window._hubShowInUsd;
            if (typeof filterHubTransactions === 'function') filterHubTransactions();
            else if (typeof loadHubTransactions === 'function') loadHubTransactions();
        };
        // 1. Inline Math Calculator (12*24 -> 288) in all numeric inputs (0ms)
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter' && e.key !== 'Tab') return;
            const el = e.target;
            if (!el || el.tagName !== 'INPUT' || el.type === 'date') return;
            const raw = String(el.value || '').trim();
            if (/^[0-9.,+\-*/()\s]+$/.test(raw) && /[+\-*/]/.test(raw.slice(1))) {
                try {
                    const expr = raw.replace(/,/g, '');
                    const val = Function('"use strict";return (' + expr + ')')();
                    if (typeof val === 'number' && isFinite(val)) {
                        el.value = Math.round(val * 100) / 100;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                } catch (_) {}
            }
        }, true);
        // 2. Privacy Eye (****), Split-Screen (50/50), AI Executive CFO Summary & Direct Appearance Button
        window.togglePurchasePrivacyMask = function() {
            document.body.classList.toggle('pur-privacy-masked');
            if (!document.getElementById('pur-privacy-mask-css')) {
                const st = document.createElement('style');
                st.id = 'pur-privacy-mask-css';
                st.textContent = 'body.pur-privacy-masked .fin-val, body.pur-privacy-masked .total-val, body.pur-privacy-masked #t-grand-dynamic-loc, body.pur-privacy-masked #t-grand-dynamic-fc, body.pur-privacy-masked #hub-summary-bar strong { filter: blur(7px); transition: filter 0.2s; } body.pur-privacy-masked .fin-val:hover, body.pur-privacy-masked .total-val:hover { filter: none; }';
                document.head.appendChild(st);
            }
        };
        window.togglePurchaseSplitScreen = function() {
            let sp = document.getElementById('pur-split-screen-pane');
            if (sp) { sp.remove(); document.body.style.width = ''; return; }
            sp = document.createElement('div');
            sp.id = 'pur-split-screen-pane';
            sp.style.cssText = 'position:fixed;top:0;left:0;width:48vw;height:100dvh;z-index:999990;background:#0f172a;border-right:3px solid #38bdf8;box-shadow:12px 0 35px rgba(0,0,0,0.75);display:flex;flex-direction:column;direction:rtl;';
            sp.innerHTML = `<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;background:#1e293b;border-bottom:2px solid #38bdf8;gap:6px;"><span style="color:#fde047;font-weight:900;font-size:0.86rem;">◫ الشاشة المزدوجة الحية</span><select onchange="document.getElementById('pur-split-iframe').src=this.value" style="background:#0b1120;color:#fff;border:1.5px solid #38bdf8;border-radius:6px;padding:3px 8px;font-weight:900;font-size:0.8rem;"><option value="account-statement.php">📊 كشف الحساب</option><option value="purchase-receipt.php">🚛 استلام البضاعة (GRN)</option><option value="sales.php">🛒 شاشة المبيعات</option><option value="master-data.php">🗂️ البيانات الأساسية</option><option value="inbound-Single-Receipt.php">🏦 إشعارات بنكك</option></select><button type="button" onclick="window.togglePurchaseSplitScreen()" style="background:#dc2626;color:#fff;border:none;border-radius:6px;padding:3px 9px;font-weight:900;cursor:pointer;">✕ إغلاق</button></div><iframe id="pur-split-iframe" src="account-statement.php" style="flex:1;width:100%;border:none;background:#fff;"></iframe>`;
            document.body.appendChild(sp);
        };
        window.runPurchaseAiExecutiveSummary = function() {
            const rows = document.querySelectorAll('#hub-transactions-body tr');
            const sumTxt = (document.getElementById('hub-summary-bar') || {}).innerText || '';
            const msg = `📊 تحليل المدير المالي الذكي (AI CFO): إجمالي الحركات الظاهرة في السجل (${rows.length}) حركة. ${sumTxt}. التوصية الذكية: راقب لمبة رادار الأسعار الحمراء في الفاتورة لتجنب ارتفاع التكلفة، واستخدم زر الذكاء الاصطناعي للأسعار لضبط هامش البيع تلقائياً.`;
            if (typeof window.showToast === 'function') window.showToast(msg, 'info', 6500);
            if (typeof window.speakMdExplanationPanelText === 'function') window.speakMdExplanationPanelText(msg);
        };
        window.openPurchaseAlSajanaModal = function() {
            const old = document.getElementById('pur-alsajana-modal');
            if (old) old.remove();
            const invTot = (document.getElementById('grand-total-display') || {}).textContent || '0';
            const totNum = parseFloat(String(invTot).replace(/,/g, '')) || 0;
            const m = document.createElement('div');
            m.id = 'pur-alsajana-modal';
            m.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            m.onclick = (e) => { if (e.target === m) m.remove(); };
            m.innerHTML = `<div style="width:min(520px,94vw);background:#0f172a;border:2px solid #fbbf24;border-radius:14px;padding:16px 18px;color:#fff;box-shadow:0 24px 60px rgba(0,0,0,0.9);">
                <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(251,191,36,0.3);padding-bottom:8px;margin-bottom:10px;">
                    <strong style="color:#fde047;font-size:1rem;font-weight:900;">⚖️ حاسبة البسكول ومعيار الحديد</strong>
                    <button type="button" onclick="document.getElementById('pur-alsajana-modal').remove()" style="background:#dc2626;color:#fff;border:none;border-radius:7px;width:28px;height:28px;font-weight:900;cursor:pointer;">✕</button>
                </div>
                <div style="background:rgba(180,83,9,0.22);border:1px solid rgba(251,191,36,0.45);border-radius:9px;padding:8px 10px;font-size:0.84rem;font-weight:800;color:#fef3c7;margin-bottom:12px;">معيار حديد السجانة: الطن العددي = 135 سيخة | الطن الوزني = 140 سيخة | الشيلة = 15 سيخة</div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:10px;">
                    <div><label style="font-size:0.75rem;color:#94a3b8;font-weight:800;">الوزن الدفتري (طن)</label><input id="pur-bsk-book" type="number" step="0.01" value="10" style="width:100%;height:34px;border-radius:7px;border:1.4px solid #38bdf8;background:#020617;color:#fff;text-align:center;font-weight:900;"></div>
                    <div><label style="font-size:0.75rem;color:#94a3b8;font-weight:800;">وزن البسكول الفعلي</label><input id="pur-bsk-act" type="number" step="0.01" value="10" style="width:100%;height:34px;border-radius:7px;border:1.4px solid #fbbf24;background:#020617;color:#fde047;text-align:center;font-weight:900;"></div>
                    <div><label style="font-size:0.75rem;color:#94a3b8;font-weight:800;">سعر الطن</label><input id="pur-bsk-prc" type="number" step="1" value="${totNum > 0 ? Math.round(totNum / 10) : 0}" style="width:100%;height:34px;border-radius:7px;border:1.4px solid #34d399;background:#020617;color:#6ee7b7;text-align:center;font-weight:900;"></div>
                </div>
                <div id="pur-bsk-out" style="background:rgba(15,23,42,0.85);border:1px solid rgba(56,189,248,0.4);border-radius:9px;padding:9px 12px;font-size:0.86rem;font-weight:900;color:#7dd3fc;text-align:center;">أدخل الأوزان لحساب فرق البسكول والأثر المالي فوراً</div>
            </div>`;
            document.body.appendChild(m);
            const calc = () => {
                const bk = parseFloat(document.getElementById('pur-bsk-book').value) || 0;
                const ac = parseFloat(document.getElementById('pur-bsk-act').value) || 0;
                const pr = parseFloat(document.getElementById('pur-bsk-prc').value) || 0;
                const df = Math.round((ac - bk) * 1000) / 1000;
                const fv = Math.round(df * pr);
                const c = df === 0 ? '#34d399' : (df > 0 ? '#38bdf8' : '#f87171');
                document.getElementById('pur-bsk-out').innerHTML = `<span style="color:${c};">فرق الوزن: ${df > 0 ? '+' : ''}${df} طن | الأثر المالي: ${fv.toLocaleString()}</span>`;
            };
            ['pur-bsk-book', 'pur-bsk-act', 'pur-bsk-prc'].forEach(id => document.getElementById(id).addEventListener('input', calc));
            calc();
        };
        document.addEventListener('DOMContentLoaded', function() {
            /* pur-hub-sovereign-tools removed for clean layout */
        });
    })();
;
