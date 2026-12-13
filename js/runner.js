
(function(){
  if (!window.__CRM_PARTS || window.__CRM_PARTS.length < 3) {
    console.error('CRM parts missing');
    return;
  }
  const code = window.__CRM_PARTS.join('');
  (0, eval)(code);
})();
