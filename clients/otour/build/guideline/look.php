<?php
// Read-only: builder posts, featured and on-sale counts, edit-post ops.
global $wpdb;
foreach ($wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_breakdance_data'") as $id) { $p = get_post($id); if ($p) { echo "  $id {$p->post_type} {$p->post_status} «{$p->post_title}» ", strlen((string) get_post_meta($id, '_breakdance_data', true)), "\n"; } }
echo '  products: ', count(wc_get_products(['limit' => -1, 'return' => 'ids'])), ' featured: ', count(wc_get_featured_product_ids()), ' sale: ', count(wc_get_product_ids_on_sale()), "\n";
echo '  pages: cart ', wc_get_page_id('cart'), ' checkout ', wc_get_page_id('checkout'), ' account ', wc_get_page_id('myaccount'), ' shop ', wc_get_page_id('shop'), ' front ', get_option('page_on_front'), "\n";
if (getenv('OT_OPS')) { $a = wp_get_ability('breakdance/edit-post'); echo substr(wp_json_encode($a->get_input_schema()), 0, 2500), "\n"; }
