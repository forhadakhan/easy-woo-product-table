<?php
namespace EasyWooProductTable\Admin;

/**
 * Admin Menu Handler.
 *
 * Registers the dashboard menus and enqueues necessary assets (CSS/JS)
 * for the plugin's admin interface.
 *
 * @package EasyWooProductTable\Admin
 * @since 1.0.0
 */
class AdminMenu
{
    /**
     * Initialize the class.
     *
     * Hooks into WordPress admin menu and enqueue actions.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_menus']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /**
     * Register Admin Menus.
     *
     * Adds the top-level 'Product Tables' menu and its submenus.
     * Uses 'manage_options' capability to restrict access to admins.
     *
     * @since 1.0.0
     * @return void
     */
    public function register_menus()
    {
        // 1. Top Level Menu "Product Tables"
        add_menu_page(
            __('Product Tables', 'easy-woo-product-table'),
            __('Product Tables', 'easy-woo-product-table'),
            'manage_options',
            'ewpt-product-tables',
            [$this, 'render_list_page'],
            'dashicons-editor-table',
            58
        );

        // 2. Submenu "All Tables" (Points to the same slug as parent for UX)
        add_submenu_page(
            'ewpt-product-tables',
            __('All Tables', 'easy-woo-product-table'),
            __('All Tables', 'easy-woo-product-table'),
            'manage_options',
            'ewpt-product-tables',
            [$this, 'render_list_page']
        );

        // 3. Submenu "Add New"
        add_submenu_page(
            'ewpt-product-tables',
            __('Add New Table', 'easy-woo-product-table'),
            __('Add New', 'easy-woo-product-table'),
            'manage_options',
            'ewpt-add-table',
            [$this, 'render_edit_page']
        );
    }

    /**
     * Enqueue Admin Assets.
     *
     * Loads CSS and JS only on plugin-specific pages to avoid conflicts.
     *
     * @since 1.0.0
     * @param string $hook The current admin page hook.
     * @return void
     */
    public function enqueue_assets($hook)
    {
        // Only load on our plugin pages (slugs start with 'ewpt-' or contain 'product-table')
        if (strpos($hook, 'ewpt-') === false && strpos($hook, 'product-table') === false) {
            return;
        }

        // 1. Enqueue jQuery UI Sortable (Core WP Library)
        wp_enqueue_script('jquery-ui-sortable');

        // 2. Enqueue Select2
        // We leverage WooCommerce's bundled Select2 to minimize bloat/conflicts.
        if (class_exists('WooCommerce') && function_exists('WC')) {
            $wc_url = WC()->plugin_url();
            wp_enqueue_style('select2', $wc_url . '/assets/css/select2.css', [], '4.0.3');
            // FIX: Added 'true' as the 5th argument to load in footer
            wp_enqueue_script('select2', $wc_url . '/assets/js/select2/select2.full.min.js', ['jquery'], '4.0.3', true);
        }

        // 3. Plugin Admin CSS & JS
        wp_enqueue_style('ewpt-admin-css', EWPT_URL . 'assets/css/admin.css', ['select2'], EWPT_VERSION);
        // This was already correct, but good to double check
        wp_enqueue_script('ewpt-admin-js', EWPT_URL . 'assets/js/admin.js', ['jquery', 'jquery-ui-sortable', 'select2'], EWPT_VERSION, true);

        // 4. Localize Script (Pass Data to JS)
        wp_localize_script('ewpt-admin-js', 'ewpt_vars', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ewpt_admin_nonce'),
        ]);
    }

    /**
     * Render the List View.
     *
     * Includes the template file for listing tables.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_list_page()
    {
        require_once EWPT_PATH . 'templates/admin/list-tables.php';
    }

    /**
     * Render the Edit/Add View.
     *
     * Includes the template file for editing or creating a table.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_edit_page()
    {
        require_once EWPT_PATH . 'templates/admin/edit-table.php';
    }
}
