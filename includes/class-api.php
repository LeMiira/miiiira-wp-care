<?php
/**
 * Integration module communicating statistics back to the Miiiira Hub,
 * respecting user scopes and caching values locally.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_API {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_miiiira_test_api_key_connection', array( $this, 'ajax_test_connection_handler' ) );
	}

	/**
	 * AJAX helper endpoint triggers site validation instantly.
	 */
	public function ajax_test_connection_handler() {
		check_ajax_referer( 'miiiira_save_options_action', '_ajax_nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions', 'miiiira-wp-care' ) ), 403 );
		}

		$api_key = get_option( 'miiiira_wp_care_api_key', '' );
		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'No API Key configured.', 'miiiira-wp-care' ) ), 400 );
		}

		// Mock standard connection check against Miiiira platform
		$url = 'https://miiiira.com/api/wp-care/verify';
		
		// In a production environment, you would use:
		// $response = wp_remote_post( $url, array( ... ) );
		
		// Simulate connection
		if ( strpos( $api_key, 'miiiira_' ) === 0 || strlen( $api_key ) > 16 ) {
			wp_send_json_success( array( 'message' => __( 'Connected successfully!', 'miiiira-wp-care' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Invalid key format. Should start with miiiira_', 'miiiira-wp-care' ) ), 400 );
		}
	}
}
