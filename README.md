# Yoolab SEO Bridge for YOOtheme Pro

Open-source bridge (MIT) between YOOtheme Pro and the SEO plugin your site already
uses. It feeds that plugin with values it cannot see in a YOOtheme site: dynamic-template fields
as title, description and social image. It does **not** replace your SEO plugin.

**Website:** [yoolab.dev/plugins/seo-bridge](https://yoolab.dev/plugins/seo-bridge/) · **Guide:** [yoolab.dev/docs/seo-bridge](https://yoolab.dev/docs/seo-bridge/)

**Status:** 0.8.1. It has been tested on WordPress 7.2
(Yoast, Rank Math, All in One SEO, SEOPress, The SEO Framework, no SEO plugin) and Joomla 5.4.12 and 6.2.2 (core schema.org on and off) with YOOtheme Pro 5.0.60.
The log of every step is in [docs/spike-phase0.md](docs/spike-phase0.md); the changes are in
[CHANGELOG.md](CHANGELOG.md).

The SEO Framework needs 5.0 or later. Other SEO plugins (Slim SEO, SmartCrawl, Squirrly) are detected and left alone: the bridge then
prints no head tags of its own, so nothing is duplicated; the Schema element still outputs its
structured data.

## Install

- **WordPress:** Plugins → Add New → Upload Plugin → `yoolab-seo-bridge-for-yootheme-pro-wordpress-<version>.zip`, then
  activate it.
- **Joomla:** System → Install → Extensions → upload `yoolab-seo-bridge-for-yootheme-pro-joomla-<version>.zip`, then enable
  **System - Yoolab SEO Bridge for YOOtheme Pro** in the plugin manager. From 0.7.0 on, Joomla finds new
  versions by itself (System → Update → Extensions); older versions need this one installed by hand.

**Upgrading from 0.5.0 or older.** The plugin was called *SEO Bridge for YOOtheme Pro* until then.
On Joomla, install the new zip over it as usual. On WordPress the folder name changed, so the new
version appears as a second plugin: activate it, then deactivate and delete the older one. While
both are active the new one waits and shows a notice, so no tag is printed twice. Your elements are
stored in YOOtheme's layouts and stay as they are.

| Needs | At least |
|---|---|
| WordPress | 7.2 |
| Joomla | 5.4.12 on Joomla 5, 6.2.2 on Joomla 6 |
| PHP | 8.4 |
| YOOtheme Pro | 5.0.60 |

**Updates.** Coming from 0.7.1 or older on WordPress, upload the new zip over the old one once: from 0.8.0 on, the plugins
screen shows new versions, with "update now" and automatic updates (off until you turn them on). Joomla offers them in the
extension manager. Neither CMS installs a file that does not match the checksum of the release. Check a download yourself:
`SHA256SUMS`, or `gh attestation verify <file> --repo yoolab-dev/yoolab-seo-bridge-for-yootheme-pro` (from 0.8.0).

**When the plugin breaks** (an update that stopped halfway, an error in its code), your pages go on without it: the SEO
plugin prints its automatic values, and the elements stay in your layouts. The PHP error log names the fault, and WordPress
says on the dashboard when the plugin could not start.

**Why 5.0.60.** It fixes an unauthenticated remote code execution in YOOtheme Pro itself
(CVE-2026-154967, 5.0.0–5.0.59). The bridge still runs on 5.0.53–5.0.59, because switching it off
would not protect the site, but it is no longer tested there: update YOOtheme Pro.

**Security lock below 5.0.53.** YOOtheme Pro 5.0.0–5.0.52 have an unauthenticated remote code execution in
the image handler (CVE-2026-102785, CVSS 10). The bridge turns builder image paths into URLs
through that code, so on those versions it stays off: no element, no head tags, no structured
data. Administrators who may update the theme (WordPress) or manage extensions (Joomla) see a
notice, and the log gets `event=seo_bridge.unsupported_yootheme level=WARN`. Update YOOtheme Pro
first; the bridge turns itself back on.

## Use

1. In the YOOtheme builder, add the **SEO** element (group *Yoolab*, last in the element list) to a template or a page layout.
   It renders nothing on the page.
2. Type values, or map them to content: first pick a source in **Advanced → Dynamic Content**
   (e.g. *Page*, or the template's post/article); then each field offers **Dynamic**.
3. Optional: tick **Structured data → Remove all structured data** to print no JSON-LD on that
   page (the SEO plugin's included).
4. For an event, a product, a business or a video page, add the **Schema** element (group
   *Yoolab*), pick the type (*Event*, *Product*, *Local business* or *Video*) and map its fields.
   It joins the SEO plugin's JSON-LD graph; with a required field empty it outputs nothing (Event:
   name, start date, location; Product: name, price, currency; Local business: name, street or
   city; Video: name, upload date, thumbnail — taken from YouTube for YouTube links). Opening
   hours are typed one group per line, e.g. `Mo-Fr 09:00-18:00`, `Su closed`.
5. Your SEO plugin keeps rendering the head. When it already describes the breadcrumbs, the
   theme's own breadcrumb schema (site breadcrumbs, Breadcrumbs element) steps aside; the visible
   trail stays. A value you wrote by hand on a post in that
   plugin always wins; otherwise the element's values replace the plugin's automatic ones.
   Joomla (no SEO extension) follows the same rule: a Meta Description set on the article, its
   category or its menu item, and a Browser Page Title set on its menu item, win over the element.
6. WordPress: **Tools → SEO Bridge** lists the templates and builder pages that hold the
   elements, what each one sets and which value wins with your SEO plugin, with links into the
   builder. The post editor shows a **SEO Bridge** box naming the template (matched the way the
   theme matches it) or layout that feeds that post.
   Joomla: the same help is the **How it works** tab of *System - Yoolab SEO Bridge for YOOtheme Pro*
   (System → Plugins), and the article editor has a **SEO Bridge** tab naming the template or
   layout that feeds that article.

## Layout

| Path | What |
|---|---|
| `core/` | CMS-agnostic PHP: page data, JSON-LD graph rules (also meant for the static exporter) |
| `yootheme/` | YOOtheme module: the invisible "SEO" and "Schema" builder elements |
| `wordpress/` | WordPress plugin adapter (Yoast, Rank Math, AIOSEO, SEOPress, The SEO Framework, standalone) |
| `joomla/plg_system_seobridge/` | Joomla system plugin adapter (standalone head + core schema.org graph) |
| `bin/build.sh` | builds the reproducible release zips, their update files and SBOMs, and `SHA256SUMS` into `dist/` |
| `stubs/` | PHPStan stubs, written by hand, for the YOOtheme and SEO plugin symbols the bridge calls. WordPress and Joomla are read from their own code: the stubs generated from WordPress, and both Joomla lines (`bin/joomla-source.sh` fetches them, one run per line) |
| `tests/Core/`, `tests/Joomla/`, `tests/WordPress/` | unit tests, without a CMS or YOOtheme |
| `tests/mutation/` | faults put into the code on purpose: do the unit tests notice? ([how it works](tests/mutation/README.md)) |
| `tests/e2e/` | the plugin on real sites: every SEO plugin, the builder in three browsers, faults, upgrades |

## Development

```bash
composer install
composer check               # Pint, PHPStan (level max, PHP 8.4 syntax, against both Joomla lines), Pest
composer mutate              # small faults in the code, one at a time: the unit tests must notice (about 45 seconds)
bin/build.sh all 0.8.1       # dist/: both zips, their update files and SBOMs, SHA256SUMS; attach all of it to every
                             # release; reproducible: same commit, same bytes
pre-commit install           # gitleaks before every commit
tests/e2e/lab/setup.sh       # once: WordPress, Joomla 6 and Joomla 5.4 on PHP 8.4, and WordPress and Joomla 6 on the newest
                             # PHP, with YOOtheme Pro (commercial, so never in CI)
tests/e2e/run.sh             # over HTTP, with every SEO plugin and in the builder; BROWSER=firefox: another browser
python3 tests/e2e/faults.py all     # the plugin broken in every way (or one site: wordpress, joomla, joomla54…)
VERSION=0.8.1 tests/e2e/upgrade.sh  # over the last release, then an update offered and installed by the CMS
```

A deprecation, a notice or a warning of PHP that names the plugin fails the unit tests and the checks on the sites with the
newest PHP. The checks also compare the page with and without the plugin: what visitors see stays the same, byte for byte.

## License

MIT (see [LICENSE](LICENSE)). The Joomla package is distributed under GPL-2.0-or-later
([joomla/LICENSE.txt](joomla/LICENSE.txt)), because the Joomla Extensions Directory lists GPL extensions only.
Security reports: [SECURITY.md](SECURITY.md).

---

Independent project, not affiliated with or endorsed by YOOtheme GmbH. YOOtheme and YOOtheme Pro
are trademarks of YOOtheme GmbH.
