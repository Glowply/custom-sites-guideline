# Build notes: putting a custom site on a client's store

These are lessons from building a client's site on their Glowply store (PROCESS.md stage 5). They were first learned on Marsa, on a test store, 2026-11-26; `clients/marsa-coffee/build/` holds that build's files. Add to this file whenever a build teaches something new.

## Getting in

- **What you may do there is in [ABILITIES.md](ABILITIES.md)**: the ability list, what each group is for, what abilities cannot do, and the never-on-a-client-store rules. This file is the how-to; that one is the map.
- **SSH and WP-CLI are enough.** No MCP connector or Agent Connector is needed. `tools/ssh-ability.sh` runs any `breakdance/*` or `glowply/*` ability on the store, as the store's first admin.
- **Before the first build call:**
  1. Back up the database and wp-config: `wp db export ~/backups/<name>.sql`, plus a copy of `wp-config.php`.
  2. Add `define('GLOWPLY_ALLOW_AGENTS', true);` to wp-config.php (`wp config set GLOWPLY_ALLOW_AGENTS true --raw --type=constant`). Without it, glowply-builder-patch unregisters every build ability, even in WP-CLI. Only 10 abilities are left (core and translate).
  3. Check the store runs Breakdance 3.0.1 and glowply-builder-patch (`site-info`). html-to-page and the `glowply/*` seed and image abilities need both.
- **Write the params files with a script** (node `JSON.stringify`), never by hand. Element slugs contain a backslash (`EssentialElements\FImage`), and hand-typed JSON or shell quoting breaks it. The ability then answers with a misleading "required property" error.

## On a store that already has a template

- **A cloned store comes with the template the client imported:** a header, a footer, shop and product templates, Global Blocks and a home page. Don't edit those.
  - Build the client's header, footer, product and shop templates as new templates.
  - Switch the old ones off with `set-template-conditions` and `disabled: true`.
  - Build the home page as a new page, then make it the home page with `set-home-page`.
  - Nothing gets deleted (deletes are permanent), and you can switch back in a minute.
- **The colours go in the five palette entries** (Text, Button, Footer, Accent, Surface) with `set-global-settings`, so Store Setup keeps working for the client. Send the whole `palette.colors` array: it replaces the old one, along with the template's alternative palette sets.
- **The "Glowply template rules" at the end of `get-instructions` are written for templates.** On a custom site they apply only where they are about mechanics. Our design is the client's: an own `:root` design system, html-to-page sections, and fixed copy and links.

## Moving a library build onto a client's store

Learned on 7S, 2026-12-01 (`clients/7s-digital-book/import/`).

- **No abilities needed.** Export the raw post meta and design options from the library subsite with
  `wp --url=<subsite> eval-file`, then write them on the store with Breakdance's own helpers
  (`Breakdance\Data\set_meta`, `set_global_option`, `Render\generateCacheForPost`,
  `Render\generateCacheForGlobalSettings`) under `wp eval-file`. `GLOWPLY_ALLOW_AGENTS` stays unset.
- **How Breakdance stores things:** `_breakdance_data` is `{"tree_json_string": "<json>"}`;
  `_breakdance_template_settings` is a JSON string of a JSON string (decode twice);
  `_breakdance_block_settings` is plain JSON. Variables and selectors are arrays in
  `breakdance_variables_json_string` and `breakdance_oxy_selectors_json_string`; the global settings
  option is a JSON string. Copy raw, change only what must change.
- **What has to be remapped:** links to the library subsite, uploaded photos (import them first and
  map every size URL and the media id), and Global Block ids (`"global_block":<id>` in a loop).
  Links to the library's categories (menus, buttons) must point at the store's own categories, or they 404.
  Before switching on, check `woocommerce_coming_soon` on the store (visitors see no product while it's `yes`; it's
  the store's setting, so tell the owner rather than change it). After switching on, run `click-test.mjs` on the store.
  The store's logo element reads Glowply's site settings, so the merchant's own logo stays.
- **What is safe to stage and what isn't:** new posts with conditions `disabled: true` and a draft home
  page change nothing visitors see. Global settings, `glowply_template_colors` (it switches the Glowply
  storefront stylesheet on) and `glowply_store_scheme_css` are site-wide: they belong to switch-on.
- **Extra Variables and class selectors don't look different, but every page loads them** (El Barry,
  2026-12-07, `clients/elbarry-library/import/`). Breakdance added the Variables' Google fonts to the
  store's font request and a new `variables.css`, and the classes doubled `selectors.css` (25.8 →
  49.8 KB). When the store's settings must not change, add them at switch-on.
- **Proving "no setting changed":** take an md5 of every option (transients aside) before and after and
  diff the names (`clients/elbarry-library/import/counts.php`). Keep the import's record in a file
  under `~`, not in an option, so the diff stays empty. Compare the live pages too, logged out, with
  nonces masked. WooCommerce's related products shuffle on every load, so they always differ.
- **Glowply's shipping note sits inside the price row.** A store with shipping rates gets
  `<span class="glowply-ship-pnote">الشحن: …</span>` (glowply-dashboard) appended to the product price.
  The old price (`del`) has `order: 1` in that flex row, so on a sale price the note lands between the
  two prices. The library has no shipping rates, so it never shows there. Give the template's price
  class a child `& .glowply-ship-pnote { order: 2; flex-basis: 100%; }`. Learned on El Barry, 2026-12-07
  (`clients/elbarry-library/build/site/templates/templates.css`). It belongs in the platform, really:
  every template with a sale price would show it.
- **A library image can stay on the library.** Breakdance builds an Image element's `<img>` from the
  URL, sizes and srcset saved in the page, not from the media library. When the store's media may not
  be touched, keep the library URL (and don't remove it from the library).
- **Store Setup follows `glowply_onboarding_template`.** Its colour snapshot and the dashboard's
  "current template" card are keyed by that record's library URL, so point it at the design that is
  actually on.
- **SSH to the stores drops now and then** (timeouts and resets after a run of quick connections).
  Put several commands in one connection and wait a few seconds between connections.

## Breakdance and WooCommerce gotchas

- **One selector, one rule.** A comma list in imported CSS turns into separate selectors, and a later rule for the same selector replaces the earlier one at that breakpoint. Write every selector's properties in one rule.
- **`insert-stylesheet` never changes a variable that already exists.** Its responsive values (`:root` inside `@media`) are only taken on the first import.
- **Don't set `color` on `.page a`.** At (0,1,1) it beats one-class buttons such as `.btn`, and the button text then takes the link colour.
- **The loop cart button** is styled by `.breakdance-woocommerce a.button.add_to_cart_button`, which is (0,3,1). To restyle it, qualify the selector the same way: `.x a.button.add_to_cart_button`.
- **html-to-page rewrites `inset-inline-*` to left/right as if the page were LTR.** On an Arabic-only site, write `left`/`right` yourself, thinking right to left.
- **The image element (FImage) is lazy by default,** and `fetchpriority` alone doesn't change that. Switch the hero to eager with `edit-post` (`content.image.lazy_load: false`).
- **Custom fields in a loop:** `bd-bind="post_custom_field" bd-params='{"key":"_my_key"}'`. To hide an empty one, give the element a display condition with `set-element-conditions`: `dynamic-data`, `is not empty`, with the same shortcode as `ruleDynamic` and `ruleDynamicMeta`. `:empty` doesn't work there: the loop prints line breaks around the value, so the element is never empty (RASEEN, 2026-12-10; `clients/raseen/build/fix-1.mjs`).
- **One featured product:** `bd-loop="products" bd-featured="true" bd-limit="1"`.
- **A variation chosen on a card** (grind, size, colour):
  - The loop cart button only links variable products to their page.
  - `?add-to-cart=ID&attribute_pa_x=y` fails silently on stores.
  - The WooCommerce Store API works: GET `/wp-json/wc/store/v1/cart` for the `Nonce` header, then POST `/cart/add-item` with `{id, quantity, variation:[{attribute:"pa_x", value:"y"}]}`.
  - Afterwards, trigger `wc_fragment_refresh` so the header count updates. The mini cart's "open on add" doesn't fire for this kind of add.
- **Header search:** set `design.form.mode: "modal"`. The inline field pushes the header past the screen on phones.
- **Mini cart:** sidebar style with `sidebar_position: "right"`, full screen from `breakpoint_phone_landscape`, subtotal hidden.
- **Scripts:** a site-wide script goes in an `EssentialElements\FJavaScriptCode` element in the footer template (`content.content.javascript_code`).
- **Prices show "EGP", not «ج.م».** No Glowply setting changes this yet (template-guideline's BASE-KIT decision 21 isn't shipped). Set `woocommerce_price_num_decimals` to 0 for whole pounds.
- **Payment methods at intake, without logging in:** GET `/wp-json/wc/store/v1/cart` on the store and read `payment_methods` (for example `["cod"]`). It shows what's switched on, not what the client promises, so it's still not a claim for the page.
- **A mockup of the native product card** needs three of the library's stylesheets, linked rather than copied:
  - Breakdance's `woocommerce/css/breakdance-woocommerce.css`;
  - the builder patch's `storefront-style/assets/storefront.css`;
  - a library template's compiled `uploads/sites/<id>/breakdance/css/global-settings.css`.

  The third maps `--bde-brand-primary-color`, the fonts and the links to the `--store-*` tokens. Without it, the card's button and prices render bare. Example: `clients/elbarry-library/mockups/build/build-mockup.mjs`.
- **An `<img>` with width and height attributes ignores `aspect-ratio`** unless the CSS also sets `height: auto`.
- **A custom icon needs `xmlns` in its `svgCode`.** The mini cart draws its icon as a CSS mask from that code, and an SVG without `xmlns="http://www.w3.org/2000/svg"` draws nothing. Inline icons (search) work either way, so add it everywhere.
- **The builder's own rules load after the imported stylesheet.** A rule of yours with the same weight loses. Seen on RASEEN, with what it took to win:
  - the search toggle's `svg` gets `fill: currentColor` (0,1,1): `.x .bde-search-form-v2__toggle svg`;
  - the mini cart count is a black bubble: `.x .bde-mini-cart-toggle__counter`;
  - the product builder (`bd-woo="product"`) is a flex column with no gap: `.sec .pdp`;
  - the shop card photo is `object-fit: contain` in a 4:5 box at (0,4,3), `.breakdance-woocommerce ul.products li.product .bde-woo-product-image > img`: one more class to change it.
- **The shop heading without «الأرشيف:»:** `archive_title` with `params='{"disable_prefix":true}'` (and `attributes: {disable_prefix: true}` in `text_dynamic_meta`).
- **Burger size:** `--toggle-layer-width`, `--toggle-layer-height`, `--toggle-layer-spacing` and `--toggle-padding` on `.x .breakdance-menu` (the defaults sit on `.breakdance-menu`). `design.mobile_menu.toggle.icon` is a string, not an icon object: `edit-post` refuses an `svgCode` there.
- **A text label next to a Breakdance toggle** (search, cart) isn't clickable. Give the label's wrapper `position: relative` and the toggle an `::after` with `inset: 0`. For the cart, the label can live in the count instead: `::before` and `::after` on `.bde-mini-cart-toggle__counter` (RASEEN's «السلة (0)»).

## Library templates (when the template rules apply)

- **A global `fill` extra is checked against its `on` token in every scheme.** check-colors failed a footer fill with `on: "text"` in the inverse and media schemes, where `--store-text` is light. For a fill that only sits in one scheme, give it `scope: "scheme"` and `ensure: {on: ["token:text"], min: 4.5}`. Base it on a token that changes with the scheme (`token:surface`), not on an input. Example: `clients/elbarry-library/template/colors.json`, `footer`.
- **`pins` go inside each palette, never at the top of the colour file.** A top-level `pins` object is ignored without a word: check-colors passes and seeds the derived values (RASEEN, 2026-12-10: text came out #040404 instead of the pinned #111111). Put them in `palettes[i].pins`, then check the seed: `--store-text` in `seed.json` `variables` must be the pinned value. Example: `clients/raseen/template/colors.json`, palette `original`.
- **A new library subsite starts on Twenty Twenty-Five.** `wp theme activate breakdance-zero` fails there (the theme is Breakdance's own, registered only while its theme switch is on). Set `breakdance_is_theme_disabled` to the string `"true"` with `wp option update` (as on the other subsites): `template` and `stylesheet` then read `breakdance-zero`.
- **A label on an accent-coloured fill uses `on-accent`.** `brand-text` on a yellow fill fails (about 4.0).
- **Patterns in token colours: CSS masks.** Put the shape in a data-URI SVG as `mask-image` on a `::before`, and set its `background-color` to a token or `--store-x-*` extra. The SVG needs no colour of its own, so the lint finds no colour literal and the pattern follows every palette. Stripes are a `repeating-linear-gradient` of the same token. Leave out `opacity`: pick a softer token or extra instead, or the lint warns.
- **Corner decorations without `inset-inline`.** The rules forbid `inset-inline` (and html-to-page flips it anyway). Make the box a one-cell grid, put the decoration and the content both in `grid-area: 1 / 1`, and place the decoration with `justify-self: end` / `align-self: end` and negative logical margins. It follows the reading direction.
- **A title across a box's top border:** `margin-block-start: calc(-0.5lh - 4px)` on the title, and `background-color: var(--store-bg)` on the title so it hides the border behind it. `lh` follows the title's line height, so it stays centred on the border at every size.
- **A page section's own wrapper needs `width: 100%`.** A root Section's `.section-container` is a flex column that Glowply aligns to the start (`align-items: flow-start`). A plain wrapper div inside it shrinks to its content, so `max-width` plus `margin-inline: auto` can't centre it, and absolutely placed decorations come out tiny. Learned on El Barry, 2026-12-07 (`clients/elbarry-library/build/make-css.mjs`).
- **A terms loop's `<ul>` in a flex row stretches.** Beside static links (home, all books), the Term Loop Builder took the bar's whole width and pushed the last link to the far end. Give the loop's class `flex: none; width: auto`.
- **A category list mixed with fixed links** is a wrapper holding the static `<a>`s and the loop's `<ul bd-loop="terms">` with one `<li>`. Static items can't sit inside the loop container.
- **Prefix every class with the library's `css_prefix` (`glowplylib-`).** Plain names clash with WooCommerce's: `.panel` is a WooCommerce tabs class.
- **Big html-to-page or insert-stylesheet calls can go through `tools/ssh-ability.sh`** (`breakdance/html-to-page`, `breakdance/insert-stylesheet`) with a params file written by node. It's the same ability the MCP tool calls, without pasting 15 KB of CSS into a tool call.
- **A client template is its own library subsite** (`glowplylibrary.com/<slug>/`), never a page on the main site (blog 1): the owner looks for it among the subsites, and the subsites load their public pages in Arabic (mu-plugin `glowply-library-front-arabic`). To move a main-site build onto a subsite: `clients/elbarry-library/build/site/` (export the raw meta, recreate the posts, remap block ids and image URLs). A main-site page with the same slug as the subsite is shadowed by it.
- **Moving a main-site build onto a subsite, three things to fix.** Learned on El Barry, 2026-12-07 (`clients/elbarry-library/build/site/`):
  - Site-relative links ("/shop/", "/product-category/…/") lead back to the main site. Make them absolute with the subsite's `home_url('/')` (`menus.php`); a store import rewrites the library URL to the store's.
  - The global settings option on blog 1 carries the main site's own settings (its secondary button, an extra palette). Copied over, they split the cart buttons onto two lines. Keep only the template's own keys (`clean-globals.php`).
  - The subsite needs its own shop and product templates (`all-product-archives` and `product`), or the category and book links open empty pages. 7S and Huda have them; `templates/` there is a short version.
- **A Menu element that should never fold into a burger:** `design.mobile_menu.show_at: "never"`. The desktop list then stays at every width, so give it `flex-wrap: nowrap` and `overflow-x: auto` for phones. MenuLink classes land on the `<li>`.
- **`tools/ssh-ability.sh` on a subsite:** set `WP_URL` to the subsite's address. Without it the ability runs on the main site.
- **A library site can be in WooCommerce's "coming soon" mode.** Then every shop, category and product page shows «أشياء رائعة تلوح في الأفق… متجرنا قيد العمل» to anyone who isn't a logged-in admin, and the owner finds "no products" behind every click. RASEEN's showed its pages on the day it was built and was in that mode two days later (2026-12-12). `wp --url=<site> option get woocommerce_coming_soon` must say `no` (as on the other library sites); check it again before handing over, and look at a product page with `curl` (no cookies) for «قيد العمل».
- **Click through a template before calling it done:** `clients/raseen/build/click-test.mjs [address] --width=1440` (and 390, 320). Headless Chrome, logged out, real mouse clicks: every link on the home page, the shop, a category, a product and the account page, then add to cart, the mini cart, the cart, checkout, search, sorting, the product tabs and photo, the forms and the burger. It flags 404s, "coming soon" pages, pages without the design or without what they're for, and empty product rows or bands. On a client's store add `--no-submit` (no form is sent; the cart it fills is emptied).
- **The product tabs' review form opens from a button that reads «Write a review», in English.** Set `content.form.open_in_modal: false` on the Wooproducttabs element: WooCommerce's own form shows inside «مراجعات», in Arabic.
- **A new subsite's cart page is WooCommerce's block cart, with English saved in it** («Your cart is currently empty!», «New in store», «You may be interested in…»): the Arabic front end doesn't translate saved block text. Replace the three strings in the page's content. A store that imports the template gets the library's cart page (next note), so fix it on the library.
- **A "featured" row is empty on a store with no featured product.** Put the loop in PHP mode: the featured ids from `wc_get_featured_product_ids()` when there are any, else the best sellers (`meta_key total_sales`). Example: `clients/raseen/build/fix-4.mjs`.
- **A template that merchants pick from the Template Library needs builder cart, checkout and my-account pages.** Before an import, the picker deletes the store's own cart, checkout and my-account pages for good, and the export only carries builder pages (template-guideline, SHIP-NOW rule 9). So on the library these three must be builder pages: a root Section holding the Woopageshoppingcart, Woopagecheckout or Woopageaccount element, with the page's own `post_content` emptied. Then `breakdance_design_lib_get_ids_of_posts_and_pages_to_export` lists them next to the home page. Example: `clients/raseen/build/fix-5.mjs` (it backs the old content up first). A staged import with this repo's scripts keeps the store's own pages instead (`clients/elbarry-library/import/README.md`).
- **A library subsite can have the design library switched off.** Then the three export calls (`breakdance_get_global_settings_for_design_library`, `…_oxy_selectors_…`, `…_ids_of_posts_and_pages_to_export`) all answer "There has been a critical error", and the picker can't import the template. Turn on `copy_from_frontend_enabled`, `relies_on_global_settings`, `relies_on_design_presets` and `full_site_import_enabled` with `breakdance/set-settings {"design_library":{…}}` on that subsite only (RASEEN, 2026-12-12).
- **Category links in a header or footer: a terms loop, never typed names or links.** Typed MenuLinks point at the library's own categories, which a store doesn't have. Put a MenuCustomArea in the menu, html-to-page a `bd-loop="terms"` inside it, then set the loop's PHP term query: top level, `hide_empty`, the default category excluded, `orderby` `menu_order`, a `number` limit. Give the loop a `when_empty` block (a link to the shop). Example: `clients/raseen/build/fix-6.mjs`.
  - In the phone menu the custom area adds its own 20px padding and a top border (`.bde-menu-35-<id> .breakdance-menu .breakdance-menu-link`, inside the 1023px media query). Beat it with one more class: `.<menu class> .breakdance-menu .breakdance-menu-link.bde-custom-area-link { padding: 0; border-top: 0; }`, or the links sit 20px in from the edge.
- **Empty states for product rows and category bands:** a `when_empty` Global Block on each loop, referenced from the page itself, with a visitor part and an owner part (display conditions: user role is one of administrator or shop_manager, and the reverse). To hide a whole section from visitors, the visitor part is an empty div with a class and the CSS is `.<section class>:has(.<that class>) { display: none }`. Example: `clients/raseen/build/fix-7.mjs`.
  - `wp eval` with `\Breakdance\Render\render()` drops every element that has a display condition, logged in or not. Check empty states over HTTP instead: `clients/raseen/build/check-empty.mjs` puts the same blocks on a temporary page whose loops find nothing, fetches it logged out, then sets it back to draft.
- **The library's main site is English-default** (`<html lang="en-US">`). To check an Arabic template there, force `dir="rtl" lang="ar"` in the browser (`clients/elbarry-library/mockups/build/shot.mjs --rtl`).
  - The library adds an invisible «Copy to clipboard» button to every Section. It isn't part of the design, so ignore it in English-text checks.
- **`GlowplyElements\SocialIcons` isn't registered on the library's main site.** Leave the footer's social slot empty and tell the owner.
- **template-guideline's `check-colors.mjs` writes into its own `out/` folder** (a CSS file and the tracked `preview.html`). Run a copy of the checkers, not the owner's working copy.
- **Drawings taken from an owner's HTML prototype:** save each inline `<svg>` (and any `<symbol>` it uses, inlined into its `<defs>`) as a standalone file with its literal colours, and use it as an image. They're pictures, so they don't go through the colour tokens. Example: `clients/elbarry-library/content/art/`.

## Speed

- **Effects the browser draws are slow on phones:** SVG filters, `feTurbulence` textures and halftone filters. Render them ahead of time:
  - Halftone photos as 2-colour PNGs (`clients/marsa-coffee/build/halftone.py`). The hero went from about 10 s to about 3.6 s, and from 1.6 MB to 0.5 MB.
  - A stamp or logo with a filter as a small transparent PNG, rendered once in headless Chrome. An SVG icon element can hold `<svg><image href="…"/></svg>`, so its classes and position stay.
- **Store uploads are cached by Cloudflare.** If you overwrite a file in place, add `?v=…` to its URL or the old file keeps being served.
- **The speed floor of today's stores** (measured 2026-11-26, slow 4G, as `tools/speed.mjs` runs it):
  - The server takes 0.9–1.6 s to answer every page: there's no page cache (`cf-cache-status: DYNAMIC`).
  - jQuery and the translate, analytics and order-attribution scripts block rendering.
  - A plain product page lands at 2.4–2.8 s LCP, so the 2.5 s budget can't be met by design work alone (SCORECARD.md).
- **To find what's slow,** use `clients/marsa-coffee/build/speed-probe.mjs`. It blocks or rewrites one thing per run (filters, textures, fonts, plugins) and reports LCP, first paint, server time and when the hero arrives.
- **Measuring pitfalls:**
  - Never use `?p=` as a cache-buster: WordPress reads it as a post id and serves a 404.
  - Headless `--window-size` screenshots of RTL pages can look cut off on the right. Use device emulation, or an iframe harness that measures `scrollWidth` (in RTL the iframe's scrollbar sits on the left).
