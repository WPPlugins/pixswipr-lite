<?php
/**
 * Fired during plugin activation.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Fired during plugin activation.
 */
class PixSwipr_Lite_Activator {

	/**
	 * Activation tasks.
	 */
	public static function activate() {
		// Register CPT and taxonomy for flush_rewrite_rules.
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/core/class-pixswipr-lite-cpt.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/core/class-pixswipr-lite-taxonomy.php';

		$cpt      = new PixSwipr_Lite_CPT();
		$taxonomy = new PixSwipr_Lite_Taxonomy();

		$cpt->register_post_type();
		$taxonomy->register_taxonomy();

		// Flush rewrite rules.
		flush_rewrite_rules();

		// Set default options.
		$default_settings = array(
			'default_template'    => 'style-01',
			'default_orientation' => 'horizontal',
			'default_columns'     => '3',
			'preloader'           => 'off',
		);

		if ( ! get_option( 'pixswipr_settings' ) ) {
			add_option( 'pixswipr_settings', $default_settings );
		}
	}
}
