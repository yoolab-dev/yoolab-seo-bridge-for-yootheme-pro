#!/usr/bin/env python3
"""SEO Bridge on the lab's WordPress, over HTTP: what a page hides stays out of its head, who may read it gets the
values, a page's body does not change, the help page and the post box, and the lock on a YOOtheme Pro version with a critical flaw.

Usage: python3 tests/e2e/wordpress.py [wordpress|wordpress-php86]   (run.sh installs the plugin first)
"""

import re
import sys
import urllib.parse
from pathlib import Path

sys.argv[1:] = sys.argv[1:] or ["wordpress"]
sys.path.insert(0, str(Path(__file__).parent))
import site_under_test as site  # noqa: E402
from site_under_test import Session, check, drop, head, new_page, product, run, same_page, screen, seo, shell, text, visitor, wp, yt  # noqa: E402

VALUES = ("HIDDEN title", "HIDDEN description", "HIDDEN-image", "HIDDEN product")
wp("plugin", "deactivate", *"wordpress-seo seo-by-rank-math all-in-one-seo-pack wp-seopress autodescription".split(), "--skip-plugins", "--skip-themes")
wp("eval-file", "/e2e/fixtures/setup-wp.php")
old = wp("post", "list", "--post_type=page,post", "--post_status=any", "--title=Members page", "--format=ids").split() + \
    wp("post", "list", "--post_type=page,post", "--post_status=any", "--title=Members post", "--format=ids").split()
if old:
    wp("post", "delete", *old, "--force")
addresses = dict(re.findall(rf"^(\w+)={re.escape(Session.BASE)}(\S+)$", wp("eval-file", "/e2e/fixtures/setup-protected.php"), re.M))
guest, admin = visitor(), Session("admin")

for kind in ("page", "post"):
    status, html = guest.request(addresses[kind])
    check(f"{kind} with a password: no value", status == 200 and 'name="post_password"' in html and "HIDDEN" not in html and "Bridge: " not in html, re.findall("HIDDEN[ -]\\w+|Bridge: ", html))
for kind, expected in {"private": 404, "draft": 404, "pending": 404, "scheduled": 404, "disabled": 200, "section": 200, "row": 200, "column": 200}.items():
    status, html = guest.request(addresses[kind])
    check(f"{kind}: no value", status == expected and "HIDDEN" not in html, (status, re.findall("HIDDEN[ -]\\w+", html)))

typed = visitor()
typed.opener = yt.urllib.request.build_opener(yt.urllib.request.HTTPCookieProcessor())
typed.request("/wp-login.php?action=postpass", {"post_password": "open-sesame"})
for kind, session, address in (("password typed", typed, "page"), ("condition met", guest, "shown"), ("administrator on the private page", admin, "private")):
    status, html = session.request(addresses[address])
    check(f"{kind}: every value", status == 200 and all(value in html for value in VALUES) and "HIDDEN title" in head(html)["title"], [v for v in VALUES if v not in html])

page = new_page("E2E body page", text("HOST"), seo(title="Bridge title"), product("Bridge product"))
try:
    same_page(guest, site.address(page))
finally:
    drop(page)

status, html = admin.request(screen())
check("the help page lists the template", status == 200 and "SEO Bridge spike" in html and "Members page" in html, (status, html[-200:]))
status, html = admin.request("/wp-admin/post.php?post=540&action=edit")
check("the post box names the template", status == 200 and "come from the YOOtheme template “SEO Bridge spike”" in html, status)
status, html = guest.request(screen())
check("a visitor gets no help page", "SEO Bridge spike" not in html, status)

# YOOtheme Pro below 5.0.53 has a critical flaw in the code that turns image paths into addresses: the plugin stays off.
shell("mkdir -p wp-content/mu-plugins")
run("cp", str(site.HERE / "fixtures/fake-yootheme-version.php"), f"{site.TARGET}:/var/www/html/wp-content/mu-plugins/seobridge-fake-version.php")
try:
    path = urllib.parse.urlsplit("/static-test-post-14/").path
    for version, on in {"5.0.52": False, "5.0.53": True, "5.0.60": True}.items():
        status, html = guest.request(path, headers={"X-Seo-Bridge-Fake-Yootheme": version})
        check(f"YOOtheme Pro {version}: on {on}", status == 200 and ("Bridge: " in head(html)["title"]) == on, head(html)["title"])
    status, html = admin.request("/wp-admin/index.php", headers={"X-Seo-Bridge-Fake-Yootheme": "5.0.52"})
    check("and says why", "is inactive: YOOtheme Pro 5.0.52" in html, status)
finally:
    shell("rm -f wp-content/mu-plugins/seobridge-fake-version.php")

print(f"{site.TARGET} over HTTP: {site.passed} passed, {site.failed} failed")
sys.exit(1 if site.failed else 0)
