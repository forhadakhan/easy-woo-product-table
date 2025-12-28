<?php
namespace EasyWooProductTable\Frontend;

use EasyWooProductTable\Database\TableRepository;

/**
 * Shortcode Handler Class.
 *
 * Registers and processes the [product_table] shortcode.
 * It acts as the Controller for the frontend view, orchestrating
 * the QueryBuilder and TableRenderer.
 *
 * @package EasyWooProductTable\Frontend
 * @since 1.0.0
 */
class Shortcode
{
    /**
     * Initialize the class.
     *
     * Registers the shortcode with WordPress.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_shortcode('product_table', [$this, 'handle_shortcode']);
    }

    /**
     * Process the shortcode.
     *
     * @since 1.0.0
     * @param array $atts Shortcode attributes.
     * @return string HTML output of the table.
     */
    public function handle_shortcode($atts)
    {
        $atts = shortcode_atts([
            'id' => 0,
        ], $atts);

        $table_id = intval($atts['id']);

        if (0 === $table_id) {
            return '';
        }

        $repo = new TableRepository();
        $table = $repo->get_table($table_id);

        // Basic validation to ensure we have a valid table config
        if (!$table || empty($table['name'])) {
            return '<p>' . esc_html__('Product table not found.', 'easy-woo-product-table') . '</p>';
        }

        // Inject ID so Renderer and AJAX know which table this is
        $table['ID'] = $table_id;

        // Build the Query
        $builder = new QueryBuilder();
        $query = $builder->get_query($table);

        // Enqueue Assets
        // We load these only when the shortcode is actually used on a page.
        wp_enqueue_style('ewpt-frontend-css', EWPT_URL . 'assets/css/frontend.css', [], EWPT_VERSION);
        wp_enqueue_script('ewpt-frontend-js', EWPT_URL . 'assets/js/frontend.js', ['jquery'], EWPT_VERSION, true);

        // Pass data to JS (AJAX URL, Nonce, Translations)
        wp_localize_script('ewpt-frontend-js', 'ewpt_vars', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ewpt_admin_nonce'),
            'i18n_add_selected' => __('Add Selected to Cart', 'easy-woo-product-table'),
        ]);

        // Render the View
        $renderer = new TableRenderer();
        return $renderer->render($table, $query);
    }
}
