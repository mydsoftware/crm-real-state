(async function(){
  const n = 20;
  const parts = [];
  for(let i=0;i<n;i++){
    const r = await fetch('js/src/'+String(i).padStart(3,'0')+'.txt');
    if(!r.ok){ console.error('missing chunk', i); document.getElementById('app').innerHTML='<p class="p-4 text-red-600">خطا: فایل '+i+' یافت نشد</p>'; return; }
    parts.push(await r.text());
  }
  try { (0,eval)(parts.join('')); }
  catch(e){ console.error(e); document.getElementById('app').innerHTML = '<p class="p-4 text-red-600">خطا: '+e.message+'</p>'; }
})();
