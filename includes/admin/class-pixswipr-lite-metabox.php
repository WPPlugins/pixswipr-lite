<?php
/**
 * Metabox functionality for PixSwipr sliders.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Metabox functionality for PixSwipr sliders.
 */
class PixSwipr_Lite_Metabox {

	/**
	 * Register the link-picker search endpoint.
	 */
	public function register_ajax() {
		add_action( 'wp_ajax_pixswipr_lite_search_content', array( $this, 'ajax_search_content' ) );
	}

	/**
	 * Search enabled post types for the image link picker.
	 */
	public function ajax_search_content() {
		check_ajax_referer( 'pixswipr_lite_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}

		$types = PixSwipr_Lite_Settings::link_post_types();

		if ( ! $types ) {
			wp_send_json_success( array() );
		}

		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';

		$posts = get_posts(
			array(
				'post_type'        => $types,
				'post_status'      => 'publish',
				'posts_per_page'   => 20,
				's'                => $term,
				'orderby'          => 'relevance',
				'suppress_filters' => false,
			)
		);

		$results = array();

		foreach ( $posts as $found ) {
			$type_object = get_post_type_object( $found->post_type );

			$results[] = array(
				'id'    => $found->ID,
				'label' => html_entity_decode( get_the_title( $found ) ? get_the_title( $found ) : '#' . $found->ID, ENT_QUOTES, 'UTF-8' ),
				'type'  => $type_object ? $type_object->labels->singular_name : $found->post_type,
				'url'   => get_permalink( $found ),
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * Register the slider metaboxes.
	 */
	public function add_metaboxes() {
		// Main tabbed metabox.
		add_meta_box(
			'pixswipr_lite_main_settings',
			__( 'Slider Settings', 'pixswipr-lite' ),
			array( $this, 'render_main_metabox' ),
			'pixswipr_slider',
			'normal',
			'high'
		);

		// Shortcode metabox (side).
		add_meta_box(
			'pixswipr_lite_shortcode',
			__( 'Shortcode', 'pixswipr-lite' ),
			array( $this, 'render_shortcode_metabox' ),
			'pixswipr_slider',
			'side',
			'high'
		);
	}

	/**
	 * Render main tabbed metabox.
	 *
	 * @param WP_Post $post The post object.
	 */
	public function render_main_metabox( $post ) {
		wp_nonce_field( 'pixswipr_lite_metabox_nonce', 'pixswipr_lite_metabox_nonce' );

		// Get all data.
		$data = $this->get_metabox_data( $post->ID );
		?>
		<div class="pixswipr-metabox-tabs-wrapper">
			<!-- Tab Navigation -->
			<div class="pixswipr-metabox-tabs-nav">
				<a href="#" class="pixswipr-metabox-tab-link active" data-tab="basic">
					<span class="dashicons dashicons-images-alt2"></span>
					<?php esc_html_e( 'Basic', 'pixswipr-lite' ); ?>
				</a>
				<a href="#" class="pixswipr-metabox-tab-link" data-tab="slider-info">
					<span class="dashicons dashicons-info-outline"></span>
					<?php esc_html_e( 'Slider Info', 'pixswipr-lite' ); ?>
				</a>
				<a href="#" class="pixswipr-metabox-tab-link" data-tab="advanced">
					<span class="dashicons dashicons-admin-generic"></span>
					<?php esc_html_e( 'Advanced', 'pixswipr-lite' ); ?>
				</a>
			</div>

			<!-- Tab Content -->
			<div class="pixswipr-metabox-tabs-content">
				<!-- Basic Tab -->
				<div class="pixswipr-metabox-tab-pane active" id="pixswipr-tab-basic">
					<?php $this->render_images_section( $post, $data ); ?>
				</div>

				<!-- Slider Info Tab -->
				<div class="pixswipr-metabox-tab-pane" id="pixswipr-tab-slider-info">
					<?php $this->render_slider_info_section( $data ); ?>
				</div>

				<!-- Advanced Tab -->
				<div class="pixswipr-metabox-tab-pane" id="pixswipr-tab-advanced">
					<?php $this->render_advanced_section( $data ); ?>
					<?php $this->render_styling_section( $data ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get all metabox data.
	 *
	 * @param int $post_id The post ID.
	 * @return array
	 */
	private function get_metabox_data( $post_id ) {
		$settings            = get_option( 'pixswipr_settings', array() );
		$default_orientation = isset( $settings['default_orientation'] ) ? $settings['default_orientation'] : 'horizontal';
		$default_template    = isset( $settings['default_template'] ) ? $settings['default_template'] : 'style-01';

		return array(
			// Images.
			'before_id'          => get_post_meta( $post_id, '_pixswipr_before_image_id', true ),
			'before_alt'         => get_post_meta( $post_id, '_pixswipr_before_image_alt', true ),
			'before_link'        => get_post_meta( $post_id, '_pixswipr_before_image_link', true ),
			'before_link_target' => get_post_meta( $post_id, '_pixswipr_before_link_target', true ),
			'after_link_target'  => get_post_meta( $post_id, '_pixswipr_after_link_target', true ),
			'before_link_post'   => get_post_meta( $post_id, '_pixswipr_before_link_post', true ),
			'after_link_post'    => get_post_meta( $post_id, '_pixswipr_after_link_post', true ),
			'after_id'           => get_post_meta( $post_id, '_pixswipr_after_image_id', true ),
			'after_alt'          => get_post_meta( $post_id, '_pixswipr_after_image_alt', true ),
			'after_link'         => get_post_meta( $post_id, '_pixswipr_after_image_link', true ),
			// Slider info.
			'title'              => get_post_meta( $post_id, '_pixswipr_title', true ),
			'description'        => get_post_meta( $post_id, '_pixswipr_description', true ),
			'readmore_text'      => get_post_meta( $post_id, '_pixswipr_readmore_text', true ),
			'readmore_link'      => get_post_meta( $post_id, '_pixswipr_readmore_link', true ),
			'readmore_target'    => get_post_meta( $post_id, '_pixswipr_readmore_target', true ) ? get_post_meta( $post_id, '_pixswipr_readmore_target', true ) : '_self',
			'orientation'        => get_post_meta( $post_id, '_pixswipr_orientation', true ) ? get_post_meta( $post_id, '_pixswipr_orientation', true ) : $default_orientation,
			'aspect_mode'        => get_post_meta( $post_id, '_pixswipr_aspect_mode', true ) ? get_post_meta( $post_id, '_pixswipr_aspect_mode', true ) : 'crop',
			'template_style'     => get_post_meta( $post_id, '_pixswipr_template_style', true ) ? get_post_meta( $post_id, '_pixswipr_template_style', true ) : $default_template,
			// Advanced.
			'default_offset'     => '' !== (string) get_post_meta( $post_id, '_pixswipr_default_offset', true ) ? get_post_meta( $post_id, '_pixswipr_default_offset', true ) : '0.5',
			'label_before'       => get_post_meta( $post_id, '_pixswipr_label_before', true ),
			'label_after'        => get_post_meta( $post_id, '_pixswipr_label_after', true ),
			'disable_handle'     => get_post_meta( $post_id, '_pixswipr_disable_handle', true ),
			'fullscreen'         => get_post_meta( $post_id, '_pixswipr_fullscreen', true ),
			'hover_move'         => get_post_meta( $post_id, '_pixswipr_hover_move', true ),
			'click_move'         => get_post_meta( $post_id, '_pixswipr_click_move', true ),
			'show_overlay'       => get_post_meta( $post_id, '_pixswipr_show_overlay', true ),
			'skip_lazy'          => get_post_meta( $post_id, '_pixswipr_skip_lazy', true ),
			'image_link_new_tab' => get_post_meta( $post_id, '_pixswipr_image_link_new_tab', true ) ? get_post_meta( $post_id, '_pixswipr_image_link_new_tab', true ) : 'on',
			// Styling.
			'before_label_bg'    => get_post_meta( $post_id, '_pixswipr_before_label_bg', true ),
			'before_label_color' => get_post_meta( $post_id, '_pixswipr_before_label_color', true ),
			'after_label_bg'     => get_post_meta( $post_id, '_pixswipr_after_label_bg', true ),
			'after_label_color'  => get_post_meta( $post_id, '_pixswipr_after_label_color', true ),
			'handle_color'       => get_post_meta( $post_id, '_pixswipr_handle_color', true ),
			'handle_size'        => get_post_meta( $post_id, '_pixswipr_handle_size', true ),
			'divider_width'      => get_post_meta( $post_id, '_pixswipr_divider_width', true ),
			'label_position'     => get_post_meta( $post_id, '_pixswipr_label_position', true ) ? get_post_meta( $post_id, '_pixswipr_label_position', true ) : 'inside',
			'overlay_color'      => get_post_meta( $post_id, '_pixswipr_overlay_color', true ),
			'overlay_opacity'    => get_post_meta( $post_id, '_pixswipr_overlay_opacity', true ),
			'slider_width'       => get_post_meta( $post_id, '_pixswipr_slider_width', true ),
			'slider_height'      => get_post_meta( $post_id, '_pixswipr_slider_height', true ),
			'slider_alignment'   => get_post_meta( $post_id, '_pixswipr_slider_alignment', true ),
			// Slider Info Styling.
			'heading_font_size'  => get_post_meta( $post_id, '_pixswipr_heading_font_size', true ),
			'heading_alignment'  => get_post_meta( $post_id, '_pixswipr_heading_alignment', true ),
			'heading_color'      => get_post_meta( $post_id, '_pixswipr_heading_color', true ),
			'desc_font_size'     => get_post_meta( $post_id, '_pixswipr_desc_font_size', true ),
			'desc_alignment'     => get_post_meta( $post_id, '_pixswipr_desc_alignment', true ),
			'desc_color'         => get_post_meta( $post_id, '_pixswipr_desc_color', true ),
			'btn_color'          => get_post_meta( $post_id, '_pixswipr_btn_color', true ),
			'btn_hover_color'    => get_post_meta( $post_id, '_pixswipr_btn_hover_color', true ),
			'btn_bg_color'       => get_post_meta( $post_id, '_pixswipr_btn_bg_color', true ),
			'btn_hover_bg_color' => get_post_meta( $post_id, '_pixswipr_btn_hover_bg_color', true ),
			'btn_font_size'      => get_post_meta( $post_id, '_pixswipr_btn_font_size', true ),
			'btn_border_radius'  => get_post_meta( $post_id, '_pixswipr_btn_border_radius', true ),
			'btn_padding_tb'     => get_post_meta( $post_id, '_pixswipr_btn_padding_tb', true ),
			'btn_padding_lr'     => get_post_meta( $post_id, '_pixswipr_btn_padding_lr', true ),
			'btn_width'          => get_post_meta( $post_id, '_pixswipr_btn_width', true ),
			'btn_alignment'      => get_post_meta( $post_id, '_pixswipr_btn_alignment', true ),
		);
	}

	/**
	 * Render images section.
	 *
	 * @param WP_Post $post The post object.
	 * @param array   $data The metabox data.
	 */
	private function render_images_section( $post, $data ) {
		$before_url = $data['before_id'] ? wp_get_attachment_url( $data['before_id'] ) : '';
		$after_url  = $data['after_id'] ? wp_get_attachment_url( $data['after_id'] ) : '';
		?>
		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Image Configuration', 'pixswipr-lite' ); ?></h3>

			<!-- 2 Images Method -->
			<div class="pixswipr-method-fields">
				<?php $this->render_aspect_notice( $data ); ?>
				<div class="pixswipr-image-cards">
					<!-- Before Image Card -->
					<div class="pixswipr-image-card">
						<div class="pixswipr-image-card-preview">
							<div class="pixswipr-image-preview" id="pixswipr_lite_before_image_id_preview">
								<?php if ( $before_url ) : ?>
									<img src="<?php echo esc_url( $before_url ); ?>">
								<?php else : ?>
									<div class="pixswipr-image-placeholder">
										<span class="dashicons dashicons-format-image"></span>
										<span><?php esc_html_e( 'Before Image', 'pixswipr-lite' ); ?></span>
									</div>
								<?php endif; ?>
							</div>
							<input type="hidden" name="pixswipr_lite_before_image_id" id="pixswipr_lite_before_image_id"
								value="<?php echo esc_attr( $data['before_id'] ); ?>">
							<div class="pixswipr-image-actions">
								<button type="button" class="button button-primary pixswipr-upload-btn"
									data-field="before_image_id"><?php esc_html_e( 'Upload', 'pixswipr-lite' ); ?></button>
								<button type="button" class="button pixswipr-remove-btn" data-field="before_image_id"
									id="pixswipr_lite_before_image_id_remove" <?php echo $before_url ? '' : 'style="display:none;"'; ?>><?php esc_html_e( 'Remove', 'pixswipr-lite' ); ?></button>
							</div>
						</div>
						<div class="pixswipr-image-card-fields">
							<div class="pixswipr-field">
								<label><?php esc_html_e( 'Alt Text', 'pixswipr-lite' ); ?></label>
								<input type="text" name="pixswipr_lite_before_image_alt"
									value="<?php echo esc_attr( $data['before_alt'] ); ?>"
									placeholder="<?php esc_attr_e( 'Describe the before image', 'pixswipr-lite' ); ?>">
							</div>
							<?php $this->render_link_field( 'before', $data ); ?>
							<div class="pixswipr-field">
								<label><?php esc_html_e( 'Open Link In', 'pixswipr-lite' ); ?></label>
								<select name="pixswipr_lite_before_link_target">
									<option value="" <?php selected( $data['before_link_target'], '' ); ?>><?php esc_html_e( 'Slider default', 'pixswipr-lite' ); ?></option>
									<option value="new" <?php selected( $data['before_link_target'], 'new' ); ?>><?php esc_html_e( 'New tab', 'pixswipr-lite' ); ?></option>
									<option value="same" <?php selected( $data['before_link_target'], 'same' ); ?>><?php esc_html_e( 'Same tab', 'pixswipr-lite' ); ?></option>
								</select>
							</div>
						</div>
					</div>

					<!-- After Image Card -->
					<div class="pixswipr-image-card">
						<div class="pixswipr-image-card-preview">
							<div class="pixswipr-image-preview" id="pixswipr_lite_after_image_id_preview">
								<?php if ( $after_url ) : ?>
									<img src="<?php echo esc_url( $after_url ); ?>">
								<?php else : ?>
									<div class="pixswipr-image-placeholder">
										<span class="dashicons dashicons-format-image"></span>
										<span><?php esc_html_e( 'After Image', 'pixswipr-lite' ); ?></span>
									</div>
								<?php endif; ?>
							</div>
							<input type="hidden" name="pixswipr_lite_after_image_id" id="pixswipr_lite_after_image_id"
								value="<?php echo esc_attr( $data['after_id'] ); ?>">
							<div class="pixswipr-image-actions">
								<button type="button" class="button button-primary pixswipr-upload-btn"
									data-field="after_image_id"><?php esc_html_e( 'Upload', 'pixswipr-lite' ); ?></button>
								<button type="button" class="button pixswipr-remove-btn" data-field="after_image_id"
									id="pixswipr_lite_after_image_id_remove" <?php echo $after_url ? '' : 'style="display:none;"'; ?>><?php esc_html_e( 'Remove', 'pixswipr-lite' ); ?></button>
							</div>
						</div>
						<div class="pixswipr-image-card-fields">
							<div class="pixswipr-field">
								<label><?php esc_html_e( 'Alt Text', 'pixswipr-lite' ); ?></label>
								<input type="text" name="pixswipr_lite_after_image_alt"
									value="<?php echo esc_attr( $data['after_alt'] ); ?>"
									placeholder="<?php esc_attr_e( 'Describe the after image', 'pixswipr-lite' ); ?>">
							</div>
							<?php $this->render_link_field( 'after', $data ); ?>
							<div class="pixswipr-field">
								<label><?php esc_html_e( 'Open Link In', 'pixswipr-lite' ); ?></label>
								<select name="pixswipr_lite_after_link_target">
									<option value="" <?php selected( $data['after_link_target'], '' ); ?>><?php esc_html_e( 'Slider default', 'pixswipr-lite' ); ?></option>
									<option value="new" <?php selected( $data['after_link_target'], 'new' ); ?>><?php esc_html_e( 'New tab', 'pixswipr-lite' ); ?></option>
									<option value="same" <?php selected( $data['after_link_target'], 'same' ); ?>><?php esc_html_e( 'Same tab', 'pixswipr-lite' ); ?></option>
								</select>
							</div>
						</div>
					</div>
				</div>
			</div>

					</div>
		<?php
	}

	/**
	 * Aspect ratio of an attachment, or 0 when it cannot be determined.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return float
	 */
	private function attachment_aspect( $attachment_id ) {
		if ( ! $attachment_id ) {
			return 0.0;
		}

		$meta = wp_get_attachment_metadata( (int) $attachment_id );

		if ( empty( $meta['width'] ) || empty( $meta['height'] ) ) {
			return 0.0;
		}

		return (float) $meta['width'] / (float) $meta['height'];
	}

	/**
	 * Warn, at authoring time, when the two images are different shapes.
	 *
	 * This is the only moment the mismatch is cheap to fix. Left to render
	 * time it becomes either a crop the author did not choose or a pair of
	 * pictures that do not line up, and either way they find out from a
	 * visitor rather than from us.
	 *
	 * @param array $data Metabox data.
	 */
	private function render_aspect_notice( $data ) {
		$before = $this->attachment_aspect( $data['before_id'] );
		$after  = $this->attachment_aspect( $data['after_id'] );

		// 2% covers rounding and the odd off-by-one crop; anything wider than
		// that is visible in the frame.
		$mismatched = $before && $after && abs( $before - $after ) / max( $before, $after ) > 0.02;
		?>
		<div class="pixswipr-aspect-notice" data-pixswipr-aspect-notice <?php echo $mismatched ? '' : 'hidden'; ?>>
			<span class="dashicons dashicons-warning" aria-hidden="true"></span>
			<span class="pixswipr-aspect-notice__text">
				<?php esc_html_e( 'These two images are different shapes, so they cannot fill the same frame exactly. "Mismatched Image Shapes" on the Slider Info tab decides what happens. By default the after image is cropped to match.', 'pixswipr-lite' ); ?>
			</span>
		</div>
		<?php
	}

	/**
	 * Sanitize an image link.
	 *
	 * The link field doubles as a content search box, so a term the author
	 * typed but never turned into a pick can reach save. esc_url_raw() would
	 * happily turn "tes" into "http://tes", so anything without a scheme has
	 * to at least look like a domain before it is accepted.
	 *
	 * @param string $value Raw, unslashed field value.
	 * @return string Safe URL, or an empty string.
	 */
	private function sanitize_link( $value ) {
		$value = trim( $value );

		if ( '' === $value ) {
			return '';
		}

		if ( ! preg_match( '~^([a-z][a-z0-9+.-]*:|/|#)~i', $value ) ) {
			if ( ! preg_match( '~^[\w-]+(\.[\w-]+)+~', $value ) ) {
				return '';
			}

			$value = 'https://' . $value;
		}

		return esc_url_raw( $value );
	}

	/**
	 * Render one side's image link: search site content, or paste a URL. A link
	 * chosen from content stores the post ID as well, so it survives a slug change.
	 *
	 * @param string $side Either 'before' or 'after'.
	 * @param array  $data Metabox data from get_metabox_data().
	 */
	private function render_link_field( $side, $data ) {
		$link       = $data[ $side . '_link' ];
		$linked_id  = (int) $data[ $side . '_link_post' ];
		$can_search = (bool) PixSwipr_Lite_Settings::link_post_types();
		$field_id   = 'pixswipr_lite_' . $side . '_image_link';
		?>
		<div class="pixswipr-field pixswipr-link-field" data-side="<?php echo esc_attr( $side ); ?>"
			data-search="<?php echo $can_search ? '1' : '0'; ?>">
			<label for="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Link URL', 'pixswipr-lite' ); ?></label>

			<div class="pixswipr-link-control">
				<span class="dashicons dashicons-admin-links pixswipr-link-control-icon" aria-hidden="true"></span>

				<?php // Deliberately type="text": the field doubles as a search box, and type="url" would fail native validation on a search term inside a hidden tab, blocking the save with no visible error. ?>
				<input type="text" id="<?php echo esc_attr( $field_id ); ?>"
					name="<?php echo esc_attr( $field_id ); ?>"
					class="pixswipr-link-url"
					value="<?php echo esc_url( $link ); ?>"
					autocomplete="off"
					<?php if ( $can_search ) : ?>
						role="combobox" aria-expanded="false" aria-autocomplete="list"
						aria-controls="<?php echo esc_attr( $field_id . '_results' ); ?>"
					<?php endif; ?>
					placeholder="<?php echo esc_attr( $can_search ? __( 'Search your content, or paste a URL', 'pixswipr-lite' ) : __( 'https://example.com', 'pixswipr-lite' ) ); ?>">

				<button type="button" class="pixswipr-link-clear" <?php echo $link ? '' : 'hidden'; ?>>
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Clear link', 'pixswipr-lite' ); ?></span>
				</button>

				<ul class="pixswipr-link-results" id="<?php echo esc_attr( $field_id . '_results' ); ?>" role="listbox" hidden></ul>
			</div>

			<input type="hidden" class="pixswipr-link-post"
				name="pixswipr_lite_<?php echo esc_attr( $side ); ?>_link_post"
				value="<?php echo esc_attr( $linked_id ? $linked_id : '' ); ?>">

			<p class="pixswipr-link-linked" <?php echo $linked_id ? '' : 'hidden'; ?>>
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<span class="pixswipr-link-linked-title"><?php echo esc_html( $linked_id && ( 'publish' === get_post_status( $linked_id ) || current_user_can( 'read_post', $linked_id ) ) ? get_the_title( $linked_id ) : '' ); ?></span>
			</p>

			<p class="pixswipr-field-hint">
				<?php
				echo esc_html(
					$can_search
					? __( 'Type to search your site, or paste an external URL.', 'pixswipr-lite' )
					: __( 'Paste the URL this image should link to.', 'pixswipr-lite' )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render slider info section.
	 *
	 * @param array $data The metabox data.
	 */
	private function render_slider_info_section( $data ) {
		?>
		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Display Settings', 'pixswipr-lite' ); ?></h3>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Orientation', 'pixswipr-lite' ); ?></label>
					<select name="pixswipr_lite_orientation">
						<option value="horizontal" <?php selected( $data['orientation'], 'horizontal' ); ?>>
							<?php esc_html_e( 'Horizontal', 'pixswipr-lite' ); ?>
						</option>
						<option value="vertical" <?php selected( $data['orientation'], 'vertical' ); ?>>
							<?php esc_html_e( 'Vertical', 'pixswipr-lite' ); ?>
						</option>
					</select>
				</div>
				<div class="pixswipr-field">
					<label for="pixswipr_lite_aspect_mode"><?php esc_html_e( 'Mismatched Image Shapes', 'pixswipr-lite' ); ?></label>
					<select id="pixswipr_lite_aspect_mode" name="pixswipr_lite_aspect_mode">
						<option value="crop" <?php selected( $data['aspect_mode'], 'crop' ); ?>>
							<?php esc_html_e( 'Crop to match the before image', 'pixswipr-lite' ); ?>
						</option>
						<option value="fit" <?php selected( $data['aspect_mode'], 'fit' ); ?>>
							<?php esc_html_e( 'Fit both, with bars', 'pixswipr-lite' ); ?>
						</option>
						<option value="none" <?php selected( $data['aspect_mode'], 'none' ); ?>>
							<?php esc_html_e( 'Leave them as they are', 'pixswipr-lite' ); ?>
						</option>
					</select>
					<p class="pixswipr-field-hint"><?php esc_html_e( 'Only applies when the two images are different shapes. A comparison needs both pictures to fill the same area, so cropping is the default. Fitting keeps every pixel but the images no longer line up.', 'pixswipr-lite' ); ?></p>
				</div>
			</div>

			<div class="pixswipr-field">
				<label><?php esc_html_e( 'Template Style', 'pixswipr-lite' ); ?></label>
				<ul class="pixswipr-style-picker">
					<?php
					for ( $i = 1; $i <= 3; $i++ ) :
						$style_value = 'style-' . str_pad( $i, 2, '0', STR_PAD_LEFT );
						$style_image = 'style' . $i . '.png';
							/* translators: %d: template style number. */
							$style_label = sprintf( __( 'Style %d', 'pixswipr-lite' ), $i );
						?>
						<li>
							<label>
								<input type="radio" name="pixswipr_lite_template_style" value="<?php echo esc_attr( $style_value ); ?>" <?php checked( $data['template_style'], $style_value ); ?>>
								<img src="<?php echo esc_url( add_query_arg( 'ver', PIXSWIPR_LITE_VERSION, PIXSWIPR_LITE_PLUGIN_URL . 'assets/images/' . $style_image ) ); ?>" alt="<?php echo esc_attr( $style_label ); ?>">
								<span><?php echo esc_html( $style_label ); ?></span>
							</label>
						</li>
					<?php endfor; ?>
				</ul>
				<p class="description"><?php esc_html_e( 'Three handle and label designs. Every style supports both orientations.', 'pixswipr-lite' ); ?></p>
			</div>
		</div>

		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Slider Information', 'pixswipr-lite' ); ?></h3>

			<div class="pixswipr-field">
				<label><?php esc_html_e( 'Title', 'pixswipr-lite' ); ?></label>
				<input type="text" name="pixswipr_lite_title" value="<?php echo esc_attr( $data['title'] ); ?>"
					placeholder="<?php esc_attr_e( 'Optional title shown above the slider', 'pixswipr-lite' ); ?>">
			</div>
			<div class="pixswipr-field">
				<label><?php esc_html_e( 'Description', 'pixswipr-lite' ); ?></label>
				<textarea name="pixswipr_lite_description" rows="4"
					placeholder="<?php esc_attr_e( 'Optional description shown above the slider', 'pixswipr-lite' ); ?>"><?php echo esc_textarea( $data['description'] ); ?></textarea>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Read More Text', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_readmore_text" value="<?php echo esc_attr( $data['readmore_text'] ); ?>"
						placeholder="<?php esc_attr_e( 'Read More', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Read More Link', 'pixswipr-lite' ); ?></label>
					<input type="text" inputmode="url" name="pixswipr_lite_readmore_link" value="<?php echo esc_url( $data['readmore_link'] ); ?>"
						placeholder="<?php esc_attr_e( 'https://example.com', 'pixswipr-lite' ); ?>">
				</div>
			</div>
			<div class="pixswipr-field">
				<label><?php esc_html_e( 'Link Target', 'pixswipr-lite' ); ?></label>
				<select name="pixswipr_lite_readmore_target">
					<option value="_self" <?php selected( $data['readmore_target'], '_self' ); ?>>
						<?php esc_html_e( 'Same Window', 'pixswipr-lite' ); ?>
					</option>
					<option value="_blank" <?php selected( $data['readmore_target'], '_blank' ); ?>>
						<?php esc_html_e( 'New Tab', 'pixswipr-lite' ); ?>
					</option>
				</select>
			</div>
		</div>

		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Slider Info Styling Options', 'pixswipr-lite' ); ?></h3>

			<h4 class="pixswipr-subsection-header"><?php esc_html_e( 'Title Styling', 'pixswipr-lite' ); ?></h4>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Font Size', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_heading_font_size"
						value="<?php echo esc_attr( $data['heading_font_size'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 24px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Alignment', 'pixswipr-lite' ); ?></label>
					<select name="pixswipr_lite_heading_alignment">
						<option value="" <?php selected( $data['heading_alignment'], '' ); ?>>
							<?php esc_html_e( 'Default', 'pixswipr-lite' ); ?>
						</option>
						<option value="left" <?php selected( $data['heading_alignment'], 'left' ); ?>>
							<?php esc_html_e( 'Left', 'pixswipr-lite' ); ?>
						</option>
						<option value="center" <?php selected( $data['heading_alignment'], 'center' ); ?>>
							<?php esc_html_e( 'Center', 'pixswipr-lite' ); ?>
						</option>
						<option value="right" <?php selected( $data['heading_alignment'], 'right' ); ?>>
							<?php esc_html_e( 'Right', 'pixswipr-lite' ); ?>
						</option>
					</select>
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_heading_color" value="<?php echo esc_attr( $data['heading_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#333333">
				</div>
			</div>

			<h4 class="pixswipr-subsection-header"><?php esc_html_e( 'Description Styling', 'pixswipr-lite' ); ?></h4>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Font Size', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_desc_font_size" value="<?php echo esc_attr( $data['desc_font_size'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 16px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Alignment', 'pixswipr-lite' ); ?></label>
					<select name="pixswipr_lite_desc_alignment">
						<option value="" <?php selected( $data['desc_alignment'], '' ); ?>>
							<?php esc_html_e( 'Default', 'pixswipr-lite' ); ?>
						</option>
						<option value="left" <?php selected( $data['desc_alignment'], 'left' ); ?>>
							<?php esc_html_e( 'Left', 'pixswipr-lite' ); ?>
						</option>
						<option value="center" <?php selected( $data['desc_alignment'], 'center' ); ?>>
							<?php esc_html_e( 'Center', 'pixswipr-lite' ); ?>
						</option>
						<option value="right" <?php selected( $data['desc_alignment'], 'right' ); ?>>
							<?php esc_html_e( 'Right', 'pixswipr-lite' ); ?>
						</option>
					</select>
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_desc_color" value="<?php echo esc_attr( $data['desc_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#666666">
				</div>
			</div>

			<h4 class="pixswipr-subsection-header"><?php esc_html_e( 'Button Styling', 'pixswipr-lite' ); ?></h4>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_color" value="<?php echo esc_attr( $data['btn_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#ffffff">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Text Hover Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_hover_color" value="<?php echo esc_attr( $data['btn_hover_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#ffffff">
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Background Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_bg_color" value="<?php echo esc_attr( $data['btn_bg_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#ec3130">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Hover Background', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_hover_bg_color"
						value="<?php echo esc_attr( $data['btn_hover_bg_color'] ); ?>" class="pixswipr-color-picker"
						data-default-color="#c72726">
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Font Size', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_font_size" value="<?php echo esc_attr( $data['btn_font_size'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 14px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Border Radius', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_border_radius"
						value="<?php echo esc_attr( $data['btn_border_radius'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 4px', 'pixswipr-lite' ); ?>">
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Padding (Top/Bottom)', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_padding_tb" value="<?php echo esc_attr( $data['btn_padding_tb'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 12px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Padding (Left/Right)', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_padding_lr" value="<?php echo esc_attr( $data['btn_padding_lr'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 24px', 'pixswipr-lite' ); ?>">
				</div>
			</div>
			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Button Width', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_btn_width" value="<?php echo esc_attr( $data['btn_width'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., auto, 100%, 200px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Button Alignment', 'pixswipr-lite' ); ?></label>
					<select name="pixswipr_lite_btn_alignment">
						<option value="" <?php selected( $data['btn_alignment'], '' ); ?>>
							<?php esc_html_e( 'Default', 'pixswipr-lite' ); ?>
						</option>
						<option value="left" <?php selected( $data['btn_alignment'], 'left' ); ?>>
							<?php esc_html_e( 'Left', 'pixswipr-lite' ); ?>
						</option>
						<option value="center" <?php selected( $data['btn_alignment'], 'center' ); ?>>
							<?php esc_html_e( 'Center', 'pixswipr-lite' ); ?>
						</option>
						<option value="right" <?php selected( $data['btn_alignment'], 'right' ); ?>>
							<?php esc_html_e( 'Right', 'pixswipr-lite' ); ?>
						</option>
					</select>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render advanced section.
	 *
	 * @param array $data The metabox data.
	 */
	private function render_advanced_section( $data ) {
		?>
		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Slider Behavior', 'pixswipr-lite' ); ?></h3>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Default Offset', 'pixswipr-lite' ); ?></label>
					<input type="number" name="pixswipr_lite_default_offset" value="<?php echo esc_attr( $data['default_offset'] ); ?>"
						min="0" max="1" step="any" placeholder="0.5">
					<p class="pixswipr-field-hint"><?php esc_html_e( '0 = left, 0.5 = center, 1 = right', 'pixswipr-lite' ); ?></p>
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Before Label', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_label_before" value="<?php echo esc_attr( $data['label_before'] ); ?>"
						placeholder="<?php esc_attr_e( 'Before', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'After Label', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_label_after" value="<?php echo esc_attr( $data['label_after'] ); ?>"
						placeholder="<?php esc_attr_e( 'After', 'pixswipr-lite' ); ?>">
				</div>
			</div>

			<div class="pixswipr-toggles">
				<?php
				$toggles = array(
					'hover_move'         => array(
						'label' => __( 'Move on Hover', 'pixswipr-lite' ),
						'desc'  => __( 'Move slider handle on mouse hover', 'pixswipr-lite' ),
					),
					'click_move'         => array(
						'label' => __( 'Click to Move', 'pixswipr-lite' ),
						'desc'  => __( 'Click anywhere to reposition handle', 'pixswipr-lite' ),
					),
					'image_link_new_tab' => array(
						'label' => __( 'Image Links in New Tab', 'pixswipr-lite' ),
						'desc'  => __( 'Open the before/after image links in a new browser tab', 'pixswipr-lite' ),
					),
					'show_overlay'       => array(
						'label' => __( 'Show Overlay', 'pixswipr-lite' ),
						'desc'  => __( 'Show the two labels, and the overlay color on hover', 'pixswipr-lite' ),
					),
					'fullscreen'         => array(
						'label' => __( 'Fullscreen Button', 'pixswipr-lite' ),
						'desc'  => __( 'Enable fullscreen mode', 'pixswipr-lite' ),
					),
					'disable_handle'     => array(
						'label' => __( 'Disable Handle', 'pixswipr-lite' ),
						'desc'  => __( 'Hide the slider handle', 'pixswipr-lite' ),
					),
					'skip_lazy'          => array(
						'label' => __( 'Skip Lazy Load', 'pixswipr-lite' ),
						'desc'  => __( 'Disable lazy loading for images', 'pixswipr-lite' ),
					),
				);

				foreach ( $toggles as $key => $toggle ) :
					$checked = 'on' === $data[ $key ];
					?>
					<div class="pixswipr-toggle-field">
						<div class="pixswipr-toggle-info">
							<span class="label"><?php echo esc_html( $toggle['label'] ); ?></span>
							<span class="description"><?php echo esc_html( $toggle['desc'] ); ?></span>
						</div>
						<label class="pixswipr-toggle">
							<input type="checkbox" name="pixswipr_lite_<?php echo esc_attr( $key ); ?>" <?php checked( $checked ); ?>>
							<span class="pixswipr-toggle-slider"></span>
						</label>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render styling section.
	 *
	 * @param array $data The metabox data.
	 */
	private function render_styling_section( $data ) {
		?>
		<div class="pixswipr-section">
			<h3 class="pixswipr-section-header"><?php esc_html_e( 'Styling Options', 'pixswipr-lite' ); ?></h3>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Slider Width', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_slider_width" value="<?php echo esc_attr( $data['slider_width'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 100% or 600px', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Slider Height', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_slider_height" value="<?php echo esc_attr( $data['slider_height'] ); ?>"
						placeholder="<?php esc_attr_e( 'e.g., 400px (empty = natural)', 'pixswipr-lite' ); ?>">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Alignment', 'pixswipr-lite' ); ?></label>
					<select name="pixswipr_lite_slider_alignment">
						<option value="" <?php selected( $data['slider_alignment'], '' ); ?>>
							<?php esc_html_e( 'Default', 'pixswipr-lite' ); ?>
						</option>
						<option value="left" <?php selected( $data['slider_alignment'], 'left' ); ?>>
							<?php esc_html_e( 'Left', 'pixswipr-lite' ); ?>
						</option>
						<option value="center" <?php selected( $data['slider_alignment'], 'center' ); ?>>
							<?php esc_html_e( 'Center', 'pixswipr-lite' ); ?>
						</option>
						<option value="right" <?php selected( $data['slider_alignment'], 'right' ); ?>>
							<?php esc_html_e( 'Right', 'pixswipr-lite' ); ?>
						</option>
					</select>
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Handle Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_handle_color" value="<?php echo esc_attr( $data['handle_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#ffffff">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Overlay Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_overlay_color" value="<?php echo esc_attr( $data['overlay_color'] ); ?>"
						class="pixswipr-color-picker" data-default-color="#000000">
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label for="pixswipr_lite_handle_size"><?php esc_html_e( 'Handle Size', 'pixswipr-lite' ); ?></label>
					<input type="number" id="pixswipr_lite_handle_size" name="pixswipr_lite_handle_size" min="16" max="120" step="1"
						value="<?php echo esc_attr( $data['handle_size'] ); ?>" placeholder="38">
					<p class="pixswipr-field-hint"><?php esc_html_e( 'Diameter of the drag handle, 16 to 120px. Empty uses the style default.', 'pixswipr-lite' ); ?></p>
				</div>
				<div class="pixswipr-field">
					<label for="pixswipr_lite_divider_width"><?php esc_html_e( 'Divider Thickness', 'pixswipr-lite' ); ?></label>
					<input type="number" id="pixswipr_lite_divider_width" name="pixswipr_lite_divider_width" min="1" max="20" step="1"
						value="<?php echo esc_attr( $data['divider_width'] ); ?>" placeholder="3">
					<p class="pixswipr-field-hint"><?php esc_html_e( 'Thickness of the line running from the handle, 1 to 20px.', 'pixswipr-lite' ); ?></p>
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label for="pixswipr_lite_label_position"><?php esc_html_e( 'Label Position', 'pixswipr-lite' ); ?></label>
					<select id="pixswipr_lite_label_position" name="pixswipr_lite_label_position">
						<option value="inside" <?php selected( $data['label_position'], 'inside' ); ?>><?php esc_html_e( 'Over the image', 'pixswipr-lite' ); ?></option>
						<option value="outside" <?php selected( $data['label_position'], 'outside' ); ?>><?php esc_html_e( 'Below the image', 'pixswipr-lite' ); ?></option>
					</select>
					<p class="pixswipr-field-hint"><?php esc_html_e( 'Below the image keeps the labels readable on busy photos. Needs "Show Overlay" on.', 'pixswipr-lite' ); ?></p>
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Overlay Opacity', 'pixswipr-lite' ); ?></label>
					<div class="pixswipr-range-field">
						<input type="range" name="pixswipr_lite_overlay_opacity"
							value="<?php echo esc_attr( '' !== (string) $data['overlay_opacity'] ? $data['overlay_opacity'] : '0.5' ); ?>" min="0"
							max="1" step="0.1" class="pixswipr-range-slider">
						<span
							class="pixswipr-range-value"><?php echo esc_html( '' !== (string) $data['overlay_opacity'] ? $data['overlay_opacity'] : '0.5' ); ?></span>
					</div>
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Before Label Background', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_before_label_bg" value="<?php echo esc_attr( $data['before_label_bg'] ); ?>"
						class="pixswipr-color-picker">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'After Label Background', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_after_label_bg" value="<?php echo esc_attr( $data['after_label_bg'] ); ?>"
						class="pixswipr-color-picker">
				</div>
			</div>

			<div class="pixswipr-field-group">
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'Before Label Text Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_before_label_color" value="<?php echo esc_attr( $data['before_label_color'] ); ?>"
						class="pixswipr-color-picker">
				</div>
				<div class="pixswipr-field">
					<label><?php esc_html_e( 'After Label Text Color', 'pixswipr-lite' ); ?></label>
					<input type="text" name="pixswipr_lite_after_label_color" value="<?php echo esc_attr( $data['after_label_color'] ); ?>"
						class="pixswipr-color-picker">
				</div>
			</div>

		</div>
		<?php
	}

	/**
	 * Render shortcode metabox.
	 *
	 * @param WP_Post $post The post object.
	 */
	public function render_shortcode_metabox( $post ) {
		if ( 'auto-draft' !== $post->post_status ) {
			$shortcode = '[pixswipr id="' . $post->ID . '"]';
			?>
			<div class="pixswipr-shortcode-box">
				<div class="pixswipr-shortcode-label"><?php esc_html_e( 'Copy & Paste', 'pixswipr-lite' ); ?></div>
				<input type="text" readonly value="<?php echo esc_attr( $shortcode ); ?>" class="pixswipr-shortcode-input">
				<button type="button"
					class="button button-primary pixswipr-copy-shortcode"><?php esc_html_e( 'Copy Shortcode', 'pixswipr-lite' ); ?></button>
			</div>
			<?php
		} else {
			?>
			<p class="pixswipr-save-notice"><?php esc_html_e( 'Save the slider to generate shortcode.', 'pixswipr-lite' ); ?></p>
			<?php
		}
	}

	/**
	 * Save metabox data.
	 *
	 * @param int $post_id The post ID.
	 */
	public function save_metabox_data( $post_id ) {
		// Check nonce.
		if ( ! isset( $_POST['pixswipr_lite_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pixswipr_lite_metabox_nonce'] ) ), 'pixswipr_lite_metabox_nonce' ) ) {
			return;
		}

		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Check post type.
		if ( 'pixswipr_slider' !== get_post_type( $post_id ) ) {
			return;
		}

		// Handle geometry: clamped to the same bounds the renderer enforces, so
		// a hand-edited value cannot push the handle off its own image.
		foreach ( array(
			'handle_size'   => array( 16, 120 ),
			'divider_width' => array( 1, 20 ),
		) as $geo_field => $geo_bounds ) {
			if ( ! isset( $_POST[ 'pixswipr_lite_' . $geo_field ] ) ) {
				continue;
			}

			$geo_value = sanitize_text_field( wp_unslash( $_POST[ 'pixswipr_lite_' . $geo_field ] ) );

			if ( '' === $geo_value ) {
				delete_post_meta( $post_id, '_pixswipr_' . $geo_field );
				continue;
			}

			update_post_meta( $post_id, '_pixswipr_' . $geo_field, max( $geo_bounds[0], min( $geo_bounds[1], absint( $geo_value ) ) ) );
		}

		if ( isset( $_POST['pixswipr_lite_aspect_mode'] ) ) {
			$aspect = sanitize_key( wp_unslash( $_POST['pixswipr_lite_aspect_mode'] ) );
			update_post_meta( $post_id, '_pixswipr_aspect_mode', in_array( $aspect, array( 'crop', 'fit', 'none' ), true ) ? $aspect : 'crop' );
		}

		if ( isset( $_POST['pixswipr_lite_label_position'] ) ) {
			$label_pos = sanitize_key( wp_unslash( $_POST['pixswipr_lite_label_position'] ) );
			update_post_meta( $post_id, '_pixswipr_label_position', 'outside' === $label_pos ? 'outside' : 'inside' );
		}

		// Linked content IDs. Only ids of an enabled, published post type are
		// kept, so a stale or hand-edited value cannot smuggle in a link to
		// something the author was never offered.
		$allowed_link_types = PixSwipr_Lite_Settings::link_post_types();

		foreach ( array( 'before', 'after' ) as $link_side ) {
			$field = 'pixswipr_lite_' . $link_side . '_link_post';

			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}

			$linked_id = absint( $_POST[ $field ] );

			if ( $linked_id && ( ! in_array( get_post_type( $linked_id ), $allowed_link_types, true ) || 'publish' !== get_post_status( $linked_id ) ) ) {
				$linked_id = 0;
			}

			if ( $linked_id ) {
				update_post_meta( $post_id, '_pixswipr_' . $link_side . '_link_post', $linked_id );
			} else {
				delete_post_meta( $post_id, '_pixswipr_' . $link_side . '_link_post' );
			}
		}

		// Per-link target overrides (empty = follow the slider-level toggle).
		foreach ( array( 'before_link_target', 'after_link_target' ) as $target_field ) {
			if ( isset( $_POST[ 'pixswipr_lite_' . $target_field ] ) ) {
				$target_value = sanitize_key( wp_unslash( $_POST[ 'pixswipr_lite_' . $target_field ] ) );
				update_post_meta( $post_id, '_pixswipr_' . $target_field, in_array( $target_value, array( 'new', 'same' ), true ) ? $target_value : '' );
			}
		}

		// Save image data.
		foreach ( array( 'before', 'after' ) as $side ) {
			if ( isset( $_POST[ 'pixswipr_lite_' . $side . '_image_id' ] ) ) {
				$image_id = absint( $_POST[ 'pixswipr_lite_' . $side . '_image_id' ] );
				update_post_meta( $post_id, '_pixswipr_' . $side . '_image_id', $image_id ? $image_id : '' );
			}
			if ( isset( $_POST[ 'pixswipr_lite_' . $side . '_image_alt' ] ) ) {
				update_post_meta( $post_id, '_pixswipr_' . $side . '_image_alt', sanitize_text_field( wp_unslash( $_POST[ 'pixswipr_lite_' . $side . '_image_alt' ] ) ) );
			}
			if ( isset( $_POST[ 'pixswipr_lite_' . $side . '_image_link' ] ) && is_string( $_POST[ 'pixswipr_lite_' . $side . '_image_link' ] ) ) {
				// The field doubles as a search box: sanitize_link() refuses a search term and runs everything else through esc_url_raw().
				update_post_meta( $post_id, '_pixswipr_' . $side . '_image_link', $this->sanitize_link( wp_strip_all_tags( wp_unslash( $_POST[ 'pixswipr_lite_' . $side . '_image_link' ] ), true ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_link() ends in esc_url_raw().
			}
		}

		// Save slider info.
		if ( isset( $_POST['pixswipr_lite_title'] ) ) {
			update_post_meta( $post_id, '_pixswipr_title', sanitize_text_field( wp_unslash( $_POST['pixswipr_lite_title'] ) ) );
		}
		if ( isset( $_POST['pixswipr_lite_description'] ) && is_string( $_POST['pixswipr_lite_description'] ) ) {
			update_post_meta( $post_id, '_pixswipr_description', wp_kses_post( wp_unslash( $_POST['pixswipr_lite_description'] ) ) );
		}
		if ( isset( $_POST['pixswipr_lite_readmore_text'] ) ) {
			update_post_meta( $post_id, '_pixswipr_readmore_text', sanitize_text_field( wp_unslash( $_POST['pixswipr_lite_readmore_text'] ) ) );
		}
		if ( isset( $_POST['pixswipr_lite_readmore_link'] ) && is_string( $_POST['pixswipr_lite_readmore_link'] ) ) {
			update_post_meta( $post_id, '_pixswipr_readmore_link', esc_url_raw( wp_unslash( $_POST['pixswipr_lite_readmore_link'] ) ) );
		}
		if ( isset( $_POST['pixswipr_lite_readmore_target'] ) ) {
			$target = sanitize_key( wp_unslash( $_POST['pixswipr_lite_readmore_target'] ) );
			update_post_meta( $post_id, '_pixswipr_readmore_target', '_blank' === $target ? '_blank' : '_self' );
		}
		if ( isset( $_POST['pixswipr_lite_orientation'] ) ) {
			$orientation = PixSwipr_Lite_Supported::orientation( sanitize_key( wp_unslash( $_POST['pixswipr_lite_orientation'] ) ) );
			$current     = (string) get_post_meta( $post_id, '_pixswipr_orientation', true );
			update_post_meta( $post_id, '_pixswipr_orientation', PixSwipr_Lite_Supported::keep( $current, $orientation, PixSwipr_Lite_Supported::orientation( $current ) ) );
		}
		if ( isset( $_POST['pixswipr_lite_template_style'] ) ) {
			update_post_meta( $post_id, '_pixswipr_template_style', PixSwipr_Lite_Supported::style( sanitize_key( wp_unslash( $_POST['pixswipr_lite_template_style'] ) ) ) );
		}

		// Save advanced config.
		$advanced_fields = array(
			'default_offset',
			'label_before',
			'label_after',
		);

		foreach ( $advanced_fields as $field ) {
			if ( ! isset( $_POST[ 'pixswipr_lite_' . $field ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $_POST[ 'pixswipr_lite_' . $field ] ) );
			if ( 'default_offset' === $field ) {
				$value = (string) min( 1, max( 0, floatval( $value ) ) );
			}
			update_post_meta( $post_id, '_pixswipr_' . $field, $value );
		}

		// Save toggle fields.
		$toggle_fields = array(
			'image_link_new_tab',
			'disable_handle',
			'fullscreen',
			'hover_move',
			'click_move',
			'show_overlay',
			'skip_lazy',
		);

		foreach ( $toggle_fields as $field ) {
			$value = isset( $_POST[ 'pixswipr_lite_' . $field ] ) ? 'on' : 'off';
			update_post_meta( $post_id, '_pixswipr_' . $field, $value );
		}

		// Save styling fields.
		foreach ( array( 'before_label_bg', 'before_label_color', 'after_label_bg', 'after_label_color', 'handle_color', 'overlay_color', 'heading_color', 'desc_color', 'btn_color', 'btn_hover_color', 'btn_bg_color', 'btn_hover_bg_color' ) as $field ) {
			if ( isset( $_POST[ 'pixswipr_lite_' . $field ] ) && is_string( $_POST[ 'pixswipr_lite_' . $field ] ) ) {
				update_post_meta( $post_id, '_pixswipr_' . $field, (string) sanitize_hex_color( wp_unslash( $_POST[ 'pixswipr_lite_' . $field ] ) ) );
			}
		}

		foreach ( array( 'slider_width', 'slider_height', 'heading_font_size', 'desc_font_size', 'btn_font_size', 'btn_padding_tb', 'btn_padding_lr', 'btn_border_radius', 'btn_width' ) as $field ) {
			if ( isset( $_POST[ 'pixswipr_lite_' . $field ] ) ) {
				update_post_meta( $post_id, '_pixswipr_' . $field, sanitize_text_field( wp_unslash( $_POST[ 'pixswipr_lite_' . $field ] ) ) );
			}
		}

		foreach ( array( 'slider_alignment', 'heading_alignment', 'desc_alignment', 'btn_alignment' ) as $field ) {
			if ( isset( $_POST[ 'pixswipr_lite_' . $field ] ) ) {
				$alignment = sanitize_key( wp_unslash( $_POST[ 'pixswipr_lite_' . $field ] ) );
				update_post_meta( $post_id, '_pixswipr_' . $field, in_array( $alignment, array( 'left', 'center', 'right' ), true ) ? $alignment : '' );
			}
		}

		if ( isset( $_POST['pixswipr_lite_overlay_opacity'] ) ) {
			update_post_meta( $post_id, '_pixswipr_overlay_opacity', (string) min( 1, max( 0, (float) sanitize_text_field( wp_unslash( $_POST['pixswipr_lite_overlay_opacity'] ) ) ) ) );
		}
	}
}
