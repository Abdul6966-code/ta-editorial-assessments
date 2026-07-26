<?php
/**
 * Plugin Name: TA Editorial Assessments
 * Plugin URI: https://techabout.com
 * Description: Custom plugin for managing editorial assessment briefs with custom post type, taxonomy, admin meta boxes, shortcode, REST API, and WP-CLI integration.
 * Version: 1.0.0
 * Author: TechAbout
 * Author URI: https://techabout.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: ta-editorial-assessments
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class
 */
class TA_Editorial_Assessments {

	/**
	 * Plugin version
	 */
	const VERSION = '1.0.0';

	/**
	 * Plugin text domain
	 */
	const TEXT_DOMAIN = 'ta-editorial-assessments';

	/**
	 * Single instance of the class
	 */
	private static $instance = null;

	/**
	 * Get single instance
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define constants
	 */
	private function define_constants() {
		define( 'TA_ASSESSMENTS_VERSION', self::VERSION );
		define( 'TA_ASSESSMENTS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
		define( 'TA_ASSESSMENTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
		define( 'TA_ASSESSMENTS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
	}

	/**
	 * Include required files
	 */
	private function includes() {
		// Autoloader for classes
		spl_autoload_register( array( $this, 'autoload_classes' ) );

		// Initialize components
		if ( is_admin() ) {
			require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-admin-meta-boxes.php';
			require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-admin-js-handler.php';
		}

		require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-cpt-registration.php';
		require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-taxonomy-registration.php';
		require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-shortcode-handler.php';
		require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-rest-api.php';

		// WP-CLI
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once TA_ASSESSMENTS_PLUGIN_DIR . 'includes/class-wpcli-command.php';
		}
	}

	/**
	 * Autoload classes
	 */
	public function autoload_classes( $class_name ) {
		// Only autoload our classes
		if ( strpos( $class_name, 'TA_Assessments_' ) !== 0 ) {
			return;
		}

		// Convert class name to file name
		$class_file = str_replace( 'TA_Assessments_', '', $class_name );
		$class_file = strtolower( str_replace( '_', '-', $class_file ) );
		$class_file = 'class-' . $class_file . '.php';

		$path = TA_ASSESSMENTS_PLUGIN_DIR . 'includes/' . $class_file;

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Plugin activation
	 */
	public function activate() {
		// Register CPT and taxonomy to flush rewrite rules
		TA_Assessments_CPT_Registration::register_cpt();
		TA_Assessments_Taxonomy_Registration::register_taxonomy();
		flush_rewrite_rules();

		// Set default options
		$default_options = array(
			'rubric_max_score' => 100,
			'duration_unit' => 'hours',
		);
		add_option( 'ta_assessments_options', $default_options );
	}

	/**
	 * Plugin deactivation
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Initialize plugin components
	 */
	public function init() {
		// Initialize CPT
		TA_Assessments_CPT_Registration::init();
		TA_Assessments_Taxonomy_Registration::init();

		// Initialize admin components
		if ( is_admin() ) {
			TA_Assessments_Admin_Meta_Boxes::init();
			TA_Assessments_Admin_JS_Handler::init();
		}

		// Initialize front-end components
		TA_Assessments_Shortcode_Handler::init();
		TA_Assessments_REST_API::init();
	}

	/**
	 * Load plugin text domain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			self::TEXT_DOMAIN,
			false,
			dirname( TA_ASSESSMENTS_PLUGIN_BASENAME ) . '/languages'
		);
	}
}

/**
 * Initialize the plugin
 */
function ta_assessments() {
	return TA_Editorial_Assessments::get_instance();
}

// Start the plugin
ta_assessments();
