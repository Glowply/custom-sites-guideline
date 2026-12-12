// Checks fix-7's empty states the way a visitor meets them, without emptying the library's products: a temporary
// page on the RASEEN site holds the home page's band and two row wrappers, each with a loop whose query finds
// nothing and the same when_empty block as the home page's loop. It is published only for the check, then set
// back to draft (and left out of the export list, which only lists published pages).
//   LIBRARY_SSH=<user@host> node check-empty.mjs [--keep]
// The server-side render (wp eval) can't be used for this: it drops every element that has a display condition.
import { spawnSync } from 'node:child_process';
import { run, made, save, TARGET, WP_URL } from './lib.mjs';

const php = (code) => {
  const r = spawnSync('ssh', ['-o', 'BatchMode=yes', TARGET, `cd public_html && wp --url=${WP_URL} eval-file -`], { input: `<?php\n${code}`, encoding: 'utf8' });
  if (r.status !== 0) throw new Error(r.stderr || r.stdout);
  return r.stdout;
};
const BPS = ['breakpoint_base', 'breakpoint_tablet_landscape', 'breakpoint_tablet_portrait', 'breakpoint_phone_landscape', 'breakpoint_phone_portrait'];
const zero = { number: 0, unit: 'px', style: '0px' };
const pad = Object.fromEntries(BPS.map((b) => [b, { top: zero, right: zero, bottom: zero, left: zero }]));
const f7 = made.fix7;
const c = (made.checkEmpty ??= {});

if (!c.page) { c.page = run('breakdance/create-post', { post_type: 'page', title: 'فحص الحالات الفاضية (مؤقت)', status: 'draft' }).post_id; save(); }
if (!c.section) {
  c.section = run('breakdance/edit-post', { post_id: c.page, operations: [{ op: 'insert', payload: { element_type: 'EssentialElements\\Section', parent_id: 1,
    properties: { design: { size: { width: { breakpoint_base: 'full' } }, spacing: { padding: pad } }, meta: { classes: ['store-scheme-default'] } } } }] }).results[0].element_id;
  save();
}
if (!c.html) {
  run('breakdance/html-to-page', { post_id: c.page, parent_id: c.section, collection: 'raseen', html: `<div class="glowplylib-band"><div class="glowplylib-wrap"></div></div>
<div class="glowplylib-wrap glowplylib-sec"><div class="glowplylib-sec-head"><h2 class="glowplylib-sec-title">وصل حديثاً</h2></div></div>
<div class="glowplylib-wrap glowplylib-sec"><div class="glowplylib-sec-head"><h2 class="glowplylib-sec-title">الأفضل من رصين</h2></div></div>` });
  c.html = true; save();
}
if (!c.loops) {
  // The three wrappers are the Section's children, in order: band (its inner wrap is the slot), new row, best row.
  const ids = JSON.parse(php(`
    $t = json_decode(json_decode(get_post_meta(${c.page}, '_breakdance_data', true), true)['tree_json_string'], true);
    $f = function ($n) use (&$f) { if (($n['id'] ?? 0) === ${c.section}) return $n; foreach ($n['children'] ?? [] as $x) { $r = $f($x); if ($r) return $r; } return null; };
    $s = $f($t['root']); $k = $s['children'];
    echo wp_json_encode([$k[0]['children'][0]['id'], $k[1]['id'], $k[2]['id']]);`));
  const none = "return [ 'post_type' => 'product', 'post__in' => [ 0 ] ];";
  const ops = [
    { op: 'insert', payload: { element_type: 'EssentialElements\\TermLoopBuilder', parent_id: ids[0], properties: { content: {
      query: { load_terms_by_query: true, taxonomy: 'product_cat', term_query: "return [ 'taxonomy' => 'product_cat', 'include' => [ 999999 ], 'hide_empty' => false ];" },
      repeated_block: { global_block: 49, advanced: { when_empty: f7.band.block } } } } } },
    { op: 'insert', payload: { element_type: 'EssentialElements\\PostsLoop', parent_id: ids[1], properties: { content: {
      query: { query: { active: 'php', php: none } }, repeated_block: { global_block: 53, advanced: { when_empty: f7.newRow.block } } } } } },
    { op: 'insert', payload: { element_type: 'EssentialElements\\PostsLoop', parent_id: ids[2], properties: { content: {
      query: { query: { active: 'php', php: none } }, repeated_block: { global_block: 58, advanced: { when_empty: f7.bestRow.block } } } } } },
  ];
  run('breakdance/edit-post', { post_id: c.page, operations: ops });
  c.loops = true; save();
}
// Publish for the check, fetch logged out, then back to draft.
php(`wp_update_post(['ID' => ${c.page}, 'post_status' => 'publish']);`);
const url = JSON.parse(php(`echo wp_json_encode(get_permalink(${c.page}));`));
const html = await (await fetch(url, { headers: { 'cache-control': 'no-cache' } })).text();
const count = (s) => html.split(s).length - 1;
console.log(url);
for (const k of ['glowplylib-hide-band', 'glowplylib-hide-sec', 'لا توجد منتجات بعد', 'فور إضافتها', 'منتجاتك ستظهر هنا', 'أضف أول منتج', 'هذا القسم فارغ', 'شريط الأقسام فارغ', 'No posts', 'No results'])
  console.log(k.padEnd(24), count(k));
c.url = url; save();
if (!process.argv.includes('--keep')) { php(`wp_update_post(['ID' => ${c.page}, 'post_status' => 'draft']);`); console.log('back to draft'); }
