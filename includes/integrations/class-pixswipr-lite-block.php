<?php
/**
 * Gutenberg block: pixswipr/slider.
 *
 * A dynamic (server-rendered) block wrapping the [pixswipr] shortcode, so
 * the block and the shortcode can never render differently. The editor
 * script is plain JavaScript with no build step.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/integrations
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Gutenberg block registration.
 */
class PixSwipr_Lite_Block {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor_preview_styles' ) );
	}

	/**
	 * Register the block type and its editor script.
	 */
	public function register_block() {
		wp_register_script(
			'pixswipr-block',
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-data', 'wp-i18n' ),
			PIXSWIPR_LITE_VERSION,
			true
		);
		wp_set_script_translations( 'pixswipr-block', 'pixswipr-lite' );

		register_block_type(
			'pixswipr/slider',
			array(
				'api_version'     => 3,
				'editor_script'   => 'pixswipr-block',
				'render_callback' => array( $this, 'render' ),
				'attributes'      => array(
					'sliderId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
			)
		);

		/*
		 * The gallery is a dynamic block over the same shortcode renderer as
		 * the slider block. The carousel block is for compatibility: content
		 * made with PixSwipr may carry it, and it renders as a gallery grid.
		 */
		register_block_type(
			'pixswipr/gallery',
			array(
				'api_version'     => 3,
				'editor_script'   => 'pixswipr-block',
				'render_callback' => array( $this, 'render_gallery' ),
				'attributes'      => array(
					'category' => array(
						'type'    => 'string',
						'default' => 'all',
					),
					'columns'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'maxItems' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'showInfo' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);

		register_block_type(
			'pixswipr/carousel',
			array(
				'api_version'     => 3,
				'render_callback' => array( $this, 'render_gallery' ),
				'attributes'      => array(
					'category' => array(
						'type'    => 'string',
						'default' => 'all',
					),
					'maxItems' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'showInfo' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	/**
	 * Map the gallery block's attributes to the shortcode's.
	 *
	 * The shortcodes predate the blocks and take strings — 'true'/'false' for
	 * booleans and '' rather than 0 for "no limit". Converting here keeps that
	 * quirk in one place instead of in every render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @param array $keys       Attribute name => shortcode att name.
	 * @return array
	 */
	private function to_shortcode_atts( $attributes, $keys ) {
		$atts = array();

		foreach ( $keys as $attr => $att ) {
			if ( ! isset( $attributes[ $attr ] ) ) {
				continue;
			}

			$value = $attributes[ $attr ];

			if ( is_bool( $value ) ) {
				$value = $value ? 'true' : 'false';
			} elseif ( 'max_items' === $att ) {
				$value = $value > 0 ? (string) absint( $value ) : '';
			} else {
				$value = (string) $value;
			}

			$atts[ $att ] = $value;
		}

		return $atts;
	}

	/**
	 * Server render callback for the gallery block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_gallery( $attributes ) {
		$shortcode = new PixSwipr_Lite_Shortcode();

		$atts = $this->to_shortcode_atts(
			$attributes,
			array(
				'category' => 'category',
				'columns'  => 'columns',
				'maxItems' => 'max_items',
				'showInfo' => 'show_info',
			)
		);

		// An empty columns value must not reach the shortcode: shortcode_atts
		// would take it literally and override the site default with nothing.
		if ( isset( $atts['columns'] ) && '' === $atts['columns'] ) {
			unset( $atts['columns'] );
		}

		return $shortcode->render_gallery( $atts );
	}

	/**
	 * Server render callback — delegates to the shortcode renderer.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$slider_id = isset( $attributes['sliderId'] ) ? absint( $attributes['sliderId'] ) : 0;

		if ( ! $slider_id ) {
			return '';
		}

		$shortcode = new PixSwipr_Lite_Shortcode();

		return $shortcode->render_slider( array( 'id' => $slider_id ) );
	}

	/**
	 * Make the frontend stylesheet available inside the block editor so
	 * ServerSideRender previews look like the real thing.
	 */
	public function enqueue_editor_preview_styles() {
		if ( ! is_admin() ) {
			return;
		}

		wp_enqueue_style(
			'pixswipr-lite',
			PIXSWIPR_LITE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			PIXSWIPR_LITE_VERSION
		);
	}
}
