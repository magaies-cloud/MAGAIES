/* حوكمة الطباعة: أصل مرة واحدة، وإعادة الطباعة بإذن المدير مع وسم «نسخة رقم N» — يعترض window.print و Ctrl+P في كل الشاشات */
(function () {
    if (window.MagaiesPrintGuard) return;
    const GOVERNED = { 'direct-sales.php': 1, 'sales-invoice.php': 1, 'purchase.php': 1, 'reserved-sales.php': 1, 'sales-delivery.php': 1, 'purchase-receipt.php': 1, 'purchase-return.php': 1, 'single-cash-payment.php': 1, 'multi-cash-payment.php': 1, 'smart-logistics.php': 1 };
    const page = (location.pathname.split('/').pop() || '').toLowerCase();
    if (!GOVERNED[page]) return;
    const nativePrint = window.print.bind(window);
    const API = 'api/print_registry.php';
    const hdrs = () => {
        const h = { 'Content-Type': 'application/json' };
        const tok = localStorage.getItem('authToken') || localStorage.getItem('erp_token') || localStorage.getItem('saas_token') || '';
        const tid = localStorage.getItem('currentTenantId') || '';
        if (tok) h.Authorization = 'Bearer ' + tok;
        if (tid) h['X-Tenant-Id'] = tid;
        return h;
    };
    const val = (sel) => { const el = document.querySelector(sel); if (!el) return ''; return String(el.value ?? el.textContent ?? '').trim(); };
    function currentDoc() {
        if (window.__mgPrintDoc && window.__mgPrintDoc.id) return { type: window.__mgPrintDoc.type || page, id: String(window.__mgPrintDoc.id) };
        const id = ['#hdr-inv-no', '#inv-number', '#voucher-number', '#voucher-no', '#hdr-voucher-no', '#receipt-number'].map(val).find(v => v && v !== '0' && !/جديد|new/i.test(v));
        return id ? { type: page, id } : null;
    }
    function claimSync(doc, extra) {
        try {
            const x = new XMLHttpRequest();
            x.open('POST', API, false);
            Object.entries(hdrs()).forEach(([k, v]) => x.setRequestHeader(k, v));
            x.send(JSON.stringify(Object.assign({ action: 'claim', doc_type: doc.type, doc_id: doc.id }, extra || {})));
            return JSON.parse(x.responseText || '{}');
        } catch (e) { return { success: false, offline: true }; }
    }
    function stamp(text, color) {
        const s = document.createElement('style');
        s.id = 'mg-print-stamp'; s.media = 'print';
        s.textContent = `body::after{content:"${text.replace(/"/g, '')}";position:fixed;top:4mm;left:50%;transform:translateX(-50%);z-index:2147483647;font:900 13pt Cairo,Tajawal,sans-serif;color:${color};border:2.5px solid ${color};border-radius:6px;padding:2px 14px;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}`;
        document.head.appendChild(s);
        setTimeout(() => s.remove(), 1500);
    }
    function askManager(doc, info) {
        return new Promise(resolve => {
            const w = document.createElement('div');
            w.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,.72);z-index:2147483646;display:flex;align-items:center;justify-content:center;font-family:Cairo,Tajawal,sans-serif;direction:rtl';
            w.innerHTML = `<div style="background:#fff;color:#0f172a;border:3px solid #e11d48;border-radius:14px;padding:18px 20px;width:min(420px,92vw);box-shadow:0 20px 60px rgba(0,0,0,.4)">
                <div style="font-weight:900;font-size:1.15rem;color:#e11d48;margin-bottom:6px">🔒 إعادة طباعة تتطلب إذن المدير</div>
                <div style="font-weight:800;font-size:.9rem;margin-bottom:12px;line-height:1.7">المستند <b>${doc.id}</b> طُبع ${info.print_count} مرة${info.first_by ? ` (أول طباعة: ${info.first_by}${info.first_at ? ' — ' + info.first_at : ''})` : ''}.<br>أدخل بيانات المدير للموافقة:</div>
                <input id="mg-pg-u" placeholder="اسم مستخدم المدير" autocomplete="off" style="width:100%;height:42px;margin-bottom:8px;border:2px solid #cbd5e1;border-radius:8px;padding:0 10px;font:800 1rem Cairo">
                <input id="mg-pg-p" type="password" placeholder="كلمة مرور المدير" autocomplete="new-password" style="width:100%;height:42px;margin-bottom:8px;border:2px solid #cbd5e1;border-radius:8px;padding:0 10px;font:800 1rem Cairo">
                <div id="mg-pg-e" style="color:#e11d48;font-weight:900;min-height:20px;font-size:.85rem"></div>
                <div style="display:flex;gap:8px;margin-top:6px"><button id="mg-pg-ok" style="flex:1;height:42px;border:0;border-radius:8px;background:#059669;color:#fff;font:900 1rem Cairo;cursor:pointer">موافقة وطباعة</button><button id="mg-pg-x" style="flex:1;height:42px;border:0;border-radius:8px;background:#64748b;color:#fff;font:900 1rem Cairo;cursor:pointer">إلغاء</button></div></div>`;
            document.body.appendChild(w);
            const html = document.documentElement.outerHTML;
            const close = (r) => { w.remove(); resolve(r); };
            w.querySelector('#mg-pg-x').onclick = () => close(null);
            w.querySelector('#mg-pg-ok').onclick = () => {
                const r = claimSync(doc, { mgr_user: w.querySelector('#mg-pg-u').value.trim(), mgr_pass: w.querySelector('#mg-pg-p').value });
                if (r && r.allowed) close({ res: r, html }); else w.querySelector('#mg-pg-e').textContent = (r && r.error) || 'تعذّرت الموافقة';
            };
            setTimeout(() => w.querySelector('#mg-pg-u').focus(), 30);
        });
    }
    function printSnapshot(html) {
        const f = document.createElement('iframe');
        f.style.cssText = 'position:fixed;width:0;height:0;border:0;right:0;bottom:0';
        document.body.appendChild(f);
        const base = `<base href="${location.href.replace(/[^/]*$/, '')}">`;
        f.contentDocument.open(); f.contentDocument.write(html.replace(/<head([^>]*)>/i, `<head$1>${base}`)); f.contentDocument.close();
        setTimeout(() => { try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) {} setTimeout(() => f.remove(), 4000); }, 700);
    }
    window.print = function () {
        const P = window.MagaieesPermissions;
        if (P && typeof P.canUserDoAction === 'function' && !P.canUserDoAction(page, 'print') && !P.canUserDoAction(page, 'print_permit')) {
            if (typeof window.showToast === 'function') window.showToast('⛔ ليس لديك صلاحية الطباعة في هذه الشاشة', 'error');
            return;
        }
        const doc = currentDoc();
        if (!doc) { stamp('مسودة غير محفوظة — غير معتمدة', '#b45309'); return nativePrint(); }
        const r = claimSync(doc);
        if (r && r.allowed) {
            if (r.copy_no > 1) stamp(`نسخة رقم ${r.copy_no} — موافقة: ${r.approved_by || r.actor} — ${r.printed_at}`, '#b91c1c');
            return nativePrint();
        }
        if (r && r.need_approval) {
            const snap = document.documentElement.outerHTML;
            askManager(doc, r).then(ok => {
                if (!ok) return;
                const mark = `<style media="print">body::after{content:"نسخة رقم ${ok.res.copy_no} — موافقة المدير: ${String(ok.res.approved_by || '').replace(/"/g, '')} — ${ok.res.printed_at}";position:fixed;top:4mm;left:50%;transform:translateX(-50%);font:900 13pt Cairo,sans-serif;color:#b91c1c;border:2.5px solid #b91c1c;border-radius:6px;padding:2px 14px;background:#fff}</style>`;
                printSnapshot(snap.replace(/<\/head>/i, mark + '</head>'));
            });
            return;
        }
        if (r && r.offline) { if (typeof window.showToast === 'function') window.showToast('تعذّر الاتصال بسجل الطباعة — الطباعة متوقفة حفاظاً على الحوكمة', 'error'); return; }
        if (typeof window.showToast === 'function') window.showToast((r && r.error) || 'الطباعة غير مسموحة', 'error');
    };
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'p') { e.preventDefault(); e.stopImmediatePropagation(); window.print(); }
    }, true);
    window.MagaiesPrintGuard = { currentDoc, claimSync, nativePrint };
})();
