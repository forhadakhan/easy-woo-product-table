<?php
namespace EasyWooProductTable\Frontend;

/**
 * Query Builder Class.
 *
 * Constructs the WP_Query arguments based on the table's configuration settings
 * and any runtime filters (URL parameters like search, pagination, category).
 *
 * @package EasyWooProductTable\Frontend
 * @since 1.0.0
 */
class QueryBuilder
{
    /**
     * Build the WP_Query based on table settings and URL parameters.
     *
     * @since 1.0.0
     * @param array $table The saved table settings.
     * @return \WP_Query The resulting query object.
     */
    public function get_query($table)
    {
        // 1. Basic Arguments
        $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

        // Allow URL override for pagination.
        // We capture it early to handle Nonce/Unslash checks in one place.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public frontend parameter.
        if (isset($_GET['paged'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public frontend parameter.
            $paged = max(1, intval(wp_unslash($_GET['paged'])));
        }

        $args = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => isset($table['items_per_page']) ? intval($table['items_per_page']) : 10,
            'paged' => $paged,
            'orderby' => 'date',  // Default ordering
            'order' => 'DESC',
        ];

        // 2. Handle Source Types
        $source_type = isset($table['source_type']) ? $table['source_type'] : 'all';

        switch ($source_type) {
            case 'specific':
                if (!empty($table['products'])) {
                    $args['post__in'] = array_map('intval', $table['products']);
                } else {
                    $args['post__in'] = [0];
                }
                break;

            case 'category':
                if (!empty($table['categories'])) {
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Taxonomy filtering is core functionality.
                    $args['tax_query'] = [
                        [
                            'taxonomy' => 'product_cat',
                            'field' => 'term_id',
                            'terms' => array_map('intval', $table['categories']),
                            'operator' => 'IN',
                        ],
                    ];
                }
                break;

            case 'sale':
                if (function_exists('wc_get_product_ids_on_sale')) {
                    $on_sale_ids = wc_get_product_ids_on_sale();
                    $args['post__in'] = !empty($on_sale_ids) ? $on_sale_ids : [0];
                }
                break;

            case 'all':
            default:
                break;
        }

        // 3. Handle Runtime Filters (Frontend Controls)

        // Capture Search Input
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public frontend search parameter.
        $search_query = isset($_GET['ewpt_search']) ? sanitize_text_field(wp_unslash($_GET['ewpt_search'])) : '';

        // Capture Category Input
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public frontend filter parameter.
        $filter_cat = isset($_GET['ewpt_cat']) ? intval(wp_unslash($_GET['ewpt_cat'])) : 0;

        // A. Apply Search
        if (!empty($table['search_box']) && !empty($search_query)) {
            $args['s'] = $search_query;
        }

        // B. Apply Category Filter
        if (!empty($table['category_filter']) && !empty($filter_cat)) {
            // We need to merge this with existing tax_query if 'category' source was used
            $tax_query = isset($args['tax_query']) ? $args['tax_query'] : [];

            // Append the user's selection
            $tax_query[] = [
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $filter_cat,
                'operator' => 'IN',
            ];

            // Ensure relation is AND (Product must be in Saved Category AND User Selected Category)
            if (count($tax_query) > 1) {
                $tax_query['relation'] = 'AND';
            }

            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            $args['tax_query'] = $tax_query;
        }

        // 4. Execute Query
        return new \WP_Query($args);
    }
}
