<?php
/* عطور: rebuild of the four library sites to the template guideline (owner, 2026-12-12), step by step.
     OT_SLUG=<slug> OT_STEP=<step> wp --url=glowplylibrary.com/<slug>/ --user=glowply eval-file ~/otour-build/tpl.php
   Steps: backup (options and builder data, read-only), seed (colour, type and layout seeds from <slug>/tpl/),
   then the build steps further down. Works only on its own library site. Records what it did in <slug>/tpl/record.json. */
if (!defined('WP_CLI') || !WP_CLI) { return; }
$slug = (string) getenv('OT_SLUG'); $step = (string) getenv('OT_STEP');
if (!$slug || get_current_blog_id() === 1 || trim(get_blog_details()->path, '/') !== $slug) { WP_CLI::error('wrong site'); }
$B = getenv('HOME') . '/otour-build'; $D = "$B/$slug/tpl";
if (!is_dir($D)) { mkdir($D, 0700, true); }
$recFile = "$D/record.json";
$rec = file_exists($recFile) ? (json_decode(file_get_contents($recFile), true) ?: []) : [];
$save = function () use (&$rec, $recFile) { file_put_contents($recFile, json_encode($rec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); };
$J = function ($x) { return wp_json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); };
function t_ab($name, $params) {
  $a = wp_get_ability($name);
  if (!$a) { throw new Exception("no ability $name"); }
  $r = $a->execute($params);
  if (is_wp_error($r)) { throw new Exception("$name: " . $r->get_error_message() . ' ' . wp_json_encode($r->get_error_data(), JSON_UNESCAPED_UNICODE)); }
  if (is_array($r) && !empty($r['warnings'])) { echo "  warnings from $name: ", wp_json_encode($r['warnings'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n"; }
  return $r;
}
$builderPosts = function () {
  global $wpdb;
  return array_map('intval', $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_breakdance_data'"));
};
$PT = "$D/parts";
$cfg = (require "$B/sites.php")[$slug]; $coll = $cfg['name_plain'];
$old = json_decode((string) @file_get_contents("$B/$slug/record.json"), true) ?: [];
$media = $old['media'] ?? [];
$Q = trim((string) @file_get_contents("$PT/prefix.txt"));
function o_ab($n, $p) { return t_ab($n, $p); }
function o_tree($pid) { wp_cache_delete($pid, 'post_meta'); $d = json_decode((string) get_post_meta($pid, '_breakdance_data', true), true); return json_decode($d['tree_json_string'] ?? '', true); }
function o_sel_ids() {
  wp_cache_delete('breakdance_oxy_selectors_json_string', 'options');
  $raw = get_option('breakdance_oxy_selectors_json_string');
  $list = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
  if (is_string($list)) { $list = json_decode($list, true); }
  $map = []; foreach ((array) $list as $s) { if (!empty($s['name'])) { $map[ltrim($s['name'], '.')] = $s['id']; } }
  return $map;
}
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
function o_edit($pid, $ops) { return t_ab('breakdance/edit-post', ['post_id' => $pid, 'operations' => $ops]); }
function o_upd($id, $props) { return ['op' => 'update', 'payload' => ['element_id' => $id, 'properties' => $props]]; }
function o_ins($type, $parent, $props = []) { $p = ['element_type' => $type, 'parent_id' => $parent]; if ($props) { $p['properties'] = $props; } return ['op' => 'insert', 'payload' => $p]; }
function o_img($id, $mediaId, $alt, $eager) {
  if (!$mediaId) { throw new Exception("no media for element $id"); }
  $img = ['from' => 'media_library', 'media' => ['id' => (int) $mediaId], 'alt' => 'custom', 'custom_alt' => $alt];
  if ($eager) { $img['lazy_load'] = false; }
  return o_upd($id, ['content' => ['image' => $img]]);
}
// Remove a post's whole tree (the backup step saved it): every child of the root.
$clear = function ($pid) {
  $t = o_tree($pid); if (!$t || empty($t['root']['children'])) { return; }
  o_edit($pid, array_map(function ($c) { return ['op' => 'delete', 'payload' => ['element_id' => $c['id']]]; }, $t['root']['children']));
};
// A root Section with its colour on the Section itself (ship-now rule 3): the role is one of these palette jobs.
$ROLES = ['page' => 'var(--bde-background-color)', 'surface' => 'var(--bde-palette-surface)', 'footer' => 'var(--bde-palette-footer)', 'accent' => 'var(--bde-palette-accent)'];
$section = function ($role, $name) use ($ROLES) {
  if (!isset($ROLES[$role])) { throw new Exception("unknown section role $role"); }
  $z = ['number' => 0, 'unit' => 'px', 'style' => '0px'];
  return ['design' => ['background' => ['color' => $ROLES[$role]], 'layout_v2' => ['layout' => 'vertical'], 'size' => ['width' => ['breakpoint_base' => 'full']], 'spacing' => ['padding' => ['breakpoint_base' => ['top' => $z, 'bottom' => $z, 'left' => $z, 'right' => $z]]]],
    'meta' => ['friendlyName' => $name]];
};
$vars = function () use ($media) {
  $v = ['{{SHOP}}' => get_permalink(wc_get_page_id('shop')), '{{ACCOUNT}}' => wc_get_page_permalink('myaccount'), '{{CART}}' => wc_get_cart_url()];
  foreach ($media as $k => $id) { $v['{{IMGURL:' . $k . '}}'] = wp_get_attachment_url($id); }
  return $v;
};
$fill = function ($h) use ($vars) {
  $h = strtr($h, $vars());
  if (preg_match('/\{\{[A-Z_]+(:[^}]*)?\}\}/', $h, $m)) { throw new Exception("unfilled {$m[0]}"); }
  return $h;
};
$html = function ($pid, $h, $parent = null) use ($coll) {
  $p = ['post_id' => $pid, 'html' => $h, 'collection' => $coll]; if ($parent) { $p['parent_id'] = $parent; }
  return t_ab('breakdance/html-to-page', $p);
};
// Every terms loop in a post: top-level product categories in the merchant's order, empty and default ones left out.
$termLoops = function ($pid, $n) {
  $done = [];
  foreach (o_nodes($pid) as $x) {
    if ($x['type'] !== 'EssentialElements\\TermLoopBuilder') { continue; }
    o_edit($pid, [o_upd($x['id'], ['content' => ['query' => ['load_terms_by_query' => true, 'taxonomy' => 'product_cat', 'hide_empty' => true,
      'term_query' => "return ['taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [(int) get_option('default_product_cat')], 'orderby' => 'menu_order', 'order' => 'ASC', 'number' => $n];"]]])]);
    $done[] = $x['id'];
  }
  return $done;
};
echo "== $step on ", home_url('/'), "\n";
if (in_array($step, ['css', 'header', 'footer', 'home', 'conds', 'shop', 'product', 'pages', 'grids', 'links', 'library', 'clean', 'palette', 'fivecolour', 'empty', 'unseed'], true) && !empty($rec['done'][$step]) && !getenv('OT_AGAIN')) { echo "  step $step already done\n"; return; }
if ($step !== 'backup' && $step !== 'seed' && $step !== 'ab' && $step !== 'status' && (!$Q || !$media)) { WP_CLI::error('parts or old record missing'); }
try {
  switch ($step) {
    case 'backup':
      global $wpdb;
      $opts = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'breakdance%' OR option_name LIKE 'glowply%' OR option_name LIKE 'oxy%'", ARRAY_A);
      $posts = [];
      foreach ($builderPosts() as $pid) { $p = get_post($pid); $posts[$pid] = ['type' => $p->post_type, 'status' => $p->post_status, 'title' => $p->post_title, 'data' => get_post_meta($pid, '_breakdance_data', true)]; }
      $f = "$D/backup-" . gmdate('Ymd-His') . '.json';
      file_put_contents($f, $J(['blog' => get_current_blog_id(), 'options' => $opts, 'posts' => $posts]));
      chmod($f, 0600);
      echo '  ', count($opts), ' options, ', count($posts), " builder posts → $f\n";
      $rec['backups'][] = basename($f);
      break;

    case 'seed':
      if (!empty($rec['done']['seed'])) { echo "  already seeded\n"; break; }
      $cs = json_decode(file_get_contents("$D/seed.json"), true);
      $ts = json_decode(file_get_contents("$D/type-seed.json"), true);
      $ls = json_decode(file_get_contents("$D/layout.json"), true);
      if (!$cs || !$ts || !$ls) { throw new Exception('missing seed files'); }
      $dry = t_ab('glowply/seed-template-colors', ['seed' => $cs, 'dry_run' => true]);
      $want = ['bytes' => strlen($cs['schemeCss']), 'sha1' => sha1($cs['schemeCss'])];
      $flat = $J($dry);
      echo "  colour dry run: ", substr($flat, 0, 600), "\n";
      if (strpos($flat, (string) $want['sha1']) === false || strpos($flat, '"bytes":' . $want['bytes']) === false) { throw new Exception('dry run scheme CSS differs from the seed: ' . $J($want)); }
      $r1 = t_ab('glowply/seed-template-colors', ['seed' => $cs]);
      echo "  colours: ", substr($J($r1), 0, 400), "\n";
      $r2 = t_ab('glowply/seed-template-type', ['seed' => $ts]);
      echo "  type: ", substr($J($r2), 0, 400), "\n";
      $r3 = t_ab('glowply/seed-template-layout', ['template' => $ls['template'], 'card_ratio' => $ls['card_ratio'], 'media_ratio' => $ls['media_ratio'], 'section_space' => $ls['section_space'], 'radius' => $ls['radius']]);
      echo "  layout: ", substr($J($r3), 0, 400), "\n";
      $st = t_ab('glowply/template-seed-status', []);
      echo "  status: ", substr($J($st), 0, 900), "\n";
      $rec['done']['seed'] = ['at' => gmdate('c'), 'status_ok' => !empty($st['ok'])];
      break;

    // ---- Build steps. Parts come from kit.sh (out/<slug>/ → <slug>/tpl/parts/). Each replaces the tree of a post this
    // build made earlier (header, footer, home page, shop and product templates, the store's cart/checkout/account
    // pages), which the backup step saved first. Nothing else is touched.
    case 'css':
      $r = t_ab('breakdance/insert-stylesheet', ['stylesheet' => file_get_contents("$PT/site.css"), 'collection' => $coll, 'move_existing' => true]); // in site.css order, so a site rule follows the shared one it refines
      echo '  ', substr($J($r), 0, 1500), "\n";
      $rec['done']['css'] = ['at' => gmdate('c'), 'bytes' => filesize("$PT/site.css")];
      break;

    case 'header':
      $pid = (int) $old['posts']['header'];
      $clear($pid);
      $r = $html($pid, $fill(file_get_contents("$PT/header.html")));
      $logoBox = o_find($pid, null, "$Q-hdr-logo")['id'];
      o_edit($pid, [o_ins('GlowplyElements\\SiteLogo', $logoBox, ['meta' => ['friendlyName' => 'شعار المتجر']])]);
      $search = o_find($pid, 'EssentialElements\\SearchFormV2')['id'];
      $cart = o_find($pid, 'EssentialElements\\MiniCart')['id'];
      o_edit($pid, [
        o_upd($search, ['content' => ['content' => ['limit_to_post_type' => 'product', 'autocomplete' => ['enabled' => false]]], 'design' => ['form' => ['mode' => 'modal', 'toggle_style' => 'icon']]]),
        o_upd($cart, ['content' => ['content' => ['cart' => ['primary_button' => 'checkout', 'open_cart_on_add' => true, 'continue_shopping_link' => 'shop'], 'link' => ['hide_count_when_empty' => true, 'hide_subtotal' => true]]],
          'design' => ['cart' => ['style' => 'sidebar', 'sidebar_position' => 'right', 'full_screen_at' => 'breakpoint_phone_landscape']]]),
      ]);
      $loops = $termLoops($pid, 6);
      $rec['done']['header'] = ['post' => $pid, 'blocks' => $r['created_blocks'] ?? [], 'search' => $search, 'cart' => $cart, 'loops' => $loops];
      break;

    case 'footer':
      $pid = (int) $old['posts']['footer'];
      $clear($pid);
      $r = $html($pid, $fill(file_get_contents("$PT/footer.html")));
      $rec['done']['footer'] = ['post' => $pid, 'blocks' => $r['created_blocks'] ?? [], 'loops' => $termLoops($pid, 6)];
      break;

    case 'home':
      $pid = (int) $old['posts']['home'];
      $clear($pid);
      $list = array_values(array_filter(array_map('trim', file("$PT/sections.txt"))));
      $ops = [];
      foreach ($list as $line) {
        [$file, $role, $name] = explode(' ', $line, 3);
        $ops[] = o_ins('EssentialElements\\Section', 1, $section($role, $name));
      }
      o_edit($pid, $ops);
      $blocks = []; $sids = []; $imgs = []; $rows = [];
      foreach ($list as $i => $line) {
        [$file] = explode(' ', $line, 2);
        $sid = o_find($pid, 'EssentialElements\\Section', null, $i)['id']; $sids[$file] = $sid;
        $src = file_get_contents("$PT/$file");
        $r = $html($pid, $fill($src), $sid);
        if (!empty($r['created_blocks'])) { $blocks[$file] = $r['created_blocks']; }
        preg_match_all('/<img[^>]* src="\{\{IMGURL:(\d+)\}\}" alt="([^"]*)"/u', $src, $m, PREG_SET_ORDER);
        foreach ($m as $k => $im) { $imgs[] = o_img(o_find($pid, 'EssentialElements\\FImage', null, $k, $sid)['id'], $media[$im[1]], $im[2], $i === 0 && $k === 0); }
        foreach (o_nodes($pid, $sid) as $n) {
          if ($n['type'] !== 'EssentialElements\\Wooproductslist') { continue; }
          $featured = strpos($file, 'featured') !== false;
          $rows[$file] = $n['id'];
          $imgs[] = o_upd($n['id'], ['content' => ['content' => $featured ? ['show_products' => 'featured', 'product_count' => 4, 'order_by' => 'date', 'order' => 'DESC'] : ['show_products' => 'all', 'product_count' => 8, 'order_by' => 'date', 'order' => 'DESC']],
            'design' => ['layout' => ['layout' => 'grid', 'products_per_row' => ['breakpoint_base' => 4, 'breakpoint_tablet_portrait' => 3, 'breakpoint_phone_landscape' => 2],
              'between_products' => ['breakpoint_base' => ['number' => 24, 'unit' => 'px', 'style' => '24px'], 'breakpoint_phone_landscape' => ['number' => 14, 'unit' => 'px', 'style' => '14px']]]]]);
        }
      }
      $rec['done']['home'] = ['post' => $pid, 'sections' => $sids, 'blocks' => $blocks, 'rows' => $rows]; $save();
      if ($imgs) { o_edit($pid, $imgs); }
      $rec['done']['home']['loops'] = $termLoops($pid, 8);
      break;

    case 'shop':
      $pid = (int) $old['posts']['shop'];
      $clear($pid);
      $r = $html($pid, $fill(file_get_contents("$PT/shop.html")));
      $rec['done']['shop'] = ['post' => $pid, 'blocks' => $r['created_blocks'] ?? []];
      break;

    case 'product':
      $pid = (int) $old['posts']['product'];
      $clear($pid);
      $r = $html($pid, $fill(file_get_contents("$PT/product.html")));
      $rec['done']['product'] = ['post' => $pid, 'blocks' => $r['created_blocks'] ?? []];
      break;

    case 'pages':
      // The store's own Cart, Checkout and My account pages: one page-coloured Section with the page title and the store's element.
      $done = [];
      foreach (['cart' => [wc_get_page_id('cart'), 'EssentialElements\\Woopageshoppingcart'], 'checkout' => [wc_get_page_id('checkout'), 'EssentialElements\\Woopagecheckout'],
                'myaccount' => [wc_get_page_id('myaccount'), 'EssentialElements\\Woopageaccount']] as $k => [$page, $el]) {
        if ($page <= 0) { throw new Exception("no WooCommerce $k page"); }
        $clear($page);
        o_edit($page, [o_ins('EssentialElements\\Section', 1, $section('page', get_the_title($page)))]);
        $sid = o_find($page, 'EssentialElements\\Section')['id'];
        $html($page, $fill(file_get_contents("$PT/page.html")), $sid);
        o_edit($page, [o_ins($el, o_find($page, null, "$Q-page-body")['id'])]);
        $done[$k] = $page;
      }
      $rec['done']['pages'] = $done;
      break;

    case 'conds':
      // Bound category images show only when the category has one (a missing one would print a placeholder tile).
      $set = [];
      foreach ($rec['done']['home']['blocks'] ?? [] as $file => $bs) {
        foreach ($bs as $b) {
          foreach (o_nodes((int) $b['post_id']) as $n) {
            $m = $n['props']['content']['image']['media_dynamic_meta'] ?? null;
            if (!$m || ($m['field'] ?? '') !== 'woocommerce_category_image') { continue; }
            t_ab('breakdance/set-element-conditions', ['post_id' => (int) $b['post_id'], 'element_id' => $n['id'], 'rule_groups' => [[['ruleSlug' => 'dynamic-data', 'operand' => 'is not empty', 'ruleDynamic' => $m['shortcode'], 'ruleDynamicMeta' => $m]]]]);
            $set[] = "{$b['post_id']}/{$n['id']}";
          }
        }
      }
      if (!$set) { throw new Exception('no bound category image found'); }
      $rec['done']['conds'] = $set;
      break;

    case 'links':
      // A store import leaves full library addresses alone (they're stored with escaped slashes, which
      // rewriteProviderUrlsInJson doesn't match), so a stored https://glowplylibrary.com/<slug>/shop/ would send a
      // client's shoppers to the library. The dynamic home address resolves on whichever site renders the page.
      $home = untrailingslashit(home_url()); $dyn = "[breakdance_dynamic field='home_url']";
      $fix = function ($v, &$hits, $path = '') use (&$fix, $home, $dyn) {
        if (is_array($v)) { foreach ($v as $k => $x) { $v[$k] = $fix($x, $hits, "$path.$k"); } return $v; }
        if (is_string($v) && strpos($v, $home . '/') === 0 && strpos($v, '/wp-content/') === false) { $n = $dyn . substr($v, strlen($home)); $hits[] = ['path' => $path, 'from' => $v, 'to' => $n]; return $n; }
        return $v;
      };
      $rec['done']['links'] = [];
      foreach ($builderPosts() as $pid) {
        // Only published posts. Never a revision: WordPress writes a revision's meta onto its parent, so an edit
        // "of" a revision replaces the live page with that old version (2026-12-17, caught by the backup compare).
        if (get_post_type($pid) === 'revision' || get_post_status($pid) !== 'publish') { continue; }
        $ops = []; $want = [];
        foreach (o_nodes($pid) as $n) {
          $hits = []; $p = $fix($n['props'], $hits);
          if ($hits) { $ops[] = o_upd($n['id'], $p); $want[$n['id']] = $p; $rec['done']['links'][$pid][$n['id']] = $hits; }
        }
        if (!$ops) { continue; }
        o_edit($pid, $ops);
        $after = []; foreach (o_nodes($pid) as $n) { $after[$n['id']] = $n['props']; }
        foreach ($want as $id => $p) {
          $same = $J($after[$id] ?? null) === $J($p);
          echo "  post $pid element $id: ", count($rec['done']['links'][$pid][$id]), ' link(s) → ', $same ? 'exactly as intended' : 'DIFFERS: ' . $J($after[$id] ?? null), "\n";
          if (!$same) { $rec['done']['links_mismatch'][] = [$pid, $id]; }
        }
        $save();
      }
      if (empty($rec['done']['links'])) { echo "  no links to the site's own address\n"; }
      break;

    case 'grids':
      // The shop and related-product rows, like the home rows: 4 / 3 / 2 per row (WooCommerce's default is 1 on phones).
      $grid = ['layout' => 'grid', 'products_per_row' => ['breakpoint_base' => 4, 'breakpoint_tablet_portrait' => 3, 'breakpoint_phone_landscape' => 2],
        'between_products' => ['breakpoint_base' => ['number' => 24, 'unit' => 'px', 'style' => '24px'], 'breakpoint_phone_landscape' => ['number' => 14, 'unit' => 'px', 'style' => '14px']]];
      $rec['done']['grids'] = [];
      foreach (['shop' => ['EssentialElements\\Wooshoppage', true], 'product' => ['EssentialElements\\RelatedProducts', false]] as $k => $w) {
        $pid = (int) $rec['done'][$k]['post'];
        $n = o_find($pid, $w[0]);
        $design = $w[1] ? ['products_list' => ['layout' => $grid]] : ['layout' => $grid];
        $res = o_edit($pid, [o_upd($n['id'], ['design' => $design])]);
        $after = o_find($pid, $w[0]);
        $rec['done']['grids'][$k] = ['post' => $pid, 'element' => $n['id'], 'before' => $n['props'], 'after' => $after['props']];
        $save();
        echo "  $k: element {$n['id']} on post $pid, content kept: ", wp_json_encode(($n['props']['content'] ?? null) == ($after['props']['content'] ?? null)), "\n";
      }
      break;

    case 'library':
      // The design-library switches stores need to import this site (BUILD-PROMPT step 4). Before and after are recorded.
      $before = t_ab('breakdance/get-settings', []);
      $r = t_ab('breakdance/set-settings', ['design_library' => ['copy_from_frontend_enabled' => true, 'relies_on_global_settings' => true, 'relies_on_design_presets' => true, 'full_site_import_enabled' => true]]);
      $after = t_ab('breakdance/get-settings', []);
      $rec['done']['library'] = ['at' => gmdate('c'), 'before' => $before['settings']['design_library'] ?? null, 'after' => $after['settings']['design_library'] ?? null];
      echo '  ', $J($rec['done']['library']['after']), "\n";
      break;

    case 'clean':
      // The first build's leftovers, after a fresh backup: its global blocks no page uses any more go to draft (never
      // deleted, OWNER-RULES 4), and its style rules (old-prefix classes and the prototype's global element rules, which
      // override the seeded type and carry hex colours) are deleted. Both are listed here and restorable from the backup.
      $last = end($rec['backups']); if (!$last || filemtime("$D/$last") < time() - 1800) { throw new Exception('run the backup step first'); }
      global $wpdb;
      $mine = [];
      foreach (['header', 'footer'] as $k) { foreach ($rec['done'][$k]['blocks'] ?? [] as $b) { $mine[] = (int) $b['post_id']; } }
      foreach ($rec['done']['home']['blocks'] ?? [] as $bs) { foreach ($bs as $b) { $mine[] = (int) $b['post_id']; } }
      $live = function ($skip) use ($wpdb) {
        return implode("\n", $wpdb->get_col($wpdb->prepare("SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_breakdance_data' AND p.post_status = 'publish' AND p.ID <> %d AND p.post_type IN ('page','breakdance_header','breakdance_footer','breakdance_template','breakdance_block')", $skip)));
      };
      // Breakdance keeps global blocks published (a draft status is reset), and OWNER-RULES 4 forbids deleting them: the
      // first build's unused blocks stay, with the classes they use; every other old rule goes.
      $drafted = [];
      wp_cache_delete('breakdance_oxy_selectors_json_string', 'options');
      $raw = get_option('breakdance_oxy_selectors_json_string'); $sel = is_string($raw) ? json_decode($raw, true) : $raw;
      $keep = function ($n) use ($Q) { return strpos($n, "$Q-") === 0 || strpos($n, 'store-') === 0; };
      $byId = []; foreach ($sel as $s) { $byId[$s['id']] = $s; }
      $top = function ($s) use ($byId) { while (!empty($s['parentId']) && isset($byId[$s['parentId']])) { $s = $byId[$s['parentId']]; } return $s; };
      $usedNow = $live(0); $tree = []; $hit = [];
      foreach ($sel as $s) { $t = $top($s); if ($keep($t['name'] ?? '')) { continue; } $tree[$t['id']][] = $s['id']; if (strpos($usedNow, $s['id']) !== false) { $hit[$t['id']] = true; } }
      $ids = []; $names = []; $kept = [];
      foreach ($tree as $tid => $members) { if (!empty($hit[$tid])) { $kept[] = $byId[$tid]['name']; continue; } $ids = array_merge($ids, $members); $names[] = $byId[$tid]['name']; }
      if ($ids) { t_ab('breakdance/delete-css-selectors', ['ids' => $ids]); }
      $rec['done']['clean'] = ['backup' => $last, 'drafted_blocks' => $drafted, 'deleted_selectors' => count($ids), 'deleted_names' => $names, 'kept_for_old_blocks' => $kept];
      echo '  deleted ', count($ids), ' selectors (', count($names), ' rules); kept ', count($kept), ' used by the old blocks: ', implode(' ', $kept), "\n";
      break;

    // ---- Five-colour palette (owner's choice, 2026-12-17): template-guideline ship-now/SHIP-NOW.md instead of the
    // builder's new colour system, because a store import doesn't bring that system's colours yet. Order: backup,
    // palette, css, fivecolour, empty, unseed. The pages are patched in place, not rebuilt: a rebuild makes new Global
    // Blocks for every loop, and an import copies every Global Block, used or not.

    case 'palette':
      // The colours, fonts and type: ship-now global-settings.json with this site's values (kit palette.ps1 → parts/gs.json).
      // Every other global-settings link to a seeded --store-* Variable is cleared, so nothing points at the old system.
      $gs = json_decode((string) file_get_contents("$PT/gs.json"), true);
      if (empty($gs['settings']['colors']['palette']['colors']) || ($gs['template'] ?? '') !== $slug) { throw new Exception('parts/gs.json missing or for another site'); }
      $want = $gs['settings'];
      $flat = function ($x, $p = '') use (&$flat) { if (!is_array($x) || !$x) { return [$p => $x]; } $o = []; foreach ($x as $k => $y) { $o += $flat($y, $p === '' ? (string) $k : "$p.$k"); } return $o; };
      $has = function ($a, $path) { foreach (explode('.', $path) as $k) { if (!is_array($a) || !array_key_exists($k, $a)) { return false; } $a = $a[$k]; } return true; };
      $put = function (&$a, $path, $v) { $r = &$a; foreach (explode('.', $path) as $k) { if (!isset($r[$k]) || !is_array($r[$k])) { $r[$k] = []; } $r = &$r[$k]; } $r = $v; };
      $before = t_ab('breakdance/get-global-settings', []); $before = $before['settings'] ?? $before;
      $cleared = [];
      foreach ($flat($before) as $path => $v) {
        if (!is_string($v) || strpos($v, 'store-') === false) { continue; }
        $p = preg_replace('/\.(number|style|unit)$/', '', $path);
        if ($has($want, $p) || in_array($p, $cleared, true)) { continue; }
        $put($want, $p, null); $cleared[] = $p;
      }
      t_ab('breakdance/set-global-settings', ['settings' => $want]);
      $after = t_ab('breakdance/get-global-settings', []); $after = $after['settings'] ?? $after;
      $left = array_filter($flat($after), function ($v) { return is_string($v) && strpos($v, 'store-') !== false; });
      $pal = array_column((array) ($after['colors']['palette']['colors'] ?? []), 'value', 'cssVariableName');
      $miss = []; foreach ($gs['settings']['colors']['palette']['colors'] as $c) { if (($pal[$c['cssVariableName']] ?? null) !== $c['value']) { $miss[] = $c['cssVariableName']; } }
      $rec['done']['palette'] = ['at' => gmdate('c'), 'cleared' => $cleared, 'store_links_left' => array_keys($left), 'palette_mismatch' => $miss,
        'fonts' => [$after['typography']['heading_font'] ?? null, $after['typography']['body_font'] ?? null]];
      echo '  cleared ', count($cleared), ' old links; left: ', count($left), '; palette entries ', count($pal), ', mismatched: ', $miss ? implode(' ', $miss) : 'none', '; fonts ', implode(' + ', $rec['done']['palette']['fonts']), "\n";
      if ($left || $miss) { throw new Exception('global settings not as intended'); }
      break;

    case 'fivecolour':
      // In place: each home Section's colour on the Section (no class), the dark bands' eyebrow, title and button on their
      // white / Accent classes, and no store-* class left on any element of a published builder post.
      $ids = o_sel_ids(); $names = array_flip($ids);
      foreach (['eyebrow-inv', 'title-inv', 'btn-inv'] as $c) { if (!isset($ids["$Q-$c"])) { throw new Exception("class $Q-$c missing: run the css step first"); } }
      $home = (int) $rec['done']['home']['post'];
      $list = array_values(array_filter(array_map('trim', file("$PT/sections.txt"))));
      $ops = []; $out = ['sections' => [], 'swaps' => [], 'stripped' => []];
      foreach ($list as $i => $line) {
        [$file, $role] = explode(' ', $line, 3);
        if (!isset($ROLES[$role])) { throw new Exception("unknown role $role in sections.txt"); }
        $n = o_find($home, 'EssentialElements\\Section', null, $i);
        if ((string) $n['id'] !== (string) ($rec['done']['home']['sections'][$file] ?? '')) { throw new Exception("home Section $i isn't the one built for $file"); }
        $p = $n['props']; $p['meta']['classes'] = []; $p['design']['background']['color'] = $ROLES[$role];
        $ops[] = o_upd($n['id'], $p); $out['sections'][$file] = $role;
        $src = file_get_contents("$PT/$file");
        foreach (['eyebrow', 'title', 'btn'] as $c) {
          if (strpos($src, "$Q-$c-inv") === false || !isset($ids["$Q-$c"])) { continue; }
          foreach (o_nodes($home, $n['id']) as $m) {
            $cls = array_values((array) ($m['props']['meta']['classes'] ?? []));
            $k = array_search($ids["$Q-$c"], $cls, true); if ($k === false) { continue; }
            $cls[$k] = $ids["$Q-$c-inv"]; $q = $m['props']; $q['meta']['classes'] = $cls;
            $ops[] = o_upd($m['id'], $q); $out['swaps'][] = "$file: element {$m['id']} $Q-$c → $Q-$c-inv";
          }
        }
      }
      o_edit($home, $ops);
      foreach ((array) ($rec['done']['pages'] ?? []) as $k => $page) {
        $n = o_find((int) $page, 'EssentialElements\\Section');
        $p = $n['props']; $p['meta']['classes'] = []; $p['design']['background']['color'] = $ROLES['page'];
        o_edit((int) $page, [o_upd($n['id'], $p)]);
      }
      foreach ($builderPosts() as $pid) {
        if (get_post_type($pid) === 'revision' || get_post_status($pid) !== 'publish') { continue; }
        $ops = [];
        foreach (o_nodes($pid) as $m) {
          $cls = array_values((array) ($m['props']['meta']['classes'] ?? [])); if (!$cls) { continue; }
          $keep = array_values(array_filter($cls, function ($c) use ($names) { return strpos((string) ($names[$c] ?? $c), 'store-') !== 0; }));
          if (count($keep) === count($cls)) { continue; }
          $q = $m['props']; $q['meta']['classes'] = $keep; $ops[] = o_upd($m['id'], $q); $out['stripped'][$pid][] = $m['id'];
        }
        if ($ops) { o_edit($pid, $ops); }
      }
      // Check: no store-* class anywhere, and the home Sections as intended.
      $bad = [];
      foreach ($builderPosts() as $pid) {
        if (get_post_type($pid) === 'revision' || get_post_status($pid) !== 'publish') { continue; }
        foreach (o_nodes($pid) as $m) { foreach ($m['classes'] as $c) { if (strpos((string) $c, 'store-') === 0) { $bad[] = "$pid/{$m['id']} $c"; } } }
      }
      foreach ($list as $i => $line) { [$file, $role] = explode(' ', $line, 3); $n = o_find($home, 'EssentialElements\\Section', null, $i); if (($n['props']['design']['background']['color'] ?? '') !== $ROLES[$role] || !empty($n['props']['meta']['classes'])) { $bad[] = "section $file"; } }
      $out['problems'] = $bad; $rec['done']['fivecolour'] = $out;
      echo '  sections: ', $J($out['sections']), "\n  swaps: ", count($out['swaps']), "\n  ", $J($out['swaps']), "\n  store-* classes removed on ", array_sum(array_map('count', $out['stripped'])), ' elements in ', count($out['stripped']), " posts\n  problems: ", $bad ? $J($bad) : 'none', "\n";
      if ($bad) { throw new Exception('not as intended'); }
      break;

    case 'empty':
      // Ship-now rule 8: every product row has an empty state (a new store has no products, and WooCommerce would print
      // "No products found" in English): one Arabic line in a Global Block, set as each home row's "when empty".
      $bid = (int) ($rec['done']['empty']['block'] ?? 0);
      if (!$bid || get_post_status($bid) !== 'publish') {
        $r = t_ab('breakdance/create-reusable-global-block', ['title' => "$coll: لسه مفيش منتجات"]);
        $bid = (int) ($r['post_id'] ?? 0); if (!$bid) { throw new Exception('no Global Block: ' . $J($r)); }
        $rec['done']['empty'] = ['block' => $bid]; $save();
        $html($bid, file_get_contents("$PT/empty.html"));
      }
      $home = (int) $rec['done']['home']['post']; $ops = []; $rows = [];
      foreach (o_nodes($home) as $n) { if ($n['type'] === 'EssentialElements\\Wooproductslist') { $ops[] = o_upd($n['id'], ['content' => ['content' => ['advanced' => ['when_empty' => $bid]]]]); $rows[] = $n['id']; } }
      if (!$ops) { throw new Exception('no product rows on the home page'); }
      o_edit($home, $ops);
      $ok = []; foreach (o_nodes($home) as $n) { if (in_array($n['id'], $rows, true)) { $ok[$n['id']] = (int) ($n['props']['content']['content']['advanced']['when_empty'] ?? 0) === $bid && !empty($n['props']['content']['content']['show_products']); } }
      $rec['done']['empty'] = ['block' => $bid, 'rows' => $ok];
      echo "  block $bid on rows ", $J($ok), "\n";
      if (in_array(false, $ok, true)) { throw new Exception('a row lost its settings or its empty state'); }
      break;

    case 'unseed':
      // Leave the new colour system, after a fresh backup: remove what its seed abilities wrote and nothing uses any more.
      // The colour record makes the site "new-format" (storefront-style/module.php), which prints storefront.css and the
      // scheme CSS (its :root remaps --bde-background-color and the rest onto --store-*); a store import brings neither,
      // so the demo would not show what a store gets. Also the seed record, the store-* Variables and the store-scheme-*
      // classes. Everything removed is in the backup and listed in the record.
      $last = end($rec['backups']); if (!$last || filemtime("$D/$last") < time() - 3600) { throw new Exception('run the backup step first'); }
      global $wpdb;
      $live = implode("\n", $wpdb->get_col("SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_breakdance_data' AND p.post_status = 'publish' AND p.post_type <> 'revision'"));
      if (preg_match('/store-scheme|store-gallery|--store-|\{var-store-/', $live, $m)) { throw new Exception("a published page still uses the old system ({$m[0]}): run fivecolour first"); }
      if (strpos($J(t_ab('breakdance/get-global-settings', [])), 'store-') !== false) { throw new Exception('global settings still link to the old system: run palette first'); }
      wp_cache_delete('breakdance_oxy_selectors_json_string', 'options');
      $raw = get_option('breakdance_oxy_selectors_json_string'); $sel = is_string($raw) ? json_decode($raw, true) : $raw;
      $schemeIds = []; $others = [];
      foreach ((array) $sel as $s) { if (strpos((string) ($s['name'] ?? ''), 'store-') === 0) { $schemeIds[] = $s['id']; } else { $others[] = $s; } }
      if (strpos($J($others), '--store-') !== false) { throw new Exception('a class still uses a --store-* token: run css first'); }
      $vr = t_ab('breakdance/get-css-variables', []);
      $varIds = []; foreach ((array) ($vr['variables'] ?? $vr) as $v) { if (is_array($v) && strpos((string) ($v['cssVariableName'] ?? ''), 'store-') === 0) { $varIds[] = $v['id']; } }
      $opts = []; foreach (['glowply_template_colors', 'glowply_store_scheme_css', 'glowply_template_seed'] as $o) { if (get_option($o, null) !== null) { $opts[] = $o; } }
      echo '  removing ', count($varIds), ' store-* Variables, ', count($schemeIds), ' store-* classes, options ', implode(' ', $opts), "\n";
      if ($schemeIds) { t_ab('breakdance/delete-css-selectors', ['ids' => $schemeIds]); }
      if ($varIds) { t_ab('breakdance/delete-css-variables', ['ids' => $varIds]); }
      foreach ($opts as $o) { delete_option($o); }
      $rec['done']['unseed'] = ['at' => gmdate('c'), 'backup' => $last, 'variables' => $varIds, 'classes' => $schemeIds, 'options' => $opts];
      break;

    case 'ab':
      // Any read-only ability, for lookups: OT_AB=<name> OT_PARAMS='<json>'.
      $n = (string) getenv('OT_AB'); if (!preg_match('#^(breakdance/(get-|search-|preview-)|glowply/template-seed-status)#', $n)) { throw new Exception('read-only abilities only'); }
      echo $J(t_ab($n, json_decode((string) getenv('OT_PARAMS'), true) ?: [])), "\n";
      break;

    case 'status':
      echo $J(t_ab('glowply/template-seed-status', [])), "\n";
      break;

    default:
      throw new Exception("unknown step $step");
  }
  $save();
} catch (Throwable $e) { $save(); WP_CLI::error($e->getMessage()); }
