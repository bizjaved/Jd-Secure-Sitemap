<?php
if (!defined('ABSPATH')) exit;

/**
 * Renderer class for Jd Secure Sitemap
 * Outputs the XML sitemap dynamically.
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

            // Check if any URL has images to decide namespace
            $has_images = false;
            foreach ($urls as $url) {
                if (!empty($url['images'])) {
                    $has_images = true;
                    break;
                }
            }

            echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"';
            if ($has_images) {
                echo ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"';
            }
            echo '>' . PHP_EOL;

            foreach ($urls as $url) {
                echo "  <url>\n";
                echo "    <loc>{$url['loc']}</loc>\n";
                echo "    <lastmod>{$url['lastmod']}</lastmod>\n";
                echo "    <changefreq>{$url['changefreq']}</changefreq>\n";
                echo "    <priority>{$url['priority']}</priority>\n";

                // Output images if present
                if (!empty($url['images'])) {
                    foreach ($url['images'] as $img) {
                        echo "    <image:image>\n";
                        echo "      <image:loc>{$img}</image:loc>\n";
                        echo "    </image:image>\n";
                    }
                }

                echo "  </url>\n";
            }

            echo '</urlset>';
            exit;
        }
    }
}
