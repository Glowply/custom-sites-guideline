// Templates pass: the shop heading without WooCommerce's «الأرشيف:» prefix (archive_title, disable_prefix), and
// templates.css re-imported (shop images fill their box; product page spacing beats the builder's column).
import { run, made, save } from './lib.mjs';
import { readFileSync } from 'node:fs';
if (made.fix3) { console.log('fix-3 already ran'); process.exit(0); }
const css = run('breakdance/insert-stylesheet', { stylesheet: readFileSync(new URL('./templates/templates.css', import.meta.url), 'utf8'), collection: 'raseen' });
console.log('css', (css.created || []).length, 'created', JSON.stringify(css.warnings));
const sc = "[breakdance_dynamic field='archive_title' params='{\"disable_prefix\":true}']";
run('breakdance/edit-post', { post_id: made.tpl.shop.id, operations: [{ op: 'update', payload: { element_id: 102, properties: { content: { content: {
  text: sc, text_dynamic_meta: { field: 'archive_title', shortcode: sc, attributes: { disable_prefix: true } } } } } } }] });
made.fix3 = { at: new Date().toISOString() }; save(); console.log('done');
