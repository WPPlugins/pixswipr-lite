<?php
/**
 * Custom Post Type registration.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/core
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Custom Post Type registration.
 */
class PixSwipr_Lite_CPT {


	/**
	 * Register the custom post type.
	 */
	public function register_post_type() {
		$labels = array(
			'name'                  => _x( 'PixSwipr Sliders', 'Post Type General Name', 'pixswipr-lite' ),
			'singular_name'         => _x( 'PixSwipr Slider', 'Post Type Singular Name', 'pixswipr-lite' ),
			'menu_name'             => __( 'PixSwipr Sliders', 'pixswipr-lite' ),
			'name_admin_bar'        => __( 'PixSwipr Slider', 'pixswipr-lite' ),
			'archives'              => __( 'Slider Archives', 'pixswipr-lite' ),
			'attributes'            => __( 'Slider Attributes', 'pixswipr-lite' ),
			'parent_item_colon'     => __( 'Parent Slider:', 'pixswipr-lite' ),
			'all_items'             => __( 'All Sliders', 'pixswipr-lite' ),
			'add_new_item'          => __( 'Add New Slider', 'pixswipr-lite' ),
			'add_new'               => __( 'Add New', 'pixswipr-lite' ),
			'new_item'              => __( 'New Slider', 'pixswipr-lite' ),
			'edit_item'             => __( 'Edit Slider', 'pixswipr-lite' ),
			'update_item'           => __( 'Update Slider', 'pixswipr-lite' ),
			'view_item'             => __( 'View Slider', 'pixswipr-lite' ),
			'view_items'            => __( 'View Sliders', 'pixswipr-lite' ),
			'search_items'          => __( 'Search Slider', 'pixswipr-lite' ),
			'not_found'             => __( 'Not found', 'pixswipr-lite' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'pixswipr-lite' ),
			'featured_image'        => __( 'Featured Image', 'pixswipr-lite' ),
			'set_featured_image'    => __( 'Set featured image', 'pixswipr-lite' ),
			'remove_featured_image' => __( 'Remove featured image', 'pixswipr-lite' ),
			'use_featured_image'    => __( 'Use as featured image', 'pixswipr-lite' ),
			'insert_into_item'      => __( 'Insert into slider', 'pixswipr-lite' ),
			'uploaded_to_this_item' => __( 'Uploaded to this slider', 'pixswipr-lite' ),
			'items_list'            => __( 'Sliders list', 'pixswipr-lite' ),
			'items_list_navigation' => __( 'Sliders list navigation', 'pixswipr-lite' ),
			'filter_items_list'     => __( 'Filter sliders list', 'pixswipr-lite' ),
		);

		$args = array(
			'label'               => __( 'PixSwipr Slider', 'pixswipr-lite' ),
			'description'         => __( 'Before After Image Comparison Sliders', 'pixswipr-lite' ),
			'labels'              => $labels,
			'supports'            => array( 'title' ),
			'taxonomies'          => array( 'pixswipr_category' ),
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'menu_position'       => 99,
			'menu_icon'           => 'dashicons-image-flip-horizontal',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'capability_type'     => 'post',
			'show_in_rest'        => true,
		);

		register_post_type( 'pixswipr_slider', $args );
	}

	/**
	 * Keep the names of sliders and categories away from visitors in the REST
	 * API. The block editor needs the routes.
	 *
	 * @param mixed           $response Response so far.
	 * @param array           $handler  Route handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function guard_rest( $response, $handler, $request ) {
		if ( ! preg_match( '#^/wp/v2/pixswipr_(slider|category)(/|$)#i', $request->get_route() )
			|| current_user_can( 'edit_posts' ) || current_user_can( 'edit_pages' ) ) {
			return $response;
		}

		return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to view sliders.', 'pixswipr-lite' ), array( 'status' => rest_authorization_required_code() ) );
	}
}
