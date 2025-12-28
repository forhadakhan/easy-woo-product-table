<?php
namespace EasyWooProductTable\Admin;

use EasyWooProductTable\Database\TableRepository;

/**
 * Duplicate Handler Class.
 *
 * Handles the duplication (cloning) of existing product tables.
 *
 * @package EasyWooProductTable\Admin
 * @since 1.0.0
 */
class DuplicateHandler
{
    /**
     * Initialize the class.
     *
     * Hooks into the admin-post action for duplicating tables.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('admin_post_ewpt_duplicate_table', [$this, 'handle_request']);
    }

    /**
     * Process the duplication request.
     *
     * Verifies permissions, fetches the original table data, modifies the name,
     * creates a new record, and redirects back to the list.
     *
     * @since 1.0.0
     * @return void
     */
    public function handle_request()
    {
        // 1. Permission Check
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'easy-woo-product-table'));
        }

        // 2. Get ID and Verify Nonce
        $table_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        // This function automatically calls wp_die if the nonce is invalid
        check_admin_referer('ewpt_duplicate_table_' . $table_id);

        if ($table_id <= 0) {
            wp_die(esc_html__('Invalid table ID.', 'easy-woo-product-table'));
        }

        // 3. Fetch Original Data
        $repo = new TableRepository();
        $original = $repo->get_table($table_id);

        if (!$original) {
            wp_die(esc_html__('Table not found.', 'easy-woo-product-table'));
        }

        // 4. Prepare New Data (Split Title and Settings)
        $new_name = $original['name'] . ' ' . __('(Copy)', 'easy-woo-product-table');

        // Use the original array as the base for settings
        $new_settings = $original;

        // Clean up fields that shouldn't be in the 'settings' meta array
        unset($new_settings['ID']);  // New ID will be auto-generated
        unset($new_settings['name']);  // Name is passed separately as title
        unset($new_settings['date_created']);  // Will be set to NOW()
        unset($new_settings['date_modified']);  // Reset modification date

        // 5. Insert New Table
        // Signature: save_table( int $id, string $title, array $settings )
        $repo->save_table(0, $new_name, $new_settings);

        // 6. Redirect back to list
        wp_safe_redirect(admin_url('admin.php?page=ewpt-product-tables&message=duplicated'));
        exit;
    }
}
