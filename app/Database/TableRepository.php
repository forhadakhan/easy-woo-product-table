<?php
namespace EasyWooProductTable\Database;

use EasyWooProductTable\Core\PostTypes;

/**
 * Table Repository Class.
 *
 * Handles all CRUD (Create, Read, Update, Delete) operations
 * for the product tables by interfacing with the WordPress Post and Meta APIs.
 *
 * @package EasyWooProductTable\Database
 * @since 1.0.0
 */
class TableRepository
{
    /**
     * Retrieve a single table configuration by ID.
     *
     * If the ID is 0 or the post doesn't exist, it returns the default configuration
     * to prevent errors in the admin UI or frontend.
     *
     * @since 1.0.0
     * @param int $id The table Post ID.
     * @return array The formatted table configuration with defaults merged.
     */
    public function get_table(int $id): array
    {
        // If creating a new table (ID 0), return defaults immediately.
        if ($id === 0) {
            return $this->parse_defaults([], '');
        }

        $post = get_post($id);

        // If post doesn't exist or isn't our custom post type, return defaults.
        if (!$post || $post->post_type !== PostTypes::POST_TYPE) {
            return $this->parse_defaults([], '');
        }

        // Retrieve saved settings from post meta.
        $settings = get_post_meta($id, '_ewpt_settings', true);

        return $this->parse_defaults($settings, $post->post_title);
    }

    /**
     * Get a list of all tables with sorting and pagination.
     *
     * Used mainly for the Admin List Table view.
     *
     * @since 1.0.0
     * @param string $orderby Column to sort by (date, title, ID). Default 'date'.
     * @param string $order   Sort direction (ASC, DESC). Default 'DESC'.
     * @param int    $limit   Number of posts per page. Default -1 (all).
     * @param int    $offset  Pagination offset. Default 0.
     * @return \WP_Post[]     Array of WP_Post objects.
     */
    public function get_all_tables(string $orderby = 'date', string $order = 'DESC', int $limit = -1, int $offset = 0): array
    {
        $allowed_sorts = ['date', 'title', 'ID'];

        if (!in_array($orderby, $allowed_sorts, true)) {
            $orderby = 'date';
        }

        $order = (strtoupper($order) === 'ASC') ? 'ASC' : 'DESC';

        $args = [
            'post_type'      => PostTypes::POST_TYPE,
            'post_status'    => 'publish',
            'orderby'        => $orderby,
            'order'          => $order,
            'posts_per_page' => $limit,
            'offset'         => $offset,
        ];

        return get_posts($args);
    }

    /**
     * Count total published tables.
     *
     * Used for calculating pagination in the admin list view.
     *
     * @since 1.0.0
     * @return int Total number of published tables.
     */
    public function count_all_tables(): int
    {
        $counts = wp_count_posts(PostTypes::POST_TYPE);
        return (int) $counts->publish;
    }

    /**
     * Create or Update a table configuration.
     *
     * This method handles the logic for both creating a new post (if ID is 0)
     * and updating an existing one. It also saves the settings array to post meta.
     *
     * @since 1.0.0
     * @param int    $id       The ID to update. If 0, creates a new record.
     * @param string $title    The name of the table.
     * @param array  $settings The configuration array (columns, source, display settings).
     * @return int|\WP_Error   The resulting Post ID on success, or WP_Error on failure.
     */
    public function save_table(int $id, string $title, array $settings)
    {
        $post_data = [
            'post_title'  => sanitize_text_field( $title ),
            'post_type'   => PostTypes::POST_TYPE,
            'post_status' => 'publish',
        ];

        if ($id > 0) {
            $post_data['ID'] = $id;
            $post_id = wp_update_post($post_data);
        } else {
            $post_id = wp_insert_post($post_data);
        }

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        // Store settings as a serialized array in meta.
        // Note: $settings is already sanitized by the SaveHandler controller before reaching here.
        update_post_meta($post_id, '_ewpt_settings', $settings);

        return $post_id;
    }

    /**
     * Merge saved settings with defaults.
     *
     * Ensures that the array structure is always complete, preventing
     * "Undefined Index" errors in the frontend or admin UI.
     *
     * @since 1.0.0
     * @param mixed  $settings The settings retrieved from database (might be empty string or incomplete array).
     * @param string $title    The table title (used for the 'name' default).
     * @return array           The complete settings array.
     */
    private function parse_defaults($settings, string $title): array
    {
        if (!is_array($settings)) {
            $settings = [];
        }

        $defaults = [
            'id'             => 0, // Will be overridden by controller if needed
            'name'           => $title,
            'columns'        => [ 'image', 'name', 'price', 'add-to-cart' ], // Default columns
            'items_per_page' => 10,
            'source_type'    => 'all', // Options: all, category, specific
            'categories'     => [],
            'products'       => [],
            'search_box'     => 1, // Default enabled (1/0)
            'category_filter'=> 1, // Default enabled (1/0)
            'mobile_hide'    => [], // Columns to hide on mobile
            'table_style'    => 'default',
            'button_style'   => 'text',
        ];

        return wp_parse_args($settings, $defaults);
    }
}
