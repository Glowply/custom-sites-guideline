// First visual pass on the library (1440 and 390 against the file's shots), fixes:
// - stylesheet re-imported: the builder's own rules beat the cart button, search icon and cart counter
//   (one more class each), and the newsletter form gets the file's look;
// - the card tag shows only when the product has one (display condition: the field is not empty), since the
//   loop prints whitespace and :empty never matches;
// - the header's cart label goes into the counter («السلة (0)», as the file), so the FText label goes;
// - icons get xmlns: the mini cart draws its icon as a CSS mask, which needs it.
import { run, read, made, save } from './lib.mjs';
if (made.fix1) { console.log('fix-1 already ran'); process.exit(0); }
const css = run('breakdance/insert-stylesheet', { stylesheet: read('raseen.css'), collection: 'raseen' });
console.log('css', (css.created || []).length, 'created', (css.updated || []).length, 'updated', JSON.stringify(css.warnings));
const sc = "[breakdance_dynamic field='post_custom_field' params='{\"key\":\"glowply_card_tag\"}']";
for (const block of [53, 58]) {
  run('breakdance/set-element-conditions', { post_id: block, element_id: 102, rule_groups: [[{ ruleSlug: 'dynamic-data', operand: 'is not empty',
    ruleDynamic: sc, ruleDynamicMeta: { shortcode: sc, field: 'post_custom_field', attributes: { key: 'glowply_card_tag' } } }]] });
}
const svg = (paths) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const icon = (name, paths) => ({ id: 0, slug: 'custom', name, iconSetSlug: 'custom', svgCode: svg(paths) });
run('breakdance/edit-post', { post_id: made.header, operations: [
  { op: 'delete', payload: { element_id: 115 } },
  { op: 'update', payload: { element_id: 108, properties: { content: { content: { icon: icon('search', '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>') } } } } },
  { op: 'update', payload: { element_id: 114, properties: { design: { link: { icon: { icon: icon('bag', '<path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>') } } } } } },
] });
made.fix1 = { at: new Date().toISOString() }; save(); console.log('done');
