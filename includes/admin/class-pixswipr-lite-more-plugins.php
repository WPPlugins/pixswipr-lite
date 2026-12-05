<?php
/**
 * The More Plugins settings tab: other plugins by the same author.
 *
 * One tab the admin chooses to open, with plain links. Each card reflects what
 * the site already has: an installed plugin links to the Plugins screen, and an
 * active one says so.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin list and rendering.
 */
class PixSwipr_Lite_More_Plugins {

	/**
	 * Tab slug (sanitize_key form, used in ?tab=).
	 */
	const TAB = 'more_plugins';

	/**
	 * The plugins to list.
	 *
	 * Keys per entry:
	 *   name        (string) Plugin name (not translatable — it is a name).
	 *   description (string) One line, in the plugin's own words.
	 *   icon        (string) File in assets/images/more-plugins/.
	 *   slug        (string) WordPress.org slug, and the install directory name.
	 *   wporg       (string) WordPress.org listing, if it is released there.
	 *   landing     (string) Online Store Kit page.
	 *   product     (string) Online Store Kit product page.
	 *
	 * @return array<int, array>
	 */
	public static function plugins() {
		$plugins = array(
			array(
				'name'        => 'OneClick Chat to Order',
				'description' => __( 'Transform your WooCommerce store with seamless WhatsApp integration. Enable customers to order products instantly via WhatsApp with enhanced features.', 'pixswipr-lite' ),
				'icon'        => 'oneclick-chat-to-order.png',
				'slug'        => 'oneclick-whatsapp-order',
				'wporg'       => 'https://wordpress.org/plugins/oneclick-whatsapp-order/',
				'landing'     => 'https://www.onlinestorekit.com/oneclick-chat-to-order/',
			),
			array(
				'name'        => 'OneClick WP Hello',
				'description' => __( 'Make your audience contact you directly and easily on WhatsApp with a single click.', 'pixswipr-lite' ),
				'icon'        => 'oneclick-whatsapp-hello.png',
				'slug'        => 'oneclick-whatsapp-hello',
				'wporg'       => 'https://wordpress.org/plugins/oneclick-whatsapp-hello/',
			),
			array(
				'name'        => 'Indonesian Banks for WooCommerce',
				'description' => __( 'Manual bank transfer payment methods for Indonesian banks and e-wallets. Zero transaction fees, money straight into your own account, live in five minutes, no gateway registration required.', 'pixswipr-lite' ),
				'icon'        => 'indonesian-banks.png',
				'slug'        => 'indonesian-banks-for-woocommerce-free-version',
				'wporg'       => 'https://wordpress.org/plugins/indonesian-banks-for-woocommerce-free-version/',
				'landing'     => 'https://www.onlinestorekit.com/indonesian-banks-for-woocommerce/',
			),
			array(
				'name'        => 'External Marketplace Buttons',
				'description' => __( 'Display customizable external marketplace buttons on WooCommerce product pages. Add URLs to Amazon, eBay, Shopee, Tokopedia, and 15+ other marketplaces.', 'pixswipr-lite' ),
				'icon'        => 'external-marketplace-buttons.png',
				'slug'        => 'external-marketplace-buttons',
				'landing'     => 'https://www.onlinestorekit.com/external-marketplace-buttons/',
				'product'     => 'https://www.onlinestorekit.com/kit/external-marketplace-buttons/',
			),
			array(
				'name'        => 'WP MyLinks',
				'description' => __( 'Easily build your own micro landing page showing all the links you want to share to engage your audience. Use your own brand, link it anywhere.', 'pixswipr-lite' ),
				'icon'        => 'wp-mylinks.png',
				'slug'        => 'wp-mylinks',
				'wporg'       => 'https://wordpress.org/plugins/wp-mylinks/',
				'landing'     => 'https://www.onlinestorekit.com/wp-mylinks/',
			),
			array(
				'name'        => 'PixMapr',
				'description' => __( 'Interactive image hotspots for WordPress. Draw polygon, circle and rectangle regions over any image and attach content, links or WooCommerce products to them.', 'pixswipr-lite' ),
				'icon'        => 'pixmapr.png',
				'slug'        => 'pixmapr',
				'landing'     => 'https://www.onlinestorekit.com/pixmapr/',
				'product'     => 'https://www.onlinestorekit.com/kit/pixmapr/',
			),
		);

		/**
		 * Filter the cross-promoted plugin list.
		 *
		 * @param array $plugins Plugin definitions.
		 */
		return apply_filters( 'pixswipr_lite_more_plugins', $plugins );
	}

	/**
	 * Find an installed plugin by its directory name.
	 *
	 * Matching on the directory rather than a hard-coded main file means a
	 * plugin that renames its bootstrap still resolves.
	 *
	 * @param string $slug Plugin directory name.
	 * @return string Plugin basename, or '' when not installed.
	 */
	protected static function installed_file( $slug ) {
		static $installed = null;

		if ( null === $installed ) {
			$installed = array();
			foreach ( array_keys( get_plugins() ) as $file ) {
				$dir = dirname( $file );
				if ( '.' !== $dir && ! isset( $installed[ $dir ] ) ) {
					$installed[ $dir ] = $file;
				}
			}
		}

		return isset( $installed[ $slug ] ) ? $installed[ $slug ] : '';
	}

	/**
	 * Render the tab.
	 */
	public static function render() {
		?>
		<div class="pixswipr-settings-card pixswipr-more-intro">
			<div class="pixswipr-card-body">
				<h2><?php esc_html_e( 'More from Online Store Kit', 'pixswipr-lite' ); ?></h2>
				<p class="pixswipr-card-description">
					<?php esc_html_e( 'Other plugins built by the same author, for stores and sites that need a little more.', 'pixswipr-lite' ); ?>
				</p>
			</div>
		</div>

		<div class="pixswipr-plugin-grid">
			<?php foreach ( self::plugins() as $plugin ) : ?>
				<?php self::render_card( $plugin ); ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * One plugin card.
	 *
	 * @param array $plugin Definition from plugins().
	 */
	protected static function render_card( array $plugin ) {
		$plugin = wp_parse_args(
			$plugin,
			array(
				'name'        => '',
				'description' => '',
				'icon'        => '',
				'slug'        => '',
				'wporg'       => '',
				'landing'     => '',
				'product'     => '',
			)
		);

		$file      = $plugin['slug'] ? self::installed_file( $plugin['slug'] ) : '';
		$is_active = $file && is_plugin_active( $file );

		?>
		<div class="pixswipr-plugin">
			<div class="pixswipr-plugin__head">
				<?php if ( $plugin['icon'] ) : ?>
					<img
						class="pixswipr-plugin__icon"
						src="<?php echo esc_url( PIXSWIPR_LITE_PLUGIN_URL . 'assets/images/more-plugins/' . $plugin['icon'] ); ?>"
						alt=""
						width="256"
						height="256"
					/>
				<?php endif; ?>
				<div class="pixswipr-plugin__title">
					<h3><?php echo esc_html( $plugin['name'] ); ?></h3>
					<?php if ( $is_active ) : ?>
						<span class="pixswipr-pill pixswipr-pill--on"><?php esc_html_e( 'Active', 'pixswipr-lite' ); ?></span>
					<?php elseif ( $file ) : ?>
						<span class="pixswipr-pill"><?php esc_html_e( 'Installed', 'pixswipr-lite' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<p class="pixswipr-plugin__description"><?php echo esc_html( $plugin['description'] ); ?></p>

			<div class="pixswipr-plugin__actions">
				<?php if ( $is_active ) : ?>
					<span class="pixswipr-plugin__running">
						<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
						<?php esc_html_e( 'Running on this site', 'pixswipr-lite' ); ?>
					</span>
				<?php elseif ( $file && current_user_can( 'activate_plugins' ) ) : ?>
					<a class="button pixswipr-button-primary" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">
						<?php esc_html_e( 'View in Plugins', 'pixswipr-lite' ); ?>
					</a>
				<?php elseif ( $plugin['wporg'] ) : ?>
					<a class="button pixswipr-button-primary" href="<?php echo esc_url( $plugin['wporg'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Get plugin', 'pixswipr-lite' ); ?>
						<span class="dashicons dashicons-external" aria-hidden="true"></span>
					</a>
				<?php elseif ( $plugin['product'] ) : ?>
					<a class="button pixswipr-button-primary" href="<?php echo esc_url( $plugin['product'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Get plugin', 'pixswipr-lite' ); ?>
						<span class="dashicons dashicons-external" aria-hidden="true"></span>
					</a>
				<?php endif; ?>

				<?php if ( $plugin['landing'] ) : ?>
					<a class="button pixswipr-button-secondary" href="<?php echo esc_url( $plugin['landing'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Learn more', 'pixswipr-lite' ); ?>
					</a>
				<?php elseif ( $plugin['wporg'] && ( $is_active || $file ) ) : ?>
					<a class="button pixswipr-button-secondary" href="<?php echo esc_url( $plugin['wporg'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Learn more', 'pixswipr-lite' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
