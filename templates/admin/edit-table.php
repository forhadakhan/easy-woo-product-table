<?php

/**
 * Admin View: Edit/Create Product Table
 *
 * Displays the form for creating or editing a product table configuration.
 *
 * @package EasyWooProductTable
 * @since 1.0.0
 */

// Secure access
if (!defined('ABSPATH')) {
    exit;
}

use EasyWooProductTable\Database\TableRepository;

// 1. Get current Table ID
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading ID for display only.
$ewpt_table_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$ewpt_repo = new TableRepository();
$ewpt_table = $ewpt_repo->get_table($ewpt_table_id);

// 2. Prepare Data
$ewpt_is_edit = $ewpt_table_id > 0;
$ewpt_form_action = admin_url('admin-post.php');

// 3. Fetch Categories
$ewpt_categories = get_terms([
    'taxonomy' => 'product_cat',
    'hide_empty' => false,
]);

// 4. Prepare AJAX Product Data (Pre-fill)
$ewpt_saved_product_options = '';
if (!empty($ewpt_table['products']) && is_array($ewpt_table['products'])) {
    $ewpt_pre_products = get_posts([
        'post_type' => 'product',
        'post__in' => $ewpt_table['products'],
        'numberposts' => -1,
    ]);
    foreach ($ewpt_pre_products as $ewpt_p) {
        $ewpt_saved_product_options .= sprintf(
            '<option value="%d" selected="selected">%s (SKU: %s)</option>',
            esc_attr($ewpt_p->ID),
            esc_html($ewpt_p->post_title),
            esc_html(get_post_meta($ewpt_p->ID, '_sku', true))
        );
    }
}

// 5. Define All Available Columns
$ewpt_all_columns = [
    'checkbox' => __('Checkbox (Bulk)', 'easy-woo-product-table'),
    'image' => __('Thumbnail', 'easy-woo-product-table'),
    'name' => __('Name', 'easy-woo-product-table'),
    'description' => __('Description', 'easy-woo-product-table'),
    'sku' => __('SKU', 'easy-woo-product-table'),
    'price' => __('Price', 'easy-woo-product-table'),
    'stock' => __('Stock Status', 'easy-woo-product-table'),
    'categories' => __('Categories', 'easy-woo-product-table'),
    'add-to-cart' => __('Add to Cart', 'easy-woo-product-table'),
];

// Determine Saved Keys (Active Columns)
$ewpt_saved_keys = !empty($ewpt_table['columns']) ? $ewpt_table['columns'] : array_keys($ewpt_all_columns);
?>

<div class="wrap ewpt-wrapper">
    <header class="admin-heading">
        <h1 class="wp-heading-inline">
            <?php echo $ewpt_is_edit ? esc_html__('Edit Product Table', 'easy-woo-product-table') : esc_html__('Create New Table', 'easy-woo-product-table'); ?>
        </h1>

        <a href="<?php echo esc_url(admin_url('admin.php?page=ewpt-product-tables')); ?>" class="page-title-action">
            <?php esc_html_e('All Tables', 'easy-woo-product-table'); ?>
        </a>

        <?php if ($ewpt_is_edit): ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=ewpt-add-table')); ?>" class="page-title-action">
                <?php esc_html_e('Add New', 'easy-woo-product-table'); ?>
            </a>
            <?php
            $ewpt_delete_url = wp_nonce_url(
                admin_url('admin-post.php?action=ewpt_delete_table&id=' . $ewpt_table_id),
                'ewpt_delete_table_' . $ewpt_table_id
            );
            ?>
            <a href="<?php echo esc_url($ewpt_delete_url); ?>" class="page-title-action delete-button" style="color: #b32d2e; border-color: #b32d2e;" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this table?', 'easy-woo-product-table'); ?>');">
                <?php esc_html_e('Move to Trash', 'easy-woo-product-table'); ?>
            </a>
        <?php endif; ?>
    </header>

    <hr class="wp-header-end">

    <?php
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading message for display only.
    if (isset($_GET['message'])):
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading message for display only.
                if ('saved' === $_GET['message']) {
                    esc_html_e('Table saved successfully.', 'easy-woo-product-table');
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading message for display only.
                } elseif ('saved_new' === $_GET['message']) {
                    esc_html_e('Previous table saved. Ready to create a new one.', 'easy-woo-product-table');
                }
                ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="ewpt-form-container">
        <form method="post" action="<?php echo esc_url($ewpt_form_action); ?>">
            <?php wp_nonce_field('ewpt_save_table', 'ewpt_nonce'); ?>
            <input type="hidden" name="action" value="ewpt_save_table">
            <input type="hidden" name="table_id" value="<?php echo esc_attr($ewpt_table_id); ?>">

            <?php if ($ewpt_is_edit): ?>
                <div class="card" style="border-left: 4px solid #2271b1; background-color: #f0f6fc;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Shortcode', 'easy-woo-product-table'); ?></h2>
                    <p style="margin-bottom: 5px;">
                        <input type="text" 
                               value='[product_table id="<?php echo esc_attr($ewpt_table_id); ?>"]' 
                               class="large-text code" 
                               style="width: 100%; font-size: 16px; padding: 8px;" 
                               readonly 
                               onfocus="this.select();">
                    </p>
                    <p class="description">
                        <?php esc_html_e('Copy this shortcode and paste it into any Page or Post to display this table.', 'easy-woo-product-table'); ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2><?php esc_html_e('General Settings', 'easy-woo-product-table'); ?></h2>
                <p>
                    <label for="table_name"><strong><?php esc_html_e('Table Name', 'easy-woo-product-table'); ?></strong></label>
                    <input type="text" name="settings[name]" id="table_name" class="regular-text" style="width: 100%; margin-top: 5px;" required 
                           value="<?php echo esc_attr($ewpt_table['name']); ?>" 
                           placeholder="<?php esc_attr_e('e.g., Summer Sale List', 'easy-woo-product-table'); ?>">
                </p>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Product Source', 'easy-woo-product-table'); ?></h2>
                <p class="description"><?php esc_html_e('Select which products to display.', 'easy-woo-product-table'); ?></p>
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="ewpt_source_type"><?php esc_html_e('Products to Show', 'easy-woo-product-table'); ?></label></th>
                            <td>
                                <select name="settings[source_type]" id="ewpt_source_type" class="regular-text">
                                    <option value="all" <?php selected($ewpt_table['source_type'], 'all'); ?>><?php esc_html_e('All Products', 'easy-woo-product-table'); ?></option>
                                    <option value="sale" <?php selected($ewpt_table['source_type'], 'sale'); ?>><?php esc_html_e('On Sale Products', 'easy-woo-product-table'); ?></option>
                                    <option value="category" <?php selected($ewpt_table['source_type'], 'category'); ?>><?php esc_html_e('Specific Categories', 'easy-woo-product-table'); ?></option>
                                    <option value="specific" <?php selected($ewpt_table['source_type'], 'specific'); ?>><?php esc_html_e('Specific Products', 'easy-woo-product-table'); ?></option>
                                </select>
                            </td>
                        </tr>

                        <tr id="ewpt_row_categories" style="display:none;">
                            <th scope="row"><?php esc_html_e('Select Categories', 'easy-woo-product-table'); ?></th>
                            <td>
                                <select name="settings[categories][]" id="ewpt_categories" class="ewpt-select2" multiple="multiple" style="width: 100%;" data-placeholder="<?php esc_attr_e('Select categories...', 'easy-woo-product-table'); ?>">
                                    <?php if (!empty($ewpt_categories) && !is_wp_error($ewpt_categories)): ?>
                                        <?php foreach ($ewpt_categories as $ewpt_cat): ?>
                                            <?php $ewpt_is_selected = in_array($ewpt_cat->term_id, (array) $ewpt_table['categories'], true); ?>
                                            <option value="<?php echo esc_attr($ewpt_cat->term_id); ?>" <?php selected($ewpt_is_selected, true); ?>>
                                                <?php echo esc_html($ewpt_cat->name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <p class="description"><?php esc_html_e('Select one or more categories to filter products.', 'easy-woo-product-table'); ?></p>
                            </td>
                        </tr>

                        <tr id="ewpt_row_products" style="display:none;">
                            <th scope="row"><?php esc_html_e('Select Products', 'easy-woo-product-table'); ?></th>
                            <td>
                                <select name="settings[products][]" class="ewpt-product-search regular-text" multiple="multiple" style="width: 100%; max-width: 600px;">
                                    <?php echo $ewpt_saved_product_options; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </select>
                                <p class="description"><?php esc_html_e('Search by product name or SKU.', 'easy-woo-product-table'); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Columns', 'easy-woo-product-table'); ?></h2>
                <p class="description"><?php esc_html_e('Drag to reorder. Uncheck to hide.', 'easy-woo-product-table'); ?></p>
                
                <ul id="ewpt-sortable-columns">
                    <?php
                    if (!function_exists('ewpt_render_column_item')) {
                        function ewpt_render_column_item($key, $label, $is_checked)
                        {
                            ?>
                            <li class="ui-state-default">
                                <span class="dashicons dashicons-sort"></span>
                                <label>
                                    <input type="checkbox" name="settings[columns][]" value="<?php echo esc_attr($key); ?>" 
                                        <?php checked($is_checked, true); ?>>
                                    <strong><?php echo esc_html($label); ?></strong>
                                </label>
                            </li>
                            <?php
                        }
                    }

                    // Render Active Columns in Saved Order
                    foreach ($ewpt_saved_keys as $ewpt_key) {
                        if (isset($ewpt_all_columns[$ewpt_key])) {
                            ewpt_render_column_item($ewpt_key, $ewpt_all_columns[$ewpt_key], true);
                        }
                    }

                    // Render Inactive Columns
                    foreach ($ewpt_all_columns as $ewpt_key => $ewpt_label) {
                        if (!in_array($ewpt_key, $ewpt_saved_keys, true)) {
                            ewpt_render_column_item($ewpt_key, $ewpt_label, false);
                        }
                    }
                    ?>
                </ul>
            </div>

            <div class="card">
                <h2><?php esc_html_e('Display Settings', 'easy-woo-product-table'); ?></h2>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="items_per_page"><?php esc_html_e('Items Per Page', 'easy-woo-product-table'); ?></label>
                            </th>
                            <td>
                                <select name="settings[items_per_page]" id="items_per_page">
                                    <?php
                                    $ewpt_limits = [10, 25, 50, 100, -1];
                                    foreach ($ewpt_limits as $ewpt_limit):
                                        $ewpt_label = -1 === $ewpt_limit ? __('All', 'easy-woo-product-table') : $ewpt_limit;
                                        ?>
                                        <option value="<?php echo esc_attr($ewpt_limit); ?>" <?php selected($ewpt_table['items_per_page'], $ewpt_limit); ?>>
                                            <?php echo esc_html($ewpt_label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e('Number of products to show per page.', 'easy-woo-product-table'); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e('Show Search Box', 'easy-woo-product-table'); ?></th>
                            <td>
                                <label for="search_box">
                                    <input type="hidden" name="settings[search_box]" value="0">
                                    <input type="checkbox" name="settings[search_box]" id="search_box" value="1" 
                                        <?php checked($ewpt_table['search_box'], 1); ?>>
                                    <?php esc_html_e('Enable search input above the table', 'easy-woo-product-table'); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e('Show Category Filter', 'easy-woo-product-table'); ?></th>
                            <td>
                                <label for="category_filter">
                                    <input type="hidden" name="settings[category_filter]" value="0">
                                    <input type="checkbox" name="settings[category_filter]" id="category_filter" value="1" 
                                        <?php checked($ewpt_table['category_filter'], 1); ?>>
                                    <?php esc_html_e('Enable category dropdown filter above the table', 'easy-woo-product-table'); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e('Hide on Mobile', 'easy-woo-product-table'); ?></th>
                            <td>
                                <select name="settings[mobile_hide][]" id="ewpt_mobile_hide" multiple="multiple" class="ewpt-select2" style="width: 100%;" data-placeholder="<?php esc_attr_e('Select columns to hide on mobile...', 'easy-woo-product-table'); ?>">
                                    <?php
                                    $ewpt_saved_hidden = isset($ewpt_table['mobile_hide']) ? (array) $ewpt_table['mobile_hide'] : [];

                                    // Initially render only active columns based on PHP state
                                    foreach ($ewpt_saved_keys as $ewpt_key):
                                        if (!isset($ewpt_all_columns[$ewpt_key])) {
                                            continue;
                                        }
                                        $ewpt_label = $ewpt_all_columns[$ewpt_key];
                                        ?>
                                        <option value="<?php echo esc_attr($ewpt_key); ?>" <?php selected(in_array($ewpt_key, $ewpt_saved_hidden, true), true); ?>>
                                            <?php echo esc_html($ewpt_label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e('Select columns to hide on small screens. Only active columns are shown.', 'easy-woo-product-table'); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e('Add to Cart Style', 'easy-woo-product-table'); ?></th>
                            <td>
                                <?php $ewpt_btn_style = isset($ewpt_table['button_style']) ? $ewpt_table['button_style'] : 'text'; ?>
                                <select name="settings[button_style]">
                                    <option value="text" <?php selected($ewpt_btn_style, 'text'); ?>><?php esc_html_e('Text Button ("Add to Cart")', 'easy-woo-product-table'); ?></option>
                                    <option value="icon" <?php selected($ewpt_btn_style, 'icon'); ?>><?php esc_html_e('Icon Only (Cart Icon)', 'easy-woo-product-table'); ?></option>
                                    <option value="quantity" <?php selected($ewpt_btn_style, 'quantity'); ?>><?php esc_html_e('Quantity Input + Button', 'easy-woo-product-table'); ?></option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e('Table Styling', 'easy-woo-product-table'); ?></th>
                            <td>
                                <?php $ewpt_style = isset($ewpt_table['table_style']) ? $ewpt_table['table_style'] : 'default'; ?>
                                <select name="settings[table_style]">
                                    <option value="default" <?php selected($ewpt_style, 'default'); ?>><?php esc_html_e('Default', 'easy-woo-product-table'); ?></option>
                                    <option value="minimal" <?php selected($ewpt_style, 'minimal'); ?>><?php esc_html_e('Minimal (No Borders)', 'easy-woo-product-table'); ?></option>
                                    <option value="striped" <?php selected($ewpt_style, 'striped'); ?>><?php esc_html_e('Striped Rows', 'easy-woo-product-table'); ?></option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="submit">
                <button type="submit" name="ewpt_save" value="1" class="button button-primary button-large"><?php esc_html_e('Save Table', 'easy-woo-product-table'); ?></button>
                <button type="submit" name="ewpt_save_and_new" value="1" class="button button-secondary button-large"><?php esc_html_e('Save & Add New', 'easy-woo-product-table'); ?></button>
            </p>
        </form>
    </div>
</div>
