<?php
// wp eval-file: decoded comparison of builder trees now vs a backup; prints every leaf that differs
// other than a link whose site address became the dynamic home address.
$b = json_decode(file_get_contents(getenv('OT_BACKUP')), true);
$home = untrailingslashit(home_url()); $dyn = "[breakdance_dynamic field='home_url']";
$tree = function ($raw) { $d = json_decode((string) $raw, true); return [json_decode($d['tree_json_string'] ?? 'null', true), array_diff_key((array) $d, ['tree_json_string' => 1])]; };
$flat = function ($x, $p = '') use (&$flat) { if (!is_array($x)) return [$p => $x]; $o = []; foreach ($x as $k => $v) $o += $flat($v, "$p/$k"); return $o; };
foreach (array_map('intval', explode(',', getenv('OT_POSTS'))) as $pid) {
  wp_cache_delete($pid, 'post_meta');
  [$t0, $m0] = $tree($b['posts'][$pid]['data']); [$t1, $m1] = $tree(get_metadata_raw('post', $pid, '_breakdance_data', true));
  $a = $flat($t0); $c = $flat($t1); $links = 0; $other = [];
  foreach (array_unique(array_merge(array_keys($a), array_keys($c))) as $k) {
    $x = $a[$k] ?? null; $y = $c[$k] ?? null; if ($x === $y) continue;
    if (is_string($y) && strpos($y, $dyn) === 0 && $x === $home . substr($y, strlen($dyn))) { $links++; continue; }
    $other[] = "$k: " . json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ' → ' . json_encode($y, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }
  echo "post $pid: $links link(s) changed, ", count($other), " other difference(s)", $m0 == $m1 ? '' : ', outer fields differ: ' . json_encode([$m0, $m1]), "\n";
  foreach (array_slice($other, 0, 12) as $o) echo "    $o\n";
}
