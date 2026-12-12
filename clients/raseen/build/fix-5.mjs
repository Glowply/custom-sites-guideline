// fix-5 (2026-12-12): the cart, checkout and account pages become builder pages, as template-guideline asks
// (ship-now/SHIP-NOW.md rule 9, BUILD-PROMPT "Shop parts"; the builder's "Glowply template rules", cart and checkout).
//
// Why: a store's Template Library import first deletes the store's own cart, checkout and my-account pages for
// good, then brings the template's. The library only exports pages that hold builder data. RASEEN's were plain
// WooCommerce pages (block cart, block checkout, the account shortcode), so its export list was the home page
// alone ([46]) and an importing store would be left with no cart, checkout or account page.
//
// Each page gets a root Section (store-scheme-default, full width, no padding), the shop template's own title
// markup (glowplylib-wrap / -sec / -sec-head / -sec-title), and WooCommerce's element in a slot under the title:
// Woopageshoppingcart, Woopagecheckout, Woopageaccount. The page's WordPress content (the block markup) is emptied.
// The old content is backed up first, on the server (~/raseen-site/) and in shots/ (git-ignored).
//   LIBRARY_SSH=<user@host> node fix-5.mjs
import { spawnSync } from 'node:child_process';
import { writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { run, made, save, here, TARGET, WP_URL } from './lib.mjs';

const ssh = (cmd, input) => {
  const r = spawnSync('ssh', ['-o', 'BatchMode=yes', TARGET, `cd public_html && ${cmd}`], { input, encoding: 'utf8', maxBuffer: 64 << 20 });
  if (r.status !== 0) throw new Error(`${cmd}: ${r.stderr || r.stdout}`);
  return r.stdout;
};
const php = (code) => ssh(`wp --url=${WP_URL} eval-file -`, `<?php\n${code}`);

const PAGES = [
  ['cart', 'woocommerce_cart_page_id', 'السلة', 'EssentialElements\\Woopageshoppingcart'],
  ['checkout', 'woocommerce_checkout_page_id', 'إتمام الطلب', 'EssentialElements\\Woopagecheckout'],
  ['account', 'woocommerce_myaccount_page_id', 'حسابي', 'EssentialElements\\Woopageaccount'],
];
const BPS = ['breakpoint_base', 'breakpoint_tablet_landscape', 'breakpoint_tablet_portrait', 'breakpoint_phone_landscape', 'breakpoint_phone_portrait'];
const zero = { number: 0, unit: 'px', style: '0px' };
const pad = Object.fromEntries(BPS.map((b) => [b, { top: zero, right: zero, bottom: zero, left: zero }]));

made.fix5 ??= {};
const state = made.fix5;

// 1. Read the three pages and back up their content.
if (!state.backup) {
  const info = JSON.parse(php(`
    $o = [];
    foreach (['woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id'] as $k) {
      $id = (int) get_option($k);
      $o[$k] = ['id' => $id, 'slug' => get_post_field('post_name', $id), 'builder' => (bool) get_post_meta($id, '_breakdance_data', true), 'content' => get_post_field('post_content', $id)];
    }
    echo wp_json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);`));
  const stamp = new Date().toISOString().replace(/[:.]/g, '-');
  const file = `backup-woo-pages-${stamp}.json`;
  ssh(`cat > ~/raseen-site/${file}`, JSON.stringify(info, null, 1));
  mkdirSync(join(here, 'shots'), { recursive: true });
  writeFileSync(join(here, 'shots', file), JSON.stringify(info, null, 1));
  state.pages = Object.fromEntries(PAGES.map(([key, opt]) => [key, { id: info[opt].id, slug: info[opt].slug, builderBefore: info[opt].builder }]));
  state.backup = file; save();
  console.log('backup', file, JSON.stringify(state.pages));
}

for (const [key, , title, element] of PAGES) {
  const p = state.pages[key];
  if (p.builderBefore) { console.log(key, 'already a builder page, left alone'); continue; }
  if (!p.section) {
    p.section = run('breakdance/edit-post', { post_id: p.id, operations: [{ op: 'insert', payload: { element_type: 'EssentialElements\\Section', parent_id: 1,
      properties: { design: { size: { width: { breakpoint_base: 'full' } }, spacing: { padding: pad } }, meta: { classes: ['store-scheme-default'], friendlyName: title } } } }] }).results[0].element_id;
    save();
  }
  if (!p.html) {
    const h = run('breakdance/html-to-page', { post_id: p.id, parent_id: p.section, collection: 'raseen',
      html: `<div class="glowplylib-wrap glowplylib-sec glowplylib-woo-page">\n  <div class="glowplylib-sec-head"><h1 class="glowplylib-sec-title">${title}</h1></div>\n  <div class="glowplylib-woo-slot"></div>\n</div>` });
    p.html = true; p.htmlWarnings = h.warnings || []; save();
  }
  if (!p.element) {
    // The slot is the wrap's last child: read the saved tree rather than guess.
    const slot = Number(php(`
      $t = json_decode(json_decode(get_post_meta(${p.id}, '_breakdance_data', true), true)['tree_json_string'], true);
      $find = function ($n) use (&$find) { if (($n['id'] ?? null) === ${p.section}) return $n; foreach ($n['children'] ?? [] as $c) { $r = $find($c); if ($r) return $r; } return null; };
      $sec = $find($t['root']); $wrap = end($sec['children']); $last = end($wrap['children']);
      echo $last['id'];`).trim());
    if (!slot) throw new Error(`${key}: slot not found`);
    p.slot = slot;
    p.element = run('breakdance/edit-post', { post_id: p.id, operations: [{ op: 'insert', payload: { element_type: element, parent_id: slot } }] }).results[0].element_id;
    save();
  }
  if (!p.emptied) {
    ssh(`wp --url=${WP_URL} post update ${p.id} --post_content=''`);
    p.emptied = true; save();
  }
  console.log(key, JSON.stringify(p));
}
state.at = new Date().toISOString(); save();
