// What a store serves after today's import: no scheme CSS and no storefront stylesheet
// (both need the glowply_template_colors record, which the import doesn't write).
(async () => {
  const gone = [];
  document.querySelectorAll('style#glowply-store-schemes').forEach(s => { gone.push('scheme css ' + s.textContent.length + 'b'); s.remove(); });
  document.querySelectorAll('link[rel=stylesheet]').forEach(l => { if (/storefront-style\/assets\/storefront\.css/.test(l.href)) { gone.push('storefront.css'); l.remove(); } });
  await new Promise(r => setTimeout(r, 1200));
  const f = getComputedStyle(document.querySelector('footer, .bde-footer') || document.body);
  return JSON.stringify({ removed: gone, footerBg: f.backgroundColor, footerColor: f.color, bodyBg: getComputedStyle(document.body).backgroundColor });
})()
