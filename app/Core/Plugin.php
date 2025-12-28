<?php
namespace EasyWooProductTable\Core;

/**
 * Main Plugin Class.
 *
 * Bootstraps the application by initializing all necessary components
 * based on the current context (Admin vs Frontend).
 *
 * @package EasyWooProductTable\Core
 * @since 1.0.0
 */
class Plugin
{
    /**
     * Initialize the plugin.
     *
     * Fires up the Core, Admin, and Public modules.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->init_core();
        $this->init_admin();
        $this->init_public();
    }

    /**
     * Initialize Core components.
     *
     * Registers components required globally (Database, Post Types, API).
     *
     * @since 1.0.0
     * @return void
     */
    private function init_core()
    {
        // Register Custom Post Types (The class constructor handles the 'init' hook)
        new \EasyWooProductTable\Core\PostTypes();

        // Initialize AJAX API (Required on both frontend and backend)
        new \EasyWooProductTable\API\AjaxHandler();

        // Initialize Product Search (Used in both admin and frontend)
        new \EasyWooProductTable\Admin\ProductSearch();
    }

    /**
     * Initialize Admin components.
     *
     * Loads classes specific to the WordPress Dashboard.
     *
     * @since 1.0.0
     * @return void
     */
    private function init_admin()
    {
        // Handlers for Form Submissions (Save & Duplicate)
        // We load these globally to catch 'admin_post_' hooks reliable.
        new \EasyWooProductTable\Admin\SaveHandler();
        new \EasyWooProductTable\Admin\DuplicateHandler();

        // UI Components (Menu, Pages, Assets)
        // Only strictly needed when visiting the admin area.
        if (is_admin()) {
            new \EasyWooProductTable\Admin\AdminMenu();
        }
    }

    /**
     * Initialize Public/Frontend components.
     *
     * Loads Shortcodes and View Renderers.
     *
     * @since 1.0.0
     * @return void
     */
    private function init_public()
    {
        // Register Shortcode (Must be available everywhere for previews/editors)
        new \EasyWooProductTable\Frontend\Shortcode();
    }
}
