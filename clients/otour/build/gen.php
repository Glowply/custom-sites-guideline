<?php
/* عطور prototypes → Glowply library sites. Plain PHP (no WordPress):
     php gen.php <slug>
   Reads ~/otour-build/<slug>/proto.html (the owner's prototype, photos replaced by {{IMG:..}} in order of
   appearance) and sites.php (per-site links, category slugs, assumed product categories), and writes
   ~/otour-build/<slug>/gen/: design.css, header.html, footer.html, sections.json (+ sec-N.html), catalog.json,
   site.js, report.txt. Nothing here talks to the site; build.php does. */

$slug = $argv[1] ?? '';
$B = getenv('HOME') . "/otour-build";
$sites = require "$B/sites.php";
if (!isset($sites[$slug])) { fwrite(STDERR, "unknown site $slug\n"); exit(1); }
$cfg = $sites[$slug];
$P = $cfg['P'];
$src = file_get_contents("$B/$slug/proto.html");
$out = "$B/$slug/gen";
@mkdir($out, 0775, true);
$report = [];

// Photos in order of appearance (the extract wrote one placeholder for all of them).
$n = 0;
$src = preg_replace_callback('/\{\{IMG:[^}]*\}\}/', function () use (&$n) { $n++; return sprintf('{{IMG:%02d}}', $n); }, $src);
$report[] = "photos: $n";

preg_match('#<style>(.*?)</style>#s', $src, $m); $css = $m[1];
preg_match('#<body>(.*?)<script>(.*?)</script>#s', $src, $m); $body = $m[1]; $protoJs = $m[2];

/* ---------------------------------------------------------------- CSS */
function css_blocks($css) {
  $out = []; $n = strlen($css); $start = 0; $depth = 0; $pre = ''; $bs = 0; $q = null;
  for ($i = 0; $i < $n; $i++) {
    $c = $css[$i];
    if ($q) { if ($c === $q) { $q = null; } continue; }
    if ($c === '"' || $c === "'") { $q = $c; continue; }
    if ($c === '{') { if ($depth === 0) { $pre = trim(substr($css, $start, $i - $start)); $bs = $i + 1; } $depth++; }
    elseif ($c === '}') { $depth--; if ($depth === 0) { $out[] = [$pre, substr($css, $bs, $i - $bs)]; $start = $i + 1; } }
  }
  return $out;
}
function css_decls($body) {
  $out = []; $buf = ''; $d = 0; $q = null; $n = strlen($body);
  for ($i = 0; $i < $n; $i++) {
    $c = $body[$i];
    if ($q) { $buf .= $c; if ($c === $q) { $q = null; } continue; }
    if ($c === '"' || $c === "'") { $q = $c; $buf .= $c; continue; }
    if ($c === '(') { $d++; } elseif ($c === ')') { $d--; }
    if ($c === ';' && $d === 0) { $out[] = $buf; $buf = ''; continue; }
    $buf .= $c;
  }
  $out[] = $buf;
  $r = [];
  foreach ($out as $x) {
    $x = trim($x); if ($x === '') { continue; }
    $p = strpos($x, ':'); $r[] = [strtolower(trim(substr($x, 0, $p))), trim(substr($x, $p + 1))];
  }
  return $r;
}
function split_list($s) {
  $out = []; $buf = ''; $d = 0;
  foreach (str_split($s) as $c) { if ($c === '(') $d++; if ($c === ')') $d--; if ($c === ',' && $d === 0) { $out[] = trim($buf); $buf = ''; continue; } $buf .= $c; }
  $out[] = trim($buf);
  return $out;
}
// This site is Arabic only: logical sides become physical ones, thinking right to left (html-to-page would flip
// inset-inline as if the page were left to right).
function decl_rtl($prop, $val) {
  $map = ['inset-inline-start' => ['right'], 'inset-inline-end' => ['left'], 'inset-inline' => ['left', 'right'],
    'padding-inline-start' => ['padding-right'], 'padding-inline-end' => ['padding-left'],
    'margin-inline-start' => ['margin-right'], 'margin-inline-end' => ['margin-left']];
  if (!isset($map[$prop])) { return [[$prop, $val]]; }
  return array_map(function ($p) use ($val) { return [$p, $val]; }, $map[$prop]);
}
function prefix_sel($sel, $P) {
  $sel = preg_replace('/\s+/', ' ', trim($sel));
  $sel = preg_replace('/\b(nav|form|div|span|a|button|section|header|footer)\.(?=[a-z])/', '.', $sel);
  return preg_replace('/\.(-?[_a-zA-Z][\w-]*)/', '.' . $P . '-$1', $sel);
}
// Selectors the header widgets replace (the builder's menu, search, account and mini cart), written by hand below.
function header_skip($orig) {
  return (bool) preg_match('/nav\.main|\.menu-btn|body\.menu-open|^\.icons\b|\.icon-btn|^\.count$|^\.bar \.icons|^\.bar\.centered nav/', $orig);
}

$MQ = ['1100' => '@media (max-width: 1119px)', '900' => '@media (max-width: 1023px)', '640' => '@media (max-width: 767px)'];
$rules = [];      // key "media\nselector" => [media, selector, [prop => val]]
$order = [];
$keyframes = ''; $extraCss = ''; $root = [];
$navDecls = [];   // nav.main declarations per media (for the menu)
$add = function ($media, $sel, $decls) use (&$rules, &$order) {
  $k = $media . "\n" . $sel;
  if (!isset($rules[$k])) { $rules[$k] = [$media, $sel, []]; $order[] = $k; }
  foreach ($decls as [$p, $v]) { unset($rules[$k][2][$p]); $rules[$k][2][$p] = $v; }
};
// A later declaration for the same selector wins wherever its media applies, as in the prototype's cascade: it
// overrides the same property in earlier rules for that selector at a narrower breakpoint (written there too, as a store
// import merges breakpoints and would keep a removed value). (The builder
// writes every breakpoint after the base rules, so without this an early phone rule would beat a later base rule.)
$mqWidth = function ($m) { return $m === '' ? PHP_INT_MAX : (preg_match('/max-width:\s*(\d+)px/', $m, $x) ? (int) $x[1] : -1); };
$shadow = function ($media, $sel, $decls) use (&$rules, $mqWidth) {
  $w = $mqWidth($media);
  foreach ($rules as $k => [$m, $s, $d]) {
    if ($s !== $sel || $m === $media || $mqWidth($m) > $w) { continue; }
    foreach ($decls as [$p, $v]) { if (isset($rules[$k][2][$p])) { $rules[$k][2][$p] = $v; } }
  }
};
$walk = function ($blocks, $media) use (&$walk, &$add, $shadow, &$keyframes, &$extraCss, &$root, &$navDecls, $P, $MQ, &$report) {
  foreach ($blocks as [$pre, $bodyCss]) {
    if (stripos($pre, '@font-face') === 0) { continue; }
    if (stripos($pre, '@keyframes') === 0) { $keyframes .= "$pre{" . $bodyCss . "}\n"; continue; }
    if (stripos($pre, '@media') === 0) {
      if (preg_match('/max-width:\s*(\d+)px/', $pre, $mm) && isset($MQ[$mm[1]])) { $walk(css_blocks($bodyCss), $MQ[$mm[1]]); }
      else { $extraCss .= "$pre{" . $bodyCss . "}\n"; $report[] = "kept for the script (not a builder breakpoint): $pre"; }
      continue;
    }
    if ($pre === ':root') { foreach (css_decls($bodyCss) as [$p, $v]) { $root[$p] = $v; } continue; }
    $decls = [];
    foreach (css_decls($bodyCss) as [$p, $v]) { foreach (decl_rtl($p, $v) as $d) { $decls[] = $d; } }
    foreach (split_list($pre) as $orig) {
      if ($orig === 'nav.main') { $navDecls[$media ?: 'base'] = array_merge($navDecls[$media ?: 'base'] ?? [], $decls); }
      if (header_skip($orig)) { continue; }
      $sel = prefix_sel($orig, $P);
      $d2 = $decls;
      if ($orig === '.site-header') { foreach ($d2 as &$d) { if ($d[0] === 'top') { $d[1] = 'calc(var(--wp-admin--admin-bar--height, 0px) + 0px)'; } } unset($d); }
      // Prices come from the store (product_price): the amount, or a sale's <del> old price and <ins> new one.
      $sels = [$sel];
      if (preg_match('/\.' . $P . '-price strong$/', $sel)) { $base = substr($sel, 0, -strlen(' strong')); $sels = ["$base > .amount", "$base ins"]; $d2[] = ['text-decoration', 'none']; }
      if (preg_match('/\.' . $P . '-price s$/', $sel)) { $sels = [substr($sel, 0, -2) . ' del']; $d2[] = ['order', '1']; }
      // The add buttons are the store's own add-to-cart link inside our wrapper.
      foreach ($sels as $i => $s) { $sels[$i] = preg_replace('/\.' . $P . '-(add-circle|add-full)((?::hover|\.' . $P . '-done)*)/', '.' . $P . '-$1.bde-woo-loop-cart-button a.button.button$2', $s); }
      foreach ($sels as $s) { $shadow($media, $s, $d2); $add($media, $s, $d2); }
    }
  }
};
$walk(css_blocks(preg_replace('~/\*.*?\*/~s', '', $css)), '');

/* Header, by hand: the prototype's look on the builder's menu, search, account link and mini cart.
   (The builder writes its own widget rules after this stylesheet, so these selectors carry extra classes.) */
$nb = []; foreach ($navDecls['base'] ?? [] as [$p, $v]) { $nb[$p] = $v; }
$centered = strpos($body, 'bar centered') !== false;
// The prototype's own header icons, drawn as masks in the builder's buttons.
$iconOf = function ($re) use ($body) { return preg_match($re, $body, $m) ? $m[1] : ''; };
$svgMask = function ($svg) {
  $svg = preg_replace('/\s(width|height|aria-hidden|class)="[^"]*"/', '', $svg);
  $svg = str_replace(['currentColor', '<svg '], ['#000', "<svg xmlns='http://www.w3.org/2000/svg' "], $svg);
  $svg = str_replace('"', "'", $svg);
  return 'url("data:image/svg+xml,' . strtr(rawurlencode($svg), ['%20' => ' ', '%3D' => '=', '%3A' => ':', '%2F' => '/', '%27' => "'", '%2C' => ',']) . '")';
};
$icoSearch = $iconOf('#aria-label="بحث"><(svg\b.*?</svg>)#s');
$icoCart = $iconOf('#aria-label="السلة"><(svg\b.*?</svg>)#s');
$icoMenu = $iconOf('#data-menu-btn[^>]*><(svg\b.*?</svg>)#s');
foreach (['search' => $icoSearch, 'cart' => $icoCart, 'menu' => $icoMenu] as $k => $v) { if ($v === '') { $report[] = "header icon not found in the prototype: $k"; } }
$icoSize = function ($svg) { return preg_match('/\bwidth="(\d+)"/', $svg, $m) ? $m[1] . 'px' : '21px'; };
$maskDecls = function ($svg) use ($svgMask, $icoSize) {
  $u = $svgMask('<' . $svg);
  return [['content', '""'], ['display', 'block'], ['flex', 'none'], ['width', $icoSize('<' . $svg)], ['height', $icoSize('<' . $svg)], ['background-color', 'currentColor'],
    ['-webkit-mask-image', $u], ['mask-image', $u], ['-webkit-mask-size', '100% 100%'], ['mask-size', '100% 100%'], ['-webkit-mask-repeat', 'no-repeat'], ['mask-repeat', 'no-repeat'], ['-webkit-mask-position', 'center'], ['mask-position', 'center']];
};
$iconBtn = [['position', 'relative'], ['width', '44px'], ['height', '44px'], ['padding', '0'], ['margin', '0'], ['border', '0'], ['border-radius', '50%'], ['background', 'transparent'], ['color', 'inherit'], ['cursor', 'pointer'], ['display', 'inline-flex'], ['align-items', 'center'], ['justify-content', 'center'], ['gap', '0'], ['box-shadow', 'none'], ['transition', 'background .2s']];
$ML = ".$P-main .breakdance-menu-list .breakdance-menu-item .breakdance-menu-link";   // a menu link
$MN = ".$P-bar .$P-main .breakdance-menu";                                              // the menu, on phones
$S = ".$P-icons .$P-search .bde-search-form-v2__toggle";
$C = ".$P-icons .$P-cart .bde-mini-cart-toggle";
$hdr = [
  ['', ".$P-main", [['justify-self', 'center']]],
  ['', ".$P-icons", [['display', 'flex'], ['align-items', 'center'], ['gap', '2px'], ['justify-self', 'end']]],
  ['', ".$P-main .breakdance-menu-list", [['display', 'flex'], ['gap', $nb['gap'] ?? '30px'], ['font-size', $nb['font-size'] ?? '15.5px']] + (isset($nb['font-weight']) ? [3 => ['font-weight', $nb['font-weight']]] : [])],
  ['', $ML, [['position', 'relative'], ['padding', '6px 0'], ['margin', '0'], ['transition', 'color .2s'], ['color', 'inherit'], ['background', 'transparent'], ['font-size', 'inherit'], ['font-weight', 'inherit'], ['line-height', 'inherit'], ['white-space', 'normal']]],
  ['', "$ML::after", [['content', '""'], ['position', 'absolute'], ['left', '0'], ['right', '0'], ['bottom', '0'], ['height', '1px'], ['background', 'currentColor'], ['transform', 'scaleX(0)'], ['transition', 'transform .3s']]],
  ['', "$ML:hover", [['color', 'var(--accent)']]],
  ['', "$ML:hover::after", [['transform', 'scaleX(1)']]],
  ['', ".$P-main .breakdance-menu-list .$P-hot .breakdance-menu-link", [['color', 'var(--accent)']]],
  // Search, account and cart: the prototype's round 44px icon buttons.
  ['', ".$P-icon-btn", $iconBtn],
  ['', ".$P-icon-btn:hover", [['background', 'var(--hover)']]],
  ['', ".$P-icons .$P-search", [['display', 'flex']]],
  ['', $S, $iconBtn],
  ['', "$S:hover", [['background', 'var(--hover)'], ['color', 'inherit']]],
  ['', "$S > svg", [['display', 'none']]],
  ['', "$S::before", $icoSearch !== '' ? $maskDecls($icoSearch) : []],
  ['', ".$P-icons .$P-cart", [['display', 'flex']]],
  ['', $C, $iconBtn],
  ['', "$C:hover", [['background', 'var(--hover)'], ['color', 'inherit']]],
  ['', ".$P-icons .$P-cart .bde-mini-cart-toggle__icon", array_values(array_filter($icoCart !== '' ? $maskDecls($icoCart) : [], function ($d) { return $d[0] !== 'content'; }))],
  ['', ".$P-icons .$P-cart .bde-mini-cart-toggle__counter:not([data-count=\"0\"])", [['position', 'absolute'], ['top', '5px'], ['left', '3px'], ['right', 'auto'], ['min-width', '18px'], ['height', '18px'], ['padding', '0 5px'], ['border-radius', '9px'], ['background', 'var(--accent)'], ['color', 'var(--accent-ink)'], ['font-size', '11px'], ['font-weight', '700'], ['line-height', '1'], ['display', 'flex'], ['align-items', 'center'], ['justify-content', 'center'], ['margin', '0']]],
  // Phones: the prototype's menu button sits after the icons; the open menu is a full-width column under the bar.
  ['@media (max-width: 1023px)', ".$P-bar", [['grid-template-columns', 'auto 1fr auto'], ['gap', trim(preg_split('/\s+/', $rules["\n.$P-bar"][2]['gap'] ?? '12px')[0]) . ' 2px']]],
  ['@media (max-width: 1023px)', ".$P-bar .$P-main", [['display', 'contents']]],
  ['@media (max-width: 1023px)', ".$P-bar .$P-main > .bde-menu", [['display', 'contents']]],
  ['@media (max-width: 1023px)', $MN, [['display', 'contents']]],
  ['@media (max-width: 1023px)', ".$P-bar .$P-logo", [['grid-column', '1'], ['grid-row', '1']]],
  ['@media (max-width: 1023px)', ".$P-bar .$P-icons", [['grid-column', '2'], ['grid-row', '1']]],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-toggle", array_merge($iconBtn, [['grid-column', '3'], ['grid-row', '1']])],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-toggle:hover", [['background', 'var(--hover)']]],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-toggle-icon", [['display', 'none']]],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-toggle::before", $icoMenu !== '' ? $maskDecls($icoMenu) : []],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-list", [['grid-column', '1 / -1'], ['grid-row', '2'], ['display', 'flex'], ['flex-direction', 'column'], ['align-items', 'stretch'], ['gap', '0'], ['position', 'static'], ['top', 'auto'], ['bottom', 'auto'], ['left', 'auto'], ['width', 'auto'], ['max-height', 'none'], ['overflow', 'visible'], ['background', 'transparent'], ['box-shadow', 'none'], ['z-index', 'auto'], ['transition', 'none']]],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-list:not(.is-visible):not(.is-collapsing)", [['display', 'none']]],
  ['@media (max-width: 1023px)', "$MN .breakdance-menu-list.is-collapsing", [['transition', 'none']]],
  ['@media (max-width: 1023px)', ".$P-main .breakdance-menu-list > .breakdance-menu-item:last-child", [['border-bottom', '0']]],
  ['@media (max-width: 1023px)', $ML, [['padding', '13px 0'], ['border-top', '1px solid var(--line)']]],
  ['@media (max-width: 1023px)', "$ML::after", [['display', 'none']]],
];
if ($centered) { $hdr[] = ['', ".$P-bar.$P-centered .$P-main", [['justify-self', 'start'], ['order', '-1']]]; }
foreach ($hdr as [$mq, $s, $d]) { if ($d) { $add($mq, $s, $d); } }
// Builder icon wrappers take the size written on their <svg>, as the prototype's inline icons do.
$add('', ".$P-ico.bde-f-svg-icon2", [['width', 'auto'], ['height', 'auto']]);
$add('', ".$P-ico.bde-f-svg-icon2 > svg", [['width', 'auto'], ['height', 'auto']]);
// Builder sections: their inner container steps aside, so the section lays out like the prototype's own element.
// (Two classes: the builder writes each section's own container rule after this stylesheet.)
$add('', ".$P-bd.bde-section > .section-container", [['display', 'contents'], ['text-align', 'inherit']]);
$add('', ".$P-bd.bde-section", [['position', 'static']]);
// The shop's line for a category or search with no products (build step 'empty'), across the whole grid row.
$add('', ".$P-empty", [['grid-column', '1 / -1'], ['margin', '0'], ['padding', '8px 0 48px'], ['color', 'var(--soft)'], ['font-size', '16px']]);
foreach ($rules as $k => [$mq, $s, $d]) {
  if ($mq === '' && isset($d['position']) && preg_match('/^\.' . $P . '-[\w-]+$/', $s) && preg_match('#<(?:section|div|aside)\b[^>]*class="[^"]*\b' . preg_quote(substr($s, strlen($P) + 2), '#') . '\b#', $body)) {
    $add('', ".$P-bd$s", [['position', $d['position']]]);
  }
}
// The builder's own heading look (colour, font, sizes) gives way to the browser's, as in the prototype.
$hSize = ['h1' => '2em', 'h2' => '1.5em', 'h3' => '1.17em', 'h4' => '1em', 'h5' => '.83em', 'h6' => '.67em'];
foreach ($hSize as $h => $fs) {
  $have = $rules["\n$h"][2] ?? [];
  $dd = [];
  foreach (['color' => 'inherit', 'font-family' => 'inherit', 'line-height' => 'inherit', 'font-size' => $fs] as $p => $v) { if (!isset($have[$p])) { $dd[] = [$p, $v]; } }
  $add('', $h, $dd);
}
// A form field the builder wraps in a text block: the wrapper steps aside so the field is its row's own item again.
if (preg_match_all('#<[a-z]+\b[^>]*class="([^"]*)"[^>]*>\s*(?:<label\b[^>]*>.*?</label>\s*)?<input\b#s', $body, $im)) {
  foreach (array_unique($im[1]) as $c) { $c = preg_split('/\s+/', trim($c))[0]; $add('', ".$P-$c > .bde-f-text", [['display', 'contents']]); }
}
// The add buttons: the store's own add-to-cart link inside our wrapper. It carries the builder's shop-button look
// (colour, padding, radius, capitals), so the prototype's <button> look goes on with a stronger selector, starting
// from what a plain <button> in the prototype would have.
$AB = function ($k) use ($P) { return ".$P-$k.bde-woo-loop-cart-button a.button.button"; };
foreach (['add-circle', 'add-full'] as $k) {
  if (strpos($body, "class=\"$k\"") === false) { continue; }
  $have = $rules["\n" . $AB($k)][2] ?? [];
  $base = ['display' => 'inline-block', 'width' => 'auto', 'min-width' => '0', 'padding' => '1px 6px', 'margin' => '0', 'gap' => '0', 'position' => 'static', 'color' => 'inherit',
    'background' => 'transparent', 'border' => '0', 'border-radius' => '0', 'box-shadow' => 'none', 'font-family' => 'inherit', 'font-size' => 'inherit', 'font-weight' => 'inherit',
    'line-height' => 'inherit', 'letter-spacing' => 'inherit', 'text-transform' => 'none', 'text-decoration' => 'none', 'text-align' => 'center', 'transition' => 'none', 'cursor' => 'pointer'];
  if ($k === 'add-circle') { $base['font-size'] = '0'; }
  // A full-width button stretches across its card, as the prototype's <button> does in the card's column.
  if ($k === 'add-full') { $base['display'] = 'flex'; $base['width'] = '100%'; $base['align-items'] = 'center'; $base['justify-content'] = 'center'; }
  $dd = []; foreach ($base as $p => $v) { if (!isset($have[$p]) && !($p === 'background' && isset($have['background-color'])) && !($p === 'border' && (isset($have['border-color']) || isset($have['border-width'])))) { $dd[] = [$p, $v]; } }
  $add('', $AB($k), $dd);
  $add('', ".$P-$k.bde-woo-loop-cart-button .added_to_cart", [['display', 'none']]);
  // A worded button keeps the prototype's words on simple products (the store would write «إضافة إلى السلة»).
  // Other kinds keep the store's own words («اختر الخيارات», «اقرأ المزيد»), which say what the button does there.
  if (preg_match('#<button class="' . $k . '"[^>]*>([^<]+)</button>#u', $body, $lm) && trim($lm[1]) !== '') {
    $add('', $AB($k) . '.product_type_simple', [['font-size', '0']]);
    $add('', $AB($k) . '.product_type_simple::after', [['content', '"' . trim($lm[1]) . '"'], ['font-size', $have['font-size'] ?? '15px']]);
  }
}
$add('', ".$P-add-circle", [['flex-shrink', '0']]);
$icoPlus = preg_match('#<button class="add-circle"[^>]*><(svg\b.*?</svg>)#s', $body, $pm) ? $pm[1] : '';
if ($icoPlus !== '') {
  $add('', $AB('add-circle') . '::before', array_merge($maskDecls($icoPlus), [['position', 'static'], ['opacity', '1'], ['transform', 'none'], ['left', 'auto'], ['top', 'auto'], ['pointer-events', 'none']]));
}

/* Inline styles in the prototype become classes (written at every breakpoint, as an inline style would win). */
$inline = []; $inlineCss = [];
$styleClass = function ($style) use (&$inline, &$inlineCss, $P) {
  $style = trim($style, " ;");
  if (!isset($inline[$style])) { $c = "$P-x" . (count($inline) + 1); $inline[$style] = $c; $inlineCss[$c] = $style; }
  return $inline[$style];
};

/* ---------------------------------------------------------------- HTML */
function top_elements($html) {
  $void = ['img', 'br', 'input', 'meta', 'link', 'hr', 'source', 'wbr'];
  preg_match_all('#<(/?)([a-zA-Z][\w-]*)\b[^>]*?(/?)>#', $html, $mm, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
  $out = []; $depth = 0; $start = null; $tag = null;
  foreach ($mm as $m) {
    [$full, $off] = $m[0]; $close = $m[1][0] === '/'; $t = strtolower($m[2][0]); $self = $m[3][0] === '/' || in_array($t, $void, true);
    if ($close) { $depth--; if ($depth === 0) { $out[] = substr($html, $start, $off + strlen($full) - $start); } continue; }
    if ($depth === 0) { $start = $off; }
    if ($self) { if ($depth === 0) { $out[] = $full; } continue; }
    $depth++;
  }
  return $out;
}
function attrs($tag) { preg_match_all('/([\w:-]+)(?:="([^"]*)")?/', preg_replace('/^<\w+|\/?>$/', '', $tag), $m, PREG_SET_ORDER); $a = []; foreach ($m as $x) { $a[$x[1]] = $x[2] ?? ''; } return $a; }
function text_of($h) { return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8'))); }
function num($s) { return (int) preg_replace('/[^\d]/', '', $s); }

$links = $cfg['links'];
$unmapped = [];
$tx = function ($h, $where) use ($P, $links, &$unmapped, $styleClass, &$images) {
  // Links: the prototype's "#" go where the site config says (by the link's text).
  $h = preg_replace_callback('#<a\b([^>]*)>(.*?)</a>#s', function ($m) use ($links, &$unmapped, $where) {
    if (strpos($m[1], 'href="#"') === false) { return $m[0]; }
    $t = text_of($m[2]); $a = attrs('<a' . $m[1] . '>');
    $key = $t !== '' ? $t : ($a['aria-label'] ?? '');
    if (isset($links[$key])) { return '<a' . str_replace('href="#"', 'href="' . $links[$key] . '"', $m[1]) . '>' . $m[2] . '</a>'; }
    $unmapped[] = "$where: «{$key}» stays #";
    return $m[0];
  }, $h);
  // Inline style="" → a class.
  $h = preg_replace_callback('#<([a-z0-9]+)\b([^>]*?)\sstyle="([^"]*)"([^>]*)>#', function ($m) use ($styleClass) {
    $c = $styleClass($m[3]); $rest = $m[2] . $m[4];
    if (preg_match('/class="([^"]*)"/', $rest)) { $rest = preg_replace('/class="([^"]*)"/', 'class="$1 ' . $c . '"', $rest, 1); return "<{$m[1]}$rest>"; }
    return "<{$m[1]}$rest class=\"$c\">";
  }, $h);
  // Static photos: the media URL now, the library image set by build.php (in this order).
  $h = preg_replace_callback('#<img\b([^>]*)>#', function ($m) use ($where, &$images) {
    $a = attrs('<img' . $m[1] . '>');
    if (!preg_match('/\{\{IMG:(\d+)\}\}/', $a['src'] ?? '', $mm)) { return $m[0]; }
    $images[$where][] = ['img' => $mm[1], 'alt' => $a['alt'] ?? '', 'eager' => isset($a['fetchpriority'])];
    $cls = isset($a['class']) ? ' class="' . $a['class'] . '"' : '';
    return '<img src="{{IMGURL:' . $mm[1] . '}}" alt="' . ($a['alt'] ?? '') . '"' . $cls . '>';
  }, $h);
  $h = preg_replace('/\sdata-(add|menu-btn)(="[^"]*")?/', '', $h);
  // Classes get the site's prefix (WooCommerce and the builder use names like .products, .price, .count).
  $h = preg_replace_callback('/\sclass="([^"]*)"/', function ($m) use ($P) {
    return ' class="' . implode(' ', array_map(function ($c) use ($P) { return strpos($c, "$P-") === 0 ? $c : "$P-$c"; }, preg_split('/\s+/', trim($m[1])))) . '"';
  }, $h);
  $h = preg_replace('/<svg\b(?![^>]*class=)/', '<svg class="' . $P . '-ico"', $h);
  return $h;
};

/* Collections → loops; their items → the sample catalogue. */
$catalog = ['rows' => [], 'categories' => []];
$images = [];
$rowNo = 0;
$cardHtml = null;
$body = preg_replace_callback('#<div class="products">((?:\s*<article\b.*?</article>)+)\s*</div>#s', function ($m) use (&$catalog, &$rowNo, &$cardHtml, $cfg, $P) {
  preg_match_all('#<article\b.*?</article>#s', $m[1], $cards);
  $row = [];
  foreach ($cards[0] as $c) {
    preg_match('#<h3 class="card-title"><a href="\#">(.*?)</a>#s', $c, $t);
    preg_match('#\{\{IMG:(\d+)\}\}"[^>]*?alt="([^"]*)"#', $c, $im);
    preg_match('#<img [^>]*style="object-position:([^"]*)"#', $c, $op);
    preg_match('#<span class="card-meta">(.*?)</span>#s', $c, $me);
    preg_match('#<div class="price"><strong>(.*?)</strong>(?:<s>(.*?)</s>)?#s', $c, $pr);
    preg_match('#<span class="badge">(.*?)</span>#s', $c, $bd);
    $row[] = ['name' => text_of($t[1]), 'img' => $im[1], 'alt' => $im[2], 'pos' => $op[1] ?? null, 'meta' => text_of($me[1] ?? ''),
      'price' => num($pr[2] ?? $pr[1]), 'sale' => isset($pr[2]) && $pr[2] !== '' ? num($pr[1]) : null, 'badge' => text_of($bd[1] ?? '')];
  }
  $catalog['rows'][] = $row;
  $card = $cards[0][0];
  $full = strpos($card, 'add-full') !== false;
  $card = preg_replace('#<a href="\#" class="card-img"><img[^>]*></a>#', '<a bd-href="post_permalink" class="card-img"><img bd-src="product_image" bd-alt="post_title"></a>', $card);
  $badge = '<span class="badge" bd-bind="post_custom_field" bd-params=\'{"key":"_ot_badge"}\'></span>';
  if (strpos($card, '<span class="badge">') !== false) { $card = preg_replace('#<span class="badge">.*?</span>#s', $badge, $card); }
  else { $card = str_replace('</a><button class="fav"', '</a>' . $badge . '<button class="fav"', $card); }
  $card = preg_replace('#aria-label="أضف [^"]*? إلى المفضلة"#u', 'aria-label="أضف إلى المفضلة"', $card);
  $card = preg_replace('#<span class="card-meta">.*?</span>#s', '<span class="card-meta" bd-bind="post_custom_field" bd-params=\'{"key":"_ot_meta"}\'></span>', $card);
  $card = preg_replace('#<h3 class="card-title"><a href="\#">.*?</a></h3>#s', '<h3 class="card-title"><a bd-href="post_permalink" bd-bind="post_title"></a></h3>', $card);
  $card = preg_replace('#<div class="price">.*?</div>#s', '<div class="price" bd-bind="product_price"></div>', $card);
  $card = preg_replace('#<button class="(add-circle|add-full)"[^>]*>.*?</button>#s', '<div bd-woo="add-to-cart" class="$1"></div>', $card);
  if ($cardHtml === null) { $cardHtml = $card; }
  $q = $rowNo === 0 ? ' bd-featured="true"' : '';
  $name = $cfg['name_plain'] . ' — بطاقة منتج';
  $rowNo++;
  return '<div class="products" bd-loop="products" bd-loop-name="' . $name . '" bd-limit="4" bd-orderby="date" bd-order="DESC"' . $q . '>' . $card . '</div>';
}, $body);

$body = preg_replace_callback('#<div class="cats">((?:\s*<a href="\#" class="cat">.*?</a>)+)\s*</div>#s', function ($m) use (&$catalog, $cfg) {
  preg_match_all('#<a href="\#" class="cat">(.*?)</a>#s', $m[1], $tiles);
  foreach ($tiles[1] as $i => $t) {
    preg_match('#\{\{IMG:(\d+)\}\}"[^>]*?alt="([^"]*)"#', $t, $im);
    preg_match('#<small>(.*?)</small>#s', $t, $sm);
    $label = preg_match('#<span class="cat-label">(.*?)<i>#s', $t, $l) ? $l[1] : (preg_match('#<b>(.*?)(?:<small>|</b>)#s', $t, $l) ? $l[1] : '');
    $catalog['categories'][] = ['slug' => $cfg['cats'][$i], 'name' => text_of($label), 'desc' => text_of($sm[1] ?? ''), 'img' => $im[1], 'alt' => $im[2]];
  }
  $tile = $tiles[1][0];
  $tile = preg_replace('#<img[^>]*>#', '<img bd-src="woocommerce_category_image" bd-alt="term_name">', $tile);
  if (strpos($tile, 'cat-label') !== false) { $tile = preg_replace('#<span class="cat-label">.*?<i>#s', '<span class="cat-label"><span bd-bind="term_name"></span><i>', $tile); }
  elseif (strpos($tile, '<small>') !== false) { $tile = preg_replace('#<b>.*?</b>#s', '<b><span bd-bind="term_name"></span><small bd-bind="term_description"></small></b>', $tile); }
  else { $tile = preg_replace('#<b>.*?</b>#s', '<b bd-bind="term_name"></b>', $tile); }
  return '<div class="cats" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="' . $cfg['name_plain'] . ' — بطاقة فئة"><a bd-href="term_permalink" class="cat">' . $tile . '</a></div>';
}, $body);

/* Bento tiles that each have their own place in the grid (tile t-a, t-b …) stay as drawn, one category each in
   sites.php 'tiles' order: the category is made from the tile (name, note, photo) and the tile links to it. */
if (!empty($cfg['tiles'])) {
  $ti = 0;
  $body = preg_replace_callback('#<a href="\#" class="tile ([^"]*)">(.*?)</a>#s', function ($m) use (&$catalog, &$ti, $cfg) {
    $slug = $cfg['tiles'][$ti++] ?? null;
    if (!$slug) { return $m[0]; }
    preg_match('#\{\{IMG:(\d+)\}\}"[^>]*?alt="([^"]*)"#', $m[2], $im);
    preg_match('#<h3><small>(.*?)</small>(.*?)</h3>#s', $m[2], $h);
    $catalog['categories'][] = ['slug' => $slug, 'name' => text_of($h[2] ?? ''), 'desc' => text_of($h[1] ?? ''), 'img' => $im[1], 'alt' => $im[2]];
    return '<a href="{{CAT:' . $slug . '}}" class="tile ' . $m[1] . '">' . $m[2] . '</a>';
  }, $body);
}

/* Header */
preg_match('#<div class="announce">(.*?)</div>#s', $body, $ann);
preg_match('#<a href="\#" class="logo">(.*?)</a>#s', $body, $logo);
preg_match('#<a href="\#" class="icon-btn" aria-label="حسابي">(.*?)</a>#s', $body, $acct);
preg_match('#<nav class="main"[^>]*>(.*?)</nav>#s', $body, $nav);
preg_match_all('#<a href="\#"([^>]*)>(.*?)</a>#s', $nav[1], $navA, PREG_SET_ORDER);
$menu = [];
foreach ($navA as $i => $a) { $t = text_of($a[2]); $menu[] = ['text' => $t, 'url' => $cfg['nav'][$t] ?? '#', 'hot' => strpos($a[1], 'style=') !== false]; if (!isset($cfg['nav'][$t])) { $unmapped[] = "menu: «{$t}» stays #"; } }
$header = '<div class="announce">' . $ann[1] . '</div>' . "\n" .
  '<header class="site-header"><div class="container bar' . ($centered ? ' centered' : '') . '">' . "\n" .
  '<a href="{{HOME}}" class="logo">' . $logo[1] . "</a>\n<div class=\"main\"></div>\n" .
  '<div class="icons"><div bd-woo="search" class="search"></div><a href="{{ACCOUNT}}" class="icon-btn" aria-label="حسابي">' . $acct[1] . '</a><div bd-woo="mini-cart" class="cart"></div></div>' . "\n</div></header>";
$header = $tx($header, 'header');

/* Footer (with what sits between </main> and it, and the toast) */
preg_match('#</main>(.*?<footer class="site-footer">.*?</footer>\s*<div class="toast"[^>]*></div>)#s', $body, $ft);
$footer = $tx(trim($ft[1]), 'footer');

/* Home sections: each top-level element of <main> becomes a builder Section with its classes and attributes. */
preg_match('#<main>(.*?)</main>#s', $body, $mn);
$sections = [];
foreach (top_elements($mn[1]) as $i => $el) {
  preg_match('#^<(\w+)([^>]*)>#', $el, $open);
  $a = attrs($open[0]);
  $inner = preg_replace('#^<\w+[^>]*>|</\w+>$#', '', $el);
  $where = 'sec' . ($i + 1);
  $classes = isset($a['class']) ? preg_split('/\s+/', $a['class']) : [];
  if (isset($a['style'])) { $classes[] = substr($styleClass($a['style']), strlen("$P-")); }
  $attr = [];
  foreach ($a as $k => $v) { if (!in_array($k, ['class', 'style'], true)) { $attr[] = ['name' => $k, 'value' => $v]; } }
  $html = $tx($inner, $where);
  file_put_contents("$out/$where.html", $html);
  $sections[] = ['file' => "$where.html", 'tag' => $open[1], 'classes' => array_merge(["$P-bd"], array_map(function ($c) use ($P) { return "$P-$c"; }, $classes)), 'attributes' => $attr, 'images' => $images[$where] ?? []];
}

/* Store pages the prototype doesn't have (shop, product, cart, checkout, account), built from its own parts:
   its section, container and section head, its product card, its buttons and colours. The store's own parts
   (cart, checkout, product buy box, mini cart) take the prototype's colours through the builder's shop variables. */
$store = ['sections' => ["$P-bd", "$P-section", "$P-store"]];
file_put_contents("$out/shop.html", $tx('<div class="container">' . "\n" . '<div class="s-head"><div><h1 class="s-title" bd-bind="archive_title" bd-params=\'{"disable_prefix":true}\'></h1></div></div>' . "\n" .
  '<div class="products" bd-loop="products" bd-loop-name="' . $cfg['name_plain'] . ' — بطاقة منتج (المتجر)">' . $cardHtml . "</div>\n</div>", 'shop'));
file_put_contents("$out/product.html", $tx('<div bd-woo="product" class="pdp section store">' . "\n" .
  '<div class="container pdp-top">' . "\n" .
  '<div class="pdp-media"><div bd-woo="gallery" class="pdp-gallery"></div><div bd-woo="gallery-thumbs" class="pdp-thumbs"></div></div>' . "\n" .
  '<div class="pdp-summary"><div bd-woo="breadcrumbs" class="pdp-crumbs"></div>' .
  '<h1 bd-woo="title" class="pdp-title"></h1><div bd-woo="price" class="pdp-price"></div><div bd-woo="excerpt" class="pdp-excerpt"></div><div bd-woo="add-to-cart" class="pdp-cta"></div></div>' . "\n</div>\n" .
  '<div class="container pdp-more"><div bd-woo="tabs" class="pdp-tabs"></div></div>' . "\n" .
  '<div class="container pdp-more"><div class="s-head"><div><h2 class="s-title">منتجات مشابهة</h2></div></div><div class="products" bd-loop="products" bd-loop-name="' . $cfg['name_plain'] . ' — بطاقة منتج (مشابهة)" bd-query=\'{"source":"related","includeByTaxonomies":["product_cat"],"postsPerPage":4}\'>' . $cardHtml . '</div></div>' . "\n</div>", 'product'));
file_put_contents("$out/page.html", $tx('<div class="container">' . "\n" . '<div class="s-head"><div><h1 class="s-title" bd-bind="post_title"></h1></div></div>' . "\n" . '<div class="store-body"></div>' . "\n</div>", 'page'));
$brandVars = [
  ['--bde-button-primary-background-color', 'var(--accent)'], ['--bde-button-primary-background-color-hover', 'var(--accent-hover)'],
  ['--bde-button-primary-text-color', 'var(--accent-ink)'], ['--bde-button-primary-text-color-hover', 'var(--accent-ink)'],
  ['--bde-button-primary-border-color', 'var(--accent)'], ['--bde-button-primary-border-color-hover', 'var(--accent-hover)'],
  ['--bde-button-secondary-background-color', 'transparent'], ['--bde-button-secondary-background-color-hover', 'var(--ink)'],
  ['--bde-button-secondary-text-color', 'var(--ink)'], ['--bde-button-secondary-text-color-hover', 'var(--bg)'],
  ['--bde-button-secondary-border-color', 'var(--line-strong)'], ['--bde-button-secondary-border-color-hover', 'var(--ink)'],
  ['--bde-button-border-radius', 'var(--r-btn)'], ['--bde-button-font-weight', '600'],
  ['--bde-brand-primary-color', 'var(--accent)'], ['--bde-brand-primary-color-hover', 'var(--accent-hover)'],
  ['--bde-links-color', 'var(--accent)'], ['--bde-links-color-hover', 'var(--accent-hover)'],
  ['--bde-woo-base-primary-color', 'var(--accent)'], ['--bde-woo-base-primary-color-hover', 'var(--accent-hover)'], ['--bde-woo-base-text-on-primary-color', 'var(--accent-ink)'],
  ['--bde-woo-base-headings-color', 'var(--ink)'], ['--bde-woo-base-text-color', 'var(--ink)'], ['--bde-woo-base-border-color', 'var(--line)'],
  ['--bde-body-text-color', 'var(--ink)'], ['--bde-headings-color', 'var(--ink)'], ['--bde-body-font-family', 'var(--font-b)'], ['--bde-heading-font-family', 'var(--font-h)'],
  // The shop parts read these, which the builder works out once for the whole page; set here they follow the design.
  ['--bde-woo-typography__size-extra-large-font-family', 'var(--font-h)'], ['--bde-woo-typography__size-large-font-family', 'var(--font-h)'], ['--bde-woo-typography__size-medium-font-family', 'var(--font-h)'],
  ['--bde-woo-typography__size-small-font-family', 'var(--font-b)'], ['--bde-woo-typography__size-standard-font-family', 'var(--font-b)'],
  ['--bde-woo-buttons-and-links__text-link-color', 'var(--accent)'], ['--bde-woo-buttons-and-links__text-link-color-hover', 'var(--accent-hover)'],
  ['--bde-woo-buttons-and-links__nav-link-color', 'var(--ink)'], ['--bde-woo-buttons-and-links__nav-link-color-active', 'var(--accent)'], ['--bde-woo-buttons-and-links__nav-link-color-hover', 'var(--accent-ink)'], ['--bde-woo-buttons-and-links__nav-link-background-active', 'var(--tint)'],
  ['--bde-woo-sale-badge__background-color', 'var(--accent)'], ['--bde-woo-sale-badge__text-color', 'var(--accent-ink)'], ['--bde-woo-ratings__star-color', 'var(--accent)'],
  ['--bde-woo-tables__background-color', 'transparent'], ['--bde-woo-tables__header-color', 'var(--tint)'], ['--bde-woo-tables__border-color', 'var(--line)'], ['--bde-woo-product-images__border-color', 'var(--line)'],
  ['--bde-woo-forms__inputs-background-color', 'transparent'], ['--bde-woo-forms__inputs-background-color-focused', 'transparent'], ['--bde-woo-forms__inputs-border-color', 'var(--line-strong)'], ['--bde-woo-forms__inputs-border-color-focused', 'var(--ink)'],
  ['--bde-woo-forms__inputs-text-color', 'var(--ink)'], ['--bde-woo-forms__inputs-placeholder-color', 'var(--soft)'], ['--bde-woo-forms__labels-color', 'var(--ink)'], ['--bde-woo-forms__labels-required-color', 'var(--accent)'], ['--bde-woo-forms__inputs-select2-hover-item', 'var(--accent)'],
  ['--bde-woo-wrappers__background-color', 'transparent'], ['--bde-woo-wrappers__border-color', 'var(--line)'],
  ['--bde-woo-payment-box-background-color', 'var(--tint)'], ['--bde-woo-payment-box-border-color', 'var(--line)'], ['--bde-woo-select2__active-item-background-color', 'var(--tint)'],
  ['--bde-woo-buttons-and-links__disabled-button-color', 'var(--line-strong)'], ['--bde-woo-buttons-and-links__disabled-button-text-color', 'var(--accent-ink)'],
  ['--bde-woo-notices__border-radius', '14px'], ['--bde-woo-notices__info-background', 'var(--tint)'], ['--bde-woo-notices__info-text', 'var(--ink)'], ['--bde-woo-notices__info-link-text', 'var(--accent)'], ['--bde-woo-notices__info-link-text-hover', 'var(--accent-hover)'],
  ['--bde-woo-notices__success-background', 'var(--tint)'], ['--bde-woo-notices__success-text', 'var(--ink)'], ['--bde-woo-notices__success-link-text', 'var(--accent)'], ['--bde-woo-notices__success-link-text-hover', 'var(--accent-hover)'],
  ['--bde-woo-notices__error-background', 'var(--tint)'], ['--bde-woo-notices__error-text', 'var(--accent)'], ['--bde-woo-notices__error-link-text', 'var(--accent)'], ['--bde-woo-notices__error-link-text-hover', 'var(--accent-hover)'],
];
$add('', ".$P-site-header", $brandVars);
$add('', ".$P-store", $brandVars);
// Inner shop parts (checkout fields, the payment area) carry .bde-global-css-vars, which declares these again from
// the page's values; one more class keeps the design's.
$add('', ".$P-site-header .bde-global-css-vars", $brandVars);
$add('', ".$P-store .bde-global-css-vars", $brandVars);
$h = [['font-family', 'var(--font-h)'], ['font-weight', 'var(--h-weight)'], ['color', 'var(--ink)']];
foreach ([
  ['', ".$P-products .bde-posts-pagination", [['grid-column', '1 / -1'], ['margin-top', '16px']]],
  ['', ".$P-pdp-top", [['display', 'grid'], ['grid-template-columns', 'minmax(0, 1.05fr) minmax(0, 1fr)'], ['gap', '64px'], ['align-items', 'start']]],
  ['', ".$P-pdp-media", [['display', 'grid'], ['gap', '12px'], ['min-width', '0']]],
  ['', ".$P-pdp-gallery", [['aspect-ratio', 'var(--card-ratio)'], ['max-height', 'min(80vh, 760px)'], ['border-radius', 'var(--r-card)'], ['overflow', 'hidden'], ['background', 'var(--tint)']]],
  ['', ".$P-pdp-gallery .swiper-slide", [['position', 'relative']]],
  ['', ".$P-pdp-gallery .bde-swiper__slide", [['position', 'absolute'], ['top', '0'], ['right', '0'], ['bottom', '0'], ['left', '0'], ['display', 'block']]],
  ['', ".$P-pdp-gallery .bde-swiper__slide .bde-swiper__image", [['width', '100%'], ['height', '100%'], ['object-fit', 'cover']]],
  ['', ".$P-pdp-thumbs:has(.swiper-slide:only-child)", [['display', 'none']]],
  ['', ".$P-pdp-thumbs .swiper-slide", [['position', 'relative'], ['width', '100%'], ['aspect-ratio', 'var(--card-ratio)'], ['border-radius', '12px'], ['overflow', 'hidden'], ['opacity', '.55'], ['transition', 'opacity .2s'], ['cursor', 'pointer']]],
  ['', ".$P-pdp-thumbs .bde-swiper__slide", [['position', 'absolute'], ['top', '0'], ['right', '0'], ['bottom', '0'], ['left', '0'], ['display', 'block']]],
  ['', ".$P-pdp-thumbs .bde-swiper__slide .bde-swiper__image", [['width', '100%'], ['height', '100%'], ['object-fit', 'cover']]],
  ['', ".$P-pdp-thumbs .swiper-slide-thumb-active", [['opacity', '1']]],
  ['', ".$P-pdp-summary", [['display', 'flex'], ['flex-direction', 'column'], ['gap', '14px'], ['position', 'sticky'], ['top', 'calc(var(--wp-admin--admin-bar--height, 0px) + 110px)']]],
  ['', ".$P-pdp-crumbs", [['font-size', '13.5px'], ['color', 'var(--muted)']]],
  ['', ".$P-pdp-crumbs a", [['color', 'inherit']]],
  ['', ".$P-pdp-title", array_merge($h, [['font-size', 'clamp(28px, 3vw, 40px)'], ['line-height', '1.25'], ['margin', '0']])],
  ['', ".$P-pdp-summary .$P-pdp-title", array_merge($h, [['font-size', 'clamp(28px, 3vw, 40px)'], ['line-height', '1.25'], ['margin', '0'], ['padding', '0'], ['text-align', 'start']])],
  ['', ".$P-pdp-price", [['font-size', '24px'], ['font-weight', '700'], ['color', 'var(--ink)']]],
  ['', ".$P-pdp-price .price", [['margin', '0'], ['display', 'flex'], ['flex-wrap', 'wrap'], ['gap', '12px'], ['align-items', 'baseline'], ['color', 'inherit'], ['font-size', 'inherit']]],
  ['', ".$P-pdp-price del", [['order', '1'], ['color', 'var(--soft)'], ['font-size', '16px'], ['font-weight', '400']]],
  ['', ".$P-pdp-price ins", [['text-decoration', 'none']]],
  ['', ".$P-pdp-excerpt", [['color', 'var(--muted)'], ['line-height', '1.8']]],
  ['', ".$P-pdp-excerpt:empty", [['display', 'none']]],
  ['', ".$P-pdp-cta form.cart", [['display', 'flex'], ['flex-wrap', 'wrap'], ['gap', '12px'], ['align-items', 'stretch'], ['margin', '8px 0 0']]],
  ['', ".$P-pdp-cta button.single_add_to_cart_button", [['flex', '1'], ['min-height', '52px'], ['padding', '0 30px'], ['border-radius', 'var(--r-btn)'], ['font-size', '15.5px'], ['font-weight', '600']]],
  ['', ".$P-pdp-more", [['margin-top', '72px']]],
  // A product with no related products (alone in its category): the related section has nothing to show, so it hides.
  ['', ".$P-pdp-more:has(.$P-products):not(:has(.$P-card))", [['display', 'none']]],
  // The store's tabs (reviews …) draw their own light 2px frame; the prototype's thin line and card corners instead.
  ['', ".$P-pdp-more .bde-accordion--bordered", [['--bde-accordion-border-color', 'var(--line)'], ['--bde-accordion-border-width', '1px'], ['--bde-accordion-border-radius', 'var(--r-card)']]],
  ['', ".$P-pdp > .woocommerce-notices-wrapper", [['max-width', '1320px'], ['margin', '0 auto 24px'], ['padding-left', '40px'], ['padding-right', '40px'], ['display', 'grid'], ['gap', '10px']]],
  ['', ".$P-pdp > .woocommerce-notices-wrapper:empty", [['display', 'none']]],
  ['', ".$P-pdp .woocommerce-message", [['display', 'flex'], ['flex-wrap', 'wrap'], ['align-items', 'center'], ['justify-content', 'space-between'], ['gap', '8px 16px'], ['margin', '0'], ['padding', '14px 18px'], ['border', '0'], ['border-radius', '14px'], ['background', 'var(--tint)'], ['color', 'var(--ink)'], ['font-weight', '500']]],
  ['', ".$P-pdp .woocommerce-info", [['display', 'flex'], ['flex-wrap', 'wrap'], ['align-items', 'center'], ['gap', '8px 16px'], ['margin', '0'], ['padding', '14px 18px'], ['border', '0'], ['border-radius', '14px'], ['background', 'var(--tint)'], ['color', 'var(--ink)'], ['font-weight', '500']]],
  ['', ".$P-pdp .woocommerce-error", [['display', 'grid'], ['gap', '6px'], ['margin', '0'], ['padding', '14px 18px'], ['border', '0'], ['border-radius', '14px'], ['background', 'var(--tint)'], ['color', 'var(--accent)'], ['font-weight', '500'], ['list-style', 'none']]],
  ['@media (max-width: 1023px)', ".$P-pdp-top", [['grid-template-columns', 'minmax(0, 1fr)'], ['gap', '32px']]],
  ['@media (max-width: 1023px)', ".$P-pdp-summary", [['position', 'static']]],
  ['@media (max-width: 767px)', ".$P-pdp > .woocommerce-notices-wrapper", [['padding-left', '20px'], ['padding-right', '20px']]],
  ['@media (max-width: 767px)', ".$P-pdp-more", [['margin-top', '56px']]],
] as [$mq, $s, $d]) { $add($mq, $s, $d); }

// A blurred header (backdrop-filter) becomes the containing block of every fixed element inside it, so the cart
// drawer and the search panel would open squeezed into the header's height. The blur and the see-through colour go
// on a layer behind the header's content instead: it looks the same, and the drawer and panel use the whole screen.
$hk = "\n.$P-site-header";
if (isset($rules[$hk][2]['backdrop-filter'])) {
  $layer = [['content', '""'], ['position', 'absolute'], ['top', '0'], ['right', '0'], ['bottom', '0'], ['left', '0'], ['z-index', '-1'], ['pointer-events', 'none']];
  foreach (['background', 'backdrop-filter', '-webkit-backdrop-filter'] as $p) { if (isset($rules[$hk][2][$p])) { $layer[] = [$p, $rules[$hk][2][$p]]; unset($rules[$hk][2][$p]); } }
  $add('', ".$P-site-header::before", $layer);
}

// The importer drops a border colour written without a border width; written through a variable it keeps it as
// the class's own CSS, which renders the same.
foreach ($rules as $k => $r) {
  $d = $r[2];
  if (isset($d['border-color']) && strpos($d['border-color'], 'var(') === false && !array_filter(array_keys($d), function ($p) { return $p === 'border' || strpos($p, 'width') !== false && strpos($p, 'border') === 0; })) {
    $rules[$k][2]['border-color'] = 'var(--' . $P . '-keep, ' . $d['border-color'] . ')';
  }
}
// Boxes holding only small inline pieces (دار العود's gift steps: <b>, <span>, <small>; each footer's bottom line):
// the builder puts the pieces in one unnamed text block, where they run on one line. That block steps aside, so
// they are the box's own items again, as in the prototype. Aimed at the box's own class, or its parent's class and tag;
// only a div (the builder sometimes makes each piece a text block of its own instead, which must keep its box).
$inlSel = [];
$dom = new DOMDocument(); libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="utf-8"?><div>' . $body . '</div>'); libxml_clear_errors();
$pc = function ($cls) use ($P) { $c = preg_split('/\s+/', trim($cls))[0]; return '.' . (strpos($c, "$P-") === 0 ? $c : "$P-$c"); };
foreach ((new DOMXPath($dom))->query('//li|//div') as $el) {
  $kids = 0; $ok = true;
  foreach ($el->childNodes as $n) {
    if ($n instanceof DOMText) { if (trim($n->textContent) !== '') { $ok = false; break; } continue; }
    if ($n instanceof DOMComment) { continue; }
    if ($n instanceof DOMElement && in_array($n->tagName, ['b', 'span', 'small', 'strong', 'em', 'i', 's'], true) && $n->getElementsByTagName('*')->length === 0) { $kids++; continue; }
    $ok = false; break;
  }
  if (!$ok || $kids < 2) { continue; }
  if (trim($el->getAttribute('class')) !== '') { $inlSel[] = $pc($el->getAttribute('class')); continue; }
  $par = $el->parentNode instanceof DOMElement ? trim($el->parentNode->getAttribute('class')) : '';
  if ($par !== '') { $inlSel[] = $pc($par) . ' > ' . $el->tagName; }
}
foreach (array_unique($inlSel) as $s) { $add('', "$s > div.bde-f-text", [['display', 'contents']]); }
// A drawn background (an SVG written into the CSS): the importer takes the quotes off a background's url(), and
// the spaces and quotes inside it then break it. Encoded, it needs no quotes.
foreach ($rules as $k => $r) {
  foreach ($r[2] as $p => $v) {
    if (strpos($p, 'background') !== 0 || strpos($v, 'url("data:') === false) { continue; }
    $rules[$k][2][$p] = preg_replace_callback('/url\("(data:[^"]*)"\)/', function ($m) { return 'url("' . strtr($m[1], ["'" => '%27', ' ' => '%20', '(' => '%28', ')' => '%29']) . '")'; }, $v);
  }
}
/* CSS out: :root, base, the three breakpoints, then the inline-style classes everywhere. */
foreach ($inlineCss as $c => $style) { foreach (['', $MQ['1100'], $MQ['900'], $MQ['640']] as $mq) { $add($mq, ".$c", css_decls($style)); } }
$cssOut = ":root{" . implode(';', array_map(function ($k, $v) { return "$k:$v"; }, array_keys($root), $root)) . "}\n";
foreach (['', $MQ['1100'], $MQ['900'], $MQ['640']] as $mq) {
  $chunk = '';
  foreach ($order as $k) { [$m2, $s, $d] = $rules[$k]; if ($m2 !== $mq) { continue; } $chunk .= "$s{" . implode(';', array_map(function ($p, $v) { return "$p:$v"; }, array_keys($d), $d)) . "}\n"; }
  $cssOut .= $mq === '' ? $chunk : "$mq{\n$chunk}\n";
}
$cssOut .= $keyframes;
file_put_contents("$out/design.css", $cssOut);

/* Script: the prototype's own behaviour, on the store's cart (toast on add), favourites, newsletter message. */
preg_match("#say\('(شكرًا[^']*)'\)#u", $protoJs, $nl);
$js = "(function(){\n  var P='$P-';\n" .
  "  var st=document.createElement('style');st.textContent=" . json_encode(trim($extraCss), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";document.head.appendChild(st);\n" .
  "  var toast=document.querySelector('.'+P+'toast'),t;\n" .
  "  function say(msg){if(!toast)return;toast.textContent=msg;toast.classList.add(P+'show');clearTimeout(t);t=setTimeout(function(){toast.classList.remove(P+'show');},2200);}\n" .
  "  if(window.jQuery){jQuery(document.body).on('added_to_cart',function(e,f,h,\$b){var b=\$b&&\$b[0];if(!b)return;var card=b.closest('.'+P+'card'),ti=card&&card.querySelector('.'+P+'card-title');\n" .
  "    b.classList.remove('added');b.classList.add(P+'done');setTimeout(function(){b.classList.remove(P+'done');},1200);\n" .
  "    say('تمت إضافة «'+(ti?ti.textContent.trim():'')+'» إلى السلة');});}\n" .
  "  document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.'+P+'fav');if(!b)return;var on=b.classList.toggle(P+'on');b.setAttribute('aria-pressed',on?'true':'false');});\n" .
  "  document.querySelectorAll('form[data-nl]').forEach(function(f){f.addEventListener('submit',function(e){e.preventDefault();say(" . json_encode($nl[1] ?? '', JSON_UNESCAPED_UNICODE) . ");f.reset();});});\n" .
  "})();\n";
file_put_contents("$out/site.js", $js);

file_put_contents("$out/header.html", $header);
file_put_contents("$out/footer.html", $footer);
file_put_contents("$out/sections.json", json_encode(['sections' => $sections, 'menu' => $menu, 'footer_images' => $images['footer'] ?? [], 'header_images' => $images['header'] ?? [], 'store' => $store], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
file_put_contents("$out/catalog.json", json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$report = array_merge($report, ['sections: ' . count($sections), 'rows: ' . count($catalog['rows']), 'categories: ' . count($catalog['categories']), 'inline styles → classes: ' . json_encode($inline, JSON_UNESCAPED_UNICODE)], $unmapped);
file_put_contents("$out/report.txt", implode("\n", $report) . "\n");
echo implode("\n", $report), "\n";
