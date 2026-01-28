<?php
/**
 * Plugin activation handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Activator
 *
 * Handles plugin activation tasks including database table creation.
 */
class S301R_Activator {

	/**
	 * Database schema version.
	 *
	 * @var string
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Activate the plugin.
	 */
	public static function activate() {
		self::create_table();
		self::set_default_options();
	}

	/**
	 * Create the redirects database table.
	 */
	private static function create_table() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 's301r_redirects';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source_url varchar(2048) NOT NULL,
			destination_url varchar(2048) NOT NULL,
			redirect_type smallint(3) NOT NULL DEFAULT 301,
			is_wildcard tinyint(1) NOT NULL DEFAULT 0,
			is_enabled tinyint(1) NOT NULL DEFAULT 1,
			hit_count bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY source_url_idx (source_url(191)),
			KEY is_enabled_idx (is_enabled)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 's301r_db_version', self::DB_VERSION );
	}

	/**
	 * Set default plugin options.
	 */
	private static function set_default_options() {
		// Only set if not already present (preserve settings on reactivation).
		if ( false === get_option( 's301r_use_htaccess' ) ) {
			add_option( 's301r_use_htaccess', 0 );
		}

		if ( false === get_option( 's301r_delete_on_uninstall' ) ) {
			add_option( 's301r_delete_on_uninstall', 0 );
		}
	}
}
