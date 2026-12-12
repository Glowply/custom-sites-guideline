<?php
// Read-only: saves this build's posts' builder data and its categories (slug, name) to <slug>/backup-<time>.json.
$slug = getenv('OT_SLUG'); $S = getenv('HOME') . "/otour-build/$slug"; $rec = json_decode(file_get_contents("$S/record.json"), true);
$ids = array_merge(array_values($rec['posts'] ?? []), array_values($rec['done']['pages'] ?? []), $rec['done']['cards']['blocks'] ?? []);
array_walk_recursive($rec['blocks'], function ($v, $k) use (&$ids) { if ($k === 'post_id') { $ids[] = $v; } });
$out = ['posts' => [], 'terms' => []];
foreach (array_unique(array_map('intval', $ids)) as $p) { if (get_post($p)) { $out['posts'][$p] = get_post_meta($p, '_breakdance_data', true); } }
foreach ($rec['catalog']['categories'] as $k => $t) { $x = get_term($t, 'product_cat'); $out['terms'][$k] = ['id' => $t, 'slug' => $x->slug, 'name' => $x->name]; }
$f = "$S/backup-" . gmdate('Ymd-His') . '.json'; file_put_contents($f, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$c = wp_count_posts('product'); echo "$slug: backup ", basename($f), ' (', count($out['posts']), ' posts, ', count($out['terms']), " categories); products published {$c->publish}, categories ", wp_count_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]), "\n";
