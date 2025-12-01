<?php
if (!defined('ABSPATH')) exit;

/**
 * Loader class for Jd Secure Sitemap
 * Orchestrates generator, renderer, and ping services.
 */
class Jd_Sitemap_Loader {
    public function init() {
        require_once plugin_dir_path(__FILE__) . 'class-sitemap-generator.php';
        require_once plugin_dir_path(__FILE__) . 'class-sitemap-renderer.php';
        require_once plugin_dir_path(__FILE__) . 'class-sitemap-ping.php';

        $generator = new Jd_Sitemap_Generator();
        $renderer  = new Jd_Sitemap_Renderer($generator);
        $ping      = new Jd_Sitemap_Ping();

        add_action('init', [$renderer, 'add_rewrite_rule']);
        add_action('template_redirect', [$renderer, 'render']);
        $ping->init();
    }
}
