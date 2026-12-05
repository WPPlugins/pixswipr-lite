<?php
/**
 * Elementor widget: PixSwipr Slider.
 *
 * Wraps the [pixswipr] shortcode so Elementor and shortcode output can
 * never drift apart.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/integrations
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * PixSwipr Elementor widget.
 */
class PixSwipr_Lite_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pixswipr';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'PixSwipr Slider', 'pixswipr-lite' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-before-after';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'before', 'after', 'comparison', 'slider', 'pixswipr-lite' );
	}

	/**
	 * Frontend script handles this widget needs.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'pixswipr-lite' );
	}

	/**
	 * Frontend style handles this widget needs.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'pixswipr-lite' );
	}

	/**
	 * Register widget controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_slider',
			array( 'label' => __( 'Slider', 'pixswipr-lite' ) )
		);

		$sliders = get_posts(
			array(
				'post_type'      => 'pixswipr_slider',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$options = array( '' => __( 'Select a slider', 'pixswipr-lite' ) );
		foreach ( $sliders as $slider ) {
			$options[ (string) $slider->ID ] = $slider->post_title ? $slider->post_title : '#' . $slider->ID;
		}

		$this->add_control(
			'slider_id',
			array(
				'label'   => __( 'Slider', 'pixswipr-lite' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}


	/**
	 * Render the widget.
	 */
	protected function render() {
		$settings  = $this->get_settings_for_display();
		$slider_id = isset( $settings['slider_id'] ) ? absint( $settings['slider_id'] ) : 0;

		if ( ! $slider_id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose a slider in the widget settings.', 'pixswipr-lite' ) . '</p>';
			}
			return;
		}

		echo do_shortcode( '[pixswipr id="' . $slider_id . '"]' );
	}
}
