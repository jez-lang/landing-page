#!/bin/sh
# Renders the page, runs the samples in the playground, and checks that each file of a release that the page names can be downloaded.
set -eu
cd "$(dirname "$0")"
page=$(php -d display_errors=stderr site/index.php)
case $page in *"</html>"*) ;; *) echo "the page isn't complete" >&2; exit 1 ;; esac
node examples.mjs
links=$(printf '%s' "$page" | grep -oE 'https://github\.com/jez-lang/jez/releases/(latest/)?download/[A-Za-z0-9_./-]+' | sort -u)
[ -n "$links" ] || { echo "the page has no downloads" >&2; exit 1; }
failed=0
for link in $links; do
  if curl -fsSIL --retry 3 --retry-all-errors --max-time 30 -o /dev/null "$link"; then echo "ok      $link"; else echo "missing $link" >&2; failed=1; fi
done
exit $failed
