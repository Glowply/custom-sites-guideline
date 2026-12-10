// Loaded into a page by cdp. __collect(prefix) measures every element; __compare(proto, built) lists differences.
window.__collect = function (P) {
  const props = ['display', 'position', 'width', 'height', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft',
    'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'fontSize', 'fontWeight', 'fontFamily', 'fontStyle', 'lineHeight',
    'color', 'backgroundColor', 'backgroundImage', 'borderTopWidth', 'borderTopStyle', 'borderTopColor', 'borderRightWidth', 'borderBottomWidth',
    'borderBottomColor', 'borderLeftWidth', 'borderTopLeftRadius', 'borderTopRightRadius', 'borderBottomLeftRadius', 'borderBottomRightRadius', 'rowGap', 'columnGap',
    'gridTemplateColumns', 'gridTemplateRows', 'gridColumnStart', 'gridColumnEnd', 'gridRowStart', 'gridRowEnd', 'flexDirection', 'flexWrap', 'flexGrow', 'flexShrink', 'flexBasis', 'justifyContent', 'alignItems', 'alignSelf', 'justifySelf', 'textAlign', 'opacity', 'transform',
    'objectFit', 'objectPosition', 'boxShadow', 'letterSpacing', 'overflowX', 'overflowY', 'zIndex', 'top', 'right', 'bottom', 'left',
    'textDecorationLine', 'whiteSpace', 'aspectRatio', 'maxWidth', 'minHeight', 'order', 'textTransform', 'backdropFilter', 'filter', 'cursor', 'visibility', 'listStyleType', 'verticalAlign'];
  const skipTags = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'LINK', 'META', 'svg', 'BR', 'TEMPLATE']);
  const keepUnclassed = new Set(['H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'P', 'IMG', 'EM', 'STRONG', 'B', 'SMALL', 'I', 'OL', 'UL', 'LI', 'DL', 'DT', 'DD', 'INPUT', 'BUTTON', 'LABEL', 'FORM', 'S', 'DEL', 'INS', 'MAIN', 'FOOTER', 'HEADER', 'NAV', 'A']);
  const ignored = c => /^bde-|^breakdance|^section-container$|^(abeer|atheer|daroud|sakina)-(x\d+|bd|ico|hot)$|^wp-|^woocommerce|^button$|^add_to_cart_button$|^ajax_add_to_cart$|^product_type_|^menu-item|^is-active$|^current-menu|^added$|^loading$/.test(c);
  const norm = c => (P && c.startsWith(P)) ? c.slice(P.length) : c;
  const out = []; const seen = {};
  const rec = (el, key) => {
    seen[key] = (seen[key] || 0) + 1; const full = key + '#' + seen[key];
    const cs = getComputedStyle(el); const r = el.getBoundingClientRect(); const o = { key: full, tag: el.tagName, x: Math.round(r.x), y: Math.round(r.y + scrollY), w: Math.round(r.width), h: Math.round(r.height), text: (el.innerText || '').trim().slice(0, 30) };
    for (const p of props) o[p] = cs[p];
    out.push(o); return full;
  };
  const walk = (el, anc) => {
    for (const ch of el.children) {
      if (skipTags.has(ch.tagName)) continue;
      if (ch.classList.contains('bde-f-svg-icon2')) continue;
      if (P) {
        // The store's parts stand where the prototype had plain markup.
        if (ch.matches(`.${P}add-circle > .button, .${P}add-full > .button`)) { const k = ch.parentElement.classList.contains(P + 'add-circle') ? 'add-circle' : 'add-full'; rec(ch, k); continue; }
        if (ch.matches(`.${P}add-circle, .${P}add-full`)) { walk(ch, anc); continue; }
        if (ch.matches(`.${P}price > .amount, .${P}price > ins`)) { rec(ch, anc + ' strong'); continue; }
        if (ch.matches(`.${P}price > del`)) { rec(ch, anc + ' s'); continue; }
        if (ch.matches('.screen-reader-text')) continue;
      }
      const own = [...ch.classList].filter(c => !ignored(c)).map(norm).sort().join('.');
      if (own) { const full = rec(ch, own); walk(ch, full); }
      else { if (keepUnclassed.has(ch.tagName)) rec(ch, anc + ' ' + ch.tagName.toLowerCase()); walk(ch, anc); }
    }
  };
  walk(document.body, 'body');
  return out;
};
window.__compare = function (A, B, limit) {
  const bm = new Map(B.map(o => [o.key, o])); const res = []; const missing = [];
  const num = v => /^-?[\d.]+px$/.test(v) ? parseFloat(v) : null;
  const same = (a, b) => { if (a === b) return true; const x = num(a), y = num(b); if (x !== null && y !== null) return Math.abs(x - y) <= 1.5; if (typeof a === 'number' && typeof b === 'number') return Math.abs(a - b) <= 2; return false; };
  for (const a of A) {
    const b = bm.get(a.key); if (!b) { missing.push(a.key); continue; }
    const d = [];
    for (const k of Object.keys(a)) { if (k === 'key' || k === 'tag' || k === 'text' || k === 'x' || k === 'y') continue; if (k === 'fontFamily') { if (a[k].split(',')[0].replace(/"/g, '') !== b[k].split(',')[0].replace(/"/g, '')) d.push(k + ': ' + a[k].slice(0, 40) + ' → ' + b[k].slice(0, 40)); continue; } if (!same(a[k], b[k])) d.push(k + ': ' + String(a[k]).slice(0, 60) + ' → ' + String(b[k]).slice(0, 60)); }
    if (d.length) res.push(a.key + ' [' + a.text.replace(/\s+/g, ' ') + ']\n    ' + d.join('\n    '));
  }
  const extra = B.filter(b => !A.some(a => a.key === b.key)).map(b => b.key);
  return 'DIFFERENT (' + res.length + '):\n' + res.slice(0, limit || 400).join('\n') + '\n\nMISSING IN BUILT (' + missing.length + '):\n' + missing.slice(0, 80).join('\n') + '\n\nONLY IN BUILT (' + extra.length + '):\n' + extra.slice(0, 60).join('\n');
};
