<?php

/**
 * Template: Table Controls (Search, Filter, Bulk Actions)
 * * Displays the search box, category filter, and bulk action buttons above the product table.
 * * @package EasyWooProductTable
 * @since 1.0.0
 * * @var array $table The table configuration.
 * @var bool  $show_search
 * @var bool  $show_filter
 * @var bool  $has_visible_controls
 * @var array $columns
 */
if (!defined('ABSPATH')) {
    exit;
}

// FIX: Prefix variable to avoid "Global variable" warning in PCP
$ewpt_wrapper_style = $has_visible_controls ? '' : 'display:none;';
?>

<div class="ewpt-controls-wrapper" style="<?php echo esc_attr($ewpt_wrapper_style); ?>">
    <form method="get" class="ewpt-control-form">
        
        <input type="hidden" name="paged" value="1">
        <?php
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for display.
        foreach ($_GET as $ewpt_key => $ewpt_val):
            ?>
            <?php if (!in_array($ewpt_key, ['ewpt_search', 'ewpt_cat', 'paged'], true)): ?>
                <input type="hidden" name="<?php echo esc_attr($ewpt_key); ?>" value="<?php echo esc_attr($ewpt_val); ?>">
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($has_visible_controls): ?>
            
            <?php if ($show_search): ?>
                <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading search parameter for display.
                $ewpt_search_val = isset($_GET['ewpt_search']) ? sanitize_text_field(wp_unslash($_GET['ewpt_search'])) : '';
                $ewpt_has_value = !empty($ewpt_search_val);
                ?>
                <div class="ewpt-control-item ewpt-search-wrap">
                    <input type="text" name="ewpt_search" class="ewpt-search-input" 
                           value="<?php echo esc_attr($ewpt_search_val); ?>" 
                           placeholder="<?php esc_attr_e('Search products...', 'easy-woo-product-table'); ?>" 
                           autocomplete="off">
                    <span class="ewpt-search-reset dashicons dashicons-dismiss" style="<?php echo $ewpt_has_value ? '' : 'display:none;'; ?>"></span>
                </div>
            <?php endif; ?>

            <?php if ($show_filter): ?>
                <?php
                $ewpt_cats = get_terms([
                    'taxonomy' => 'product_cat',
                    'hide_empty' => true,
                ]);
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading category parameter for display.
                $ewpt_current_cat = isset($_GET['ewpt_cat']) ? intval($_GET['ewpt_cat']) : 0;
                ?>
                <div class="ewpt-control-item ewpt-cat-wrap">
                    <select name="ewpt_cat" class="ewpt-cat-filter">
                        <option value=""><?php esc_html_e('All Categories', 'easy-woo-product-table'); ?></option>
                        <?php if (!is_wp_error($ewpt_cats)): ?>
                            <?php foreach ($ewpt_cats as $ewpt_cat): ?>
                                <option value="<?php echo esc_attr($ewpt_cat->term_id); ?>" <?php selected($ewpt_current_cat, $ewpt_cat->term_id); ?>>
                                    <?php echo esc_html($ewpt_cat->name); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="ewpt-control-item">
                <button type="submit" class="ewpt-filter-btn"><?php esc_html_e('Filter', 'easy-woo-product-table'); ?></button>
            </div>
        <?php endif; ?>

        <?php if (isset($columns['checkbox'])): ?>
            <div class="ewpt-control-item">
                <button type="button" class="ewpt-bulk-add-btn alt" disabled><?php esc_html_e('Add Selected to Cart', 'easy-woo-product-table'); ?></button>
            </div>
        <?php endif; ?>

    </form>
</div>
