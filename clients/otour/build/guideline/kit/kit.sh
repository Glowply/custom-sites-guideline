#!/bin/bash
# kit.sh <slug>: writes out/<slug>/ (header, footer, sec-N-<key>.html, shop, product, page, empty, site.css, sections.txt,
# type.txt, prefix.txt), then palette.ps1 adds global-settings.json.
# Ship-now rules (template-guideline ship-now/SHIP-NOW.md, owner's choice 2026-12-17): colours only from the five
# --bde-palette-* entries and the page background, plus #FFFFFF and black/white with transparency; no font names;
# sizes from Breakdance's own base size and ratio; a section's background is set on its Section (sections.txt).
set -e; SLUG=$1
cd "$(dirname "$0")"; . ./parts.sh; . ./site-$1.sh
O=out/$1; rm -rf "$O"; mkdir -p "$O"
R() { sed "s/QQ-/$PFX-/g"; }
b='var(--bde-base-font-size)'; r='var(--bde-font-size-ratio)'
TSM="calc($b * $r * $HS)"; TMD="calc($b * $r * $r * $HS)"; TLG="calc($b * $r * $r * $r * $HS)"; TXL="calc($b * $r * $r * $r * $r * $r * $HS)"
V() { sed -e "s#%SPACE%#$SPACE#g" -e "s#%RADIUS%#$RADIUS#g" -e "s#%STRONG%#$STRONG#g" -e "s#%HW%#$HW#g" -e "s#%LUI%#$LUI#g" \
  -e "s#%LBODY%#$LBODY#g" -e "s#%LHEAD%#$LHEAD#g" -e "s#%TSM%#$TSM#g" -e "s#%TMD%#$TMD#g" -e "s#%TLG%#$TLG#g" -e "s#%TXL%#$TXL#g"; }
part_header "$NAME: قسم في قائمة الهيدر" | R > $O/header.html
part_footer "$ABOUT" "$NAME: قسم في الفوتر" | R > $O/footer.html
part_shop | R > $O/shop.html; part_product | R > $O/product.html; part_page | R > $O/page.html; part_empty | R > $O/empty.html
: > $O/sections.txt; n=0
for s in "${SECTIONS[@]}"; do set -- $s; n=$((n+1)); "sec_$1" | R > $O/sec-$n-$1.html; echo "sec-$n-$1.html $2 ${3//_/ }" >> $O/sections.txt; done
{ sed "${BASE_SED:-s/^//}" base.css | V; site_css | V; } | R > $O/site.css
printf 'HFONT=%s\nBFONT=%s\nHS=%s\nHW=%s\nSTRONG=%s\nLBODY=%s\nLUI=%s\nLHEAD=%s\nTSM=%s\nTMD=%s\nTLG=%s\n' "$HFONT" "$BFONT" "$HS" "$HW" "$STRONG" "$LBODY" "$LUI" "$LHEAD" "$TSM" "$TMD" "$TLG" > $O/type.txt
echo "$PFX" > $O/prefix.txt
# Refuse anything the rules don't allow.
bad=$(cat $O/*.css $O/*.html | grep -n -o -E '%[A-Z]+%|--store-[a-z-]+|store-scheme-[a-z]+|store-gallery|font-family|#[0-9A-Fa-f]{3,8}\b' | grep -v -E ':#FFFFFF$' || true)
[ -z "$bad" ] || { echo "not allowed in $O:"; echo "$bad"; exit 1; }
cols=$(grep -o -E 'rgba?\([^)]*\)' $O/site.css | sort -u | grep -v -E '^rgba\((0, 0, 0|255, 255, 255), 0?\.[0-9]+\)$' || true)
[ -z "$cols" ] || { echo "colours outside the rules: $cols"; exit 1; }
grep -q 'bde-palette-accent' $O/site.css && grep -q 'bde-palette-surface' $O/site.css && grep -q 'bde-palette-footer' $O/site.css || { echo "a palette colour is never used"; exit 1; }
powershell -NoProfile -ExecutionPolicy Bypass -File palette.ps1 -Slug "$SLUG" > /dev/null # gs.json and pal.txt
ls $O | tr '\n' ' '; echo
