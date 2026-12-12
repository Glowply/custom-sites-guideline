<?php
/* عطور prototypes → Glowply library sites, step by step, with the builder's own abilities. After gen.php.
     OT_SLUG=<slug> OT_STEP=media|catalog|css|header|footer|home|cards|shop|product|pages|empty|fill (extracats, and slugs + relink for
     sites built before slugs came from names: see those steps) \
       wp --url=glowplylibrary.com/<slug>/ --user=glowply eval-file ~/otour-build/build.php
   Works only on its own library site (the one whose path is the slug, made for this design). Each step records
   what it made in <slug>/record.json and refuses to run twice. Adds only; changes nothing it did not make,
   except the site's home page setting (set-home-page) on this new site. */
if (!defined('WP_CLI') || !WP_CLI) { return; }
$slug = (string) getenv('OT_SLUG'); $step = (string) getenv('OT_STEP');
if (!$slug || get_current_blog_id() === 1 || trim(get_blog_details()->path, '/') !== $slug) { WP_CLI::error('wrong site'); }
$B = getenv('HOME') . "/otour-build"; $S = "$B/$slug"; $G = "$S/gen";
$cfg = (require "$B/sites.php")[$slug]; $P = $cfg['P'];
$recFile = "$S/record.json";
$rec = file_exists($recFile) ? (json_decode(file_get_contents($recFile), true) ?: []) : [];
$save = function () use (&$rec, $recFile) { file_put_contents($recFile, json_encode($rec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); };
$J = function ($x) { return wp_json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); };
$catalog = json_decode(file_get_contents("$G/catalog.json"), true);
$secs = json_decode(file_get_contents("$G/sections.json"), true);
$coll = $cfg['name_plain'];

function o_ab($name, $params) {
  $a = wp_get_ability($name);
  if (!$a) { throw new Exception("no ability $name"); }
  $r = $a->execute($params);
  if (is_wp_error($r)) { throw new Exception("$name: " . $r->get_error_message() . ' ' . wp_json_encode($r->get_error_data(), JSON_UNESCAPED_UNICODE)); }
  if (is_array($r) && !empty($r['warnings'])) { echo "  warnings from $name: ", wp_json_encode($r['warnings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; }
  return $r;
}
function o_tree($pid) { wp_cache_delete($pid, 'post_meta'); $d = json_decode((string) get_post_meta($pid, '_breakdance_data', true), true); return json_decode($d['tree_json_string'] ?? '', true); }
function o_sel_ids() {
  wp_cache_delete('breakdance_oxy_selectors_json_string', 'options');
  $raw = get_option('breakdance_oxy_selectors_json_string');
  $list = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
  if (is_string($list)) { $list = json_decode($list, true); }
  $map = []; foreach ((array) $list as $s) { if (!empty($s['name'])) { $map[ltrim($s['name'], '.')] = $s['id']; } }
  return $map;
}
// Nodes of a post (or of one element's subtree), in tree order, with class names.
function o_nodes($pid, $under = null) {
  $ids = array_flip(o_sel_ids()); $out = [];
  $walk = function ($n, $in) use (&$walk, &$out, $ids, $under) {
    $here = $in || ($under !== null && ($n['id'] ?? null) == $under);
    if (isset($n['data']) && ($under === null || ($in && $n['id'] != $under))) {
      $cls = array_map(function ($c) use ($ids) { return $ids[$c] ?? $c; }, (array) ($n['data']['properties']['meta']['classes'] ?? []));
      $out[] = ['id' => $n['id'], 'type' => $n['data']['type'], 'classes' => $cls, 'props' => $n['data']['properties'] ?? []];
    }
    foreach ($n['children'] ?? [] as $c) { $walk($c, $here); }
  };
  $t = o_tree($pid); if ($t) { $walk($t['root'], $under === null); }
  return $out;
}
function o_find($pid, $type = null, $class = null, $nth = 0, $under = null) {
  $hits = array_values(array_filter(o_nodes($pid, $under), function ($n) use ($type, $class) { return (!$type || $n['type'] === $type) && (!$class || in_array($class, $n['classes'], true)); }));
  if (!isset($hits[$nth])) { throw new Exception("post $pid: no node type=$type class=$class #$nth" . ($under ? " under $under" : '')); }
  return $hits[$nth];
}
function o_edit($pid, $ops) { return o_ab('breakdance/edit-post', ['post_id' => $pid, 'operations' => $ops]); }
function o_upd($id, $props) { return ['op' => 'update', 'payload' => ['element_id' => $id, 'properties' => $props]]; }
function o_ins($type, $parent, $props = []) { $p = ['element_type' => $type, 'parent_id' => $parent]; if ($props) { $p['properties'] = $props; } return ['op' => 'insert', 'payload' => $p]; }
function o_template($title, $postType, $type) {
  $r = o_ab('breakdance/create-template', ['title' => $title, 'post_type' => $postType, 'template_type' => $type, 'rule_groups' => [], 'disabled' => false]);
  $pid = (int) ($r['post_id'] ?? 0); if (!$pid) { throw new Exception('create-template: ' . wp_json_encode($r)); }
  return $pid;
}
function o_img($id, $media, $alt, $eager) {
  $img = ['from' => 'media_library', 'media' => ['id' => (int) $media], 'alt' => 'custom', 'custom_alt' => $alt];
  if ($eager) { $img['lazy_load'] = false; }
  return o_upd($id, ['content' => ['image' => $img]]);
}
function o_term_query($n) {
  return ['content' => ['query' => ['load_terms_by_query' => true, 'taxonomy' => 'product_cat', 'hide_empty' => false, 'limit' => $n,
    'term_query' => "return ['taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'menu_order', 'order' => 'ASC', 'number' => $n, 'exclude' => [(int) get_option('default_product_cat')]];"]]];
}
$vars = function () use (&$rec) {
  $v = ['{{HOME}}' => home_url('/'), '{{SHOP}}' => get_permalink(wc_get_page_id('shop')), '{{ACCOUNT}}' => wc_get_page_permalink('myaccount'), '{{CART}}' => wc_get_cart_url()];
  foreach ($rec['media'] ?? [] as $k => $id) { $v['{{IMGURL:' . $k . '}}'] = wp_get_attachment_url($id); }
  foreach ($rec['catalog']['categories'] ?? [] as $s => $id) { $v['{{CAT:' . $s . '}}'] = get_term_link((int) $id, 'product_cat'); }
  foreach ($rec['catalog']['extras'] ?? [] as $k => $id) { $v['{{PROD:' . $k . '}}'] = get_permalink((int) $id); }
  return $v;
};
$fill = function ($h) use ($vars) {
  $h = strtr($h, $vars());
  if (preg_match('/\{\{[A-Z_]+(:[^}]*)?\}\}/', $h, $m)) { throw new Exception("unfilled {$m[0]}"); }
  return $h;
};
$html = function ($pid, $h, $parent = null) use ($coll) {
  $p = ['post_id' => $pid, 'html' => $h, 'collection' => $coll]; if ($parent) { $p['parent_id'] = $parent; }
  return o_ab('breakdance/html-to-page', $p);
};
$cls = function ($names) {
  $ids = o_sel_ids(); $out = [];
  foreach ($names as $n) { if (!isset($ids[$n])) { throw new Exception("no selector .$n (import the CSS first)"); } $out[] = $ids[$n]; }
  return $out;
};

// Loops made on a store page show the home page's card: point them at that block and remove the copy just made.
$useCard = function ($pid, $blocks) use (&$rec) {
  $card = 0; foreach ($rec['done']['cards']['blocks'] ?? [] as $b) { if (strpos(get_the_title($b), 'بطاقة منتج') !== false) { $card = (int) $b; } }
  if (!$card) { throw new Exception('run the cards step first'); }
  $merged = [];
  foreach ($blocks as $b) {
    if ((int) $b['post_id'] === $card) { continue; }
    o_edit($pid, [o_upd($b['loop_element_id'], ['content' => ['repeated_block' => ['global_block' => $card]]])]);
    if (get_post_type($b['post_id']) === 'breakdance_block') { wp_delete_post($b['post_id'], true); $merged[] = [$b['post_id'] => $card]; }
  }
  return ['card' => $card, 'merged' => $merged];
};

if (!empty($rec['done'][$step])) { echo "step $step already done\n"; return; }
echo "== $step on ", home_url('/'), "\n";
try {
  switch ($step) {
    case 'media':
      // The prototype's photos, once each. Product photos the prototype shifts (object-position) are cropped to the
      // card's shape at that point, as the card can't shift each product's photo.
      require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
      $root = file_get_contents("$G/design.css");
      preg_match('/--card-ratio:(\d+)\/(\d+)/', $root, $cr); $ratio = $cr[1] / $cr[2];
      $want = []; // img => [alt, pos|null]
      foreach ($secs['sections'] as $s) { foreach ($s['images'] as $im) { $want[$im['img']] = [$im['alt'], null]; } }
      foreach (array_merge($secs['header_images'], $secs['footer_images']) as $im) { $want[$im['img']] = [$im['alt'], null]; }
      foreach ($catalog['categories'] as $c) { $want[$c['img']] = [$c['alt'], null]; }
      foreach ($catalog['rows'] as $row) { foreach ($row as $p) { $want[$p['img']] = [$p['alt'], $p['pos']]; } }
      ksort($want);
      foreach ($want as $k => [$alt, $pos]) {
        if (!empty($rec['media'][$k])) { continue; }
        $file = "$S/img/img-$k.webp"; $tmp = wp_tempnam("img-$k.webp");
        if ($pos && preg_match('/([\d.]+)%\s+([\d.]+)%/', $pos, $pp)) {
          $im = new Imagick($file); $w = $im->getImageWidth(); $h = $im->getImageHeight();
          if ($w / $h > $ratio) { $nw = (int) round($h * $ratio); $nh = $h; } else { $nw = $w; $nh = (int) round($w / $ratio); }
          $im->cropImage($nw, $nh, (int) round(($w - $nw) * $pp[1] / 100), (int) round(($h - $nh) * $pp[2] / 100));
          $im->setImagePage(0, 0, 0, 0); $im->setImageFormat('webp'); $im->setImageCompressionQuality(90); $im->writeImage($tmp);
          echo "  img-$k cropped {$w}x{$h} to {$nw}x{$nh} at $pos\n";
        } else { copy($file, $tmp); }
        $id = media_handle_sideload(['name' => "$slug-$k.webp", 'tmp_name' => $tmp], 0, $alt);
        if (is_wp_error($id)) { throw new Exception("img-$k: " . $id->get_error_message()); }
        update_post_meta($id, '_wp_attachment_image_alt', $alt);
        $rec['media'][$k] = $id; $save();
      }
      $rec['done']['media'] = ['count' => count($rec['media'])];
      break;

    case 'catalog':
      // Sample catalogue from the prototype (names, sizes, prices, badges, photos), library only.
      foreach (array_merge($catalog['categories'], $cfg['extra_cats'] ?? []) as $i => $c) {
        if (!empty($rec['catalog']['categories'][$c['slug']])) { continue; }
        if (get_term_by('slug', sanitize_title($c['name']), 'product_cat')) { throw new Exception("category «{$c['name']}» exists already"); }
        $r = wp_insert_term($c['name'], 'product_cat', ['description' => $c['desc'] ?? '']); // slug from the name (see slugs)
        if (is_wp_error($r)) { throw new Exception("category {$c['slug']}: " . $r->get_error_message()); }
        update_term_meta($r['term_id'], 'order', $i + 1);
        if (isset($c['img'])) { update_term_meta($r['term_id'], 'thumbnail_id', (int) $rec['media'][$c['img']]); }
        $rec['catalog']['categories'][$c['slug']] = $r['term_id']; $save();
      }
      $list = [];
      foreach ($cfg['extras'] ?? [] as $x) { $list[] = ['p' => ['name' => $x['name'], 'img' => $x['img'], 'meta' => $x['meta'], 'price' => $x['price'], 'sale' => null, 'badge' => ''], 'featured' => false, 'extra' => $x['key']]; }
      foreach ($catalog['rows'] as $ri => $row) { foreach (array_reverse($row) as $p) { $list[] = ['p' => $p, 'featured' => $ri === 0, 'extra' => null]; } }
      $t0 = time() - 7200;
      foreach ($list as $i => $it) {
        $p = $it['p'];
        if (!empty($rec['catalog']['products'][$p['name']])) { continue; }
        $cats = array_map(function ($s) use ($rec) { return (int) $rec['catalog']['categories'][$s]; }, $cfg['product_cats'][$p['name']] ?? []);
        $w = new WC_Product_Simple();
        $w->set_name($p['name']); $w->set_status('publish');
        $w->set_regular_price((string) $p['price']); if ($p['sale']) { $w->set_sale_price((string) $p['sale']); }
        $w->set_featured($it['featured']);
        if ($cats) { $w->set_category_ids($cats); }
        $w->set_short_description($p['meta']);
        $w->set_manage_stock(false); $w->set_stock_status('instock');
        $w->set_image_id((int) $rec['media'][$p['img']]);
        $w->set_date_created($t0 + $i * 60);
        $id = $w->save();
        update_post_meta($id, '_ot_meta', $p['meta']);
        if ($p['badge'] !== '') { update_post_meta($id, '_ot_badge', $p['badge']); }
        update_post_meta($id, '_otour_sample', 1);
        $rec['catalog']['products'][$p['name']] = $id;
        if ($it['extra']) { $rec['catalog']['extras'][$it['extra']] = $id; }
        $save();
        echo "  product {$p['name']} #$id ", $it['featured'] ? 'featured ' : '', $p['price'], $p['sale'] ? " sale {$p['sale']}" : '', "\n";
      }
      wc_delete_product_transients(); delete_transient('wc_term_counts');
      $rec['done']['catalog'] = ['categories' => count($rec['catalog']['categories']), 'products' => count($rec['catalog']['products'])];
      break;

    case 'css':
      $r = o_ab('breakdance/insert-stylesheet', ['stylesheet' => file_get_contents("$G/design.css"), 'collection' => $coll, 'variables_collection' => $coll, 'css_prefix' => "$P-"]);
      echo '  ', substr($J($r), 0, 3000), "\n";
      $rec['done']['css'] = ['bytes' => filesize("$G/design.css")];
      break;

    case 'header':
      $pid = (int) ($rec['posts']['header'] ?? 0) ?: o_template("$coll — الهيدر", 'breakdance_header', 'everywhere');
      $rec['posts']['header'] = $pid; $save();
      if (!o_tree($pid)) { $html($pid, $fill(file_get_contents("$G/header.html"))); }
      $main = o_find($pid, null, "$P-main")['id'];
      $search = o_find($pid, 'EssentialElements\\SearchFormV2')['id'];
      $cart = o_find($pid, 'EssentialElements\\MiniCart')['id'];
      o_edit($pid, [
        o_ins('EssentialElements\\MenuBuilder', $main, ['design' => ['mobile_menu' => ['show_at' => 'breakpoint_tablet_portrait', 'mode' => 'default']]]),
        o_upd($search, ['content' => ['content' => ['autocomplete' => ['enabled' => false]]], 'design' => ['form' => ['mode' => 'modal', 'toggle_style' => 'icon', 'modal_position' => 'top']]]),
        o_upd($cart, ['content' => ['content' => ['link' => ['hide_count_when_empty' => true, 'hide_subtotal' => true], 'cart' => ['primary_button' => 'checkout', 'continue_shopping_link' => 'shop', 'open_cart_on_add' => false]]],
          'design' => ['cart' => ['style' => 'sidebar', 'sidebar_position' => 'right', 'full_screen_at' => 'breakpoint_phone_landscape']]]),
      ]);
      $menu = o_find($pid, 'EssentialElements\\MenuBuilder')['id'];
      $ops = [];
      foreach ($secs['menu'] as $it) {
        $props = ['content' => ['content' => ['text' => $it['text'], 'link' => ['type' => 'url', 'url' => $fill($it['url'])]]]];
        if ($it['hot']) { $props['meta'] = ['classes' => $cls(["$P-hot"])]; }
        $ops[] = o_ins('EssentialElements\\MenuLink', $menu, $props);
      }
      o_edit($pid, $ops);
      $rec['done']['header'] = ['post' => $pid, 'menu' => $menu, 'search' => $search, 'cart' => $cart];
      break;

    case 'footer':
      $pid = (int) ($rec['posts']['footer'] ?? 0) ?: o_template("$coll — الفوتر", 'breakdance_footer', 'everywhere');
      $rec['posts']['footer'] = $pid; $save();
      if (!o_tree($pid)) { $html($pid, $fill(file_get_contents("$G/footer.html"))); }
      o_edit($pid, [o_ins('EssentialElements\\FJavaScriptCode', 1, ['content' => ['content' => ['javascript_code' => file_get_contents("$G/site.js"), 'builder_label' => 'سلوك الصفحة (الإضافة للسلة، المفضلة، النشرة)']]])]);
      $rec['done']['footer'] = ['post' => $pid];
      break;

    case 'home':
      $pid = (int) ($rec['posts']['home'] ?? 0);
      if (!$pid) {
        $r = o_ab('breakdance/create-post', ['title' => 'الرئيسية', 'status' => 'publish', 'post_type' => 'page']);
        $pid = (int) ($r['post_id'] ?? $r['id'] ?? 0); if (!$pid) { throw new Exception('create-post: ' . wp_json_encode($r)); }
        $rec['posts']['home'] = $pid; $save();
      }
      if (!array_filter(o_nodes($pid), function ($n) { return $n['type'] === 'EssentialElements\\Section'; })) {
        o_edit($pid, array_map(function ($s) use ($cls) {
          $props = ['meta' => ['classes' => $cls($s['classes'])]];
          if ($s['attributes']) { $props['settings'] = ['advanced' => ['attributes' => $s['attributes']]]; }
          return o_ins('EssentialElements\\Section', 1, $props);
        }, $secs['sections']));
      }
      $blocks = []; $imgOps = []; $sids = [];
      foreach ($secs['sections'] as $i => $s) {
        $sid = o_find($pid, 'EssentialElements\\Section', null, $i)['id']; $sids[] = $sid;
        $r = $html($pid, $fill(file_get_contents("$G/{$s['file']}")), $sid);
        if (!empty($r['created_blocks'])) { $blocks[$s['file']] = $r['created_blocks']; }
        foreach ($s['images'] as $k => $im) { $imgOps[] = o_img(o_find($pid, 'EssentialElements\\FImage', null, $k, $sid)['id'], $rec['media'][$im['img']], $im['alt'], $im['eager']); }
      }
      $rec['blocks']['home'] = $blocks; $save();
      if ($imgOps) { o_edit($pid, $imgOps); }
      foreach (o_nodes($pid) as $n) { if ($n['type'] === 'EssentialElements\\TermLoopBuilder') { o_edit($pid, [o_upd($n['id'], o_term_query(count($catalog['categories'])))]); } }
      o_ab('breakdance/set-home-page', ['post_id' => $pid]);
      $rec['done']['home'] = ['post' => $pid, 'sections' => $sids];
      break;

    case 'extracats':
      // For a site catalogued before sites.php had 'extra_cats': make those categories and put this build's sample
      // products in them as sites.php says. Touches only products this build made (_otour_sample).
      $made = []; $moved = [];
      foreach ($cfg['extra_cats'] ?? [] as $c) {
        if (!empty($rec['catalog']['categories'][$c['slug']])) { continue; }
        if (get_term_by('slug', sanitize_title($c['name']), 'product_cat')) { throw new Exception("category «{$c['name']}» exists already"); }
        $r = wp_insert_term($c['name'], 'product_cat', ['description' => $c['desc'] ?? '']); // slug from the name (see slugs)
        if (is_wp_error($r)) { throw new Exception("category {$c['slug']}: " . $r->get_error_message()); }
        update_term_meta($r['term_id'], 'order', 100 + count($made));
        $rec['catalog']['categories'][$c['slug']] = $r['term_id']; $made[] = $c['slug']; $save();
      }
      foreach ($rec['catalog']['products'] ?? [] as $name => $pid) {
        $slugs = $cfg['product_cats'][$name] ?? [];
        if (!array_intersect($slugs, $made) || !get_post_meta($pid, '_otour_sample', true)) { continue; }
        $w = wc_get_product($pid);
        $w->set_category_ids(array_map(function ($s) use ($rec) { return (int) $rec['catalog']['categories'][$s]; }, $slugs));
        $w->save(); $moved[] = $name;
      }
      $rec['done']['extracats'] = ['categories' => $made, 'products' => $moved];
      break;

    case 'empty':
      // A category or search with no products: the shop's loop shows one line instead of a blank page (the loop's
      // own "when empty" block). Needs the shop step and the css step (.P-empty).
      $sid = (int) ($rec['posts']['shop'] ?? 0); if (!$sid) { throw new Exception('run the shop step first'); }
      $bid = (int) ($rec['posts']['empty'] ?? 0);
      if (!$bid) {
        $r = o_ab('breakdance/create-reusable-global-block', ['title' => "$coll — لا توجد منتجات"]);
        $bid = (int) ($r['post_id'] ?? $r['id'] ?? 0); if (!$bid) { throw new Exception('create block: ' . wp_json_encode($r)); }
        $rec['posts']['empty'] = $bid; $save();
      }
      if (!o_tree($bid)) { $html($bid, '<p class="' . $cfg['P'] . '-empty">لا توجد منتجات هنا حاليًا.</p>'); }
      $loop = o_find($sid, 'EssentialElements\\PostsLoop');
      o_edit($sid, [o_upd($loop['id'], ['content' => ['repeated_block' => ['advanced' => ['when_empty' => $bid]]]])]);
      $rec['done']['empty'] = ['block' => $bid, 'shop' => $sid, 'loop' => $loop['id']];
      break;

    case 'slugs':
      // A store's categories get their address from their name (made by the merchant, or by the import, rule 8),
      // and the store import rewrites this site's addresses to the store's own. So each category this build made
      // takes the slug its name gives; the old address of each is kept for the relink step. Names stay as they are.
      $moved = [];
      foreach ($rec['catalog']['categories'] ?? [] as $key => $tid) {
        $t = get_term((int) $tid, 'product_cat'); if (!$t || is_wp_error($t)) { throw new Exception("category $key (#$tid) is gone"); }
        $want = sanitize_title($t->name);
        if ($t->slug === $want) { continue; }
        $other = get_term_by('slug', $want, 'product_cat');
        if ($other && (int) $other->term_id !== (int) $tid) { throw new Exception("slug of «{$t->name}» is taken by #{$other->term_id}"); }
        $old = get_term_link((int) $tid, 'product_cat');
        $r = wp_update_term((int) $tid, 'product_cat', ['slug' => $want]);
        if (is_wp_error($r)) { throw new Exception("category $key: " . $r->get_error_message()); }
        clean_term_cache((int) $tid, 'product_cat');
        $moved[$key] = ['old_slug' => $t->slug, 'old' => $old, 'new' => get_term_link((int) $tid, 'product_cat')];
        echo "  $key: {$t->slug} -> ", rawurldecode($want), "\n";
      }
      $rec['done']['slugs'] = $moved;
      break;

    case 'relink':
      // Links stored in this build's posts: each category's old address becomes its new one (slugs step), and a
      // link to one sample product becomes the shop (imports bring no products, so it would open "not found").
      $map = [];
      foreach ($rec['done']['slugs'] ?? [] as $m) { $map[rawurldecode($m['old'])] = $m['new']; }
      $shop = get_permalink(wc_get_page_id('shop'));
      foreach ($rec['catalog']['extras'] ?? [] as $k => $id) { $map[rawurldecode(get_permalink((int) $id))] = $shop; }
      $posts = array_merge(array_values($rec['posts'] ?? []), array_values($rec['done']['pages'] ?? []), $rec['done']['cards']['blocks'] ?? []);
      foreach ($rec['blocks'] ?? [] as $group) { foreach ($group as $b) { if (isset($b['post_id'])) { $posts[] = $b['post_id']; } elseif (is_array($b)) { foreach ($b as $bb) { $posts[] = $bb['post_id'] ?? 0; } } } }
      $posts = array_values(array_unique(array_filter(array_map('intval', $posts), function ($p) { return $p && get_post($p); })));
      $changed = [];
      foreach ($posts as $pid) {
        $ops = [];
        foreach (o_nodes($pid) as $n) {
          $find = function ($a, $path) use (&$find, &$ops, $n, $map, &$changed, $pid) {
            foreach ($a as $k => $v) {
              if (!is_array($v)) { continue; }
              $p = array_merge($path, [$k]);
              if (isset($v['url']) && is_string($v['url']) && isset($map[rawurldecode($v['url'])])) {
                $v['url'] = $map[rawurldecode($v['url'])];
                $props = $v; foreach (array_reverse($p) as $seg) { $props = [$seg => $props]; }
                $ops[] = o_upd($n['id'], $props);
                $changed[] = "$pid/{$n['id']} " . rawurldecode($v['url']);
              } else { $find($v, $p); }
            }
          };
          $find($n['props'], []);
        }
        if ($ops) { o_edit($pid, $ops); }
      }
      // Nothing may still point at an old address.
      $left = [];
      foreach ($posts as $pid) { $raw = rawurldecode(wp_json_encode(o_tree($pid), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); foreach (array_keys($map) as $u) { if (strpos($raw, $u) !== false) { $left[] = "$pid $u"; } } }
      if ($left) { throw new Exception('old links left: ' . implode(', ', $left)); }
      $rec['done']['relink'] = ['posts' => $posts, 'changed' => $changed];
      break;

    case 'fill':
      // Library only: a category the design links to but no prototype product belongs in gets a sample product
      // (sites.php 'fill', marked assumed in BRIEF.md), so a click on its tile or menu item shows a product.
      // Dated before every other sample, so the home page's newest row stays as the prototype draws it.
      $oldest = PHP_INT_MAX;
      foreach ($rec['catalog']['products'] ?? [] as $pid) { $w = wc_get_product($pid); if ($w && $w->get_date_created()) { $oldest = min($oldest, $w->get_date_created()->getTimestamp()); } }
      $made = [];
      foreach ($cfg['fill']['add_to'] ?? [] as $name => $key) {
        $pid = (int) ($rec['catalog']['products'][$name] ?? 0); $tid = (int) ($rec['catalog']['categories'][$key] ?? 0);
        if (!$pid || !$tid || !get_post_meta($pid, '_otour_sample', true)) { throw new Exception("fill: no sample «{$name}» or category $key"); }
        $w = wc_get_product($pid); $w->set_category_ids(array_values(array_unique(array_merge($w->get_category_ids(), [$tid])))); $w->save();
        $made[] = "«{$name}» also in $key";
      }
      foreach ($cfg['fill']['new'] ?? [] as $i => $p) {
        if (!empty($rec['catalog']['fill'][$p['name']])) { continue; }
        $w = new WC_Product_Simple();
        $w->set_name($p['name']); $w->set_status('publish'); $w->set_regular_price((string) $p['price']); $w->set_featured(false);
        $w->set_category_ids([(int) $rec['catalog']['categories'][$p['cat']]]);
        $w->set_short_description($p['meta']); $w->set_manage_stock(false); $w->set_stock_status('instock');
        $w->set_image_id((int) $rec['media'][$p['img']]);
        $w->set_date_created($oldest - 60 * ($i + 1));
        $id = $w->save();
        update_post_meta($id, '_ot_meta', $p['meta']); update_post_meta($id, '_otour_sample', 1); update_post_meta($id, '_otour_fill', 1);
        $rec['catalog']['fill'][$p['name']] = $id; $save();
        $made[] = "«{$p['name']}» #$id in {$p['cat']} {$p['price']}";
      }
      wc_delete_product_transients(); delete_transient('wc_term_counts');
      $rec['done']['fill'] = $made;
      break;

    case 'cards':
      // The card blocks home made. Two loops showing the same card each got their own block: the later loops use
      // the first block and the copy (made by this build, used by nothing else) is removed, so the card is edited once.
      // A card's optional texts (badge, note) show only when the product has one.
      $made = []; foreach ($rec['blocks']['home'] ?? [] as $file => $bs) { foreach ($bs as $b) { $made[] = $b + ['file' => $file]; } }
      $shape = function ($pid) { return md5(wp_json_encode(array_map(function ($n) { return [$n['type'], $n['classes'], $n['props']['content'] ?? null]; }, o_nodes($pid)))); };
      $keep = []; $merged = [];
      foreach ($made as $b) {
        $k = $b['title'] . '|' . $shape($b['post_id']);
        if (!isset($keep[$k])) { $keep[$k] = $b['post_id']; continue; }
        o_edit($rec['posts']['home'], [o_upd($b['loop_element_id'], ['content' => ['repeated_block' => ['global_block' => $keep[$k]]]])]);
        $users = 0;
        foreach (get_posts(['post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids']) as $p) { if (strpos((string) get_post_meta($p, '_breakdance_data', true), '"global_block":' . $b['post_id']) !== false) { $users++; } }
        if ($users === 0) { wp_delete_post($b['post_id'], true); $merged[] = [$b['post_id'] => $keep[$k]]; }
      }
      $conds = [];
      foreach (array_unique(array_values($keep)) as $bid) {
        foreach (o_nodes($bid) as $n) {
          $m = $n['props']['content']['content']['text_dynamic_meta'] ?? null;
          if (!$m || ($m['field'] ?? '') !== 'post_custom_field' || strpos($m['attributes']['key'] ?? '', '_ot_') !== 0) { continue; }
          o_ab('breakdance/set-element-conditions', ['post_id' => $bid, 'element_id' => $n['id'], 'rule_groups' => [[['ruleSlug' => 'dynamic-data', 'operand' => 'is not empty', 'ruleDynamic' => $m['shortcode'], 'ruleDynamicMeta' => $m]]]]);
          $conds[] = "$bid/{$n['id']} {$m['attributes']['key']}";
        }
      }
      $rec['done']['cards'] = ['blocks' => array_values(array_unique(array_values($keep))), 'merged' => $merged, 'only_if_filled' => $conds];
      break;

    case 'shop':
      // Every product archive (shop, categories, product search): the prototype's section head with the archive's
      // title and its product card over the archive's own products (the loop inherits the URL's query, paged).
      $pid = (int) ($rec['posts']['shop'] ?? 0) ?: o_template("$coll — المتجر", 'breakdance_template', 'all-product-archives');
      $rec['posts']['shop'] = $pid; $save();
      if (!o_tree($pid)) {
        o_edit($pid, [o_ins('EssentialElements\\Section', 1, ['meta' => ['classes' => $cls($secs['store']['sections'])]])]);
        $r = $html($pid, $fill(file_get_contents("$G/shop.html")), o_find($pid, 'EssentialElements\\Section')['id']);
        $rec['blocks']['shop'] = $r['created_blocks'] ?? []; $save();
      }
      $rec['done']['shop'] = ['post' => $pid] + $useCard($pid, $rec['blocks']['shop'] ?? []);
      break;

    case 'product':
      // Every product: the store's own product parts (gallery, title, price, buy box, tabs, related) in the
      // prototype's container, type and colours.
      $pid = (int) ($rec['posts']['product'] ?? 0) ?: o_template("$coll — صفحة المنتج", 'breakdance_template', 'product');
      $rec['posts']['product'] = $pid; $save();
      if (!o_tree($pid)) { $r = $html($pid, $fill(file_get_contents("$G/product.html"))); $rec['blocks']['product'] = $r['created_blocks'] ?? []; $save(); }
      $card = $useCard($pid, $rec['blocks']['product'] ?? []);
      $conds = [];
      foreach (o_nodes($pid) as $n) {
        $m = $n['props']['content']['content']['text_dynamic_meta'] ?? null;
        if (!$m || ($m['field'] ?? '') !== 'post_custom_field' || strpos($m['attributes']['key'] ?? '', '_ot_') !== 0) { continue; }
        o_ab('breakdance/set-element-conditions', ['post_id' => $pid, 'element_id' => $n['id'], 'rule_groups' => [[['ruleSlug' => 'dynamic-data', 'operand' => 'is not empty', 'ruleDynamic' => $m['shortcode'], 'ruleDynamicMeta' => $m]]]]);
        $conds[] = "$pid/{$n['id']} {$m['attributes']['key']}";
      }
      $rec['done']['product'] = ['post' => $pid, 'only_if_filled' => $conds] + $card;
      break;

    case 'pages':
      // The store's own Cart, Checkout and My account pages: a section with the prototype's container and the
      // page title, holding the store's own element for that page.
      $done = [];
      foreach (['cart' => [wc_get_page_id('cart'), 'EssentialElements\\Woopageshoppingcart'], 'checkout' => [wc_get_page_id('checkout'), 'EssentialElements\\Woopagecheckout'],
                'myaccount' => [wc_get_page_id('myaccount'), 'EssentialElements\\Woopageaccount']] as $k => [$page, $el]) {
        if ($page <= 0) { throw new Exception("no WooCommerce $k page"); }
        if (!array_filter(o_nodes($page), function ($n) { return $n['type'] === 'EssentialElements\\Section'; })) {
          o_edit($page, [o_ins('EssentialElements\\Section', 1, ['meta' => ['classes' => $cls($secs['store']['sections'])]])]);
          $html($page, $fill(file_get_contents("$G/page.html")), o_find($page, 'EssentialElements\\Section')['id']);
          o_edit($page, [o_ins($el, o_find($page, null, "$P-store-body")['id'])]);
        }
        $done[$k] = $page;
      }
      $rec['done']['pages'] = $done;
      break;

    default:
      throw new Exception("unknown step $step");
  }
  $save();
  echo "  done: ", $J($rec['done'][$step]), "\n";
} catch (Throwable $e) {
  $save();
  echo "  FAILED at $step: ", $e->getMessage(), "\n";
}
