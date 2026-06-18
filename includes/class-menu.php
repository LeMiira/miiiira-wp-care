<?php
/**
 * Layout registration menu singleton
 * Ensures zero duplicate top-level links across future plugin stacks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_Menu {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_parent_menu' ), 9 );
	}

	/**
	 * Register central parent anchor for multiple companion folders.
	 */
	public function register_parent_menu() {
		global $menu;

		$slug = 'miiiira';
		$exists = false;

		// Audit registered top page array structures
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && $item[2] === $slug ) {
					$exists = true;
					break;
				}
			}
		}

		if ( ! $exists ) {
			add_menu_page(
				__( 'Miiiira', 'miiiira-wp-care' ),
				__( 'Miiiira', 'miiiira-wp-care' ),
				'manage_options',
				$slug,
				array( $this, 'render_parent_default_view' ),
				'dashicons-superhero',
				58
			);

			// Rename the auto-generated identical subpage name
			add_submenu_page(
				$slug,
				__( 'Miiiira Care Dashboard', 'miiiira-wp-care' ),
				__( 'Overview', 'miiiira-wp-care' ),
				'manage_options',
				$slug,
				array( $this, 'render_parent_default_view' )
			);
		}
	}

	/**
	 * Default fallback if parent is clicked directly.
	 */
	public function render_parent_default_view() {
		// If WP Care is registered, redirect there
		if ( menu_page_url( 'miiiira-wp-care', false ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=miiiira-wp-care' ) );
			exit;
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Miiiira Ecosystem Platform', 'miiiira-wp-care' ) . '</h1><p>' . esc_html__( 'Manage your optimization toolkits.', 'miiiira-wp-care' ) . '</p></div>';
	}
}
