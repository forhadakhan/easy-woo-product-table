<?php
namespace EasyWooProductTable\Frontend;

/**
 * Table Renderer Class.
 *
 * Handles the view logic. It prepares data and loads templates
 * from the templates/ directory.
 *
 * @package EasyWooProductTable\Frontend
 * @since 1.0.0
 */
class TableRenderer
{
    /**
     * Main Render Method.
     *
     * @param array     $table The table configuration settings.
     * @param \WP_Query $query The query object containing products.
     * @return string   HTML output.
     */
    public function render($table, $query)
    {
        ob_start();

        // 1. Container Data
        $table_id    = isset( $table['ID'] ) ? intval( $table['ID'] ) : 0;
        $style_class = isset( $table['table_style'] ) ? 'ewpt-style-' . $table['table_style'] : 'ewpt-style-default';

        echo '<div class="ewpt-container ' . esc_attr($style_class) . '" id="ewpt-table-' . esc_attr($table_id) . '" data-table-id="' . esc_attr($table_id) . '">';

        // 2. Load Controls Template
        $this->render_controls($table);

        // 3. Content Wrapper
        echo '<div class="ewpt-table-content">';
        $this->render_inner($table, $query);
        echo '</div>';

        echo '</div>';

        return ob_get_clean();
    }

    /**
     * Render Inner Content (Table + Pagination).
     * Used by AJAX.
     *
     * @param array     $table The table configuration settings.
     * @param \WP_Query $query The query object.
     */
    public function render_inner($table, $query)
    {
        $columns     = $this->get_enabled_columns( $table );
        $mobile_hide = isset( $table['mobile_hide'] ) ? (array) $table['mobile_hide'] : [];

        // Pass '$this' as $renderer so the template can call render_cell()
        $renderer = $this;

        // Include the template
        include EWPT_PATH . 'templates/frontend/table-content.php';
    }

    /**
     * Render Controls.
     *
     * @param array $table The table configuration settings.
     */
    private function render_controls($table)
    {
        $show_search = !empty($table['search_box']);
        $show_filter = !empty($table['category_filter']);
        $has_visible_controls = ($show_search || $show_filter);
        $columns = $this->get_enabled_columns($table);

        // Include the template
        include EWPT_PATH . 'templates/frontend/table-controls.php';
    }

    /**
     * Render Individual Cells.
     * * Kept in the class to keep logic centralized and templates clean.
     * Can be called from the template via $renderer->render_cell().
     *
     * @param string      $key     Column key.
     * @param \WC_Product $product WooCommerce product object.
     * @param array       $table   Table settings.
     */
    public function render_cell($key, $product, $table)
    {
        switch ($key) {
            case 'checkbox':
                if ($product->is_purchasable() && $product->is_in_stock()) {
                    echo '<input type="checkbox" class="ewpt-bulk-checkbox" value="' . esc_attr($product->get_id()) . '">';
                } else {
                    echo '<input type="checkbox" disabled title="' . esc_attr__('Product unavailable', 'easy-woo-product-table') . '">';
                }
                break;

            case 'image':
                // FIX: Use wp_kses_post to allow img tags but strip unsafe scripts
                echo wp_kses_post($product->get_image('thumbnail'));
                break;

            case 'name':
                echo '<a href="' . esc_url($product->get_permalink()) . '"><strong>' . esc_html($product->get_name()) . '</strong></a>';
                break;

            case 'sku':
                echo esc_html($product->get_sku() ? $product->get_sku() : '-');
                break;

            case 'description':
                echo wp_kses_post(wp_trim_words($product->get_short_description(), 15));
                break;

            case 'price':
                echo wp_kses_post($product->get_price_html());
                break;

            case 'stock':
                $availability = $product->get_availability();
                $text         = $availability['availability'];
                $class        = $availability['class'];

                if (empty($text)) {
                    $text  = $product->is_in_stock() ? __( 'In Stock', 'easy-woo-product-table' ) : __( 'Out of Stock', 'easy-woo-product-table' );
                    $class = $product->is_in_stock() ? 'in-stock' : 'out-of-stock';
                }
                echo '<span class="ewpt-stock-status ' . esc_attr($class) . '">' . esc_html($text) . '</span>';
                break;

            case 'categories':
                // FIX: Use wp_kses_post to allow anchor tags
                echo wp_kses_post(wc_get_product_category_list($product->get_id(), ', '));
                break;

            case 'add-to-cart':
                $this->render_add_to_cart($product, $table);
                break;
        }
    }

    /**
     * Render Add to Cart Button Logic (Helper for render_cell)
     *
     * @param \WC_Product $product WooCommerce product object.
     * @param array       $table   Table settings.
     */
    private function render_add_to_cart($product, $table)
    {
        // ... (Keep the exact same logic from your previous code here) ...
        $style = isset($table['button_style']) ? $table['button_style'] : 'text';

        if (!$product->is_purchasable() || !$product->is_in_stock()) {
            echo '<span class="ewpt-na">-</span>';
            return;
        }

        $args = [
            'quantity'   => 1,
            'class'      => 'button product_type_' . $product->get_type() . ' add_to_cart_button ajax_add_to_cart',
            'attributes' => [
                'data-product_id' => $product->get_id(),
                'aria-label'      => $product->add_to_cart_description(),
            ],
        ];

        echo '<div class="ewpt-add-to-cart-wrap">';

        if ('quantity' === $style && $product->is_type('simple')) {
            $max_qty = $product->get_max_purchase_quantity();
            $max_attr = ($max_qty > 0) ? $max_qty : '';
            woocommerce_quantity_input([
                'min_value'   => 1,
                'max_value'   => $max_attr,
                'input_value' => 1,
                'classes'     => [ 'ewpt-qty-input' ],
            ], $product, true);
        }

        if ('icon' === $style || 'quantity' === $style) {
            add_filter('woocommerce_product_add_to_cart_text', '__return_empty_string');
            $args['class'] .= ' ewpt-icon-btn dashicons dashicons-plus';
        }

        woocommerce_template_loop_add_to_cart($args);

        echo '</div>';

        if ('icon' === $style || 'quantity' === $style) {
            remove_filter('woocommerce_product_add_to_cart_text', '__return_empty_string');
        }
    }

    /**
     * Helper: Get enabled columns
     *
     * @param array $table Table settings.
     * @return array Enabled columns.
     */
    private function get_enabled_columns($table)
    {
        $all = [
            'checkbox'    => __( 'Select All', 'easy-woo-product-table' ),
            'image'       => __( 'Thumbnail', 'easy-woo-product-table' ),
            'name'        => __( 'Name', 'easy-woo-product-table' ),
            'description' => __( 'Description', 'easy-woo-product-table' ),
            'sku'         => __( 'SKU', 'easy-woo-product-table' ),
            'price'       => __( 'Price', 'easy-woo-product-table' ),
            'stock'       => __( 'Stock Status', 'easy-woo-product-table' ),
            'categories'  => __( 'Categories', 'easy-woo-product-table' ),
            'add-to-cart' => __( 'Add to Cart', 'easy-woo-product-table' ),
        ];

        $saved = !empty($table['columns']) ? $table['columns'] : array_keys($all);
        $final = [];

        foreach ($saved as $key) {
            if (isset($all[$key])) {
                $final[$key] = $all[$key];
            }
        }
        return $final;
    }
}
