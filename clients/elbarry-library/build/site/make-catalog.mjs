// Reads the client's books and categories from their store's public Store API (no login, read-only) and
// writes catalog.json for catalog.php: the same names, prices, sale prices, SKU, stock, description,
// cover URL and category, oldest book first. catalog.json stays off git (it is the client's own copy).
//   node make-catalog.mjs <out.json>
import { writeFileSync } from 'node:fs';

const STORE = 'https://elbarry-library.myglowply.com';
const out = process.argv[2];
if (!out) { console.error('usage: node make-catalog.mjs <out.json>'); process.exit(2); }
const get = async (path) => {
  const r = await fetch(STORE + path);
  if (!r.ok) throw new Error(`${path}: ${r.status}`);
  return r.json();
};
const products = await get('/wp-json/wc/store/v1/products?per_page=100&orderby=date&order=asc');
const cats = await get('/wp-json/wc/store/v1/products/categories?per_page=100');

// The category drawings from the approved mockup (content/art), one per category.
const art = { 'أدب مترجم': 'elbarry-category-books.png', 'علم نفس': 'elbarry-category-psychology.png' };
const money = (v, minor) => String(Number(v) / 10 ** minor);
const catalog = {
  source: STORE,
  read_at: new Date().toISOString(),
  categories: cats
    .filter((c) => c.count > 0)
    .sort((a, b) => b.count - a.count)
    .map((c, i) => {
      if (!art[c.name]) throw new Error(`No drawing for category «${c.name}»`);
      return { name: c.name, order: i, image: art[c.name] };
    }),
  products: products.map((p) => {
    const pr = p.prices;
    const stock = /(\d+)/.exec(p.stock_availability?.text || '');
    if (p.type !== 'simple') throw new Error(`${p.name}: type ${p.type} is not handled`);
    return {
      store_id: p.id,
      name: p.name,
      regular_price: money(pr.regular_price, pr.currency_minor_unit),
      sale_price: pr.sale_price !== pr.regular_price ? money(pr.sale_price, pr.currency_minor_unit) : '',
      sku: p.sku || '',
      in_stock: p.is_in_stock,
      stock_quantity: stock ? Number(stock[1]) : null,
      short_description: p.short_description || '',
      description: p.description || '',
      images: p.images.map((i) => i.src),
      categories: p.categories.map((c) => c.name),
    };
  }),
};
writeFileSync(out, JSON.stringify(catalog, null, 1));
console.log(`${out}: ${catalog.categories.length} categories, ${catalog.products.length} books`);
for (const p of catalog.products) console.log(` ${p.store_id} ${p.name} | ${p.regular_price} → ${p.sale_price || '-'} | ${p.categories.join(', ')} | stock ${p.stock_quantity ?? (p.in_stock ? 'in' : 'out')} | ${p.images.length} image(s)`);
