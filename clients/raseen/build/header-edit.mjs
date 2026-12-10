// Header 35, after html-to-page: the logo (SiteLogo), the category menu (Menu element, rule 7; burger at
// tablet portrait, as the file's menu button at 980px), the search (modal, icon toggle, autocomplete off)
// and the mini cart (template settings, except the count, which shows at 0 as in the file: override).
// Slots and element ids come from the tree printed after html-to-page.
import { run, made, save } from './lib.mjs';
import { readFileSync } from 'node:fs';
if (made.headerEdit) { console.log('header already edited'); process.exit(0); }
const sel = JSON.parse(readFileSync(new URL('./selectors.json', import.meta.url)));
const need = (n) => { if (!sel[n]) throw new Error(`selector ${n} missing`); return sel[n]; };
const svg = (paths) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const icon = (name, paths) => ({ id: 0, slug: 'custom', name, iconSetSlug: 'custom', svgCode: svg(paths) });
const px = (n) => ({ number: n, unit: 'px', style: `${n}px` });
const B = 'https://glowplylibrary.com/raseen/';
const cats = [['قمصان', 'shirts'], ['بدل', 'suits-blazers'], ['بناطيل', 'trousers'], ['الأساسيات', 'basics']];

const SLOT_NAV = 106, SLOT_LOGO = 107, SEARCH = 108, CART = 114;
const ops = [
  { op: 'insert', payload: { element_type: 'GlowplyElements\\SiteLogo', parent_id: SLOT_LOGO,
    properties: { meta: { classes: [need('glowplylib-site-logo')], friendlyName: 'الشعار' } } } },
  { op: 'insert', payload: { element_type: 'EssentialElements\\MenuBuilder', parent_id: SLOT_NAV,
    properties: { design: { mobile_menu: { show_at: 'breakpoint_tablet_portrait', mode: 'offcanvas', offcanvas_position: 'right' } },
      meta: { classes: [need('glowplylib-nav-menu')], friendlyName: 'قائمة الأقسام' } } } },
  { op: 'update', payload: { element_id: SEARCH, properties: {
    content: { content: { icon: icon('search', '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>'), autocomplete: { enabled: false } } },
    design: { form: { mode: 'modal', toggle_style: 'icon' }, toggle: { icon_size: { breakpoint_base: px(20) } } } } } },
  { op: 'update', payload: { element_id: CART, properties: {
    content: { content: { link: { hide_count: false, hide_count_when_empty: false, hide_subtotal: true },
      cart: { primary_button: 'checkout', open_cart_on_add: true, continue_shopping_link: 'shop' } } },
    design: { cart: { style: 'sidebar', sidebar_position: 'right', full_screen_at: 'breakpoint_phone_landscape' },
      link: { icon: { icon: icon('bag', '<path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'), size: px(20) } } } } } },
];
const r = run('breakdance/edit-post', { post_id: made.header, operations: ops });
console.log(JSON.stringify(r).slice(0, 1500));
// The menu's links go under the menu just made.
const menuId = (r.results || r.operations || []).map((o) => o.element_id ?? o.id).filter(Boolean)[1] ?? r.inserted_element_ids?.[1];
if (!menuId) throw new Error('menu id not found in the result');
const links = cats.map(([text, slug]) => ({ op: 'insert', payload: { element_type: 'EssentialElements\\MenuLink', parent_id: menuId,
  properties: { content: { content: { text, link: { type: 'url', url: `${B}product-category/${slug}/` } } } } } }));
const r2 = run('breakdance/edit-post', { post_id: made.header, operations: links });
console.log(JSON.stringify(r2).slice(0, 600));
made.headerEdit = { menu: menuId, at: new Date().toISOString() }; save();
