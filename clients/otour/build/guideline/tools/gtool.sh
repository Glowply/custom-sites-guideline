#!/bin/bash
# gtool.sh <mode> <input-file> [out-file]
#   modes: colors (check + seed of a template colour file), type (check + seed of a type file), lint-html, lint-css
# Runs template-guideline's own engines (colors-engine.js, type-engine.js, loaded unchanged) in headless
# Chrome (no node on this computer) and prints the result JSON: what check-colors.mjs / check-type.mjs
# print, and the seed they write.
set -e
TG=${TG:?set TG to a copy of the template-guideline checkout}
HERE=$(cd "$(dirname "$0")" && pwd)
MODE=$1; IN=$2
PAGE=$HERE/run-$$.html
{
echo '<!doctype html><meta charset="utf-8"><body>'
echo "<script src=\"file:///$(cygpath -m $TG/colors/colors-engine.js)\"></script>"
echo "<script src=\"file:///$(cygpath -m $TG/typography/type-engine.js)\"></script>"
echo '<script>'
{
echo -n 'var CCORE='; cat $TG/colors/glowply-colors.json; echo ';'
echo -n 'var TCORE='; cat $TG/typography/glowply-type.json; echo ';'
echo "var MODE=\"$MODE\";"
echo -n 'var INPUT='; if [ "${MODE#lint}" != "$MODE" ]; then sed 's/\\/\\\\/g; s/`/\\`/g; s/\$/\\$/g' "$IN" | { echo -n '`'; cat; echo -n '`'; }; else cat "$IN"; fi; echo ';'
cat $HERE/gtool-run.js
} | sed 's#</#<\\/#g'
echo '</script></body>'
} > "$PAGE"
CH="/c/Program Files/Google/Chrome/Application/chrome.exe"
PROF=$(mktemp -d)
"$CH" --headless=new --disable-gpu --no-first-run --allow-file-access-from-files --user-data-dir="$(cygpath -w "$PROF")" --dump-dom "file:///$(cygpath -m "$PAGE")" 2>/dev/null \
  | grep -o '<pre id="out">.*</pre>' | sed 's:^<pre id="out">::; s:</pre>$::; s/&lt;/</g; s/&gt;/>/g; s/&quot;/"/g; s/&nbsp;/ /g; s/&amp;/\&/g' > "$HERE/out-$$.json" || true
rm -rf "$PROF" "$PAGE"
if [ ! -s "$HERE/out-$$.json" ]; then echo "NO RESULT (script error?)"; rm -f "$HERE/out-$$.json"; exit 1; fi
if [ -n "$3" ]; then mv "$HERE/out-$$.json" "$3"; echo "written $3 ($(wc -c < "$3") bytes)"; else cat "$HERE/out-$$.json"; rm -f "$HERE/out-$$.json"; fi
