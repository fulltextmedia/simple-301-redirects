<?php
/**
 * Caching layer for redirects.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Cache
 *
 * Manages caching of redirect rules for performance.
 */
class S301R_Cache {

	/**
	 * Cache key for redirects.
	 *
	 * @var string
	 */
	const CACHE_KEY = 's301r_redirects';

	/**
	 * Cache group for object cache.
	 *
	 * @var string
	 */
	const CACHE_GROUP = 's301r';

	/**
	 * Cache expiration in seconds (1 hour).
	 *
	 * @var int
	 */
	const CACHE_EXPIRATION = HOUR_IN_SECONDS;

	/**
	 * Get all enabled redirects from cache or database.
	 *
	 * @return array Array of redirect objects.
	 */
	public static function get_redirects() {
		// Try object cache first (persistent if available).
		$redirects = wp_cache_get( self::CACHE_KEY, self::CACHE_GROUP );

		if ( false === $redirects ) {
			// Fall back to transient (database-backed).
			$redirects = get_transient( self::CACHE_KEY );

			if ( false === $redirects ) {
				// Load from database.
				$redirects = self::load_from_database();

				// Store in both caches.
				set_transient( self::CACHE_KEY, $redirects, self::CACHE_EXPIRATION );
			}

			// Populate object cache.
			wp_cache_set( self::CACHE_KEY, $redirects, self::CACHE_GROUP, self::CACHE_EXPIRATION );
		}

		return $redirects;
	}

	/**
	 * Load redirects from the database.
	 *
	 * @return array Array of redirect objects.
	 */
	private static function load_from_database() {
		global $wpdb;

		$table_name = $wpdb->prefix . 's301r_redirects';

		// Only load enabled redirects, ordered for optimal matching.
		// Exact matches first (is_wildcard = 0), then wildcards.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			"SELECT id, source_url, destination_url, redirect_type, is_wildcard
			FROM {$table_name}
			WHERE is_enabled = 1
			ORDER BY is_wildcard ASC, id ASC"
		);

		return $results ? $results : array();
	}

	/**
	 * Invalidate all redirect caches.
	 */
	public static function invalidate() {
		delete_transient( self::CACHE_KEY );
		wp_cache_delete( self::CACHE_KEY, self::CACHE_GROUP );
	}
}
