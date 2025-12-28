<?php

/**
 * Admin View: List Product Tables
 *
 * Displays a table of all created product tables with options to
 * edit, duplicate, or delete them.
 *
 * @package EasyWooProductTable
 * @since 1.0.0
 */

// Secure access
if (!defined('ABSPATH')) {
    exit;
}

use EasyWooProductTable\Database\TableRepository;

// 1. Handle Sorting
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for sorting (display only).
$ewpt_orderby = isset($_GET['orderby']) ? sanitize_text_field(wp_unslash($_GET['orderby'])) : 'date';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for sorting (display only).
$ewpt_order = isset($_GET['order']) ? sanitize_text_field(wp_unslash($_GET['order'])) : 'desc';
$ewpt_new_order = ('asc' === $ewpt_order) ? 'desc' : 'asc';

// 2. Handle Pagination & Limits
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for pagination.
$ewpt_per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for pagination.
$ewpt_paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$ewpt_offset = ($ewpt_paged - 1) * $ewpt_per_page;

// 3. Fetch Data
$ewpt_repo = new TableRepository();
$ewpt_total_items = $ewpt_repo->count_all_tables();
$ewpt_total_pages = ceil($ewpt_total_items / $ewpt_per_page);
$ewpt_tables = $ewpt_repo->get_all_tables($ewpt_orderby, $ewpt_order, $ewpt_per_page, $ewpt_offset);

/**
 * Helper to generate sortable column links.
 *
 * @param string $column_key      Column slug.
 * @param string $label           Column header label.
 * @param string $current_orderby Current sort column.
 * @param string $current_order   Current sort order.
 * @param string $next_order      Next sort order (toggle).
 * @return string HTML link.
 */
function ewpt_get_sort_link($column_key, $label, $current_orderby, $current_order, $next_order)
{
    $url = add_query_arg([
        'orderby' => $column_key,
        'order' => $next_order,
        'paged' => 1,  // Reset to page 1 when sorting
    ]);

    $arrow = '';
    if ($current_orderby === $column_key) {
        $arrow = ('asc' === $current_order) ? ' &#9650;' : ' &#9660;';
    }
    return '<a href="' . esc_url($url) . '">' . esc_html($label) . $arrow . '</a>';
}
?>

<div class="wrap">    
    <header class="admin-heading">
        <h1 class="wp-heading-inline"><?php esc_html_e('Product Tables', 'easy-woo-product-table'); ?></h1>
        <a href="<?php echo esc_url(admin_url('admin.php?page=ewpt-add-table')); ?>" class="page-title-action">
            <?php esc_html_e('Add New', 'easy-woo-product-table'); ?>
        </a>
    </header>

    <hr class="wp-header-end">

    <div class="tablenav top">
        <div class="alignleft actions">
            <form method="get">
                <input type="hidden" name="page" value="ewpt-product-tables">
                <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for current state.
                if (isset($_GET['orderby'])):
                    ?>
                    <input type="hidden" name="orderby" value="<?php echo esc_attr($ewpt_orderby); ?>">
                    <input type="hidden" name="order" value="<?php echo esc_attr($ewpt_order); ?>">
                <?php endif; ?>
                
                <label for="per_page_select" style="margin-right: 5px;"><?php esc_html_e('Items per page:', 'easy-woo-product-table'); ?></label>
                <select name="per_page" id="per_page_select">
                    <?php
                    $ewpt_limits = [5, 10, 15, 20, 25, 50];
                    foreach ($ewpt_limits as $ewpt_lim):
                        ?>
                        <option value="<?php echo esc_attr($ewpt_lim); ?>" <?php selected($ewpt_per_page, $ewpt_lim); ?>><?php echo esc_html($ewpt_lim); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="submit" class="button" value="<?php esc_attr_e('Apply', 'easy-woo-product-table'); ?>">
            </form>
        </div>
        <div class="alignright tablenav-pages">
            <span class="displaying-num">
                <?php
                /* translators: %s: Total number of items */
                printf(esc_html(_n('%s item', '%s items', $ewpt_total_items, 'easy-woo-product-table')), esc_html(number_format_i18n($ewpt_total_items)));
                ?>
            </span>
        </div>
        <br class="clear">
    </div>

    <?php if (empty($ewpt_tables)): ?>
        <div class="notice notice-info inline">
            <p>
                <?php esc_html_e('No product tables found.', 'easy-woo-product-table'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=ewpt-add-table')); ?>">
                    <?php esc_html_e('Create your first table', 'easy-woo-product-table'); ?>
                </a>.
            </p>
        </div>
    <?php else: ?>
        
        <?php
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for message display.
        if (isset($_GET['message'])):
            ?>
            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ('deleted' === $_GET['message']):
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Table deleted.', 'easy-woo-product-table'); ?></p>
                </div>
            <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            elseif ('duplicated' === $_GET['message']):
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Table duplicated successfully.', 'easy-woo-product-table'); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <table class="wp-list-table widefat fixed striped table-view-list ewpt-table-list">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-id sortable ewpt-col-id <?php echo ('ID' === $ewpt_orderby) ? esc_attr($ewpt_order) : 'desc'; ?>">
                        <?php echo ewpt_get_sort_link('ID', 'ID', $ewpt_orderby, $ewpt_order, $ewpt_new_order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </th>

                    <th scope="col" class="manage-column column-title sortable ewpt-col-name <?php echo ('title' === $ewpt_orderby) ? esc_attr($ewpt_order) : 'desc'; ?>">
                        <?php echo ewpt_get_sort_link('title', __('Table Name', 'easy-woo-product-table'), $ewpt_orderby, $ewpt_order, $ewpt_new_order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </th>

                    <th scope="col" class="manage-column column-shortcode ewpt-col-shortcode">
                        <?php esc_html_e('Shortcode', 'easy-woo-product-table'); ?>
                    </th>

                    <th scope="col" class="manage-column column-date sortable ewpt-col-date <?php echo ('date' === $ewpt_orderby) ? esc_attr($ewpt_order) : 'desc'; ?>">
                        <?php echo ewpt_get_sort_link('date', __('Date', 'easy-woo-product-table'), $ewpt_orderby, $ewpt_order, $ewpt_new_order); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ewpt_tables as $ewpt_table): ?>
                    <?php
                    $ewpt_edit_link = admin_url('admin.php?page=ewpt-add-table&id=' . $ewpt_table->ID);
                    ?>
                    <tr>
                        <td class="id column-id">
                            #<?php echo esc_html($ewpt_table->ID); ?>
                        </td>

                        <td class="title column-title has-row-actions">
                            <strong>
                                <a href="<?php echo esc_url($ewpt_edit_link); ?>" class="row-title">
                                    <?php echo esc_html($ewpt_table->post_title); ?>
                                </a>
                            </strong>
                            <div class="row-actions">
                                <span class="edit">
                                    <a href="<?php echo esc_url($ewpt_edit_link); ?>"><?php esc_html_e('Edit', 'easy-woo-product-table'); ?></a> | 
                                </span>
                                <span class="duplicate">
                                    <?php
                                    $ewpt_dup_url = wp_nonce_url(
                                        admin_url('admin-post.php?action=ewpt_duplicate_table&id=' . $ewpt_table->ID),
                                        'ewpt_duplicate_table_' . $ewpt_table->ID
                                    );
                                    ?>
                                    <a href="<?php echo esc_url($ewpt_dup_url); ?>" title="<?php esc_attr_e('Clone this table', 'easy-woo-product-table'); ?>">
                                        <?php esc_html_e('Duplicate', 'easy-woo-product-table'); ?>
                                    </a> | 
                                </span>
                                <span class="trash">
                                    <?php
                                    $ewpt_delete_url = wp_nonce_url(
                                        admin_url('admin-post.php?action=ewpt_delete_table&id=' . $ewpt_table->ID),
                                        'ewpt_delete_table_' . $ewpt_table->ID
                                    );
                                    ?>
                                    <a href="<?php echo esc_url($ewpt_delete_url); ?>" class="submitdelete" onclick="return confirm('<?php esc_attr_e('Are you sure?', 'easy-woo-product-table'); ?>');">
                                        <?php esc_html_e('Delete', 'easy-woo-product-table'); ?>
                                    </a>
                                </span>
                            </div>
                        </td>

                        <td class="shortcode column-shortcode">
                            <input type="text" 
                                   onfocus="this.select();" 
                                   readonly="readonly" 
                                   value='[product_table id="<?php echo esc_attr($ewpt_table->ID); ?>"]' 
                                   class="shortcode-input" 
                                   style="width: 100%; background: transparent; border: none; box-shadow: none;">
                        </td>

                        <td class="date column-date">
                            <?php echo esc_html(get_the_date('Y/m/d', $ewpt_table)); ?><br>
                            <small><?php echo esc_html(get_the_time('g:i a', $ewpt_table)); ?></small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($ewpt_total_pages > 1): ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    echo wp_kses_post(
                        paginate_links([
                            'base' => esc_url(add_query_arg('paged', '%#%')),
                            'format' => '',
                            'current' => absint($ewpt_paged),
                            'total' => absint($ewpt_total_pages),
                            'prev_text' => esc_html__('&laquo;', 'easy-woo-product-table'),
                            'next_text' => esc_html__('&raquo;', 'easy-woo-product-table'),
                        ])
                    );
                    ?>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>
