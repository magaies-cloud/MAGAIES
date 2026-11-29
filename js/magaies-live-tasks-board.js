/**
 * MAGAIEES ERP — Ultra-Light Numbered Tasks & Commands Checklist (Zero Timers / 0ms Mic Impact)
 */
(function () {
    'use strict';
    if (window.__magaiesLiveTasksLoaded) return;
    window.__magaiesLiveTasksLoaded = true;

    const KEY = 'magaies_live_numbered_tasks_v1';
    const SEED = [
        { id: 1, text: 'استعادة الأزرار الستة المنسقة في أعلى اليسار (درع الحماية • المرشد • القرآن / الحوار • السمات • الرجوع)', done: true },
        { id: 2, text: 'إلغاء التلفاز نهائياً وتحويله لإذاعة القرآن الكريم فقط بصوت خفيف هادئ (35%) أثناء العمل', done: true },
        { id: 3, text: 'إضافة اللغات الست داخل شاشة الضبط (عربي، إنجليزي، هندي، باكستاني، تركي، صيني) بصفر ثقل (0ms)', done: true },
        { id: 4, text: 'إزالة مايك الحوار المكرر في الأسفل والإبقاء على الحوار بالأعلى والمساعد الذكي الشامل للشات الكتابي', done: true },
        { id: 5, text: 'تفعيل لوحة المهام المرقمة الحية على الشاشة لتسجيل الأوامر (1، 2، 3...) ووضع علامة صح (✅) دون تعليق المايك', done: true }
    ];

    function loadTasks() {
        try {
            const raw = localStorage.getItem(KEY);
            if (!raw) { localStorage.setItem(KEY, JSON.stringify(SEED)); return SEED.slice(); }
            const arr = JSON.parse(raw);
            return Array.isArray(arr) ? arr : SEED.slice();
        } catch (e) { return SEED.slice(); }
    }

    function saveTasks(list) {
        try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {}
        syncBadge(list);
    }

    function syncBadge(list) {
        const b = document.getElementById('mg-tasks-fab-count');
        if (!b) return;
        const pending = (list || loadTasks()).filter(t => !t.done).length;
        b.textContent = pending > 0 ? String(pending) : '✓';
        b.style.background = pending > 0 ? '#f59e0b' : '#10b981';
    }

    function renderRows() {
        const box = document.getElementById('mg-tasks-list-body');
        if (!box) return;
        const list = loadTasks();
        syncBadge(list);
        if (!list.length) {
            box.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:18px;font-weight:800;">لا توجد مهام مسجلة — اكتب الأمر رقم 1 بالأسفل واضغط إضافة</div>';
            return;
        }
        box.innerHTML = list.map((t, idx) => `
            <div style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:10px;background:${t.done ? 'rgba(16,185,129,0.14)' : 'rgba(15,23,42,0.85)'};border:1.5px solid ${t.done ? '#10b981' : 'rgba(56,189,248,0.35)'};">
                <span style="min-width:26px;height:26px;border-radius:7px;background:${t.done ? '#059669' : '#1e293b'};color:#fff;font-weight:900;font-size:12.5px;display:inline-flex;align-items:center;justify-content:center;">${idx + 1}</span>
                <button type="button" data-act="toggle" data-idx="${idx}" style="width:26px;height:26px;border-radius:7px;border:2px solid ${t.done ? '#34d399' : '#94a3b8'};background:${t.done ? '#10b981' : 'transparent'};color:#fff;font-size:14px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;" title="وضع / إلغاء علامة صح">${t.done ? '✓' : ''}</button>
                <span style="flex:1;font-size:13px;font-weight:800;color:${t.done ? '#a7f3d0' : '#ffffff'};text-decoration:${t.done ? 'line-through' : 'none'};line-height:1.45;">${String(t.text || '').replace(/</g, '&lt;')}</span>
                <button type="button" data-act="del" data-idx="${idx}" style="background:transparent;border:none;color:#f87171;font-size:14px;font-weight:900;cursor:pointer;padding:2px 6px;" title="حذف المهمة">✕</button>
            </div>
        `).join('');
    }

    window.openMagaiesTasksBoard = function () {
        let modal = document.getElementById('mg-live-tasks-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'mg-live-tasks-modal';
            modal.style.cssText = 'position:fixed;inset:0;z-index:999998;background:rgba(2,6,23,0.65);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            modal.innerHTML = `
                <div onclick="event.stopPropagation()" style="width:100%;max-width:620px;background:#0b1324;border:2px solid #fbbf24;border-radius:18px;box-shadow:0 20px 50px rgba(0,0,0,0.85);overflow:hidden;display:flex;flex-direction:column;max-height:84vh;">
                    <div style="padding:12px 16px;background:linear-gradient(135deg,#064e3b,#0f172a);border-bottom:1.5px solid rgba(251,191,36,0.45);display:flex;align-items:center;justify-content:space-between;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:18px;">📋</span>
                            <span style="font-size:15px;font-weight:900;color:#fef08a;">جدول المهام والأوامر المرقمة (متابعة فورية ✅)</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <button type="button" id="mg-tasks-clear-done" style="background:rgba(244,63,94,0.2);border:1px solid #fb7185;color:#fecdd3;border-radius:8px;padding:4px 9px;font-size:11.5px;font-weight:800;cursor:pointer;">مسح المنجز</button>
                            <button type="button" id="mg-tasks-close" style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);color:#fff;border-radius:8px;width:28px;height:28px;font-weight:900;cursor:pointer;">✕</button>
                        </div>
                    </div>
                    <div style="padding:10px 14px;background:#0f172a;border-bottom:1px solid rgba(255,255,255,0.08);display:flex;gap:8px;">
                        <input id="mg-tasks-input" type="text" placeholder="اكتب أمرك أو عدة أوامر مفصولة بـ ( - أو سطر ) واضغط Enter لإضافتها مرقمة..." style="flex:1;height:38px;padding:0 12px;border-radius:10px;background:#020617;border:1.5px solid #38bdf8;color:#fff;font-size:13px;font-weight:800;outline:none;">
                        <button type="button" id="mg-tasks-add-btn" style="height:38px;padding:0 16px;border-radius:10px;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #34d399;color:#fff;font-size:13px;font-weight:900;cursor:pointer;">+ إضافة</button>
                    </div>
                    <div id="mg-tasks-list-body" style="padding:12px 14px;overflow-y:auto;display:flex;flex-direction:column;gap:7px;flex:1;"></div>
                </div>
            `;
            modal.onclick = () => { modal.style.display = 'none'; };
            document.body.appendChild(modal);

            const inp = document.getElementById('mg-tasks-input');
            const addFn = () => {
                const raw = (inp.value || '').trim();
                if (!raw) return;
                const list = loadTasks();
                raw.split(/\n|(?:\s+-\s+)/).map(s => s.trim()).filter(Boolean).forEach(part => {
                    list.push({ id: Date.now() + Math.random(), text: part, done: false });
                });
                inp.value = '';
                saveTasks(list);
                renderRows();
            };
            document.getElementById('mg-tasks-add-btn').onclick = addFn;
            inp.addEventListener('keydown', e => { if (e.key === 'Enter') addFn(); });
            document.getElementById('mg-tasks-close').onclick = () => { modal.style.display = 'none'; };
            document.getElementById('mg-tasks-clear-done').onclick = () => {
                saveTasks(loadTasks().filter(t => !t.done));
                renderRows();
            };
            document.getElementById('mg-tasks-list-body').addEventListener('click', e => {
                const btn = e.target.closest('button[data-act]');
                if (!btn) return;
                const idx = parseInt(btn.getAttribute('data-idx'), 10);
                const act = btn.getAttribute('data-act');
                const list = loadTasks();
                if (!list[idx]) return;
                if (act === 'toggle') list[idx].done = !list[idx].done;
                else if (act === 'del') list.splice(idx, 1);
                saveTasks(list);
                renderRows();
            });
        }
        modal.style.display = 'flex';
        renderRows();
    };

    function mountFab() {
        if (document.getElementById('mg-tasks-fab-btn')) return;
        const btn = document.createElement('button');
        btn.id = 'mg-tasks-fab-btn';
        btn.type = 'button';
        btn.title = '📋 جدول المهام والأوامر المرقمة (1، 2، 3... ✅)';
        btn.style.cssText = 'position:fixed;bottom:82px;left:14px;z-index:99994;height:40px;padding:0 12px;border-radius:999px;background:linear-gradient(135deg,#064e3b,#0f172a);color:#fef08a;border:1.8px solid #fbbf24;font-family:Cairo,Tajawal,sans-serif;font-size:12px;font-weight:900;cursor:pointer;box-shadow:0 6px 18px rgba(0,0,0,0.6);display:inline-flex;align-items:center;gap:6px;';
        btn.innerHTML = '<span>📋</span><span>المهام</span><span id="mg-tasks-fab-count" style="min-width:18px;height:18px;padding:0 4px;border-radius:999px;background:#10b981;color:#fff;font-size:11px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;">✓</span>';
        btn.onclick = () => window.openMagaiesTasksBoard();
        document.body.appendChild(btn);
        syncBadge();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountFab, { once: true });
    else mountFab();
})();
