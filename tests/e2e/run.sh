#!/usr/bin/env bash
# Every suite on SEO Bridge's own lab (tests/e2e/lab: five sites with YOOtheme Pro).
# Start it once with tests/e2e/lab/setup.sh. Builds the plugin and installs it first.
#
# Usage: tests/e2e/run.sh [wordpress|joomla|joomla54|wordpress-php86|joomla-php85|all]   (default: all, at the same time; the output comes site by site)
#   LANE=<n>: on a copy of the lab (lab/compose.sh), so that several browsers can run at the same time.
#   BUILT=1: dist/ holds the build already; needed then, because they share it.
#   BROWSER, PLAYWRIGHT_CLI: another browser, see suite.sh. What runs over HTTP, every SEO plugin included, needs no browser:
#   it runs with Chrome only. PHP must report nothing about the plugin meanwhile; on the two sites with the newest PHP that
#   includes deprecations and notices. faults.py and upgrade.sh run on their own.
set -euo pipefail
target="${1:-all}"
# shellcheck source=tests/e2e/lib.sh
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
[[ "$target" == all || -n "${base[$target]:-}" ]] || { echo "e2e: unknown target '$target', the lab has $all_sites" >&2; exit 2; }
[[ -n "${BUILT:-}" ]] || "$root/bin/build.sh" all 0.0.0-dev >/dev/null # the sites share dist/
if [[ "$target" == all ]]; then
    # shellcheck disable=SC2086 # one word per site
    side_by_side "${BASH_SOURCE[0]}" $all_sites
    exit
fi
cms="$(cms "$target")"
runs "$target"
since="$(log_mark "$target")"
install_zip "$target" "$root/dist/$slug-$cms-0.0.0-dev.zip"
switch "$target" on
sleep 3 # OPcache looks at files again every 2 s

status=0
out="$(mktemp)"
trap 'rm -f "$out"' EXIT
if [[ "${BROWSER:-chrome}" == chrome ]]; then
    echo "##### $target: over HTTP"
    python3 "$here/$cms.py" "$target" || { status=1; echo "FAIL $target: over HTTP"; }
    echo "##### $target: every SEO plugin"
    if [[ "$cms" == wordpress ]]; then TARGET="$target" "$here/matrix-wordpress.sh"; else "$here/matrix-joomla.sh" "$target"; fi || { status=1; echo "FAIL $target: every SEO plugin"; }
fi
echo "##### $target: builder"
for try in 1 2 3; do
    rc=0
    TARGET="$target" "$here/builder.sh" >"$out" 2>&1 || rc=$?
    [[ $rc == 75 ]] || break
    echo "$target: $(tail -1 "$out" | cut -c1-200), try $try of 3"
done
[[ $rc == 75 ]] || cat "$out"
[[ $rc == 0 ]] || { status=1; echo "FAIL $target: builder$([[ $rc != 75 ]] || echo ", void three times: too many containers start and stop on this machine")"; }
logged="$(log_since "$target" "$since")" # on its own: when it fails, the run stops here
silent "$target" "in all of it" "$logged"
[[ $failed == 0 ]] || status=1
exit "$status"
