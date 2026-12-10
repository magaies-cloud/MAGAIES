<?php $page_title = 'المطابقة البنكية الذكية'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>المطابقة البنكية الذكية | السيطرة ERP</title>
<script src="js/lang.js"></script>
<script>
(function(){var g=function(k){try{return localStorage.getItem(k)||''}catch(e){return''}};
var tone=g('magaies_light_tone'),t=(g('magaies_active_theme')||g('magaiees_global_theme')||g('ui_theme')||g('erp_theme')||'').toLowerCase();
var light=tone?tone!=='dark_midnight':!/dark|midnight|obsidian|oled|navy|twilight|mocha|black/.test(t);
if(g('bank_recon_theme'))light=g('bank_recon_theme')==='light';
document.documentElement.classList.toggle('light-theme',light);document.documentElement.setAttribute('data-theme',light?'light':'dark');})();
</script>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/design-system.css">
<link rel="stylesheet" href="css/theme.css">
<link rel="stylesheet" href="css/components.css?v=20260723_v14">
<link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v3">
<style>
:root{--br-bg:#010308;--br-card:#152342;--br-in:#0b1120;--br-tx:#fff;--br-mut:#94a3b8;--br-bd:rgba(148,163,184,.25);--br-acc:#38bdf8}
:root.light-theme{--br-bg:#f6f1e7;--br-card:#fffdf8;--br-in:#fff;--br-tx:#120500;--br-mut:#57534e;--br-bd:#d6cbb5;--br-acc:#0369a1}
body{background:var(--br-bg)!important;color:var(--br-tx)!important;font-family:'Cairo','Tajawal',sans-serif;margin:0}
.br-wrap{width:97%;max-width:1700px;margin:16px auto}
.br-head{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;background:var(--br-card);border:2px solid var(--br-bd);border-radius:16px;padding:12px 16px}
.br-head h1{margin:0;font-size:1.45rem;font-weight:900}
.br-f{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.br-f label{font-weight:900;font-size:.9rem;color:var(--br-mut)}
.br-f input,.br-f select{background:var(--br-in);color:var(--br-tx);border:2px solid var(--br-bd);border-radius:10px;padding:7px 10px;font:inherit;font-weight:800}
.br-btn{background:var(--br-acc);color:#fff;border:0;border-radius:10px;padding:8px 14px;font:inherit;font-weight:900;cursor:pointer}
.br-btn.alt{background:transparent;color:var(--br-tx);border:2px solid var(--br-bd)}
.br-btn.ok{background:#059669}.br-btn.sm{padding:4px 10px;font-size:.82rem}
.br-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;margin:12px 0}
.br-kpi{border-radius:14px;padding:12px;color:#fff;cursor:pointer;border:2px solid transparent;box-shadow:0 4px 12px rgba(0,0,0,.18)}
.br-kpi.on{border-color:var(--br-tx)}
.br-kpi b{display:block;font-size:1.7rem;font-weight:900}.br-kpi small{font-weight:900;opacity:.95}.br-kpi span{display:block;font-weight:800;font-size:.95rem}
.k-m{background:#059669}.k-p{background:#0284c7}.k-a{background:#d97706}.k-s{background:#e11d48}.k-n{background:#7c3aed}.k-d{background:#475569}
.br-sec{background:var(--br-card);border:2px solid var(--br-bd);border-radius:14px;margin-bottom:12px;overflow:hidden}
.br-sec h2{margin:0;padding:10px 14px;font-size:1.05rem;font-weight:900;display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid var(--br-bd)}
.br-tbl{width:100%;border-collapse:collapse;font-size:.92rem}
.br-tbl th{background:var(--br-in);color:var(--br-mut);font-weight:900;padding:7px;text-align:right;position:sticky;top:0}
.br-tbl td{padding:6px 7px;border-top:1px solid var(--br-bd);font-weight:800}
.br-tbl a{color:var(--br-acc);font-weight:900;text-decoration:none}
.br-scroll{max-height:420px;overflow:auto}
.br-tag{display:inline-block;border-radius:8px;padding:1px 8px;font-size:.78rem;font-weight:900;color:#fff}
.t-ex{background:#059669}.t-pr{background:#0284c7}.t-cf{background:#7c3aed}
.neg{color:#e11d48}.pos{color:#059669}.mut{color:var(--br-mut)}
#br-msg{font-weight:900;padding:6px 2px}
</style>
</head>
<body>
<div class="br-wrap">
  <div class="br-head">
    <h1>🏦 المطابقة البنكية الذكية — إشعارات واتساب ⇄ حركات النظام</h1>
    <div class="br-f">
      <label>من</label><input type="date" id="br-from">
      <label>إلى</label><input type="date" id="br-to">
      <label>البنك</label><select id="br-bank"><option value="">كل بنوكي</option></select>
      <label title="تضمين التحويلات الصادرة (سندات صرف ومشتريات)"><input type="checkbox" id="br-out"> الصادر</label>
      <button class="br-btn" id="br-run">🔄 مطابقة</button>
      <button class="br-btn alt" id="br-csv">⬇️ CSV</button>
      <button class="br-btn alt" id="br-theme" title="فاتح/داكن">🌓</button>
      <button class="br-btn alt" onclick="history.length>1?history.back():location.href='index.php'">↩</button>
    </div>
  </div>
  <div id="br-msg" class="mut"></div>
  <div class="br-kpis" id="br-kpis"></div>
  <div id="br-body"></div>
</div>
<script src="js/bank-auto-reconcile.js?v=<?= @filemtime(__DIR__ . '/js/bank-auto-reconcile.js') ?: 1 ?>"></script>
<script>
(function(){
const R=window.MagaiesBankRecon,$=id=>document.getElementById(id);
const fmt=n=>(Number(n)||0).toLocaleString('en-US',{maximumFractionDigits:2});
const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const lnk=(x)=>x&&x.url?`<a href="${esc(x.url)}" target="_blank">${esc(x.voucherNo||'فتح')}</a>`:esc(x&&x.voucherNo||'—');
const CATS=[['matched','مطابق','k-m'],['probable','مطابقة محتملة','k-p'],['amountMismatch','فرق مبلغ','k-a'],['missingInSystem','إشعار بلا قيد بالنظام','k-s'],['missingNotification','قيد بلا إشعار','k-n'],['duplicates','أرقام تحويل مكررة','k-d']];
let last=null,filter='';
const d=new Date(),iso=x=>x.toISOString().slice(0,10);
$('br-to').value=iso(d);$('br-from').value=iso(new Date(d.getFullYear(),d.getMonth(),1));
R.myBanks().forEach(b=>{const o=document.createElement('option');o.value=b.id;o.textContent=b.name+(b.accountNumber?' — '+b.accountNumber:'');$('br-bank').appendChild(o);});
function nCells(n){return `<td>${esc(n.date)}</td><td>${esc(n.ref)}</td><td>${fmt(n.amount)}</td><td>${esc(n.bankLabel)}</td><td>${esc(n.party)}</td>`;}
function sCells(s){return `<td>${esc(s.date)}</td><td>${esc(s.ref)}</td><td>${fmt(s.amount)}${s.currency!=='SDG'?' '+esc(s.currency):''}</td><td>${esc(s.bankLabel)}</td><td>${esc(s.sourceLabel)} ${lnk(s)}</td>`;}
const HN='<th>تاريخ الإشعار</th><th>رقم التحويل</th><th>المبلغ</th><th>البنك</th><th>المرسل</th>',HS='<th>تاريخ القيد</th><th>المرجع</th><th>المبلغ</th><th>البنك</th><th>المستند</th>';
function sec(id,title,head,rows){return `<div class="br-sec" data-cat="${id}"><h2>${title} <small class="mut">${rows.length}</small></h2><div class="br-scroll"><table class="br-tbl"><thead><tr>${head}</tr></thead><tbody>${rows.join('')||'<tr><td colspan="20" class="mut">لا توجد بيانات</td></tr>'}</tbody></table></div></div>`;}
function render(r){
  $('br-kpis').innerHTML=CATS.map(([k,l,c])=>`<div class="br-kpi ${c}${filter===k?' on':''}" data-k="${k}"><small>${l}</small><b>${r.summary[k].count}</b><span>${fmt(r.summary[k].total)}</span></div>`).join('');
  const pairRow=(x,btn)=>`<tr><td><span class="br-tag ${x.how==='exact'?'t-ex':x.how==='confirmed'?'t-cf':'t-pr'}">${x.how==='exact'?'رقم مطابق':x.how==='confirmed'?'مؤكد':'محتمل'}</span></td>${nCells(x.notification)}${sCells(x.system)}<td class="${x.diff?'neg':'pos'}">${fmt(x.diff)}</td><td>${btn||''}</td></tr>`;
  const PH='<th>النوع</th>'+HN+HS+'<th>الفرق</th><th></th>';
  const parts={
    matched:sec('matched','✅ مطابق',PH,r.matched.filter(x=>x.how!=='probable').map(x=>pairRow(x,x.how==='confirmed'?`<button class="br-btn alt sm" data-un="${esc(x.notification.key)}">إلغاء</button>`:''))),
    probable:sec('probable','🔎 مطابقة محتملة (مبلغ ±1 وتاريخ ±2 يوم)',PH,r.probable.map(x=>pairRow(x,`<button class="br-btn ok sm" data-n="${esc(x.notification.key)}" data-s="${esc(x.system.key)}">تأكيد المطابقة</button>`))),
    amountMismatch:sec('amountMismatch','⚠️ رقم التحويل مطابق والمبلغ مختلف',PH,r.amountMismatch.map(x=>pairRow(x))),
    missingInSystem:sec('missingInSystem','❌ إشعار وارد بدون قيد في النظام',HN+'<th>الحالة</th><th>سند الإشعار</th>',r.missingInSystem.map(n=>`<tr>${nCells(n)}<td>${esc(n.status)}</td><td>${lnk(n)}</td></tr>`)),
    missingNotification:sec('missingNotification','📭 قيد تحويل في النظام بدون إشعار',HS+'<th>الطرف</th><th>الاتجاه</th>',r.missingNotification.map(s=>`<tr>${sCells(s)}<td>${esc(s.party)}</td><td>${s.direction==='in'?'وارد':'صادر'}</td></tr>`)),
    duplicates:sec('duplicates','♻️ رقم تحويل مستخدم أكثر من مرة','<th>الجهة</th><th>رقم التحويل</th><th>التكرار</th><th>الإجمالي</th><th>المستندات</th>',r.duplicates.map(g=>`<tr><td>${g.side==='system'?'النظام':'الإشعارات'}</td><td>${esc(g.ref)}</td><td>${g.count}</td><td>${fmt(g.total)}</td><td>${g.items.map(i=>i.sourceLabel?esc(i.sourceLabel)+' '+lnk(i):'#'+esc(i.id)+' '+lnk(i)).join(' ، ')}</td></tr>`))
  };
  $('br-body').innerHTML=(filter?[filter]:['probable','amountMismatch','missingInSystem','missingNotification','duplicates','matched']).map(k=>parts[k]).join('');
}
async function go(){
  $('br-msg').textContent='⏳ جاري جلب الإشعارات ومطابقتها...';
  try{
    last=await R.run({from:$('br-from').value,to:$('br-to').value,bankId:$('br-bank').value,includeOutgoing:$('br-out').checked});
    $('br-msg').textContent=`تمت المطابقة — ${new Date().toLocaleTimeString('ar-EG')}`;render(last);
  }catch(e){$('br-msg').innerHTML='<span class="neg">تعذر جلب الإشعارات: '+esc(e.message)+'</span>';}
}
function csv(){
  if(!last)return;
  const L=[['category','match_type','notif_date','transfer_no','notif_amount','notif_bank','sender','sys_date','sys_ref','sys_amount','sys_bank','document','voucher_no','diff']];
  const P=(c,x)=>L.push([c,x.how,x.notification.date,x.notification.ref,x.notification.amount,x.notification.bankLabel,x.notification.party,x.system.date,x.system.ref,x.system.amount,x.system.bankLabel,x.system.sourceLabel,x.system.voucherNo,x.diff]);
  last.matched.forEach(x=>P(x.how==='probable'?'probable':'matched',x));last.amountMismatch.forEach(x=>P('amountMismatch',x));
  last.missingInSystem.forEach(n=>L.push(['missingInSystem','',n.date,n.ref,n.amount,n.bankLabel,n.party,'','','','','',n.voucherNo,'']));
  last.missingNotification.forEach(s=>L.push(['missingNotification','','','','','','',s.date,s.ref,s.amount,s.bankLabel,s.sourceLabel,s.voucherNo,'']));
  last.duplicates.forEach(g=>g.items.forEach(i=>L.push(['duplicate_'+g.side,'',g.side==='notification'?i.date:'',g.ref,g.side==='notification'?i.amount:'','','',g.side==='system'?i.date:'',i.ref,g.side==='system'?i.amount:'','',i.sourceLabel||'',i.voucherNo||'',''])));
  const body='\ufeff'+L.map(r=>r.map(v=>'"'+String(v==null?'':v).replace(/"/g,'""')+'"').join(',')).join('\r\n');
  const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([body],{type:'text/csv;charset=utf-8'}));a.download=`bank-recon_${$('br-from').value}_${$('br-to').value}.csv`;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);
}
document.addEventListener('click',e=>{
  const k=e.target.closest('.br-kpi');if(k&&last){filter=filter===k.dataset.k?'':k.dataset.k;render(last);return;}
  const b=e.target.closest('button[data-n]');if(b){R.confirmPair(b.dataset.n,b.dataset.s);go();return;}
  const u=e.target.closest('button[data-un]');if(u){R.unconfirmPair(u.dataset.un);go();}
});
$('br-run').onclick=go;$('br-csv').onclick=csv;['br-bank','br-out'].forEach(i=>$(i).onchange=go);
$('br-theme').onclick=()=>{const l=!document.documentElement.classList.contains('light-theme');document.documentElement.classList.toggle('light-theme',l);try{localStorage.setItem('bank_recon_theme',l?'light':'dark')}catch(_){}};
go();
})();
</script>
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
