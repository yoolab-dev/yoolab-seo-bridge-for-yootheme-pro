#!/usr/bin/env bash
# Installs the release zips (dist/yoolab-seo-bridge-for-yootheme-pro-{wordpress,joomla}-<version>.zip) the way a site owner
# would, on a disposable WordPress + Joomla with YOOtheme Pro and no SEO plugin, then smoke-tests:
#   - the plugin installs and is active/enabled (WP: `wp plugin install <zip>`, Joomla: CLI
#     extension:install + enable);
#   - a builder page renders HTTP 200 and its JSON-LD holds a valid Event and Product
#     (bin/check_schema.py), the head carries the bridge title;
#   - a password-protected page or post prints no bridge value until the password is typed;
#   - the 404 page of a private, draft, pending or scheduled page prints no bridge value, nor does a
#     disabled section or one hidden by a display condition; an administrator still gets the values of
#     the private page, and a met condition prints them;
#   - no PHP fatal/warning from the plugin in the web server log.
# The stack (dev/clean-install/compose.yml, ports 8180/8190) is created fresh and removed on exit,
# volumes included. It never touches the shared sandbox.
#
# Usage: bin/build.sh && dev/clean-install.sh          (KEEP=1 leaves the stack running)
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
compose=(docker compose -f "$root/dev/clean-install/compose.yml")
version="$(sed -n 's/^ \* Version: *//p' "$root/wordpress/yoolab-seo-bridge-for-yootheme-pro.php")"
rc=0

log() { printf 'event=seo_bridge.clean_install.%s %s\n' "$1" "${2:-}"; }
fail() { log fail "$1"; rc=1; }

for zip in "$root/dist/yoolab-seo-bridge-for-yootheme-pro-wordpress-$version.zip" "$root/dist/yoolab-seo-bridge-for-yootheme-pro-joomla-$version.zip"; do
	[[ -f "$zip" ]] || { log error "missing=$zip hint=run_bin/build.sh"; exit 2; }
done

# shellcheck disable=SC2329 # invoked by the EXIT trap
cleanup() {
	if [[ "${KEEP:-0}" != 1 ]]; then
		"${compose[@]}" --profile tools down -v --remove-orphans >/dev/null 2>&1 || true
		log teardown "volumes=removed"
	fi
}
trap cleanup EXIT

log start "version=$version"
taskset -c 0-7 "${compose[@]}" up -d --wait wp-db joomla-db >/dev/null
taskset -c 0-7 "${compose[@]}" up -d wordpress joomla >/dev/null

# --- WordPress --------------------------------------------------------------
wp() { "${compose[@]}" run --rm -T wp-cli wp "$@"; }
for _ in $(seq 1 60); do wp core version >/dev/null 2>&1 && break; sleep 2; done
wp core install --url=http://localhost:8180 --title="SEO Bridge clean install" --admin_user=admin \
	--admin_password=clean-local-123 --admin_email=admin@example.test --skip-email >/dev/null
wp theme install /pkg/yootheme.zip --activate >/dev/null
wp rewrite structure '/%postname%/' --hard >/dev/null
wp plugin install "/pkg/dist/yoolab-seo-bridge-for-yootheme-pro-wordpress-$version.zip" --activate >/dev/null
status="$(wp plugin get yoolab-seo-bridge-for-yootheme-pro --field=status)"
pversion="$(wp plugin get yoolab-seo-bridge-for-yootheme-pro --field=version)"
if [[ "$status" == active && "$pversion" == "$version" ]]; then
	log wp_plugin "status=$status version=$pversion"
else
	fail "wp_plugin status=$status version=$pversion"
fi

url="$(wp eval-file /fx/setup-clean-wp.php | sed -n 's/^url=//p')"
url="${url:-http://localhost:8180/seo-bridge-clean/}"
code="$(curl -s -o /tmp/seo-clean-wp.html -w '%{http_code}' "$url")"
[[ "$code" == 200 ]] || fail "wp_page code=$code url=$url"
if grep -q '<title>Bridge: SEO Bridge clean post' /tmp/seo-clean-wp.html; then
	log wp_head "title=bridge"
else
	fail "wp_head title"
fi
"$root/bin/check_schema.py" clean-wp "$url" - - --event "SEO Bridge clean post" --product "Clean install mug" || rc=1

# Password-protected entries: no bridge value reaches a visitor without the password, all of them
# reach one who typed it.
protected="$(wp eval-file /fx/setup-protected.php)"
purl="$(sed -n 's/^page=//p' <<<"$protected")"
ppost="$(sed -n 's/^post=//p' <<<"$protected")"
work="$(mktemp -d)"
for target in "page $purl" "post $ppost"; do
	read -r kind address <<<"$target"
	code="$(curl -s -o "$work/$kind.html" -w '%{http_code}' "$address")"
	leaks="$(grep -oE 'HIDDEN [a-z]+|HIDDEN-image|Bridge: ' "$work/$kind.html" | sort -u | paste -sd, || true)"
	if [[ "$code" == 200 && -z "$leaks" ]] && grep -q 'name="post_password"' "$work/$kind.html"; then
		log wp_protected "kind=$kind password=no leaks=none"
	else
		fail "wp_protected kind=$kind password=no code=$code leaks='$leaks'"
	fi
done
for target in "private 404" "draft 404" "pending 404" "scheduled 404" "disabled 200" "section 200" "row 200" "column 200"; do
	read -r kind expected <<<"$target"
	address="$(sed -n "s/^$kind=//p" <<<"$protected")"
	code="$(curl -s -o "$work/$kind.html" -w '%{http_code}' "$address")"
	leaks="$(grep -oE 'HIDDEN [a-z]+|HIDDEN-image' "$work/$kind.html" | sort -u | paste -sd, || true)"
	if [[ "$code" == "$expected" && -z "$leaks" ]]; then
		log wp_hidden "kind=$kind code=$code leaks=none"
	else
		fail "wp_hidden kind=$kind code=$code leaks='$leaks'"
	fi
done
curl -s -o /dev/null -c "$work/jar" --data-urlencode 'post_password=open-sesame' "http://localhost:8180/wp-login.php?action=postpass"
# Whoever may see the page gets every value: password typed, condition met, administrator on the private page.
curl -s -o /dev/null -c "$work/admin" -b 'wordpress_test_cookie=WP%20Cookie%20check' --data-urlencode log=admin \
	--data-urlencode pwd=clean-local-123 -d testcookie=1 "http://localhost:8180/wp-login.php"
for target in "password jar $purl" "condition - $(sed -n 's/^shown=//p' <<<"$protected")" \
	"administrator admin $(sed -n 's/^private=//p' <<<"$protected")"; do
	read -r kind jar address <<<"$target"
	cookies=()
	[[ "$jar" == - ]] || cookies=(-b "$work/$jar")
	curl -s "${cookies[@]}" -o "$work/open.html" "$address"
	missing=""
	for value in '<title>HIDDEN title' 'HIDDEN description' 'HIDDEN-image' 'HIDDEN product' 'HIDDEN body'; do
		grep -qF -- "$value" "$work/open.html" || missing+="$value;"
	done
	if [[ -z "$missing" ]]; then
		log wp_visible "kind=$kind values=all"
	else
		fail "wp_visible kind=$kind missing='$missing'"
	fi
done
rm -rf "$work"

# --- Joomla -----------------------------------------------------------------
jexec() { "${compose[@]}" exec -T "$@"; }
for _ in $(seq 1 90); do jexec joomla test -f configuration.php 2>/dev/null && break; sleep 2; done
jcli() { jexec -u www-data joomla php cli/joomla.php "$@"; }
prefix="$(jexec joomla php -r 'include "configuration.php"; echo (new JConfig)->dbprefix;')"
jsql() { jexec joomla-db mariadb -uapp -papp-local joomla -N -e "$1"; }

# Joomla 6 CLI rejects packages outside the site root: stage the zips in tmp/ first.
jexec -u www-data joomla cp /pkg/yootheme.zip tmp/yootheme.zip
jcli extension:install --path=tmp/yootheme.zip >/dev/null
jsql "UPDATE ${prefix}template_styles SET home = IF(template='yootheme', '1', '0') WHERE client_id = 0;"
jexec -u www-data joomla cp "/pkg/dist/yoolab-seo-bridge-for-yootheme-pro-joomla-$version.zip" tmp/seo-bridge.zip
jcli extension:install --path=tmp/seo-bridge.zip >/dev/null
# A plugin installed from the CLI starts disabled, as from the admin installer.
jsql "UPDATE ${prefix}extensions SET enabled = 1 WHERE type = 'plugin' AND folder = 'system' AND element = 'seobridge';"
row="$(jsql "SELECT enabled, JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM ${prefix}extensions WHERE folder = 'system' AND element = 'seobridge';")"
if [[ "$row" == "1"$'\t'"$version" ]]; then
	log joomla_plugin "enabled=1 version=$version"
else
	fail "joomla_plugin row='$row'"
fi
# Joomla registers the manifest's update server on install: without it, sites never hear of a new version.
feed="$(jsql "SELECT location FROM ${prefix}update_sites WHERE location LIKE '%/seobridge-joomla-update.xml';")"
if [[ -n "$feed" ]] && grep -q "<version>$version</version>" "$root/dist/seobridge-joomla-update.xml"; then
	log joomla_update_server "registered=yes feed_version=$version"
else
	fail "joomla_update_server location='$feed'"
fi

jexec joomla cp /fx/setup-joomla.php /tmp/setup-joomla.php
article="$(jexec -u www-data joomla php /tmp/setup-joomla.php | sed -n 's/.*article=\([0-9]*\).*/\1/p')"
jurl="http://127.0.0.1:8190/index.php?option=com_content&view=article&catid=2&id=$article"
code="$(curl -s -o /dev/null -w '%{http_code}' "$jurl")"
[[ "$code" == 200 ]] || fail "joomla_page code=$code url=$jurl"
"$root/bin/check_schema.py" clean-joomla "$jurl" - - --event "SEO Bridge spike article" \
	--product "Bridge test mug" --business "Bridge test bakery" --video "Bridge test video" || rc=1

# --- Logs -------------------------------------------------------------------
errors="$("${compose[@]}" logs wordpress joomla 2>&1 | grep -E 'PHP (Fatal|Warning|Parse|Deprecated).*(seo-bridge|seobridge|SeoBridge)' || true)"
if [[ -z "$errors" ]]; then
	log php_log "seo_bridge_errors=0"
else
	fail "php_log $(printf '%s' "$errors" | head -c 400)"
fi

log finished "overall_rc=$rc"
exit "$rc"
