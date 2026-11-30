#!/bin/sh
# Lists the abilities a client store offers, read-only. Nothing on the store changes.
#   tools/ssh-abilities.sh <user@host[:port]> [wp-path]
#   tools/ssh-abilities.sh shop1@203.0.113.5 | grep write
set -e
target=$1; wp_path=${2:-public_html}
[ -n "$target" ] || { echo "usage: $0 <user@host[:port]> [wp-path]" >&2; exit 1; }
host=${target%:*}; port=22; [ "$host" != "$target" ] && port=${target##*:}
ssh -o BatchMode=yes -p "$port" "$host" \
  "cd $wp_path && wp eval-file - --user=\$(wp user list --role=administrator --field=ID --orderby=ID --number=1)" \
  < "$(dirname "$0")/abilities.php"
