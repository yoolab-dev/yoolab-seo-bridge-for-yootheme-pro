#!/usr/bin/env python3
"""What happens when the plugin breaks. Each file of the installed copy is taken away or cut short, as an update that stopped
halfway does, and some of its functions throw. Every time: visitors get the page, at worst with the head the CMS or the SEO
plugin makes; pages can be saved and keep their SEO and Schema elements. All of it is undone again, also when the script stops.

Usage: python3 tests/e2e/faults.py <wordpress|joomla|joomla54|wordpress-php86|joomla-php85|all>   (all: at the same time)
  Installs dist/'s zip of VERSION (default 0.0.0-dev) first.
"""

import re
import signal
import subprocess
import sys
import time
from pathlib import Path

if sys.argv[1:2] == ["all"]:
    sites = [subprocess.Popen([sys.executable, __file__, target, *sys.argv[2:]]) for target in ("wordpress", "joomla", "joomla54", "wordpress-php86", "joomla-php85")]
    signal.signal(signal.SIGTERM, lambda *_: [one.terminate() for one in sites])
    sys.exit(max(abs(one.wait()) for one in sites))

sys.path.insert(0, str(Path(__file__).parent))
import site_under_test as site  # noqa: E402
from site_under_test import (  # noqa: E402
    ENTRY, JOOMLA, PLUGIN, TARGET, Session, address, check, content, cut_short, hide, inject, layout, log_mark, new_page, php_log, product, repair,
    save, seo, shell, text, wp)


def look(name, locked=False, head=True, schema=True, logged=True, screen=True):
    """locked: the plugin could not start; head: title and description come from the SEO element; schema: the Schema element's
    data is printed; screen: the help screen works."""
    print(f"{TARGET}: {site.passed} passed, {site.failed} failed; next: {name}", file=sys.stderr, flush=True)
    mark = log_mark()
    if locked:
        head = schema = False

    status, html = admin.request("/administrator/index.php" if JOOMLA else "/wp-admin/index.php")
    check(f"{name}: the dashboard", status == 200 and "</html>" in html and (not locked or JOOMLA or "could not start" in html), (status, html[-200:]))
    status, html, data = admin.open_customizer()
    check(f"{name}: the customizer opens", status == 200 and data.get("config"), (status, html[-200:]))

    value = f"{name} {time.time()}"
    status, body = save(admin, PAGE, layout(text(f"HOST {value}"), seo(title=f"TITLE {value}", description=f"DESCRIPTION {value}"), product(f"PRODUCT {value}")))
    kept = content(PAGE)
    check(f"{name}: a page is saved", status == 200 and f"HOST {value}" in kept, (status, body[-300:]))
    check(f"{name}: it keeps the elements", '"seo_bridge"' in kept and f"TITLE {value}" in kept and '"seo_schema"' in kept and f"PRODUCT {value}" in kept, kept[-400:])

    status, html = guest.request(address(PAGE))
    tags = site.head(html)
    check(f"{name}: visitors get the page", status == 200 and "</html>" in html and f"HOST {value}" in html and "injected fault" not in html, (status, html[-200:]))
    check(f"{name}: there is one title", html.count("<title>") == 1 and tags["title"].strip() != "", tags["title"])
    check(f"{name}: head values {head}", (f"TITLE {value}" in tags["title"] and tags.get("description") == f"DESCRIPTION {value}") == head, (tags["title"], tags.get("description")))
    check(f"{name}: structured data {schema}", (f"PRODUCT {value}" in tags["schema"]) == schema, tags["schema"][:300])

    if not locked:
        status, html = admin.request(site.screen())
        # WordPress answers 403 or 404 for a page that no longer exists; a crash would be a 500.
        check(f"{name}: the help screen {screen}", (status, "E2E faults page" in html) in ([(200, True)] if screen else [(200, False), (403, False), (404, False)]), (status, html[-200:]))

    log = php_log(mark)
    if locked:
        check(f"{name}: the log says so", '"where":"boot"' in log, log[-300:])
    elif logged:
        check(f"{name}: the log names it", '"event":"failed"' in log or "event=seo_bridge." in log, log[-300:])
    else:
        check(f"{name}: nothing failed", '"failed"' not in log and "event=seo_bridge." not in log, re.findall('.*(?:"failed"|seo_bridge\\.).*', log)[:2])
    fatal = [line for line in re.findall("PHP (?:Fatal|Parse|Recoverable|Warning|Deprecated|Notice).*", log) if re.search("seo-?bridge", line, re.I)]
    check(f"{name}: PHP reports nothing about the plugin", not fatal, fatal[:1])


site.install()
repair()
if not JOOMLA:
    wp("plugin", "deactivate", *"wordpress-seo seo-by-rank-math all-in-one-seo-pack wp-seopress autodescription".split(), "--skip-plugins", "--skip-themes")
admin = Session("admin")
guest = site.visitor()
PAGE = new_page("E2E faults page", text("HOST"))

NOTHING = {"head": False, "schema": False}
FAULTS = (  # file, function, what changes
    ("core/src/Collector.php", "collect", {"head": False}),
    ("core/src/Collector.php", "collectSchema", {"schema": False}),
    ("core/src/PageSeoData.php", "fromProps", {"head": False}),
    ("core/src/Schema/TypedNodes.php", "build", {"schema": False}),
    ("core/src/LayoutUsage.php", "summarize", {"screen": False}),
    *((
        (ENTRY, "start", {**NOTHING, "screen": False}),
        (ENTRY, "writeHead", NOTHING),
        (ENTRY, "queueTypedNodes", {"schema": False}),
        (ENTRY, "enrichGraph", {}),
        (ENTRY, "beforeRender", {}),
        (ENTRY, "addHelp", {"screen": False}),
        ("src/Admin/HelpScreens.php", "pluginHelp", {"screen": False}),
        ("core/src/JoomlaHead.php", "ownDescription", NOTHING),
        ("core/src/Schema/GraphEnricher.php", "enrich", {}),
    ) if JOOMLA else (
        ("core/src/HeadLayout.php", "from", NOTHING),
        ("src/Plugin.php", "resolve", NOTHING),
        ("src/Plugin.php", "currentLayout", NOTHING),
        ("src/Plugin.php", "standalone", NOTHING),
        ("src/Plugin.php", "addTypedNodes", {"schema": False}),
        ("src/Admin.php", "menu", {"screen": False}),
        ("src/Admin.php", "builderPages", {"screen": False}),
    )),
)
# WordPress with an SEO plugin: what of ours it calls, and the page keeps that plugin's own title.
HOSTS = (
    ("wordpress-seo", "src/Plugin.php", "feedYoast", NOTHING),
    ("wordpress-seo", "src/Plugin.php", "objectId", {"head": False}),
    ("wordpress-seo", "core/src/Schema/HostSchema.php", "record", {}),
    ("wordpress-seo", "core/src/Schema/TypedNodes.php", "merge", {"schema": False}),
    ("seo-by-rank-math", "src/Plugin.php", "feedRankMath", NOTHING),
    ("all-in-one-seo-pack", "src/Hosts/Aioseo.php", "feed", NOTHING),
    ("wp-seopress", "src/Hosts/SeoPress.php", "feed", NOTHING),
    ("autodescription", "src/Hosts/Tsf.php", "feed", NOTHING),
)
host = None
try:
    site.look_at_files(every_request=True)
    look("healthy", logged=False)
    for file, function, changes in FAULTS:
        inject(file, function)
        look(f"fault in {Path(file).stem}::{function}", **changes)
        repair()
    for plugin, file, function, changes in () if JOOMLA else HOSTS:
        if plugin != host:
            if host:
                wp("plugin", "deactivate", host, "--skip-plugins", "--skip-themes")
            wp("plugin", "activate", plugin)
            host = plugin
            look(f"healthy with {plugin}", logged=False)
        inject(file, function)
        look(f"{plugin}, fault in {Path(file).stem}::{function}", **changes)
        repair()
    if host:
        wp("plugin", "deactivate", host, "--skip-plugins", "--skip-themes")
        host = None
    # Updates.php is WordPress's update notice alone; the main file cannot catch its own parse error.
    files = [f for f in shell(f"cd {PLUGIN} && find core src yootheme -name '*.php' | sort").split() if not f.endswith("/Updates.php")]
    for file in [*files, "core", "yootheme"]:
        hide(file)
        look(f"without {file}", locked=True)
        repair()
    for file in files:
        cut_short(file)
        look(f"with half of {file}", locked=True)
        repair()
    look("repaired", logged=False)
finally:
    repair()
    site.look_at_files(every_request=False)
    if host:
        wp("plugin", "deactivate", host, "--skip-plugins", "--skip-themes")
    site.drop(PAGE)
print(f"{TARGET} faults: {site.passed} passed, {site.failed} failed")
sys.exit(1 if site.failed else 0)
