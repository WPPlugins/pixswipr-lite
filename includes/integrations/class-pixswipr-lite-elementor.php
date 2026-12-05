<?php
/**
 * Elementor integration bootstrap.
 *
 * Safe to load without Elementor: the widget class file (which extends
 * Elementor's Widget_Base) is only required from inside Elementor's own
 * registration hook.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/integrations
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Elementor integration.
 */
class PixSwipr_Lite_Elementor {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * Register the PixSwipr widget with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widget( $widgets_manager ) {
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/integrations/class-pixswipr-lite-elementor-widget.php';
		$widgets_manager->register( new PixSwipr_Lite_Elementor_Widget() );
	}
}
