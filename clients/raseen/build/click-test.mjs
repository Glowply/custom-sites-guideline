// Clicks through the RASEEN library site like a logged-out visitor, with real mouse events in headless Chrome.
//   node click-test.mjs [base url] [--width=1440] [--links-only] [--flows-only] [--no-submit]
// On a client's store, pass --no-submit: the newsletter test then only checks that an empty email is refused,
// and sends nothing. Every run puts products in a visitor cart and empties it again; it never places an order.
// 1. Links: on each page, every visible link is clicked (header and footer only on the home page), and the page
//    it opens is checked: not a 404, not WooCommerce's "coming soon" page, the design is there, and the page has
//    what its kind needs (a product page an add-to-cart button, a category or the shop at least one product…).
// 2. Flows: add to cart from a card and from a product page, the mini cart, the cart page, the checkout form,
//    search, sorting, product tabs, the newsletter form and (below 1024px) the burger menu.
// Prints one line per check and exits 1 if any failed. Places no order.
import { spawn } from 'node:child_process';
import { mkdtempSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const args = process.argv.slice(2);
const BASE = (args.find((a) => /^https?:/.test(a)) || 'https://glowplylibrary.com/raseen/').replace(/\/?$/, '/');
const WIDTH = Number((args.find((a) => a.startsWith('--width=')) || '--width=1440').split('=')[1]);
const MOBILE = WIDTH < 768;
const doLinks = !args.includes('--flows-only');
const doFlows = !args.includes('--links-only');
const noSubmit = args.includes('--no-submit');

const CHROME = process.env.CHROME || [
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/usr/bin/google-chrome',
].find(existsSync);
if (!CHROME) { console.error('Chrome not found; set CHROME'); process.exit(2); }
const profile = mkdtempSync(join(tmpdir(), 'click-'));
const port = 9300 + Math.floor(Math.random() * 500);
const chrome = spawn(CHROME, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', '--disable-extensions', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let wsUrl;
for (let i = 0; i < 50 && !wsUrl; i++) {
  try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* not up yet */ }
  if (!wsUrl) await sleep(200);
}
if (!wsUrl) { console.error('Chrome did not start'); chrome.kill(); process.exit(1); }
const ws = new WebSocket(wsUrl);
await new Promise((r) => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map(); let events = [];
ws.addEventListener('message', (m) => {
  const msg = JSON.parse(m.data);
  if (msg.id && pending.has(msg.id)) { const { res, rej } = pending.get(msg.id); pending.delete(msg.id); msg.error ? rej(new Error(msg.error.message)) : res(msg.result); }
  else if (msg.method) events.push(msg.method);
});
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (expr) => {
  const r = await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
  if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
  return r.result.value;
};
await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable');
await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: MOBILE ? 844 : 900, deviceScaleFactor: 1, mobile: MOBILE });
if (MOBILE) await send('Emulation.setTouchEmulationEnabled', { enabled: false });

const waitLoad = async (ms = 15000) => {
  for (let t = 0; t < ms && !events.includes('Page.loadEventFired'); t += 100) await sleep(100);
  for (let t = 0; t < 10000; t += 200) { try { if (await ev(`document.readyState === 'complete' && !!document.body`)) break; } catch { /* navigating */ } await sleep(200); }
  await sleep(600);
};
const goto = async (url) => { events = []; await send('Page.navigate', { url }); await waitLoad(); };
const here = () => ev('location.href');

// The visible elements a visitor can click, as a JS expression that returns an array.
const VISIBLE = `(sel, root) => [...(root || document).querySelectorAll(sel)].filter((e) => {
  const r = e.getBoundingClientRect(); const cs = getComputedStyle(e);
  return r.width > 1 && r.height > 1 && cs.visibility !== 'hidden' && cs.display !== 'none' && !e.closest('[aria-hidden="true"], .screen-reader-text');
})`;
// Clicks the nth visible match with a real mouse (move, hover pause, press, release). Returns false if not found.
async function click(sel, nth = 0, { hover = 350 } = {}) {
  const box = await ev(`(() => { const el = (${VISIBLE})(${JSON.stringify(sel)})[${nth}]; if (!el) return null;
    el.scrollIntoView({ block: 'center', inline: 'center', behavior: 'instant' }); const r = el.getClientRects()[0] || el.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; })()`);
  if (!box) return false;
  await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: box.x, y: box.y });
  await sleep(hover);
  // The element may have moved with the hover; aim again.
  const box2 = await ev(`(() => { const el = (${VISIBLE})(${JSON.stringify(sel)})[${nth}]; if (!el) return null; const r = el.getClientRects()[0] || el.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; })()`) || box;
  events = [];
  await send('Input.dispatchMouseEvent', { type: 'mousePressed', x: box2.x, y: box2.y, button: 'left', clickCount: 1 });
  await send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: box2.x, y: box2.y, button: 'left', clickCount: 1 });
  return true;
}
const typeText = async (text) => { for (const ch of text) await send('Input.dispatchKeyEvent', { type: 'char', text: ch }); };
const pressEnter = async () => {
  events = [];
  await send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
  await send('Input.dispatchKeyEvent', { type: 'char', text: '\r' });
  await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
};

// What a landed page must have, by kind.
const PAGE_CHECK = `(() => {
  const b = document.body.className; const t = document.body.innerText;
  const kind = /single-product/.test(b) ? 'product' : /tax-product_cat|post-type-archive-product|search-results|search/.test(b) && /woocommerce/.test(b) ? 'list'
    : /woocommerce-cart/.test(b) ? 'cart' : /woocommerce-checkout/.test(b) ? 'checkout' : /woocommerce-account/.test(b) ? 'account'
    : /\\bhome\\b/.test(b) ? 'home' : /search/.test(b) ? 'search' : 'other';
  const vis = (s) => [...document.querySelectorAll(s)].filter((e) => { const r = e.getBoundingClientRect(); return r.width > 1 && r.height > 1 && getComputedStyle(e).visibility !== 'hidden'; }).length;
  const problems = [];
  if (/error404/.test(b) || /غير موجودة|لم يتم العثور على الصفحة/.test(document.title)) problems.push('404');
  if (t.includes('قيد العمل') || t.includes('تلوح في الأفق')) problems.push('coming-soon page');
  if (!document.querySelector('[class*="glowplylib-"]')) problems.push('no RASEEN design');
  const need = { product: ['.single_add_to_cart_button, .add_to_cart_button', 'add-to-cart button'], list: ['ul.products li.product', 'products'],
    cart: ['.woocommerce-cart-form, .cart-empty, .wc-empty-cart-message, .wc-block-cart, .wp-block-woocommerce-empty-cart-block', 'cart or empty-cart message'],
    checkout: ['#billing_first_name, form.checkout, .wc-block-checkout', 'checkout form'], account: ['form.woocommerce-form-login, .woocommerce-MyAccount-navigation, form.woocommerce-ResetPassword', 'login form, account menu or password form'],
    home: ['.glowplylib-hero, [class*="glowplylib-hero"]', 'hero'] }[kind];
  let count = null;
  if (need) { count = vis(need[0]); if (!count) problems.push('no ' + need[1]); }
  if (kind === 'home') { // after an import: each product row and the category band must have something in it
    document.querySelectorAll('.glowplylib-grid4').forEach((g, i) => { if (!g.querySelector('.glowplylib-pc')) problems.push('product row ' + (i + 1) + ' is empty'); });
    if (document.querySelector('.glowplylib-band') && !document.querySelector('.glowplylib-band .glowplylib-bcat')) problems.push('category band is empty (no category with a photo)');
  }
  return { kind, count, problems, title: document.title.replace(/ – .*$/, '').slice(0, 40) };
})()`;

const results = [];
const record = (name, ok, detail = '') => { results.push({ name, ok, detail }); console.log(`${ok ? 'ok  ' : 'FAIL'}  ${name}${detail ? '  — ' + detail : ''}`); };
const short = (u) => decodeURIComponent(u).replace(BASE, '/').slice(0, 60);

// ---------- 1. Links ----------
const LINKS = `(includeChrome) => (${VISIBLE})('a[href]').filter((a) => {
  const h = a.getAttribute('href'); if (!h || h.startsWith('#') || /add-to-cart=|wp-admin|logout|javascript:/.test(h)) return false;
  if (a.closest('.bde-mini-cart-offcanvas, .bde-search-form-v2__modal, .breakdance-menu-list .breakdance-menu-list')) return false;
  if (a.matches('.bde-mini-cart-toggle, .bde-swiper__slide')) return false; // they open the mini cart and the photo viewer: checked under Flows
  if (!includeChrome && a.closest('[class*="-35-"], [class*="-40-"]')) return false; // header (35) and footer (40)
  return true;
}).map((a) => ({ href: a.href, text: (a.innerText || a.getAttribute('aria-label') || a.querySelector('img')?.alt || '').trim().replace(/\\s+/g, ' ').slice(0, 30),
  cls: [...a.classList].find((c) => c.startsWith('glowplylib-')) || [...a.classList].slice(0, 2).join('.') }))`;

async function crawl(pageUrl, includeChrome) {
  await goto(pageUrl);
  const list = await ev(`(${LINKS})(${includeChrome})`);
  // One click per distinct (class, href) pair, so 8 cards don't make 8 identical checks per kind of link.
  const seen = new Set(); const todo = [];
  list.forEach((l, i) => { const k = l.cls + '|' + l.href; if (!seen.has(k)) { seen.add(k); todo.push({ ...l, i }); } });
  for (const l of todo) {
    await goto(pageUrl);
    // Re-find this link by index in the same filtered list and click it.
    const box = await ev(`(() => { const all = (${VISIBLE})('a[href]'); const want = ${JSON.stringify(l.href)};
      const cls = ${JSON.stringify(l.cls)}; const el = all.filter((a) => a.href === want && (a.classList.contains(cls) || [...a.classList].slice(0, 2).join('.') === cls))[0] || all.filter((a) => a.href === want)[0]; if (!el) return null; el.scrollIntoView({ block: 'center', behavior: 'instant' });
      const r = el.getClientRects()[0] || el.getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; })()`);
    const name = `${short(pageUrl)} → «${l.text || l.cls}» (${l.cls})`;
    if (!box) { record(name, false, 'link not found again'); continue; }
    await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: box.x, y: box.y }); await sleep(300);
    const hit = await ev(`(() => { const h = document.elementFromPoint(${box.x}, ${box.y}); const a = h && h.closest('a'); return a ? a.href : (h ? h.tagName + '.' + h.className : null); })()`);
    events = [];
    await send('Input.dispatchMouseEvent', { type: 'mousePressed', x: box.x, y: box.y, button: 'left', clickCount: 1 });
    await send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: box.x, y: box.y, button: 'left', clickCount: 1 });
    await waitLoad(8000);
    const now = await here();
    if (hit !== l.href) { record(name, false, `the click lands on ${String(hit).slice(0, 70)}`); continue; }
    if (now === pageUrl && l.href !== pageUrl && !l.href.includes('#')) { record(name, false, 'nothing happened'); continue; }
    const p = await ev(PAGE_CHECK);
    record(name, p.problems.length === 0, `${short(now)} [${p.kind}${p.count != null ? ' ×' + p.count : ''}] ${p.problems.join(', ')}`);
  }
}

if (doLinks) {
  await crawl(BASE, true);
  await goto(BASE + 'shop/');
  const firstProduct = await ev(`document.querySelector('ul.products li.product a.woocommerce-LoopProduct-link')?.href`);
  await crawl(BASE + 'shop/', false);
  await crawl(BASE + 'product-category/shirts/', false);
  if (firstProduct) await crawl(firstProduct, false);
  await crawl(BASE + 'my-account/', false);
}

// ---------- 2. Flows ----------
const counter = () => ev(`(document.querySelector('.bde-mini-cart-toggle__counter')?.textContent || '').trim()`);
const drawerOpen = () => ev(`!!document.querySelector('.bde-mini-cart-offcanvas--active')`);
async function flow(name, fn) {
  try { const d = await fn(); record(name, d === true || (d && d.ok !== false), typeof d === 'object' && d ? d.detail || '' : ''); }
  catch (e) { record(name, false, e.message.slice(0, 120)); }
}

if (doFlows) {
  await flow('Home: card «إضافة إلى السلة» adds to the cart and opens the mini cart', async () => {
    await goto(BASE);
    if (!(await click('.glowplylib-pc-add a.add_to_cart_button', 0))) return { ok: false, detail: 'button not found' };
    for (let t = 0; t < 60 && (await counter()) !== '1'; t++) await sleep(200);
    await sleep(800);
    const c = await counter(); const open = await drawerOpen();
    const items = await ev(`document.querySelectorAll('.bde-mini-cart-offcanvas .woocommerce-mini-cart-item').length`);
    return { ok: c === '1' && open && items === 1, detail: `count ${c}, drawer ${open ? 'open' : 'closed'}, items in drawer ${items}` };
  });
  await flow('Mini cart: close button closes it', async () => {
    const ok = await click('.bde-mini-cart-offcanvas--active .bde-mini-cart-offcanvas__close-button', 0, { hover: 100 });
    await sleep(800);
    return { ok: ok && !(await drawerOpen()), detail: ok ? '' : 'close button not found' };
  });
  await flow('Header cart toggle opens the mini cart', async () => {
    await click('.bde-mini-cart-toggle', 0); await sleep(900);
    return { ok: await drawerOpen() };
  });
  await flow('Mini cart «إتمام الطلب» opens the checkout form', async () => {
    const ok = await click('.bde-mini-cart-offcanvas--active a.checkout', 0, { hover: 100 });
    if (!ok) return { ok: false, detail: 'checkout button not found' };
    await waitLoad(); await sleep(2500); const p = await ev(PAGE_CHECK);
    const fields = await ev(`document.querySelectorAll('.wc-block-checkout input, form.checkout input').length`);
    const pay = await ev(`(document.querySelector('.wc-block-checkout__payment-method, #payment')?.innerText || '').replace(/\\s+/g, ' ').slice(0, 110)`);
    return { ok: p.kind === 'checkout' && !p.problems.length && fields > 3, detail: `${short(await here())} [${p.kind}] ${fields} fields ${p.problems.join(', ')} · payment: «${pay}»` };
  });
  await flow('Product page: + then «إضافة إلى السلة» adds 2', async () => {
    await goto(BASE + 'shop/');
    const url = await ev(`document.querySelector('ul.products li.product.instock a.woocommerce-LoopProduct-link')?.href`);
    await goto(url);
    const before = Number(await counter()) || 0;
    const plus = await click('.glowplylib-pdp-cta .bde-quantity-button--inc, .glowplylib-pdp-cta .quantity .plus', 0);
    await sleep(300);
    const q = await ev(`document.querySelector('.glowplylib-pdp-cta input.qty')?.value`);
    await click('.single_add_to_cart_button', 0); await waitLoad(); await sleep(1500);
    const msg = await ev(`(document.querySelector('.woocommerce-message')?.innerText || '').replace(/\\s+/g, ' ').slice(0, 70)`);
    const c = Number(await counter());
    return { ok: plus && q === '2' && c === before + 2, detail: `${short(url)}: + ${plus ? 'pressed' : 'missing'} → qty ${q}; header count ${before} → ${c}; message «${msg}»` };
  });
  await flow('Product page: «مراجعات» opens and shows the review form', async () => {
    await goto(await here()); // a fresh load: the add above opened the mini cart over the page
    const ok = await click('.glowplylib-pdp-tabs .bde-accordion__button', 0);
    await sleep(900);
    const shown = await ev(`(() => { const b = document.querySelector('.glowplylib-pdp-tabs .bde-accordion__button'); const p = document.querySelector('.glowplylib-pdp-tabs .bde-accordion__panel'); return b?.getAttribute('aria-expanded') === 'true' && p.getBoundingClientRect().height > 10; })()`);
    const trig = (await ev(`!!document.querySelector('.glowplylib-pdp-tabs .bde-review-modal-trigger')`)) ? await click('.glowplylib-pdp-tabs .bde-review-modal-trigger', 0) : true;
    await sleep(800);
    const form = await ev(`(() => { const f = document.querySelector('#commentform'); if (!f) return false; const r = f.getBoundingClientRect(); return r.height > 10 && getComputedStyle(f).visibility !== 'hidden'; })()`);
    const label = await ev(`(document.querySelector('.glowplylib-pdp-tabs .bde-review-modal-trigger, #reply-title')?.innerText || '').trim().slice(0, 30)`);
    return { ok: ok && shown && form, detail: `panel ${shown ? 'opens' : 'did not open'}; form title «${label}»${trig ? '' : ', review button missing'}; form ${form ? 'shows' : 'hidden'}` };
  });
  await flow('Cart page: + raises the quantity, then remove empties the cart', async () => {
    await goto(BASE + 'cart/'); await sleep(2500);
    const blocks = await ev(`!!document.querySelector('.wc-block-cart')`);
    const qSel = blocks ? '.wc-block-cart-items .wc-block-components-quantity-selector__input' : '.woocommerce-cart-form input.qty';
    const q0 = await ev(`document.querySelector('${qSel}')?.value`);
    if (q0 == null) return { ok: false, detail: 'no quantity box' };
    if (blocks) { await click('.wc-block-cart-items .wc-block-components-quantity-selector__button--plus', 0); }
    else { await ev(`(() => { const q = document.querySelector('${qSel}'); q.value = Number(q.value) + 1; q.dispatchEvent(new Event('change', { bubbles: true })); })()`); await click('button[name="update_cart"]', 0); }
    for (let t = 0; t < 40; t++) { await sleep(250); if (await ev(`document.querySelector('${qSel}')?.value === String(${Number(q0) + 1}) && !document.querySelector('.blockUI, .wc-block-components-loading-mask')`)) break; }
    await sleep(1500);
    const q1 = await ev(`document.querySelector('${qSel}')?.value`);
    const total = await ev(`(document.querySelector('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value, .order-total td')?.innerText || '').trim()`);
    const removeSel = blocks ? '.wc-block-cart-item__remove-link' : '.woocommerce-cart-form a.remove';
    for (let i = 0; i < 6 && (await ev(`!!document.querySelector('${removeSel}')`)); i++) { await click(removeSel, 0, { hover: 100 }); await sleep(2500); if (!blocks) await waitLoad(4000); }
    const empty = await ev(`!!document.querySelector('.wp-block-woocommerce-empty-cart-block, .cart-empty, .wc-empty-cart-message')`);
    const c = await counter();
    return { ok: Number(q1) === Number(q0) + 1 && empty, detail: `${blocks ? 'block cart' : 'classic cart'}: qty ${q0} → ${q1}, total ${total}; emptied: ${empty}; header count now «${c}»` };
  });
  await flow('Product page: the photo opens the full-screen viewer, and it closes', async () => {
    await goto(BASE + 'shop/');
    await goto(await ev(`document.querySelector('ul.products li.product a.woocommerce-LoopProduct-link')?.href`));
    const ok = await click('.glowplylib-pdp-gallery a.bde-swiper__slide', 0); await sleep(1200);
    const open = await ev(`!!document.querySelector('.lg-container.lg-show')`);
    await send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await sleep(900);
    const closed = await ev(`!document.querySelector('.lg-container.lg-show')`);
    return { ok: ok && open && closed, detail: `viewer ${open ? 'opens' : 'did not open'}, Esc ${closed ? 'closes it' : 'does not close it'}` };
  });
  await flow('Shop: sorting by price works', async () => {
    await goto(BASE + 'shop/');
    const ok = await ev(`(() => { const s = document.querySelector('select.orderby'); if (!s) return false; s.value = 'price'; s.dispatchEvent(new Event('change', { bubbles: true })); return true; })()`);
    if (!ok) return { ok: false, detail: 'no sort box' };
    events = []; await waitLoad();
    const prices = await ev(`[...document.querySelectorAll('ul.products li.product .price')].map((p) => Number(((p.querySelector('ins') || p).innerText.match(/[\\d,]+/) || ['0'])[0].replace(/,/g, '')))`);
    const sorted = prices.every((p, i) => i === 0 || p >= prices[i - 1]);
    return { ok: (await here()).includes('orderby=price') && sorted && prices.length > 0, detail: `${short(await here())} prices ${prices.join(' ')}` };
  });
  await flow('Search: icon opens the box, «قميص» + Enter lists products', async () => {
    await goto(BASE);
    if (!(await click('.bde-search-form-v2__toggle', 0))) return { ok: false, detail: 'search icon not found' };
    await sleep(700);
    await ev(`document.querySelector('.bde-search-form-v2__modal input[type=search], .bde-search-form-v2 input[name=s]')?.focus()`);
    await typeText('قميص'); await pressEnter(); await waitLoad();
    const p = await ev(PAGE_CHECK);
    const n = await ev(`document.querySelectorAll('ul.products li.product, article.post, .bde-post-loop article').length`);
    return { ok: n > 0 && !p.problems.filter((x) => x !== 'no products').length, detail: `${short(await here())} [${p.kind}] ${n} results ${p.problems.join(', ')}` };
  });
  await flow('Search: «بحث» label also opens the box', async () => {
    await goto(BASE);
    const ok = await click('.glowplylib-act-search', 0); await sleep(700);
    const open = await ev(`(() => { const m = document.querySelector('.bde-search-form-v2__modal'); if (!m) return false; const r = m.getBoundingClientRect(); const cs = getComputedStyle(m); return r.width > 10 && cs.visibility !== 'hidden' && cs.display !== 'none' && cs.opacity !== '0'; })()`);
    return { ok: ok && open, detail: ok ? '' : 'label not found' };
  });
  await flow('Footer newsletter: an empty email is refused, a valid one is accepted', async () => {
    await goto(BASE);
    await click('.breakdance-form-button', 0); await sleep(800);
    const refused = await ev(`(() => { const i = document.querySelector('.breakdance-form input[type=email]'); return i ? !i.checkValidity() : null; })()`);
    if (noSubmit) return { ok: refused === true, detail: `empty refused: ${refused}; nothing sent (--no-submit)` };
    await ev(`document.querySelector('.breakdance-form input[type=email]').scrollIntoView({ block: 'center' })`);
    await click('.breakdance-form input[type=email]', 0, { hover: 50 });
    await typeText('click-test@example.com');
    await click('.breakdance-form-button', 0);
    let msg = '';
    for (let t = 0; t < 40 && !msg; t++) { await sleep(250); msg = await ev(`(document.querySelector('.breakdance-form-message--success, .breakdance-form-message--error, .breakdance-form-message')?.innerText || '').trim()`); }
    const success = await ev(`!!document.querySelector('.breakdance-form-message--success')`);
    return { ok: refused === true && success, detail: `empty refused: ${refused}; after submit: «${msg.slice(0, 60)}»` };
  });
  await flow('Card heart button does something', async () => {
    await goto(BASE);
    const before = await ev(`document.querySelector('.glowplylib-pc-wish')?.outerHTML || ''`);
    const ok = await click('.glowplylib-pc-wish', 0); await sleep(600);
    const after = await ev(`document.querySelector('.glowplylib-pc-wish')?.outerHTML || ''`);
    const moved = (await here()) !== BASE;
    return { ok: ok && (moved || before !== after), detail: ok ? (moved || before !== after ? 'reacts' : 'no visible effect (no wishlist on Glowply stores)') : 'not found' };
  });
  if (WIDTH < 1024) {
    await flow('Phone: burger opens the menu, «قمصان» opens the category', async () => {
      await goto(BASE);
      if (!(await click('.glowplylib-nav-menu .breakdance-menu-toggle', 0))) return { ok: false, detail: 'burger not found' };
      await sleep(900);
      const open = await ev(`!!document.querySelector('.glowplylib-nav-menu .breakdance-responsive-menu--open')`);
      const ok = await click('.glowplylib-nav-menu .breakdance-menu-list a.breakdance-link, .glowplylib-nav-menu .breakdance-menu-list a', 0, { hover: 100 });
      await waitLoad(); const p = await ev(PAGE_CHECK);
      return { ok: open && ok && p.kind === 'list' && !p.problems.length, detail: `menu ${open ? 'opened' : 'did not open'} → ${short(await here())} [${p.kind}${p.count != null ? ' ×' + p.count : ''}] ${p.problems.join(', ')}` };
    });
  }
}

const failed = results.filter((r) => !r.ok);
console.log(`\n${WIDTH}px: ${results.length - failed.length} ok, ${failed.length} failed`);
ws.close(); chrome.kill(); await sleep(300); process.exit(failed.length ? 1 : 0);
