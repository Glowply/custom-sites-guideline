// fix-7 (2026-12-12): empty states for the home page's two product rows and the category band, as
// template-guideline asks ("every product row needs an empty state"; ship-now/tools/empty-states.php is the recipe).
//
// Why: an import brings no products or categories into a store. With none, «وصل حديثاً» and «الأفضل من رصين»
// printed their headings over nothing, and the black category band showed an empty strip. The band also lists only
// top-level categories that have a photo, which a merchant's categories often don't.
//
// Each loop gets a when_empty Global Block, referenced from the home page itself (never from another block: a
// store imports blocks newest first and remaps only ids it has already imported). Visitors and the owner see
// different parts, through Breakdance's display conditions (owner = administrator or shop_manager):
// - «وصل حديثاً» (loop 122): visitors read one honest line; the owner gets an «أضف أول منتج» button.
// - «الأفضل من رصين» (loop 136): it only empties when the store has no product at all (fix-4's fallback), so
//   visitors don't see the section twice: it hides (`.glowplylib-sec:has(.glowplylib-hide-sec)`); the owner gets a hint.
// - The category band (loop 117): hidden for visitors (`.glowplylib-band:has(.glowplylib-hide-band)`); the owner
//   is told the band shows top-level categories with products and a photo.
// Wording in the same Modern Standard Arabic as the rest of the page (first written in Egyptian, changed the same day:
// the step `copy` below rewrites the texts of blocks made before that).
// Type and colours from the guideline's tokens (fix-7.css), since these blocks are new, not part of the owner's file.
//   LIBRARY_SSH=<user@host> node fix-7.mjs
import { spawnSync } from 'node:child_process';
import { run, read, made, save, TARGET, WP_URL } from './lib.mjs';

const php = (code) => {
  const r = spawnSync('ssh', ['-o', 'BatchMode=yes', TARGET, `cd public_html && wp --url=${WP_URL} eval-file -`], { input: `<?php\n${code}`, encoding: 'utf8' });
  if (r.status !== 0) throw new Error(r.stderr || r.stdout);
  return r.stdout;
};

const B = 'https://glowplylibrary.com/raseen/';
const OWNER = [[{ ruleSlug: 'user-role', operand: 'is one of', value: ['administrator', 'shop_manager'] }]];
const VISITOR = [
  [{ ruleSlug: 'user-logged-in-status', operand: 'is', value: 'logged out' }],
  [{ ruleSlug: 'user-role', operand: 'is none of', value: ['administrator', 'shop_manager'] }],
];
const BLOCKS = [
  { key: 'newRow', loop: 122, title: 'رصين — وصل حديثاً فاضي', html: `<div class="glowplylib-es">
  <div class="glowplylib-es-part glowplylib-es-visitor">
    <h3 class="glowplylib-es-title">لا توجد منتجات بعد</h3>
    <p class="glowplylib-es-text">ستظهر المنتجات الجديدة هنا فور إضافتها.</p>
  </div>
  <div class="glowplylib-es-part glowplylib-es-owner">
    <h3 class="glowplylib-es-title">منتجاتك ستظهر هنا</h3>
    <p class="glowplylib-es-text">أضف أول منتج وسيظهر في هذا القسم مباشرة.</p>
    <a class="glowplylib-es-btn" href="${B}wp-admin/post-new.php?post_type=product">أضف أول منتج</a>
    <p class="glowplylib-es-note">هذا الجزء يظهر لك وحدك.</p>
  </div>
</div>` },
  { key: 'bestRow', loop: 136, title: 'رصين — الأفضل من رصين فاضي', html: `<div class="glowplylib-es-wrap">
  <div class="glowplylib-hide-sec glowplylib-es-visitor"></div>
  <div class="glowplylib-es glowplylib-es-owner">
    <div class="glowplylib-es-part">
      <h3 class="glowplylib-es-title">هذا القسم فارغ</h3>
      <p class="glowplylib-es-text">يعرض المنتجات المميزة، وإن لم توجد يعرض الأكثر مبيعًا. لا يراه الزوار وهو فارغ.</p>
      <a class="glowplylib-es-link" href="${B}wp-admin/edit.php?post_type=product">اذهب إلى المنتجات</a>
    </div>
  </div>
</div>` },
  { key: 'band', loop: 117, title: 'رصين — شريط الأقسام فارغ', html: `<div class="glowplylib-es-wrap">
  <div class="glowplylib-hide-band glowplylib-es-visitor"></div>
  <div class="glowplylib-es glowplylib-es-owner">
    <div class="glowplylib-es-part">
      <h3 class="glowplylib-es-title">شريط الأقسام فارغ</h3>
      <p class="glowplylib-es-text">يعرض الأقسام الرئيسية التي فيها منتجات ولها صورة. أضف صورة للقسم وسيظهر هنا. لا يراه الزوار وهو فارغ.</p>
      <a class="glowplylib-es-link" href="${B}wp-admin/edit-tags.php?taxonomy=product_cat&amp;post_type=product">اذهب إلى الأقسام</a>
    </div>
  </div>
</div>` },
];

made.fix7 ??= {};
const st = made.fix7;
if (!st.css) {
  const c = run('breakdance/insert-stylesheet', { stylesheet: read('fix-7.css'), collection: 'raseen' });
  st.css = { created: (c.created || []).length, warnings: c.warnings || [] }; save(); console.log('css', JSON.stringify(st.css));
}
const sel = (name) => run('breakdance/get-css-selectors', { names: [name] }).selectors?.[0]?.id;
// Elements of a post carrying a class, read from the saved tree (get-post-tree leaves out the classes).
const byClass = (pid, name) => {
  const id = sel(name); if (!id) throw new Error(`no selector ${name}`);
  return JSON.parse(php(`
    $t = json_decode(json_decode(get_post_meta(${pid}, '_breakdance_data', true), true)['tree_json_string'], true); $o = [];
    $w = function ($n) use (&$w, &$o) { if (in_array('${id}', $n['data']['properties']['meta']['classes'] ?? [], true)) $o[] = $n['id']; foreach ($n['children'] ?? [] as $c) $w($c); };
    $w($t['root']); echo wp_json_encode($o);`));
};
for (const b of BLOCKS) {
  const s = (st[b.key] ??= {});
  if (!s.block) { s.block = run('breakdance/create-reusable-global-block', { title: b.title, preview: { width: 900 } }).post_id; save(); }
  if (!s.html) { const h = run('breakdance/html-to-page', { post_id: s.block, html: b.html, collection: 'raseen' }); s.html = true; s.warnings = h.warnings || []; save(); }
  if (!s.conditions) {
    for (const [cls, groups] of [['glowplylib-es-visitor', VISITOR], ['glowplylib-es-owner', OWNER]]) {
      for (const id of byClass(s.block, cls)) run('breakdance/set-element-conditions', { post_id: s.block, element_id: id, rule_groups: groups });
    }
    s.conditions = true; save();
  }
  if (!s.wired) {
    run('breakdance/edit-post', { post_id: made.home, operations: [{ op: 'update', payload: { element_id: b.loop,
      properties: { content: { repeated_block: { advanced: { when_empty: s.block } } } } } }] });
    s.wired = true; save();
  }
  console.log(b.key, JSON.stringify(s));
}
// Blocks made before the wording change: rewrite each text element in place (element ids from html-to-page).
const COPY = { newRow: { 100: 0, 101: 1, 103: 2, 104: 3, 105: 4, 106: 5 }, bestRow: { 101: 0, 102: 1, 103: 2 }, band: { 101: 0, 102: 1, 103: 2 } };
for (const b of BLOCKS) {
  const s = st[b.key];
  if (s.copy) continue;
  const texts = [...b.html.matchAll(/>([^<>]+)<\/(?:h3|p|a)>/g)].map((m) => m[1].trim());
  const ops = Object.entries(COPY[b.key]).map(([id, i]) => ({ op: 'update', payload: { element_id: Number(id), properties: { content: { content: { text: texts[i] } } } } }));
  run('breakdance/edit-post', { post_id: s.block, operations: ops });
  s.copy = true; save(); console.log(b.key, 'copy', texts.join(' | '));
}
st.at = new Date().toISOString(); save();
