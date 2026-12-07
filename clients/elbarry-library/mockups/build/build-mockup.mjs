// Builds the self-contained home page mockup (photos built in) from:
//   home-sections.html          the template's markup + CSS (what html-to-page gets; linted)
//   ../../template/*.json       the colour, type and layout files (checked by template-guideline)
//   ../../template/out/*.css    the colour checker's output (the store's token values)
// The "platform" block stands in for what Glowply and Breakdance provide on a store: token values,
// the two fonts, Breakdance's base size and ratio per breakpoint. The template never sets these.
//
//   node build-mockup.mjs [out.html]
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve, extname } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const CLIENT = resolve(HERE, '..', '..');
const T = join(CLIENT, 'template');
const out = resolve(process.argv[2] || join(HERE, '..', 'home-v2.html'));

const colorsCss = readFileSync(join(T, 'out', 'elbarry-library.css'), 'utf8');
const firstPalette = colorsCss.split(/\n\/\* elbarry-library \/ (?!original)/)[0];
const typeSeed = JSON.parse(readFileSync(join(T, 'type-seed.json'), 'utf8'));
const typeFile = JSON.parse(readFileSync(join(T, 'type.json'), 'utf8'));
const layout = JSON.parse(readFileSync(join(T, 'layout.json'), 'utf8'));

const FONT_NAMES = { 'gfont-baloobhaijaan2': "'Baloo Bhaijaan 2', sans-serif", 'gfont-tajawal': "'Tajawal', sans-serif" };
const typeVars = Object.entries(typeSeed.variables).map(([k, v]) => {
  let val = typeof v.value === 'object' ? v.value.style : v.value;
  if (v.type === 'font_family') val = FONT_NAMES[val] || val;
  return `  --${k}: ${val};`;
}).join('\n');
const r = typeFile.scale.ratio;

const platform = `
/* ---- Platform stand-in: Glowply tokens + Breakdance base (not part of the template) ---- */
${firstPalette.trim()}
:root {
  --bde-base-font-size: ${typeFile.scale.base}px;
  --bde-font-size-ratio: ${r.desktop};
${typeVars}
  --store-card-ratio: ${layout.card_ratio};
  --store-media-ratio: ${layout.media_ratio};
  --store-section-space: ${layout.section_space};
  --store-radius: ${layout.radius};
}
@media (max-width: 1023px) { :root { --bde-font-size-ratio: ${r.tablet}; } }
@media (max-width: 767px) { :root { --bde-font-size-ratio: ${r.phone}; } }
*, *::before, *::after { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
/* Global settings, as the type seed links them: body text and h1-h6 */
body {
  margin: 0;
  background: var(--store-bg);
  color: var(--store-text);
  font-family: var(--store-font-body);
  font-size: var(--store-text-base);
  line-height: var(--store-leading-body);
}
h1, h2, h3, h4, h5, h6 {
  font-family: var(--store-font-heading);
  font-weight: var(--store-font-heading-weight);
  line-height: var(--store-leading-heading);
}
img { max-width: 100%; }
a:focus-visible, button:focus-visible, input:focus-visible { outline: 2px solid var(--store-focus); outline-offset: 2px; }

/* Element settings set with edit-post in the build (not template CSS) */
.site-logo { display: block; width: 76px; height: 76px; border-radius: 10px; }
.site-logo-lg { width: 128px; height: 128px; border-radius: 14px; }
@media (max-width: 767px) { .site-logo { width: 54px; height: 54px; border-radius: 8px; } .site-logo-lg { width: 110px; height: 110px; } }
/* Products List element: slider layout, slides per view 6/5/4/3/2, 22px between (14px on small phones) */
.rail-list.breakdance-woocommerce { --bde-woo-products-list-products-per-row: 6; --bde-woo-products-list-gap: 22px; }
@media (max-width: 1119px) { .rail-list.breakdance-woocommerce { --bde-woo-products-list-products-per-row: 5; } }
@media (max-width: 1023px) { .rail-list.breakdance-woocommerce { --bde-woo-products-list-products-per-row: 4; } }
@media (max-width: 767px) { .rail-list.breakdance-woocommerce { --bde-woo-products-list-products-per-row: 3; } }
@media (max-width: 479px) { .rail-list.breakdance-woocommerce { --bde-woo-products-list-products-per-row: 2; --bde-woo-products-list-gap: 14px; } }

/* Stand-ins for the slider's own arrows (Breakdance draws them; with 4 books there is nothing to slide, so they show disabled) */
.rail-mock { display: grid; padding-block: 14px 4px; }
.rail-mock > * { grid-area: 1 / 1; }
.rail-arrow { z-index: 2; align-self: center; display: grid; place-items: center; width: 34px; height: 34px; padding: 0; border: 1px solid var(--store-border); border-radius: 6px; background: var(--store-bg); color: var(--store-brand-text); box-shadow: 0 3px 10px var(--store-shadow); opacity: .4; }
.rail-prev { justify-self: start; margin-inline-start: -14px; }
.rail-next { justify-self: end; margin-inline-end: -14px; }
@media (max-width: 479px) { .rail-arrow { display: none; } }

/* Stand-ins for the search and mini-cart markers' toggles (Breakdance + storefront.css draw the real ones) */
.marker-btn { padding: 0; border: 0; background: transparent; color: inherit; cursor: pointer; }
`;

// The native product card is drawn by Breakdance's WooCommerce CSS and Glowply's storefront stylesheet,
// linked from the library (where every template loads them) rather than copied into this repo.
// A library template's global settings (what the seeds write) map Breakdance's button, link and font
// variables to the store tokens; an existing library template's compiled file stands in for ours.
const LIB = 'https://glowplylibrary.com/wp-content/plugins';
const vendorLinks = [
  `${LIB}/glowply-builder-breakdance-3.0.1/plugin/woocommerce/css/breakdance-woocommerce.css`,
  `${LIB}/glowply-builder-patch-main/modules/storefront-style/assets/storefront.css`,
  'https://glowplylibrary.com/7s-digital-book/wp-content/uploads/sites/146/breakdance/css/global-settings.css',
].map((h) => `<link rel="stylesheet" href="${h}">`).join('\n');

let sections = readFileSync(join(HERE, 'home-sections.html'), 'utf8').replace(/^<!--[\s\S]*?-->\s*/, '');
// Product rows: the native cards (native-cards.html, the store's output today) inside the slider stand-in.
const cards = readFileSync(join(HERE, 'native-cards.html'), 'utf8').replace(/^<!--[\s\S]*?-->\s*/, '');
const arrow = (cls, d, label) => `<button class="rail-arrow ${cls}" type="button" disabled aria-label="${label}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg></button>`;
sections = sections.replace(/<div class="rail" bd-woo="products"([^>]*)><\/div>/g, (_, attrs) =>
  `<div class="rail-mock"${attrs}>${arrow('rail-prev', 'm9 18 6-6-6-6', 'السابق')}<div class="bde-wooproductslist rail-list breakdance-woocommerce"><div class="woocommerce"><ul class="products">${cards}</ul></div></div>${arrow('rail-next', 'm15 18-6-6 6-6', 'التالي')}</div>`);

const MIME = { '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.png': 'image/png', '.webp': 'image/webp', '.svg': 'image/svg+xml' };
sections = sections.replace(/src="\.\.\/content\/((?:photos|art)\/[^"]+)"/g, (_, f) => {
  const b64 = readFileSync(join(CLIENT, 'content', f)).toString('base64');
  return `src="data:${MIME[extname(f).toLowerCase()]};base64,${b64}"`;
});

const html = `<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مكتبة البري — الصفحة الرئيسية (موكاب v2)</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@700&family=Tajawal:wght@400;700&display=swap">
${vendorLinks}
<style id="platform">${platform}</style>
</head>
<body>
${sections}
</body>
</html>
`;
writeFileSync(out, html);
console.log(`Wrote ${out} (${Math.round(html.length / 1024)} KB)`);
