#!/bin/bash
# rs-make.sh <real-store-check.js> <out-dir>: takes the page-settling and page-check scripts out of template-guideline's
# ship-now/tools/real-store-check.js, unchanged except for the two values the tool fills in (allowed Latin words, store
# name), for rs.ps1 to run in headless Chrome. Used on 2026-12-12 to run the check's logged-out `shoot` part without Node.
# One addition: `comingSoon`, true when the page is WooCommerce's coming-soon page. The tool doesn't catch it (it
# answers 200 with no findings), and it hid every store page on the four عطور sites until 2026-12-12 (OWNER-RULES 5).
set -e
F=$1; R=$2; mkdir -p "$R"
{ echo '(async () => {'; awk 'NR>=181 && /^\}\)\(\)`;$/ {print "})()"; exit} NR>=181 {print}' "$F"; } > "$R/settle.js"
awk 'NR==192{sub(/^  return `/,""); f=1} f && /^\}\)\(\)`;$/ {print "})()"; exit} f {print}' "$F" | sed 's/\\\\/\\/g' \
  | sed -e 's|\${JSON.stringify(allowLatin.map((w) => w.toLowerCase()))}|["egp","glowply"]|' -e "s|\${JSON.stringify(storeName \|\| '')}|''|" \
  | sed 's|^  return out;$|  out.comingSoon = !!document.querySelector(\x27[class*="coming-soon"]\x27);\n  return JSON.stringify(out);|' > "$R/check.js"
