// The shop/category and product-page templates on the RASEEN library subsite, El Barry's recipe: the stylesheet,
// then per template a root Section (store-scheme-default, full width, no padding) and its markup into it.
//   node templates/make-templates.mjs     (ids go to ../made.json; a step that ran is skipped)
import { run, made, save } from '../lib.mjs';
import { readFileSync } from 'node:fs';
const read = (f) => readFileSync(new URL(f, import.meta.url), 'utf8');
const BPS = ['breakpoint_base', 'breakpoint_tablet_landscape', 'breakpoint_tablet_portrait', 'breakpoint_phone_landscape', 'breakpoint_phone_portrait'];
const zero = { number: 0, unit: 'px', style: '0px' };
const pad = Object.fromEntries(BPS.map((b) => [b, { top: zero, right: zero, bottom: zero, left: zero }]));
if (!made.tplCss) {
  const css = run('breakdance/insert-stylesheet', { stylesheet: read('./templates.css'), collection: 'raseen' });
  made.tplCss = (css.created || []).length; save(); console.log('stylesheet', made.tplCss, 'created', JSON.stringify(css.warnings || []));
}
made.tpl ??= {};
for (const [key, title, type, priority, file] of [
  ['shop', 'رصين — المتجر والأقسام', 'all-product-archives', 10, './shop.html'],
  ['product', 'رصين — صفحة المنتج', 'product', 20, './product.html'],
]) {
  const t = (made.tpl[key] ??= {});
  if (!t.id) { t.id = run('breakdance/create-template', { title, template_type: type, rule_groups: [], priority }).post_id; save(); }
  if (!t.section) {
    t.section = run('breakdance/edit-post', { post_id: t.id, operations: [{ op: 'insert', payload: { element_type: 'EssentialElements\\Section', parent_id: 1,
      properties: { design: { size: { width: { breakpoint_base: 'full' } }, spacing: { padding: pad } }, meta: { classes: ['store-scheme-default'] } } } }] }).results[0].element_id;
    save();
  }
  if (!t.html) {
    const h = run('breakdance/html-to-page', { post_id: t.id, parent_id: t.section, html: read(file), collection: 'raseen' });
    t.html = true; save(); console.log(key, 'template', t.id, 'warnings', JSON.stringify(h.warnings || []));
  }
}
