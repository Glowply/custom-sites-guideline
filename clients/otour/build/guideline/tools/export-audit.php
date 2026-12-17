<?php
// Calls a library subsite exactly as a store's import does (Breakdance 3.0.1
// design-library actions over admin-ajax), then checks what would arrive.
// Read-only: only public export actions and HEAD requests for media.
// php export-audit.php <slug> [<slug> ...]   -> JSON per slug on stdout

const LIB = 'https://glowplylibrary.com/';
const STORE = 'https://store-example.myglowply.com';

function call($slug, $action, $args = []) {
    $ch = curl_init(LIB . $slug . '/wp-admin/admin-ajax.php');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(array_merge(['action' => $action], $args)),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_USERAGENT => 'WordPress/6; export-audit']);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$code, json_decode((string) $body, true), strlen((string) $body)];
}

function head($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => true]);
    curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return $code;
}

// The importer's own rewrite (plugin/design-library/block-references.php).
function rewrite($json, $provider_url, $site_url) {
    $old = rtrim($provider_url, '/');
    $re = '/"((' . preg_quote($old, '/') . ')((?!\/wp-content\/)[^"]+))"/';
    $r = preg_replace($re, '"' . $site_url . '${3}"', $json);
    return is_string($r) ? $r : $json;
}

function walk($node, &$types, &$ids, $path = '') {
    if (!is_array($node)) return;
    if (isset($node['data']['type'])) $types[$node['data']['type']] = ($types[$node['data']['type']] ?? 0) + 1;
    foreach ($node as $k => $v) {
        if (is_array($v)) { walk($v, $types, $ids, $path . '.' . $k); continue; }
        if (is_string($k) && preg_match('/^(post|posts|post_id|postId|page|page_id|term|terms|term_id|category|categories|cat|product|products|product_ids|ids|include|exclude|menu|menu_id|block|blockId|globalBlock|popup|popupId)$/i', $k)
            && (is_int($v) || (is_string($v) && ctype_digit($v)))) $ids[] = $path . '.' . $k . '=' . $v;
    }
}

$out = [];
foreach (array_slice($argv, 1) as $slug) {
    $provider = LIB . $slug;
    $r = ['slug' => $slug, 'errors' => []];
    [$c, $pages] = call($slug, 'breakdance_design_lib_get_ids_of_posts_and_pages_to_export');
    if ($c !== 200 || !is_array($pages) || isset($pages['error'])) $r['errors'][] = "page ids: $c " . json_encode($pages);
    [$c, $home] = call($slug, 'breakdance_design_lib_get_homepage_id');
    $r['home'] = $home['id'] ?? null;
    if (!in_array((int) ($home['id'] ?? 0), array_map('intval', (array) $pages), true)) $r['errors'][] = 'home page ' . json_encode($home) . ' is not in the page list';
    [$c, $tpl] = call($slug, 'breakdance_design_lib_get_ids_of_templates_to_export');
    if ($c !== 200 || !isset($tpl['templateIds'])) $r['errors'][] = "template ids: $c " . json_encode($tpl);
    $r['counts'] = ['pages' => count((array) $pages)] + array_map('count', (array) $tpl);

    $blobs = [];
    foreach (['globalSettings' => 'breakdance_get_global_settings_for_design_library', 'presets' => 'breakdance_get_design_presets_for_design_library',
              'variables' => 'breakdance_get_variables_for_design_library', 'selectors' => 'breakdance_get_oxy_selectors_for_design_library'] as $k => $a) {
        [$c, $d, $len] = call($slug, $a);
        $r['parts'][$k] = "$c, {$len}b" . (isset($d['error']) ? ', error ' . $d['error'] : '');
        if ($c !== 200 || !is_array($d) || isset($d['error'])) $r['errors'][] = "$k: $c";
        $blobs[$k] = json_encode($d, JSON_UNESCAPED_SLASHES);
    }
    $gs = $blobs['globalSettings'];
    $r['selectors_mention_prefix'] = preg_match_all('/"name":"(abr|ath|dar|skn|attar)-/', $blobs['selectors']);
    $r['gs_has_store_vars'] = preg_match_all('/--store-[a-z-]+/', $gs);

    $types = []; $ids = []; $left = []; $rel = []; $links = []; $media = []; $items = [];
    $all = array_merge(array_map(fn($i) => ['page', $i], (array) $pages),
        ...array_map(fn($k) => array_map(fn($i) => [$k, $i], $tpl[$k] ?? []), ['templateIds', 'headerIds', 'footerIds', 'popupIds', 'blockIds']));
    foreach ($all as [$kind, $id]) {
        if ($kind === 'page') {
            [$c, $d] = call($slug, 'breakdance_design_lib_get_post_data', ['id' => $id, 'post_type' => 'page']);
            $ok = isset($d['postData'], $d['breakdanceData']);
            $tree = $ok ? ($d['breakdanceData']['tree_json_string'] ?? '') : '';
            $items[] = ['kind' => 'page', 'id' => $id, 'title' => $d['postData']['post_title'] ?? null, 'name' => $d['postData']['post_name'] ?? null,
                'status' => $d['postData']['post_status'] ?? null, 'http' => $c, 'ok' => $ok];
        } else {
            [$c, $d] = call($slug, 'breakdance_design_lib_get_template_data', ['id' => $id]);
            $ok = isset($d['title']) && array_key_exists('settings', $d);
            $tree = $ok && $d['breakdanceData'] ? ($d['breakdanceData']['tree_json_string'] ?? '') : '';
            $set = is_string($d['settings'] ?? null) ? json_decode($d['settings'], true) : ($d['settings'] ?? null);
            $items[] = ['kind' => $kind, 'id' => $id, 'title' => $d['title'] ?? null, 'postType' => $d['postType'] ?? null, 'fallback' => isset($d['isFallback']),
                'http' => $c, 'ok' => $ok || isset($d['isFallback']), 'rules' => json_encode($set['ruleGroups'] ?? $set['conditions'] ?? null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
        }
        if (!end($items)['ok']) $r['errors'][] = "$kind $id: http $c";
        if ($tree === '') continue;
        $parsed = json_decode($tree, true);
        if (!is_array($parsed)) { $r['errors'][] = "$kind $id: tree does not parse"; continue; }
        walk($parsed, $types, $ids, "$kind$id");
        $after = str_replace("[breakdance_dynamic field='home_url']", STORE, rewrite($tree, $provider, STORE));
        // Addresses still pointing at the library that are not media.
        if (preg_match_all('#glowplylibrary\.com[^"\s)]*#', str_replace('\/', '/', $after), $m))
            foreach ($m[0] as $u) if (strpos($u, '/wp-content/') === false) $left[$u] = "$kind $id";
        // Root-relative links that carry the library sub-path.
        if (preg_match_all('#"/' . preg_quote($slug, '#') . '/[^"]*"#', str_replace('\/', '/', $after), $m)) foreach ($m[0] as $u) $rel[$u] = "$kind $id";
        if (preg_match_all('#' . preg_quote(STORE, '#') . '[^"]*#', str_replace('\/', '/', $after), $m)) foreach ($m[0] as $u) $links[substr($u, strlen(STORE))] = 1;
        if (preg_match_all('#https?://[^"\s)]+/wp-content/[^"\s)\\\\]+#', str_replace('\/', '/', $tree), $m)) foreach ($m[0] as $u) $media[$u] = 1;
    }
    foreach (['globalSettings', 'selectors', 'variables', 'presets'] as $k)
        if (preg_match_all('#https?://[^"\s)\'\\\\]+/wp-content/[^"\s)\'\\\\]+#', str_replace('\/', '/', $blobs[$k]), $m)) foreach ($m[0] as $u) $media[$u] = 1;
    $bad = [];
    foreach (array_keys($media) as $u) { $h = head($u); if ($h !== 200) $bad[$u] = $h; }
    $r['items'] = $items;
    $r['types'] = $types; ksort($r['types']);
    $r['id_refs'] = array_values(array_unique($ids));
    $r['library_links_left'] = $left;
    $r['relative_library_links'] = $rel;
    $r['store_links'] = array_keys($links); sort($r['store_links']);
    $r['media'] = ['count' => count($media), 'broken' => $bad, 'hosts' => array_count_values(array_map(fn($u) => parse_url($u, PHP_URL_HOST) . '/' . explode('/', trim(parse_url($u, PHP_URL_PATH), '/'))[0], array_keys($media)))];
    $out[] = $r;
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
