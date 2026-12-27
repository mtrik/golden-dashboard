<?php
/**
 * Plugin Name: Golden Dashboard
 * Plugin URI: https://github.com/mtrik/golden-dashboard
 * Description: Wallet, top-up, withdrawal and gold wallet management for WooCommerce, with Elementor widgets, cashback and security tools.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Seyedhossein Razavinasab & Simin Yousefi
 * Author URI: https://github.com/mtrik
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: golden-dashboard
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

if (!defined('GOLDASH_VERSION')) {
    define('GOLDASH_VERSION', '1.0.0');
}

if (!defined('GOLDASH_FILE')) {
    define('GOLDASH_FILE', __FILE__);
}

if (!defined('GOLDASH_PATH')) {
    define('GOLDASH_PATH', plugin_dir_path(__FILE__));
}

if (!defined('GOLDASH_URL')) {
    define('GOLDASH_URL', plugin_dir_url(__FILE__));
}

if (!defined('GOLDASH_ADMIN_PATH')) {
    define('GOLDASH_ADMIN_PATH', GOLDASH_PATH . 'admin/');
}

if (!defined('GOLDASH_ADMIN_URL')) {
    define('GOLDASH_ADMIN_URL', GOLDASH_URL . 'admin/');
}

add_action('before_woocommerce_init', function () {
    if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', GOLDASH_FILE, true);
    }
});

require_once GOLDASH_PATH . 'includes/class-loader.php';

new Goldash_Loader();