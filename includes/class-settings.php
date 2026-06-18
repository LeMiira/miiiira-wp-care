<?php
/**
 * Settings wrapper model. Ensures smooth option persistence pipelines.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_Settings {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings_fields' ) );
	}

	public function register_settings_fields() {
		register_setting(
			'miiiira_wp_care_settings_group',
			'miiiira_wp_care_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_api_key' ),
				'default'           => '',
			)
		);

		register_setting(
			'miiiira_wp_care_settings_group',
			'miiiira_wp_care_scopes',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_scope_checks' ),
				'default'           => array(),
			)
		);
	}

	public function sanitize_api_key( $key ) {
		return sanitize_text_field( trim( $key ) );
	}

	public function sanitize_scope_checks( $scopes ) {
		if ( ! is_array( $scopes ) ) {
			return array();
		}
		$sanitized = array();
		foreach ( $scopes as $key => $val ) {
			$sanitized[ sanitize_key( $key ) ] = $val ? '1' : '0';
		}
		return $sanitized;
	}
}
