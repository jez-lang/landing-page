#!/bin/sh
# Builds the playground from the source of jez: ./playground.sh <folder with jez> <version or commit>
# It needs Java, sbt, Node, clang and wasm-ld. `site/playground` only changes if all tests pass.
set -eu
here=$(cd "$(dirname "$0")" && pwd)
jez=$(cd "$1" && pwd)
version=$2
[ -f "$jez/web/build.mjs" ] || { echo "this version of jez has no playground yet"; exit 0; }
built=$(mktemp -d)
trap 'rm -rf "$built"' EXIT
CI=1 node "$jez/web/build.mjs" "$built"
node "$jez/web/test.mjs" "$built"
node "$here/examples.mjs" "$built"
# The buttons of the documentation aren't needed here.
rm "$built/samples.js" "$built/sample.js"
echo "$version" > "$built/version.txt"
mkdir -p "$here/site/playground"
rm -f "$here"/site/playground/*
cp "$built"/* "$here/site/playground/"
chmod 644 "$here"/site/playground/*
