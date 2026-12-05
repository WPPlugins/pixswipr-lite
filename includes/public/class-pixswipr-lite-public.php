<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/public
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The public-facing functionality of the plugin.
 */
class PixSwipr_Lite_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Initialize the class.
	 *
	 * @param string $plugin_name The name of the plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side.
	 */
	public function enqueue_styles() {
		// Always registered so the shortcode can enqueue lazily at render
		// time (widgets and page builders bypass post_content detection).
		wp_register_style(
			$this->plugin_name,
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			$this->version,
			'all'
		);

		// Enqueue up front when the shortcode is in the post content.
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		if ( has_shortcode( $post->post_content, 'pixswipr' ) || has_shortcode( $post->post_content, 'pixswipr_gallery' ) || has_shortcode( $post->post_content, 'pixswipr_gallery_filterable' ) ) {
			wp_enqueue_style( $this->plugin_name );
		}
	}

	/**
	 * Register the JavaScript for the public-facing side.
	 */
	public function enqueue_scripts() {
		// Always registered so the shortcode can enqueue lazily at render
		// time (widgets and page builders bypass post_content detection).

		// 1. Event Move - Touch/mouse event handling
		wp_register_script(
			'pixswipr-event-move',
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/js/jquery.event.move.js',
			array( 'jquery' ),
			'2.0.0',
			true
		);

		// 2. TwentyTwenty - Core slider plugin
		wp_register_script(
			'pixswipr-twentytwenty',
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/js/jquery.twentytwenty.js',
			array( 'jquery', 'pixswipr-event-move' ),
			$this->version,
			true
		);

		// 3. Frontend - main initialization.
		wp_register_script(
			$this->plugin_name,
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery', 'pixswipr-twentytwenty' ),
			$this->version,
			true
		);

		// Localize script for AJAX functionality.
		wp_localize_script(
			$this->plugin_name,
			'pixswipr_lite_ajax',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'close'    => __( 'Exit full screen', 'pixswipr-lite' ),
			)
		);

		// Enqueue up front when the shortcode is in the post content.
		global $post;
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		if ( has_shortcode( $post->post_content, 'pixswipr' ) || has_shortcode( $post->post_content, 'pixswipr_gallery' ) || has_shortcode( $post->post_content, 'pixswipr_gallery_filterable' ) ) {
			wp_enqueue_script( $this->plugin_name );
		}
	}

	/**
	 * Enqueue the registered frontend assets.
	 *
	 * Called by the shortcodes at render time so sliders placed in widgets,
	 * template parts, or page builders still get their assets (late-enqueued
	 * styles print in the footer, which is acceptable for this CSS).
	 */
	public static function enqueue_assets() {
		wp_enqueue_style( 'pixswipr-lite' );
		wp_enqueue_script( 'pixswipr-lite' );
	}

	/**
	 * Handle fullscreen AJAX request.
	 */
	public function ajax_fullscreen_load() {
		/*
		 * No nonce here, deliberately. This is a logged-out-capable read-only
		 * endpoint that returns the same published slider markup already on
		 * the page, and a nonce for anonymous visitors is bound to nothing
		 * useful. The controls that matter are below: the id is cast with
		 * absint(), the post type is checked, and an unpublished or
		 * password-protected slider is refused to anyone who cannot edit it.
		 */
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read-only public endpoint; see above.
		if ( ! isset( $_POST['id'] ) || empty( $_POST['id'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No slider ID provided', 'pixswipr-lite' ) ) );
		}

		$slider_id = absint( $_POST['id'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Verify the slider exists and is public.
		$slider = get_post( $slider_id );
		if ( ! $slider || 'pixswipr_slider' !== $slider->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Invalid slider ID', 'pixswipr-lite' ) ) );
		}
		if ( ( 'publish' !== $slider->post_status || post_password_required( $slider ) ) && ! current_user_can( 'edit_post', $slider_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid slider ID', 'pixswipr-lite' ) ) );
		}

		wp_send_json_success(
			array(
				'id'        => $slider_id,
				'shortcode' => do_shortcode( '[pixswipr id="' . $slider_id . '"]' ),
			)
		);
	}

	/**
	 * Register AJAX handlers.
	 */
	public function register_ajax_handlers() {
		add_action( 'wp_ajax_pixswipr_lite_fullscreen_load', array( $this, 'ajax_fullscreen_load' ) );
		add_action( 'wp_ajax_nopriv_pixswipr_lite_fullscreen_load', array( $this, 'ajax_fullscreen_load' ) );
	}
}
