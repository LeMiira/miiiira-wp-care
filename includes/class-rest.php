<?php
/**
 * Custom WordPress REST API core. Endpoint returns secure JSON
 * with rigid compliance to registered token settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_REST {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_audit_endpoint' ) );
	}

	public function register_audit_endpoint() {
		register_rest_route(
			'miiiira-wp-care/v1',
			'/audit',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_site_audit_payload' ),
				'permission_callback' => array( $this, 'authenticate_remote_ping' ),
			)
		);
	}

	/**
	 * Remote execution checks: headers or query tokens validated against local options database.
	 */
	public function authenticate_remote_ping( $request ) {
		$configured_key = get_option( 'miiiira_wp_care_api_key', '' );

		if ( empty( $configured_key ) ) {
			return false; // Blocks empty or default unconfigured connections
		}

		// 1. Inspect HTTP header
		$passed_key = $request->get_header( 'X-Miiiira-API-Key' );

		// 2. Query fallback token
		if ( empty( $passed_key ) ) {
			$passed_key = $request->get_param( 'token' );
		}

		if ( empty( $passed_key ) ) {
			return false;
		}

		// Secure comparison
		return hash_equals( $configured_key, $passed_key );
	}

	/**
	 * Compile structured data matching access scopes
	 */
	public function get_site_audit_payload( $request ) {
		$diagnostics = Miiiira_WP_Care_Diagnostics::get_instance();
		$scopes      = get_option( 'miiiira_wp_care_scopes', array() );

		// Establish default indicators
		$payload = array(
			'status'            => 'success',
			'wordpress_version' => get_bloginfo( 'version' ),
		);

		// Environment checking Scope
		if ( ! isset( $scopes['environment'] ) || $scopes['environment'] === '1' ) {
			$env_data = $diagnostics->get_environment_variables();
			$payload['php_version']    = $env_data['php_version']['value'];
			$payload['mysql_version']  = $env_data['database_version'];
			$payload['server_software']= $env_data['server_software'];
			$payload['php_limits']     = array(
				'memory_limit'       => $env_data['memory_limit'],
				'max_execution_time' => $env_data['max_execution_time'],
				'upload_max_filesize'=> $env_data['upload_max_filesize'],
			);
		} else {
			$payload['environment'] = 'restricted';
		}

		// Caching & Performance Scope
		if ( ! isset( $scopes['performance'] ) || $scopes['performance'] === '1' ) {
			$perf_data = $diagnostics->get_performance_checks();
			$payload['cache_enabled']   = ! empty( $perf_data['cache_provider'] );
			$payload['cache_provider']  = $perf_data['cache_provider'] ? $perf_data['cache_provider'] : 'None';
			$payload['smtp_configured'] = ! empty( $perf_data['smtp_plugin'] );
			$payload['smtp_provider']   = $perf_data['smtp_plugin'] ? $perf_data['smtp_plugin'] : 'PHP Native Mail';
		} else {
			$payload['performance'] = 'restricted';
		}

		// Security Checks Scope
		if ( ! isset( $scopes['security'] ) || $scopes['security'] === '1' ) {
			$sec_data = $diagnostics->get_security_checks();
			$payload['security_checks'] = array(
				'debug_mode_disabled' => $sec_data['wp_debug']['status'] === 'healthy',
				'admin_user_deleted'  => $sec_data['admin_username']['status'] === 'healthy',
				'registration_closed' => $sec_data['registration_open']['status'] === 'healthy',
				'ssl_active'          => $sec_data['ssl_status']['status'] === 'healthy',
			);
		} else {
			$payload['security_checks'] = 'restricted';
		}

		// Plugins details Scope
		if ( ! isset( $scopes['plugins'] ) || $scopes['plugins'] === '1' ) {
			$plug_data = $diagnostics->get_plugin_statistics();
			$payload['plugins'] = array();

			foreach ( $plug_data['detail'] as $row ) {
				$payload['plugins'][] = array(
					'name'             => $row['name'],
					'version'          => $row['version'],
					'active'           => $row['active'],
					'update_available' => $row['update_available'],
				);
			}
		} else {
			$payload['plugins'] = 'restricted';
		}

		return new WP_REST_Response( $payload, 200 );
	}
}
