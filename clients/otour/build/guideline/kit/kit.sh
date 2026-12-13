#!/bin/bash
# kit.sh <slug>: writes out/<slug>/ (header, footer, sec-N-<key>.html, shop, product, page, site.css, sections.txt)
set -e
cd "$(dirname "$0")"; . ./parts.sh; . ./site-$1.sh
O=out/$1; rm -rf "$O"; mkdir -p "$O"
R() { sed "s/QQ-/$PFX-/g"; }
part_header "$NAME: قسم في قائمة الهيدر" | R > $O/header.html
part_footer "$ABOUT" "$NAME: قسم في الفوتر" | R > $O/footer.html
part_shop | R > $O/shop.html; part_product | R > $O/product.html; part_page | R > $O/page.html
: > $O/sections.txt; n=0
for s in "${SECTIONS[@]}"; do set -- $s; n=$((n+1)); "sec_$1" | R > $O/sec-$n-$1.html; echo "sec-$n-$1.html $2 ${3//_/ }" >> $O/sections.txt; done
{ sed "${BASE_SED:-s/^//}" base.css; site_css; } | R > $O/site.css
echo "$PFX" > $O/prefix.txt; ls $O | tr '\n' ' '; echo
