<?php
/**
 * Plugin Name: Jd Secure Sitemap
 * Description: Gold-standard, lightweight, secure sitemap.xml generator for WordPress. 
 *              Contact: Javed Ahsan (bizjaved@gmail.com) 
 *              Support/Donations: https://www.paypal.me/javedahsan
 * Version: 1.0
 * Author: Javed Ahsan
 * Author URI: mailto:bizjaved@gmail.com
 * Plugin URI: https://gobliss.asia/innovation-lab
 */

if (!defined('ABSPATH')) exit;

/**
 * Loader Class
 */
class Jd_Sitemap_Loader {
    public function init() {
        $generator = new Jd_Sitemap_Generator();
        $renderer  = new Jd_Sitemap_Renderer($generator);
        $ping      = new Jd_Sitemap_Ping();

        add_action('init', [$renderer, 'add_rewrite_rule']);
        add_action('template_redirect', [$renderer, 'render']);
        $ping->init();
    }
}

/**
 * Generator Class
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
                'loc'       => esc_url(get_permalink($post->ID)),
                'lastmod'   => date('c', strtotime($post->post_modified)),
                'priority'  => 0.8,
                'changefreq'=> 'weekly',
            ];
        }

        return apply_filters('jd_sitemap_urls', $urls);
    }
}

/**
 * Renderer Class
 */
class Jd_Sitemap_Renderer {
    private $generator;

    public function __construct($generator) {
        $this->generator = $generator;
    }

    public function add_rewrite_rule() {
        add_rewrite_rule('^sitemap\.xml$', 'index.php?sitemap=1', 'top');
        add_rewrite_tag('%sitemap%', '([0-9]+)');
    }

    public function render() {
        if (get_query_var('sitemap')) {
            header('Content-Type: application/xml; charset=UTF-8');

            $urls = $this->generator->get_urls();

            echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

            foreach ($urls as $url) {
                echo "  <url>\n";
                echo "    <loc>{$url['loc']}</loc>\n";
                echo "    <lastmod>{$url['lastmod']}</lastmod>\n";
                echo "    <changefreq>{$url['changefreq']}</changefreq>\n";
                echo "    <priority>{$url['priority']}</priority>\n";
                echo "  </url>\n";
            }

            echo '</urlset>';
            exit;
        }
    }
}

/**
 * Ping Class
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
            wp_remote_get($url, ['timeout' => 5]);
        }
    }
}

/**
 * Admin Settings Page
 */
function jd_secure_sitemap_admin_menu() {
    add_options_page(
        'Jd Secure Sitemap',
        'Jd Secure Sitemap',
        'manage_options',
        'jd-secure-sitemap',
        'jd_secure_sitemap_settings_page'
    );
}
add_action('admin_menu', 'jd_secure_sitemap_admin_menu');

function jd_secure_sitemap_settings_page() {
    ?>
    <div class="wrap">
        <h1>Jd Secure Sitemap</h1>
        <p><strong>Author:</strong> Javed Ahsan</p>
        <p><strong>Email:</strong> <a href="mailto:bizjaved@gmail.com">bizjaved@gmail.com</a></p>
        <p><strong>Support/Donations:</strong> 
            <a href="https://www.paypal.me/javedahsan" target="_blank">Donate via PayPal</a>
        </p>
        <hr>
        <p>This plugin generates a secure, lightweight sitemap.xml for WordPress. 
           Submit <code><?php echo esc_url(home_url('/sitemap.xml')); ?></code> 
           to Google Search Console and Bing Webmaster Tools.</p>
    </div>
    <?php
}

/**
 * Initialize Plugin
 */
function jd_secure_sitemap_init() {
    $loader = new Jd_Sitemap_Loader();
    $loader->init();
}
add_action('plugins_loaded', 'jd_secure_sitemap_init');
