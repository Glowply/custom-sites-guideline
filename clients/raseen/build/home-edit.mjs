// Home 46, after html-to-page: the hero and feature photos from the media library (hero eager), and the
// category band's terms loop in PHP query mode: product_cat, top level, not empty, only categories with a
// photo (the band is photo + text), without the default category, the merchant's order, at most 3 (the file's
// band). The two product rows keep html-to-page's queries: 4 newest; 4 featured, newest first.
import { run, made, save } from './lib.mjs';
if (made.homeEdit) { console.log('home already edited'); process.exit(0); }
const HERO_IMG = 106, BAND_LOOP = 117, FEATURE_IMG = 130;
const img = (id, alt, lazy) => ({ content: { image: { from: 'media_library', media: { id }, size: 'full', alt: 'custom', custom_alt: alt, lazy_load: lazy } } });
const termQuery = `return [
    'taxonomy'   => 'product_cat',
    'parent'     => 0,
    'hide_empty' => true,
    'exclude'    => [ (int) get_option( 'default_product_cat' ) ],
    'meta_query' => [ [ 'key' => 'thumbnail_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ] ],
    'orderby'    => 'menu_order',
    'order'      => 'ASC',
    'number'     => 3,
];`;
const r = run('breakdance/edit-post', { post_id: made.home, operations: [
  { op: 'update', payload: { element_id: HERO_IMG, properties: img(13, 'موديل يرتدي معطفاً طويلاً وكاب', false) } },
  { op: 'update', payload: { element_id: FEATURE_IMG, properties: img(14, 'بورتريه أبيض وأسود لموديل بجاكيت أسود', true) } },
  { op: 'update', payload: { element_id: BAND_LOOP, properties: { content: { query: { load_terms_by_query: true, term_query: termQuery } } } } },
] });
console.log(JSON.stringify(r));
made.homeEdit = { at: new Date().toISOString() }; save();
