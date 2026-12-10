# mockups/

- **v1 (2026-12-10):** the owner's own home page file, unchanged («متغيرش فيه اي حاجه»). It lives in `../private/02-mens-fashion-RASEEN.html` (one self-contained file, photos built in; not committed because the photos are the owner's). REVIEWS.md has the checks and the list of template rules the build overrides to keep it unchanged.

| File | What |
|---|---|
| `home-v1-1440.png`, `home-v1-390.png`, `home-v1-320.png` | Full-page screenshots of the owner's file, headless Chrome |
| `build/shot.mjs` | Screenshots at 1440, 390 and 320, logged out, reporting sideways scroll, broken images and English (from El Barry) |
| `build/extract-images.mjs` | Takes the 13 photos out of the owner's file into `../private/photos/`, with their alt text and crop |

Rebuild the shots: `node build/shot.mjs ../private/02-mens-fashion-RASEEN.html home-v1 1440,390,320`.
