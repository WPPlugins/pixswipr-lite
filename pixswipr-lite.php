<?php
/**
 * Plugin Name:       PixSwipr Lite: Before After Image Slider & Gallery
 * Plugin URI:        https://www.onlinestorekit.com/pixswipr/
 * Description:       Before and after image comparison sliders for WordPress. Draggable two-image comparisons, galleries, custom labels and styles.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Walter Pinem
 * Author URI:        https://walterpinem.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pixswipr-lite
 * Domain Path:       /languages
 *
 * @package PixSwipr_Lite
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'PIXSWIPR_LITE_VERSION', '1.0.0' );
define( 'PIXSWIPR_LITE_FILE', __FILE__ );
define( 'PIXSWIPR_LITE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PIXSWIPR_LITE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PIXSWIPR_LITE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Activation hook.
register_activation_hook( __FILE__, 'pixswipr_lite_activate' );

/**
 * Run the activation routine.
 */
function pixswipr_lite_activate() {
	require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/class-pixswipr-lite-activator.php';
	PixSwipr_Lite_Activator::activate();
}

// Deactivation hook.
register_deactivation_hook( __FILE__, 'pixswipr_lite_deactivate' );

/**
 * Run the deactivation routine.
 */
function pixswipr_lite_deactivate() {
	require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/class-pixswipr-lite-deactivator.php';
	PixSwipr_Lite_Deactivator::deactivate();
}

// Autoloader.
spl_autoload_register( 'pixswipr_lite_autoloader' );

/**
 * Autoload PixSwipr Lite classes from includes/.
 *
 * @param string $class_name Class being loaded.
 */
function pixswipr_lite_autoloader( $class_name ) {
	if ( 0 !== strpos( $class_name, 'PixSwipr_Lite' ) ) {
		return;
	}

	$class_name = str_replace( '_', '-', strtolower( $class_name ) );
	$file       = PIXSWIPR_LITE_PLUGIN_DIR . 'includes/class-' . $class_name . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
}

/**
 * Boot the plugin, unless the PixSwipr plugin is serving this site.
 *
 * Both plugins render the same content from the same post type, so exactly
 * one of them may register it. When PixSwipr is active — its constant is
 * defined by the time any `plugins_loaded` callback runs, whatever the load
 * order — this plugin registers nothing at all and says so once, on the
 * Plugins screen.
 */
function pixswipr_lite_init() {
	if ( defined( 'PIXSWIPR_VERSION' ) ) {
		add_action( 'admin_notices', 'pixswipr_lite_standby_notice' );
		return;
	}

	$plugin = new PixSwipr_Lite();
	$plugin->run();
}

add_action( 'plugins_loaded', 'pixswipr_lite_init', 1 );

/**
 * One-time notice, on the Plugins screen only, that PixSwipr Lite is standing
 * by while PixSwipr runs.
 */
function pixswipr_lite_standby_notice() {
	$screen = get_current_screen();

	if ( ! $screen || 'plugins' !== $screen->id || get_option( 'pixswipr_lite_standby_notice_seen' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	update_option( 'pixswipr_lite_standby_notice_seen', 1 );
	printf(
		'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
		esc_html__( 'PixSwipr Lite is standing by: PixSwipr is active and serving this site, so nothing is registered twice. Your sliders are shared between the two plugins.', 'pixswipr-lite' )
	);
}
