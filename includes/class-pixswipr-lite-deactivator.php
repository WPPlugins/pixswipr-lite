<?php
/**
 * Fired during plugin deactivation.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Fired during plugin deactivation.
 */
class PixSwipr_Lite_Deactivator {

	/**
	 * Deactivation tasks.
	 */
	public static function deactivate() {
		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
