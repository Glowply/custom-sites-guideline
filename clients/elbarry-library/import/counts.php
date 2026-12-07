<?php
/**
 * Read-only. What the client's store holds, as JSON on stdout: the counts the owner asked for
 * (products, orders, media files) and a few more (categories, customers, the store's posts),
 * plus an md5 of every option, so a before/after diff shows which settings changed.
 *
 *   ssh <client> 'cd public_html && wp eval-file -' < counts.php > counts-before.json
 */
use Automattic\WooCommerce\Utilities\OrderUtil;

global $wpdb;
$by_status = function ($type) {
    $c = (array) wp_count_posts($type);
    return array_filter(array_map('intval', $c));
};

// Orders: HPOS table when it's on, posts otherwise. Both are reported when sync keeps the two.
$hpos = class_exists(OrderUtil::class) && OrderUtil::custom_orders_table_usage_is_enabled();
$orders = array('storage' => $hpos ? 'hpos' : 'posts');
if ($hpos) {
    $rows = $wpdb->get_results("SELECT status, COUNT(*) n FROM {$wpdb->prefix}wc_orders WHERE type = 'shop_order' GROUP BY status", ARRAY_A);
    $orders['by_status'] = array_column($rows, 'n', 'status');
} else {
    $orders['by_status'] = $by_status('shop_order');
}
$orders['total'] = array_sum(array_map('intval', $orders['by_status']));
$orders['refunds'] = $hpos
    ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders WHERE type = 'shop_order_refund'")
    : array_sum($by_status('shop_order_refund'));

// Media: attachments in the media library, and the files under uploads (sizes included), apart from
// the caches plugins write there (Breakdance's CSS, WooCommerce's logs), which change on their own.
$up = wp_get_upload_dir();
$files = 0;
$cache_files = array();
if (is_dir($up['basedir'])) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($up['basedir'], FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) {
            continue;
        }
        $top = strtok(ltrim(substr($f->getPathname(), strlen($up['basedir'])), '/'), '/');
        if (in_array($top, array('breakdance', 'wc-logs', 'woocommerce_uploads', 'cache'), true)) {
            $cache_files[$top] = ($cache_files[$top] ?? 0) + 1;
        } else {
            $files++;
        }
    }
}

$products = $by_status('product');
$out = array(
    'at' => gmdate('c'),
    'home' => home_url('/'),
    'products' => array('total' => array_sum($products), 'by_status' => $products,
        'variations' => array_sum($by_status('product_variation'))),
    'orders' => $orders,
    'media' => array('attachments' => array_sum($by_status('attachment')), 'media_files_in_uploads' => $files,
        'cache_files_in_uploads' => $cache_files),
    'categories' => (int) wp_count_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false)),
    'customers' => array(
        'users' => (int) (count_users()['avail_roles']['customer'] ?? 0),
        'lookup_table' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}wc_customer_lookup"),
    ),
    'design_posts' => array(),
    'options' => array(),
);
foreach (array('page', 'breakdance_template', 'breakdance_header', 'breakdance_footer', 'breakdance_block', 'breakdance_popup') as $t) {
    $out['design_posts'][$t] = array_sum($by_status($t));
}
$rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options}
    WHERE option_name NOT LIKE '\\_transient%' AND option_name NOT LIKE '\\_site\\_transient%'", ARRAY_A);
foreach ($rows as $r) {
    $out['options'][$r['option_name']] = md5($r['option_value']);
}
ksort($out['options']);
echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
