#!/bin/bash
# shot.sh <url> <out.png> <width> <height>  — headless Chrome, fresh profile (logged out)
CH="/c/Program Files/Google/Chrome/Application/chrome.exe"
PROF=$(mktemp -d)
"$CH" --headless=new --disable-gpu --hide-scrollbars --no-first-run --user-data-dir="$(cygpath -w "$PROF")" \
  --window-size=$3,$4 --virtual-time-budget=9000 --screenshot="$(cygpath -wa "$2")" "$1" >/dev/null 2>&1
rm -rf "$PROF"
ls -la "$2" | awk '{print $5, $9}'
