<?php
if (!defined('ABSPATH')) exit;

/**
 * Renderer class for Jd Secure Sitemap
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
