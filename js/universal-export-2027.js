/**
 * Magaies ERP 2027 — Universal Accounting Export Utility (#20)
 * Unified Multi-Page A4 Print/PDF, 80mm Thermal Receipt Print, and UTF-8 Excel/CSV Export.
 */
(function(){
  if (window.MagaiesExport) return;
  function tableToCsv(tableOrSel, filename){
    const tbl = typeof tableOrSel === 'string' ? document.querySelector(tableOrSel) : tableOrSel;
    if (!tbl) return false;
    const rows = Array.from(tbl.querySelectorAll('tr')).filter(r => r.offsetParent !== null);
    const csv = rows.map(tr => Array.from(tr.querySelectorAll('th,td')).map(td => {
      const txt = String(td.innerText || td.textContent || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""');
      return `"${txt}"`;
    }).join(',')).join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = (filename || (document.title.replace(/[^\u0600-\u06FFa-zA-Z0-9_-]+/g, '_') + '_' + new Date().toISOString().slice(0,10))) + '.csv';
    a.click();
    return true;
  }
  function printTemplate(mode, title, selector){
    const el = selector ? document.querySelector(selector) : document.querySelector('main, .container, .ar-wrap, .tr-wrap, .gov-wrap, .sc-wrap, table');
    const html = el ? el.outerHTML : document.body.innerHTML;
    const isThermal = (mode === 'thermal');
    const w = window.open('', '_blank', isThermal ? 'width=360,height=700' : 'width=1050,height=800');
    if (!w) { window.print(); return; }
    w.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>${title || document.title}</title>
      <style>
        @page{size:${isThermal ? '80mm auto' : 'A4 portrait'};margin:${isThermal ? '3mm' : '10mm'};}
        body{font-family:'Cairo','Tajawal',Tahoma,sans-serif;direction:rtl;color:#000;background:#fff;margin:0;padding:${isThermal ? '4px' : '10px'};font-size:${isThermal ? '11px' : '12px'};}
        h2{margin:0 0 8px;text-align:center;border-bottom:2px solid #000;padding-bottom:6px;font-size:${isThermal ? '14px' : '18px'};}
        table{width:100%;border-collapse:collapse;page-break-inside:auto;}
        tr{page-break-inside:avoid;page-break-after:auto;}
        thead{display:table-header-group;}
        th,td{border:1px solid #333;padding:${isThermal ? '3px' : '6px'};text-align:center;}
        th{background:#f1f5f9;font-weight:900;}
        .no-print,button,select,input{display:none!important;}
      </style></head><body><h2>${title || document.title}</h2><div style="text-align:center;font-size:10px;margin-bottom:8px;">تاريخ الطباعة: ${new Date().toLocaleString('ar-EG')}</div>${html}</body></html>`);
    w.document.close();
    setTimeout(() => { w.focus(); w.print(); }, 250);
  }
  window.MagaiesExport = {
    excel: tableToCsv,
    pdfA4: (title, sel) => printTemplate('a4', title, sel),
    thermal80: (title, sel) => printTemplate('thermal', title, sel)
  };
})();
