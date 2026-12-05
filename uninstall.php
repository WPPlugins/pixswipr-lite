<?php
/**
 * Uninstall handler.
 *
 * PixSwipr Lite shares its content and settings with the PixSwipr plugin:
 * the same post type, taxonomy, meta keys and `pixswipr_settings` option.
 * If PixSwipr is installed — active or not — this removes NOTHING shared,
 * because that data still belongs to it. On a site where only this plugin
 * ever existed, it removes its own options and leaves content alone;
 * sliders are the user's work, and deleting posts on uninstall is how
 * plugins destroy portfolios.
 *
 * @package PixSwipr_Lite
 */

// If uninstall is not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Whether the PixSwipr plugin is installed (any state).
 *
 * @return bool
 */
function pixswipr_lite_uninstall_sibling_installed() {
	return file_exists( WP_PLUGIN_DIR . '/pixswipr/pixswipr.php' );
}

/**
 * Remove this plugin's own footprint on one site.
 */
function pixswipr_lite_uninstall_site() {
	delete_option( 'pixswipr_lite_standby_notice_seen' );

	if ( ! pixswipr_lite_uninstall_sibling_installed() ) {
		delete_option( 'pixswipr_settings' );
	}
}

if ( is_multisite() ) {
	$pixswipr_lite_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $pixswipr_lite_site_ids as $pixswipr_lite_site_id ) {
		switch_to_blog( $pixswipr_lite_site_id );
		pixswipr_lite_uninstall_site();
		restore_current_blog();
	}
} else {
	pixswipr_lite_uninstall_site();
}
