<?php
/**
 * Settings page functionality.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings page functionality.
 */
class PixSwipr_Lite_Settings {

	/**
	 * The wp_kses allowlist for the brand mark — only what the glyph needs.
	 *
	 * `viewbox` is lowercase on purpose: wp_kses lowercases attribute names
	 * before matching, so a `viewBox` entry never matches and the SVG loses
	 * its coordinate system silently.
	 */
	const GLYPH_TAGS = array(
		'svg'    => array(
			'class'       => true,
			'viewbox'     => true,
			'role'        => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'g'      => array(
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'path'   => array(
			'd'    => true,
			'fill' => true,
		),
		'rect'   => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
			'fill'   => true,
		),
		'circle' => array(
			'cx'   => true,
			'cy'   => true,
			'r'    => true,
			'fill' => true,
		),
	);

	/**
	 * The PixSwipr mark for the settings header, drawn from icon.svg.
	 *
	 * Differences from the directory icon are deliberate: the yellow plate is
	 * deleted (the CSS ink tile is the background), the ink viewport frame
	 * inverts to brand yellow (1.37:1 on white becomes 10.07:1 on ink), and
	 * four colors reduce to two — the "before" hill and the divider/handle
	 * turn ink, brand-deep and white drop out entirely. The source clip-paths
	 * are gone too (wp_kses has no clipPath): the before-hill path was cut at
	 * the divider by splitting its Bézier at x=135 and rewriting the points.
	 *
	 * @return string Inline SVG.
	 */
	public static function brand_mark() {
		return '<svg class="pixswipr-brand-mark" viewBox="44 19 168 168" role="img" aria-hidden="true" focusable="false">'
			// The viewport frame, become the light shape on the ink plate.
			. '<rect x="54" y="52" width="148" height="102" rx="12" fill="#ffd957"></rect>'
			// The "before" hill, knocked out of the frame up to the divider.
			. '<path d="M54 154 L54 134 Q82 98 110 122 Q123 133 135 134 L135 154 Z" fill="#262e33"></path>'
			// The sun on the "after" side.
			. '<circle cx="168" cy="82" r="13" fill="#262e33"></circle>'
			// The divider and its drag handle (138.5 is the divider's true centre).
			. '<rect x="135" y="52" width="7" height="102" fill="#262e33"></rect>'
			. '<circle cx="138.5" cy="103" r="29" fill="#262e33"></circle>'
			// The chevrons, knocked back out of the handle.
			. '<g fill="none" stroke="#ffd957" stroke-width="7" stroke-linecap="round" stroke-linejoin="round">'
			. '<path d="M130 93 l-10 10 l10 10"></path>'
			. '<path d="M147 93 l10 10 l-10 10"></path>'
			. '</g>'
			. '</svg>';
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'PixSwipr', 'pixswipr-lite' ),
			__( 'PixSwipr', 'pixswipr-lite' ),
			'manage_options',
			'pixswipr-lite',
			array( $this, 'render_settings_page' ),
			$this->menu_icon(),
			26 // Right after PixMapr (25): the imaging plugins sit together below Comments.
		);

		// WordPress mirrors the parent page as the first submenu item — the
		// duplicate "PixSwipr" entry — unless the *first* add_submenu_page()
		// call reuses the parent slug. Settings is that page, so registering
		// it up front suppresses the copy; the positions below then slot the
		// other pages in above it.
		add_submenu_page(
			'pixswipr-lite',
			__( 'Settings', 'pixswipr-lite' ),
			__( 'Settings', 'pixswipr-lite' ),
			'manage_options',
			'pixswipr-lite',
			array( $this, 'render_settings_page' )
		);

		$position = 0;

		add_submenu_page(
			'pixswipr-lite',
			__( 'All Sliders', 'pixswipr-lite' ),
			__( 'All Sliders', 'pixswipr-lite' ),
			'manage_options',
			'edit.php?post_type=pixswipr_slider',
			'',
			$position++
		);

		add_submenu_page(
			'pixswipr-lite',
			__( 'Add New Slider', 'pixswipr-lite' ),
			__( 'Add New Slider', 'pixswipr-lite' ),
			'manage_options',
			'post-new.php?post_type=pixswipr_slider',
			'',
			$position++
		);

		add_submenu_page(
			'pixswipr-lite',
			__( 'Categories', 'pixswipr-lite' ),
			__( 'Categories', 'pixswipr-lite' ),
			'manage_options',
			'edit-tags.php?taxonomy=pixswipr_category&post_type=pixswipr_slider',
			'',
			$position++
		);
	}

	/**
	 * Admin menu icon as a data URI, with the dashicon as fallback if the
	 * asset is ever missing.
	 *
	 * This is a monochrome silhouette, not the full-color plugin icon:
	 * WordPress rewrites every fill in an SVG menu icon to the admin color
	 * scheme's icon color, so color art arrives flattened anyway.
	 *
	 * @return string
	 */
	private function menu_icon() {
		$svg = file_get_contents( PIXSWIPR_LITE_PLUGIN_DIR . 'assets/images/menu-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin asset.

		if ( ! $svg ) {
			return 'dashicons-image-flip-horizontal';
		}

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Data URI, not obfuscation.
	}

	/**
	 * Post types offered by the slider link picker.
	 *
	 * Defaults to the built-in Posts and Pages; sites with WooCommerce or other
	 * CPT-shipping plugins opt those in from Settings → General.
	 *
	 * @return string[]
	 */
	public static function link_post_types() {
		$settings = get_option( 'pixswipr_settings', array() );

		$types = isset( $settings['link_post_types'] ) && is_array( $settings['link_post_types'] )
			? $settings['link_post_types']
			: array( 'post', 'page' );

		// Never trust stored values: a post type can be deregistered when the
		// plugin that provided it is switched off.
		return array_values( array_intersect( $types, array_keys( self::selectable_post_types() ) ) );
	}

	/**
	 * Post types an author may offer as an image link target.
	 *
	 * The show_in_nav_menus flag is WordPress' own answer to "is this linkable
	 * content", so builder scaffolding like elementor_library stays out of
	 * the picker without this plugin keeping a blocklist of other people's
	 * post types.
	 *
	 * @param string $output 'names' or 'objects'.
	 * @return array Keyed by post type name.
	 */
	public static function selectable_post_types( $output = 'names' ) {
		$types = get_post_types(
			array(
				'public'            => true,
				'show_in_nav_menus' => true,
			),
			$output
		);

		unset( $types['attachment'], $types['pixswipr_slider'] );

		return $types;
	}

	/**
	 * Register settings.
	 */
	public function register_settings() {
		register_setting( 'pixswipr_settings_group', 'pixswipr_settings', array( $this, 'sanitize_settings' ) );
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input The input array.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		// Two forms (General and Tools) save this option, and PixSwipr keeps its
		// own keys in it, so start from the stored value.
		$sanitized = get_option( 'pixswipr_settings', array() );
		$sanitized = is_array( $sanitized ) ? $sanitized : array();

		if ( isset( $input['default_template'] ) ) {
			$template                      = sanitize_key( $input['default_template'] );
			$template                      = PixSwipr_Lite_Supported::style( $template );
			$current                       = isset( $sanitized['default_template'] ) ? $sanitized['default_template'] : '';
			$sanitized['default_template'] = PixSwipr_Lite_Supported::keep( $current, $template, PixSwipr_Lite_Supported::style( $current ) );
		}
		if ( isset( $input['default_orientation'] ) ) {
			$sanitized['default_orientation'] = 'vertical' === $input['default_orientation'] ? 'vertical' : 'horizontal';
		}
		if ( isset( $input['default_columns'] ) ) {
			$columns                      = sanitize_text_field( $input['default_columns'] );
			$sanitized['default_columns'] = in_array( $columns, array( '2', '3', '4' ), true ) ? $columns : '3';
		}
		// Checkboxes: an unchecked box submits nothing, so they can only be
		// interpreted when their form was the one submitted (hidden marker).
		if ( isset( $input['_tools_form'] ) ) {
			$sanitized['preloader'] = isset( $input['preloader'] ) && 'on' === $input['preloader'] ? 'on' : 'off';
		}
		unset( $sanitized['_tools_form'] );

		if ( isset( $input['_general_form'] ) ) {
			// Checkbox group: an unchecked box submits nothing, so this is only
			// interpretable when the General form was the one submitted.
			$types = isset( $input['link_post_types'] ) && is_array( $input['link_post_types'] ) ? $input['link_post_types'] : array();
			$valid = array_keys( self::selectable_post_types() );

			$sanitized['link_post_types'] = array_values(
				array_intersect( array_map( 'sanitize_key', $types ), $valid )
			);
		}
		unset( $sanitized['_general_form'] );

		return $sanitized;
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection, no state change.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'welcome';

		if ( ! in_array( $active_tab, array( 'welcome', 'general', 'tools', 'support', 'go_pro', 'more_plugins' ), true ) ) {
			$active_tab = 'welcome';
		}

		require PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/partials/settings-page.php';
	}
}
