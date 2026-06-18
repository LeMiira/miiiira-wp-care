<?php
/**
 * Site protection validation and input shields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_Security {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'xmlrpc_enabled', '__return_false' ); // Proactively shut down legacy xmlrpc vulnerability
	}
}
