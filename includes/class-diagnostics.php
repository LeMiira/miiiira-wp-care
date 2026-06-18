<?php
/**
 * Main site auditing and diagnosis engine.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_Diagnostics {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Inspect PHP execution fields, MySQL values, and system configurations.
	 */
	public function get_environment_variables() {
		global $wpdb;

		// PHP Rules:
		// >= 8.1 healthy, >= 7.4 warning, < 7.4 critical
		$php_ver = PHP_VERSION;
		$php_status = 'critical';
		if ( version_compare( $php_ver, '8.1.0', '>=' ) ) {
			$php_status = 'healthy';
		} elseif ( version_compare( $php_ver, '7.4.0', '>=' ) ) {
			$php_status = 'warning';
		}

		return array(
			'wp_version'         => get_bloginfo( 'version' ),
			'php_version'        => array(
				'value'  => $php_ver,
				'status' => $php_status,
			),
			'database_version'   => $wpdb->db_version(),
			'server_software'    => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown',
			'memory_limit'       => ini_get( 'memory_limit' ),
			'max_execution_time' => ini_get( 'max_execution_time' ),
			'upload_max_filesize'=> ini_get( 'upload_max_filesize' ),
			'post_max_size'      => ini_get( 'post_max_size' ),
			'max_input_vars'     => ini_get( 'max_input_vars' ),
			// Required Extension checkouts
			'mysqli'             => array(
				'value'  => extension_loaded( 'mysqli' ),
				'status' => extension_loaded( 'mysqli' ) ? 'healthy' : 'critical',
			),
			'imagick'            => array(
				'value'  => extension_loaded( 'imagick' ),
				'status' => extension_loaded( 'imagick' ) ? 'healthy' : 'warning',
			),
			'curl'               => array(
				'value'  => extension_loaded( 'curl' ),
				'status' => extension_loaded( 'curl' ) ? 'healthy' : 'critical',
			),
			'openssl'            => array(
				'value'  => extension_loaded( 'openssl' ),
				'status' => extension_loaded( 'openssl' ) ? 'healthy' : 'critical',
			),
			'mbstring'           => array(
				'value'  => extension_loaded( 'mbstring' ),
				'status' => extension_loaded( 'mbstring' ) ? 'healthy' : 'warning',
			),
		);
	}

	/**
	 * Inspect configurations to identify vulnerabilities
	 */
	public function get_security_checks() {
		// Default superuser
		$admin_exists = username_exists( 'admin' );

		return array(
			'wp_debug'          => array(
				'value'  => defined( 'WP_DEBUG' ) && WP_DEBUG ? 'Enabled' : 'Disabled',
				'status' => defined( 'WP_DEBUG' ) && WP_DEBUG ? 'warning' : 'healthy', // Warning if DEBUG enabled in production
			),
			'wp_debug_display'  => array(
				'value'  => defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ? 'Enabled' : 'Disabled',
				'status' => defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ? 'critical' : 'healthy', // Exposed errors is critical
			),
			'ssl_status'        => array(
				'value'  => is_ssl() ? 'Active (HTTPS)' : 'Inactive (HTTP)',
				'status' => is_ssl() ? 'healthy' : 'critical',
			),
			'registration_open' => array(
				'value'  => get_option( 'users_can_register' ) ? 'Opened' : 'Closed',
				'status' => get_option( 'users_can_register' ) ? 'warning' : 'healthy',
			),
			'admin_username'    => array(
				'value'  => $admin_exists ? 'Admin found' : 'No default admin username',
				'status' => $admin_exists ? 'critical' : 'healthy',
			),
		);
	}

	/**
	 * Deep inspect active, inactive, updating and compatibility states.
	 */
	public function get_plugin_statistics() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins = get_plugins();
		$active_raw  = get_option( 'active_plugins', array() );

		$plug_list = array();
		$active_count = 0;
		$inactive_count = 0;

		$updates_query = get_site_transient( 'update_plugins' );
		$update_count = isset( $updates_query->response ) ? count( (array) $updates_query->response ) : 0;

		// Themes
		$theme_updates_query = get_site_transient( 'update_themes' );
		$theme_updates_count = isset( $theme_updates_query->response ) ? count( (array) $theme_updates_query->response ) : 0;

		foreach ( $all_plugins as $file => $data ) {
			$is_active = in_array( $file, $active_raw, true );
			if ( $is_active ) {
				$active_count++;
			} else {
				$inactive_count++;
			}

			$has_update = isset( $updates_query->response[ $file ] );

			$plug_list[] = array(
				'name'             => $data['Name'],
				'version'          => $data['Version'],
				'active'           => $is_active,
				'update_available' => $has_update,
			);
		}

		return array(
			'summary' => array(
				'total'          => count( $all_plugins ),
				'active'         => $active_count,
				'inactive'       => $inactive_count,
				'plugin_updates' => $update_count,
				'theme_updates'  => $theme_updates_count,
			),
			'detail'  => $plug_list,
		);
	}

	/**
	 * Detect Caching systems & Mail router settings
	 */
	public function get_performance_checks() {
		$cache_plugins = array(
			'wp-rocket/wp-rocket.php'             => 'WP Rocket',
			'litespeed-cache/litespeed-cache.php' => 'LiteSpeed Cache',
			'w3-total-cache/w3-total-cache.php'   => 'W3 Total Cache',
			'wp-super-cache/wp-cache.php'         => 'WP Super Cache',
			'sg-cachepress/sg-cachepress.php'     => 'SG Optimizer',
			'autoptimize/autoptimize.php'         => 'Autoptimize',
		);

		$active_raw = get_option( 'active_plugins', array() );
		$active_cache_name = '';

		foreach ( $cache_plugins as $file => $name ) {
			if ( in_array( $file, $active_raw, true ) ) {
				$active_cache_name = $name;
				break;
			}
		}

		$smtp_plugins = array(
			'wp-mail-smtp/wp_mail_smtp.php' => 'WP Mail SMTP',
			'easy-wp-smtp/easy-wp-smtp.php' => 'Easy WP SMTP',
			'fluent-smtp/fluent-smtp.php'   => 'FluentSMTP',
			'post-smtp/postman-smtp.php'    => 'Post SMTP',
		);

		$active_smtp_name = '';
		foreach ( $smtp_plugins as $file => $name ) {
			if ( in_array( $file, $active_raw, true ) ) {
				$active_smtp_name = $name;
				break;
			}
		}

		return array(
			'cache_provider' => $active_cache_name,
			'smtp_plugin'    => $active_smtp_name,
		);
	}

	/**
	 * Generate list of immediate technical improvements.
	 */
	public function get_actionable_recommendations() {
		$recs = array();

		// Check PHP
		if ( version_compare( PHP_VERSION, '8.1.0', '<' ) ) {
			$recs[] = array(
				'title' => __( 'Upgrade Server to PHP 8.1+', 'miiiira-wp-care' ),
				'desc'  => __( 'Your current hosting server runs a legacy PHP stack. Upgrading elevates request processing speeds and closes security backdoors.', 'miiiira-wp-care' ),
			);
		}

		// Check Debug Display
		if ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) {
			$recs[] = array(
				'title' => __( 'Disable Production Debug Output', 'miiiira-wp-care' ),
				'desc'  => __( 'PHP compilation errors are output to public requests. Disable WP_DEBUG_DISPLAY, and secure errors exclusively in absolute log files.', 'miiiira-wp-care' ),
			);
		}

		// Default administrator account checks
		if ( username_exists( 'admin' ) ) {
			$recs[] = array(
				'title' => __( 'Remove Default "admin" Username', 'miiiira-wp-care' ),
				'desc'  => __( 'A user account with the username "admin" represents an inviting doorway for continuous brute force intrusion attempts. Migrating to a unique handle is critical.', 'miiiira-wp-care' ),
			);
		}

		// SSL Connection
		if ( ! is_ssl() ) {
			$recs[] = array(
				'title' => __( 'Activate SSL (HTTPS Protocol)', 'miiiira-wp-care' ),
				'desc'  => __( 'Your site transmits cookies and options in native raw text. Provision a free Let\'s Encrypt SSL certificate to run encrypted sessions.', 'miiiira-wp-care' ),
			);
		}

		// Lacking Cache check
		$perf = $this->get_performance_checks();
		if ( empty( $perf['cache_provider'] ) ) {
			$recs[] = array(
				'title' => __( 'Implement Cache Engine', 'miiiira-wp-care' ),
				'desc'  => __( 'Object or static page compiler caches are inactive. Deploy a cache solution (such as LiteSpeed or WP Rocket) to reduce TTFB.', 'miiiira-wp-care' ),
			);
		}

		// SMTP Check
		if ( empty( $perf['smtp_plugin'] ) ) {
			$recs[] = array(
				'title' => __( 'Integrate SMTP Routing Provider', 'miiiira-wp-care' ),
				'desc'  => __( 'Site notifications default to generic PHP mail headers, which are frequently quarantined by receiving mailboxes. Connect an SMTP provider.', 'miiiira-wp-care' ),
			);
		}

		return $recs;
	}
}
