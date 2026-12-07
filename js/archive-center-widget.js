(function(){
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  const fmtKb = kb => kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : kb.toFixed(1) + ' KB';
  const state = {};

  async function loadArchiveCenter(mountId, scope) {
    const host = document.getElementById(mountId);
    if (!host) return;
    scope = scope || 'tenant';
    state[mountId] = state[mountId] || { scope, activeCat: 'bourse_public', q: '', data: null };
    state[mountId].scope = scope;
    host.innerHTML = '<div style="padding:20px;text-align:center;font-weight:900;opacity:.8;">⏳ جاري تحميل مركز الأرشيف وحساب المساحة...</div>';
    try {
      const r = await fetch('api/archive_center.php?action=list&scope=' + encodeURIComponent(scope) + '&_t=' + Date.now()).then(x => x.json());
      if (!r || !r.success) throw new Error('err');
      state[mountId].data = r;
      render(mountId);
    } catch (e) {
      host.innerHTML = '<div style="padding:18px;border-radius:12px;background:rgba(225,29,72,.15);border:1.5px solid #f43f5e;color:#fda4af;font-weight:900;">⚠️ تعذر تحميل بيانات الأرشيف حالياً.</div>';
    }
  }

  function render(mountId) {
    const host = document.getElementById(mountId);
    const st = state[mountId];
    if (!host || !st || !st.data) return;
    const d = st.data;
    const cats = d.categories || [];
    const cur = cats.find(c => c.key === st.activeCat) || cats[0];
    const q = (st.q || '').trim().toLowerCase();
    const list = (cur?.items || []).filter(it => !q || (it.title + ' ' + it.meta + ' ' + it.code + ' ' + it.badge).toLowerCase().includes(q));
    const scopeLbl = st.scope === 'saas' ? 'السيادي الشامل (SaaS)' : 'المنشأة المحلية';
    const pol = d.policy || { archive_enabled: true, auto_clean_days: 0, auto_clean_max_mb: 0 };
    const daysVal = Number(pol.auto_clean_days || 0);
    const mbVal = Number(pol.auto_clean_max_mb || 0);

    host.innerHTML = `
      <div style="border-radius:16px;padding:16px;background:linear-gradient(155deg,#0f172a,#152342);border:2px solid #f59e0b;color:#fff;font-family:Tajawal,Cairo,sans-serif;direction:rtl;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-bottom:12px;border-bottom:1.5px dashed rgba(251,191,36,.35);">
          <div>
            <h3 style="margin:0;font-weight:900;font-size:1.18rem;color:#fde047;">🗄️ مركز الأرشيف الشامل وتفريغ المساحة — ${scopeLbl}</h3>
            <div style="font-size:.84rem;color:#cbd5e1;font-weight:800;margin-top:3px;">إجمالي السجلات المؤرشفة: <b style="color:#38bdf8;">${d.total_count}</b> | المساحة المستهلكة: <b style="color:#34d399;">${fmtKb(d.total_size_kb || 0)}</b>${pol.last_auto_clean_at ? ` | 🧹 آخر تنظيف آلي: <b style="color:#fde047;">${esc(pol.last_auto_clean_at)}</b>` : ''}</div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" onclick="window.loadArchiveCenter('${mountId}','${st.scope}')" style="padding:8px 14px;border-radius:10px;background:#0284c7;border:1.5px solid #38bdf8;color:#fff;font-weight:900;cursor:pointer;">🔄 تحديث</button>
            <button type="button" onclick="window._archClearAll('${mountId}')" style="padding:8px 14px;border-radius:10px;background:#e11d48;border:1.5px solid #fda4af;color:#fff;font-weight:900;cursor:pointer;">🧹 مسح الأرشيف بالكامل (تفريغ المساحة)</button>
          </div>
        </div>

        <div style="margin:12px 0;padding:12px;border-radius:12px;background:rgba(16,185,129,.12);border:1.5px solid rgba(52,211,153,.5);display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;">
          <label style="display:inline-flex;align-items:center;gap:7px;font-weight:900;font-size:.88rem;cursor:pointer;color:#6ee7b7;">
            <input type="checkbox" id="${mountId}-en" ${pol.archive_enabled !== false ? 'checked' : ''} onchange="window._archSavePol('${mountId}')" style="width:18px;height:18px;accent-color:#10b981;">
            <span>🗄️ تفعيل الأرشفة (أزل الصح لإيقاف الأرشفة وتفريغها تلقائياً)</span>
          </label>
          <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;font-size:.83rem;font-weight:900;">
            <label style="display:inline-flex;align-items:center;gap:6px;">⏱️ المسح الآلي بالزمن:
              <select id="${mountId}-days" onchange="window._archSavePol('${mountId}')" style="padding:5px 9px;border-radius:8px;background:#0b1120;border:1.3px solid #38bdf8;color:#fde047;font-weight:900;">
                <option value="0" ${daysVal===0?'selected':''}>يدوي فقط</option>
                <option value="7" ${daysVal===7?'selected':''}>كل أسبوع (7 أيام)</option>
                <option value="15" ${daysVal===15?'selected':''}>كل 15 يوم</option>
                <option value="30" ${daysVal===30?'selected':''}>كل شهر (30 يوماً)</option>
                <option value="90" ${daysVal===90?'selected':''}>كل 3 شهور</option>
                <option value="180" ${daysVal===180?'selected':''}>كل 6 شهور</option>
              </select>
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;">💾 المسح الآلي بالحجم:
              <select id="${mountId}-mb" onchange="window._archSavePol('${mountId}')" style="padding:5px 9px;border-radius:8px;background:#0b1120;border:1.3px solid #34d399;color:#6ee7b7;font-weight:900;">
                <option value="0" ${mbVal===0?'selected':''}>بدون حد حجم</option>
                <option value="50" ${mbVal===50?'selected':''}>عند 50 ميجا</option>
                <option value="150" ${mbVal===150?'selected':''}>عند 150 ميجا</option>
                <option value="250" ${mbVal===250?'selected':''}>عند 250 ميجا</option>
                <option value="512" ${mbVal===512?'selected':''}>عند نصف جيجا (512MB)</option>
                <option value="1024" ${mbVal===1024?'selected':''}>عند 1 جيجا</option>
                <option value="5120" ${mbVal===5120?'selected':''}>عند 5 جيجا</option>
                <option value="10240" ${mbVal===10240?'selected':''}>عند 10 جيجا</option>
              </select>
            </label>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px;margin:12px 0;">
          ${cats.map(c => {
            const on = c.key === cur.key;
            return `<button type="button" onclick="window._archPickCat('${mountId}','${c.key}')" style="text-align:right;padding:10px 12px;border-radius:12px;cursor:pointer;border:1.8px solid ${on ? '#fbbf24' : '#334155'};background:${on ? 'rgba(245,158,11,.22)' : 'rgba(15,23,42,.75)'};color:#fff;">
              <div style="font-weight:900;font-size:.86rem;">${c.icon} ${esc(c.label)}</div>
              <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:.78rem;font-weight:800;color:#cbd5e1;">
                <span>📦 ${c.count} سجل</span><span style="color:#34d399;">💾 ${fmtKb(c.size_kb || 0)}</span>
              </div>
            </button>`;
          }).join('')}
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
          <input type="text" value="${esc(st.q)}" oninput="window._archSearch('${mountId}',this.value)" placeholder="🔍 ابحث داخل ${esc(cur.label)}..." style="flex:1;min-width:200px;padding:8px 12px;border-radius:10px;background:#0b1120;border:1.5px solid #475569;color:#fff;font-weight:800;">
          <button type="button" onclick="window._archClearCat('${mountId}','${cur.key}')" style="padding:8px 14px;border-radius:10px;background:#be123c;border:1.5px solid #fda4af;color:#fff;font-weight:900;cursor:pointer;">🗑️ مسح قسم (${esc(cur.icon)} ${cur.count}) وتفريغ ${fmtKb(cur.size_kb || 0)}</button>
        </div>

        <div style="max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;">
          ${list.length ? list.map(it => `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-radius:10px;background:rgba(11,17,32,.85);border:1px solid rgba(148,163,184,.28);">
              <div style="min-width:0;flex:1;">
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:3px;">
                  <span style="padding:2px 8px;border-radius:6px;background:#1e3a8a;color:#93c5fd;font-size:.74rem;font-weight:900;">${esc(it.badge)}</span>
                  ${it.code ? `<span style="color:#fde047;font-size:.76rem;font-weight:900;">#${esc(it.code)}</span>` : ''}
                  ${it.time ? `<span style="color:#94a3b8;font-size:.74rem;font-weight:700;">🕒 ${esc(it.time)}</span>` : ''}
                </div>
                <div style="font-weight:800;font-size:.86rem;color:#f8fafc;word-break:break-word;">${esc(it.title)}</div>
                ${it.meta ? `<div style="font-size:.76rem;color:#94a3b8;font-weight:700;">${esc(it.meta)}</div>` : ''}
              </div>
              <div style="display:flex;gap:5px;flex-shrink:0;">
                ${cur.key === 'bourse_public' && it.status === 'closed' ? `<button type="button" onclick="window._archAct('${mountId}','restore_item','${cur.key}','${esc(it.id)}')" style="padding:5px 9px;border-radius:8px;background:#059669;border:none;color:#fff;font-weight:900;font-size:.76rem;cursor:pointer;">♻️ استعادة</button>` : ''}
                <button type="button" onclick="window._archAct('${mountId}','delete_item','${cur.key}','${esc(it.id)}')" style="padding:5px 9px;border-radius:8px;background:#dc2626;border:none;color:#fff;font-weight:900;font-size:.76rem;cursor:pointer;">🗑️ حذف</button>
              </div>
            </div>
          `).join('') : '<div style="padding:24px;text-align:center;color:#94a3b8;font-weight:800;">✨ هذا القسم نظيف وفارغ حالياً — صفر مساحة مستهلكة.</div>'}
        </div>
      </div>`;
  }

  window.loadArchiveCenter = loadArchiveCenter;
  window._archPickCat = (m, k) => { if (state[m]) { state[m].activeCat = k; render(m); } };
  window._archSearch = (m, v) => { if (state[m]) { state[m].q = v; render(m); } };
  window._archAct = async (m, act, cat, id) => {
    const st = state[m]; if (!st) return;
    await fetch('api/archive_center.php?action=' + act, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ scope: st.scope, category: cat, id }) });
    loadArchiveCenter(m, st.scope);
  };
  window._archClearCat = async (m, cat) => {
    const st = state[m]; if (!st) return;
    if (!confirm('⚠️ هل تريد مسح جميع سجلات هذا القسم نهائياً وتفريغ مساحته؟')) return;
    await fetch('api/archive_center.php?action=clear_category', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ scope: st.scope, category: cat }) });
    if (window.showToast) window.showToast('🧹 تم مسح القسم وتفريغ المساحة بنجاح', 'success');
    loadArchiveCenter(m, st.scope);
  };
  window._archSavePol = async (m) => {
    const st = state[m]; if (!st) return;
    const payload = {
      scope: st.scope,
      archive_enabled: !!document.getElementById(m + '-en')?.checked,
      auto_clean_days: +(document.getElementById(m + '-days')?.value || 0),
      auto_clean_max_mb: +(document.getElementById(m + '-mb')?.value || 0)
    };
    await fetch('api/archive_center.php?action=save_policy', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    if (window.showToast) window.showToast('✅ تم حفظ سياسة الأرشيف والتنظيف الآلي فوراً', 'success');
    loadArchiveCenter(m, st.scope);
  };
  window._archClearAll = async (m) => {
    const st = state[m]; if (!st) return;
    if (!confirm('⚠️ تأكيد نهائي: مسح الأرشيف بالكامل (البورصة + الداخلية + الإشعارات + المزادات + سجل الأسعار) لتفريغ المساحة؟')) return;
    await fetch('api/archive_center.php?action=clear_all', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ scope: st.scope }) });
    if (window.showToast) window.showToast('🧹 تم تفريغ الأرشيف بالكامل وتحرير المساحة بنجاح', 'success');
    loadArchiveCenter(m, st.scope);
  };
})();
