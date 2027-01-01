#!/usr/bin/env python3
"""SEO Bridge on one of the lab's Joomla sites, over HTTP: a page's body does not change, the address of a
picture chosen in Joomla's media field, what an unpublished article answers, and the help tabs.

Usage: python3 tests/e2e/joomla.py <joomla|joomla54|joomla-php85>   (run.sh installs the plugin and runs matrix-joomla.sh first)
"""

import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
import site_under_test as site  # noqa: E402
from site_under_test import Session, address, check, database, drop, head, new_page, product, same_page, screen, seo, text, visitor, yt  # noqa: E402

guest, admin = visitor(), Session("admin")
PAGE = new_page("E2E joomla page", text("HOST"), seo(
    title="Bridge title", description="Bridge description", image="images/joomla_black.png#joomlaImage://local-images/joomla_black.png?width=225&height=50"), product("Bridge product"))
try:
    status, html = guest.request(address(PAGE))
    tags = head(html)
    check("the page has the values", status == 200 and "Bridge title" in tags["title"] and tags.get("description") == "Bridge description" and "Bridge product" in tags["schema"], tags)
    image = tags.get("og:image", "")
    check("the social image is the file's address", re.fullmatch(rf"{re.escape(Session.BASE)}/images/joomla_black\.png(\?\w+)?", image), image)
    check("and it is there", image and yt.urllib.request.urlopen(image, timeout=30).status == 200, image)

    same_page(guest, address(PAGE))

    status, html = admin.request(screen())
    check("the help tab lists the page", status == 200 and "E2E joomla page" in html and "How it works" in html, status)
    status, html = admin.request(f"/administrator/index.php?option=com_content&task=article.edit&id={PAGE}")
    check("the article has its tab", status == 200 and "SEO Bridge" in html, status)

    database(f"UPDATE #__content SET state = 0 WHERE id = {PAGE}")
    status, html = guest.request(address(PAGE))
    check("an unpublished article gives nothing away", status == 404 and not re.search("Bridge (title|description|product)", html), status)
finally:
    drop(PAGE)

print(f"{site.TARGET} over HTTP: {site.passed} passed, {site.failed} failed")
sys.exit(1 if site.failed else 0)
