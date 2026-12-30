# Security policy

Please report vulnerabilities **privately**, never in a public issue.

- Use this repository's private vulnerability reporting: the "Security" tab,
  then "Report a vulnerability".
- No GitHub account? Write to security@yoolab.dev.
- Include the affected version, the CMS (WordPress / Joomla), the SEO plugin and its version, the
  YOOtheme Pro version, and the steps to reproduce.

You will get an acknowledgement within 7 days. Fixes are released as patch versions and credited
unless you ask otherwise.

## Supported versions

Only the latest release gets security fixes. Update before you report, if you can.

## Scope notes

- **No storage.** The plugin writes no options, post meta, files or cookies. It reads the builder layout, the current request URL and whether the
  visitor may read the page.
- **One external request.** It asks GitHub for new versions of the plugin: WordPress twice a day at most, Joomla through
  its own updater. The downloaded file must match the checksum of the release.
- **Output.** The plugin prints into the page `<head>`, through the SEO plugin's filters, or into
  its own JSON-LD block:
  - text values go through tag stripping and entity decoding, so they hold no markup;
  - URLs must be absolute http(s). Quotes, angle brackets, backslashes and backticks reject a URL;
    spaces and non-ASCII characters are percent-encoded. The page URL built from the request is
    percent-encoded the same way;
  - the plugin's own JSON-LD blocks are encoded with `JSON_HEX_TAG | JSON_HEX_AMP`, so a value
    cannot close the `<script>` element even if it got past the checks above.
- **What the page hides stays out of the head.** On WordPress, the values of a private, draft, pending or scheduled
  page are printed only for people who may read it, those of a password-protected page only after the password, and
  an element in a disabled section, or one hidden by a display condition, prints nothing. A way around that is a
  vulnerability.
- **Who sets the values.** Only users who can edit YOOtheme layouts and templates. Dynamic
  content can bring in post or article data written by other users; it goes through the same
  checks.
- **Failures.** A Schema element that throws is skipped and logged as
  `event=seo_bridge.schema_error level=ERROR`. After any other fault the page keeps what the SEO plugin or the CMS made;
  values that the checks above hold back are never printed. The PHP error log names the fault.
