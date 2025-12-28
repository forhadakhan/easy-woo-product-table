<?php

/**
 * Template: Table Inner Content (Table & Pagination)
 *
 * Displays the main table structure along with pagination.
 *
 * @package EasyWooProductTable
 * @since 1.0.0
 *
 * @var array     $table       The table configuration.
 * @var \WP_Query $query       The product query.
 * @var array     $columns     Enabled columns.
 * @var array     $mobile_hide Columns hidden on mobile.
 * @var object    $renderer    Reference to TableRenderer class (to call render_cell).
 */
if (!defined('ABSPATH')) {
    exit;
}
?>

<?php if ($query->have_posts()): ?>
    
    <div class="ewpt-scroll-wrapper">
        <table class="ewpt-table">
            <thead>
                <tr>
                    <?php
                    foreach ($columns as $ewpt_key => $ewpt_label):
                        ?>
                        <?php
                        $ewpt_class = 'ewpt-col-' . esc_attr($ewpt_key);
                        if (in_array($ewpt_key, $mobile_hide, true)) {
                            $ewpt_class .= ' ewpt-hide-mobile';
                        }

                        // Checkbox Header
                        if ('checkbox' === $ewpt_key) {
                            $ewpt_label = '<input type="checkbox" class="ewpt-select-all" title="' . esc_attr__('Select All', 'easy-woo-product-table') . '">';
                        } else {
                            $ewpt_label = esc_html($ewpt_label);
                        }
                        ?>
                        <th class="<?php echo esc_attr($ewpt_class); ?>"><?php echo $ewpt_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($query->have_posts()):
                    $query->the_post();
                    ?>
                    <?php
                    global $product;

                    // Use a local prefixed variable for logic to ensure we don't accidentally pollute,
                    // although we are reading from the global set by the_post().
                    $ewpt_product = $product;

                    if (!is_a($ewpt_product, 'WC_Product')) {
                        $ewpt_product = wc_get_product(get_the_ID());
                    }

                    if (!$ewpt_product) {
                        continue;
                    }
                    ?>
                    <tr>
                        <?php foreach ($columns as $ewpt_key => $ewpt_label): ?>
                            <?php
                            $ewpt_class = 'ewpt-col-' . esc_attr($ewpt_key);
                            if (in_array($ewpt_key, $mobile_hide, true)) {
                                $ewpt_class .= ' ewpt-hide-mobile';
                            }
                            ?>
                            <td class="<?php echo esc_attr($ewpt_class); ?>">
                                <?php
                                // Call back to the class to handle complex cell logic
                                $renderer->render_cell($ewpt_key, $ewpt_product, $table);
                                ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php
                endwhile;
                wp_reset_postdata();
                ?>
            </tbody>
        </table>
    </div>

    <div class="ewpt-pagination">
        <?php
        $ewpt_big = 999999999;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading public pagination parameter.
        $ewpt_current = isset($_GET['paged'])
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? max(1, absint(wp_unslash($_GET['paged'])))
            : max(1, get_query_var('paged'));

        echo wp_kses_post(
            paginate_links([
                'base' => str_replace($ewpt_big, '%#%', esc_url(get_pagenum_link($ewpt_big))),
                'format' => '?paged=%#%',
                'current' => $ewpt_current,
                'total' => $query->max_num_pages,
                'type' => 'list',
            ])
        );
        ?>
    </div>

<?php else: ?>
    <p class="ewpt-no-results"><?php esc_html_e('No products found.', 'easy-woo-product-table'); ?></p>
<?php endif; ?>
