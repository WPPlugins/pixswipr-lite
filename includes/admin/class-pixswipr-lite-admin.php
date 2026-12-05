<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The admin-specific functionality of the plugin.
 */
class PixSwipr_Lite_Admin {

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
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Cache-busting version for an admin asset.
	 *
	 * Uses filemtime() so a mid-cycle fix reaches browsers immediately; the
	 * plugin version is the fallback when the file cannot be statted.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string|int
	 */
	private function asset_version( $relative ) {
		$file = PIXSWIPR_LITE_PLUGIN_DIR . $relative;

		return file_exists( $file ) ? filemtime( $file ) : $this->version;
	}

	/**
	 * Whether the current admin screen belongs to PixSwipr.
	 *
	 * Covers the settings page, and every slider CPT
	 * surface (list table, editor, categories — the taxonomy screen carries
	 * the post type too).
	 *
	 * @return bool
	 */
	private function is_plugin_screen() {
		$screen = get_current_screen();

		return $screen && ( 'pixswipr_slider' === $screen->post_type || 'toplevel_page_pixswipr-lite' === $screen->id );
	}

	/**
	 * Register the stylesheets for the admin area.
	 */
	public function enqueue_styles() {
		// Load on PixSwipr pages only.
		if ( ! $this->is_plugin_screen() ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			$this->plugin_name,
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wp-color-picker' ),
			$this->asset_version( 'assets/css/admin.css' ),
			'all'
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 */
	public function enqueue_scripts() {
		// Load on PixSwipr pages only.
		if ( ! $this->is_plugin_screen() ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script(
			$this->plugin_name,
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			$this->asset_version( 'assets/js/admin.js' ),
			false
		);

		wp_localize_script(
			$this->plugin_name,
			'pixswiprLiteAdmin',
			array(
				'ajax_url'      => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'pixswipr_lite_admin_nonce' ),
				'copied'        => __( 'Copied', 'pixswipr-lite' ),
				'requestFailed' => __( 'Request failed. Please try again.', 'pixswipr-lite' ),
				'noResults'     => __( 'No matching content found.', 'pixswipr-lite' ),
				'searching'     => __( 'Searching…', 'pixswipr-lite' ),
				'selectImage'   => __( 'Select Image', 'pixswipr-lite' ),
				'useImage'      => __( 'Use this image', 'pixswipr-lite' ),
				'beforeImage'   => __( 'Before Image', 'pixswipr-lite' ),
				'afterImage'    => __( 'After Image', 'pixswipr-lite' ),
			)
		);
	}

	/**
	 * Footer text on PixSwipr's own screens.
	 *
	 * @param string $text Core footer text.
	 * @return string
	 */
	public function admin_footer_text( $text ) {
		if ( ! $this->is_plugin_screen() ) {
			return $text;
		}

		return sprintf(
			/* translators: 1: plugin name, 2: review link. */
			esc_html__( 'Enjoyed %1$s? A %2$s helps others find it.', 'pixswipr-lite' ),
			'<strong>PixSwipr Lite</strong>',
			'<a href="' . esc_url( 'https://wordpress.org/support/plugin/pixswipr-lite/reviews/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'review on WordPress.org', 'pixswipr-lite' ) . '</a>'
		);
	}
}
