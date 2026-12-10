# template/

The colour, type and layout files for template `raseen`, and their seeds (template-guideline's checkers, run from a copy).

- `colors.json`: the owner's palette (brand and button #111111, accent #BDBCB9, background white; pins for text #111111, muted #6A6864, border #D9D7D3 and button hover #333333) and three alternates (**assumed**). Three extras land on the file's own greys in the original palette: `store-x-stone` #DEDCD7 (header and hero), `store-x-band` #E6E4E2 (services strip, photo frames; the file has #E6E5E2), `store-x-soft` #BDBAB5 (soft text on the black bands). check-colors: every palette ok, 0 fail, 0 warn.
- `type.json`: Alexandria for headings and text, heading 700, strong 500. check-type: all pass.
- `layout.json`: card ratio 4/5, media ratio 1/1, section space 80px, radius 0.
- `seed.json`, `type-seed.json`: written by `check-colors.mjs colors.json --seed seed.json` and `check-type.mjs type.json --seed type-seed.json`.
- `derive.mjs`: prints every scheme's tokens for one palette and any failing check (`node derive.mjs <template-guideline/colors> colors.json [palette]`).
