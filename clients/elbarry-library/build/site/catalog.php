<?php
/**
 * Adds the client's books and categories to the El Barry library subsite, so the design shows real
 * products (library only: a template import carries no products, OWNER-NOTES "Huda"):
 *  - the two categories, each with its drawing from the approved mockup as the category image, in the
 *    order of how many books they hold;
 *  - the four books with the store's names, prices, sale prices, SKU, stock, descriptions, covers and
 *    categories, oldest first (so "newest first" matches the store).
 * Run once, on the subsite only, after make-site.php. Refuses on the main site, when a category of the
 * same name exists, and a second time (record: option glowply_elbarry_catalog).
 *
 *   node make-catalog.mjs catalog.json
 *   scp catalog.json art/*.png <library>:elbarry-site/   (art/ under elbarry-site/)
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < catalog.php
 */
if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite (--url=…/elbarry-library/), not the main site');
}
if (get_option('glowply_elbarry_catalog')) {
    WP_CLI::error('Already added: ' . wp_json_encode(get_option('glowply_elbarry_catalog')));
}
$dir = getenv('HOME') . '/elbarry-site';
$cat = json_decode(file_get_contents("$dir/catalog.json"), true);
if (!$cat || empty($cat['products']) || empty($cat['categories'])) {
    WP_CLI::error('catalog.json missing or empty');
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$record = array('at' => gmdate('c'), 'source' => $cat['source'], 'categories' => array(), 'products' => array(), 'media' => array());
$save = function () use (&$record) {
    update_option('glowply_elbarry_catalog', $record, false);
};

/** Sideloads a local file or a URL into the media library; returns the attachment id. */
$sideload = function ($src, $parent, $title) use (&$record, $save) {
    if (preg_match('#^https?://#', $src)) {
        $tmp = download_url($src, 60);
        if (is_wp_error($tmp)) {
            WP_CLI::error("Download $src: " . $tmp->get_error_message());
        }
    } else {
        $tmp = wp_tempnam(basename($src));
        copy($src, $tmp);
    }
    $id = media_handle_sideload(array('name' => basename(parse_url($src, PHP_URL_PATH)), 'tmp_name' => $tmp), $parent, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        WP_CLI::error("Import $src: " . $id->get_error_message());
    }
    $record['media'][] = $id;
    $save();
    return $id;
};

// 1. Categories, with their drawings.
foreach ($cat['categories'] as $c) {
    if (term_exists($c['name'], 'product_cat')) {
        WP_CLI::error("Category «{$c['name']}» already exists; nothing more written");
    }
}
$term_ids = array();
foreach ($cat['categories'] as $c) {
    $t = wp_insert_term($c['name'], 'product_cat');
    if (is_wp_error($t)) {
        WP_CLI::error("Category «{$c['name']}»: " . $t->get_error_message());
    }
    $term_ids[$c['name']] = $t['term_id'];
    $record['categories'][$c['name']] = $t['term_id'];
    $save();
    $img = $sideload("$dir/art/{$c['image']}", 0, $c['name']);
    update_post_meta($img, '_wp_attachment_image_alt', '');
    update_term_meta($t['term_id'], 'thumbnail_id', $img);
    update_term_meta($t['term_id'], 'order', (int) $c['order']);
    WP_CLI::log("category «{$c['name']}»: term {$t['term_id']}, image $img, order {$c['order']}");
}

// 2. Books, oldest first, a minute apart.
$n = count($cat['products']);
foreach ($cat['products'] as $i => $p) {
    $ids = array();
    foreach ($p['categories'] as $name) {
        if (!isset($term_ids[$name])) {
            WP_CLI::error("{$p['name']}: unknown category «{$name}»");
        }
        $ids[] = $term_ids[$name];
    }
    $prod = new WC_Product_Simple();
    $prod->set_name($p['name']);
    $prod->set_status('publish');
    $prod->set_catalog_visibility('visible');
    $prod->set_regular_price($p['regular_price']);
    if ($p['sale_price'] !== '') {
        $prod->set_sale_price($p['sale_price']);
    }
    if ($p['sku'] !== '') {
        $prod->set_sku($p['sku']);
    }
    $prod->set_description($p['description']);
    $prod->set_short_description($p['short_description']);
    $prod->set_category_ids($ids);
    if ($p['stock_quantity'] !== null) {
        $prod->set_manage_stock(true);
        $prod->set_stock_quantity((int) $p['stock_quantity']);
    }
    $prod->set_stock_status($p['in_stock'] ? 'instock' : 'outofstock');
    $prod->set_date_created(time() - 60 * ($n - $i));
    $id = $prod->save();
    $record['products'][$p['store_id']] = $id;
    $save();
    $gallery = array();
    foreach ($p['images'] as $k => $src) {
        $img = $sideload($src, $id, $p['name']);
        update_post_meta($img, '_wp_attachment_image_alt', $p['name']);
        if ($k === 0) {
            $prod->set_image_id($img);
        } else {
            $gallery[] = $img;
        }
    }
    $prod->set_gallery_image_ids($gallery);
    $prod->save();
    WP_CLI::log("book «{$p['name']}»: product $id, " . wc_price($prod->get_price()) . ', ' . implode(', ', $p['categories']));
}
$save();
WP_CLI::success('Added: ' . wp_json_encode($record));
