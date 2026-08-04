=== Simple 301 Redirects ===
Contributors: jesperberg
Tags: redirect, 301, 302, seo, url redirect
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, free plugin by https://www.fulltextmedia.se/ for managing 301 and 302 redirects. Simple, fast, and completely free with no upsells.

== Description ==

Simple 301 Redirects is a lightweight WordPress plugin that lets you easily manage URL redirects. Unlike other redirect plugins, this one focuses on doing one thing well: redirecting URLs.

**Features:**

* Create 301 (permanent) and 302 (temporary) redirects
* Support for wildcard redirects (e.g., `/old-blog/*` → `/new-blog/*`)
* Simple hit counter to track redirect usage
* Enable/disable individual redirects without deleting them
* Search and filter through your redirects
* Import and export redirects via CSV
* Optional htaccess/mod_rewrite integration for faster redirects
* Bulk actions for managing multiple redirects
* Clean, intuitive admin interface

**Why Simple 301 Redirects?**

* **Lightweight** - Minimal resource usage, no bloat
* **Completely Free** - No premium version, no upsells, no ads
* **Open Source** - MIT licensed, community-driven
* **Simple** - Easy to use, no complex configuration needed
* **Fast** - Optimized for performance with caching and efficient queries

== Installation ==

1. Upload the `simple-301-redirects` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Tools → 301 Redirects to start adding redirects

== Frequently Asked Questions ==

= What's the difference between 301 and 302 redirects? =

A 301 redirect is permanent - it tells search engines that the old URL has permanently moved to a new location. Search engines will transfer the SEO value to the new URL.

A 302 redirect is temporary - it tells search engines that the redirect is temporary and they should keep the old URL indexed. Use this when you plan to bring the old URL back.

= Do redirects work with query strings? =

The plugin ignores query strings when matching URLs, but passes them through to the destination. For example, if you redirect `/old-page` to `/new-page`, a request to `/old-page?ref=newsletter` will redirect to `/new-page?ref=newsletter`.

= How do wildcard redirects work? =

Use an asterisk (*) in your source URL to match any characters. For example:
- `/old-blog/*` will match `/old-blog/post-1`, `/old-blog/post-2`, etc.
- Use `*` in the destination to pass the matched portion: `/old-blog/*` → `/new-blog/*`

= Should I enable htaccess mode? =

If you're using Apache with mod_rewrite, enabling htaccess mode will make redirects faster because they're handled by the server before PHP loads. However, PHP mode works on all servers and is perfectly adequate for most sites.

= Will this plugin slow down my site? =

No. The plugin is optimized for performance:
- Redirects are cached to minimize database queries
- On the frontend, only the redirect checking code runs
- Admin assets only load on the plugin's pages

= Can I import redirects from another plugin? =

Yes! Export your redirects from your old plugin as CSV, then import them using our Import feature. The CSV format is simple: source_url, destination_url, redirect_type, is_enabled.

== Screenshots ==

1. Main redirects list with search and bulk actions
2. Add/edit redirect form
3. Import/export page
4. Settings page

== Changelog ==

= 1.0.0 =
* Initial release
* 301 and 302 redirect support
* Wildcard redirects
* Hit counter
* Enable/disable toggle
* CSV import/export
* htaccess integration (optional)
* Search and bulk actions

== Upgrade Notice ==

= 1.0.0 =
Initial release of Simple 301 Redirects.
