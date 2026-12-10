// Writes the html-to-page fragments (parts/*.html) for the RASEEN library build, from the owner's file
// (mockup v1, private/02-mens-fashion-RASEEN.html). Differences from the file's markup, all mechanical:
// - classes carry the library's css prefix (glowplylib-); scheme classes don't;
// - every link is a real one on the library subsite (a store import rewrites the address): CTAs to the shop,
//   "track your order" to the account's orders, help to the account (assumed: there is no help page);
// - the logo, the menus, search, mini cart and the newsletter form are slots or markers, filled with edit-post
//   (SiteLogo, Menu elements, the builder's search and mini cart, a Breakdance form);
// - the category band is a terms loop, the product rows are product loops with one hand-made card (owner
//   override 4); per-item values are bound: name, description, photo, link text (term field glowply_band_cta),
//   price, tag and colour count (product fields glowply_card_tag, glowply_card_colors);
// - the hero's corners sit in one padded grid layer, the card's tag and heart in one flex row (no inset-inline);
// - the file's <svg><use> icons are inline <svg>s with the symbol's paths.
//   node make-parts.mjs
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const out = join(here, 'parts');
mkdirSync(out, { recursive: true });

const B = 'https://glowplylibrary.com/raseen/';
const UP = `${B}wp-content/uploads/sites/155/2026/12/`;
const svg = (cls, paths, w = 1.5) => `<svg class="glowplylib-${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const I = {
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
  heart: '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
  arrow: '<path d="M19 12H5m6-6-6 6 6 6"/>',
  truck: '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.7"/><circle cx="17" cy="18" r="1.7"/>',
  ret: '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v4h4"/>',
  shield: '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path d="m9 12 2 2 4-4"/>',
  card: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/>',
};

const card = (name) => `
    <article class="glowplylib-pc">
      <div class="glowplylib-pc-img">
        <a class="glowplylib-pc-media" bd-href="post_permalink"><img class="glowplylib-pc-photo" bd-src="product_image" bd-alt="product_title"></a>
        <div class="glowplylib-pc-top">
          <span class="glowplylib-tag" bd-bind="post_custom_field" bd-params='{"key":"glowply_card_tag"}'></span>
          <button class="glowplylib-pc-wish" type="button" aria-label="أضف للمفضلة">${svg('ic', I.heart)}</button>
        </div>
        <div class="glowplylib-pc-add" bd-woo="add-to-cart"></div>
      </div>
      <h3 class="glowplylib-pc-title"><a class="glowplylib-pc-title-link" bd-href="post_permalink" bd-bind="product_title"></a></h3>
      <div class="glowplylib-pc-meta"><span class="glowplylib-pc-price" bd-bind="product_price"></span><span bd-bind="post_custom_field" bd-params='{"key":"glowply_card_colors"}'></span></div>
    </article>`;

const row = (title, more, query, name) => `<div class="glowplylib-wrap glowplylib-sec">
  <div class="glowplylib-sec-head"><h2 class="glowplylib-sec-title">${title}</h2><a class="glowplylib-ulink" href="${more}">عرض الكل</a></div>
  <div class="glowplylib-grid4" bd-loop="products" ${query} bd-loop-name="${name}">${card()}
  </div>
</div>`;

const parts = {
  header: `<header class="glowplylib-hdr store-scheme-default">
  <div class="glowplylib-topbar store-scheme-inverse">
    <div class="glowplylib-wrap glowplylib-topbar-in">
      <span>شحن مجاني للطلبات فوق 1,500 ج.م</span>
      <nav class="glowplylib-topbar-nav" aria-label="روابط سريعة"><a class="glowplylib-topbar-link" href="${B}my-account/orders/">تتبّع طلبك</a><a class="glowplylib-topbar-link" href="${B}my-account/">المساعدة</a></nav>
    </div>
  </div>
  <div class="glowplylib-hdr-bar">
    <div class="glowplylib-wrap glowplylib-hdr-in">
      <div class="glowplylib-nav"></div>
      <div class="glowplylib-logo"></div>
      <div class="glowplylib-actions">
        <div class="glowplylib-act glowplylib-act-search"><div class="glowplylib-act-tool" bd-woo="search"></div><span class="glowplylib-hide-m">بحث</span></div>
        <a class="glowplylib-act glowplylib-hide-m" href="${B}my-account/">${svg('ic', I.user)}<span>دخول</span></a>
        <div class="glowplylib-act glowplylib-act-cart"><div class="glowplylib-act-tool" bd-woo="mini-cart"></div><span class="glowplylib-hide-m">السلة</span></div>
      </div>
    </div>
  </div>
</header>`,

  'sec-1-hero': `<div class="glowplylib-hero">
  <div class="glowplylib-hero-word" aria-hidden="true">RASEEN</div>
  <div class="glowplylib-hero-photo-row">
    <div class="glowplylib-hero-photo"><img class="glowplylib-hero-img" src="${UP}raseen-hero-model.webp" width="825" height="1100" alt="موديل يرتدي معطفاً طويلاً وكاب"></div>
  </div>
  <div class="glowplylib-hero-layer">
    <p class="glowplylib-hero-kicker">أزياء<br>تتحرّك<br>معك.<span class="glowplylib-hero-line"></span></p>
    <div class="glowplylib-hero-cta"><a class="glowplylib-btn" href="${B}shop/">تسوّق الآن</a><a class="glowplylib-ulink" href="${B}shop/?orderby=date">اكتشف الجديد</a></div>
    <p class="glowplylib-hero-tag">تشكيلة<br>جديدة<br>2026<span class="glowplylib-hero-line"></span></p>
  </div>
  <h1 class="glowplylib-sr">رصين — أزياء رجالية</h1>
</div>`,

  'sec-2-band': `<div class="glowplylib-band">
  <div class="glowplylib-wrap glowplylib-band-grid" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="رصين: قسم في شريط الأقسام">
    <div class="glowplylib-bcat">
      <div class="glowplylib-thumb"><img class="glowplylib-thumb-img" bd-src="woocommerce_category_image" alt=""></div>
      <div class="glowplylib-bcat-body">
        <h3 class="glowplylib-bcat-name" bd-bind="term_name"></h3>
        <div class="glowplylib-bcat-text" bd-bind="term_description"></div>
        <a class="glowplylib-ulink glowplylib-bcat-link" bd-href="term_permalink"><span bd-bind="term_custom_field" bd-params='{"key":"glowply_band_cta","fallback":"تسوّق الآن"}'></span>${svg('ic', I.arrow)}</a>
      </div>
    </div>
  </div>
</div>`,

  'sec-3-new': row('وصل حديثاً', `${B}shop/?orderby=date`, 'bd-limit="4" bd-orderby="date" bd-order="DESC"', 'رصين: بطاقة منتج (وصل حديثاً)'),

  'sec-4-feature': `<div class="glowplylib-feature">
  <div class="glowplylib-feature-text">
    <span class="glowplylib-feature-kick">موسم جديد</span>
    <h2 class="glowplylib-feature-title">روح<br>جديدة</h2>
    <p class="glowplylib-feature-p">كل ما تحتاجه لإطلالة الموسم، من القطع الأساسية حتى الجواكت.</p>
    <div><a class="glowplylib-btn" href="${B}shop/">اكتشف التشكيلة</a></div>
  </div>
  <div class="glowplylib-feature-media"><img class="glowplylib-feature-img" src="${UP}raseen-feature-portrait.webp" width="825" height="1100" alt="بورتريه أبيض وأسود لموديل بجاكيت أسود"></div>
</div>`,

  'sec-5-best': row('الأفضل من رصين', `${B}shop/`, 'bd-limit="4" bd-orderby="date" bd-order="DESC" bd-featured="true"', 'رصين: بطاقة منتج (الأفضل من رصين)'),

  footer: `<div class="glowplylib-foot-top store-scheme-default">
  <div class="glowplylib-services">
    <div class="glowplylib-wrap glowplylib-services-grid">
      <div class="glowplylib-svc">${svg('svc-ic', I.truck, 1.3)}<div><strong class="glowplylib-svc-title">توصيل سريع</strong><span class="glowplylib-svc-text">خلال 2–4 أيام عمل</span></div></div>
      <div class="glowplylib-svc">${svg('svc-ic', I.ret, 1.3)}<div><strong class="glowplylib-svc-title">استبدال سهل</strong><span class="glowplylib-svc-text">خلال 14 يوم</span></div></div>
      <div class="glowplylib-svc">${svg('svc-ic', I.shield, 1.3)}<div><strong class="glowplylib-svc-title">جودة مضمونة</strong><span class="glowplylib-svc-text">خامات مختارة بعناية</span></div></div>
      <div class="glowplylib-svc">${svg('svc-ic', I.card, 1.3)}<div><strong class="glowplylib-svc-title">دفع آمن</strong><span class="glowplylib-svc-text">عند الاستلام أو بالبطاقة</span></div></div>
    </div>
  </div>
</div>
<footer class="glowplylib-footer store-scheme-inverse">
  <div class="glowplylib-wrap">
    <div class="glowplylib-foot-grid">
      <div class="glowplylib-news">
        <h4 class="glowplylib-foot-word">RASEEN</h4>
        <p class="glowplylib-news-text">اشترك ليصلك جديدنا وعروضنا أولاً.</p>
        <div class="glowplylib-news-form"></div>
      </div>
      <div class="glowplylib-foot-col"><h4 class="glowplylib-foot-title">تسوّق</h4></div>
      <div class="glowplylib-foot-col"><h4 class="glowplylib-foot-title">روابط سريعة</h4></div>
    </div>
    <div class="glowplylib-legal"><span>© 2026 RASEEN. جميع الحقوق محفوظة.</span><span>الدفع عند الاستلام · بطاقات بنكية · محافظ إلكترونية</span></div>
  </div>
</footer>`,
};

for (const [name, html] of Object.entries(parts)) {
  writeFileSync(join(out, `${name}.html`), html + '\n');
  console.log(`${name}.html: ${Buffer.byteLength(html)} bytes`);
}
