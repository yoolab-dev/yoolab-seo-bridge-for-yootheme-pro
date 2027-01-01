#!/usr/bin/env python3
"""Does the installed plugin do its work? For upgrade.sh, which installs it and compares versions, and for a load test.

Usage: python3 tests/e2e/works.py <site> <prepare|on|off|kept|address>
  prepare: a page with an SEO and a Schema element, once, and the entry that YOOtheme's template feeds (fixtures/setup-*.php)
  on: the page's head has their values, and what the builder saves in them · off: the page goes on without them
  kept: prints what an update must not change (the page with its elements)
  address: the page and the entry for a load test, one address per line
"""

import json
import sys
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
from site_under_test import HERE, JOOMLA, TARGET, Session, address, content, database, head, inside, layout, new_page, product, run, save, seo, text, visitor, wp  # noqa: E402

NAME = "E2E upgrade page"
table, key, title, state = ("#__content", "id", "title", "state = 1") if JOOMLA else ("#__posts", "ID", "post_title", "post_status = 'publish'")


def elements(value):
    return text(f"HOST {value}"), seo(title=f"Bridge title {value}", description=f"Bridge description {value}"), product(f"Bridge product {value}")


mode = sys.argv[2]
found = [int(row[0]) for row in database(f"SELECT {key} FROM {table} WHERE {title} = '{NAME}' AND {state} ORDER BY 1")]
if mode == "prepare":
    if not found:
        new_page(NAME, *elements("v1"))
    if JOOMLA:
        run("cp", str(HERE / "fixtures/setup-joomla.php"), f"{TARGET}:/tmp/setup-joomla.php")
        inside("php", "/tmp/setup-joomla.php")
    else:
        wp("eval-file", "/e2e/fixtures/setup-wp.php")
    sys.exit(0)
if mode == "address":
    entry = database("SELECT id FROM #__content WHERE alias = 'seo-bridge-spike'" if JOOMLA else "SELECT ID FROM #__posts WHERE ID = 540 AND post_excerpt != ''")
    if not found or not entry:
        print(f"works: no pages on {TARGET} yet, run tests/e2e/works.py {TARGET} prepare first", file=sys.stderr)
        sys.exit(2)
    print("\n".join(Session.BASE + path for path in (address(found[0]), address(entry[0][0]) if JOOMLA else "/?p=540")))
    sys.exit(0)
if mode == "kept":
    print(json.dumps([[page, content(page)] for page in found]))
    sys.exit(0)

guest = visitor()


def state_of(value):
    """Host page, title, description, structured data: which of them visitors get."""
    status, html = guest.request(address(found[0]))
    tags = head(html)
    return [status == 200 and f"HOST {value}" in html, f"Bridge title {value}" in tags["title"], tags.get("description") == f"Bridge description {value}",
            f"Bridge product {value}" in tags["schema"]]


if mode == "off":
    if not found:
        sys.exit(0)
    seen = state_of("v1")
    sys.exit(0 if seen == [True, False, False, False] else f"off: {seen}")

value = f"v{time.time()}"
admin = Session("admin")
admin.open_customizer()
before = state_of("v1")
status, answer = save(admin, found[0], layout(*elements(value)))
after = state_of(value)
save(admin, found[0], layout(*elements("v1")))
sys.exit(0 if all(before) and status == 200 and all(after) else f"before {before}, save {status} {answer[:200]}, after {after}")
