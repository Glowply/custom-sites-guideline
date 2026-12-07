<?php
/**
 * El Barry library subsite, after make-site.php and catalog.php. Two fixes:
 *  1. Links. The build's links were site-relative ("/shop/", "/cart/"): right on a store at its domain
 *     root, but on a library subsite they lead to the library's main site. They become this site's
 *     absolute URLs; a store import rewrites library URLs to the store's (the 7S route).
 *  2. OWNER-RULES rule 7. The header's category bar (home link, terms loop, all-books link) and the
 *     footer's category column (all-books link, terms loop) become Menu elements (MenuBuilder with
 *     MenuLinks): home, each category, all books. They never collapse into a drawer (show_at "never"):
 *     the bar scrolls sideways on phones, as approved. Their look is menus.css (insert it first).
 * Post ids are this site's (make-site.php's record). The trees before are kept in the record
 * (option glowply_elbarry_menus), for undo. Refuses to run twice.
 *
 *   ssh <library> 'cd public_html && wp --url=https://glowplylibrary.com/elbarry-library/ eval-file - --user=1' < menus.php
 */
use function Breakdance\Data\get_global_option;
use function Breakdance\Data\set_meta;

if (get_current_blog_id() === 1) {
    WP_CLI::error('Run this on the subsite, not the main site');
}
if (get_option('glowply_elbarry_menus')) {
    WP_CLI::error('Already done at ' . get_option('glowply_elbarry_menus')['at']);
}
$site = get_option('glowply_elbarry_site');
if (!$site) {
    WP_CLI::error('make-site.php has not run here');
}
$header = $site['posts'][363];
$footer = $site['posts'][365];
$home = $site['posts'][361];

$sel = array();
foreach (get_global_option('oxy_selectors_json_string') ?: array() as $s) {
    $sel[$s['name']] = $s['id'];
}
foreach (array('glowplylib-hdr-menu', 'glowplylib-ftr-menu', 'glowplylib-mnu-home', 'glowplylib-mnu-all') as $n) {
    if (empty($sel[$n])) {
        WP_CLI::error("Selector $n missing: insert menus.css first");
    }
}

$record = array('at' => gmdate('c'), 'before' => array());
$trees = array();
foreach (array($header, $footer, $home) as $id) {
    $data = json_decode(get_post_meta($id, '_breakdance_data', true), true);
    $record['before'][$id] = $data['tree_json_string'];
    $trees[$id] = $data['tree_json_string'];
}
update_option('glowply_elbarry_menus', $record, false);

// 1. Site-relative links become this site's URLs.
$base = home_url('/');
foreach ($trees as $id => $t) {
    $t = str_replace('"url":"\/', '"url":"' . str_replace('/', '\/', $base), $t, $a);
    $t = str_replace('"url":"/', '"url":"' . $base, $t, $b);
    $trees[$id] = $t;
    WP_CLI::log("post $id: " . ($a + $b) . ' links made absolute');
}

// 2. The menus. Categories as the loops showed them: top level, not empty, not the default one, merchant's order.
$terms = get_terms(array('taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'orderby' => 'menu_order',
    'exclude' => array((int) get_option('default_product_cat'))));
if (is_wp_error($terms) || !$terms) {
    WP_CLI::error('No categories to put in the menus');
}
$cats = array();
foreach ($terms as $t) {
    $cats[] = array('text' => $t->name, 'url' => get_term_link($t));
}
$shop = wc_get_page_permalink('shop');

$next_id = function ($tree) {
    $max = 0;
    $walk = function ($n) use (&$walk, &$max) {
        $max = max($max, (int) $n->id);
        foreach ($n->children ?? array() as $c) {
            $walk($c);
        }
    };
    $walk($tree->root);
    return $max + 1;
};
$link = function (&$id, $text, $url, $class = null) {
    $props = array('content' => array('content' => array('link' => array('type' => 'url', 'url' => $url), 'text' => $text)));
    if ($class) {
        $props['meta'] = array('classes' => array($class));
    }
    return json_decode(wp_json_encode(array('id' => $id++, 'data' => array('type' => 'EssentialElements\\MenuLink',
        'properties' => $props), 'children' => array())));
};
$menu = function (&$id, $class, $links) {
    $m = json_decode(wp_json_encode(array('id' => $id++, 'data' => array('type' => 'EssentialElements\\MenuBuilder',
        'properties' => array('design' => array('mobile_menu' => array('show_at' => 'never')),
            'meta' => array('classes' => array($class)))), 'children' => array())));
    $m->children = $links;
    return $m;
};
/** Replaces the children $old (ids, in order) of node $parent with $new. */
$swap = function ($tree, $parent, $old, $new) {
    $done = false;
    $walk = function ($n) use (&$walk, $parent, $old, $new, &$done) {
        if ((int) $n->id === $parent) {
            $ids = array_map(function ($c) {
                return (int) $c->id;
            }, $n->children);
            if ($ids !== $old) {
                WP_CLI::error("Node $parent holds " . implode(',', $ids) . ', expected ' . implode(',', $old));
            }
            $n->children = array($new);
            $done = true;
            return;
        }
        foreach ($n->children ?? array() as $c) {
            $walk($c);
        }
    };
    $walk($tree->root);
    if (!$done) {
        WP_CLI::error("Node $parent not found");
    }
};

// Header: node 120 held [home link 115, terms loop 116, all-books link 119].
$tree = json_decode($trees[$header]);
$id = $next_id($tree);
$links = array($link($id, 'الرئيسية', $base, $sel['glowplylib-mnu-home']));
foreach ($cats as $c) {
    $links[] = $link($id, $c['text'], $c['url']);
}
$links[] = $link($id, 'كل الكتب', $shop, $sel['glowplylib-mnu-all']);
$swap($tree, 120, array(115, 116, 119), $menu($id, $sel['glowplylib-hdr-menu'], $links));
$trees[$header] = wp_json_encode($tree, JSON_UNESCAPED_UNICODE);

// Footer: node 104 held [all-books link 102, terms loop 103].
$tree = json_decode($trees[$footer]);
$id = $next_id($tree);
$links = array($link($id, 'كل الكتب', $shop, $sel['glowplylib-mnu-all']));
foreach ($cats as $c) {
    $links[] = $link($id, $c['text'], $c['url']);
}
$swap($tree, 104, array(102, 103), $menu($id, $sel['glowplylib-ftr-menu'], $links));
$trees[$footer] = wp_json_encode($tree, JSON_UNESCAPED_UNICODE);

foreach ($trees as $pid => $t) {
    if (strpos($t, '"url":"/') !== false || strpos($t, '"url":"\/') !== false) {
        WP_CLI::error("post $pid still has a site-relative link");
    }
    set_meta($pid, '_breakdance_data', array('tree_json_string' => $t));
    \Breakdance\Render\generateCacheForPost($pid);
}
$record['menus'] = array('header' => count($cats) + 2, 'footer' => count($cats) + 1);
update_option('glowply_elbarry_menus', $record, false);
WP_CLI::success('Links absolute; menus: header ' . (count($cats) + 2) . ' links, footer ' . (count($cats) + 1) . ' links');
