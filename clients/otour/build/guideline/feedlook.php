<?php
// Read-only: feed entries (active and inactive) that name the four sites, and each site's design-library settings.
$sites = ['abeer-perfumes', 'atheer-perfumes', 'dar-aloud', 'sakina-home'];
foreach (['gwm_inactive_entries', 'gwm_entries', 'gwm_websites'] as $o) {
  $v = get_option($o, null); if ($v === null) { echo "$o: (none)\n"; continue; }
  $a = is_string($v) ? json_decode($v, true) : $v; echo "$o: ", is_array($a) ? count($a) : gettype($v), " entries\n";
  foreach ((array) $a as $k => $e) { $j = wp_json_encode($e, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); foreach ($sites as $s) { if (strpos($j, "/$s") !== false) { echo "  [$k] ", substr($j, 0, 400), "\n"; } } }
  if (is_array($a) && $a) { echo "  sample: ", substr(wp_json_encode(reset($a), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 500), "\n"; }
}
foreach ($sites as $s) {
  $b = get_blog_id_from_url('glowplylibrary.com', "/$s/"); switch_to_blog($b);
  $st = get_option('breakdance_settings', []); $dl = [];
  foreach ((array) $st as $k => $v) { if (stripos($k, 'design_library') !== false || stripos($k, 'copy_from') !== false || stripos($k, 'relies') !== false) { $dl[$k] = $v; } }
  echo "$s (blog $b): ", wp_json_encode($dl), "\n";
  restore_current_blog();
}
