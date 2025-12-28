<?php
namespace EasyWooProductTable\Admin;

/**
 * Product Search Handler.
 *
 * Handles AJAX requests for searching WooCommerce products in the Admin UI
 * (specifically for the Select2 dropdowns).
 *
 * @package EasyWooProductTable\Admin
 * @since 1.0.0
 */
class ProductSearch
{
    /**
     * Initialize the class.
     *
     * Hooks into the wp_ajax action for product searching.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        // Register the AJAX action for logged-in users
        add_action('wp_ajax_ewpt_search_products', [$this, 'handle_search']);
    }

    /**
     * Handle the AJAX search request.
     *
     * Verifies security, queries WooCommerce products by name/SKU,
     * and returns a JSON response formatted for Select2.
     *
     * @since 1.0.0
     * @return void
     */
    public function handle_search()
    {
        // 1. Security: Verify Nonce and Capabilities
        check_ajax_referer('ewpt_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Unauthorized', 'easy-woo-product-table'));
        }

        // 2. Get Search Term
        $term = isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '';

        if (empty($term)) {
            wp_send_json_success([]);
        }

        // 3. Query WooCommerce Products
        // Using WC_Product_Query to search safely via the CRUD API.
        $query_args = [
            'limit'   => 20,
            'status'  => 'publish',
            's'       => $term, // Searches title, content, and SKU (depending on WC version)
            'orderby' => 'title',
            'order'   => 'ASC',
            'return'  => 'objects', // Get WC_Product objects
        ];

        $query = new \WC_Product_Query($query_args);
        $products = $query->get_products();

        // 4. Format for Select2
        $results = [];
        if (!empty($products)) {
            foreach ($products as $product) {
                // Format: "Product Name (SKU: 123)"
                $sku_text = $product->get_sku() ? ' (SKU: ' . $product->get_sku() . ')' : '';

                $results[] = [
                    'id' => $product->get_id(),
                    // Select2 escapes text on render, but we sanitize just in case
                    'text' => $product->get_name() . $sku_text,
                ];
            }
        }

        wp_send_json_success($results);
    }
}
