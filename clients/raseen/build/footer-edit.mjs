// Footer 40, after html-to-page: the two link columns as Menu elements (rule 7; never a burger, as the file's
// lists) and the newsletter as a Breakdance form (the file's email field and «اشتراك» button; it stores the
// submissions on the site: assumed, the file's form went nowhere).
import { run, made, save } from './lib.mjs';
import { readFileSync } from 'node:fs';
if (made.footerEdit) { console.log('footer already edited'); process.exit(0); }
const sel = JSON.parse(readFileSync(new URL('./selectors.json', import.meta.url)));
const need = (n) => { if (!sel[n]) throw new Error(`selector ${n} missing`); return sel[n]; };
const B = 'https://glowplylibrary.com/raseen/';
const COL_SHOP = 128, COL_LINKS = 130, SLOT_FORM = 125;
const menu = (parent, name) => ({ op: 'insert', payload: { element_type: 'EssentialElements\\MenuBuilder', parent_id: parent,
  properties: { design: { mobile_menu: { show_at: 'never' } }, meta: { classes: [need('glowplylib-foot-menu')], friendlyName: name } } } });
const r = run('breakdance/edit-post', { post_id: made.footer, operations: [
  menu(COL_SHOP, 'قائمة تسوّق'), menu(COL_LINKS, 'قائمة روابط سريعة'),
  { op: 'insert', payload: { element_type: 'EssentialElements\\FormBuilder', parent_id: SLOT_FORM,
    properties: { meta: { friendlyName: 'نموذج الاشتراك' } } } },
] });
const [shopMenu, linksMenu, form] = r.results.map((o) => o.element_id);
const link = (parent, text, url) => ({ op: 'insert', payload: { element_type: 'EssentialElements\\MenuLink', parent_id: parent,
  properties: { content: { content: { text, link: { type: 'url', url } } } } } });
run('breakdance/edit-post', { post_id: made.footer, operations: [
  link(shopMenu, 'قمصان', `${B}product-category/shirts/`), link(shopMenu, 'بدل', `${B}product-category/suits-blazers/`),
  link(shopMenu, 'بناطيل', `${B}product-category/trousers/`), link(shopMenu, 'الأساسيات', `${B}product-category/basics/`),
  link(linksMenu, 'الرئيسية', B), link(linksMenu, 'المتجر', `${B}shop/`), link(linksMenu, 'السلة', `${B}cart/`),
  link(linksMenu, 'إتمام الطلب', `${B}checkout/`),
] });
run('breakdance/set-element-form', { post_id: made.footer, element_id: form, form: {
  form_name: 'رصين: الاشتراك في الجديد',
  fields: [{ type: 'email', label: 'بريدك الإلكتروني', advanced: { id: 'email', required: true, placeholder: 'بريدك الإلكتروني' } }],
  submit_text: 'اشتراك', success_message: 'تم الاشتراك. شكراً لك.', error_message: 'تعذّر الاشتراك، حاول مرة أخرى.' },
  actions: { actions: ['store_submission'], store_submission: { submission_title: 'اشتراك: {email}' } } });
made.footerEdit = { shopMenu, linksMenu, form, at: new Date().toISOString() }; save();
console.log(made.footerEdit);
