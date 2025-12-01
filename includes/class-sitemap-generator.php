<?php
if (!defined('ABSPATH')) exit;

/**
 * Generator class for Jd Secure Sitemap
 */
class Jd_Sitemap_Generator {
    public function get_urls() {
        global $wpdb;
        $posts = $wpdb->get_results("
            SELECT ID, post_modified
            FROM $wpdb->posts
            WHERE post_status='publish' AND post_type IN ('post','page')
        ");

        $urls = [];
        foreach ($posts as $post) {
            $urls[] = [
                'loc'        => esc_url(get_permalink($post->ID)),
                'lastmod'    => date('c', strtotime($post->post_modified)),
                'priority'   => 0.8,
                'changefreq' => 'weekly',
            ];
        }

        // Allow developers to filter/extend sitemap URLs
        return apply_filters('jd_sitemap_urls', $urls);
    }
}
