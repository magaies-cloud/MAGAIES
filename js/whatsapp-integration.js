/**
 * WhatsApp Integration Logic
 * Requires: html2pdf.bundle.min.js to be loaded in the HTML
 */

const WA_SERVER_URL = 'api_index.php?r=wa-tenant&endpoint=';

// Add WhatsApp Modal to the DOM
function initWhatsAppModal() {
    if (document.getElementById('wa-modal-overlay')) return;

    const modalHTML = `
        <div id="wa-modal-overlay" class="modal-overlay" onclick="if(event.target===this) closeWAModal()" style="z-index: 10000000; background: rgba(2,6,23,0.82); backdrop-filter: blur(6px);">
            <div class="modal-card wa-modal-landscape">
                <div class="modal-header wa-m-hdr">
                    <h3 class="wa-m-title">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="#25d366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                        ربط واتساب هذه المؤسسة (4 قنوات مستقلة)
                    </h3>
                    <button type="button" class="modal-close wa-m-close" onclick="closeWAModal()">✕</button>
                </div>
                <div class="modal-body wa-m-body">
                    <div class="wa-m-grid">
                        <div class="wa-m-qr-col">
                            <div id="wa-qr-container"></div>
                        </div>
                        <div class="wa-m-ctrl-col">
                            <div id="wa-multi-slot-bar">
                                ${[1,2,3,4].map(s => `<button type="button" class="wa-slot-tab-btn" data-wa-slot="${s}" onclick="window.selectWASlot(${s})">⚪ واتساب ${s}${s===1?' ★':''}</button>`).join('')}
                            </div>
                            <p id="wa-status-text">جاري التحقق من حالة الاتصال...</p>
                            <p id="wa-instruction-text">امسح الباركود بكاميرا واتساب الهاتف لربط هذه القناة فقط (كل قناة معزولة تماماً).</p>
                            <div id="wa-mirror-matrix-box" title="اختياري: نسخ الإشعارات البنكية الواردة لهذا الخط إلى قنوات أخرى من نفس المؤسسة">
                                <span style="font-weight:900; color:#38bdf8;">🔄 عكس الإشعارات إلى:</span>
                                <span id="wa-mirror-checks" style="display:inline-flex; gap:8px; flex-wrap:wrap;"></span>
                            </div>
                            <div id="wa-mirror-live-circles" style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 10px; border-radius:10px; background:rgba(15,23,42,0.88); border:1.5px solid rgba(56,189,248,0.42);">
                                <div style="display:inline-flex; align-items:center; gap:6px;" title="عدد الإشعارات المالية التي تم استلامها (يزيد)">
                                    <span id="wa-mirror-recv-circle" style="min-width:34px; height:34px; padding:0 7px; border-radius:999px; background:linear-gradient(135deg,#ef4444,#b91c1c); color:#fff; font-weight:900; font-size:13px; display:inline-flex; align-items:center; justify-content:center; box-shadow:0 0 12px rgba(239,68,68,0.55); border:2px solid #fca5a5;">0</span>
                                    <span style="font-size:11px; font-weight:900; color:#fca5a5;">استلمنا ↗</span>
                                </div>
                                <div style="display:inline-flex; flex-direction:column; align-items:center; gap:1px;" title="المتبقي في الطابور الجاري نزوله (ينقص حتى 0)">
                                    <div style="display:inline-flex; align-items:center; gap:5px;">
                                        <span id="wa-mirror-rem-circle" style="min-width:38px; height:30px; padding:0 8px; border-radius:999px; background:linear-gradient(135deg,#0284c7,#0369a1); color:#fff; font-weight:900; font-size:12.5px; display:inline-flex; align-items:center; justify-content:center; border:2px solid #7dd3fc;">0</span>
                                        <button type="button" onclick="fetch('api/inbound_receipts.php?action=reset_mirror_stats',{method:'POST'}).then(()=>window.loadWAMirrorConfig&&window.loadWAMirrorConfig())" title="تصفير العداد" style="background:rgba(148,163,184,0.16); border:1px solid rgba(148,163,184,0.4); color:#cbd5e1; border-radius:6px; padding:2px 6px; font-size:11px; font-weight:900; cursor:pointer;">↺</button>
                                    </div>
                                    <span id="wa-mirror-sync-badge" style="font-size:10px; font-weight:900; color:#7dd3fc;">متبقي ↘</span>
                                </div>
                                <div style="display:inline-flex; align-items:center; gap:6px;" title="عدد الإشعارات التي تم عكسها للقنوات المؤشّرة (يزيد)">
                                    <span style="font-size:11px; font-weight:900; color:#86efac;">عكسنا ↗</span>
                                    <span id="wa-mirror-sent-circle" style="min-width:34px; height:34px; padding:0 7px; border-radius:999px; background:linear-gradient(135deg,#22c55e,#15803d); color:#fff; font-weight:900; font-size:13px; display:inline-flex; align-items:center; justify-content:center; box-shadow:0 0 12px rgba(34,197,94,0.55); border:2px solid #86efac;">0</span>
                                </div>
                            </div>
                            <div class="wa-help-section">
                                <button type="button" onclick="toggleWAInstructions()">📖 تعليمات الربط (أندرويد وآيفون)</button>
                                <div id="wa-instructions-panel" style="display:none;">
                                    <div><b>🍏 آيفون:</b> واتساب ← الإعدادات ← الأجهزة المرتبطة ← ربط جهاز.</div>
                                    <div><b>🤖 أندرويد:</b> واتساب ← النقاط الثلاث (⋮) ← الأجهزة المرتبطة ← ربط جهاز.</div>
                                    <div style="color:#fbbf24;">⚠️ أبقِ الهاتف مفتوحاً حتى تظهر علامة النجاح.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer wa-m-ftr">
                    <button type="button" class="btn btn-primary" id="wa-logout-btn" style="background:#ef4444; border-color:#ef4444; color:#fff; display:none;" onclick="logoutWhatsApp()">🔌 إلغاء ربط القناة</button>
                    <button type="button" class="btn" id="wa-logout-all-btn" style="background:rgba(239,68,68,0.16); color:#f87171; border:1.5px solid #ef4444;" onclick="window.logoutAllWAChannels()">🧹 إلغاء ربط الكل (1-4)</button>
                    <button type="button" class="btn btn-ghost" id="wa-refresh-btn" onclick="checkWAStatus(); if(window.refreshAllWASlotBadges) window.refreshAllWASlotBadges();">🔄 تحديث الحالة</button>
                    <button type="button" class="btn" id="wa-close-btn" onclick="closeWAModal()" style="background:#334155; color:#fff; border:1.5px solid #64748b;">✖ إغلاق</button>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHTML);

    // Inject custom CSS styles for the animations
    if (!document.getElementById('wa-custom-styles')) {
        const styleHTML = `
            <style id="wa-custom-styles">
                @keyframes rotate-sync {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                @keyframes wa-pulse {
                    0% { transform: scale(0.9); opacity: 0.8; }
                    50% { transform: scale(1.15); opacity: 0; }
                    100% { transform: scale(0.9); opacity: 0; }
                }
                @keyframes wa-scale-up {
                    0% { transform: scale(0.6); opacity: 0; }
                    100% { transform: scale(1); opacity: 1; }
                }
                #wa-instructions-panel::-webkit-scrollbar {
                    width: 5px;
                }
                #wa-instructions-panel::-webkit-scrollbar-track {
                    background: rgba(255, 255, 255, 0.02);
                    border-radius: 4px;
                }
                #wa-instructions-panel::-webkit-scrollbar-thumb {
                    background: rgba(255, 255, 255, 0.15);
                    border-radius: 4px;
                }
                #wa-instructions-panel::-webkit-scrollbar-thumb:hover {
                    background: rgba(255, 255, 255, 0.3);
                }

                /* ── Zero-Scrollbar Landscape WhatsApp Modal (Immune to Global Font Scaling) ── */
                html body #wa-modal-overlay { position: fixed !important; inset: 0 !important; width: 100vw !important; height: 100dvh !important; padding: 12px !important; box-sizing: border-box !important; align-items: center !important; justify-content: center !important; overflow: hidden !important; }
                html body #wa-modal-overlay.visible { display: flex !important; }
                html body #wa-modal-overlay .modal-card.wa-modal-landscape { width: min(740px, 95vw) !important; min-width: 0 !important; max-width: 740px !important; height: auto !important; min-height: 0 !important; max-height: calc(100dvh - 20px) !important; margin: auto !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; background: #0f172a !important; border: 2.5px solid #25D366 !important; border-radius: 16px !important; box-shadow: 0 24px 55px rgba(0,0,0,0.8) !important; }
                html body #wa-modal-overlay .wa-m-hdr { display: flex !important; align-items: center !important; justify-content: space-between !important; padding: 8px 14px !important; border-bottom: 1.5px solid rgba(37,211,102,0.25) !important; flex-shrink: 0 !important; }
                html body #wa-modal-overlay .wa-m-title { color: #25D366 !important; display: flex !important; align-items: center !important; gap: 7px !important; margin: 0 !important; font-size: 15px !important; font-weight: 900 !important; line-height: 1.2 !important; }
                html body #wa-modal-overlay .wa-m-close { background: rgba(239,68,68,0.18) !important; border: 1.5px solid #ef4444 !important; color: #ef4444 !important; width: 28px !important; height: 28px !important; border-radius: 8px !important; font-weight: 900 !important; font-size: 14px !important; cursor: pointer !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; padding: 0 !important; }
                html body #wa-modal-overlay .wa-m-body { padding: 12px 14px !important; display: block !important; gap: 0 !important; overflow: hidden !important; color: #f1f5f9 !important; flex: 1 1 auto !important; }
                html body #wa-modal-overlay .wa-m-grid { display: grid !important; grid-template-columns: 230px 1fr !important; gap: 14px !important; align-items: center !important; }
                @media (max-width: 660px) { html body #wa-modal-overlay .wa-m-grid { grid-template-columns: 1fr !important; gap: 8px !important; } html body #wa-modal-overlay .wa-m-body { overflow-y: auto !important; } }
                html body #wa-modal-overlay .wa-m-qr-col { display: flex !important; align-items: center !important; justify-content: center !important; }
                html body #wa-modal-overlay #wa-qr-container { background: #ffffff !important; padding: 8px !important; border-radius: 12px !important; display: flex !important; align-items: center !important; justify-content: center !important; width: 224px !important; min-width: 224px !important; min-height: 214px !important; max-width: 100% !important; box-sizing: border-box !important; overflow: hidden !important; }
                html body #wa-modal-overlay .wa-m-ctrl-col { display: flex !important; flex-direction: column !important; gap: 7px !important; text-align: right !important; min-width: 0 !important; }
                html body #wa-modal-overlay #wa-multi-slot-bar { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 6px !important; margin: 0 !important; }
                html body #wa-modal-overlay .wa-slot-tab-btn { padding: 7px 6px !important; border-radius: 9px !important; font-size: 12.5px !important; font-weight: 900 !important; cursor: pointer !important; border: 1.5px solid rgba(148,163,184,0.35) !important; background: rgba(15,23,42,0.85) !important; color: #cbd5e1 !important; line-height: 1.25 !important; text-align: center !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
                html body #wa-modal-overlay .wa-slot-tab-btn.is-active-slot { border-color: #25D366 !important; background: rgba(37,211,102,0.22) !important; color: #4ade80 !important; }
                html body #wa-modal-overlay #wa-status-text { margin: 0 !important; font-weight: 900 !important; font-size: 13.5px !important; line-height: 1.35 !important; padding: 6px 10px !important; border-radius: 8px !important; background: rgba(255,255,255,0.05) !important; }
                html body #wa-modal-overlay #wa-instruction-text { margin: 0 !important; font-size: 12px !important; color: #94a3b8 !important; line-height: 1.4 !important; }
                html body #wa-modal-overlay #wa-mirror-matrix-box { display: flex !important; align-items: center !important; flex-wrap: wrap !important; gap: 6px !important; padding: 5px 8px !important; border-radius: 8px !important; background: rgba(15,23,42,0.72) !important; border: 1px dashed rgba(56,189,248,0.35) !important; font-size: 12px !important; color: #cbd5e1 !important; margin: 0 !important; }
                html body #wa-modal-overlay #wa-mirror-matrix-box label { font-size: 12px !important; margin: 0 !important; }
                html body #wa-modal-overlay .wa-help-section { margin: 0 !important; padding-top: 4px !important; border-top: 1px solid rgba(255,255,255,0.08) !important; text-align: right !important; }
                html body #wa-modal-overlay .wa-help-section button { background: transparent !important; border: none !important; color: #25d366 !important; font-size: 12px !important; font-weight: 900 !important; cursor: pointer !important; padding: 2px 0 !important; }
                html body #wa-modal-overlay #wa-instructions-panel { margin-top: 5px !important; padding: 6px 9px !important; border-radius: 8px !important; background: rgba(255,255,255,0.04) !important; border: 1px solid rgba(255,255,255,0.1) !important; font-size: 11.5px !important; line-height: 1.45 !important; }
                html body #wa-modal-overlay .wa-m-ftr { display: flex !important; justify-content: center !important; align-items: center !important; flex-wrap: wrap !important; gap: 8px !important; padding: 8px 14px !important; border-top: 1.5px solid rgba(37,211,102,0.2) !important; flex-shrink: 0 !important; }
                html body #wa-modal-overlay .wa-m-ftr button { padding: 6px 13px !important; border-radius: 8px !important; font-size: 12.5px !important; font-weight: 900 !important; cursor: pointer !important; line-height: 1.2 !important; }
                :root.light-theme #wa-modal-overlay .modal-card {
                    background: #ffffff !important;
                    border: 2px solid #25D366 !important;
                    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15) !important;
                }
                :root.light-theme #wa-modal-overlay .modal-header {
                    border-bottom: 1px solid rgba(37, 211, 102, 0.15) !important;
                }
                :root.light-theme #wa-modal-overlay .modal-header h3 {
                    color: #064e3b !important; -webkit-text-fill-color: #064e3b !important; font-weight: 900 !important;
                }
                :root.light-theme #wa-modal-overlay .modal-header .modal-close {
                    color: #0f172a !important; -webkit-text-fill-color: #0f172a !important;
                }
                :root.light-theme #wa-modal-overlay .modal-body,
                :root.light-theme #wa-modal-overlay .modal-body div,
                :root.light-theme #wa-modal-overlay .modal-body span {
                    color: #0f172a !important; -webkit-text-fill-color: #0f172a !important;
                }
                :root.light-theme #wa-modal-overlay #wa-status-text {
                    color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important;
                }
                :root.light-theme #wa-modal-overlay #wa-instruction-text {
                    color: #1e293b !important; -webkit-text-fill-color: #1e293b !important; font-weight: 700 !important;
                }
                :root.light-theme #wa-modal-overlay #wa-qr-container {
                    border: 2px solid #94a3b8 !important; background: #ffffff !important;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
                }
                :root.light-theme #wa-modal-overlay .wa-help-section {
                    border-top: 1px solid rgba(0, 0, 0, 0.12) !important;
                }
                :root.light-theme #wa-modal-overlay .wa-help-section button {
                    color: #064e3b !important; -webkit-text-fill-color: #064e3b !important; font-weight: 900 !important;
                }
                :root.light-theme #wa-modal-overlay #wa-instructions-panel {
                    background: #f1f5f9 !important; border: 1.5px solid #94a3b8 !important; color: #0f172a !important; -webkit-text-fill-color: #0f172a !important;
                }
                :root.light-theme #wa-modal-overlay #wa-instructions-panel div,
                :root.light-theme #wa-modal-overlay #wa-instructions-panel strong {
                    color: #0f172a !important; -webkit-text-fill-color: #0f172a !important;
                }
                :root.light-theme #wa-modal-overlay .modal-footer {
                    border-top: 1px solid rgba(37, 211, 102, 0.25) !important;
                }
                :root.light-theme #wa-modal-overlay #wa-refresh-btn {
                    background: #e2e8f0 !important; border: 1.5px solid #334155 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important;
                    padding: 8px 16px !important; border-radius: 8px !important; font-weight: 900 !important; cursor: pointer !important; transition: all 0.2s !important; display: inline-block !important;
                }
                :root.light-theme #wa-modal-overlay #wa-logout-btn,
                :root.light-theme #wa-modal-overlay button[style*="ef4444"],
                :root.light-theme #wa-modal-overlay button[style*="dc2626"],
                :root.light-theme #wa-modal-overlay button[style*="b91c1c"],
                :root.light-theme #wa-modal-overlay button[style*="16a34a"],
                :root.light-theme #wa-modal-overlay button[style*="15803d"] {
                    color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; font-weight: 900 !important;
                }
                :root.light-theme #wa-modal-overlay #wa-refresh-btn:hover {
                    background: #f1f5f9 !important;
                    border-color: #94a3b8 !important;
                }
                :root.light-theme #wa-modal-overlay .modal-close {
                    color: #64748b !important;
                    background: transparent !important;
                    border: none !important;
                    font-size: 1.2rem !important;
                    cursor: pointer !important;
                    opacity: 0.7 !important;
                    transition: opacity 0.2s !important;
                }
                :root.light-theme #wa-modal-overlay .modal-close:hover {
                    opacity: 1 !important;
                }
            </style>
        `;
        document.head.insertAdjacentHTML('beforeend', styleHTML);
    }

    setWAContainerState('LOADING');
}

window.toggleWAInstructions = function() {
    const panel = document.getElementById('wa-instructions-panel');
    if (!panel) return;
    if (panel.style.display === 'none') {
        panel.style.display = 'block';
    } else {
        panel.style.display = 'none';
    }
};

function openWAModal() {
    initWhatsAppModal();
    document.getElementById('wa-modal-overlay').classList.add('visible');
    if (typeof window.loadWAMirrorConfig === 'function') window.loadWAMirrorConfig();
    if (typeof window.refreshAllWASlotBadges === 'function') window.refreshAllWASlotBadges();
    if (window._waMirrorPollTimer) clearInterval(window._waMirrorPollTimer);
    window._waMirrorPollTimer = setInterval(() => {
        if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
            if (typeof window.loadWAMirrorConfig === 'function') window.loadWAMirrorConfig();
        } else {
            clearInterval(window._waMirrorPollTimer);
            window._waMirrorPollTimer = null;
        }
    }, 4000);
    checkWAStatus();
}

function closeWAModal() {
    const modal = document.getElementById('wa-modal-overlay');
    if (modal) modal.classList.remove('visible');
    if (window._waMirrorPollTimer) { clearInterval(window._waMirrorPollTimer); window._waMirrorPollTimer = null; }
}

function formatPhoneForDisplay(phone) {
    if (!phone) return '';
    let cleaned = phone.replace(/[^0-9]/g, '');
    if (cleaned.length === 0) return phone;
    if (!cleaned.startsWith('+')) {
        cleaned = '+' + cleaned;
    }
    return cleaned;
}

let currentWAState = 'LOADING';
let isLoggingOut = false;

function setWAContainerState(state, data = '') {
    const container = document.getElementById('wa-qr-container');
    if (!container) return;

    currentWAState = state;
    if (state === 'CONNECTED' && data) {
        const cleanPh = String(data).replace(/\D+/g, '');
        const curSl = String(window._activeWASlot || 1);
        if (cleanPh.length >= 8 && window._lastSavedWaSlotPhone !== (curSl + ':' + cleanPh)) {
            window._lastSavedWaSlotPhone = curSl + ':' + cleanPh;
            fetch('api/inbound_receipts.php?action=save_manager_alerts', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ waChannelPhones: { [curSl]: cleanPh } })
            }).catch(() => {});
        }
    }
    let html = '';
    switch (state) {
        case 'LOADING':
            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b;">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#25D366" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="animation: rotate-sync 1.5s infinite linear; margin-bottom: 10px;">
                        <line x1="12" y1="2" x2="12" y2="6"></line>
                        <line x1="12" y1="18" x2="12" y2="22"></line>
                        <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
                        <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
                        <line x1="2" y1="12" x2="6" y2="12"></line>
                        <line x1="18" y1="12" x2="22" y2="12"></line>
                        <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
                        <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
                    </svg>
                    <div style="font-weight: bold; font-size: 0.9rem; color: #1e293b;">جاري توليد رمز الـ QR...</div>
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 4px;">امسح الرمز فور ظهوره لربط الواتساب</div>
                </div>
            `;
            break;
        case 'QR_CODE':
            html = `
                <img id="wa-qr-image" src="${data}" alt="QR Code" style="width: 196px; height: 196px; display: block; margin: 0 auto; animation: wa-scale-up 0.35s ease-out;" />
            `;
            break;
        case 'AUTHENTICATING':
            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b; text-align: center; padding: 6px;">
                    <div class="wa-pulse-wrapper" style="position: relative; display: flex; align-items: center; justify-content: center; width: 62px; height: 62px; margin-bottom: 10px;">
                        <div style="position: absolute; width: 76px; height: 76px; border: 3px solid #25d366; border-radius: 50%; opacity: 0.4; animation: wa-pulse 1.8s infinite ease-in-out;"></div>
                        <div style="position: absolute; width: 58px; height: 58px; border: 3px solid #25d366; border-radius: 50%; opacity: 0.7; animation: wa-pulse 1.8s infinite ease-in-out; animation-delay: 0.4s;"></div>
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#25D366" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="z-index: 2; animation: rotate-sync 2.5s infinite linear;">
                            <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                        </svg>
                    </div>
                    <div style="font-weight: 800; font-size: 0.98rem; color: #075e54; margin-bottom: 4px;">🔄 جاري ربط الجهازين...</div>
                    <div style="font-size: 0.76rem; color: #475569; font-weight: 600; max-width: 280px; line-height: 1.4;">يرجى إبقاء الهاتفين مفتوحين لتكتمل المزامنة والربط بنجاح</div>
                </div>
            `;
            break;
        case 'CONNECTED':
            const formattedPhone = formatPhoneForDisplay(data);
            const phoneBadge = formattedPhone ? `
                <div style="margin-top: 5px; background: rgba(37, 211, 102, 0.12); border: 1px solid rgba(37, 211, 102, 0.35); padding: 4px 12px; border-radius: 9px; display: inline-flex; align-items: center; gap: 6px; direction: ltr;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="#25D366"><path d="M20 15.5c-1.2 0-2.4-.2-3.6-.6-.3-.1-.7 0-1 .2l-2.2 2.2c-2.8-1.4-5.1-3.8-6.6-6.6l2.2-2.2c.3-.3.4-.7.2-1-.4-1.2-.6-2.4-.6-3.6 0-.6-.5-1-1-1H4c-.6 0-1 .5-1 1 0 9.4 7.6 17 17 17 .6 0 1-.5 1-1v-3.5c0-.6-.5-1-1-1z"/></svg>
                    <span style="color: #15803d; font-family: 'Segoe UI', Tahoma, monospace; font-size: 0.95rem; font-weight: 800; letter-spacing: 0.4px;">${formattedPhone}</span>
                </div>
            ` : '';

            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 100%; color: #1e293b; text-align: center; padding: 4px; gap: 6px;">
                    <div style="display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; background: rgba(37, 211, 102, 0.16); border: 2.5px solid #25d366;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#25D366" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </div>
                    <div style="font-weight: 900; font-size: 13px; color: #15803d;">القناة مربوطة ومفعّلة</div>
                    ${phoneBadge}
                    <div style="display:flex; gap:5px; width:100%; margin-top:2px;">
                        <button type="button" onclick="closeWAModal(); if(window.InboundBankakManager){InboundBankakManager.toggleDrawer();}" style="flex:1; padding:6px 4px; border-radius:7px; border:1px solid #0284c7; background:#0284c7; color:#fff; font-weight:900; font-size:11px; cursor:pointer;">📥 الصينية</button>
                        <button type="button" onclick="closeWAModal(); if(window.FinancialOCR){FinancialOCR.openWhatsAppWebPopup();}else{window.open('https://web.whatsapp.com','_blank');}" style="flex:1; padding:6px 4px; border-radius:7px; border:1px solid #16a34a; background:#16a34a; color:#fff; font-weight:900; font-size:11px; cursor:pointer;">💬 واتساب ويب</button>
                    </div>
                    <button type="button" onclick="navigator.clipboard.writeText('${(location.hostname==='localhost'||location.hostname==='127.0.0.1'?'https://c.elsajana.com':location.origin)}/send-receipt.php?t=${encodeURIComponent((window.SERVER_TENANT&&window.SERVER_TENANT.id)||'12')}'); if(window.showToast) showToast('✅ تم نسخ رابط أيقونة السيطرة','success');" style="width:100%; padding:5px 6px; border-radius:7px; border:1px dashed #10b981; background:rgba(16,185,129,0.1); color:#047857; font-weight:900; font-size:11px; cursor:pointer;">📋 نسخ رابط أيقونة السيطرة للعملاء</button>
                </div>
            `;
            break;
        case 'CONFIRM_LOGOUT':
            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; width: 54px; height: 54px; border-radius: 50%; background: rgba(239, 68, 68, 0.1); border: 2.5px solid #ef4444; margin-bottom: 10px; animation: wa-scale-up 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <div style="font-weight: bold; font-size: 0.9rem; color: #1e293b; margin-bottom: 10px;">هل أنت متأكد من إلغاء ربط الرقم؟</div>
                    <div style="display: flex; gap: 10px; width: 100%; justify-content: center;">
                        <button onclick="confirmAndExecuteLogout()" class="btn" style="background: #ef4444; color: white; border: none; padding: 7px 14px; border-radius: 8px; font-weight: bold; font-size: 0.82rem; cursor: pointer; transition: background 0.2s;">نعم، إلغاء</button>
                        <button onclick="cancelLogout()" class="btn" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 8px; font-weight: bold; font-size: 0.82rem; cursor: pointer; transition: background 0.2s;">تراجع</button>
                    </div>
                </div>
            `;
            break;
        case 'LOGGED_OUT_SUCCESS':
            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; width: 58px; height: 58px; border-radius: 50%; background: rgba(34, 197, 94, 0.1); border: 2.5px solid #22c55e; margin-bottom: 12px; animation: wa-scale-up 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <div style="font-weight: bold; font-size: 1rem; color: #15803d; margin-bottom: 4px;">تم إلغاء الرقم بنجاح</div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 500;">جاري إعداد رمز QR لربط رقم آخر...</div>
                </div>
            `;
            break;
        case 'ERROR':
        case 'QR_FAILED':
            html = `
                <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; width: 54px; height: 54px; border-radius: 50%; background: rgba(245, 158, 11, 0.1); border: 2.5px solid #f59e0b; margin-bottom: 10px; animation: wa-scale-up 0.4s ease-out;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <div style="font-weight: bold; font-size: 0.9rem; color: #92400e; margin-bottom: 4px;">تعذر توليد رمز QR حالياً</div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 500; margin-bottom: 10px; max-width: 280px; line-height: 1.4;">خادم واتساب لم يستجب. يرجى المحاولة مرة أخرى بعد قليل.</div>
                    <button onclick="checkWAStatus()" class="btn" style="background: linear-gradient(135deg, #25D366, #128C7E); color: white; border: none; padding: 7px 22px; border-radius: 9px; font-weight: bold; font-size: 0.84rem; cursor: pointer; box-shadow: 0 4px 12px rgba(37,211,102,0.3); transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">🔄 إعادة المحاولة</button>
                </div>
            `;
            break;
    }
    container.innerHTML = html;
}

async function checkWAStatus(retryCount = 0) {
    const userId = getWAUserId();
    const statusText = document.getElementById('wa-status-text');
    const instructionText = document.getElementById('wa-instruction-text');
    const logoutBtn = document.getElementById('wa-logout-btn');
    const refreshBtn = document.getElementById('wa-refresh-btn');

    if (logoutBtn) logoutBtn.style.display = 'none';
    if (refreshBtn) refreshBtn.style.display = 'inline-block';

    try {
        const res = await fetch(`${WA_SERVER_URL}status&userId=${userId}`);
        const data = await res.json();
        if (isLoggingOut) return;

        if (data.status === 'OFFLINE_CLOUD') {
            if (statusText) {
                statusText.textContent = '🌐 اللابتوب غير متصل بالإنترنت — واتساب السحابة يعمل 24/7 للعملاء';
                statusText.style.color = '#38bdf8';
            }
            if (instructionText) {
                instructionText.style.display = 'block';
                instructionText.textContent = 'خادم الواتساب السحابي (c.elsajana.com) مستمر في استقبال الإشعارات والرد التلقائي على الأرصدة، وأي رسالة ترسلها من اللابتوب الآن ستُحفظ وتُرسل تلقائياً فور عودة الإنترنت.';
            }
            const container = document.getElementById('wa-qr-container');
            if (container) {
                container.innerHTML = `
                    <div class="wa-state-wrapper" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 176px; color: #1e293b; text-align: center; padding: 6px;">
                        <div style="font-size: 2.3rem; margin-bottom: 6px;">☁️⚡</div>
                        <div style="font-weight: 800; font-size: 0.94rem; color: #0284c7; margin-bottom: 4px;">الربط السحابي الدائم نشط (24/7)</div>
                        <div style="font-size: 0.76rem; color: #475569; line-height: 1.45;">اللابتوب يعمل حالياً بدون إنترنت. ستُرسل رسائلك المعلقة تلقائياً بمجرد عودة الشبكة.</div>
                    </div>
                `;
            }
            return;
        }

        if ((data.status === 'CONNECTED' || data.status === 'AUTHENTICATED') || (data.status !== 'QR_READY' && data.status !== 'FAILED' && data.phoneNumber && data.phoneNumber.length > 5)) {
            if (currentWAState === 'QR_CODE') {
                // Artificial delay to show "Pairing..." after scanning
                setWAContainerState('AUTHENTICATING');
                if (statusText) {
                    statusText.textContent = '🔄 جاري ربط الجهازين... يرجى إبقاء الهاتفين مفتوحين';
                    statusText.style.color = '#fbbf24';
                }
                if (instructionText) instructionText.style.display = 'none';
                
                setTimeout(() => {
                    if (statusText) {
                        statusText.textContent = '✅ الواتساب مربوط بحسابك ومفعل.';
                        statusText.style.color = '#34d399';
                    }
                    setWAContainerState('CONNECTED', data.phoneNumber || '');
                    if (logoutBtn) logoutBtn.style.display = 'inline-block';
                }, 3500);
                return;
            }

            if (statusText) {
                statusText.textContent = '✅ الواتساب مربوط بحسابك ومفعل.';
                statusText.style.color = '#34d399';
            }
            setWAContainerState('CONNECTED', data.phoneNumber || '');
            if (logoutBtn) logoutBtn.style.display = 'inline-block';
            if (instructionText) instructionText.style.display = 'none';
        } else if (data.status === 'CONNECTING' || data.status === 'AUTHENTICATING') {
            setWAContainerState('AUTHENTICATING');
            if (statusText) {
                statusText.textContent = '🔄 جاري ربط الجهازين... يرجى إبقاء الهاتف مفتوحاً';
                statusText.style.color = '#fbbf24';
            }
            if (instructionText) instructionText.style.display = 'none';
            setTimeout(() => {
                if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                    checkWAStatus();
                }
            }, 2000);
        } else if (data.status === 'DUPLICATE_REJECTED') {
            const msg = data.duplicateError || '⛔ هذا الرقم مربوط بالفعل بقناة أخرى ولا يمكن تكراره في قناتين.';
            if (statusText) { statusText.textContent = msg; statusText.style.color = '#ef4444'; }
            if (instructionText) { instructionText.style.display = 'block'; instructionText.textContent = 'كل قناة يجب أن ترتبط برقم واتساب مستقل مختلف.'; }
            const c = document.getElementById('wa-qr-container');
            if (c) {
                c.innerHTML = `<div class="wa-state-wrapper" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:8px;text-align:center;color:#991b1b;">
                    <div style="font-size:28px;">⛔</div>
                    <div style="font-weight:900;font-size:12px;line-height:1.45;">${msg}</div>
                    <button type="button" onclick="fetchWAQRCode(0, true)" style="background:#059669;color:#fff;border:none;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:900;cursor:pointer;">🔄 توليد QR لرقم آخر</button>
                </div>`;
            }
        } else {
            // Not connected with phone number: fetch and display QR code for linking
            fetchWAQRCode();
        }
    } catch (err) {
        if (retryCount < 3) {
            console.warn(`checkWAStatus failed (attempt ${retryCount + 1}/3), retrying...`, err.message);
            setTimeout(() => {
                if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                    checkWAStatus(retryCount + 1);
                }
            }, 2000);
            return;
        }
        if (statusText) {
            statusText.textContent = '❌ تعذر الاتصال بخادم الواتساب المحلي.';
            statusText.style.color = '#ef4444';
        }
        setWAContainerState('ERROR');
    }
}

async function fetchWAQRCode(qrRetryCount = 0, forceNew = false) {
    if (isLoggingOut) return;
    const userId = getWAUserId();
    const instructionText = document.getElementById('wa-instruction-text');
    const statusText = document.getElementById('wa-status-text');

    // After 8 retries (~20 seconds), show error with manual retry button
    if (qrRetryCount >= 8) {
        if (statusText) {
            statusText.textContent = '⚠️ تعذر توليد رمز QR حالياً';
            statusText.style.color = '#ef4444';
        }
        setWAContainerState('QR_FAILED');
        return;
    }

    try {
        const res = await fetch(`${WA_SERVER_URL}qr&userId=${userId}${forceNew ? '&force=1' : ''}`);
        const data = await res.json();
        if (isLoggingOut) return;

        if ((data.status === 'CONNECTED' || data.status === 'AUTHENTICATED') || (data.status !== 'QR_READY' && data.status !== 'FAILED' && data.phoneNumber && data.phoneNumber.length > 5)) {
            if (currentWAState === 'QR_CODE') {
                // Artificial delay to show "Pairing..." after scanning
                setWAContainerState('AUTHENTICATING');
                if (statusText) {
                    statusText.textContent = '🔄 جاري ربط الجهازين... يرجى إبقاء الهاتفين مفتوحين';
                    statusText.style.color = '#fbbf24';
                }
                if (instructionText) instructionText.style.display = 'none';
                
                setTimeout(() => {
                    if (statusText) {
                        statusText.textContent = '✅ الواتساب مربوط بحسابك ومفعل.';
                        statusText.style.color = '#34d399';
                    }
                    setWAContainerState('CONNECTED', data.phoneNumber || '');
                    const logoutBtn = document.getElementById('wa-logout-btn');
                    if (logoutBtn) logoutBtn.style.display = 'inline-block';
                }, 3500);
                return;
            }

            setWAContainerState('CONNECTED', data.phoneNumber);
            if (statusText) {
                statusText.textContent = '✅ الواتساب مربوط بحسابك ومفعل.';
                statusText.style.color = '#34d399';
            }
            const logoutBtn = document.getElementById('wa-logout-btn');
            if (logoutBtn) logoutBtn.style.display = 'inline-block';
            if (instructionText) instructionText.style.display = 'none';
        } else if (data.qrCode) {
            // QR code available! Show it immediately
            setWAContainerState('QR_CODE', data.qrCode);
            if (instructionText) instructionText.style.display = 'block';
            if (statusText) {
                statusText.textContent = 'يرجى مسح الرمز أدناه لربط الواتساب:';
                statusText.style.color = '#fbbf24';
            }

            setTimeout(() => {
                if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                    checkWAStatus();
                }
            }, 3000);
        } else if (data.status === 'CONNECTING' || data.status === 'AUTHENTICATING') {
            setWAContainerState('AUTHENTICATING');
            if (statusText) {
                statusText.textContent = '🔄 جاري ربط الجهازين... يرجى إبقاء الهاتف مفتوحاً';
                statusText.style.color = '#fbbf24';
            }
            if (instructionText) instructionText.style.display = 'none';
            setTimeout(() => {
                if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                    checkWAStatus();
                }
            }, 2000);
        } else if (data.status === 'FAILED') {
            // Server gave up trying — show error
            if (statusText) {
                statusText.textContent = '⚠️ تعذر الاتصال بخادم واتساب';
                statusText.style.color = '#ef4444';
            }
            setWAContainerState('QR_FAILED');
        } else {
            // Still connecting/initializing — show loading and retry
            if (qrRetryCount === 0) {
                setWAContainerState('LOADING');
            }
            if (statusText) {
                statusText.textContent = '🔄 جاري توليد رمز الـ QR لربط الواتساب...';
                statusText.style.color = '#fbbf24';
            }
            if (instructionText) instructionText.style.display = 'none';
            setTimeout(() => {
                if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                    fetchWAQRCode(qrRetryCount + 1);
                }
            }, 2500);
        }
    } catch (err) {
        console.error('QR fetch error', err);
        setTimeout(() => {
            if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                fetchWAQRCode(qrRetryCount + 1);
            }
        }, 3000);
    }
}

async function logoutWhatsApp() {
    // Prevent background polling from interfering with the logout flow
    isLoggingOut = true;
    
    // Show custom confirmation state inside the container
    setWAContainerState('CONFIRM_LOGOUT');
    const logoutBtn = document.getElementById('wa-logout-btn');
    const refreshBtn = document.getElementById('wa-refresh-btn');
    if (logoutBtn) logoutBtn.style.display = 'none';
    if (refreshBtn) refreshBtn.style.display = 'none';
}

function cancelLogout() {
    isLoggingOut = false;
    checkWAStatus();
}

async function confirmAndExecuteLogout() {
    isLoggingOut = true;
    const userId = getWAUserId();
    const statusText = document.getElementById('wa-status-text');
    
    setWAContainerState('LOADING');
    if (statusText) {
        statusText.textContent = '🔄 جاري إلغاء ربط الرقم...';
        statusText.style.color = '#fbbf24';
    }

    try {
        await fetch(`${WA_SERVER_URL}logout&userId=${userId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ userId })
        });
        
        setWAContainerState('LOGGED_OUT_SUCCESS');
        if (statusText) {
            statusText.textContent = '✅ تم إلغاء الرقم بنجاح. جاري استدعاء رمز الـ QR لربط رقم جديد...';
            statusText.style.color = '#34d399';
        }
        
        // After 1.2 seconds, fetch fresh QR code directly so user can scan a new number immediately
        setTimeout(() => {
            isLoggingOut = false; // Allow polling again
            if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) {
                fetchWAQRCode(0);
            }
        }, 1200);
        
    } catch (err) {
        console.error('Logout error:', err);
        setWAContainerState('ERROR');
        isLoggingOut = false;
    }
}

function resolveCurrentWATenantId() {
    try {
        if (window.CURRENT_TENANT_ID) return String(window.CURRENT_TENANT_ID).trim();
        const userStr = localStorage.getItem('user') || '{}';
        const user = JSON.parse(userStr);
        const fromUser = user && (user.tenant_id || user.tenantId);
        if (fromUser) return String(fromUser).trim();
        const fromStorage = localStorage.getItem('currentTenantId') || localStorage.getItem('tenant_id') || localStorage.getItem('erp_tenant_id') || sessionStorage.getItem('tenant_id') || '';
        if (fromStorage) return String(fromStorage).trim();
        const m = document.cookie.match(/(?:^|;\s*)tenant_id=([^;]+)/);
        if (m && m[1]) return decodeURIComponent(m[1]).trim();
    } catch (e) {}
    return '';
}

function getWATenantOutboxKey() {
    if (typeof window.getTenantKey === 'function') return window.getTenantKey('erp_wa_outbox_queue_v1');
    const tid = resolveCurrentWATenantId();
    return tid ? ('tenant_' + tid + '_erp_wa_outbox_queue_v1') : 'erp_wa_outbox_queue_v1';
}
window.getWATenantOutboxKey = getWATenantOutboxKey;

window._activeWASlot = 1;
window._waMirrorMatrix = { '1': [], '2': [], '3': [], '4': [] };

window.renderWAMirrorChecks = function() {
    const holder = document.getElementById('wa-mirror-checks');
    if (!holder) return;
    const cur = String(window._activeWASlot || 1);
    const list = Array.isArray(window._waMirrorMatrix[cur]) ? window._waMirrorMatrix[cur] : [];
    holder.innerHTML = [1,2,3,4].filter(s => String(s) !== cur).map(s => {
        const chk = list.includes(s) ? 'checked' : '';
        return `<label style="display:inline-flex; align-items:center; gap:3px; cursor:pointer; font-weight:900; color:#f8fafc;"><input type="checkbox" ${chk} onchange="window.toggleWAMirrorTarget(${cur}, ${s}, this.checked)" style="accent-color:#25D366; cursor:pointer;"> واتساب ${s}</label>`;
    }).join('');
};

window.toggleWAMirrorTarget = function(srcSlot, dstSlot, isOn) {
    const k = String(srcSlot);
    const set = new Set(Array.isArray(window._waMirrorMatrix[k]) ? window._waMirrorMatrix[k] : []);
    if (isOn) set.add(Number(dstSlot)); else set.delete(Number(dstSlot));
    window._waMirrorMatrix[k] = Array.from(set).sort((a,b)=>a-b);
    fetch('api/inbound_receipts.php?action=save_manager_alerts', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ waMirrorMatrix: window._waMirrorMatrix })
    }).catch(() => {});
};

window.selectWASlot = function(slotNum) {
    window._activeWASlot = (slotNum >= 2 && slotNum <= 4) ? Number(slotNum) : 1;
    document.querySelectorAll('.wa-slot-tab-btn').forEach(b => {
        b.classList.toggle('is-active-slot', Number(b.dataset.waSlot) === window._activeWASlot);
    });
    window.renderWAMirrorChecks();
    if (typeof checkWAStatus === 'function') checkWAStatus();
};

window.refreshAllWASlotBadges = async function() {
    const tid = resolveCurrentWATenantId();
    if (!tid) return;
    await Promise.all([1, 2, 3, 4].map(async (s) => {
        const btn = document.querySelector(`.wa-slot-tab-btn[data-wa-slot="${s}"]`);
        if (!btn) return;
        btn.classList.toggle('is-active-slot', s === Number(window._activeWASlot || 1));
        try {
            const r = await fetch(`${WA_SERVER_URL}status&userId=${encodeURIComponent(getWAUserId(s))}`);
            const d = await r.json();
            const isConn = d && (d.status === 'CONNECTED' || d.status === 'AUTHENTICATED' || d.isConnected);
            const isQr = d && (d.status === 'QR_READY' || Boolean(d.qrCode));
            const icon = isConn ? '🟢' : (isQr ? '🟡' : '⚪');
            const ph = isConn && d.phoneNumber ? (' · ' + String(d.phoneNumber).replace(/\D+/g, '').slice(-4)) : '';
            btn.textContent = `${icon} واتساب ${s}${s === 1 ? ' ★' : ''}${ph}`;
            btn.title = isConn ? `متصل: +${String(d.phoneNumber || '').replace(/\D+/g, '')}` : (isQr ? 'بانتظار مسح الباركود QR' : 'غير مربوط');
        } catch (_) {}
    }));
};

window.logoutAllWAChannels = async function() {
    if (!confirm('هل تريد إلغاء ربط جميع قنوات الواتساب (1 إلى 4) لهذه المؤسسة نهائياً؟')) return;
    isLoggingOut = true;
    setWAContainerState('LOADING');
    const st = document.getElementById('wa-status-text');
    if (st) { st.textContent = '⏳ جاري إلغاء ربط القنوات الأربع...'; st.style.color = '#fbbf24'; }
    await Promise.all([1, 2, 3, 4].map(async (s) => {
        const uid = getWAUserId(s);
        if (!uid) return;
        try {
            await fetch(`${WA_SERVER_URL}logout&userId=${encodeURIComponent(uid)}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ userId: uid })
            });
        } catch (_) {}
    }));
    setWAContainerState('LOGGED_OUT_SUCCESS');
    if (st) { st.textContent = '✅ تم إلغاء ربط جميع القنوات (1-4) بنجاح.'; st.style.color = '#34d399'; }
    setTimeout(() => {
        isLoggingOut = false;
        if (window.refreshAllWASlotBadges) window.refreshAllWASlotBadges();
        if (document.getElementById('wa-modal-overlay')?.classList.contains('visible')) fetchWAQRCode(0);
    }, 1200);
};

window.loadWAMirrorConfig = async function() {
    try {
        const r = await fetch('api/inbound_receipts.php?action=get_manager_alerts&_t=' + Date.now());
        const d = await r.json();
        if (d && d.waMirrorMatrix) window._waMirrorMatrix = d.waMirrorMatrix;
        if (d && d.mirrorStats) {
            const rec = Number(d.mirrorStats.received || 0);
            const mir = Number(d.mirrorStats.mirrored || 0);
            const rEl = document.getElementById('wa-mirror-recv-circle');
            const sEl = document.getElementById('wa-mirror-sent-circle');
            const remEl = document.getElementById('wa-mirror-rem-circle');
            const bEl = document.getElementById('wa-mirror-sync-badge');
            if (rEl) rEl.textContent = String(rec);
            if (sEl) sEl.textContent = String(mir);
            let qRem = 0, qTot = 0;
            try {
                const qr = await fetch('api/inbound_receipts.php?action=queue_status&_t=' + Date.now());
                const qd = await qr.json();
                if (qd && qd.success) {
                    qRem = Number(qd.active_remaining || 0);
                    const ab = (qd.batches || []).find(b => b.status === 'processing' && Number(b.remaining || 0) > 0) || (qd.batches || [])[0];
                    qTot = ab ? Number(ab.total_sent || 0) : 0;
                }
            } catch (_) {}
            if (remEl) remEl.textContent = String(qRem);
            if (bEl) {
                if (qRem > 0) { bEl.textContent = `متبقي ↘ من ${qTot || qRem}`; bEl.style.color = '#fbbf24'; }
                else if (rec > 0 && mir >= rec) { bEl.textContent = '✅ متطابق 100%'; bEl.style.color = '#4ade80'; }
                else if (rec > mir) { bEl.textContent = `⏳ عكس (${mir}/${rec})`; bEl.style.color = '#fbbf24'; }
                else { bEl.textContent = 'متبقي ↘ 0'; bEl.style.color = '#7dd3fc'; }
            }
        }
    } catch (_) {}
    window.renderWAMirrorChecks();
};

function getWAUserId(explicitSlot) {
    const tenantId = resolveCurrentWATenantId();
    if (!tenantId) return '';
    const s = Number(explicitSlot || window._activeWASlot || 1);
    return 'wa_tenant_' + tenantId + ((s >= 2 && s <= 4) ? ('_' + s) : '');
}
window.getWAUserId = getWAUserId;

/**
 * Convert HTML element to PDF and send via WhatsApp
 * @param {HTMLElement} elementToPrint - The DOM element to convert to PDF
 * @param {String} phoneNumber - Customer's WhatsApp number
 * @param {String} message - Text message to send along with PDF
 */
async function sendPDFViaWhatsApp(elementToPrint, phoneNumber, message) {
    if (!phoneNumber) {
        alert('يرجى إدخال رقم الهاتف (يجب أن يحتوي على المفتاح الدولي).');
        return;
    }

    const queueFallback = () => {
        if (typeof window.enqueueWhatsAppOutboxMessage === 'function') {
            window.enqueueWhatsAppOutboxMessage({
                userId: getWAUserId(),
                phone: phoneNumber,
                message: message || 'تم إصدار مستند مالي جديد في حسابكم.'
            });
        } else {
            try {
                const outboxKey = getWATenantOutboxKey();
                const q = JSON.parse(localStorage.getItem(outboxKey) || '[]');
                q.push({
                    id: 'waq_' + Date.now(),
                    userId: getWAUserId(),
                    phone: phoneNumber,
                    message: message || 'تم إصدار مستند مالي جديد في حسابكم.',
                    createdAt: new Date().toISOString()
                });
                localStorage.setItem(outboxKey, JSON.stringify(q));
            } catch (e) {}
        }
        if (typeof showToast === 'function') {
            showToast('📥 اللابتوب غير متصل بالإنترنت — تم حفظ الرسالة في طابور الانتظار وسيتم إرسالها تلقائياً فور عودة الإنترنت', 'info', 6000);
        }
    };

    if (navigator.onLine === false) {
        queueFallback();
        return;
    }
    
    // Check status strictly for the selected WhatsApp channel (no cross-channel bleed)
    const resolvedSendUserId = getWAUserId();
    try {
        const statusRes = await fetch(`${WA_SERVER_URL}status&userId=${encodeURIComponent(resolvedSendUserId)}`);
        const statusData = await statusRes.json();
        if (statusData.status === 'OFFLINE_CLOUD') {
            queueFallback();
            return;
        }
        if (statusData.status !== 'CONNECTED' && statusData.status !== 'AUTHENTICATED' && !statusData.isConnected) {
            alert('يجب ربط هذه القناة من الواتساب أولاً قبل الإرسال.');
            openWAModal();
            return;
        }
    } catch (err) {
        if (navigator.onLine === false) {
            queueFallback();
            return;
        }
        alert('خادم الواتساب غير متصل حالياً.');
        return;
    }

    // Show loading
    showToast('جاري إرسال المستند عبر الواتساب...', 'warning');

    try {
        const formData = new FormData();
        formData.append('userId', resolvedSendUserId);
        formData.append('phone', phoneNumber);
        formData.append('message', message || '');

        if (elementToPrint instanceof File) {
            formData.append('file', elementToPrint);
        } else if (elementToPrint instanceof Blob) {
            const isVoucher = (typeof message === 'string' && (message.includes('سند') || message.includes('حركة')));
            const defaultName = isVoucher ? "voucher.pdf" : "document.pdf";
            const file = new File([elementToPrint], defaultName, { type: "application/pdf" });
            formData.append('file', file);
        } else if (elementToPrint && elementToPrint.tagName === 'CANVAS') {
            const blob = await new Promise(res => elementToPrint.toBlob(res, 'image/png'));
            if (blob) {
                const file = new File([blob], "voucher.png", { type: "image/png" });
                formData.append('file', file);
            }
        } else if (elementToPrint) {
            if (typeof html2pdf === 'undefined' && window.MagaiesLazy && typeof window.MagaiesLazy.ensureHtml2Pdf === 'function') {
                try { await window.MagaiesLazy.ensureHtml2Pdf(); } catch (_) {}
            }
            if (typeof html2pdf !== 'undefined') {
            // CRITICAL FIX: html2canvas respects opacity. If elementToPrint has opacity < 0.5 (e.g. 0.01), html2canvas renders it blank!
            if (elementToPrint.style && parseFloat(elementToPrint.style.opacity) < 0.5) {
                elementToPrint.style.opacity = '1';
            }
            const isVoucher = (typeof message === 'string' && (message.includes('سند') || message.includes('حركة')));
            const defaultName = isVoucher ? "voucher.pdf" : "invoice.pdf";
            const opt = {
                margin: [6, 6, 6, 6],
                filename: defaultName,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, logging: false },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            const pdfBlob = await html2pdf().set(opt).from(elementToPrint).output('blob');
            const file = new File([pdfBlob], defaultName, { type: "application/pdf" });
            formData.append('file', file);
            }
        }

        const sendRes = await fetch(`${WA_SERVER_URL}send&userId=${encodeURIComponent(resolvedSendUserId)}`, {
            method: 'POST',
            body: formData
        });

        const sendData = await sendRes.json();
        if (sendData.success) {
            showToast('✅ تم إرسال المستند بنجاح عبر الواتساب!', 'success', 4000);
        } else if (sendData.offline_queued) {
            queueFallback();
        } else {
            alert('فشل الإرسال: ' + (sendData.error || 'Unknown error'));
        }
    } catch (err) {
        console.error('Error sending PDF', err);
        if (navigator.onLine === false) {
            queueFallback();
        } else {
            alert('حدث خطأ غير متوقع أثناء الإرسال.');
        }
    }
}

function showWAConnectPrompt() {
    return new Promise((resolve) => {
        const overlayId = 'wa-custom-prompt-overlay';
        if (document.getElementById(overlayId)) return resolve(false);

        const html = `
        <div id="${overlayId}" style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.8); z-index:999999; display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity 0.3s ease; backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px);">
            <div style="background:linear-gradient(145deg, #1e293b, #0f172a); border:1px solid rgba(37,211,102,0.3); border-radius:24px; padding:30px; width:90%; max-width:400px; text-align:center; transform:translateY(30px) scale(0.95); transition:all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);">
                <div style="width:70px; height:70px; background:rgba(37,211,102,0.1); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px auto; color:#25d366;">
                    <svg viewBox="0 0 24 24" width="40" height="40" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                <h3 style="color:#f8fafc; font-size:1.4rem; font-family:'Tajawal',sans-serif; margin-bottom:10px; margin-top:0;">الواتساب غير مربوط</h3>
                <p style="color:#94a3b8; font-size:1rem; margin-bottom:25px; line-height:1.6; font-family:'Tajawal',sans-serif;">رقم الواتساب الخاص بك غير مربوط بالنظام حالياً. هل تريد ربط رقمك الآن لتتمكن من إرسال الفواتير؟</p>
                
                <div style="display:flex; gap:15px; justify-content:center;">
                    <button id="wa-prompt-yes" style="background:#25d366; color:#fff; border:none; padding:12px 25px; border-radius:10px; font-weight:bold; font-size:1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.2s; box-shadow:0 4px 15px rgba(37,211,102,0.3);" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">نعم، ربط الآن</button>
                    <button id="wa-prompt-no" style="background:rgba(255,255,255,0.05); color:#cbd5e1; border:1px solid rgba(255,255,255,0.1); padding:12px 25px; border-radius:10px; font-weight:bold; font-size:1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">لا، لاحقاً</button>
                </div>
            </div>
        </div>
        `;
        document.body.insertAdjacentHTML('beforeend', html);
        
        const overlay = document.getElementById(overlayId);
        const modal = overlay.children[0];
        
        // Animate in
        requestAnimationFrame(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateY(0) scale(1)';
        });

        const closePrompt = (result) => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateY(30px) scale(0.95)';
            setTimeout(() => {
                overlay.remove();
                resolve(result);
            }, 300);
        };

        document.getElementById('wa-prompt-yes').onclick = () => closePrompt(true);
        document.getElementById('wa-prompt-no').onclick = () => closePrompt(false);
    });
}
