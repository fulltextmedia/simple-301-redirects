<?php
/**
 * Core redirect handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Redirect
 *
 * Handles redirect matching and execution on the frontend.
 */
class S301R_Redirect {

	/**
	 * Check if current request should be redirected.
	 *
	 * Hooked to 'template_redirect' at priority 1.
	 */
	public function maybe_redirect() {
		// Skip admin, AJAX, REST API, and CLI contexts.
		if ( is_admin() || wp_doing_ajax() || defined( 'REST_REQUEST' ) || defined( 'WP_CLI' ) ) {
			return;
		}

		// Skip WordPress-generated pages that shouldn't be redirected.
		if ( is_robots() || is_favicon() || is_feed() ) {
			return;
		}

		// Get current request path (strip query string).
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_uri = wp_parse_url( $request_uri, PHP_URL_PATH );

		if ( empty( $request_uri ) ) {
			return;
		}

		// Normalize the path (remove trailing slash for consistency, except root).
		$request_uri = $this->normalize_path( $request_uri );

		// Get cached redirects.
		$redirects = S301R_Cache::get_redirects();

		if ( empty( $redirects ) ) {
			return;
		}

		// Try exact matches first (faster).
		foreach ( $redirects as $redirect ) {
			if ( $redirect->is_wildcard ) {
				continue;
			}

			$source = $this->normalize_path( $redirect->source_url );

			if ( $source === $request_uri ) {
				$this->do_redirect( $redirect );
				return;
			}
		}

		// Then try wildcard matches.
		foreach ( $redirects as $redirect ) {
			if ( ! $redirect->is_wildcard ) {
				continue;
			}

			$destination = $this->match_wildcard( $request_uri, $redirect );

			if ( false !== $destination ) {
				$this->do_redirect( $redirect, $destination );
				return;
			}
		}
	}

	/**
	 * Normalize a URL path for consistent matching.
	 *
	 * @param string $path The URL path.
	 * @return string Normalized path.
	 */
	private function normalize_path( $path ) {
		// Ensure leading slash.
		if ( 0 !== strpos( $path, '/' ) ) {
			$path = '/' . $path;
		}

		// Remove trailing slash (except for root "/").
		if ( '/' !== $path ) {
			$path = rtrim( $path, '/' );
		}

		return $path;
	}

	/**
	 * Match a wildcard pattern against the request URI.
	 *
	 * @param string $request_uri The current request URI.
	 * @param object $redirect    The redirect object.
	 * @return string|false Destination URL if matched, false otherwise.
	 */
	private function match_wildcard( $request_uri, $redirect ) {
		$source = $this->normalize_path( $redirect->source_url );

		// Convert wildcard (*) to regex pattern.
		// Escape regex special characters except *.
		$pattern = preg_quote( $source, '/' );
		$pattern = str_replace( '\\*', '(.*)', $pattern );
		$pattern = '/^' . $pattern . '$/i';

		if ( preg_match( $pattern, $request_uri, $matches ) ) {
			$destination = $redirect->destination_url;

			// Replace * in destination with captured group.
			if ( isset( $matches[1] ) ) {
				$destination = str_replace( '*', $matches[1], $destination );
			}

			return $destination;
		}

		return false;
	}

	/**
	 * Perform the redirect.
	 *
	 * @param object      $redirect    The redirect object.
	 * @param string|null $destination Optional custom destination (for wildcards).
	 */
	private function do_redirect( $redirect, $destination = null ) {
		$destination = $destination ? $destination : $redirect->destination_url;

		// Pass through original query string.
		$query_string = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';

		if ( ! empty( $query_string ) ) {
			$separator   = ( false !== strpos( $destination, '?' ) ) ? '&' : '?';
			$destination = $destination . $separator . $query_string;
		}

		// Increment hit counter.
		$this->increment_hit_count( $redirect->id );

		// Perform the redirect.
		wp_redirect( esc_url_raw( $destination ), (int) $redirect->redirect_type );
		exit;
	}

	/**
	 * Increment the hit counter for a redirect.
	 *
	 * Uses atomic UPDATE for thread safety.
	 *
	 * @param int $redirect_id The redirect ID.
	 */
	private function increment_hit_count( $redirect_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 's301r_redirects';

		// Atomic increment - no read required.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table_name} SET hit_count = hit_count + 1 WHERE id = %d",
				$redirect_id
			)
		);
	}
}
