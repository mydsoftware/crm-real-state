(function(){
  if(!window.__CRM_PARTS||window.__CRM_PARTS.length<6){console.error('CRM parts missing',window.__CRM_PARTS&&window.__CRM_PARTS.length);return;}
  try{(0,eval)(window.__CRM_PARTS.join(''));}catch(e){console.error(e);document.getElementById('app').innerHTML='<p class="p-4 text-red-600">خطا در بارگذاری: '+e.message+'</p>';}
})();
