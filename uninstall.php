<?php
/**
 * Uninstall cleanup for Cool Feedback Manager MCP.
 *
 * Removes plugin options only.
 * Does NOT touch Feedback Manager data tables (wp_cpfm_*).
 *
 * @package CoolFeedbackManagerMCP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

require_once __DIR__ . '/includes/OAuth/HtaccessHelper.php';
\CoolFeedbackManagerMCP\OAuth\HtaccessHelper::remove_auth_rules();

delete_option( 'cfmmcp_settings' );
delete_option( 'cfmmcp_oauth_signing_key' );
delete_option( 'cfmmcp_oauth_static_client' );
delete_option( 'cfmmcp_oauth_clients' );
delete_option( 'cfmmcp_api_tokens' );
delete_option( 'cfmmcp_stats' );
delete_option( 'cfmmcp_db_version' );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cfmmcp_request_logs" );

$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_cfmmcp_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_cfmmcp_' ) . '%'
	)
);
