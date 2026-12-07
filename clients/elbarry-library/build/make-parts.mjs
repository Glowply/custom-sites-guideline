// Writes the html-to-page fragments (parts/*.html) for the library build, from the approved mockup v2
// (../mockups/build/home-sections.html). Differences from the mockup's markup, all mechanical:
// - classes carry the library's css prefix (glowplylib-); scheme classes don't;
// - every category list is a terms loop (bd-loop="terms") with ONE item, so static links (home, all books,
//   cart, account) sit beside the loop's <ul> instead of inside it;
// - text beside an icon is wrapped in a <span>; SiteLogo, search and mini cart are markers or empty slots
//   (SiteLogo goes in with edit-post afterwards);
// - the home link is no longer marked "current": the header shows on every page.
//   node make-parts.mjs
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const out = join(here, 'parts');
mkdirSync(out, { recursive: true });

const svg = (cls, paths, w = 2) => `<svg class="glowplylib-${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths}</svg>`;
const I = {
  home: '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
  tag: '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><path d="M7 7h.01"/>',
  book: '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
  next: '<path d="m15 18-6-6 6-6"/>',
  grid: '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
  cart: '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
  account: '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>',
};
const HERO = 'https://glowplylibrary.com/wp-content/uploads/2026/12/elbarry-hero-books-cart.png'; // attachment 360
const terms = (cls, name) => `class="glowplylib-${cls}" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="${name}"`;

const parts = {
  header: `<header class="glowplylib-hdr store-scheme-default">
  <div class="glowplylib-wrap glowplylib-hdr-top">
    <div class="glowplylib-hdr-logo"></div>
    <div class="glowplylib-hdr-actions">
      <div class="glowplylib-hdr-act">
        <div class="glowplylib-hdr-act-icon" bd-woo="search"></div>
        <span class="glowplylib-hdr-act-lbl">بحث</span>
      </div>
      <div class="glowplylib-hdr-act">
        <div class="glowplylib-hdr-act-icon" bd-woo="mini-cart"></div>
        <span class="glowplylib-hdr-act-lbl">المشتريات</span>
      </div>
      <a class="glowplylib-hdr-act" href="/my-account/">
        <span class="glowplylib-hdr-act-icon">${svg('icon', I.account, 2.6)}</span>
        <span class="glowplylib-hdr-act-lbl">حسابي</span>
      </a>
    </div>
  </div>
  <nav class="glowplylib-hdr-nav store-scheme-inverse" aria-label="القائمة الرئيسية">
    <div class="glowplylib-wrap glowplylib-hdr-nav-list">
      <a class="glowplylib-hdr-nav-link" href="/">${svg('icon', I.home)}<span>الرئيسية</span></a>
      <ul ${terms('hdr-nav-loop', 'مكتبة البري: قسم في شريط الهيدر')}>
        <li><a class="glowplylib-hdr-nav-link" bd-href="term_permalink">${svg('icon', I.tag)}<span bd-bind="term_name"></span></a></li>
      </ul>
      <a class="glowplylib-hdr-nav-link" href="/shop/">${svg('icon', I.book)}<span>كل الكتب</span></a>
    </div>
  </nav>
</header>`,

  'sec-1-hero': `<div class="glowplylib-sec">
  <div class="glowplylib-wrap glowplylib-hero-in">
    <div class="glowplylib-panel store-scheme-inverse">
      <div class="glowplylib-panel-in">
        <h2 class="glowplylib-panel-title">وصل حديثًا</h2>
        ${svg('panel-icon', I.book, 1.4)}
        <p class="glowplylib-panel-text">آخر الكتب اللي نزلت على المكتبة.</p>
        <a class="glowplylib-panel-btn" href="/shop/?orderby=date"><span>تصفّح الجديد</span>${svg('icon', I.next)}</a>
      </div>
    </div>
    <div class="glowplylib-hero-banner store-scheme-alt">
      <div class="glowplylib-hero-banner-in">
        <h1 class="glowplylib-hero-title">رحلتك مع القراءة تبدأ من هنا</h1>
        <p class="glowplylib-hero-sub">روايات مترجمة وكتب علم نفس!</p>
        <div class="glowplylib-hero-row">
          <img class="glowplylib-hero-art" src="${HERO}" width="220" height="132" alt="">
          <a class="glowplylib-hero-btn" href="/shop/">اضغط هنا</a>
        </div>
      </div>
    </div>
    <div class="glowplylib-panel glowplylib-panel-lines store-scheme-inverse">
      <div class="glowplylib-panel-in">
        <h2 class="glowplylib-panel-title">تصفّح الأقسام</h2>
        <div class="glowplylib-panel-links">
          <ul ${terms('panel-loop', 'مكتبة البري: قسم في الهيرو')}>
            <li><a class="glowplylib-panel-link" bd-href="term_permalink"><span bd-bind="term_name"></span>${svg('icon', I.next)}</a></li>
          </ul>
          <a class="glowplylib-panel-link" href="/shop/"><span>كل الكتب</span>${svg('icon', I.next)}</a>
        </div>
      </div>
    </div>
  </div>
</div>`,

  'sec-2-new': rail('أحدث الإصدارات', ''),

  'sec-3-cats': `<div class="glowplylib-sec">
  <div class="glowplylib-wrap">
    <div ${terms('cats', 'مكتبة البري: بانر قسم')}>
      <a class="glowplylib-cat" bd-href="term_permalink">
        <span class="glowplylib-cat-doodle" aria-hidden="true"></span>
        <span class="glowplylib-cat-in">
          <h3 class="glowplylib-cat-name" bd-bind="term_name"></h3>
          <img class="glowplylib-cat-art" bd-src="woocommerce_category_image">
        </span>
      </a>
    </div>
  </div>
</div>`,

  'sec-4-sale': rail('عروض مكتبة البري', ' glowplylib-deco-flip'),

  'sec-5-price': `<div class="glowplylib-sec">
  <div class="glowplylib-wrap">
    <div class="glowplylib-boxed">
      <h2 class="glowplylib-box-title">${svg('icon', I.tag)}<span>تصفّح بالسعر</span></h2>
      <ul class="glowplylib-box-links">
        <li><a class="glowplylib-box-link" href="/shop/?max_price=100">كتب لحد 100 ج.م</a></li>
        <li><a class="glowplylib-box-link" href="/shop/?max_price=150">كتب لحد 150 ج.م</a></li>
        <li><a class="glowplylib-box-link" href="/shop/?max_price=200">كتب لحد 200 ج.م</a></li>
        <li><a class="glowplylib-box-link" href="/shop/">كل الكتب</a></li>
      </ul>
    </div>
  </div>
</div>`,

  'sec-6-catbox': `<div class="glowplylib-sec">
  <div class="glowplylib-wrap">
    <div class="glowplylib-boxed">
      <h2 class="glowplylib-box-title">${svg('icon', I.grid)}<span>التصنيفات الرئيسية</span></h2>
      <ul ${terms('box-links', 'مكتبة البري: قسم في صندوق التصنيفات')}>
        <li><a class="glowplylib-box-link" bd-href="term_permalink" bd-bind="term_name"></a></li>
      </ul>
    </div>
  </div>
</div>`,

  footer: `<footer class="glowplylib-ftr store-scheme-default">
  <div class="glowplylib-ftr-band">
    <div class="glowplylib-wrap glowplylib-ftr-in">
      <div class="glowplylib-ftr-links">
        <div class="glowplylib-ftr-list">
          <a class="glowplylib-ftr-link" href="/shop/">${svg('icon', I.book)}<span>كل الكتب</span></a>
          <ul ${terms('ftr-loop', 'مكتبة البري: قسم في الفوتر')}>
            <li><a class="glowplylib-ftr-link" bd-href="term_permalink">${svg('icon', I.grid)}<span bd-bind="term_name"></span></a></li>
          </ul>
        </div>
        <div class="glowplylib-ftr-list">
          <a class="glowplylib-ftr-link" href="/cart/">${svg('icon', I.cart)}<span>السلة</span></a>
          <a class="glowplylib-ftr-link" href="/my-account/">${svg('icon', I.account)}<span>حسابي</span></a>
        </div>
      </div>
      <div class="glowplylib-ftr-brand">
        <div class="glowplylib-ftr-logo"></div>
        <p class="glowplylib-ftr-about">مكتبة البري: مكتبة أونلاين للروايات المترجمة وكتب علم النفس.</p>
      </div>
      <div class="glowplylib-ftr-side"></div>
    </div>
    <div class="glowplylib-wrap"><p class="glowplylib-ftr-copy">جميع الحقوق محفوظة © مكتبة البري 2026</p></div>
  </div>
</footer>`,
};

function rail(title, flip) {
  return `<div class="glowplylib-sec">
  <div class="glowplylib-deco${flip}">
    <div class="glowplylib-wrap">
      <div class="glowplylib-sec-head"><h2 class="glowplylib-sec-title">${title}</h2></div>
      <div class="glowplylib-rail" bd-woo="products"></div>
      <div class="glowplylib-more"><a class="glowplylib-more-btn" href="/shop/">المزيد</a></div>
    </div>
  </div>
</div>`;
}

for (const [name, html] of Object.entries(parts)) writeFileSync(join(out, `${name}.html`), html + '\n');
console.log(`wrote ${Object.keys(parts).length} parts: ${Object.keys(parts).join(', ')}`);
