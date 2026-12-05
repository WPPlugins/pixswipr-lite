<?php
/**
 * Custom Taxonomy registration.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/core
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Custom Taxonomy registration.
 */
class PixSwipr_Lite_Taxonomy {

	/**
	 * Register the custom taxonomy.
	 */
	public function register_taxonomy() {
		$labels = array(
			'name'                       => _x( 'Slider Categories', 'Taxonomy General Name', 'pixswipr-lite' ),
			'singular_name'              => _x( 'Slider Category', 'Taxonomy Singular Name', 'pixswipr-lite' ),
			'menu_name'                  => __( 'Categories', 'pixswipr-lite' ),
			'all_items'                  => __( 'All Categories', 'pixswipr-lite' ),
			'parent_item'                => __( 'Parent Category', 'pixswipr-lite' ),
			'parent_item_colon'          => __( 'Parent Category:', 'pixswipr-lite' ),
			'new_item_name'              => __( 'New Category Name', 'pixswipr-lite' ),
			'add_new_item'               => __( 'Add New Category', 'pixswipr-lite' ),
			'edit_item'                  => __( 'Edit Category', 'pixswipr-lite' ),
			'update_item'                => __( 'Update Category', 'pixswipr-lite' ),
			'view_item'                  => __( 'View Category', 'pixswipr-lite' ),
			'separate_items_with_commas' => __( 'Separate categories with commas', 'pixswipr-lite' ),
			'add_or_remove_items'        => __( 'Add or remove categories', 'pixswipr-lite' ),
			'choose_from_most_used'      => __( 'Choose from the most used', 'pixswipr-lite' ),
			'popular_items'              => __( 'Popular Categories', 'pixswipr-lite' ),
			'search_items'               => __( 'Search Categories', 'pixswipr-lite' ),
			'not_found'                  => __( 'Not Found', 'pixswipr-lite' ),
			'no_terms'                   => __( 'No categories', 'pixswipr-lite' ),
			'items_list'                 => __( 'Categories list', 'pixswipr-lite' ),
			'items_list_navigation'      => __( 'Categories list navigation', 'pixswipr-lite' ),
		);

		$args = array(
			'labels'            => $labels,
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud'     => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'pixswipr-cat' ),
		);

		register_taxonomy( 'pixswipr_category', array( 'pixswipr_slider' ), $args );
	}
}
