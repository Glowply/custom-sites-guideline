# مكتبة البري: moving the build to its own library site

The owner looks for a client template as its own library subsite, like 7s-digital-book, rona and the
others (OWNER-NOTES, 2026-12-07). The first build went onto a page of the library's main site
(blog 1, page 361), where it can't be found. This folder rebuilds it on
**https://glowplylibrary.com/elbarry-library/** and adds the client's books and categories there.

## Status (2026-12-07)

**Waiting: the subsite doesn't exist yet.** This session's permission check refused `wp site create`
on the shared network. Nothing was written to the library for this step. The export (read-only) ran,
and the scripts below are ready and pass `php -l`.

## The steps

| Step | What | Writes to |
|---|---|---|
| 1 | `export-main.php` (read-only) → `main.json`: posts 361, 363, 365, 367, 371, 378, 383, 389 (raw meta), the design options and the hero drawing | nothing |
| 2 | Create the subsite. Either Network Admin → Sites → Add New, or `wp site create --slug=elbarry-library --title="مكتبة البري"`. Then set it up like the other templates: theme `breakdance-zero`, `breakdance_is_theme_disabled` true, `woocommerce_currency` EGP, `woocommerce_currency_pos` right_space (as on the store), `woocommerce_price_num_decimals` 0 | the network (a new site) |
| 3 | `make-site.php`: the hero drawing, global settings, Variables, selectors and seed options; the five Global Blocks, header, footer (everywhere) and home page (front page). Block ids and the hero's id and URLs are remapped | the new subsite only |
| 4 | `node make-catalog.mjs catalog.json` (the store's public Store API, read-only), then `catalog.php`: the two categories with the mockup's drawings (`art/`) as category images, and the four books | the new subsite only |
| 4b | **Rule 7 fix:** the header's category bar (loop 116 repeating block 367) and the footer's category column (loop 103 repeating block 371) are loops that repeat a Global Block. OWNER-RULES rule 7 says a category menu is the builder's Menu element. Rebuild both as Menu elements (home, the two categories, all books) on the subsite. This was missed in the first build | the new subsite only |
| 5 | The main site's page 361 to draft, since the subsite now owns `/elbarry-library/`. It's this session's own page; nothing else on the main site is touched | blog 1, page 361 |
| 6 | Check: logged out, 1440, 390 and 320; home, a category, a book | nothing |

Copy `main.json`, `catalog.json` and `art/*.png` to `~/elbarry-site/` on the library first.
`main.json` and `catalog.json` stay off git (`catalog.json` holds the client's own book copy).

```sh
ssh <library> 'cd public_html && wp eval-file -' < export-main.php > main.json
scp main.json catalog.json <library>:elbarry-site/ && scp art/*.png <library>:elbarry-site/art/
ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < make-site.php
ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < catalog.php
```

Both scripts refuse to run on the main site or twice. They keep what they made in options
`glowply_elbarry_site` and `glowply_elbarry_catalog`.

## What the store's books are (read 2026-12-07, public Store API)

| Book | Category | Price | Sale |
|---|---|---|---|
| هاتف الوداعات الأخيرة | أدب مترجم | 200 | 150 |
| كتاب أبي الذي أكره | علم نفس | 120 | 100 |
| أونستو | أدب مترجم | 150 | 130 |
| كل أزرق السماء | أدب مترجم | 175 | 150 |

The categories are أدب مترجم (3 books) and علم نفس (1), in that order, with no images on the store.
On the library they get the mockup's drawings (`content/art/category-books.svg`,
`category-psychology.svg`, rendered to `art/*.png` at 600×390). The store itself is not touched.
