<?php
// Any {var-<id>} reference (classes, global settings, published posts) to a Variable that no longer exists.
global $wpdb;
$v = json_decode((string) get_option('breakdance_variables_json_string'), true); if (is_string($v)) { $v = json_decode($v, true); }
$ids = []; foreach ((array) ($v['variables'] ?? $v) as $x) { if (is_array($x) && isset($x['id'])) { $ids[$x['id']] = $x['cssVariableName'] ?? ''; } }
$src = ['selectors' => (string) get_option('breakdance_oxy_selectors_json_string'), 'global settings' => (string) get_option('breakdance_global_settings_json_string')];
foreach ($wpdb->get_results("SELECT p.ID, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_breakdance_data' AND p.post_status IN ('publish','draft','private') AND p.post_type <> 'revision'") as $r) { $src["post {$r->ID}"] = $r->meta_value; }
$bad = [];
foreach ($src as $k => $s) { preg_match_all('/\{var-([0-9a-f-]{36})\}/', $s, $m); foreach (array_unique($m[1]) as $id) { if (!isset($ids[$id])) { $bad[] = "$k → $id"; } } }
echo count($ids), " variables; dangling refs: ", $bad ? implode(', ', $bad) : 'none', "\n";
$css = ''; foreach (['breakdance_oxy_selectors_json_string'] as $o) { $css .= (string) get_option($o); }
preg_match_all('/var\(\s*--([a-z0-9-]+)/', $css, $m); $names = array_flip(array_values($ids));
$miss = array_values(array_filter(array_unique($m[1]), function ($n) use ($names) { return strpos($n, 'bde-') !== 0 && !isset($names[$n]); }));
echo "var(--x) in classes with no Variable: ", $miss ? implode(' ', $miss) : 'none', "\n";
