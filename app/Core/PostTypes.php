<?php
namespace EasyWooProductTable\Core;

/**
 * Custom Post Type Registration.
 *
 * Registers the 'ewpt_table' post type used to store table configurations.
 * We disable the default UI because we built a custom Admin interface.
 *
 * @package EasyWooProductTable\Core
 * @since 1.0.0
 */
class PostTypes
{
    /**
     * Post Type Slug.
     *
     * @var string
     */
    const POST_TYPE = 'ewpt_table';

    /**
     * Initialize the class.
     *
     * Hooks the registration method to WordPress 'init'.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('init', [$this, 'init']);
    }

    /**
     * Register the Custom Post Type.
     *
     * @since 1.0.0
     * @return void
     */
    public function init()
    {
        $labels = [
            'name'               => _x( 'Product Tables', 'post type general name', 'easy-woo-product-table' ),
            'singular_name'      => _x( 'Product Table', 'post type singular name', 'easy-woo-product-table' ),
            'menu_name'          => _x( 'Product Tables', 'admin menu', 'easy-woo-product-table' ),
            'name_admin_bar'     => _x( 'Product Table', 'add new on admin bar', 'easy-woo-product-table' ),
            'add_new'            => _x( 'Add New', 'product table', 'easy-woo-product-table' ),
            'add_new_item'       => __( 'Add New Product Table', 'easy-woo-product-table' ),
            'new_item'           => __( 'New Product Table', 'easy-woo-product-table' ),
            'edit_item'          => __( 'Edit Product Table', 'easy-woo-product-table' ),
            'view_item'          => __( 'View Product Table', 'easy-woo-product-table' ),
            'all_items'          => __( 'All Product Tables', 'easy-woo-product-table' ),
            'search_items'       => __( 'Search Product Tables', 'easy-woo-product-table' ),
            'parent_item_colon'  => __( 'Parent Product Tables:', 'easy-woo-product-table' ),
            'not_found'          => __( 'No product tables found.', 'easy-woo-product-table' ),
            'not_found_in_trash' => __( 'No product tables found in Trash.', 'easy-woo-product-table' ),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => false, // Not accessible via frontend URL directly
            'publicly_queryable' => false, // Cannot be queried via ?post_type=ewpt_table
            'show_ui'            => false, // We will build our own Admin UI
            'show_in_menu'       => false, // We will build our own Menu
            'query_var'          => false,
            'rewrite'            => false,
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => [ 'title' ], // We only need the title; settings go in Meta
        ];

        register_post_type(self::POST_TYPE, $args);
    }
}
