<?php
// Read-only: selectors and Variables that are not this rebuild's (new prefix) or Glowply's (store-*), and whether any live post uses them.
$slug = getenv('OT_SLUG'); $Q = trim(file_get_contents(getenv('HOME') . "/otour-build/$slug/tpl/parts/prefix.txt"));
$raw = get_option('breakdance_oxy_selectors_json_string'); $sel = is_string($raw) ? json_decode($raw, true) : $raw; if (is_string($sel)) { $sel = json_decode($sel, true); }
global $wpdb;
$live = implode("\n", $wpdb->get_col("SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_breakdance_data' AND p.post_status = 'publish' AND p.post_type IN ('page','breakdance_header','breakdance_footer','breakdance_template','breakdance_block')"));
$old = []; $used = [];
foreach ($sel as $s) {
  $n = $s['name'] ?? ''; if (strpos($n, "$Q-") === 0 || strpos($n, 'store-') === 0) { continue; }
  if (!empty($s['parentId']) || !empty($s['parent_id'])) { continue; }
  $old[] = $n; if (strpos($live, $s['id']) !== false) { $used[] = $n; }
}
echo "$slug: ", count($sel), " selectors, ", count($old), " old top-level: ", implode(' ', array_slice($old, 0, 200)), "\n  used by a published post: ", $used ? implode(' ', $used) : 'none', "\n";
$gs = json_decode((string) get_option('breakdance_global_settings_json_string'), true);
$vars = $gs['settings']['code']['css_variables'] ?? $gs['settings']['variables'] ?? null;
$vr = (string) get_option('breakdance_global_settings_json_string');
preg_match_all('/"cssVariableName":"([^"]+)"/', $vr, $m);
$nonstore = array_values(array_filter(array_unique($m[1]), function ($v) { return strpos($v, 'store-') !== 0; }));
echo "  variables not store-*: ", count($nonstore), ' ', implode(' ', array_slice($nonstore, 0, 60)), "\n";
