=== Yoolab SEO Bridge for YOOtheme Pro ===
Contributors: adioskid
Tags: seo, schema, structured data, yootheme, open graph
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: {{VERSION}}
License: MIT
License URI: https://opensource.org/license/mit

Feeds your SEO plugin with values from YOOtheme Pro layouts and dynamic templates, and adds typed structured data from the builder.

== Description ==

**This plugin requires the YOOtheme Pro theme** (a commercial theme by YOOtheme GmbH, sold separately). Without YOOtheme Pro as the active theme it does nothing, and a notice on the Plugins screen says so.

**It does not replace your SEO plugin.** In YOOtheme Pro, one template can render hundreds of posts from custom fields. Your SEO plugin does not see that mapping, so it falls back to automatic titles, descriptions and images. SEO Bridge adds two invisible elements to the YOOtheme Pro builder that hand those values over:

* **SEO element:** title, description and social image, typed or mapped to dynamic content. Put it in a template and every post it renders gets its own values.
* **Schema element:** structured data for an event, a product, a local business or a video, mapped to your fields. It joins the graph your SEO plugin already prints instead of adding a second one. With a required field empty, it prints nothing.

Works with Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework (5.0 or later). Without an SEO plugin, it prints the tags itself. When it finds another SEO plugin, such as Slim SEO, SmartCrawl or Squirrly, it prints no head tags, so nothing is duplicated; the Schema element still works.

* **What you typed wins.** A title, description or image set by hand on a post in your SEO plugin is always kept.
* **No duplicate breadcrumbs.** When your SEO plugin already describes the breadcrumbs, the theme's own breadcrumb schema steps aside. The visible trail stays.
* **Structured data off switch** for a single page or template.
* **See what feeds what:** *Tools → SEO Bridge* lists every template and page that holds an element, and the post editor names the one that feeds that post.

Requires YOOtheme Pro 5.0.60 or newer (older versions have known security flaws). Also available for Joomla.

YOOtheme and YOOtheme Pro are trademarks of YOOtheme GmbH. This plugin is not affiliated with or endorsed by YOOtheme GmbH or by the SEO plugins named here; it only uses their public extension points and ships none of their code.

Source code, issue tracker and Joomla package: https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro

= Privacy =

The plugin sets no cookies, collects no data and stores nothing of its own: the elements live in your YOOtheme Pro layouts.

== External services ==

The plugin itself never connects to an external service. One feature writes addresses of video sites into your page's structured data, for search engines to read:

* **Schema element, type Video, only when you enter a YouTube or Vimeo link.** The structured data then holds the player address (`www.youtube.com` or `player.vimeo.com`) and, for YouTube, the thumbnail address (`i.ytimg.com`). Neither your site nor your visitors' browsers load them because of this plugin, and no data is sent.
* YouTube: [terms](https://www.youtube.com/t/terms), [privacy policy](https://policies.google.com/privacy). Vimeo: [terms](https://vimeo.com/terms), [privacy policy](https://vimeo.com/privacy).

== Installation ==

1. Make sure YOOtheme Pro 5.0.60 or newer is the active theme.
2. Install and activate the plugin.
3. Open a template or a page in the YOOtheme Pro builder and add the **SEO** element (group *Yoolab*).
4. Type the values, or choose a source in *Advanced → Dynamic Content* and map each field with **Dynamic**.

== Frequently Asked Questions ==

= Does it work without YOOtheme Pro? =

No. The elements belong to the YOOtheme Pro builder.

= Do I still need an SEO plugin? =

For sitemaps, redirects and content analysis, yes. This plugin only supplies values for the page head and structured data.

= Which value is used when I also filled in the field in my SEO plugin? =

Yours. The element replaces only the automatic values.

= What happens if I delete the plugin? =

Your SEO plugin goes back to its automatic values. The elements stay in your layouts and work again if you reinstall the plugin.

= I installed an earlier version from GitHub. =

Versions up to 0.5.0 used the folder `seo-bridge-for-yootheme-pro`, so WordPress lists both copies. Activate the new one, then deactivate and delete the older one. While both are active the new one waits, so no tag is printed twice.

== Changelog ==

= 0.8.1 =
* This version needs WordPress 7.2 or newer. A site below it keeps the version it has and gets no more updates of this plugin until WordPress is updated.
* Fixed: the select fields of the Schema element have a name for a screen reader in YOOtheme's editor.

= 0.8.0 =
* This version needs PHP 8.4 and WordPress 6.7 or newer.
* Changed: a fault in the plugin never takes a page down. The page keeps what your SEO plugin prints, and the dashboard says so.
* Changed: the author is Yoolab (https://yoolab.dev).

= 0.7.1 =
* Security: the "not found" answer at the address of a private, draft, pending or scheduled page no longer holds the values of its SEO and Schema elements.
* Security: an SEO or Schema element inside a disabled section, or one hidden by a display condition, no longer puts its values in the page source. Purge the page cache after updating, and move elements you still need to a visible section.
* Fixed: an SEO or Schema element bound to the parent section's content printed nothing.
* Fixed: a Schema element repeated with the same values is printed once.

= 0.7.0 =
* Added: a notice on the Plugins and Themes screens when YOOtheme Pro is not the active theme.
* Changed: every PHP file that runs code refuses direct access.

= 0.6.1 =
* Security: a password-protected page with its own builder layout no longer prints the elements' values before the password is accepted. Purge the page cache after updating.

= 0.6.0 =
* Changed: the plugin is now called Yoolab SEO Bridge for YOOtheme Pro, with a new folder name.

The full history is in CHANGELOG.md: https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro/blob/main/CHANGELOG.md
