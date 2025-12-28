<?php
namespace EasyWooProductTable\Admin;

use EasyWooProductTable\Database\TableRepository;

/**
 * Save Handler Class.
 *
 * Handles form submissions for saving and deleting product tables
 * via admin-post.php actions.
 *
 * @package EasyWooProductTable\Admin
 * @since 1.0.0
 */
class SaveHandler
{
    /**
     * Initialize the class.
     *
     * Hooks into admin-post actions to handle form submissions.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        // Handle Save Action
        add_action('admin_post_ewpt_save_table', [$this, 'handle_save']);

        // Handle Delete Action
        add_action('admin_post_ewpt_delete_table', [$this, 'handle_delete']);
    }

    /**
     * Handle Table Save Request.
     *
     * Verifies security, sanitizes inputs, and delegates saving to the repository.
     *
     * @since 1.0.0
     * @return void
     */
    public function handle_save()
    {
        // 1. Security Check
        $nonce = isset($_POST['ewpt_nonce']) ? sanitize_text_field(wp_unslash($_POST['ewpt_nonce'])) : '';

        if (!wp_verify_nonce($nonce, 'ewpt_save_table')) {
            wp_die(esc_html__('Security check failed', 'easy-woo-product-table'));
        }

        // 2. Permission Check
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized user', 'easy-woo-product-table'));
        }

        // 3. Sanitize Inputs
        $table_id = isset($_POST['table_id']) ? intval($_POST['table_id']) : 0;

        // Prepare settings array
        $clean_settings = [];

        if (isset($_POST['settings'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitization is done recursively below.
            $raw_settings = (array) wp_unslash($_POST['settings']);

            // Recursively sanitize all settings
            $clean_settings = $this->recursive_sanitize($raw_settings);
        }

        // Extract Name safely from the already sanitized array
        $table_name = isset($clean_settings['name']) ? $clean_settings['name'] : __('Untitled Table', 'easy-woo-product-table');

        // 4. Save via Repository
        $repo = new TableRepository();
        $result_id = $repo->save_table($table_id, $table_name, $clean_settings);

        if (is_wp_error($result_id)) {
            wp_die(esc_html($result_id->get_error_message()));
        }

        // 5. Redirect Logic
        $redirect_args = [
            'page' => 'ewpt-add-table',
            'message' => 'saved',
            'id' => $result_id,
        ];

        // If "Save & Add New" was clicked
        if (isset($_POST['ewpt_save_and_new'])) {
            $redirect_args['message'] = 'saved_new';
            unset($redirect_args['id']);  // Remove ID to load blank form
        }

        wp_safe_redirect(add_query_arg($redirect_args, admin_url('admin.php')));
        exit;
    }

    /**
     * Handle Table Delete Request.
     *
     * Verifies security and permanently deletes the table post.
     *
     * @since 1.0.0
     * @return void
     */
    public function handle_delete()
    {
        // 1. Get ID
        $table_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        // 2. Security Check (Nonce depends on ID)
        $nonce = isset($_REQUEST['_wpnonce']) ? sanitize_text_field(wp_unslash($_REQUEST['_wpnonce'])) : '';

        if (!wp_verify_nonce($nonce, 'ewpt_delete_table_' . $table_id)) {
            wp_die(esc_html__('Security check failed', 'easy-woo-product-table'));
        }

        // 3. Permission Check
        if (!current_user_can('delete_post', $table_id)) {
            wp_die(esc_html__('Unauthorized user', 'easy-woo-product-table'));
        }

        // 4. Delete the Post (Force delete to skip Trash)
        wp_delete_post($table_id, true);

        // 5. Redirect to List
        wp_safe_redirect(add_query_arg([
            'page' => 'ewpt-product-tables',
            'message' => 'deleted',
        ], admin_url('admin.php')));
        exit;
    }

    /**
     * Recursively sanitize an array of settings.
     *
     * @since 1.0.0
     * @param array $data Raw data.
     * @return array Sanitized data.
     */
    private function recursive_sanitize($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->recursive_sanitize($value);
            }
            return $data;
        }
        return sanitize_text_field($data);
    }
}
