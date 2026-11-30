# What an AI can do on a client's store

A client's Glowply store is an ordinary WordPress + WooCommerce install running Breakdance and the
Glowply plugins. You get in over SSH and work with WP-CLI ([BUILD-NOTES.md](BUILD-NOTES.md),
"Getting in"). Pages, templates, styles and settings are built by calling **abilities**: named
operations the store itself registers, each with a JSON input schema.

This file is the map: how to see what a store offers, what the abilities are for, what they cannot
do, and what is off limits whatever the tooling allows. The rules it follows are in
[OWNER-RULES.txt](OWNER-RULES.txt); the stage that uses them is [PROCESS.md](PROCESS.md) stage 5.

## The switch

Abilities are off on a customer store by default. glowply-builder-patch pins Breakdance's
"Agents & MCP" access to false, so the `breakdance/*` and `glowply/*` abilities never register —
not over REST, and not in WP-CLI either — and a safety net unregisters them if anything slips
through. Only WordPress core's own abilities and other plugins' are left (about ten).

`define('GLOWPLY_ALLOW_AGENTS', true);` in wp-config.php brings them back for that one store:

```
wp config set GLOWPLY_ALLOW_AGENTS true --raw --type=constant
```

That is a write to wp-config on someone's store. Do it only when the prompt says you may
(START.md's "You may" line), after `wp db export` and a copy of wp-config, and say that you did.
Nothing else in the patch changes: the builder stays white-labelled.

## Seeing what a store actually offers

The store is the authority — versions differ, and plugins come and go:

```
tools/ssh-abilities.sh <user@host[:port]>          # every ability, read or write, with its label
tools/ssh-ability.sh  <user@host[:port]> breakdance/site-info
```

On Breakdance 3.0.1.2 with glowply-builder-patch 1.8.1 that is **74 abilities**: 68 `breakdance/*`
and 6 `glowply/*`, of which 37 only read and 37 write. Each one carries Breakdance's own
annotation (`readonly` or `destructive`), which `ssh-abilities.sh` prints as read/write. Before a
build call, read `breakdance/get-instructions`, and `breakdance/get-ecommerce-instructions` for
anything to do with the shop. They are required, and they are long.

## What the abilities are for

| What you want | Abilities |
|---|---|
| **Learn the site** (read) | `get-instructions`, `get-ecommerce-instructions`, `get-skill`, `site-info`, `get-settings`, `get-global-settings`, `preview-global-settings-css`, `get-breakpoints`, `get-media-sizes`, `get-post-css-files` |
| **Find things** (read) | `search-posts`, `get-post-details`, `get-post-tree`, `get-css-selectors`, `get-css-variables`, `get-element-slugs`, `get-element-schemas`, `get-element-css`, `get-template-conditions`, `get-element-conditions`, `search-condition-values`, `get-dynamic-fields`, `get-dynamic-data-categories`, `get-dropdown-options` |
| **Make a page, template or block** | `create-post`, `create-template`, `create-reusable-global-block`, `create-popup` |
| **Fill it** | `html-to-page` (the main one: semantic HTML + a `<style>` block, loops with `bd-loop`/`bd-bind`), `edit-post` (one element, one property) |
| **Style it** | `insert-stylesheet`, `insert-css-variables`, `set-global-settings` (the five palette entries and the fonts), `set-element-variable-overrides`, `delete-css-variables`, `delete-css-selectors` |
| **Decide where it shows** | `set-template-conditions` (also how you switch a template off: `disabled: true`), `set-element-conditions`, `set-popup-settings`, `set-home-page`, `change-post-status` |
| **Menus** | The builder's Menu element (`MenuBuilder` with `MenuLink` / `MenuDropdown`), never a loop repeating a global block (rule 7) |
| **Make it behave** | `set-element-animations`, `set-element-interactions`, `set-element-form` |
| **The WooCommerce PHP layer** | `get-woocommerce-templates`, `get-woocommerce-template`, `set-woocommerce-template`, `delete-woocommerce-template` |
| **Check your work** (read) | `preview-post`, `preview-element` |
| **Images** | `glowply/import-image` (a public https:// file into the media library, with Arabic alt text), `glowply/placeholder-image` |
| **Site-wide switches** | `set-settings`, `set-maintenance-mode`, `run-site-tool` — see "Never" below |
| **The client's own data** (read) | `get-form-submissions`, `get-form-submission`, `mark-submission-read`. These are real messages from real people: read one only when a build problem needs it, never copy them anywhere |
| **Prompts, not actions** | `design-system-init`, `report-bug` return text for you to read; they change nothing |

Two groups exist on the store but are not the path here:

- **Design library** (`list-design-libraries`, `get-design-library-item`, `insert-design-library-item`,
  `import-design-library-dependencies`, `import-design-library-site`). A custom site's design is the
  client's, made in stage 4 — not a design set pasted in. `import-design-library-site` imports a
  whole site; never point it at a client store.
- **Template seeding** (`glowply/seed-template-colors`, `-type`, `-layout`, `glowply/template-seed-status`).
  Those are for library templates in template-guideline, not for a client's site.

## What abilities cannot do, and what you use instead

| Job | Use |
|---|---|
| Products, categories, attributes, options, users | WP-CLI: `wp post`, `wp term`, `wp option`, `wp user`. A design that relies on categories brings them with it: create the missing ones under the design's exact names (rule 8), never rename or remove the merchant's own (rule 6) |
| Photos already on your computer | `scp` to the server, then `wp media import` (or `glowply/import-image` from a URL) |
| A backup | `wp db export`, plus a copy of wp-config.php |
| Testing add-to-cart with a variation | The WooCommerce Store API over HTTP (`/wp-json/wc/store/v1/cart/add-item` with the Nonce header). `?add-to-cart=` fails silently on stores |
| Screenshots, speed, visual checks | From your own computer: the Impeccable launcher's `shot`, `tools/speed.mjs` |
| Anything about the Glowply dashboard, apps, billing or provisioning | Not yours. It is a question for the owner |

## Never, on any client store

1. **Delete nothing.** Not pages, templates, global blocks, products, orders, media or users.
   A merchant's own products and categories are rule 6: never delete, trash or rename them, not
   when empty, not when they look like duplicates, and not because a tool would.
   Disable and replace instead (`set-template-conditions` with `disabled: true`,
   `change-post-status`): deletes here are permanent, and a switch-off takes a minute to undo.
2. **Leave the imported template alone.** The header, footer, shop and product templates and global
   blocks that came with the client's template stay as they are. Build your own next to them and
   switch theirs off.
3. **`run-site-tool`'s soft-reset, import-settings and replace-url overwrite data with no undo** —
   and so do `wp db reset`, `wp db import` and `wp search-replace`. Only when the owner asked for
   exactly that, after a backup, never to tidy up after yourself.
4. **Don't install, activate, deactivate or update any plugin or theme,** and don't touch the
   force-active MU plugin. Updates are blocked on purpose across the fleet.
5. **Don't touch the money or the customers.** Payments, shipping, tax, coupons, real orders,
   customer accounts and their emails are the client's. Don't change them, don't export them.
6. **Nothing visible to the client's public before they approve it** (proposed rules P1 and P5).
   On a live store, build on new pages and templates and swap after sign-off. `set-home-page`,
   `set-maintenance-mode` and publishing are swap-day calls.
7. **No client material to an outside service** (rule 3) — not in a stock-photo search, an image
   prompt or a URL. And nothing from `clients/*/private/` goes into a commit.
8. **Don't invent facts on the site** (P4): delivery times, returns, ratings and "since 2015"
   come from the brief or the client.

## The order a build actually goes in

From the Marsa build (`clients/marsa-coffee/build/README.md`), the calls that did the work:

1. `site-info`, `get-instructions`, `get-ecommerce-instructions`, `get-css-selectors` — read first.
2. `wp db export` + wp-config copy, then set `GLOWPLY_ALLOW_AGENTS`.
3. Products and media with WP-CLI (`data.php`), images with `glowply/import-image`.
4. `insert-stylesheet` for the design system, `set-global-settings` for the five palette entries and
   the fonts.
5. `create-template` for the header, footer, product and shop templates; `create-post` for the home
   page; `html-to-page` for every layout; `edit-post` for the properties HTML cannot express.
6. `set-template-conditions` to put them in place and to disable the imported ones;
   `set-home-page` last.
7. `preview-post`, then the real checks in a browser at 1440, 390 and 320, and `tools/speed.mjs`.

Write the params files with a script (`JSON.stringify`), never by hand: element slugs contain a
backslash, and hand-typed JSON breaks on it.

## Open questions for the owner

- **Does `GLOWPLY_ALLOW_AGENTS` come out again at handover?** It is a build switch. Leaving it on a
  live store leaves the abilities registered for anyone who can reach WP-CLI or an authenticated
  REST request. Nothing says to remove it yet.
- **Is it allowed on a live store at all,** or only on a test store and a staging copy?
