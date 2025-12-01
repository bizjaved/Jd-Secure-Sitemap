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

// Load core classes
require_once plugin_dir_path(__FILE__) . 'includes/class-sitemap-loader.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-sitemap-generator.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-sitemap-renderer.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-sitemap-ping.php';

// Initialize plugin
function jd_secure_sitemap_init() {
    $loader = new Jd_Sitemap_Loader();
    $loader->init();
}
add_action('plugins_loaded', 'jd_secure_sitemap_init');

/**
 * Activation: add rewrite rule and flush.
 */
function jd_secure_sitemap_activate() {
    $generator = new Jd_Sitemap_Generator();
    $renderer  = new Jd_Sitemap_Renderer($generator);
    $renderer->add_rewrite_rule();
    flush_rewrite_rules();

    // Seed defaults once
    $defaults = jd_secure_sitemap_default_options();
    if (get_option('jd_sitemap_settings') === false) {
        add_option('jd_sitemap_settings', $defaults, '', false);
    }
}
register_activation_hook(__FILE__, 'jd_secure_sitemap_activate');

/**
 * Deactivation: flush rewrite rules.
 */
function jd_secure_sitemap_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'jd_secure_sitemap_deactivate');

/**
 * Default options builder (includes dynamic CPTs).
 */
function jd_secure_sitemap_default_options() {
    $public_cpts = get_post_types(['public' => true, 'show_ui' => true], 'names');
    unset($public_cpts['post'], $public_cpts['page'], $public_cpts['attachment']); // core handled separately

    return [
        'posts'      => true,
        'pages'      => true,
        'categories' => true,
        'tags'       => true,
        'images'     => true,
        'contact'    => true,
        'search'     => false,
        'privacy'    => true,
        'cpts'       => array_values($public_cpts),
    ];
}

/**
 * Admin Menu (top-level).
 */
function jd_secure_sitemap_admin_menu() {
    add_menu_page(
        'Jd Secure Sitemap',
        'Jd Sitemap',
        'manage_options',
        'jd-secure-sitemap',
        'jd_secure_sitemap_settings_page',
        'dashicons-networking',
        80
    );
}
add_action('admin_menu', 'jd_secure_sitemap_admin_menu');

/**
 * Settings page.
 */
function jd_secure_sitemap_settings_page() {
    $defaults = jd_secure_sitemap_default_options();
    $options  = wp_parse_args(get_option('jd_sitemap_settings', []), $defaults);

    $available_cpts = get_post_types(['public' => true, 'show_ui' => true], 'names');
    unset($available_cpts['post'], $available_cpts['page'], $available_cpts['attachment']);
    $available_cpts = array_values($available_cpts);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('jd_sitemap_save')) {
        $options['posts']      = !empty($_POST['posts']);
        $options['pages']      = !empty($_POST['pages']);
        $options['categories'] = !empty($_POST['categories']);
        $options['tags']       = !empty($_POST['tags']);
        $options['images']     = !empty($_POST['images']);
        $options['contact']    = !empty($_POST['contact']);
        $options['search']     = !empty($_POST['search']);
        $options['privacy']    = !empty($_POST['privacy']);

        $selected_cpts = isset($_POST['cpts']) && is_array($_POST['cpts']) ? array_map('sanitize_key', $_POST['cpts']) : [];
        $options['cpts'] = array_values(array_intersect($available_cpts, $selected_cpts));

        update_option('jd_sitemap_settings', $options);
        echo '<div class="updated"><p>Settings saved.</p></div>';
    }

    $engines = ['Google', 'Bing'];
    $ping_status = [];
    foreach ($engines as $e) {
        $ping_status[$e] = [
            'status'       => get_option("jd_sitemap_ping_{$e}_status"),
            'message'      => get_option("jd_sitemap_ping_{$e}_message"),
            'last_success' => get_option("jd_sitemap_ping_{$e}_last_success"),
            'last_attempt' => get_option("jd_sitemap_ping_{$e}_last_attempt"),
        ];
    }

    ?>
    <div class="wrap">
        <h1>Jd Secure Sitemap</h1>

        <form method="post">
            <?php wp_nonce_field('jd_sitemap_save'); ?>

            <h2 class="title">Content types</h2>
            <table class="form-table">
                <tr><th>Include Posts</th><td><input type="checkbox" name="posts" <?php checked($options['posts']); ?>></td></tr>
                <tr><th>Include Pages</th><td><input type="checkbox" name="pages" <?php checked($options['pages']); ?>></td></tr>
                <tr><th>Include Categories</th><td><input type="checkbox" name="categories" <?php checked($options['categories']); ?>></td></tr>
                <tr><th>Include Tags</th><td><input type="checkbox" name="tags" <?php checked($options['tags']); ?>></td></tr>
                <tr><th>Include Featured Images</th><td><input type="checkbox" name="images" <?php checked($options['images']); ?>></td></tr>
            </table>

            <h2 class="title">Custom post types</h2>
            <?php if (!empty($available_cpts)) : ?>
                <table class="form-table">
                    <?php foreach ($available_cpts as $cpt) : ?>
                        <tr>
                            <th><?php echo esc_html($cpt); ?></th>
                            <td>
                                <input type="checkbox" name="cpts[]" value="<?php echo esc_attr($cpt); ?>"
                                    <?php checked(in_array($cpt, $options['cpts'], true)); ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else : ?>
                <p>No public custom post types detected.</p>
            <?php endif; ?>

            <h2 class="title">Special pages</h2>
            <table class="form-table">
                <tr><th>Include Contact Page</th><td><input type="checkbox" name="contact" <?php checked($options['contact']); ?>></td></tr>
                <tr><th>Include Search Page</th><td><input type="checkbox" name="search" <?php checked($options['search']); ?>></td></tr>
                <tr><th>Include Privacy Policy</th><td><input type="checkbox" name="privacy" <?php checked($options['privacy']); ?>></td></tr>
            </table>

            <p><input type="submit" class="button button-primary" value="Save Settings"></p>
        </form>

        <hr>
        <h2>Sitemap URL</h2>
        <p><code><?php echo esc_url(home_url('/sitemap.xml')); ?></code></p>

        <h2>Ping status</h2>
        <table class="widefat striped" style="max-width:900px;">
            <thead>
                <tr>
                    <th>Engine</th>
                    <th>Status</th>
                    <th>Message</th>
                    <th>Last Success</th>
                    <th>Last Attempt</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($engines as $e):
                $st  = esc_html($ping_status[$e]['status'] ?: '—');
                $msg = esc_html($ping_status[$e]['message'] ?: '—');
                $succ= esc_html($ping_status[$e]['last_success'] ?: '—');
                $att = esc_html($ping_status[$e]['last_attempt'] ?: '—');
            ?>
                <tr>
                    <td><?php echo esc_html($e); ?></td>
                    <td><?php echo $st; ?></td>
                    <?php echo $att; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <hr>
        <h2>Support Jd Secure Sitemap</h2>
        <div style="display:flex; gap:20px; margin-top:20px; flex-wrap:wrap;">
            <!-- Donate Box -->
            <div style="flex:1; min-width:240px; padding:20px; background:#f9f9f9; border:1px solid #ddd; border-radius:8px; text-align:center;">
                <h3>Donate (PayPal)</h3>
                <p>Support development and maintenance.</p>
                <a href="https://www.paypal.me/javedahsan" target="_blank" class="button button-primary">Donate</a>
            </div>

            <!-- WordPress Review Box -->
            <div style="flex:1; min-width:240px; padding:20px; background:#f9f9f9; border:1px solid #ddd; border-radius:8px; text-align:center;">
                <h3>WordPress Review</h3>
                <p>Love this plugin? Leave a review.</p>
                <a href="https://wordpress.org/support/plugin/jd-secure-sitemap/reviews/" target="_blank" class="button">Write a review</a>
            </div>

            <!-- GitHub Review Box -->
            <div style="flex:1; min-width:240px; padding:20px; background:#f9f9f9; border:1px solid #ddd; border-radius:8px; text-align:center;">
                <h3>GitHub</h3>
                <p>Star and follow development.</p>
                <a href="https://github.com/javedahsan/jd-secure-sitemap" target="_blank" class="button">Star on GitHub</a>
            </div>
        </div>

        <hr>
        <p><strong>Author:</strong> Javed Ahsan (<a href="mailto:bizjaved@gmail.com">bizjaved@gmail.com</a>)</p>
        <p><strong>Plugin home:</strong> <a href="https://gobliss.asia/innovation-lab" target="_blank">Innovation Lab</a></p>
    </div>
    <?php
}
