<?php
// Main site: import each thumbnail, then add the site to the picker feed INACTIVE with that thumbnail (OWNER-RULES 2).
$H = getenv('HOME');
$sites = [
  ['abeer-perfumes', 'عَبير · عطور', ['ecommerce', 'fashion']],
  ['atheer-perfumes', 'أَثير · عطور فاخرة', ['ecommerce', 'fashion']],
  ['dar-aloud', 'دار العود · عود وبخور', ['ecommerce', 'fashion']],
  ['sakina-home', 'سَكينة · عطور البيت', ['ecommerce', 'homedecor']],
];
$J = function ($x) { return wp_json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); };
$get = function () { $a = get_option('gwm_inactive_entries'); return is_string($a) ? json_decode($a, true) : (array) $a; };
foreach ($sites as [$slug, $name, $cats]) {
  $url = "https://glowplylibrary.com/$slug/";
  foreach ($get() as $e) { if (($e['url'] ?? '') === $url) { echo "$slug: already in the feed, skipped\n"; continue 2; } }
  $file = "$H/screencapture-glowplylibrary-$slug.jpg";
  require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
  $tmp = wp_tempnam($file); copy($file, $tmp);
  $id = media_handle_sideload(['name' => basename($file), 'tmp_name' => $tmp], 0);
  if (is_wp_error($id)) { echo "$slug: media error ", $id->get_error_message(), "\n"; continue; }
  unlink($file);
  $thumb = wp_get_attachment_url($id);
  $r = wp_get_ability('glowply/add-website')->execute(['name' => $name, 'url' => $url, 'active' => false, 'categories' => $cats, 'thumbnail_url' => $thumb]);
  echo "$slug: media $id $thumb; add-website ", is_wp_error($r) ? 'error ' . $r->get_error_message() : $J($r), "\n";
  foreach ($get() as $e) { if (($e['url'] ?? '') === $url) { echo "  entry: ", $J($e), "\n"; } }
}
