<?php
/**
 * The core plugin class.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The core plugin class.
 */
class PixSwipr_Lite {

	/**
	 * The loader that's responsible for maintaining and registering all hooks.
	 *
	 * @var PixSwipr_Lite_Loader
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @var string
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Initialize the plugin.
	 */
	public function __construct() {
		$this->version     = PIXSWIPR_LITE_VERSION;
		$this->plugin_name = 'pixswipr-lite';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Load the required dependencies.
	 */
	private function load_dependencies() {
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/class-pixswipr-lite-loader.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/core/class-pixswipr-lite-cpt.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/core/class-pixswipr-lite-taxonomy.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/class-pixswipr-lite-admin.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/class-pixswipr-lite-metabox.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/class-pixswipr-lite-settings.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/class-pixswipr-lite-more-plugins.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/admin/class-pixswipr-lite-tools.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/public/class-pixswipr-lite-supported.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/public/class-pixswipr-lite-public.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/public/class-pixswipr-lite-shortcode.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/integrations/class-pixswipr-lite-block.php';
		require_once PIXSWIPR_LITE_PLUGIN_DIR . 'includes/integrations/class-pixswipr-lite-elementor.php';

		$this->loader = new PixSwipr_Lite_Loader();
	}

	/**
	 * Register all admin-related hooks.
	 */
	private function define_admin_hooks() {

		// Register CPT and Taxonomy.
		$cpt      = new PixSwipr_Lite_CPT();
		$taxonomy = new PixSwipr_Lite_Taxonomy();
		$this->loader->add_action( 'init', $cpt, 'register_post_type' );
		$this->loader->add_filter( 'rest_request_before_callbacks', $cpt, 'guard_rest', 10, 3 );
		$this->loader->add_action( 'init', $taxonomy, 'register_taxonomy' );

		// Admin functionality.
		$admin = new PixSwipr_Lite_Admin( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_scripts' );

		// Footer text on PixSwipr screens only.
		$this->loader->add_filter( 'admin_footer_text', $admin, 'admin_footer_text' );

		// Authoring surfaces.
		$metabox = new PixSwipr_Lite_Metabox();
		$this->loader->add_action( 'add_meta_boxes', $metabox, 'add_metaboxes' );
		$this->loader->add_action( 'save_post', $metabox, 'save_metabox_data' );
		$metabox->register_ajax();

		$tools = new PixSwipr_Lite_Tools();
		$tools->register();

		// Settings page.
		$settings = new PixSwipr_Lite_Settings();
		$this->loader->add_action( 'admin_menu', $settings, 'add_admin_menu' );
		$this->loader->add_action( 'admin_init', $settings, 'register_settings' );
	}

	/**
	 * Register all public-facing hooks.
	 */
	private function define_public_hooks() {
		$public = new PixSwipr_Lite_Public( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );

		// Register AJAX handlers for public features.
		$public->register_ajax_handlers();

		// Shortcodes.
		$shortcode = new PixSwipr_Lite_Shortcode();
		$this->loader->add_action( 'init', $shortcode, 'register_shortcodes' );

		// Page builder integrations.
		$block = new PixSwipr_Lite_Block();
		$block->register();

		$elementor = new PixSwipr_Lite_Elementor();
		$elementor->register();
	}

	/**
	 * Run the loader to execute all hooks.
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * Get the plugin name.
	 *
	 * @return string
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * Get the plugin version.
	 *
	 * @return string
	 */
	public function get_version() {
		return $this->version;
	}
}
