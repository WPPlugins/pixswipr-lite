<?php
/**
 * Shortcode functionality.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/public
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Shortcode functionality.
 */
class PixSwipr_Lite_Shortcode {

	/**
	 * Register shortcodes.
	 *
	 * The last two are compatibility tags: content made with PixSwipr may carry
	 * them, and they render as a gallery grid here.
	 */
	public function register_shortcodes() {
		add_shortcode( 'pixswipr', array( $this, 'render_slider' ) );
		add_shortcode( 'pixswipr_gallery', array( $this, 'render_gallery' ) );
		add_shortcode( 'pixswipr_gallery_filterable', array( $this, 'render_gallery' ) );
		add_shortcode( 'pixswipr_carousel', array( $this, 'render_gallery' ) );
	}

	/**
	 * Render individual slider.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_slider( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => '',
			),
			$atts,
			'pixswipr'
		);

		if ( empty( $atts['id'] ) ) {
			return '';
		}

		$post_id = absint( $atts['id'] );
		$post    = get_post( $post_id );

		if ( ! $post || 'pixswipr_slider' !== $post->post_type ) {
			return '';
		}

		// Unpublished and password-protected sliders render only for users who can edit them.
		if ( ( 'publish' !== $post->post_status || post_password_required( $post ) ) && ! current_user_can( 'edit_post', $post_id ) ) {
			return '';
		}

		PixSwipr_Lite_Public::enqueue_assets();

		// A slider that never had a style saved — imported, or created before
		// the setting existed — follows the site default; everything else is
		// resolved to one of the three shipped styles.
		$stored_style = (string) get_post_meta( $post_id, '_pixswipr_template_style', true );

		if ( '' === $stored_style ) {
			$settings     = get_option( 'pixswipr_settings', array() );
			$stored_style = isset( $settings['default_template'] ) ? $settings['default_template'] : '';
		}

		$template_style = PixSwipr_Lite_Supported::style( $stored_style );

		// All styles share one canonical renderer (the visual differences are
		// CSS design classes). A per-style file — in the theme's pixswipr/
		// folder or in the plugin — overrides it.
		$template_file = $this->locate_template_file( 'styles/' . $template_style . '.php' );
		if ( ! file_exists( $template_file ) ) {
			$template_file = $this->locate_template_file( 'styles/style-01.php' );
		}

		ob_start();
		require $template_file;

		/**
		 * Filters a rendered slider's HTML.
		 *
		 * @since 1.0.0
		 *
		 * @param string $html    Rendered slider markup.
		 * @param int    $post_id Slider ID.
		 * @param array  $atts    Resolved shortcode attributes.
		 */
		return apply_filters( 'pixswipr/slider/output', ob_get_clean(), $post_id, $atts ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Public filter name shared with PixSwipr.
	}

	/**
	 * Resolve a template file, letting themes override it from a pixswipr/
	 * folder (e.g. your-theme/pixswipr/styles/style-01.php).
	 *
	 * @param string $relative Path relative to the plugin's templates dir.
	 * @return string Absolute path.
	 */
	private function locate_template_file( $relative ) {
		$theme_file = locate_template( 'pixswipr/' . $relative );

		return $theme_file ? $theme_file : PIXSWIPR_LITE_PLUGIN_DIR . 'templates/' . $relative;
	}

	/**
	 * Render basic gallery.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_gallery( $atts ) {
		$settings = get_option( 'pixswipr_settings', array() );

		$atts = shortcode_atts(
			array(
				'category'  => 'all',
				'columns'   => isset( $settings['default_columns'] ) ? $settings['default_columns'] : '3',
				'max_items' => '',
				'show_info' => 'false',
			),
			$atts,
			'pixswipr_gallery'
		);

		PixSwipr_Lite_Public::enqueue_assets();

		ob_start();
		require $this->locate_template_file( 'gallery/basic.php' );

		/**
		 * Filters a rendered gallery's HTML.
		 *
		 * @since 1.0.0
		 *
		 * @param string $html Rendered gallery markup.
		 * @param array  $atts Resolved shortcode attributes.
		 */
		return apply_filters( 'pixswipr/gallery/output', ob_get_clean(), $atts ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Public filter name shared with PixSwipr.
	}
}
