# palette.ps1 <slug>: writes out/<slug>/gs.json (template-guideline ship-now/global-settings.json with this
# site's colours, fonts and type) and out/<slug>/pal.txt (what each colour is and how it was made).
# Colours come from template/<slug>/colors.json: palette 1 is the original (its derived text and section colour come from
# the earlier colour seed, seed.json), palettes 2-4 are its other sets. Footer = brand, Button = button, Accent = accent.
# Text and Surface of the other sets are derived here. Then the ship-now lightness rules are enforced (SHIP-NOW.md 1):
# Button <= 80%, Accent > 60% (raised to 64% keeping hue and saturation), Surface 82-95%.
param([Parameter(Mandatory = $true)][string]$Slug)
$ErrorActionPreference = 'Stop'
$kit = $PSScriptRoot
$tpl = Join-Path $kit "..\..\..\template\$Slug"
$out = Join-Path $kit "out\$Slug"
$colors = [IO.File]::ReadAllText((Join-Path $tpl 'colors.json'), [Text.Encoding]::UTF8) | ConvertFrom-Json
$seed = [IO.File]::ReadAllText((Join-Path $tpl 'seed.json'), [Text.Encoding]::UTF8) | ConvertFrom-Json
$type = @{}; foreach ($l in [IO.File]::ReadAllLines((Join-Path $out 'type.txt'))) { $k, $v = $l -split '=', 2; $type[$k] = $v }

function Rgb($h) { $h = $h.TrimStart('#'); @([Convert]::ToInt32($h.Substring(0, 2), 16), [Convert]::ToInt32($h.Substring(2, 2), 16), [Convert]::ToInt32($h.Substring(4, 2), 16)) }
function Hex($c) { '#{0:X2}{1:X2}{2:X2}' -f [int][Math]::Round($c[0]), [int][Math]::Round($c[1]), [int][Math]::Round($c[2]) }
function Light($h) { $c = Rgb $h; (([Math]::Max([Math]::Max($c[0], $c[1]), $c[2]) + [Math]::Min([Math]::Min($c[0], $c[1]), $c[2])) / 510) }
function Mix($a, $b, $t) { $x = Rgb $a; $y = Rgb $b; Hex @(($x[0] + ($y[0] - $x[0]) * $t), ($x[1] + ($y[1] - $x[1]) * $t), ($x[2] + ($y[2] - $x[2]) * $t)) }
function SetLight($h, $L) {
  $c = (Rgb $h) | ForEach-Object { $_ / 255 }; $mx = ($c | Measure-Object -Maximum).Maximum; $mn = ($c | Measure-Object -Minimum).Minimum
  $l0 = ($mx + $mn) / 2; $d = $mx - $mn; $s = if ($d -eq 0) { 0 } else { $d / (1 - [Math]::Abs(2 * $l0 - 1)) }
  $hh = if ($d -eq 0) { 0 } elseif ($mx -eq $c[0]) { 60 * ((($c[1] - $c[2]) / $d) % 6) } elseif ($mx -eq $c[1]) { 60 * (($c[2] - $c[0]) / $d + 2) } else { 60 * (($c[0] - $c[1]) / $d + 4) }
  if ($hh -lt 0) { $hh += 360 }
  $C = (1 - [Math]::Abs(2 * $L - 1)) * $s; $X = $C * (1 - [Math]::Abs((($hh / 60) % 2) - 1)); $m = $L - $C / 2
  $p = switch ([int][Math]::Floor($hh / 60)) { 0 { @($C, $X, 0) } 1 { @($X, $C, 0) } 2 { @(0, $C, $X) } 3 { @(0, $X, $C) } 4 { @($X, 0, $C) } default { @($C, 0, $X) } }
  Hex @((($p[0] + $m) * 255), (($p[1] + $m) * 255), (($p[2] + $m) * 255))
}

$sets = @(); $notes = @()
foreach ($p in $colors.palettes) {
  $i = $p.inputs; $orig = $p.id -eq 'original'; $why = @()
  $text = if ($orig) { $seed.variables.'store-text' } else { Mix $i.brand '#000000' 0.62 }
  $accent = $i.accent
  if ((Light $accent) -le 0.60) { $new = SetLight $accent 0.64; $why += "accent $accent raised to $new (lightness must be above 60%)"; $accent = $new }
  $surface = if ($p.pins.surface) { $p.pins.surface } elseif ($orig) { $seed.variables.'store-surface' } elseif ($Slug -eq 'atheer-perfumes') { Mix $i.bg $i.brand 0.06 } else { Mix $i.bg $accent 0.35 }
  $n = 0; while ((Light $surface) -lt 0.82 -and $n -lt 20) { $surface = Mix $surface $i.bg 0.15; $n++ }
  if ($n) { $why += "section colour lightened toward the page colour to reach 82%" }
  if ((Light $surface) -gt 0.95) { throw "$($p.id): surface $surface lighter than 95%" }
  if ((Light $i.button) -gt 0.80) { throw "$($p.id): button $($i.button) lighter than 80%" }
  foreach ($d in @($text, $i.brand)) { if ((Light $d) -gt 0.30) { throw "$($p.id): $d is not dark" } }
  $sets += [pscustomobject]@{ id = $p.id; en = $p.name.en; ar = $p.name.ar; text = $text; button = $i.button; footer = $i.brand; accent = $accent; surface = $surface; bg = $i.bg }
  $notes += ('{0} {1} / {2}: text {3}, button {4}, footer {5}, accent {6}, surface {7}{8}' -f $p.id, $p.name.ar, $p.name.en, $text, $i.button, $i.brand, $accent, $surface, $(if ($why) { '  (' + ($why -join '; ') + ')' } else { '' }))
}
if ($sets.Count -lt 3 -or $sets.Count -gt 5) { throw "needs the original plus 2 to 4 sets" }

$roles = @(@('Text', 'text'), @('Button', 'button'), @('Footer', 'footer'), @('Accent', 'accent'), @('Surface', 'surface'))
$pal = @()
foreach ($r in $roles) { $pal += [ordered]@{ label = $r[0]; cssVariableName = "bde-palette-$($r[1])"; value = $sets[0].($r[1]) } }
for ($k = 1; $k -lt $sets.Count; $k++) { foreach ($r in $roles) { $pal += [ordered]@{ label = "$($sets[$k].en) / $($sets[$k].ar)"; cssVariableName = "bde-palette-$($r[1])-$($k + 1)"; value = $sets[$k].($r[1]) } } }

function U($v, $unit) { [ordered]@{ number = $v; unit = $unit; style = $(if ($unit -eq 'px') { "$v" + 'px' } else { "$v" }) } }
function T($props) { [ordered]@{ typography = [ordered]@{ custom = [ordered]@{ customTypography = $props } } } }
$white = [ordered]@{ breakpoint_base = '#FFFFFF' }
$btnType = [ordered]@{ fontWeight = [ordered]@{ breakpoint_base = $type.STRONG }; lineHeight = [ordered]@{ breakpoint_base = (U $type.LUI 'custom') } }
$settings = [ordered]@{
  colors = [ordered]@{ background = $sets[0].bg; brand = 'var(--bde-palette-button)'; links = 'var(--bde-palette-button)'; text = 'var(--bde-palette-text)'; headings = 'var(--bde-palette-text)'; palette = [ordered]@{ colors = $pal } }
  typography = [ordered]@{
    heading_font = $type.HFONT; body_font = $type.BFONT
    advanced = [ordered]@{
      body = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U 16 'px') }; lineHeight = [ordered]@{ breakpoint_base = (U $type.LBODY 'custom') } }))
      headings = [ordered]@{
        all_headings = (T ([ordered]@{ fontWeight = [ordered]@{ breakpoint_base = $type.HW }; lineHeight = [ordered]@{ breakpoint_base = (U $type.LHEAD 'custom') } }))
        h1 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TLG 'custom') } }))
        h2 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TMD 'custom') } }))
        h3 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TSM 'custom') } }))
        h4 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TSM 'custom') } }))
        h5 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TSM 'custom') } }))
        h6 = (T ([ordered]@{ fontSize = [ordered]@{ breakpoint_base = (U $type.TSM 'custom') } }))
      }
    }
  }
  buttons = [ordered]@{
    primary = [ordered]@{ background = 'var(--bde-palette-button)'; background_hover = 'var(--bde-palette-footer)'; typography = [ordered]@{ color = $white; color_hover = $white; typography = [ordered]@{ custom = [ordered]@{ customTypography = $btnType } } } }
    secondary = [ordered]@{ outline = $true; color = 'var(--bde-palette-text)'; background_hover = 'var(--bde-palette-text)'; typography = [ordered]@{ typography = [ordered]@{ custom = [ordered]@{ customTypography = $btnType } } } }
  }
  woocommerce = [ordered]@{
    colors = [ordered]@{ brand = 'var(--bde-palette-button)'; brand_hover = 'var(--bde-palette-footer)'; text = 'var(--bde-palette-text)'; headings = 'var(--bde-palette-text)'; borders = '#00000014'; text_on_brand = '#FFFFFF' }
    buttons_links = [ordered]@{
      primary_buttons = [ordered]@{ background = 'var(--bde-palette-button)'; background_hover = 'var(--bde-palette-footer)'; typography = [ordered]@{ color = $white; color_hover = $white } }
      secondary_buttons = [ordered]@{ outline = $true; color = 'var(--bde-palette-text)'; background_hover = 'var(--bde-palette-text)' }
      text_links = [ordered]@{ color = 'var(--bde-palette-text)'; color_hover = 'var(--bde-palette-button)' }
    }
    forms = [ordered]@{ fields = [ordered]@{ background = '#FFFFFF'; focused = [ordered]@{ background = '#FFFFFF'; border = 'var(--bde-palette-text)' }; placeholder = '#0000008C' } }
    other = [ordered]@{
      sale_badge = [ordered]@{ background = 'var(--bde-palette-accent)'; text = 'var(--bde-palette-text)' }
      ratings = [ordered]@{ star_color = '#B7791F' }
      notices = [ordered]@{ info = [ordered]@{ background = 'var(--bde-palette-surface)'; text = 'var(--bde-palette-text)'; icon = 'var(--bde-palette-text)'; link = 'var(--bde-palette-text)'; link_hover = 'var(--bde-palette-button)' } }
      payment_box = [ordered]@{ background = 'var(--bde-palette-surface)'; border_color = '#00000014' }
      tables = [ordered]@{ background = '#FFFFFF'; border = '#00000014'; header = 'var(--bde-palette-surface)' }
      wrappers = [ordered]@{ background = '#FFFFFF'; border = '#00000014' }
    }
  }
}
$json = [ordered]@{ template = $Slug; settings = $settings } | ConvertTo-Json -Depth 40
[IO.File]::WriteAllText((Join-Path $out 'gs.json'), $json, (New-Object Text.UTF8Encoding $false))
[IO.File]::WriteAllText((Join-Path $out 'pal.txt'), ($notes -join "`n") + "`n", (New-Object Text.UTF8Encoding $false))
$notes
