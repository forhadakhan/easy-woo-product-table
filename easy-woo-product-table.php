<?php

/**
 * Easy Product Table for WooCommerce
 *
 * @package           EasyWooProductTable
 * @author            Forhad Khan
 * @copyright         2025 Forhad Khan
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Easy Product Table for WooCommerce
 * Description:       A WordPress plugin that allows a store administrator to create, save, and manage multiple WooCommerce Product tables.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Forhad Khan
 * Text Domain:       easy-woo-product-table
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Requires Plugins:  woocommerce
 */
if (!defined('ABSPATH')) {
    exit;  // Exit if accessed directly.
}

// 1. Define Constants
define('EWPT_VERSION', '1.0.0');
define('EWPT_PATH', plugin_dir_path(__FILE__));
define('EWPT_URL', plugin_dir_url(__FILE__));

// 2. Native Autoloader (Replaces Composer)
// This ensures classes in 'app/' are found automatically based on Namespace.
spl_autoload_register(function ($class) {
    $prefix = 'EasyWooProductTable\\';
    $base_dir = EWPT_PATH . 'app/';

    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append
    // with .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});

// 3. Activation Hook
// We check if the class exists before registering to avoid fatal errors if files are missing.
register_activation_hook(__FILE__, function () {
    if (class_exists('\EasyWooProductTable\Core\Activator')) {
        \EasyWooProductTable\Core\Activator::activate();
    }
});

// 4. Initialize Plugin
add_action('plugins_loaded', 'ewpt_init_plugin');

/**
 * Main initialization function.
 * * Checks for WooCommerce dependency and initializes the core class.
 *
 * @since 1.0.0
 * @return void
 */
function ewpt_init_plugin()
{
    // Dependency Check: Ensure WooCommerce is active
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'ewpt_woocommerce_missing_notice');
        return;
    }

    // Initialize Core
    if (class_exists('\EasyWooProductTable\Core\Plugin')) {
        new \EasyWooProductTable\Core\Plugin();
    }
}

/**
 * Admin notice if WooCommerce is missing.
 *
 * @since 1.0.0
 * @return void
 */
function ewpt_woocommerce_missing_notice()
{
    ?>
    <div class="notice notice-error">
        <p><?php esc_html_e('EasyWoo Product Table requires WooCommerce to be installed and active.', 'easy-woo-product-table'); ?></p>
    </div>
    <?php
}
