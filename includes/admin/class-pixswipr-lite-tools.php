<?php
/**
 * Slider tools: import from Ultimate Before After Image Slider & Gallery (BEAF).
 *
 * The import needs the manage capability and a nonce, and runs through
 * admin-post. It only reads the BEAF sliders: every slider it makes is a new
 * draft, and nothing is written to the originals.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Slider tools.
 */
class PixSwipr_Lite_Tools {

	/**
	 * BEAF's text fields and where they go.
	 */
	const TEXT_FIELDS = array(
		'bafg_before_label'                       => 'label_before',
		'bafg_after_label'                        => 'label_after',
		'before_img_alt'                          => 'before_image_alt',
		'after_img_alt'                           => 'after_image_alt',
		'bafg_width'                              => 'slider_width',
		'bafg_height'                             => 'slider_height',
		'bafg_slider_title'                       => 'title',
		'bafg_readmore_text'                      => 'readmore_text',
		'bafg_slider_info_heading_font_size'      => 'heading_font_size',
		'bafg_slider_info_desc_font_size'         => 'desc_font_size',
		'bafg_slider_info_readmore_font_size'     => 'btn_font_size',
		'bafg_slider_info_readmore_border_radius' => 'btn_border_radius',
		'bafg_slider_info_readmore_button_padding_top_bottom' => 'btn_padding_tb',
		'bafg_slider_info_readmore_button_padding_left_right' => 'btn_padding_lr',
	);

	/**
	 * BEAF's color fields and where they go.
	 */
	const COLOR_FIELDS = array(
		'bafg_handle_color'                          => 'handle_color',
		'bafg_overlay_color'                         => 'overlay_color',
		'bafg_before_label_background'               => 'before_label_bg',
		'bafg_before_label_color'                    => 'before_label_color',
		'bafg_after_label_background'                => 'after_label_bg',
		'bafg_after_label_color'                     => 'after_label_color',
		'bafg_slider_info_heading_font_color'        => 'heading_color',
		'bafg_slider_info_desc_font_color'           => 'desc_color',
		'bafg_slider_info_readmore_font_color'       => 'btn_color',
		'bafg_slider_info_readmore_hover_font_color' => 'btn_hover_color',
		'bafg_slider_info_readmore_bg_color'         => 'btn_bg_color',
		'bafg_slider_info_readmore_hover_bg_color'   => 'btn_hover_bg_color',
	);

	/**
	 * BEAF's switches and where they go.
	 */
	const SWITCH_FIELDS = array(
		// BEAF's key is named no_overlay but stores "show the overlay?".
		'bafg_no_overlay'           => 'show_overlay',
		'bafg_move_slider_on_hover' => 'hover_move',
		'bafg_click_to_move'        => 'click_move',
		'bafg_slide_handle'         => 'disable_handle',
		'bafg_popup_preview'        => 'fullscreen',
		'skip_lazy_load'            => 'skip_lazy',
	);

	/**
	 * BEAF's alignments and where they go.
	 */
	const ALIGN_FIELDS = array(
		'bafg_slider_alignment'               => 'slider_alignment',
		'bafg_slider_info_heading_alignment'  => 'heading_alignment',
		'bafg_slider_info_desc_alignment'     => 'desc_alignment',
		'bafg_slider_info_readmore_alignment' => 'btn_alignment',
	);

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'admin_post_pixswipr_lite_migrate_beaf', array( $this, 'handle_migrate_beaf' ) );
		add_action( 'admin_notices', array( $this, 'render_notices' ) );
	}

	/**
	 * BEAF sliders that have no imported copy yet.
	 *
	 * Reads the `bafg` post type directly, so the import works whether or not
	 * BEAF is still active.
	 *
	 * @param array $args Extra query arguments.
	 * @return WP_Query
	 */
	private function pending_beaf_sliders( $args ) {
		$imported = get_posts(
			array(
				'post_type'      => 'pixswipr_slider',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_pixswipr_migrated_from', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off tools screen.
				// An empty copy does not count: older PixSwipr versions made them from current BEAF sliders.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-off tools screen.
					array(
						'key'     => '_pixswipr_before_image_id',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		$sources = array();

		foreach ( $imported as $slider_id ) {
			$sources[] = (int) get_post_meta( $slider_id, '_pixswipr_migrated_from', true );
		}

		return new WP_Query(
			array_merge(
				array(
					'post_type'    => 'bafg',
					'post_status'  => 'any',
					'post__not_in' => array_filter( $sources ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- One-off tools screen.
				),
				$args
			)
		);
	}

	/**
	 * Count BEAF sliders not yet imported.
	 *
	 * @return int
	 */
	public function beaf_slider_count() {
		$query = $this->pending_beaf_sliders(
			array(
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Import BEAF sliders as new drafts.
	 */
	public function handle_migrate_beaf() {
		check_admin_referer( 'pixswipr_lite_migrate_beaf', 'pixswipr_lite_migrate_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to migrate sliders.', 'pixswipr-lite' ), '', array( 'response' => 403 ) );
		}

		// BEAF's taxonomy exists only while BEAF is active. Registering it for
		// this request lets the category lookup work either way.
		if ( ! taxonomy_exists( 'bafg_gallery' ) ) {
			register_taxonomy( 'bafg_gallery', 'bafg', array( 'public' => false ) );
		}

		$migrated = 0;
		$skipped  = 0;

		foreach ( $this->pending_beaf_sliders( array( 'posts_per_page' => -1 ) )->posts as $source ) {
			if ( $this->migrate_beaf_post( $source ) ) {
				++$migrated;
			} else {
				++$skipped;
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'pixswipr_lite_notice'  => $migrated || $skipped ? 'migrate_done' : 'migrate_none',
					'pixswipr_lite_count'   => $migrated,
					'pixswipr_lite_skipped' => $skipped,
				),
				admin_url( 'admin.php?page=pixswipr-lite&tab=tools' )
			)
		);
		exit;
	}

	/**
	 * Import one BEAF slider.
	 *
	 * @param WP_Post $source BEAF slider.
	 * @return bool Whether a slider was created.
	 */
	private function migrate_beaf_post( $source ) {
		// Current BEAF versions keep everything in one array, older ones in a
		// meta field each. The names are the same.
		$stored = get_post_meta( $source->ID, 'beaf_meta', true );
		$beaf   = static function ( $key ) use ( $source, $stored ) {
			$value = is_array( $stored ) && isset( $stored[ $key ] ) ? $stored[ $key ] : get_post_meta( $source->ID, $key, true );

			return is_scalar( $value ) ? (string) $value : '';
		};

		// A comparison needs two pictures. Without them there is nothing to
		// import, and the slider stays on the list.
		$before_id = $this->attachment_by_url( $beaf( 'bafg_before_image' ) );
		$after_id  = $before_id ? $this->attachment_by_url( $beaf( 'bafg_after_image' ) ) : 0;

		if ( ! $before_id || ! $after_id ) {
			return false;
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => 'pixswipr_slider',
				'post_status' => 'draft',
				'post_title'  => $source->post_title ? $source->post_title : __( 'Migrated slider', 'pixswipr-lite' ),
			),
			true
		);

		if ( is_wp_error( $new_id ) ) {
			return false;
		}

		$offset = $beaf( 'bafg_default_offset' );
		$meta   = array(
			'before_image_id'   => $before_id,
			'after_image_id'    => $after_id,
			'template_style'    => PixSwipr_Lite_Supported::style( str_replace( 'design-', 'style-0', $beaf( 'bafg_before_after_style' ) ) ),
			'orientation'       => PixSwipr_Lite_Supported::orientation( $beaf( 'bafg_image_styles' ) ),
			'default_offset'    => '' === $offset ? '0.5' : (string) min( 1, max( 0, floatval( $offset ) ) ),
			'description'       => wp_kses_post( $beaf( 'bafg_slider_description' ) ),
			'before_image_link' => esc_url_raw( $beaf( 'before_image_link' ) ),
			'after_image_link'  => esc_url_raw( $beaf( 'after_image_link' ) ),
			'readmore_link'     => esc_url_raw( $beaf( 'bafg_readmore_link' ) ),
			'readmore_target'   => 'new_tab' === $beaf( 'bafg_readmore_link_target' ) ? '_blank' : '_self',
			'migrated_from'     => $source->ID,
		);

		foreach ( self::TEXT_FIELDS as $from => $to ) {
			$meta[ $to ] = sanitize_text_field( $beaf( $from ) );
		}

		foreach ( self::COLOR_FIELDS as $from => $to ) {
			$meta[ $to ] = (string) sanitize_hex_color( $beaf( $from ) );
		}

		foreach ( self::SWITCH_FIELDS as $from => $to ) {
			$meta[ $to ] = in_array( $beaf( $from ), array( 'yes', 'true', 'on', '1' ), true ) ? 'on' : 'off';
		}

		foreach ( self::ALIGN_FIELDS as $from => $to ) {
			$meta[ $to ] = in_array( $beaf( $from ), array( 'left', 'center', 'right' ), true ) ? $beaf( $from ) : '';
		}

		// BEAF shows its own text when none is set.
		if ( $meta['readmore_link'] && ! $meta['readmore_text'] ) {
			$meta['readmore_text'] = __( 'Read More', 'pixswipr-lite' );
		}

		foreach ( $meta as $key => $value ) {
			update_post_meta( $new_id, '_pixswipr_' . $key, $value );
		}

		// Categories carry over by name.
		$terms = wp_get_object_terms( $source->ID, 'bafg_gallery', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			wp_set_object_terms( $new_id, array_map( 'sanitize_text_field', $terms ), 'pixswipr_category' );
		}

		return true;
	}

	/**
	 * The attachment behind a picture's address, downloading the picture into
	 * the media library when it is not there yet.
	 *
	 * @param string $url Image URL.
	 * @return int Attachment ID, or 0.
	 */
	private function attachment_by_url( $url ) {
		$url = esc_url_raw( $url );

		if ( ! preg_match( '~^https?://~i', $url ) ) {
			return 0;
		}

		$attachment_id = attachment_url_to_postid( $url );

		if ( ! $attachment_id ) {
			// WordPress notes where a downloaded picture came from.
			$downloads = get_posts(
				array(
					'post_type'   => 'attachment',
					'numberposts' => 1,
					'fields'      => 'ids',
					'meta_key'    => '_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-off import.
					'meta_value'  => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One-off import.
				)
			);

			if ( $downloads ) {
				return (int) $downloads[0];
			}

			$downloaded    = media_sideload_image( $url, 0, null, 'id' );
			$attachment_id = is_wp_error( $downloaded ) ? 0 : (int) $downloaded;
		}

		return $attachment_id;
	}

	/**
	 * Render the result of an import, carried through the redirect, on the
	 * plugin's settings screen and nowhere else.
	 */
	public function render_notices() {
		$screen = get_current_screen();

		if ( ! $screen || 'toplevel_page_pixswipr-lite' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only: a fixed code and two numbers.
		$code    = isset( $_GET['pixswipr_lite_notice'] ) ? sanitize_key( wp_unslash( $_GET['pixswipr_lite_notice'] ) ) : '';
		$count   = isset( $_GET['pixswipr_lite_count'] ) ? absint( $_GET['pixswipr_lite_count'] ) : 0;
		$skipped = isset( $_GET['pixswipr_lite_skipped'] ) ? absint( $_GET['pixswipr_lite_skipped'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $code, array( 'migrate_done', 'migrate_none' ), true ) ) {
			return;
		}

		$lines = array();

		if ( 'migrate_none' === $code ) {
			$lines[] = __( 'No BEAF sliders left to migrate.', 'pixswipr-lite' );
		} elseif ( $count ) {
			/* translators: %d: number of migrated sliders. */
			$lines[] = sprintf( _n( '%d BEAF slider migrated as a draft.', '%d BEAF sliders migrated as drafts.', $count, 'pixswipr-lite' ), $count );
		}

		if ( $skipped ) {
			/* translators: %d: number of sliders that could not be migrated. */
			$lines[] = sprintf( _n( '%d BEAF slider was skipped, because its before and after picture could not both be found.', '%d BEAF sliders were skipped, because their before and after pictures could not both be found.', $skipped, 'pixswipr-lite' ), $skipped );
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $skipped || 'migrate_none' === $code ? 'warning' : 'success' ),
			esc_html( implode( ' ', $lines ) )
		);
	}
}
