// fix-6 (2026-12-12): the category links in the header menu (122) and the footer's «تسوّق» menu (137) come from
// the store's own categories, as template-guideline asks: "category tiles and the category nav come from a terms
// loop over real product categories, never typed names or term ids", in the merchant's drag order (menu_order),
// top level only, without the default category (the builder's Glowply template rules; base-kit "Category nav").
//
// Why: the links were typed (قمصان, بدل, بناطيل, الأساسيات → the library's own category addresses). A store that
// imports RASEEN has its own categories with other slugs, so those four links would lead to «not found».
//
// The Menu elements stay (custom-sites rule 7; the header's burger at tablet portrait keeps working): each gets a
// Menu Custom Area holding a terms loop of links, styled like the menu links they replace (fix-6.css: measured
// from the live links at 1440 and in the 390 drawer), then the typed MenuLinks are deleted. On the library the
// result is the same four links in the same order (their drag order is 0–3). With no category at all, the header
// shows one «المتجر» link instead (a small Global Block, referenced from the header itself).
//   LIBRARY_SSH=<user@host> node fix-6.mjs
import { spawnSync } from 'node:child_process';
import { run, read, made, save, TARGET, WP_URL } from './lib.mjs';

const php = (code) => {
  const r = spawnSync('ssh', ['-o', 'BatchMode=yes', TARGET, `cd public_html && wp --url=${WP_URL} eval-file -`], { input: `<?php\n${code}`, encoding: 'utf8' });
  if (r.status !== 0) throw new Error(r.stderr || r.stdout);
  return r.stdout;
};
const query = (n) => `return [
    'taxonomy'   => 'product_cat',
    'parent'     => 0,
    'hide_empty' => true,
    'exclude'    => [ (int) get_option( 'default_product_cat' ) ],
    'orderby'    => 'menu_order',
    'order'      => 'ASC',
    'number'     => ${n},
];`;
// The loop element html-to-page made inside a Custom Area: the first TermLoopBuilder under it.
const loopIn = (post, area) => Number(php(`
  $t = json_decode(json_decode(get_post_meta(${post}, '_breakdance_data', true), true)['tree_json_string'], true);
  $find = function ($n, $in) use (&$find) { $in = $in || (($n['id'] ?? 0) === ${area});
    if ($in && ($n['data']['type'] ?? '') === 'EssentialElements\\\\TermLoopBuilder') return $n['id'];
    foreach ($n['children'] ?? [] as $c) { $r = $find($c, $in); if ($r) return $r; } return 0; };
  echo $find($t['root'], false);`).trim());

const MENUS = [
  { key: 'header', post: made.header, menu: 122, links: [123, 124, 125, 126], n: 4, name: 'الأقسام (من المتجر)',
    html: '<div class="glowplylib-catnav" bd-loop="terms" bd-taxonomy="product_cat" bd-hide-empty="true" bd-limit="4" bd-loop-name="رصين: قسم في القائمة"><a class="glowplylib-catnav-link" bd-href="term_permalink" bd-bind="term_name"></a></div>' },
  { key: 'footer', post: made.footer, menu: 137, links: [140, 141, 142, 143], n: 6, name: 'الأقسام (من المتجر)',
    html: '<div class="glowplylib-fcatnav" bd-loop="terms" bd-taxonomy="product_cat" bd-hide-empty="true" bd-limit="6" bd-loop-name="رصين: قسم في الفوتر"><a class="glowplylib-fcatnav-link" bd-href="term_permalink" bd-bind="term_name"></a></div>' },
];

made.fix6 ??= {};
const st = made.fix6;
if (!st.css) {
  const c = run('breakdance/insert-stylesheet', { stylesheet: read('fix-6.css'), collection: 'raseen' });
  st.css = { created: (c.created || []).length, warnings: c.warnings || [] }; save(); console.log('css', JSON.stringify(st.css));
}
// With no category, the header nav shows one link to the shop.
if (!st.emptyBlock) {
  st.emptyBlock = run('breakdance/create-reusable-global-block', { title: 'رصين — القائمة بدون أقسام', preview: { width: 600 } }).post_id; save();
  const h = run('breakdance/html-to-page', { post_id: st.emptyBlock, collection: 'raseen',
    html: '<a class="glowplylib-catnav-link" href="https://glowplylibrary.com/raseen/shop/">المتجر</a>' });
  console.log('empty block', st.emptyBlock, JSON.stringify(h.warnings || []));
}
for (const m of MENUS) {
  const s = (st[m.key] ??= {});
  if (!s.area) {
    s.area = run('breakdance/edit-post', { post_id: m.post, operations: [{ op: 'insert', payload: { element_type: 'EssentialElements\\MenuCustomArea', parent_id: m.menu,
      properties: { meta: { friendlyName: m.name } } } }] }).results[0].element_id;
    save();
  }
  if (!s.html) {
    const h = run('breakdance/html-to-page', { post_id: m.post, parent_id: s.area, html: m.html, collection: 'raseen' });
    s.html = true; s.warnings = h.warnings || []; s.blocks = (h.created_blocks || []).map((b) => b.post_id); save();
  }
  if (!s.loop) { s.loop = loopIn(m.post, s.area); if (!s.loop) throw new Error(`${m.key}: loop not found`); save(); }
  if (!s.query) {
    const props = { content: { query: { load_terms_by_query: true, taxonomy: 'product_cat', term_query: query(m.n) } } };
    if (m.key === 'header') props.content.repeated_block = { advanced: { when_empty: st.emptyBlock } };
    run('breakdance/edit-post', { post_id: m.post, operations: [{ op: 'update', payload: { element_id: s.loop, properties: props } }] });
    s.query = true; save();
  }
  if (!s.deleted) {
    run('breakdance/edit-post', { post_id: m.post, operations: m.links.map((id) => ({ op: 'delete', payload: { element_id: id } })) });
    s.deleted = m.links; save();
  }
  console.log(m.key, JSON.stringify(s));
}
st.at = new Date().toISOString(); save();
