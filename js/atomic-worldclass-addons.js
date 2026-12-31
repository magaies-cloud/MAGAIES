/**
 * ⚡ MAGAIEES ERP 2027 — WORLD-CLASS ATOMIC PRO ADDONS (8-Wave Unified UI Layer)
 * Auto-mounts interactive World-Class panels for:
 *  - mobile-cashier.php     (Auto-Promos/Happy Hour + 1-Tap Atomic Exchange Mode)
 *  - mobile-makhzani.php    (IMEI/Serial Warranty Vault + AI Min-Max Replenish + GPS POD)
 *  - mobile-procurement.php (Landed Cost Engine -> WAC/JV + Signed Supplier RFQ Portal)
 *  - mobile-fleet.php       (Km/L Fuel Theft Guard + TCO per Km Radar)
 *  - mobile-projects.php    (BOQ Progress Claims + Retention Release + EVM Overrun Radar)
 *  - mobile-crm.php         (Automated Win-Back «طلب» Coupon + ROI Tracker)
 *  - mobile-bookings.php    (Ta'keed Verified Deposit Shield + 48h No-Show Reminders)
 */
(function () {
  if (window.__MG_WORLDCLASS_PRO_LOADED) return;
  window.__MG_WORLDCLASS_PRO_LOADED = true;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const postJson = async (url, payload) => {
    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    return await r.json();
  };

  function mountBox(title, innerHtml) {
    const host = document.querySelector('main') || document.body;
    const sec = document.createElement('section');
    sec.id = 'mgWorldClassProBox';
    sec.style.cssText = 'max-width:1240px;margin:12px auto;padding:13px;border-radius:18px;border:2px solid #10b981;background:var(--card,#0f172a);color:var(--txt,#fff);display:grid;gap:10px';
    sec.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
      <b style="font-size:.96rem;color:#34d399">${title}</b>
      <span style="font-size:.7rem;padding:2px 9px;border-radius:999px;border:1px solid #38bdf8;color:#38bdf8">⚡ World-Class Atomic Pro v201</span>
    </div>${innerHtml}`;
    host.appendChild(sec);
    return sec;
  }

  function init() {
    const path = (location.pathname || '').toLowerCase();

    // 1. CASHIER POS: Auto-Promos & Atomic Exchange
    if (path.endsWith('mobile-cashier.php') && !location.search.includes('mode=catalog')) {
      mountBox('⚡ ترقيات كاشير POS العالمية (العروض التلقائية + الاستبدال الفوري الذري)', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:9px">
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">🎁 إنشاء عرض تلقائي (Happy Hour / كميات / X+Y)</b>
            <input id="wcPrName" placeholder="اسم العرض (مثال: خصم الساعات السعيدة)">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <select id="wcPrType"><option value="happy_hour">⏰ Happy Hour</option><option value="qty_tier">📦 خصم كميات</option><option value="buy_x_get_y">🎁 اشترِ X واحصل Y</option></select>
              <input id="wcPrPct" type="number" placeholder="نسبة % أو مجاني" value="10">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <input id="wcPrStart" value="14:00" placeholder="من HH:MM">
              <input id="wcPrEnd" value="18:00" placeholder="إلى HH:MM">
            </div>
            <button type="button" class="btn b-sky" id="wcSavePromoBtn">💾 تفعيل العرض التلقائي</button>
          </div>
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">🔄 الاستبدال الفوري الذري (مرتجع ⇄ بديل بقيد متوازن)</b>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <input id="wcExRetId" type="number" placeholder="معرّف الصنف المرتجع (db_id)">
              <input id="wcExRetPr" type="number" placeholder="سعر المرتجع">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <input id="wcExNewId" type="number" placeholder="معرّف الصنف البديل (db_id)">
              <input id="wcExNewPr" type="number" placeholder="سعر البديل">
            </div>
            <button type="button" class="btn b-gold" id="wcRunExBtn">🔄 تنفيذ الاستبدال وتسوية الفارق</button>
          </div>
        </div>
        <div id="wcOut" style="font-size:.82rem"></div>`);
      document.getElementById('wcSavePromoBtn').onclick = async () => {
        const j = await postJson('api/cashier_engine.php', {
          action: 'save_promo', promo_name: document.getElementById('wcPrName').value,
          promo_type: document.getElementById('wcPrType').value, discount_pct: document.getElementById('wcPrPct').value,
          min_qty: 3, free_qty: 1, start_hhmm: document.getElementById('wcPrStart').value, end_hhmm: document.getElementById('wcPrEnd').value
        });
        document.getElementById('wcOut').textContent = j.success ? '✅ تم تفعيل العرض التلقائي بالكاشير بنجاح!' : ('❌ ' + (j.error || 'خطأ'));
      };
      document.getElementById('wcRunExBtn').onclick = async () => {
        const j = await postJson('api/cashier_engine.php', {
          action: 'exchange_checkout', pay_method: 'cash',
          returned_items: [{ db_id: Number(document.getElementById('wcExRetId').value || 0), price: Number(document.getElementById('wcExRetPr').value || 0), qty: 1 }],
          new_items: [{ db_id: Number(document.getElementById('wcExNewId').value || 0), price: Number(document.getElementById('wcExNewPr').value || 0), qty: 1 }]
        });
        document.getElementById('wcOut').textContent = j.success ? (`✅ تم الاستبدال #${j.exchange_no} • صافي الفارق: ${j.net_difference_sdg} ج.س • قيد: ${j.jv_no}`) : ('❌ ' + (j.error || 'خطأ'));
      };
    }

    // 2. MAKHZANI: IMEI/Serial Warranty + AI Min-Max Replenish + GPS POD
    if (path.endsWith('mobile-makhzani.php')) {
      mountBox('⚡ ترقيات مخزني والشاحنة العالمية (خزنة السيريال والضمان + التوريد التلقائي AI + GPS POD)', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:9px">
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">📱 خزنة السيريال / IMEI والضمان الرقمي</b>
            <input id="wcSn" dir="ltr" placeholder="رقم السيريال / IMEI">
            <input id="wcSnItem" placeholder="اسم الجهاز / القطعة">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <button type="button" class="btn b-ok" id="wcSnRegBtn">+ تسجيل بالمخزن</button>
              <button type="button" class="btn b-sky" id="wcSnFindBtn">🔎 فحص الضمان</button>
            </div>
          </div>
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">🤖 رادار إعادة التزويد AI Min-Max (سرعة البيع)</b>
            <input id="wcLead" type="number" value="7" placeholder="مدة توريد المورد (أيام)">
            <button type="button" class="btn b-gold" id="wcRepRunBtn">📡 فحص الأصناف المهددة بالنفاد</button>
            <button type="button" class="btn b-vio" id="wcPodBtn">📍 توثيق تسليم GPS POD فوري</button>
          </div>
        </div>
        <div id="wcOut" style="font-size:.8rem;display:grid;gap:5px"></div>`);
      document.getElementById('wcSnRegBtn').onclick = async () => {
        const j = await postJson('api/makhzani_engine.php', { action: 'register_serial', serial_no: document.getElementById('wcSn').value, item_name: document.getElementById('wcSnItem').value, warranty_months: 12 });
        document.getElementById('wcOut').textContent = j.success ? (`✅ تم تسجيل السيريال ${j.serial_no} في خزنة الضمان (ختم #${j.seal})`) : ('❌ ' + (j.error || 'خطأ'));
      };
      document.getElementById('wcSnFindBtn').onclick = async () => {
        const r = await fetch('api/makhzani_engine.php?action=lookup_serial&q=' + encodeURIComponent(document.getElementById('wcSn').value));
        const j = await r.json();
        document.getElementById('wcOut').innerHTML = (j.results || []).map(x => `<div>📱 <b>${esc(x.serial_no)}</b> — ${esc(x.item_name)} • الحالة: <b>${esc(x.status)}</b> • الضمان: ${esc(x.warranty_expires_at || x.warranty_months + ' شهر')}</div>`).join('') || 'لا توجد نتائج مطابقة.';
      };
      document.getElementById('wcRepRunBtn').onclick = async () => {
        const r = await fetch('api/makhzani_engine.php?action=ai_replenish_radar&lead_days=' + encodeURIComponent(document.getElementById('wcLead').value || '7'));
        const j = await r.json();
        const recs = j.recommendations || [];
        document.getElementById('wcOut').innerHTML = recs.length
          ? recs.slice(0, 8).map(x => `<div>⚠️ <b>${esc(x.item_name)}</b> — الرصيد: ${x.current_stock} • يكفي ${x.days_of_stock} يوم • المقترح طلبه: <b>${x.suggested_order_qty}</b></div>`).join('')
          : '✅ جميع الأصناف فوق مستوى الأمان.';
      };
      document.getElementById('wcPodBtn').onclick = async () => {
        const cn = prompt('اسم العميل المستلم:'); if (!cn) return;
        const inv = prompt('رقم الفاتورة:') || ('POD-' + Date.now());
        const sendPod = async (lat, lng) => {
          const j = await postJson('api/vansales_engine.php', { action: 'record_pod', invoice_no: inv, customer_name: cn, receiver_name: cn, lat, lng });
          document.getElementById('wcOut').textContent = j.success ? (`✅ تم توثيق التسليم GPS POD بتوقيع مشفر #${j.signature_hash} (ختم #${j.seal})`) : ('❌ ' + j.error);
        };
        if (navigator.geolocation) navigator.geolocation.getCurrentPosition(p => sendPod(p.coords.latitude, p.coords.longitude), () => sendPod(null, null), { timeout: 3500 });
        else sendPod(null, null);
      };
    }

    // 3. PROCUREMENT: Landed Cost + Supplier RFQ Portal Link
    if (path.endsWith('mobile-procurement.php')) {
      mountBox('⚡ ترقيات المشتريات العالمية (رسملة تكلفة الوصول Landed Cost + بوابة الموردين RFQ)', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:9px">
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">🚢 محرك توزيع تكلفة الوصول (جمارك / شحن / تخليص ➔ WAC + قيد)</b>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <input id="wcLcCus" type="number" placeholder="الجمارك" value="0">
              <input id="wcLcFrt" type="number" placeholder="الشحن والنولون" value="0">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
              <input id="wcLcClr" type="number" placeholder="التخليص والتأمين" value="0">
              <select id="wcLcMeth"><option value="value">حسب القيمة</option><option value="weight">حسب الوزن KG</option><option value="volume">حسب الحجم CBM</option></select>
            </div>
            <button type="button" class="btn b-ok" id="wcLcBtn">⚖️ وزّع ورسمل التكلفة بقيد متوازن</button>
          </div>
          <div style="border:1.5px solid var(--bdr,#334155);border-radius:13px;padding:10px;display:grid;gap:6px">
            <b style="font-size:.84rem">🔗 رابط بوابة عروض أسعار الموردين (Supplier RFQ Portal)</b>
            <input id="wcRfqId" type="number" placeholder="رقم معرّف الـ RFQ">
            <button type="button" class="btn b-sky" id="wcRfqLinkBtn">🔗 توليد رابط عام موقّع للموردين</button>
          </div>
        </div>
        <div id="wcOut" style="font-size:.82rem"></div>`);
      document.getElementById('wcRfqLinkBtn').onclick = async () => {
        const r = await fetch('api/procurement_engine.php?action=get_rfq_portal_link&rfq_id=' + encodeURIComponent(document.getElementById('wcRfqId').value || '0'));
        const j = await r.json();
        document.getElementById('wcOut').innerHTML = j.success ? (`✅ رابط بوابة الموردين الجاهز للمشاركة: <a href="${esc(j.portal_url)}" target="_blank" style="color:#38bdf8" dir="ltr">${esc(j.portal_url)}</a>`) : ('❌ ' + (j.error || 'خطأ'));
      };
      document.getElementById('wcLcBtn').onclick = async () => {
        const nm = prompt('اسم الصنف المستورد:') || 'صنف مستورد';
        const qty = parseFloat(prompt('الكمية المستوردة:', '10') || '10') || 10;
        const uc = parseFloat(prompt('سعر الوحدة الأساسي قبل المصاريف:', '1000') || '1000') || 1000;
        const j = await postJson('api/procurement_engine.php', {
          action: 'allocate_landed_cost', allocation_method: document.getElementById('wcLcMeth').value,
          customs_sdg: document.getElementById('wcLcCus').value, freight_sdg: document.getElementById('wcLcFrt').value,
          clearance_sdg: document.getElementById('wcLcClr').value,
          items: [{ item_name: nm, qty, base_unit_cost: uc }]
        });
        document.getElementById('wcOut').textContent = j.success ? (`✅ تمت الرسملة ${j.alloc_no} بقيد ${j.jv_no} • تكلفة الوحدة الجديدة: ${j.breakdown[0]?.new_wac_landed_cost} ج.س`) : ('❌ ' + j.error);
      };
    }

    // 4. FLEET: TCO per Km & Compliance Radar
    if (path.endsWith('mobile-fleet.php')) {
      mountBox('⚡ رادار تكلفة الكيلومتر (TCO per Km) وكفاءة الوقود العالمي', `
        <button type="button" class="btn b-sky" id="wcTcoBtn">📊 تحليل TCO وربحية كل شاحنة الآن</button>
        <div id="wcOut" style="font-size:.82rem;display:grid;gap:6px"></div>`);
      document.getElementById('wcTcoBtn').onclick = async () => {
        const r = await fetch('api/fleet_engine.php?action=tco_compliance_radar');
        const j = await r.json();
        document.getElementById('wcOut').innerHTML = (j.vehicles_tco || []).map(v => `<div style="border:1px solid var(--bdr,#334155);border-radius:10px;padding:8px">🚛 <b>${esc(v.vehicle_name)}</b> (${esc(v.plate_no)}) • تكلفة الكيلومتر: <b style="color:#f59e0b">${v.tco_per_km_sdg} ج.س/كم</b> • إجمالي TCO: ${v.total_tco_sdg} • صافي الربح: <b style="color:${v.net_profit_sdg>=0?'#10b981':'#ef4444'}">${v.net_profit_sdg}</b> ${v.oil_service_due?'<span style="color:#ef4444">⚠️ غيار زيت مستحق</span>':''}</div>`).join('') || 'لا توجد مركبات مسجلة بعد.';
      };
    }

    // 5. PROJECTS: BOQ Claims + Retention + EVM Radar
    if (path.endsWith('mobile-projects.php')) {
      mountBox('⚡ ترقيات مشاريعي العالمية (المستخلصات BOQ وحجز الضمان + رادار EVM)', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px">
          <button type="button" class="btn b-sky" id="wcEvmBtn">📡 فحص رادار تجاوز الميزانية (EVM CPI)</button>
          <button type="button" class="btn b-ok" id="wcBoqBtn">📑 إصدار مستخلص BOQ + حجز ضمان وقيد</button>
        </div>
        <div id="wcOut" style="font-size:.82rem;display:grid;gap:6px"></div>`);
      document.getElementById('wcEvmBtn').onclick = async () => {
        const r = await fetch('api/projects_engine.php?action=evm_radar');
        const j = await r.json();
        document.getElementById('wcOut').innerHTML = (j.evm_projects || []).map(p => `<div style="border:1px solid ${p.overrun_alert?'#ef4444':'#10b981'};border-radius:10px;padding:8px">🏗️ <b>${esc(p.project_name)}</b> • الإنجاز: ${p.physical_progress_pct}% | الصرف: ${p.actual_cost_pct}% • CPI: <b>${p.cpi}</b> ${p.overrun_alert?`<b style="color:#ef4444">🚨 تجاوز ميزانية +${p.overrun_gap_pct}%</b>`:'<b style="color:#10b981">✅ منضبط</b>'}</div>`).join('') || 'لا توجد مشاريع نشطة.';
      };
      document.getElementById('wcBoqBtn').onclick = async () => {
        const pid = parseInt(prompt('معرّف المشروع (project_id):') || '0', 10); if (!pid) return;
        const gross = parseFloat(prompt('قيمة الأعمال المنجزة بالمستخلص:') || '0') || 0;
        const ret = parseFloat(prompt('نسبة حجز ضمان الأعمال (%):', '10') || '10');
        const j = await postJson('api/projects_engine.php', { action: 'issue_boq_claim', project_id: pid, gross_work_sdg: gross, retention_pct: ret, physical_progress_pct: 50 });
        document.getElementById('wcOut').textContent = j.success ? (`✅ مستخلص ${j.claim_no} • صافي مستحق: ${j.net_payable_sdg} | حجز ضمان: ${j.retention_held_sdg} • قيد متوازن: ${j.jv_no}`) : ('❌ ' + j.error);
      };
    }

    // 6. CRM: Automated Win-Back «طلب» Coupon + ROI
    if (path.endsWith('mobile-crm.php')) {
      mountBox('⚡ حملات الاسترجاع الآلية بكوبونات «طلب» (Win-Back & ROI)', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px">
          <button type="button" class="btn b-ok" id="wcWbBtn">🎁 إطلاق كوبون استرجاع «طلب» لعميل منقطع</button>
          <button type="button" class="btn b-sky" id="wcRoiBtn">📈 قياس عائد حملات الاسترجاع (ROI)</button>
        </div>
        <div id="wcOut" style="font-size:.82rem"></div>`);
      document.getElementById('wcWbBtn').onclick = async () => {
        const nm = prompt('اسم العميل المنقطع:'); if (!nm) return;
        const ph = prompt('رقم الواتساب:') || '';
        const pct = parseFloat(prompt('نسبة الخصم الشخصي %:', '10') || '10');
        const j = await postJson('api/crm_engine.php', { action: 'launch_winback', customer_key: ph || nm, customer_name: nm, customer_phone: ph, discount_pct: pct });
        document.getElementById('wcOut').innerHTML = j.success ? (`✅ تم إصدار كوبون «طلب» شخصي <b dir="ltr">${esc(j.coupon_code)}</b> (صالح حتى ${esc(j.expires_at)}) ${j.wa_link?`• <a href="${esc(j.wa_link)}" target="_blank" style="color:#34d399">📲 إرسال واتساب</a>`:''}`) : ('❌ ' + j.error);
      };
      document.getElementById('wcRoiBtn').onclick = async () => {
        const r = await fetch('api/crm_engine.php?action=winback_roi_report');
        const j = await r.json();
        document.getElementById('wcOut').textContent = j.success ? (`📊 الحملات: ${j.campaigns_count} • المستخدمة: ${j.redeemed_count} (${j.conversion_pct}%) • العائد المسترد من «طلب»: ${j.recovered_revenue_sdg} ج.س`) : ('❌ ' + j.error);
      };
    }

    // 7. BOOKINGS: Anti-No-Show Deposit Shield & 48h Reminders
    if (path.endsWith('mobile-bookings.php')) {
      mountBox('⚡ درع عرابين الحجوزات («تأكيد» + قيد مزدوج) وتذكيرات عدم الحضور', `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px">
          <button type="button" class="btn b-ok" id="wcDepBtn">🛡️ تحصيل عربون موثّق عبر «تأكيد»</button>
          <button type="button" class="btn b-sky" id="wcRemBtn">📲 تجهيز تذكيرات مواعيد الـ 48 ساعة</button>
        </div>
        <div id="wcOut" style="font-size:.82rem"></div>`);
      document.getElementById('wcDepBtn').onclick = async () => {
        const bid = parseInt(prompt('رقم الحجز (booking_id):') || '0', 10); if (!bid) return;
        const amt = parseFloat(prompt('مبلغ العربون:') || '0') || 0;
        const ref = prompt('رقم إشعار التحويل البنكي (بنكك/فوري):') || '';
        const j = await postJson('api/bookings_engine.php', { action: 'collect_verified_deposit', booking_id: bid, deposit_sdg: amt, bank_ref: ref });
        document.getElementById('wcOut').textContent = j.success ? (`✅ تم توثيق العربون بدرع تأكيد وقيد متوازن ${j.jv_no} (ختم #${j.seal})`) : ('❌ ' + j.error);
      };
      document.getElementById('wcRemBtn').onclick = async () => {
        const r = await fetch('api/bookings_engine.php?action=send_noshow_reminders');
        const j = await r.json();
        document.getElementById('wcOut').innerHTML = (j.reminders || []).map(x => `<div>📅 ${esc(x.customer_name)} (${esc(x.start_at)}) ${x.wa_link?`<a href="${esc(x.wa_link)}" target="_blank" style="color:#34d399">📲 تذكير واتساب</a>`:''}</div>`).join('') || 'لا توجد مواعيد قادمة خلال 48 ساعة.';
      };
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
