<?php
if (!defined('ABSPATH')) exit;

/**
 * Generator class for Jd Secure Sitemap
 * Builds the URL list based on settings: posts, pages, CPTs, taxonomies, images, and special pages.
 */
class Jd_Sitemap_Generator {

    /**
     * Get all sitemap URLs according to settings.
     *
     * @return array[] Each item: [
     *   'loc' => string,
     *   'lastmod' => string(ISO 8601),
     *   'changefreq' => string,
     *   'priority' => float,
     *   'images' => string[] (optional)
     * ]
     */
    public function get_urls() {
        $defaults = jd_secure_sitemap_default_options();
        $options  = wp_parse_args(get_option('jd_sitemap_settings', []), $defaults);

        $urls = [];

        // Posts & Pages
        $post_types = [];
        if (!empty($options['posts'])) $post_types[] = 'post';
        if (!empty($options['pages'])) $post_types[] = 'page';

        // Custom post types
        if (!empty($options['cpts']) && is_array($options['cpts'])) {
            foreach ($options['cpts'] as $cpt) {
                if (post_type_exists($cpt)) {
                    $post_types[] = $cpt;
                }
            }
        }

        if (!empty($post_types)) {
            $posts = get_posts([
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'modified',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ]);

            foreach ($posts as $post_id) {
                $item = [
                    'loc'        => esc_url(get_permalink($post_id)),
                    'lastmod'    => get_post_modified_time('c', true, $post_id),
                    'changefreq' => 'weekly',
                    'priority'   => 0.8,
                ];

                // Featured image support
                if (!empty($options['images']) && has_post_thumbnail($post_id)) {
                    $img_id  = get_post_thumbnail_id($post_id);
                    $img_url = wp_get_attachment_url($img_id);
                    if ($img_url) {
                        $item['images'] = [ esc_url($img_url) ];
                    }
                }

                $urls[] = $item;
            }
        }

        // Categories
        if (!empty($options['categories'])) {
            $terms = get_terms([
                'taxonomy'   => ['category'],
                'hide_empty' => true,
            ]);
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $urls[] = [
                        'loc'        => esc_url(get_term_link($term)),
                        'lastmod'    => gmdate('c'),
                        'changefreq' => 'monthly',
                        'priority'   => 0.5,
                    ];
                }
            }
        }

        // Tags
        if (!empty($options['tags'])) {
            $terms = get_terms([
                'taxonomy'   => ['post_tag'],
                'hide_empty' => true,
            ]);
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $urls[] = [
                        'loc'        => esc_url(get_term_link($term)),
                        'lastmod'    => gmdate('c'),
                        'changefreq' => 'monthly',
                        'priority'   => 0.4,
                    ];
                }
            }
        }

        // Special pages

        // Contact page: slug 'contact' or page titled 'Contact'
        if (!empty($options['contact'])) {
            $contact = get_page_by_path('contact');
            if (!$contact) {
                $contact = get_page_by_title('Contact');
            }
            if ($contact && $contact instanceof WP_Post && $contact->post_status === 'publish') {
                $urls[] = [
                    'loc'        => esc_url(get_permalink($contact->ID)),
                    'lastmod'    => get_post_modified_time('c', true, $contact->ID),
                    'changefreq' => 'yearly',
                    'priority'   => 0.6,
                ];
            }
        }

        // Search page: include base search URL (no query terms)
        if (!empty($options['search'])) {
            $urls[] = [
                'loc'        => esc_url(add_query_arg('s', '', home_url('/'))),
                'lastmod'    => gmdate('c'),
                'changefreq' => 'weekly',
                'priority'   => 0.3,
            ];
        }

        // Privacy policy
        if (!empty($options['privacy'])) {
            $privacy_id = (int) get_option('wp_page_for_privacy_policy');
            if ($privacy_id) {
                $urls[] = [
                    'loc'        => esc_url(get_permalink($privacy_id)),
                    'lastmod'    => get_post_modified_time('c', true, $privacy_id),
                    'changefreq' => 'yearly',
                    'priority'   => 0.2,
                ];
            }
        }

        // Allow developers to add/modify URLs
        $urls = apply_filters('jd_sitemap_urls', $urls);

        return $urls;
    }
}
