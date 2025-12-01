<?php
if (!defined('ABSPATH')) exit;

/**
 * Ping class for Jd Secure Sitemap
 * Notifies Google and Bing when new content is published
 */
class Jd_Sitemap_Ping {
    public function init() {
        add_action('publish_post', [$this, 'ping_search_engines']);
        add_action('publish_page', [$this, 'ping_search_engines']);
    }

    public function ping_search_engines() {
        $sitemap_url = home_url('/sitemap.xml');

        $engines = [
            'Google' => 'https://www.google.com/ping?sitemap=' . urlencode($sitemap_url),
            'Bing'   => 'https://www.bing.com/ping?sitemap=' . urlencode($sitemap_url),
        ];

        foreach ($engines as $name => $url) {
            $response = wp_remote_get($url, ['timeout' => 5]);

            // Optional: log success/failure
            if (!is_wp_error($response)) {
                update_option("jd_sitemap_ping_{$name}", current_time('mysql'));
            }
        }
    }
}
