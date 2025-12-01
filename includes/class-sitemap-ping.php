<?php
if (!defined('ABSPATH')) exit;

/**
 * Ping class for Jd Secure Sitemap
 * Notifies Google and Bing when new content is published and logs status.
 */
class Jd_Sitemap_Ping {
    public function init() {
        // When a post or page gets published
        add_action('publish_post', [$this, 'ping_search_engines']);
        add_action('publish_page', [$this, 'ping_search_engines']);

        // Updates to already-published posts/pages
        add_action('save_post', function($post_id, $post, $update) {
            if ($update && $post && $post->post_status === 'publish' && in_array($post->post_type, ['post', 'page'], true)) {
                $this->ping_search_engines();
            }
        }, 10, 3);

        // Optional: ping when settings change (toggling sitemap contents)
        add_action('update_option_jd_sitemap_settings', [$this, 'ping_search_engines'], 10, 2);
    }

    public function ping_search_engines() {
        $sitemap_url = home_url('/sitemap.xml');

        $engines = [
            'Google' => 'https://www.google.com/ping?sitemap=' . urlencode($sitemap_url),
            'Bing'   => 'https://www.bing.com/ping?sitemap=' . urlencode($sitemap_url),
        ];

        foreach ($engines as $name => $url) {
            $response = wp_remote_get($url, ['timeout' => 7]);
            $now = current_time('mysql');

            if (is_wp_error($response)) {
                update_option("jd_sitemap_ping_{$name}_status", 'error');
                update_option("jd_sitemap_ping_{$name}_message", $response->get_error_message());
                update_option("jd_sitemap_ping_{$name}_last_attempt", $now);
            } else {
                $code = wp_remote_retrieve_response_code($response);
                if ($code >= 200 && $code < 300) {
                    update_option("jd_sitemap_ping_{$name}_status", 'success');
                    update_option("jd_sitemap_ping_{$name}_message", 'OK');
                    update_option("jd_sitemap_ping_{$name}_last_success", $now);
                } else {
                    update_option("jd_sitemap_ping_{$name}_status", 'error');
                    update_option("jd_sitemap_ping_{$name}_message", 'HTTP ' . $code);
                    update_option("jd_sitemap_ping_{$name}_last_attempt", $now);
                }
            }
        }
    }
}
