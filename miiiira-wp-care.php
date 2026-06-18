<?php
/**
 * Plugin Name:       Miiiira WP Care
 * Plugin URI:        https://miiiira.com/wp-care
 * Description:       Lightweight diagnostics, performance auditing, security monitoring, and secure connection to the Miiiira Web Care platform.
 * Version:           1.0.0
 * Author:            Miiiira
 * Author URI:        https://miiiira.com
 * Text Domain:       miiiira-wp-care
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define Constants
define( 'MIIIIRA_WP_CARE_VERSION', '1.0.0' );
define( 'MIIIIRA_WP_CARE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MIIIIRA_WP_CARE_URL', plugin_dir_url( __FILE__ ) );
define( 'MIIIIRA_WP_CARE_BASENAME', plugin_basename( __FILE__ ) );

// Require Core Files
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-helper.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-security.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-diagnostics.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-menu.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-settings.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-admin.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-api.php';
require_once MIIIIRA_WP_CARE_PATH . 'includes/class-rest.php';

/**
 * Main Plugin Class
 */
class Miiiira_WP_Care {

	/**
	 * Single instance of the class.
	 *
	 * @var Miiiira_WP_Care
	 */
	private static $instance = null;

	/**
	 * Get Class Instance
	 *
	 * @return Miiiira_WP_Care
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
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
		register_activation_hook( __FILE__, array( $this, 'activate_plugin' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate_plugin' ) );
	}

	/**
	 * Initialize Plugin Components
	 */
	public function init_plugin() {
		load_plugin_textdomain( 'miiiira-wp-care', false, dirname( MIIIIRA_WP_CARE_BASENAME ) . '/languages' );

		// Instantiate Singleton Components
		Miiiira_WP_Care_Helper::get_instance();
		Miiiira_WP_Care_Security::get_instance();
		Miiiira_WP_Care_Diagnostics::get_instance();
		Miiiira_WP_Care_Menu::get_instance();
		Miiiira_WP_Care_Settings::get_instance();
		Miiiira_WP_Care_Admin::get_instance();
		Miiiira_WP_Care_API::get_instance();
		Miiiira_WP_Care_REST::get_instance();
	}

	/**
	 * Activation hook logic.
	 */
	public function activate_plugin() {
		// Set default scopes on activation if they don't exist
		if ( false === get_option( 'miiiira_wp_care_scopes' ) ) {
			$default_scopes = array(
				'environment' => '1',
				'plugins'     => '1',
				'security'    => '1',
				'performance' => '1',
			);
			update_option( 'miiiira_wp_care_scopes', $default_scopes );
		}
		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook logic.
	 */
	public function deactivate_plugin() {
		flush_rewrite_rules();
	}
}

// Hook start
Miiiira_WP_Care::get_instance();
