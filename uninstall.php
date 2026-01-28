<?php
/**
 * Plugin uninstall handler.
 *
 * Fired when the plugin is deleted from WordPress.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check if user wants to delete data.
$delete_data = get_option( 's301r_delete_on_uninstall', 0 );

if ( $delete_data ) {
	global $wpdb;

	// Delete database table.
	$table_name = $wpdb->prefix . 's301r_redirects';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

	// Delete options.
	delete_option( 's301r_db_version' );
	delete_option( 's301r_use_htaccess' );
	delete_option( 's301r_delete_on_uninstall' );

	// Delete transients.
	delete_transient( 's301r_redirects' );

	// Remove htaccess rules if they exist.
	if ( function_exists( 'get_home_path' ) || file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';

		$htaccess_file = get_home_path() . '.htaccess';

		if ( file_exists( $htaccess_file ) && is_writable( $htaccess_file ) ) {
			insert_with_markers( $htaccess_file, 'Simple301Redirects', array() );
		}
	}
}
