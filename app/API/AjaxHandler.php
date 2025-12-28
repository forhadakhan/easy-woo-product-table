<?php
namespace EasyWooProductTable\API;

use EasyWooProductTable\Database\TableRepository;
use EasyWooProductTable\Frontend\QueryBuilder;
use EasyWooProductTable\Frontend\TableRenderer;

/**
 * Frontend AJAX Handler.
 *
 * Handles AJAX requests for the frontend table view, including:
 * 1. Pagination and Filtering (refreshing table content).
 * 2. Bulk Add to Cart functionality.
 *
 * @package EasyWooProductTable\API
 * @since 1.0.0
 */
class AjaxHandler
{
    /**
     * Initialize the class.
     *
     * Hooks into WordPress AJAX actions for both logged-in and guest users.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        // Table Rendering (Pagination/Filter)
        add_action('wp_ajax_ewpt_load_table_data', [$this, 'load_table_data']);
        add_action('wp_ajax_nopriv_ewpt_load_table_data', [$this, 'load_table_data']);

        // Bulk Add to Cart
        add_action('wp_ajax_ewpt_bulk_add_to_cart', [$this, 'bulk_add_to_cart']);
        add_action('wp_ajax_nopriv_ewpt_bulk_add_to_cart', [$this, 'bulk_add_to_cart']);
    }

    /**
     * Handle Table Data Load (Pagination & Filtering).
     *
     * @since 1.0.0
     * @return void
     */
    public function load_table_data()
    {
        // 1. Verify Nonce
        check_ajax_referer('ewpt_admin_nonce', 'security');

        // 2. Get Table Configuration
        $table_id = isset($_POST['table_id']) ? intval(wp_unslash($_POST['table_id'])) : 0;

        $repo = new TableRepository();
        $table = $repo->get_table($table_id);

        // Basic validation
        if (!$table || empty($table['name'])) {
            wp_send_json_error(esc_html__('Table not found', 'easy-woo-product-table'));
        }

        // Inject ID (needed for renderer data attributes)
        $table['ID'] = $table_id;

        // 3. Map AJAX Params to Global inputs for QueryBuilder
        // The QueryBuilder relies on $_GET and get_query_var. We simulate that environment here.
        if (isset($_POST['ewpt_search'])) {
            $_GET['ewpt_search'] = sanitize_text_field(wp_unslash($_POST['ewpt_search']));
        }

        if (isset($_POST['ewpt_cat'])) {
            $_GET['ewpt_cat'] = intval(wp_unslash($_POST['ewpt_cat']));
        }

        if (isset($_POST['paged'])) {
            $paged = intval(wp_unslash($_POST['paged']));
            set_query_var('paged', $paged);
            $_GET['paged'] = $paged;  // Safety for QB logic
        }

        // 4. Build Query
        $builder = new QueryBuilder();
        $query = $builder->get_query($table);

        // 5. Render Inner Content
        ob_start();
        $renderer = new TableRenderer();
        $renderer->render_inner($table, $query);
        $html = ob_get_clean();

        wp_send_json_success(['html' => $html]);
    }

    /**
     * Handle Bulk Add to Cart.
     *
     * @since 1.0.0
     * @return void
     */
    public function bulk_add_to_cart()
    {
        check_ajax_referer('ewpt_admin_nonce', 'security');

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Items are cast to integers in the loop below.
        $items = isset($_POST['items']) ? (array) wp_unslash($_POST['items']) : [];

        if (empty($items)) {
            wp_send_json_error(esc_html__('No items selected.', 'easy-woo-product-table'));
        }

        $count = 0;
        $failed = 0;

        foreach ($items as $item) {
            // CASTING to int acts as sanitization here
            $product_id = isset($item['id']) ? intval($item['id']) : 0;
            $qty = isset($item['qty']) ? intval($item['qty']) : 1;

            if ($qty < 1) {
                $qty = 1;
            }

            // WooCommerce Add to Cart
            // Returns bool (true) on success or a validation error (string/false)
            if (function_exists('WC') && WC()->cart) {
                $added = WC()->cart->add_to_cart($product_id, $qty);

                if ($added) {
                    $count++;
                } else {
                    $failed++;
                }
            } else {
                $failed++;
            }
        }

        if ($count > 0) {
            // Dynamic Message construction
            if ($failed > 0) {
                /* translators: 1: Number of items added, 2: Number of items failed */
                $message = sprintf(esc_html__('%1$d items added to cart. %2$d item(s) failed (check stock/requirements).', 'easy-woo-product-table'), $count, $failed);
            } else {
                /* translators: %d: Number of items added */
                $message = sprintf(esc_html__('%d items added to cart.', 'easy-woo-product-table'), $count);
            }

            wp_send_json_success([
                'message' => $message,
                'count' => $count,
            ]);
        } else {
            wp_send_json_error(esc_html__('Could not add items to cart. They may be out of stock.', 'easy-woo-product-table'));
        }
    }
}
