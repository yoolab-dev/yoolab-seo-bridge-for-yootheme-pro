#!/usr/bin/env bash
# Joomla checks for SEO Bridge on one of the lab's Joomla sites (no SEO extension: standalone).
#   1. article 2 rendered through the "seobridge1" article template;
#   2. article "seo-bridge-layout", whose own builder layout holds the SEO element. Its layout
#      renders inside the component, before com_content sets the title: proves the deferred write.
#   3. the core schema.org graph: bridge image on WebPage and Article, absolute URLs, no
#      duplicate nodes; an article's own "Full article image" wins over the bridge image.
#   4. a Schema element (Event) merged into the core graph, linked to its WebPage; with the core
#      schema.org plugin off, printed as the bridge's own graph;
#   5. the element's "no structured data" switch: head unchanged, no ld+json and no RDFa on the page;
#   6. a Meta Description typed on the article wins over the element's description, while the
#      content language's Meta Description, a site-wide default, does not;
#   7. a tag page (its id is a list): the element feeds it, and the Browser Page Title of a menu
#      item linking to that tag wins.
# The plugin must be installed (run.sh does it).
#
# Usage: tests/e2e/matrix-joomla.sh [joomla|joomla54|joomla-php85]
set -euo pipefail

target="${1:-joomla}"
root="$(cd "$(dirname "$0")/../.." && pwd)"
e2e="$root/tests/e2e"
container="$("$e2e/lab/compose.sh" ps -q "$target")"
# shellcheck source=tests/e2e/lib.sh
site="$(source "$e2e/lib.sh" && echo "${base[$target]}")"
article="$site/index.php?option=com_content&view=article&catid=2"
rc=0

fixture() {
	docker cp "$e2e/fixtures/$1" "$container:/tmp/$1"
	docker exec "$container" php "/tmp/$1" "${@:2}" | sed -n 's/.*\(article=[0-9]*\).*/\1/p'
}

template_id="$(fixture setup-joomla.php)"
layout_id="$(fixture setup-joomla-layout.php)"

"$e2e/check_head.py" joomla-template "$article&id=${template_id#article=}" "Bridge: " "Spike teaser" \
	"Bridge: SEO Bridge spike article" "joomla_black.png" || rc=1
"$e2e/check_head.py" joomla-page-layout "$article&id=${layout_id#article=}" "Layout: " "Static article description" \
	"Layout: SEO Bridge layout article" "maple.jpg" || rc=1

schema() {
	"$e2e/check_schema.py" "$@" || rc=1
}

# Sets (or clears, with "") the "Full article image" of an article, as an editor would.
full_image() {
	docker exec "$container" php -r '
		require "/var/www/html/configuration.php";
		$c = new JConfig(); $db = new mysqli($c->host, $c->user, $c->password, $c->db);
		$id = (int) $argv[1]; $image = $argv[2];
		$row = $db->query("SELECT images FROM {$c->dbprefix}content WHERE id = $id")->fetch_row();
		$images = json_decode($row[0] ?: "{}", true) ?: [];
		$images["image_fulltext"] = $image;
		$json = json_encode($images);
		$stmt = $db->prepare("UPDATE {$c->dbprefix}content SET images = ? WHERE id = ?");
		$stmt->bind_param("si", $json, $id);
		$stmt->execute();
	' "$1" "$2"
	# The core content plugin caches article schema for "cachetime" minutes (even with site caching
	# off). An editor's save goes through Joomla; this direct DB edit does not, so drop that cache.
	docker exec "$container" rm -rf /var/www/html/administrator/cache/schemaorg /var/www/html/cache/schemaorg
}

# Sets (or clears, with "") the article's own Meta Description, as an editor would.
metadesc() {
	docker exec "$container" php -r '
		require "/var/www/html/configuration.php";
		$c = new JConfig(); $db = new mysqli($c->host, $c->user, $c->password, $c->db);
		$id = (int) $argv[1]; $desc = $argv[2];
		$stmt = $db->prepare("UPDATE {$c->dbprefix}content SET metadesc = ? WHERE id = ?");
		$stmt->bind_param("si", $desc, $id);
		$stmt->execute();
	' "$1" "$2"
}

# A Meta Description typed on the article wins over the element (head and og:description); the
# element's title still applies.
metadesc "${template_id#article=}" "Description written by hand."
"$e2e/check_head.py" joomla-own-description "$article&id=${template_id#article=}" "Bridge: " "Description written by hand." \
	"Bridge: SEO Bridge spike article" "joomla_black.png" || rc=1
metadesc "${template_id#article=}" ""

# Tag page and per-language description. "off" removes all of it again, also when a check aborts.
tag_fixture() {
	docker cp "$e2e/fixtures/setup-joomla-tag.php" "$container:/tmp/setup-joomla-tag.php"
	docker exec "$container" php /tmp/setup-joomla-tag.php "$1"
}
trap 'tag_fixture off >/dev/null; metadesc "${template_id#article=}" ""' EXIT
tag_url="$site/index.php?option=com_tags&view=tag&id[0]="
tag="$(tag_fixture on)"
"$e2e/check_head.py" joomla-language-description "$article&id=${template_id#article=}" "Bridge: " "Spike teaser" \
	"Bridge: SEO Bridge spike article" "joomla_black.png" || rc=1
"$e2e/check_head.py" joomla-tag "$tag_url${tag#tag=}" "Tag element title" \
	"Tag element description" "" "joomla_black.png" || rc=1
tag="$(tag_fixture titled)"
"$e2e/check_head.py" joomla-tag-own-title "$tag_url${tag#tag=}" \
	"Tag title written by hand" "Tag element description" "Tag title written by hand" "joomla_black.png" || rc=1
tag_fixture off >/dev/null

# Known starting state: no "Full article image" (also clears the schema cache).
full_image "${template_id#article=}" ""
# The template holds a builder Breadcrumbs element; Joomla core prints no BreadcrumbList, so the
# element's RDFa one is kept (exactly one).
schema joomla-template-schema "$article&id=${template_id#article=}" joomla_black.png joomla_black.png 1
# Schema element (Event, name bound to the article title), merged into the core graph.
schema joomla-event "$article&id=${template_id#article=}" - - --event "SEO Bridge spike article" --product "Bridge test mug" --business "Bridge test bakery" --video "Bridge test video"
schema joomla-page-layout-schema "$article&id=${layout_id#article=}" maple.jpg maple.jpg

full_image "${template_id#article=}" "images/headers/raindrops.jpg"
schema joomla-article-image-wins "$article&id=${template_id#article=}" joomla_black.png raindrops.jpg
full_image "${template_id#article=}" ""

# Core schema.org plugin off: nobody builds a graph, so the bridge prints the Event itself.
schemaorg_plugin() {
	docker exec "$container" php -r '
		require "/var/www/html/configuration.php";
		$c = new JConfig(); $db = new mysqli($c->host, $c->user, $c->password, $c->db);
		$on = (int) $argv[1];
		$stmt = $db->prepare("UPDATE {$c->dbprefix}extensions SET enabled = ? WHERE type = \"plugin\" AND folder = \"system\" AND element = \"schemaorg\"");
		$stmt->bind_param("i", $on);
		$stmt->execute();
	' "$1"
}
trap 'schemaorg_plugin 1; metadesc "${template_id#article=}" ""' EXIT
schemaorg_plugin 0
schema joomla-event-standalone "$article&id=${template_id#article=}" - - --event "SEO Bridge spike article" --product "Bridge test mug" --business "Bridge test bakery" --video "Bridge test video"
schemaorg_plugin 1

fixture setup-joomla.php no-schema >/dev/null
"$e2e/check_head.py" joomla-no-schema "$article&id=${template_id#article=}" "Bridge: " "Spike teaser" \
	"Bridge: SEO Bridge spike article" "joomla_black.png" || rc=1
"$e2e/check_schema.py" joomla-no-schema-json-ld "$article&id=${template_id#article=}" absent || rc=1
fixture setup-joomla.php >/dev/null

echo "event=seo_bridge.matrix host=joomla overall_rc=$rc"
exit "$rc"
