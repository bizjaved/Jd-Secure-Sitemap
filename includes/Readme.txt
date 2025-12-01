=== Jd Secure Sitemap ===
Contributors: javedahsan
Donate link: https://www.paypal.me/javedahsan
Tags: sitemap, seo, xml, indexing, google, bing
Requires at least: 5.6
Tested up to: 6.5
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gold-standard, lightweight, secure sitemap.xml generator for WordPress.
Contact: Javed Ahsan (bizjaved@gmail.com)
Plugin URI: https://gobliss.asia/innovation-lab

== Description ==
Jd Secure Sitemap generates a dynamic, standards-compliant sitemap.xml that helps Google and Bing discover and index your content quickly.

- Dynamic XML output at /sitemap.xml
- Secure architecture: no direct file writes, escaped output
- Automatic pinging to Google and Bing on publish
- Admin settings page with contact info and donation link

Support/Donations: https://www.paypal.me/javedahsan
Author: Javed Ahsan (mailto:bizjaved@gmail.com)

== Installation ==
1. Upload the plugin folder `jd-secure-sitemap` to `/wp-content/plugins/`.
2. Activate the plugin in WordPress → Plugins.
3. Visit Settings → Permalinks and click Save to flush rewrite rules.
4. Open https://yourdomain.com/sitemap.xml to verify the XML output.
5. Submit the sitemap URL to Google Search Console and Bing Webmaster Tools.

== Frequently Asked Questions ==

= Where is the sitemap located? =
At `/sitemap.xml` on your site root (e.g., https://example.com/sitemap.xml).

= Does it write files to the server? =
No. It renders the sitemap dynamically, improving security and freshness.

= What post types are included? =
By default, `post` and `page`. Developers can use the `jd_sitemap_urls` filter to add more.

= Does it notify search engines automatically? =
Yes. The plugin pings Google and Bing when posts/pages are published.

= How do I add custom URLs? =
Hook into `jd_sitemap_urls` and append your own entries:
add_filter('jd_sitemap_urls', 
    function($urls){ $urls[] = [
     'loc' => home_url('/custom-url/'), 
     'lastmod' => gmdate('c'), 
     'changefreq' => 'monthly', 
     'priority' => 0.5, ]; return $urls; });


== Screenshots ==
1. Sitemap output (XML) at /sitemap.xml
2. Admin settings page with contact info and donation link

== Changelog ==
= 1.0 =
- Initial release: dynamic sitemap, secure architecture, Google/Bing pinging, admin settings page.

== Upgrade Notice ==
1.0 – Stable initial release. Future versions will add caching, custom post type settings, and health checks.

== Credits ==
Crafted by Javed Ahsan. Built for the Innovation Lab: https://gobliss.asia/innovation-lab

