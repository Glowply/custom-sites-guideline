// After the owner's "products don't open" report (2026-12-12), for a store import that keeps working:
// - «الأفضل من رصين» (loop 136 on the home page): the featured products, as before; on a store with no featured
//   product yet, its best sellers instead, so the row is never empty. On the library nothing changes (4 featured).
// - Product page reviews (tabs 111 on template 70): the review form inline, in WooCommerce's Arabic, instead of
//   Breakdance's modal button, which reads «Write a review» in English.
// Also done by hand that day, on the RASEEN library site only: woocommerce_coming_soon = no (it was "yes", so
// logged-out visitors got «متجرنا قيد العمل» on every shop, category and product page; every other library site has "no").
import { run, made, save } from './lib.mjs';
if (made.fix4) { console.log('fix-4 already ran'); process.exit(0); }
const php = `$featured = array_map( 'intval', wc_get_featured_product_ids() );
$args = [
    'post_type'           => 'product',
    'post_status'         => 'publish',
    'posts_per_page'      => 4,
    'ignore_sticky_posts' => true,
    'tax_query'           => [ [ 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => [ 'exclude-from-catalog' ], 'operator' => 'NOT IN' ] ],
];
if ( $featured ) {
    return $args + [ 'post__in' => $featured, 'orderby' => 'date', 'order' => 'DESC' ];
}
// No featured product yet: the best sellers, so the row is never empty.
return $args + [ 'meta_key' => 'total_sales', 'orderby' => [ 'meta_value_num' => 'DESC', 'date' => 'DESC' ] ];`;
const home = run('breakdance/edit-post', { post_id: made.home, operations: [{ op: 'update', payload: { element_id: 136, properties: { content: { query: { query: { active: 'php', php } } } } } }] });
console.log('home', JSON.stringify(home.results));
made.fix4 = { at: new Date().toISOString(), tabsModalOff: true }; save(); console.log('done');
