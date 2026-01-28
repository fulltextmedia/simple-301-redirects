<?php
/**
 * Plugin deactivation handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Deactivator
 *
 * Handles plugin deactivation cleanup.
 */
class S301R_Deactivator {

	/**
	 * Deactivate the plugin.
	 */
	public static function deactivate() {
		self::clear_cache();
		self::remove_htaccess_rules();
	}

	/**
	 * Clear all plugin transients.
	 */
	private static function clear_cache() {
		delete_transient( 's301r_redirects' );
		wp_cache_delete( 's301r_redirects', 's301r' );
	}

	/**
	 * Remove htaccess rules if they were added.
	 */
	private static function remove_htaccess_rules() {
		if ( class_exists( 'S301R_Htaccess' ) ) {
			$htaccess = new S301R_Htaccess();
			$htaccess->remove_rules();
		}
	}
}
