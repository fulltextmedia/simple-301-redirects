<?php
/**
 * Htaccess management.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Htaccess
 *
 * Handles htaccess/mod_rewrite integration for server-level redirects.
 */
class S301R_Htaccess {

	/**
	 * Marker name for htaccess rules.
	 *
	 * @var string
	 */
	const MARKER = 'Simple301Redirects';

	/**
	 * Check if htaccess can be used.
	 *
	 * @return bool True if htaccess is available and writable.
	 */
	public function can_use_htaccess() {
		// Check if Apache with mod_rewrite.
		if ( ! function_exists( 'got_mod_rewrite' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}

		if ( ! got_mod_rewrite() ) {
			return false;
		}

		// Check if htaccess file exists and is writable.
		$htaccess_file = $this->get_htaccess_path();

		if ( ! $htaccess_file ) {
			return false;
		}

		// If file doesn't exist, check if directory is writable.
		if ( ! file_exists( $htaccess_file ) ) {
			return is_writable( dirname( $htaccess_file ) );
		}

		return is_writable( $htaccess_file );
	}

	/**
	 * Get the path to the htaccess file.
	 *
	 * @return string|false Path to htaccess file or false.
	 */
	public function get_htaccess_path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$home_path = get_home_path();

		if ( ! $home_path ) {
			return false;
		}

		return $home_path . '.htaccess';
	}

	/**
	 * Update htaccess with redirect rules.
	 *
	 * @return true|WP_Error True on success, WP_Error on failure.
	 */
	public function update_rules() {
		if ( ! $this->can_use_htaccess() ) {
			return new WP_Error(
				'htaccess_not_available',
				__( 'htaccess is not available or not writable. Ensure you are using Apache with mod_rewrite enabled.', 'simple-301-redirects' )
			);
		}

		$htaccess_file = $this->get_htaccess_path();
		$rules         = $this->generate_rules();

		// Create backup before modifying.
		$this->create_backup( $htaccess_file );

		// Use WordPress safe insert function.
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}

		$result = insert_with_markers( $htaccess_file, self::MARKER, $rules );

		if ( ! $result ) {
			return new WP_Error(
				'htaccess_write_failed',
				__( 'Failed to write to .htaccess file. Please check file permissions.', 'simple-301-redirects' )
			);
		}

		return true;
	}

	/**
	 * Remove redirect rules from htaccess.
	 *
	 * @return bool True on success.
	 */
	public function remove_rules() {
		$htaccess_file = $this->get_htaccess_path();

		if ( ! $htaccess_file || ! file_exists( $htaccess_file ) ) {
			return true;
		}

		if ( ! is_writable( $htaccess_file ) ) {
			return false;
		}

		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}

		// Insert empty rules to remove the marker block.
		return insert_with_markers( $htaccess_file, self::MARKER, array() );
	}

	/**
	 * Generate mod_rewrite rules for all enabled redirects.
	 *
	 * @return array Array of htaccess rule lines.
	 */
	private function generate_rules() {
		global $wpdb;

		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$redirects = $wpdb->get_results(
			"SELECT * FROM {$table_name} WHERE is_enabled = 1 ORDER BY is_wildcard ASC, id ASC"
		);

		if ( empty( $redirects ) ) {
			return array();
		}

		$rules = array(
			'<IfModule mod_rewrite.c>',
			'RewriteEngine On',
			'',
		);

		foreach ( $redirects as $redirect ) {
			$source      = $this->prepare_source_for_htaccess( $redirect->source_url );
			$destination = $redirect->destination_url;
			$flag        = 301 === (int) $redirect->redirect_type ? 'R=301,L' : 'R=302,L';

			if ( $redirect->is_wildcard ) {
				// Wildcard: convert * to (.*)
				$source      = str_replace( '\\*', '(.*)', $source );
				$destination = str_replace( '*', '$1', $destination );
			}

			// Handle absolute vs relative destination.
			if ( 0 !== strpos( $destination, 'http' ) ) {
				// Relative URL - make it work with RewriteRule.
				$destination = ltrim( $destination, '/' );
				$destination = '/' . $destination;
			}

			$rules[] = sprintf( 'RewriteRule ^%s$ %s [%s]', $source, $destination, $flag );
		}

		$rules[] = '';
		$rules[] = '</IfModule>';

		return $rules;
	}

	/**
	 * Prepare source URL for htaccess RewriteRule.
	 *
	 * @param string $source The source URL.
	 * @return string Prepared source for htaccess.
	 */
	private function prepare_source_for_htaccess( $source ) {
		// Remove leading slash (RewriteRule doesn't use it).
		$source = ltrim( $source, '/' );

		// Escape regex special characters except *.
		$special_chars = array( '.', '+', '?', '[', ']', '(', ')', '{', '}', '^', '$', '|', '\\' );

		foreach ( $special_chars as $char ) {
			$source = str_replace( $char, '\\' . $char, $source );
		}

		return $source;
	}

	/**
	 * Create a backup of the htaccess file.
	 *
	 * @param string $htaccess_file Path to htaccess file.
	 */
	private function create_backup( $htaccess_file ) {
		if ( ! file_exists( $htaccess_file ) ) {
			return;
		}

		$backup_file = $htaccess_file . '.s301r_backup_' . time();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
		@copy( $htaccess_file, $backup_file );

		// Keep only the last 3 backups.
		$this->cleanup_old_backups( dirname( $htaccess_file ) );
	}

	/**
	 * Clean up old backup files, keeping only the most recent ones.
	 *
	 * @param string $directory Directory containing backups.
	 */
	private function cleanup_old_backups( $directory ) {
		$backups = glob( $directory . '/.htaccess.s301r_backup_*' );

		if ( ! $backups || count( $backups ) <= 3 ) {
			return;
		}

		// Sort by modification time, oldest first.
		usort(
			$backups,
			function ( $a, $b ) {
				return filemtime( $a ) - filemtime( $b );
			}
		);

		// Remove all but the 3 most recent.
		$to_delete = array_slice( $backups, 0, count( $backups ) - 3 );

		foreach ( $to_delete as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
			@unlink( $file );
		}
	}

	/**
	 * Get the current status of htaccess integration.
	 *
	 * @return array Status information.
	 */
	public function get_status() {
		$htaccess_file = $this->get_htaccess_path();

		return array(
			'available'   => $this->can_use_htaccess(),
			'file_exists' => $htaccess_file && file_exists( $htaccess_file ),
			'writable'    => $htaccess_file && is_writable( $htaccess_file ),
			'has_rules'   => $this->has_rules(),
		);
	}

	/**
	 * Check if our rules exist in htaccess.
	 *
	 * @return bool True if rules exist.
	 */
	private function has_rules() {
		$htaccess_file = $this->get_htaccess_path();

		if ( ! $htaccess_file || ! file_exists( $htaccess_file ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $htaccess_file );

		return false !== strpos( $contents, '# BEGIN ' . self::MARKER );
	}
}
