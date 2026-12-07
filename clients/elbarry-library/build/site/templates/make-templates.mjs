// Builds the shop/category and book-page templates on the El Barry library subsite, the way 7S and Huda
// ship theirs: templates.css as class selectors, then one template each with its markup.
//   node make-templates.mjs <user@host>    (runs tools/ssh-ability.sh with WP_URL set to the subsite)
// Run once: a second run would add a second pair of templates.
import { spawnSync } from 'node:child_process';
import { readFileSync, writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const fwd = (p) => p.split('\\').join('/');   // sh reads the paths: forward slashes
const tool = fwd(join(here, '../../../../../tools/ssh-ability.sh'));
const target = process.argv[2];
if (!target) { console.error('usage: node make-templates.mjs <user@host>'); process.exit(2); }
const WP_URL = 'https://glowplylibrary.com/elbarry-library/';
const tmp = mkdtempSync(join(tmpdir(), 'elbarry-tpl-'));
let n = 0;
const run = (ability, params) => {
  const f = join(tmp, `p${++n}.json`);
  writeFileSync(f, JSON.stringify(params));
  const r = spawnSync('sh', [tool, target, ability, fwd(f)], { env: { ...process.env, WP_URL }, encoding: 'utf8', maxBuffer: 64 << 20 });
  if (r.status !== 0) throw new Error(`${ability}: ${r.stderr}`);
  const out = JSON.parse(r.stdout);
  if (out.error) throw new Error(`${ability}: ${JSON.stringify(out)}`);
  return out;
};
const read = (f) => readFileSync(join(here, f), 'utf8');

const conds = run('breakdance/get-template-conditions', { post_type: 'breakdance_template' });
const types = JSON.stringify(conds);
for (const t of ['all-product-archives', 'product']) if (!types.includes(`"${t}"`)) throw new Error(`No template type ${t} here`);

const css = run('breakdance/insert-stylesheet', { stylesheet: read('templates.css'), collection: 'elbarry-library' });
console.log('stylesheet:', (css.created || []).length, 'selectors created', css.warnings?.length ? css.warnings : '');

const made = {};
for (const [key, title, type, priority, file] of [
  ['shop', 'مكتبة البري — المتجر وكل الأقسام', 'all-product-archives', 10, 'shop.html'],
  ['product', 'مكتبة البري — صفحة الكتاب', 'product', 20, 'product.html'],
]) {
  const t = run('breakdance/create-template', { title, template_type: type, rule_groups: [], priority });
  const id = t.post_id ?? t.id ?? t.post?.ID;
  if (!id) throw new Error(`create-template ${key}: ${JSON.stringify(t)}`);
  const h = run('breakdance/html-to-page', { post_id: id, html: read(file), collection: 'elbarry-library' });
  made[key] = id;
  console.log(`${key}: template ${id}`, h.warnings?.length ? JSON.stringify(h.warnings) : 'no warnings');
}
writeFileSync(join(here, 'made.json'), JSON.stringify(made, null, 1) + '\n');
