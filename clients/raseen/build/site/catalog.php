<?php
/**
 * RASEEN library subsite (glowplylibrary.com/raseen/): the photos, categories and products of the owner's
 * file (clients/raseen/content/PRODUCTS.md), so the template's loops have what the file shows. Library only:
 * a store import brings no products or categories.
 *  - Photos come from ~/raseen-site/ (the private/photos files, scp'd there first). Product photos are cut
 *    to the card's 4:5 at the file's object-position, category photos to the band's 118x150, so the build
 *    shows them centred exactly as the file did. Hero, feature and wordmark go in as they are.
 *  - Categories: the file's four, in its order (term meta "order", the merchant's drag order). The band's
 *    line is the category description; its link text is the term field glowply_band_cta.
 *  - Products: simple, EGP; the card's tag and colour count are the product fields glowply_card_tag and
 *    glowply_card_colors. Products 5-8 are featured («الأفضل من رصين»); 1-4 are the newest («وصل حديثاً»).
 *  - The wordmark becomes this site's logo (glowply_site_elements), as on the other library sites.
 * Writes the ids to the option glowply_raseen_catalog. Refuses to run twice, or on the main site.
 *
 *   scp -r ../../private/photos <library>:raseen-site
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/raseen/ eval-file - --user=1' < catalog.php
 */
if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite, not the main site');
}
if (get_option('glowply_raseen_catalog')) {
    WP_CLI::error('Already done: ' . wp_json_encode(get_option('glowply_raseen_catalog')));
}
$colors = get_option('glowply_template_colors');
if (!is_array($colors) || ($colors['file']['template'] ?? '') !== 'raseen') {
    WP_CLI::error('This is not the raseen template site');
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = getenv('HOME') . '/raseen-site';
$images = json_decode(file_get_contents("$dir/images.json"), true);
$alt_of = array();
foreach ($images as $im) {
    $alt_of[$im['file']] = $im['alt'];
}
$record = array('at' => gmdate('c'), 'media' => array(), 'terms' => array(), 'products' => array());
$save = function () use (&$record) {
    update_option('glowply_raseen_catalog', $record, false);
};

/** Adds $file to the media library, cut to $ratio (w/h) at object-position $px,$py (0..1) when given. */
$add = function ($file, $title, $ratio = null, $px = 0.5, $py = 0.5) use ($dir, $alt_of, &$record, $save) {
    $src = "$dir/$file";
    if (!is_file($src)) {
        WP_CLI::error("Missing $src");
    }
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $tmp = wp_tempnam($file);
    if ($ratio) {
        $ed = wp_get_image_editor($src);
        if (is_wp_error($ed)) {
            WP_CLI::error("$file: " . $ed->get_error_message());
        }
        $s = $ed->get_size();
        $w = $s['width'];
        $h = $s['height'];
        if ($w / $h > $ratio) {
            $cw = (int) round($h * $ratio);
            $ch = $h;
            $x = (int) round(($w - $cw) * $px);
            $y = 0;
        } else {
            $cw = $w;
            $ch = (int) round($w / $ratio);
            $x = 0;
            $y = (int) round(($h - $ch) * $py);
        }
        if ($cw !== $w || $ch !== $h) {
            $r = $ed->crop($x, $y, $cw, $ch);
            if (is_wp_error($r)) {
                WP_CLI::error("$file crop: " . $r->get_error_message());
            }
        }
        $saved = $ed->save($tmp . '.' . $ext);
        if (is_wp_error($saved)) {
            WP_CLI::error("$file save: " . $saved->get_error_message());
        }
        @unlink($tmp);
        $tmp = $saved['path'];
        WP_CLI::log("$file: {$w}x{$h} -> {$cw}x{$ch} at $x,$y");
    } else {
        copy($src, $tmp);
    }
    $id = media_handle_sideload(array('name' => 'raseen-' . preg_replace('/^\d+-/', '', $file), 'tmp_name' => $tmp), 0, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        WP_CLI::error("$file: " . $id->get_error_message());
    }
    update_post_meta($id, '_wp_attachment_image_alt', $alt_of[$file] ?? '');
    $record['media'][$file] = $id;
    $save();
    return $id;
};

// 1. Page photos and the wordmark, as they are.
$add('01-hero-model.webp', 'رصين: صورة الهيرو');
$add('09-feature-portrait.webp', 'رصين: صورة «روح جديدة»');
$logo = $add('14-logo-wordmark.png', 'رصين');
update_post_meta($logo, '_wp_attachment_image_alt', 'رصين');

// 2. Categories, in the file's order. The band shows the ones with a photo.
$cats = array(
    'shirts' => array('قمصان', 'قصّات مرتّبة لكل يوم.', 'تسوّق القمصان', '02-cat-shirts.webp', 0.35),
    'suits-blazers' => array('بدل وبليزرات', 'حضور أنيق للمناسبات والعمل.', 'تسوّق البدل', '03-cat-suits.webp', 0.30),
    'trousers' => array('بناطيل', '', '', null, 0),
    'basics' => array('الأساسيات', 'قطع بسيطة تكمّل أي إطلالة.', 'تسوّق الأساسيات', '04-cat-basics.webp', 0.30),
);
$term = array();
$order = 0;
foreach ($cats as $slug => list($name, $desc, $cta, $photo, $py)) {
    $t = wp_insert_term($name, 'product_cat', array('slug' => $slug, 'description' => $desc));
    if (is_wp_error($t)) {
        WP_CLI::error("Category $name: " . $t->get_error_message());
    }
    $tid = (int) $t['term_id'];
    update_term_meta($tid, 'order', $order++);
    if ($cta !== '') {
        update_term_meta($tid, 'glowply_band_cta', $cta);
    }
    if ($photo) {
        update_term_meta($tid, 'thumbnail_id', $add($photo, "رصين: $name", 118 / 150, 0.5, $py));
    }
    $term[$slug] = $tid;
    $record['terms'][$slug] = $tid;
    $save();
    WP_CLI::log("Category «{$name}»: $tid");
}

// 3. Products, oldest first, so 1-4 are the newest.
$products = array(
    // n => name, price, sale price, tag, colours, category, photo, object-position y
    8 => array('قميص أبيض أوفرسايز', 790, null, '', 'لونان', 'shirts', '13-best-4-white-shirt.webp', 0.30),
    7 => array('طقم هودي وكارجو بيج', 1850, null, '', '3 ألوان', 'trousers', '12-best-3-cargo-set.webp', 0.12),
    6 => array('هودي أسود قطن ثقيل', 1150, 980, 'خصم 15%', 'لونان', 'basics', '11-best-2-hoodie.webp', 0.10),
    5 => array('تيشيرت أسود أوفرسايز', 450, null, '', '5 ألوان', 'basics', '10-best-1-tshirt.webp', 0.12),
    4 => array('جاكيت كاجوال أبيض', 1850, null, '', 'لون واحد', 'suits-blazers', '08-new-4-white-jacket.webp', 0.25),
    3 => array('سويت شيرت قطن ثقيل', 990, null, 'جديد', '4 ألوان', 'basics', '07-new-3-sweatshirt.webp', 0.35),
    2 => array('جاكيت شامواه', 2450, null, '', 'لونان', 'suits-blazers', '06-new-2-suede-jacket.webp', 0.50),
    1 => array('قميص أسود كلاسيك', 890, null, 'جديد', '3 ألوان', 'shirts', '05-new-1-shirt-black.webp', 0.40),
);
$base = time() - 3600;
foreach ($products as $n => list($name, $price, $sale, $tag, $colours, $cat, $photo, $py)) {
    $p = new WC_Product_Simple();
    $p->set_name($name);
    $p->set_status('publish');
    $p->set_catalog_visibility('visible');
    $p->set_regular_price((string) $price);
    if ($sale !== null) {
        $p->set_sale_price((string) $sale);
    }
    $p->set_featured($n >= 5);
    $p->set_category_ids(array($term[$cat]));
    $p->set_image_id($add($photo, $name, 4 / 5, 0.5, $py));
    $p->set_date_created($base - $n * 60);
    $pid = $p->save();
    if (!$pid) {
        WP_CLI::error("Product $name not saved");
    }
    if ($tag !== '') {
        update_post_meta($pid, 'glowply_card_tag', $tag);
    }
    update_post_meta($pid, 'glowply_card_colors', $colours);
    $record['products'][$n] = $pid;
    $save();
    WP_CLI::log("Product $n «{$name}»: $pid");
}

// 4. The wordmark is this site's logo (width: the file's 30px wordmark, 153.48 css px).
$el = get_option('glowply_site_elements', array());
$el = is_array($el) ? $el : array();
if (!empty($el['logo']['image_url'])) {
    WP_CLI::warning('A logo was already set; left as it is: ' . $el['logo']['image_url']);
} else {
    $el['logo'] = array('image_id' => $logo, 'image_url' => wp_get_attachment_url($logo), 'width' => 153, 'link' => 'home', 'custom_link' => '');
    update_option('glowply_site_elements', $el);
}
$save();
WP_CLI::success('Catalogue: ' . wp_json_encode($record));
