# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- **Brazilian Portuguese, Spanish and German.** The fields of the SEO and Schema elements in YOOtheme's editor, *Tools →
  SEO Bridge* and the box in the post editor (WordPress), the **How it works** and **SEO Bridge** tabs (Joomla), the
  notices and Joomla's installer messages follow the administrator's language. In YOOtheme's editor and on WordPress,
  other regions of these languages, such as Portugal, Mexico or Austria, use the same texts. Other languages and the log
  stay in English, and so do the words YOOtheme Pro itself does not translate. Nothing changes in the title,
  description, social tags or structured data of your pages. On WordPress, a language pack from WordPress.org comes
  first.

### Changed

- **Schema element:** the field *Price* of an event is now called *Ticket price*, and *Condition* of a product *Item
  condition*. YOOtheme's own translation of the short words was missing or meant something else. Your values stay.

## [0.8.1] - 2027-01-01

### Changed

- **WordPress 7.2 or newer is required** (it was 6.7): only the newest WordPress version is supported from now on. A
  site below it keeps the version it has and gets no more updates of this plugin, security fixes included, until
  WordPress is updated.
- **Joomla 5.4.12 or newer on Joomla 5, 6.2.2 or newer on Joomla 6** (it was any 5.4 or 6 version): the latest patch
  of each line Joomla maintains. The installer refuses an older one and names the version the site needs. The update is
  no longer offered on Joomla 6.0 and 6.1, lines Joomla no longer maintains.
- The code is now checked against WordPress's and Joomla's own code, on both Joomla lines, and for functions they have
  deprecated; for Joomla it was checked against signatures written by hand. The Joomla plugin no longer uses the parts
  of Joomla's plugin class that go away in Joomla 7. Nothing changes on your site.
- Development: a deprecation or a notice now fails the unit tests on every PHP, and CI also runs them on the newest one.
  `composer mutate` puts some 2,100 small faults into the core, the update notice and the WordPress adapter, one at a time,
  and fails when the tests notice fewer than 77 % of them; new tests ask for the head of a page with a password and of a
  private, draft, pending or scheduled one. The browser checks run on two more sites on the newest PHP and compare the page
  with and without the plugin.
- Development: the browsers and the upgrade test can run at the same time, each on its own copy of the lab (`LANE=<n>`).

### Fixed

- **The select fields of the Schema element have a name for a screen reader** in YOOtheme's editor (*Type*, *Status*,
  *Attendance*, *Availability* and the others). A screen reader said "combo box" only.

## [0.8.0] - 2026-12-30

**This version needs PHP 8.4 or newer.** On Joomla, look under *System → System Information*; on WordPress, under
*Tools → Site Health → Info → Server*. With PHP 8.3, ask your host to switch the site to 8.4 first. Until then your site
stays on 0.7.1, which keeps working but gets no more updates, security fixes included.

### Added

- **Notice of new versions on WordPress.** The plugins screen shows new releases, with WordPress's own "update now" and
  automatic updates (off until you turn them on). The downloaded file must match the checksum of the release, or nothing
  is installed. Versions up to 0.7.1 do not look for updates on WordPress: install this one by hand, once. Joomla already
  shows new releases under *System → Update → Extensions*.
- Each release comes with a list of what is inside it (SBOM, CycloneDX format) and a signed record of how it was built.

### Changed

- **WordPress 6.7 or newer is required** (it was 6.4).
- **PHP 8.4 or newer is required** (it was 8.3). Neither CMS installs this version on an older PHP.
- **A fault in the plugin never takes a page down.** After an interrupted update or an error in its code, the page keeps
  what your SEO plugin or Joomla prints, and WordPress says so on the dashboard. Your elements stay in the layouts.
- **Author:** Yoolab (https://yoolab.dev, hello@yoolab.dev) in the plugin headers and the licence. Nothing changes on your site.

### Fixed

- **Joomla:** the address of a social image chosen in the media manager carried Joomla's internal ending
  (`#joomlaImage:…`). It is now the plain image address.

## [0.7.1] — 2026-12-28

### Security

- WordPress: the address of a private, draft, pending or scheduled page with its own builder layout
  answers "not found", but that answer's page source held the SEO element's title, description and
  image and the Schema element's structured data. They are no longer printed there. People who may
  read the page still get them in a preview. After updating, purge the page cache; if such a page held
  something confidential, treat it as seen.
- WordPress: an SEO or Schema element inside a section, row or column that is disabled, or hidden by a
  display condition, still put its values in the page source. The head now follows the page: what the
  page hides is left out, for example a price inside a section shown to logged-in users only. After
  updating, purge the page cache and check pages that relied on an element in a hidden section: move
  the element to a visible one.

### Fixed

- WordPress: an SEO or Schema element bound to the parent section's content printed nothing. It now
  works as on Joomla.
- A Schema element in a section repeated for each item of a list is printed once when its values are
  the same every time.

## [0.7.0] — 2026-12-27

Packages ready for the WordPress.org and Joomla extension directories. Nothing changes in what the
plugin outputs. Every element and its stored values stay.

### Added

- Joomla: update server. Joomla now reports new versions under System → Update → Extensions. Versions
  up to 0.6.1 do not have it, so install this one by hand.
- WordPress: `readme.txt`, and a notice on the Plugins and Themes screens when YOOtheme Pro is not the
  active theme (the plugin was silent before).
- Releases carry `seobridge-joomla-update.xml`, the file Joomla sites read.

### Changed

- The Joomla package is distributed under GPL-2.0-or-later, as the Joomla Extensions Directory
  requires. The source code and the WordPress package stay MIT.
- Every PHP file that runs code refuses direct access.
- WordPress: the code follows the directory's coding checks (Plugin Check).

## [0.6.1] — 2026-12-27

Security release for WordPress: update if a password-protected page holds an SEO or Schema element.
Every element and its stored values stay. Joomla has no password-protected articles and its output
does not change; the version only moves to stay in step.

### Security

- WordPress: a password-protected page or post with its own builder layout printed the SEO element's
  title, description and image and the Schema element's structured data in the page source for
  visitors who had not typed the password. They are now printed only after the password is accepted.
  Entries fed by a YOOtheme template were not affected. After updating, purge the page cache; search
  engines and social networks drop the old values when they next read the page.

## [0.6.0] — 2026-12-24

New name; nothing changes in what the plugin outputs. Every element and its stored values stay.
**WordPress: one manual step.** The folder name changed, so this version installs next to the old
one: activate it, then deactivate and delete *SEO Bridge for YOOtheme Pro*. Joomla updates in place.

### Changed

- The project is now called **Yoolab SEO Bridge for YOOtheme Pro**. WordPress: plugin name, folder and
  text domain `yoolab-seo-bridge-for-yootheme-pro`. Joomla: *System - Yoolab SEO Bridge for YOOtheme
  Pro*, same element `seobridge`, so updates and the enabled state are unaffected. Menu entries and
  tabs keep the short name *SEO Bridge*.
- WordPress: while a copy of 0.5.0 or older is still active, this one waits and shows a notice, so no
  head tag or structured data is printed twice.
- The repository moved to https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro (old links
  redirect), and the release files are named
  `yoolab-seo-bridge-for-yootheme-pro-{wordpress,joomla}-<version>.zip`.

## [0.5.0] — 2026-12-24

Upgrading keeps every element and its stored values. On Joomla, pages with a Meta Description or a
Browser Page Title typed by hand now show that text instead of the SEO element's value (see Changed).
Nothing changes in what WordPress sites output. Tested with YOOtheme Pro 5.0.60 on WordPress 7.2,
Joomla 6.2.2 and Joomla 5.4.12 (PHP 8.3).

### Added

- Joomla: **How it works** tab on the plugin's edit screen (System → Plugins → System - SEO Bridge
  for YOOtheme Pro): how the elements work, which value wins, the templates and builder articles
  that hold an SEO or Schema element (what each sets, static or dynamic) and a button that opens
  the YOOtheme customizer. Read-only.
- Joomla: **SEO Bridge** tab on the article edit screen naming the YOOtheme template (matched like
  the theme does: category with or without child categories, tags, language) or the article's own
  builder layout that feeds its search and social values.

### Changed

- Joomla: what was set by hand now wins over the SEO element, as with the WordPress SEO plugins. A
  Meta Description of the article, its category or its menu item stays (og:description follows
  it), and so does a Browser Page Title of the menu item that links to the page (og:title follows
  it). The site's Meta Description (global, or set per content language) is a default and is still
  replaced. Before, the element replaced both.
- **YOOtheme Pro 5.0.60 is the declared minimum** (was 5.0.53): it fixes an unauthenticated remote
  code execution in YOOtheme Pro itself (CVE-2026-154967). The bridge still runs on 5.0.53–5.0.59,
  untested; it stays off below 5.0.53, as before.
- The repository moved to https://github.com/yoolab-dev/seo-bridge-for-yootheme-pro; old links
  redirect.

## [0.4.0] — 2026-12-13

Upgrading keeps every element and its stored values; nothing changes for sites on Yoast, Rank Math,
AIOSEO, SEOPress or no SEO plugin. Sites on The SEO Framework 5.0+ start getting the SEO element's
values in TSF's head (values typed in TSF still win).

### Added

- WordPress: **The SEO Framework** (5.0+) adapter. The SEO element feeds its title (posts; TSF keeps
  its separator and site name), meta and social descriptions and social image through TSF's public
  filters for generated values, so whatever was typed in TSF (post, term, home page) still wins and
  the bridge only outranks TSF's automatic excerpt and featured image. Schema elements join TSF's
  graph, linked to its WebPage node; "no structured data" removes TSF's JSON-LD. The admin help
  page and post box name TSF.

### Fixed

- The SEO Framework: the theme's breadcrumb schema (RDFa from the Breadcrumbs element, JSON-LD
  from the site breadcrumbs) now steps aside when The SEO Framework describes the breadcrumbs, so
  the page carries one BreadcrumbList instead of two. The SEO Framework nests it inside its WebPage
  node, which the host-graph check now reads.

## [0.3.0] — 2026-12-13

Upgrading keeps every element and its stored values (field names are unchanged). Sites on PHP
8.1 or 8.2 must move to PHP 8.3 first: WordPress refuses to activate the update and the Joomla
installer stops with a message, so nothing breaks half-way.

### Added

- WordPress: **Tools → SEO Bridge** help page — how the elements work, which value wins with the
  active SEO plugin, the templates and builder pages that hold an SEO or Schema element (what each
  sets, static or dynamic) and links that open them in the YOOtheme customizer. Read-only: the
  settings stay in the builder. "How it works" link on the Plugins screen.
- WordPress: **SEO Bridge** box on the post edit screen naming the YOOtheme template (matched like
  the theme does: type, terms, language) or the builder layout that feeds the post's SEO, and
  whether the SEO plugin's per-post values take priority.

### Changed

- **PHP 8.3 or newer is required** (was 8.1): PHP 8.1 is end-of-life and 8.2 ends on
  2026-12-31. Declared in the WordPress header, the Joomla install script and `composer.json`.
- **Author:** now stated in the WordPress plugin header and the
  Joomla manifest, which showed no author before.
- **Dev stubs wording and licence label:** `dev/stubs/` (PHPStan only, never shipped) is now
  described as hand-written declarations under the MIT licence, instead of signatures copied
  from YOOtheme Pro under GPL-2.0-or-later; stub return types match the real APIs. The README
  gains the non-affiliation notice, and `.gitattributes` keeps dev-only paths out of
  `git archive` exports.
- Both elements moved to the **Yoolab** group in the element picker, icons in #4f5bf0.
- Joomla: install script refuses Joomla below 5.4 and PHP below 8.1; plugin name, description and
  the YOOtheme version notice come from language files (en-GB); the plugin is built without the
  dispatcher constructor argument, which Joomla 7 removes.
- Schema element: date fields (event start/end, tickets on sale, price valid until, video upload
  and expiry) use YOOtheme's calendar picker instead of free text, and still accept dynamic
  dates. The calendar's value (UTC with milliseconds) is shown back in the site time zone, so a
  date-only output keeps the day that was picked; any other explicit offset is kept.

### Fixed

- Archive templates (category, tag, author) on WordPress: the queried term or user ID was used as
  a post ID, so a hand-set value on an unrelated post with the same number could block the bridge
  description/image, and with AIOSEO the wrong text could be swapped in the title. Hand-set values
  are now read from the term (Yoast taxonomy meta, Rank Math / SEOPress term meta); the bridge title
  applies to posts only (archive title templates use term variables).
- Text with invalid UTF-8 no longer loses the whole value (the bad bytes become "?").
- SEOPress: the bridge title is escaped like SEOPress's own values before it reaches `<title>`.
- Schema element: no more empty tabs. YOOtheme draws every tab whatever the type, so *Hours*,
  *Location* and *Offer* sat empty for the types that do not use them. The fields now live in two
  tabs, *Content* and *Details*, both filled for every type; field names and stored values are
  unchanged.

### Security

- Error logs carry the request path only, never the query string (Joomla logged the full URL).

## [0.2.1] — 2026-12-11

### Security

- Refuses to run on YOOtheme Pro below **5.0.53**: 5.0.0–5.0.52 have an unauthenticated remote
  code execution in the image handler (CVE-2026-102785, CVSS 10), and the bridge resolves builder
  image paths through it. On those versions the plugin registers no element and prints nothing;
  an unknown version is treated the same way. Administrators allowed to update the theme
  (WordPress) or manage extensions (Joomla) see a notice — never on the login screen — and admin
  requests log `event=seo_bridge.unsupported_yootheme level=WARN version=… minimum=5.0.53`.
  WordPress reads the version from YOOtheme's config; Joomla from the template manifest, because
  YOOtheme fills its Joomla theme config only after the bridge has to boot.

## [0.2.0] — 2026-12-11

### Added

- **All in One SEO** (Lite/Pro) and **SEOPress** (free/PRO) on WordPress, with the same rule as
  Yoast and Rank Math (a value set by hand in the SEO plugin wins):
  - AIOSEO: title (the post-title part of the user's template), description, og/twitter image,
    JSON-LD graph (primary image, typed nodes linked to the page, "no structured data" switch);
  - SEOPress: title (`%%post_title%%` variable), description, og/twitter image; typed nodes in
    the bridge's own JSON-LD block (SEOPress free has no page graph); "no structured data" switch.

### Fixed

- With AIOSEO or SEOPress active, 0.1.x printed a second set of description / og:* tags next
  to the SEO plugin's, and the builder title was lost; with AIOSEO, the theme's breadcrumbs
  doubled the plugin's BreadcrumbList. Other known SEO plugins without an adapter are now left
  alone instead of getting duplicate tags.
- Hosts that inline the page image (AIOSEO's WebPage and post `image`) get the bridge image there
  too, not only in `primaryImageOfPage`.

## [0.1.3] — 2026-12-11

### Changed

- Licence: MIT (was GPL-2.0-or-later). The PHPStan stubs in `dev/stubs/` keep their upstream
  licence; they are not part of the packages.

### Added

- CI on GitHub Actions: lockfile age, PHP syntax, shellcheck, PHPUnit, PHPStan, release build.

## [0.1.2] — 2026-12-11

### Fixed

- A LocalBusiness was output twice when Rank Math's Local SEO described the same business with
  a type outside the element's list (e.g. `["Florist", "Organization"]`); the host's node now wins.
- Release zips stamp files with the last commit's time instead of a fixed 2000-01-01, so an
  update never keeps the previous version's code in opcache.

## [0.1.1] — 2026-12-11

### Fixed

- Joomla: the SEO and Schema elements showed as unknown (`?`) in the builder, because the
  plugin registered them only on the site; they are now registered in the administrator too.

## [0.1.0] — 2026-12-11

First packaged version, for WordPress and Joomla.

### Added

- **SEO element** (builder group *System*, renders nothing). It feeds the page title, meta
  description and social image from layout or dynamic-template fields:
  - to **Yoast** and **Rank Math** on WordPress, or the core head when no SEO plugin is active;
  - to the core head and schema.org graph on Joomla.

  A value set by hand in the SEO plugin always wins; otherwise the element's value replaces the
  plugin's automatic one.
- The JSON-LD primary image follows the social image (Yoast, Rank Math).
- A per-page **"Remove all structured data"** switch.
- The theme's breadcrumb schema steps aside when the SEO plugin already describes the breadcrumbs.
  The visible trail stays.
- **Schema element** with typed structured data, merged into the SEO plugin's graph or printed on
  its own:
  - **Event**: status, attendance, an Offer with availability and the on-sale date;
  - **Product**: one Offer, brand, SKU, GTIN, condition;
  - **Local business**: 25 subtypes, opening hours typed one group per line, coordinates;
  - **Video**: one URL field for YouTube (thumbnail derived), Vimeo or a file; durations like
    `4:35`.

  Required fields are enforced: without them no node is output. All four types pass Google's Rich
  Results Test.

### Security

- Every URL in the structured data is absolute and script-safe: quotes and angle brackets are
  rejected or percent-encoded, including the page URL built from the request.
- One failing Schema element is skipped and logged; it never breaks the page.

[0.1.0]: docs/spike-phase0.md
