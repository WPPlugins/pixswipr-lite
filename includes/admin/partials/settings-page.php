<?php
/**
 * Settings Page Template
 *
 * Header with icon and version, tabs addressed by URL, and one grid of cards
 * per tab.
 *
 * Expects $active_tab from PixSwipr_Lite_Settings::render_settings_page().
 *
 * @package PixSwipr_Lite
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

$settings = get_option( 'pixswipr_settings', array() );
$base_url = admin_url( 'admin.php?page=pixswipr-lite' );

$pixswipr_lite_tabs = array(
	'welcome'      => array( 'dashicons-admin-home', __( 'Welcome', 'pixswipr-lite' ) ),
	'general'      => array( 'dashicons-admin-generic', __( 'General', 'pixswipr-lite' ) ),
	'tools'        => array( 'dashicons-database-export', __( 'Tools', 'pixswipr-lite' ) ),
	'support'      => array( 'dashicons-sos', __( 'Support', 'pixswipr-lite' ) ),
	'go_pro'       => array( 'dashicons-star-filled', __( 'Go Pro', 'pixswipr-lite' ) ),
	'more_plugins' => array( 'dashicons-megaphone', __( 'More Plugins', 'pixswipr-lite' ) ),
);

?>

<div class="wrap pixswipr-settings-wrap">
	<div class="pixswipr-settings-header">
		<div class="pixswipr-settings-header-content">
			<div class="pixswipr-settings-header-left">
				<span class="pixswipr-settings-icon">
					<?php // The plugin's own glyph. To go back to the generic WordPress icon, swap the next line for the dashicons-image-flip-horizontal span. ?>
					<?php echo wp_kses( PixSwipr_Lite_Settings::brand_mark(), PixSwipr_Lite_Settings::GLYPH_TAGS ); ?>
				</span>
				<div>
					<h1><?php esc_html_e( 'PixSwipr Settings', 'pixswipr-lite' ); ?></h1>
					<p class="pixswipr-settings-subtitle"><?php esc_html_e( 'Configure your before-after comparison sliders', 'pixswipr-lite' ); ?></p>
				</div>
			</div>
			<div class="pixswipr-settings-header-right">
				<span class="pixswipr-version-badge">v<?php echo esc_html( PIXSWIPR_LITE_VERSION ); ?></span>
			</div>
		</div>
	</div>

	<?php // Core relocates admin notices to sit after this marker — keeps them out of the branded header. ?>
	<hr class="wp-header-end">

	<?php
	// options.php redirects back with settings-updated=true; top-level pages
	// get no automatic confirmation, so surface one here.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag set by core.
	if ( isset( $_GET['settings-updated'] ) ) {
		add_settings_error( 'pixswipr_settings', 'pixswipr_settings_saved', __( 'Settings saved.', 'pixswipr-lite' ), 'success' );
	}
	settings_errors( 'pixswipr_settings' );
	?>

	<nav class="pixswipr-settings-tabs" aria-label="<?php esc_attr_e( 'PixSwipr settings sections', 'pixswipr-lite' ); ?>">
		<?php foreach ( $pixswipr_lite_tabs as $tab_slug => $pixswipr_lite_tab ) : ?>
			<?php $is_active = $active_tab === $tab_slug; ?>
			<a href="<?php echo esc_url( add_query_arg( 'tab', $tab_slug, $base_url ) ); ?>"
				class="pixswipr-tab <?php echo $is_active ? 'active' : ''; ?>"
				<?php echo $is_active ? 'aria-current="page"' : ''; ?>>
				<span class="dashicons <?php echo esc_attr( $pixswipr_lite_tab[0] ); ?>" aria-hidden="true"></span>
				<?php echo esc_html( $pixswipr_lite_tab[1] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="pixswipr-settings-content">

		<?php if ( 'welcome' === $active_tab ) : ?>

			<div class="pixswipr-settings-grid">
				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'Quick Start', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<p class="pixswipr-card-description"><?php esc_html_e( 'Thank you for using PixSwipr Lite. Your first slider is five steps away:', 'pixswipr-lite' ); ?></p>
						<ol class="pixswipr-steps">
							<li><?php esc_html_e( 'Go to PixSwipr → Add New Slider', 'pixswipr-lite' ); ?></li>
							<li><?php esc_html_e( 'Upload your before and after images', 'pixswipr-lite' ); ?></li>
							<li><?php esc_html_e( 'Configure your slider settings', 'pixswipr-lite' ); ?></li>
							<li><?php esc_html_e( 'Copy the generated shortcode', 'pixswipr-lite' ); ?></li>
							<li><?php esc_html_e( 'Paste it anywhere on your site.', 'pixswipr-lite' ); ?></li>
						</ol>
						<div class="pixswipr-card-actions">
							<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pixswipr_slider' ) ); ?>" class="button pixswipr-button-primary">
								<?php esc_html_e( 'Create your first slider', 'pixswipr-lite' ); ?>
							</a>
						</div>
					</div>
				</div>

				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-video-alt3" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'Ways to Use PixSwipr', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<ul class="pixswipr-benefits">
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Shortcode: works in any editor or builder', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Gutenberg: insert the PixSwipr Slider block', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Elementor: drop in the PixSwipr widget', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Galleries: the pixswipr_gallery shortcode or Gallery block', 'pixswipr-lite' ); ?></li>
						</ul>
					</div>
				</div>
			</div>

		<?php elseif ( 'general' === $active_tab ) : ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'pixswipr_settings_group' ); ?>
				<input type="hidden" name="pixswipr_settings[_general_form]" value="1">
				<div class="pixswipr-settings-grid">
					<div class="pixswipr-settings-card">
						<div class="pixswipr-card-header">
							<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
							<h2><?php esc_html_e( 'Default Settings', 'pixswipr-lite' ); ?></h2>
						</div>
						<div class="pixswipr-card-body">
							<p class="pixswipr-card-description"><?php esc_html_e( 'Defaults for new sliders and galleries. Every slider can override any of this.', 'pixswipr-lite' ); ?></p>

							<div class="pixswipr-setting-row">
								<label class="pixswipr-field-label" for="pixswipr_lite_default_template"><?php esc_html_e( 'Default Template Style', 'pixswipr-lite' ); ?></label>
								<select id="pixswipr_lite_default_template" name="pixswipr_settings[default_template]" class="pixswipr-select">
									<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
										<?php $style_value = 'style-' . str_pad( $i, 2, '0', STR_PAD_LEFT ); ?>
										<option value="<?php echo esc_attr( $style_value ); ?>" <?php selected( isset( $settings['default_template'] ) ? $settings['default_template'] : 'style-01', $style_value ); ?>>
											<?php
											/* translators: %d: template style number. */
											echo esc_html( sprintf( __( 'Style %d', 'pixswipr-lite' ), $i ) );
											?>
										</option>
									<?php endfor; ?>
								</select>
								<p class="pixswipr-field-help"><?php esc_html_e( 'The handle and label design new sliders start with.', 'pixswipr-lite' ); ?></p>
							</div>

							<div class="pixswipr-setting-row">
								<label class="pixswipr-field-label" for="pixswipr_lite_default_orientation"><?php esc_html_e( 'Default Orientation', 'pixswipr-lite' ); ?></label>
								<select id="pixswipr_lite_default_orientation" name="pixswipr_settings[default_orientation]" class="pixswipr-select">
									<option value="horizontal" <?php selected( isset( $settings['default_orientation'] ) ? $settings['default_orientation'] : 'horizontal', 'horizontal' ); ?>><?php esc_html_e( 'Horizontal', 'pixswipr-lite' ); ?></option>
									<option value="vertical" <?php selected( isset( $settings['default_orientation'] ) ? $settings['default_orientation'] : 'horizontal', 'vertical' ); ?>><?php esc_html_e( 'Vertical', 'pixswipr-lite' ); ?></option>
								</select>
								<p class="pixswipr-field-help"><?php esc_html_e( 'Which way the comparison handle slides.', 'pixswipr-lite' ); ?></p>
							</div>

							<div class="pixswipr-setting-row">
								<label class="pixswipr-field-label" for="pixswipr_lite_default_columns"><?php esc_html_e( 'Default Gallery Columns', 'pixswipr-lite' ); ?></label>
								<select id="pixswipr_lite_default_columns" name="pixswipr_settings[default_columns]" class="pixswipr-select">
									<option value="2" <?php selected( isset( $settings['default_columns'] ) ? $settings['default_columns'] : '3', '2' ); ?>>2</option>
									<option value="3" <?php selected( isset( $settings['default_columns'] ) ? $settings['default_columns'] : '3', '3' ); ?>>3</option>
									<option value="4" <?php selected( isset( $settings['default_columns'] ) ? $settings['default_columns'] : '3', '4' ); ?>>4</option>
								</select>
								<p class="pixswipr-field-help"><?php esc_html_e( 'Used when a gallery shortcode does not set its own column count.', 'pixswipr-lite' ); ?></p>
							</div>

							<div class="pixswipr-card-actions">
								<button type="submit" class="button pixswipr-button-primary"><?php esc_html_e( 'Save Changes', 'pixswipr-lite' ); ?></button>
							</div>
						</div>
					</div>

					<div class="pixswipr-settings-card">
						<div class="pixswipr-card-header">
							<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
							<h2><?php esc_html_e( 'Image Link Sources', 'pixswipr-lite' ); ?></h2>
						</div>
						<div class="pixswipr-card-body">
							<p class="pixswipr-card-description"><?php esc_html_e( 'Which content the slider link picker can search. Authors can always paste an external URL instead. This only controls what the search offers.', 'pixswipr-lite' ); ?></p>

							<?php
							$pixswipr_lite_enabled_types = PixSwipr_Lite_Settings::link_post_types();
							$pixswipr_lite_all_types     = PixSwipr_Lite_Settings::selectable_post_types( 'objects' );
							?>
							<div class="pixswipr-setting-row">
								<?php foreach ( $pixswipr_lite_all_types as $pixswipr_lite_type ) : ?>
									<label class="pixswipr-toggle-label" style="margin-bottom: 8px;">
										<input type="checkbox" name="pixswipr_settings[link_post_types][]"
											value="<?php echo esc_attr( $pixswipr_lite_type->name ); ?>"
											<?php checked( in_array( $pixswipr_lite_type->name, $pixswipr_lite_enabled_types, true ) ); ?>>
										<span class="pixswipr-toggle-slider" aria-hidden="true"></span>
										<span class="pixswipr-toggle-text">
											<strong><?php echo esc_html( $pixswipr_lite_type->labels->name ); ?></strong>
											<small><?php echo esc_html( $pixswipr_lite_type->name ); ?></small>
										</span>
									</label>
								<?php endforeach; ?>
							</div>

							<div class="pixswipr-card-actions">
								<button type="submit" class="button pixswipr-button-primary"><?php esc_html_e( 'Save Changes', 'pixswipr-lite' ); ?></button>
							</div>
						</div>
					</div>

					</div>
			</form>


		<?php elseif ( 'tools' === $active_tab ) : ?>

			<div class="pixswipr-settings-grid">
				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'Plugin Options', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<form method="post" action="options.php">
							<?php settings_fields( 'pixswipr_settings_group' ); ?>
							<input type="hidden" name="pixswipr_settings[_tools_form]" value="1">

							<div class="pixswipr-setting-row">
								<label class="pixswipr-toggle-label">
									<input type="checkbox" name="pixswipr_settings[preloader]" value="on" <?php checked( isset( $settings['preloader'] ) ? $settings['preloader'] : 'off', 'on' ); ?>>
									<span class="pixswipr-toggle-slider" aria-hidden="true"></span>
									<span class="pixswipr-toggle-text">
										<strong><?php esc_html_e( 'Enable Preloader', 'pixswipr-lite' ); ?></strong>
										<small><?php esc_html_e( 'Show a loading spinner while a slider prepares itself', 'pixswipr-lite' ); ?></small>
									</span>
								</label>
							</div>

							<div class="pixswipr-card-actions">
								<button type="submit" class="button pixswipr-button-primary"><?php esc_html_e( 'Save Changes', 'pixswipr-lite' ); ?></button>
							</div>
						</form>
					</div>
				</div>



				<?php
				$pixswipr_lite_tools     = new PixSwipr_Lite_Tools();
				$pixswipr_lite_beaf_left = $pixswipr_lite_tools->beaf_slider_count();
				if ( $pixswipr_lite_beaf_left ) :
					?>
					<div class="pixswipr-settings-card">
						<div class="pixswipr-card-header">
							<span class="dashicons dashicons-migrate" aria-hidden="true"></span>
							<h2><?php esc_html_e( 'Migrate from BEAF', 'pixswipr-lite' ); ?></h2>
						</div>
						<div class="pixswipr-card-body">
							<p class="pixswipr-card-description">
								<?php
								printf(
									/* translators: %d: number of BEAF sliders found. */
									esc_html( _n( 'Found %d slider created with Ultimate Before After Image Slider & Gallery (BEAF). Migrate it with its pictures, texts, colors and categories. The original is left untouched, and the migrated slider arrives as a draft.', 'Found %d sliders created with Ultimate Before After Image Slider & Gallery (BEAF). Migrate them with their pictures, texts, colors and categories. The originals are left untouched, and every migrated slider arrives as a draft.', $pixswipr_lite_beaf_left, 'pixswipr-lite' ) ),
									(int) $pixswipr_lite_beaf_left
								);
								?>
							</p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="pixswipr_lite_migrate_beaf">
								<?php wp_nonce_field( 'pixswipr_lite_migrate_beaf', 'pixswipr_lite_migrate_nonce' ); ?>
								<div class="pixswipr-card-actions" style="margin-top: 0; padding-top: 0; border-top: 0;">
									<button type="submit" class="button pixswipr-button-primary">
										<?php
										printf(
											/* translators: %d: number of BEAF sliders found. */
											esc_html( _n( 'Migrate %d slider', 'Migrate %d sliders', $pixswipr_lite_beaf_left, 'pixswipr-lite' ) ),
											(int) $pixswipr_lite_beaf_left
										);
										?>
									</button>
								</div>
							</form>
						</div>
					</div>
				<?php endif; ?>

			</div>


		<?php elseif ( 'support' === $active_tab ) : ?>

			<div class="pixswipr-settings-grid pixswipr-settings-grid--thirds">
				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-book" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'Documentation', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<p class="pixswipr-card-description"><?php esc_html_e( 'Guides for every feature, from your first slider to page builder integration.', 'pixswipr-lite' ); ?></p>
						<div class="pixswipr-card-actions">
							<a href="<?php echo esc_url( 'https://www.onlinestorekit.com/docs/pixswipr/' ); ?>" target="_blank" rel="noopener noreferrer" class="button pixswipr-button-secondary"><?php esc_html_e( 'View Docs', 'pixswipr-lite' ); ?></a>
						</div>
					</div>
				</div>

				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-sos" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'Support', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<p class="pixswipr-card-description"><?php esc_html_e( 'Stuck on something? Ask in the plugin&#8217;s support forum on WordPress.org.', 'pixswipr-lite' ); ?></p>
						<div class="pixswipr-card-actions">
							<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/pixswipr-lite/' ); ?>" target="_blank" rel="noopener noreferrer" class="button pixswipr-button-secondary"><?php esc_html_e( 'Get Support', 'pixswipr-lite' ); ?></a>
						</div>
					</div>
				</div>

				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-editor-help" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'FAQ', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<p class="pixswipr-card-description"><?php esc_html_e( 'Quick answers to the questions we hear most often.', 'pixswipr-lite' ); ?></p>
						<div class="pixswipr-card-actions">
							<a href="<?php echo esc_url( 'https://www.onlinestorekit.com/docs/pixswipr/faq/' ); ?>" target="_blank" rel="noopener noreferrer" class="button pixswipr-button-secondary"><?php esc_html_e( 'View FAQ', 'pixswipr-lite' ); ?></a>
						</div>
					</div>
				</div>
			</div>

		<?php elseif ( 'go_pro' === $active_tab ) : ?>

			<div class="pixswipr-settings-grid">
				<div class="pixswipr-settings-card">
					<div class="pixswipr-card-header">
						<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
						<h2><?php esc_html_e( 'PixSwipr', 'pixswipr-lite' ); ?></h2>
					</div>
					<div class="pixswipr-card-body">
						<p class="pixswipr-card-description"><?php esc_html_e( 'PixSwipr is a separate, bigger plugin by the same author. It uses the same sliders, categories and settings, so nothing has to be rebuilt. It adds:', 'pixswipr-lite' ); ?></p>
						<ul class="pixswipr-benefits">
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Timeline comparisons: up to ten labeled, dated stages on one scrubber', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Synchronized zoom and pan, capped at the image&#8217;s own resolution', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'A consent notice for clinical and sensitive photo sets', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'More methods: single-image filter, three-image, and video comparisons', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Fade and diagonal comparison modes', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'All ten template styles, style presets, and per-placement overrides', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Filterable galleries, carousels, and a shortcode generator', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Watermarks, entrance animation, auto-slide and on-scroll modes', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'WooCommerce product-page placement', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Interaction analytics, JSON import and export, custom CSS and JS', 'pixswipr-lite' ); ?></li>
							<li><span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'One year of updates and email support', 'pixswipr-lite' ); ?></li>
						</ul>
						<div class="pixswipr-card-actions">
							<a href="<?php echo esc_url( 'https://www.onlinestorekit.com/pixswipr/' ); ?>" target="_blank" rel="noopener noreferrer" class="button pixswipr-button-primary">
								<?php esc_html_e( 'See everything PixSwipr adds', 'pixswipr-lite' ); ?>
							</a>
						</div>
					</div>
				</div>
			</div>

		<?php elseif ( 'more_plugins' === $active_tab ) : ?>

			<?php PixSwipr_Lite_More_Plugins::render(); ?>

		<?php endif; ?>

	</div>
</div>
