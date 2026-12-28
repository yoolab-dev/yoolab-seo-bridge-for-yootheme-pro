#!/usr/bin/env bash
# Assembles installable plugin folders from the monorepo into dist/, then the release zips.
#   dist/wordpress/yoolab-seo-bridge-for-yootheme-pro/  (WordPress plugin)
#   dist/joomla/plg_system_seobridge/            (Joomla system plugin)
#   dist/yoolab-seo-bridge-for-yootheme-pro-wordpress-<version>.zip      (folder yoolab-seo-bridge-for-yootheme-pro/ inside)
#   dist/yoolab-seo-bridge-for-yootheme-pro-joomla-<version>.zip         (manifest at the zip root, as Joomla expects)
#   dist/seobridge-joomla-update.xml             (Joomla update feed; attach it to every release)
#   dist/SHA256SUMS
# Both embed the shared core/ and yootheme/ module. The version comes from the WordPress plugin
# header and must match the Joomla manifest.
set -euo pipefail
cd "$(dirname "$0")/.."
# zip stores local time: pin the zone so every machine writes the same bytes.
export TZ=UTC

log() { printf 'event=%s %s\n' "$1" "${2:-}"; }

rm -rf dist
wp=dist/wordpress/yoolab-seo-bridge-for-yootheme-pro
jm=dist/joomla/plg_system_seobridge
mkdir -p "$wp" "$jm"

cp -R wordpress/. "$wp/"
cp -R joomla/plg_system_seobridge/. "$jm/"

for target in "$wp" "$jm"; do
  mkdir -p "$target/core"
  cp -R core/src "$target/core/"
  cp -R yootheme "$target/"
  cp LICENSE NOTICE "$target/"
done

version="$(sed -n 's/^ \* Version: *//p' wordpress/yoolab-seo-bridge-for-yootheme-pro.php)"
jversion="$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' joomla/plg_system_seobridge/seobridge.xml)"
rversion="$(sed -n 's/^Stable tag: *//p' wordpress/readme.txt)"
if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?$ || "$version" != "$jversion" || "$version" != "$rversion" ]]; then
  echo "event=build_error reason=version_mismatch wordpress='$version' joomla='$jversion' readme='$rversion'" >&2
  exit 2
fi

# relabel_gpl <dir>: the Joomla package is distributed under GPL-2.0-or-later, because the Joomla
# Extensions Directory lists GPL extensions only. The source stays MIT, which allows that. Every
# Joomla zip is relabelled, not a directory-only copy: the update feed serves the same files. GPL text
# instead of the MIT LICENSE, a GPL notice and a leading _JEXEC guard in every PHP file (JED rules
# PH1 and PH2), the manifest <license> tag, and a NOTICE that says so.
relabel_gpl() {
  local dir="$1" file after
  local license='GNU General Public License version 2 or later; see LICENSE.txt'
  local notice="/**\\n * Yoolab SEO Bridge for YOOtheme Pro\\n *\\n * @copyright (C) 2026 Yoolab SEO Bridge for YOOtheme Pro contributors\\n * @license   $license\\n */"
  local guard='^\\?defined\(.?_JEXEC.?\) or die;'

  rm "$dir/LICENSE"
  cp joomla/LICENSE.txt "$dir/"
  while IFS= read -r -d '' file; do
    # Files shared with WordPress carry a guard for both; here the plain Joomla one.
    sed -i "s/^defined('_JEXEC') || defined('ABSPATH') || exit;/defined('_JEXEC') or die;/" "$file"
    sed -i "1s|^<?php\$|<?php\n\n$notice|" "$file"
    if ! grep -qE "$guard" "$file"; then
      # After the namespace (or the declare) line: both must stay the file's first statements.
      after='^declare(strict_types=1);$'
      if grep -q '^namespace [^;]*;$' "$file"; then after='^namespace [^;]*;$'; fi
      sed -i "0,\\|$after|s||&\n\n\\\\defined('_JEXEC') or die;|" "$file"
    fi
    if ! grep -qE "$guard" "$file" || ! grep -qF "@license   $license" "$file"; then
      echo "event=build_error reason=relabel_failed file=$file" >&2
      exit 1
    fi
  done < <(find "$dir" -name '*.php' -print0)

  sed -i "s|<license>MIT</license>|<license>$license</license>|; s|<filename>LICENSE</filename>|<filename>LICENSE.txt</filename>|" "$dir/seobridge.xml"
  if ! grep -qF "<license>$license" "$dir/seobridge.xml" || ! grep -qF '<filename>LICENSE.txt<' "$dir/seobridge.xml"; then
    echo "event=build_error reason=relabel_failed file=seobridge.xml" >&2
    exit 1
  fi
  {
    echo 'Yoolab SEO Bridge for YOOtheme Pro (Joomla package)'
    echo 'This package is distributed under the GNU General Public License, version 2 or later (see'
    echo 'LICENSE.txt). Its source code is also available under the MIT License at'
    echo 'https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro.'
    echo
    sed -n '/^The plugins call the public APIs/,$p' NOTICE
  } >"$dir/NOTICE"
}
relabel_gpl "$jm"

# Sorted entries and a fixed timestamp: the same source gives the same zip bytes. The timestamp is
# the last commit's (SOURCE_DATE_EPOCH convention), not a constant: an update must carry newer
# mtimes than the files it replaces, or an opcache that revalidates by mtime keeps the old code
# (some extractors, like WordPress's PclZip fallback, restore the zip's mtimes).
epoch="${SOURCE_DATE_EPOCH:-$(git log -1 --format=%ct)}"
if [[ ! "$epoch" =~ ^[0-9]+$ ]]; then
  echo "event=build_error reason=no_source_date_epoch" >&2
  exit 2
fi
find dist/wordpress dist/joomla -exec touch -h -d "@$epoch" {} +
(cd dist/wordpress && find yoolab-seo-bridge-for-yootheme-pro -print | LC_ALL=C sort | zip -qX "../yoolab-seo-bridge-for-yootheme-pro-wordpress-$version.zip" -@)
(cd "$jm" && find . -mindepth 1 -printf '%P\n' | LC_ALL=C sort | zip -qX "../../yoolab-seo-bridge-for-yootheme-pro-joomla-$version.zip" -@)

# The update feed Joomla sites read (manifest <updateservers>). The minimums match script.php.
repo=https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro
zip="yoolab-seo-bridge-for-yootheme-pro-joomla-$version.zip"
sha512="$(sha512sum "dist/$zip" | cut -d' ' -f1)"
cat >dist/seobridge-joomla-update.xml <<XML
<?xml version="1.0" encoding="utf-8"?>
<updates>
    <update>
        <name>System - Yoolab SEO Bridge for YOOtheme Pro</name>
        <description>Yoolab SEO Bridge for YOOtheme Pro $version</description>
        <element>seobridge</element>
        <type>plugin</type>
        <folder>system</folder>
        <client>site</client>
        <version>$version</version>
        <infourl title="Release notes">$repo/releases/tag/v$version</infourl>
        <downloads>
            <downloadurl type="full" format="zip">$repo/releases/download/v$version/$zip</downloadurl>
        </downloads>
        <sha512>$sha512</sha512>
        <targetplatform name="joomla" version="(5\\.4|6\\.\\d)"/>
        <php_minimum>8.3</php_minimum>
    </update>
</updates>
XML
(cd dist && sha256sum yoolab-seo-bridge-for-yootheme-pro-*-"$version".zip >SHA256SUMS)

log build_done "version=$version wordpress=$wp joomla=$jm zips=dist/yoolab-seo-bridge-for-yootheme-pro-{wordpress,joomla}-$version.zip"
