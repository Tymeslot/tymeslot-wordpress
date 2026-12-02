#!/usr/bin/env bash
#
# Byte-parity check: run Core's real snippet generator and this plugin's PHP
# engine over the same case matrix, and diff the output.
#
#   dev/parity/run.sh [--update-fixture] [path-to-core-checkout]
#
# With --update-fixture, Core's output is also written to
# tests/fixtures/core-snippets.txt, the golden file the PHPUnit suite
# checks the engine against (so CI needs no Core checkout).
#
# The Core checkout must have its deps fetched and compiled (any checkout
# that can run `mix run --no-start` will do).
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
plugin="$(cd "$here/../.." && pwd)"
update=0
if [ "${1:-}" = "--update-fixture" ]; then
	update=1
	shift
fi
core="${1:-$HOME/IT/tymeslot/tymeslot}"
out="$(mktemp -d)"
trap 'rm -rf "$out"' EXIT

php "$here/php.php" "$plugin" "$here/cases.json" | grep -v '^\s*$' > "$out/php.out"
(cd "$core" && mix run --no-start "$here/core.exs" "$here/cases.json") 2>/dev/null \
	| grep -v '^\s*$' | grep -v '\[info\]' > "$out/core.out"

if [ "$update" = 1 ]; then
	cp "$out/core.out" "$plugin/tests/fixtures/core-snippets.txt"
	echo "Updated tests/fixtures/core-snippets.txt from Core."
elif ! diff -q "$out/core.out" "$plugin/tests/fixtures/core-snippets.txt" >/dev/null; then
	echo "Core's output differs from tests/fixtures/core-snippets.txt: Core changed. Re-run with --update-fixture." >&2
fi

if diff -u "$out/core.out" "$out/php.out"; then
	echo "Parity OK: $(grep -c '^===' "$out/core.out") cases byte-identical."
else
	echo "Parity FAILED (- Core, + plugin)." >&2
	exit 1
fi
