<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package    Miiiira_WP_Care
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove options and clear settings
delete_option( 'miiiira_wp_care_api_key' );
delete_option( 'miiiira_wp_care_scopes' );
