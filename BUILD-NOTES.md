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
- **Custom fields in a loop:** `bd-bind="post_custom_field" bd-params='{"key":"_my_key"}'`. Hide empty ones with `:empty`.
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
- **The product gallery (Swiper) sizes its photos with its own rule:** `.bde-swiper-<post>-<element> .bde-swiper__slide > img { width: auto; height: auto; max-width: 100%; max-height: 100% }`, at (0,2,1). A two-class rule such as `.x .bde-swiper__image { width: 100% }` loses to it, so a small photo sits small in a big frame. Write `.x .bde-swiper__slide > img.bde-swiper__image` (0,3,1). Learned on the عطور sites, 2026-12-17.
- **A sale price is a flex row with the new price first.** WooCommerce prints `<del>` then `<ins>`, but `.price` is `display: flex` and the new price comes first, so in RTL a margin on `del` lands on its outer side and the two prices touch («1,390 EGP1,180 EGP»). Put `column-gap: 8px` on `.price` (cards) and on the product page's price element.
- **Breakdance's WooCommerce CSS left-aligns** the product title, the related-products heading, table heads and footers, cart totals, the cart and the tabs' headings (`text-align: left`). On a template with the new colour system, the builder patch's `storefront.css` puts them right in RTL; without it (five-colour templates, or any client build), add `text-align: start` for them yourself. The list that covers them: `clients/otour/build/guideline/kit/base.css`, the `:is(…)` rule.
- **Stored class names have no dot.** In `breakdance_oxy_selectors_json_string` a class is `abr-wrap` and a rule nested under it is `& .price`. `breakdance/delete-css-selectors` takes ids; find them by walking that tree.
- **`breakdance/edit-post`'s `update` merges objects key by key but replaces lists whole.** `meta.classes: []` empties an element's classes; a shorter list replaces the old one.
- **Screenshots of RTL pages:** with `captureBeyondViewport`, a page with a closed drawer off-screen (the mini cart) comes out shifted sideways. Set the viewport to the page's full height and capture without it (`clients/otour/build/guideline/tools/cdp.ps1`). And never use `?s=` or `?p=` to bust a cache: they are WordPress's search and post-id parameters and open another page.

## Library templates (when the template rules apply)

- **A global `fill` extra is checked against its `on` token in every scheme.** check-colors failed a footer fill with `on: "text"` in the inverse and media schemes, where `--store-text` is light. For a fill that only sits in one scheme, give it `scope: "scheme"` and `ensure: {on: ["token:text"], min: 4.5}`. Base it on a token that changes with the scheme (`token:surface`), not on an input. Example: `clients/elbarry-library/template/colors.json`, `footer`.
- **A label on an accent-coloured fill uses `on-accent`.** `brand-text` on a yellow fill fails (about 4.0).
- **Patterns in token colours: CSS masks.** Put the shape in a data-URI SVG as `mask-image` on a `::before`, and set its `background-color` to a token or `--store-x-*` extra. The SVG needs no colour of its own, so the lint finds no colour literal and the pattern follows every palette. Stripes are a `repeating-linear-gradient` of the same token. Leave out `opacity`: pick a softer token or extra instead, or the lint warns.
- **Corner decorations without `inset-inline`.** The rules forbid `inset-inline` (and html-to-page flips it anyway). Make the box a one-cell grid, put the decoration and the content both in `grid-area: 1 / 1`, and place the decoration with `justify-self: end` / `align-self: end` and negative logical margins. It follows the reading direction.
- **A title across a box's top border:** `margin-block-start: calc(-0.5lh - 4px)` on the title, and `background-color: var(--store-bg)` on the title so it hides the border behind it. `lh` follows the title's line height, so it stays centred on the border at every size.
- **A page section's own wrapper needs `width: 100%`.** A root Section's `.section-container` is a flex column that Glowply aligns to the start (`align-items: flow-start`). A plain wrapper div inside it shrinks to its content, so `max-width` plus `margin-inline: auto` can't centre it, and absolutely placed decorations come out tiny. Learned on El Barry, 2026-12-07 (`clients/elbarry-library/build/make-css.mjs`).
- **A terms loop's `<ul>` in a flex row stretches.** Beside static links (home, all books), the Term Loop Builder took the bar's whole width and pushed the last link to the far end. Give the loop's class `flex: none; width: auto`.
- **A category list mixed with fixed links** is a wrapper holding the static `<a>`s and the loop's `<ul bd-loop="terms">` with one `<li>`. Static items can't sit inside the loop container.
- **Prefix every class with the site's `css_prefix`** (`glowplylib-` on the library's main site; each subsite has its own, from `get-css-selectors`). Plain names clash with WooCommerce's: `.panel` is a WooCommerce tabs class.
- **Big html-to-page or insert-stylesheet calls can go through `tools/ssh-ability.sh`** (`breakdance/html-to-page`, `breakdance/insert-stylesheet`) with a params file written by node. It's the same ability the MCP tool calls, without pasting 15 KB of CSS into a tool call.
- **A client template is its own library subsite** (`glowplylibrary.com/<slug>/`), never a page on the main site (blog 1): the owner looks for it among the subsites, and the subsites load their public pages in Arabic (mu-plugin `glowply-library-front-arabic`). To move a main-site build onto a subsite: `clients/elbarry-library/build/site/` (export the raw meta, recreate the posts, remap block ids and image URLs). A main-site page with the same slug as the subsite is shadowed by it.
- **Moving a main-site build onto a subsite, three things to fix.** Learned on El Barry, 2026-12-07 (`clients/elbarry-library/build/site/`):
  - Site-relative links ("/shop/", "/product-category/…/") lead back to the main site. Write them as `[breakdance_dynamic field='home_url']/shop/`: that is the subsite's address on the library and the store's own after an import. **Not** `home_url('/')` written out (`menus.php` did that): a store import keeps a full library address as it is (next note), so those links send a store's shoppers to the library demo. Corrected 2026-12-17.
  - The global settings option on blog 1 carries the main site's own settings (its secondary button, an extra palette). Copied over, they split the cart buttons onto two lines. Keep only the template's own keys (`clean-globals.php`).
  - The subsite needs its own shop and product templates (`all-product-archives` and `product`), or the category and book links open empty pages. 7S and Huda have them; `templates/` there is a short version.
- **What a store's import (the Template Library) does with links: it leaves full library addresses alone.** `rewriteProviderUrlsInJson` (glowply-builder-breakdance `plugin/design-library/block-references.php`) looks for `"https://glowplylibrary.com/<slug>…` with plain slashes, but a page's tree stores links JSON-escaped (`https:\/\/glowplylibrary.com\/<slug>\/shop\/`), so nothing matches. Run on the four عطور exports, the function rewrote none of their header, footer and home links (2026-12-17). The 2026-12-12 version of this note said the opposite and was wrong. How to link:
  - **`[breakdance_dynamic field='home_url']/shop/`**, and the same for `/`, `/cart/`, `/checkout/`, `/my-account/`. It renders as the demo's address on the library and the store's after an import. The dynamic-data module allows text after the shortcode. `clients/otour/build/guideline/tpl.php`, step `links`, converts a site's existing full addresses.
  - A root-relative `/shop/` (the guideline's BUILD-PROMPT rule 4) works on a store, but on the library it opens the main site's own Shop page.
  - **Check before publishing:** `clients/otour/build/guideline/tools/export-audit.php` calls a subsite exactly as a store's import does and lists every library address left after Breakdance's own rewrite.
  - Other client builds that followed the old advice (absolute `home_url('/')` links) send their store's shoppers to the library. Check them with the same tool.
- **Never edit a revision.** WordPress's `update_post_meta` (and `add_`/`delete_`) on a revision's id writes to its **parent**, so an edit aimed at an old revision replaces the live page with that revision's content. It happened on abeer's header, footer and home on 2026-12-17 and was restored from the backup. Edit only published posts (`get_post_type() !== 'revision'`, status `publish`). Back up first, and compare with `tools/cmptree.php` after.
- **A template seeded with the new colour system loses its colours in a store import (2026-12-17).** The seed ability writes the `--store-*` Variables, the empty `store-scheme-*` classes, and two options: the colour record `glowply_template_colors` and the scheme CSS `glowply_store_scheme_css`. The Variables and classes travel with the design library; the two options don't, and nothing on a store writes them yet. On 2026-12-17 the seed ability was their only writer in glowply-builder-patch HEAD, and glowply-dashboard's Store Setup never mentions them. The scheme-CSS printer's own header says "later the import and Store Setup's save". So on a store the scheme CSS doesn't print and `storefront.css` doesn't load. Every `alt`, `inverse` and `highlight` section and the dark footer fall back to the page background (`tools/as-store.js` shows it on a library page).
  - Store Setup reads only the five `bde-palette-*` colours (glowply-dashboard `store-setup/`). All other 42 active templates use those five, and none has a `--store-*` Variable (`tools/colour-system.php`).
  - Until the import carries the record and the CSS, a template built with the builder's seeds is not ready for the picker. The four عطور sites were moved to the five-colour palette instead (next note).
- **Moving a template from the new colour system to the five-colour palette** (the four عطور sites, 2026-12-17, owner: "Five-colour palette"; `clients/otour/build/guideline/`). The rules are template-guideline's `ship-now/SHIP-NOW.md`. In order, each step on one site:
  1. **Back up** (`tpl.php`, step `backup`).
  2. **Global settings** (`kit/palette.ps1` writes them, step `palette` sends them): the five colours (Text dark, Button at most 80% lightness, Footer dark, Accent above 60%, Surface 82–95%), the other palettes as `bde-palette-<role>-2..5` with labels «English / عربي», a ship-now font pair, the type sizes, buttons and WooCommerce colours. Then clear every global-settings value that still points at a `--store-*` Variable: about 43 on a seeded site.
  3. **Stylesheet:** only `var(--bde-palette-*)`, `var(--bde-background-color)`, #FFFFFF and black or white with transparency; no `font-family`. `kit/kit.sh` refuses anything else. Each Section's colour is the Section's own `design.background.color`, not a class.
  4. **Sections and elements** (step `fivecolour`): set each home Section's background, take the scheme classes off, switch text classes in dark sections to white ones, and remove `store-*` classes from every published element.
  5. **Remove the new system** (step `unseed`), once nothing published or in the global settings uses it: the `--store-*` Variables, the `store-*` classes, and the options `glowply_template_colors`, `glowply_store_scheme_css` and `glowply_template_seed`. The colour record alone switches the site to the new format (`glowply_bp_storefront_style_is_new_format`), so leaving it keeps `storefront.css` and the scheme CSS loading.
  6. **Check:** no reference to a deleted Variable (`tools/dangling.php`), the store export (`tools/export-audit.php`), all five colours on the home page and contrast, the store pages' alignment (previous section), and each other palette (override `--bde-palette-<role>` with `--bde-palette-<role>-N` in the browser).
- **A store's import brings no products and no categories.** Learned on the عطور sites, 2026-12-12. Two consequences:
  - **A library category needs the slug its name gives.** A store's categories get their slug from their name, whether the merchant makes them or rule 8 does. Give `wp_insert_term` no `slug`. An English slug (`/product-category/candles/`) opens "not found" on every store. To move one, see `clients/otour/build/build.php`, steps `slugs` and `relink`.
  - **Never link to one product.** It isn't in the store.
- **A store can import a library site only when its design-library switches are on** (Breakdance settings `is_copy_from_frontend_enabled` and `design_library_full_site_import_enabled`, set with `relies_on_global_settings` and `relies_on_design_presets`: guideline `ship-now/BUILD-PROMPT.md`, step 4). Prototype builds on the library (El Barry, Rawnaq, Layan) had them off on 2026-12-12; perfume-shop has them on, and so do the four عطور sites since their rebuild that day (`tpl.php`, step `library`).
- **Click everything before calling a design done.** A category tile or menu item that opens «no products» reads as broken to the owner, even when the link is right. The owner hit it on the عطور sites, 2026-12-12. On the library, give every category the design links to at least one sample product.
- **A Menu element that should never fold into a burger:** `design.mobile_menu.show_at: "never"`. The desktop list then stays at every width, so give it `flex-wrap: nowrap` and `overflow-x: auto` for phones. MenuLink classes land on the `<li>`.
- **`tools/ssh-ability.sh` on a subsite:** set `WP_URL` to the subsite's address. Without it the ability runs on the main site.
- **The library's main site is English-default** (`<html lang="en-US">`). To check an Arabic template there, force `dir="rtl" lang="ar"` in the browser (`clients/elbarry-library/mockups/build/shot.mjs --rtl`).
  - The library adds an invisible «Copy to clipboard» button to every Section. It isn't part of the design, so ignore it in English-text checks.
- **`GlowplyElements\SocialIcons` isn't registered on the library's main site.** Leave the footer's social slot empty and tell the owner.
- **template-guideline's `check-colors.mjs` writes into its own `out/` folder** (a CSS file and the tracked `preview.html`). Run a copy of the checkers, not the owner's working copy.
- **A new library subsite starts in WooCommerce's coming-soon mode, store pages only.** The home page looks finished, but the shop, every product, the cart and the account page show «قيد التحضير» to visitors. They answer 200, so link checks pass, and the real-store check's findings don't flag it either. Turn it off: `wp option update woocommerce_coming_soon no` (OWNER-RULES 5; the guideline's `demo-data.php` does it). All four عطور sites had it on until 2026-12-12; look at a logged-out product page, not only the home page.
- **Rebuilding a library site to the guideline over an earlier build.** Learned on the عطور sites, 2026-12-12 (`clients/otour/build/guideline/`):
  - **Back up, then reuse the earlier posts.** `tpl.php` replaces the trees of the header, footer, home page, shop and product templates and the store pages it built before (step `backup` first). It makes no second set.
  - **The site's class prefix is stored once** (option `breakdance_mcp_css_prefix`, set by the first `insert-stylesheet` that passes `css_prefix`). A rebuild with a new prefix must record it again (`breakdance_mcp_set_css_prefix('abr')`), or `get-css-selectors` keeps naming the old one. Check first that no other library site uses it (all 114 sites checked on 2026-12-12).
  - **Breakdance keeps global blocks published.** `wp_update_post` to draft and `breakdance/change-post-status` both answer success and leave it published. OWNER-RULES 4 forbids deleting them. An old card block stays, and so do the classes it uses; delete every other old rule by id after a backup (`tpl.php`, step `clean`).
  - **Old rules leak into the store.** A store import copies every global class, used or not. The first build's rules held hex colours and tag-level resets (`body`, `h1` …) that override the seeded type. After the clean-up the exported classes hold no colour literal.
  - **To neutralise one value in a rule you must keep,** re-import the rule: `insert-stylesheet` replaces that breakpoint's properties instead of merging (`.daroud-card { background-color: var(--store-surface); }`).
- **Shop title without «الأرشيف:» in html-to-page:** `<h1 bd-bind="archive_title" bd-params='{"disable_prefix":"1"}'>`. Category pages then show the bare category name.
- **A bound category image needs a condition.** In a terms loop, `<img bd-src="woocommerce_category_image">` prints WooCommerce's placeholder for a category with no photo. Give it a `dynamic-data` "is not empty" condition on the same field (`tpl.php`, step `conds`), so the tile stays a plain box.
- **`glowply/add-website` with `thumbnail_url` stores it as the entry's `meta.thumbnailUrl`,** as OWNER-RULES 2 asks: no separate edit of `gwm_inactive_entries` is needed (checked 2026-12-12).
- **Without Node on the computer:**
  - Run template-guideline's colour and type engines unchanged in headless Chrome (`clients/otour/build/guideline/tools/gtool.sh`, with `TG` set to a copy of the checkout).
  - Run the real-store check's page scripts the same way (`rs-make.sh`, then `rs.ps1` per page).
- **`ssh` inside a `while read` loop reads the loop's own input** and ends it after the first line. Use `ssh -n`.
- **The shop and related-product rows show one product per row on phones unless you set it.** `bd-woo="shop"` (`EssentialElements\Wooshoppage`) and `bd-woo="related-products"` (`EssentialElements\RelatedProducts`) keep WooCommerce's phone default of 1, so a nine-product shop is a very long page. Set `products_per_row` (and `between_products`) with `edit-post`: at `design.products_list.layout` for the shop, `design.layout` for related products, the same as the home rows' `design.layout`. The عطور sites use 4 / 3 / 2 (base, tablet portrait, phone landscape).
- **A portrait photo looks narrow in the product gallery, on purpose.** The gallery takes `--store-media-ratio` (1/1) with `contain` on the page background (template-guideline BASE-KIT, decision 13), so it shows margins at its sides. That's not a bug to fix in the template; square packshots fill it. The five-colour عطور sites do the same by hand: a square slide on Surface with the whole photo (`kit/base.css`), and square cropped thumbnails.
- **Make every photo slot take any photo** (owner, 2026-12-13). Merchants upload whatever they have: a portrait phone photo, a square packshot, a transparent cut-out. Never design a frame that only works with one photo size.
  - Give each photo a fixed-shape frame (`aspect-ratio`, or a sized grid area) and `object-fit: cover`.
  - Keep frames between 4:5 and 1:1 where the design allows; very tall or very wide frames crop most photos badly.
  - Put `background-color: var(--store-surface)` (on a five-colour template, `var(--bde-palette-surface)`) on the photo, so a transparent packshot sits inside the frame instead of floating. A `store-scheme-media` card has no surface; its scrim is the frame there.
  - **Test it:** a page script swaps every photo (set `src`, remove `srcset` and `sizes`) for a 16:9 photo in portrait frames, a 9:16 photo in landscape ones, then a transparent PNG. Look at 1440 and 390. The عطور build's version is in the README, "Checks".
- **No ability changes a picker entry's thumbnail.** The library offers only `glowply/add-website` and `glowply/set-websites-active`, so after a design change the old thumbnail stays until someone updates it by hand. Do it as template-guideline OWNER-RULES 2 says: capture the logged-out home page at 1440 (clear the browser's cookies first, or a cart count shows), import it on the main site with `wp media import --porcelain`, then change only that entry's `meta.thumbnailUrl` in `wp-content/glowply_websites.json`, after a copy. `clients/otour/build/guideline/tools/setthumb.php` does the last part and refuses any other change.
- **The real-store check's test store must hold only the check's own products.** On 2026-12-12 donotremovetest had two «GLO-268» products from someone else's test, so the check refuses to run there. Ask the owner; never delete them.
- **Drawings taken from an owner's HTML prototype:** save each inline `<svg>` (and any `<symbol>` it uses, inlined into its `<defs>`) as a standalone file with its literal colours, and use it as an image. They're pictures, so they don't go through the colour tokens. Example: `clients/elbarry-library/content/art/`.

## An owner's HTML prototype built as it is (no store tokens)

Learned on the four عطور sites, 2026-12-10 (`clients/otour/build/`: `gen.php` turns a prototype into the builder's HTML and CSS, `build.php` builds it step by step).

- **A new library subsite shows an empty front page until the theme is off.** `breakdance_is_theme_disabled` must be the string `'true'`, and `template_root` / `stylesheet_root` must point at the builder's `plugin/themeless/themes` folder, as on the working library sites (`setup.php`, `fixtheme.php`).
- **Run `wp … eval-file` from `~/public_html`.** From another folder it stops with "This does not seem to be a WordPress installation".
- **The builder's per-element CSS (`post-N.css`) loads after `selectors.css`.** At equal weight the element's default wins, so give your rule one more class than it has.
- **A lone `border-color` is dropped on import** when the rule sets no border width. Write it through a variable: `border-color: var(--x-keep, #e4d9ce)`.
- **A sticky header with `backdrop-filter` traps the mini cart drawer and the search panel.** The filter makes the header the containing block of every `position: fixed` element inside it, so the drawer opens only as tall as the header. Put the blur and the see-through colour on `.header::before` (`content: ""; position: absolute; top/right/bottom/left: 0; z-index: -1`). It looks the same.
- **The shop parts read `--bde-woo-*` variables that are worked out once, at `:root`.** Setting `--bde-body-font-family` or `--bde-brand-primary-color` on a section doesn't reach the cart table, checkout fields or notices: they stay in system-ui and blue. Set the `--bde-woo-*` names themselves on the section: `typography__size-*-font-family`, `buttons-and-links__text-link-color`, `tables__*`, `forms__*`, `notices__*`, `payment-box-*` (`gen.php`, `$brandVars`).
- **The shop's title prints «الأرشيف: المتجر» and «التصنيف: …».** Bind it with `bd-bind="archive_title" bd-params='{"disable_prefix":true}'`. Through `edit-post` the shortcode must use single quotes: `[breakdance_dynamic field='archive_title' disable_prefix='true']`.
- **WooCommerce sets `.product_title { text-align: left }`.** An RTL product title then sits at the far end. Set `text-align: start` on your title class, with two classes.
- **The gallery shows the photo whole (`object-fit: contain`) inside its box.** The element's own rule is `.bde-swiper-N .bde-swiper__slide > img`; cover-crop with three classes: `.pdp-gallery .bde-swiper__slide .bde-swiper__image { width: 100%; height: 100%; object-fit: cover }`.
- **Each `bd-loop` in an html-to-page call makes its own Global Block,** even when the card is the same. Point the other loops at the first block (`content.repeated_block.global_block`) and delete the copies, so the card is edited once (`build.php`, steps `cards`, `shop`, `product`).
- **Related products in a hand-made card:** `bd-loop="products" bd-query='{"source":"related","includeByTaxonomies":["product_cat"],"postsPerPage":4}'`.
- **An optional text from a custom field** (a badge, a note) shows only when it's filled: `set-element-conditions` with `ruleSlug: "dynamic-data"`, `operand: "is not empty"` and the binding's own `text_dynamic_meta`.
- **The loop cart button** inside a card: `.card-add.bde-woo-loop-cart-button a.button.button` beats the builder's defaults; reset what it brings (padding, width, text-transform, the spinner `::before`).
- **A phone menu that drops below the header bar, as prototypes draw it:** make the menu's wrappers `display: contents` so the list joins the bar's grid as a full-width second row, and give the list `transition: none`; the menu's script then opens and closes it at once.
- **Comparing with a prototype:** force `img[loading=lazy]` to eager and wait for every image and font before measuring, or heights come out wrong at 390 and 320.
- **WooCommerce's own pages** (Cart, Checkout, My account) take a root Section with `edit-post` even with no builder data yet.
- **Keep the prototype's cascade when merging its CSS by breakpoint.** In the prototype a later rule for the same selector (`.logo{font-size:40px}` after a phone rule of 26px) wins at every width. The builder writes each breakpoint after the base rules, so the phone value would win. Write the later value into the narrower breakpoints too (`gen.php`, `$shadow`).
- **A re-import keeps a breakpoint value it isn't given.** An empty rule doesn't clear it. To undo a value, write the value you want there.
- **Checkout fields and the payment area sit inside `.bde-global-css-vars`,** which declares the `--bde-woo-*` names again from the page's values (white fields on a dark design). Set the design's values on `.scope .bde-global-css-vars` as well as on the scope.
- **The product tabs draw their own frame:** `.bde-accordion--bordered` sets `--bde-accordion-border-color` (light grey), `-width` (2px) and `-radius` on itself. Override them with one more class.
- **The loop cart button has no text setting.** To show a prototype's own words («أضف إلى الحقيبة»), set `font-size: 0` on `… a.button.product_type_simple` and put the words in its `::after` `content`. Other product kinds keep the store's words, which say what the button does there.
- **A box whose children are only small inline tags** (`<li><b>١</b><span>…</span><small>…</small></li>`) comes out with them inside one unnamed `div.bde-f-text`, so a flex column runs them on one line. Put `display: contents` on that wrapper, aimed at the box itself (`.x > div.bde-f-text`, or `.parent > li > div.bde-f-text` for a box with no class). Don't aim it at every flex box's `.bde-f-text` children: headings, paragraphs and the builder's own text elements (a span with a design class, a price) carry the same class and would lose their box. Sometimes the builder makes each span its own text block instead, with no wrapper, so keep the `div`.
- **An SVG drawn in `background-image: url("data:…")` loses its quotes on import,** and its spaces and `'` then break it (no pattern). Percent-encode `'`, spaces and brackets inside the URL. `mask-image` keeps its quotes.
- **A re-import never removes a rule,** nested rules included (`.x > .y` is stored under `.x` as `& > .y`). To take back a rule you imported by mistake, delete it by id: `get-css-selectors` with `include_properties` lists the nested ones with their ids, and `delete-css-selectors` takes those ids (`clients/otour/build/unwrap.php` does it for one pattern, after a dry run).
- **Related products are empty for a product alone in its category,** and the loop still renders (a blank box under its heading). `.section:has(.products):not(:has(.card)) { display: none }` imports fine and hides it.
- **An empty product loop renders a blank box.** The posts loop's own fallback is `content.repeated_block.advanced.when_empty`: the id of a global block (made with `create-reusable-global-block`, filled with `html-to-page`) that renders inside the loop instead of the items. On a grid loop give it `grid-column: 1 / -1` (`build.php`, step `empty`).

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
