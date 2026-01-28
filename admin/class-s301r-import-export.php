<?php
/**
 * Import/Export handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Import_Export
 *
 * Handles CSV import and export of redirects.
 */
class S301R_Import_Export {

	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'handle_export' ) );
		add_action( 'admin_init', array( $this, 'handle_import' ) );
	}

	/**
	 * Handle CSV export.
	 */
	public function handle_export() {
		if ( ! isset( $_POST['s301r_export'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_POST['s301r_export_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['s301r_export_nonce'] ), 's301r_export' ) ) {
			return;
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$this->export_csv();
	}

	/**
	 * Export redirects to CSV.
	 */
	private function export_csv() {
		global $wpdb;

		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$redirects = $wpdb->get_results(
			"SELECT source_url, destination_url, redirect_type, is_enabled FROM {$table_name} ORDER BY id ASC",
			ARRAY_A
		);

		// Set headers for CSV download.
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=redirects-' . gmdate( 'Y-m-d' ) . '.csv' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Open output stream.
		$output = fopen( 'php://output', 'w' );

		// Add BOM for Excel UTF-8 compatibility.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fwrite( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// Write header row.
		fputcsv( $output, array( 'source_url', 'destination_url', 'redirect_type', 'is_enabled' ) );

		// Write data rows.
		if ( $redirects ) {
			foreach ( $redirects as $redirect ) {
				fputcsv( $output, $redirect );
			}
		}

		fclose( $output );
		exit;
	}

	/**
	 * Handle CSV import.
	 */
	public function handle_import() {
		if ( ! isset( $_POST['s301r_import'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_POST['s301r_import_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['s301r_import_nonce'] ), 's301r_import' ) ) {
			add_settings_error( 's301r', 's301r_import_error', __( 'Security check failed.', 'simple-301-redirects' ), 'error' );
			return;
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			add_settings_error( 's301r', 's301r_import_error', __( 'Permission denied.', 'simple-301-redirects' ), 'error' );
			return;
		}

		// Check file upload.
		if ( ! isset( $_FILES['s301r_import_file'] ) || empty( $_FILES['s301r_import_file']['tmp_name'] ) ) {
			add_settings_error( 's301r', 's301r_import_error', __( 'Please select a CSV file to import.', 'simple-301-redirects' ), 'error' );
			return;
		}

		$file = $_FILES['s301r_import_file'];

		// Validate file type.
		$file_type = wp_check_filetype( $file['name'] );
		if ( 'csv' !== $file_type['ext'] ) {
			add_settings_error( 's301r', 's301r_import_error', __( 'Please upload a valid CSV file.', 'simple-301-redirects' ), 'error' );
			return;
		}

		$result = $this->import_csv( $file );

		if ( is_wp_error( $result ) ) {
			add_settings_error( 's301r', 's301r_import_error', $result->get_error_message(), 'error' );
			return;
		}

		// Redirect with success message.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 's301r-redirects',
					'tab'     => 'import-export',
					'message' => 'imported',
					'count'   => $result['imported'],
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Import redirects from CSV file.
	 *
	 * @param array $file The uploaded file array.
	 * @return array|WP_Error Result array or error.
	 */
	private function import_csv( $file ) {
		// Open file.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = fopen( $file['tmp_name'], 'r' );

		if ( ! $handle ) {
			return new WP_Error( 'file_open_failed', __( 'Could not open the uploaded file.', 'simple-301-redirects' ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		$imported = 0;
		$errors   = array();
		$row_num  = 0;

		// Skip BOM if present.
		$bom = fread( $handle, 3 );
		if ( chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) !== $bom ) {
			rewind( $handle );
		}

		while ( ( $data = fgetcsv( $handle ) ) !== false ) {
			$row_num++;

			// Skip empty rows.
			if ( empty( $data ) || ( 1 === count( $data ) && empty( $data[0] ) ) ) {
				continue;
			}

			// Skip header row.
			if ( 1 === $row_num && 'source_url' === strtolower( trim( $data[0] ) ) ) {
				continue;
			}

			// Validate row.
			$validation = $this->validate_row( $data, $row_num );
			if ( is_wp_error( $validation ) ) {
				$errors[] = $validation->get_error_message();
				continue;
			}

			// Prepare data.
			$source_url      = $this->sanitize_source_url( $data[0] );
			$destination_url = $this->sanitize_destination_url( $data[1] );
			$redirect_type   = isset( $data[2] ) ? absint( $data[2] ) : 301;
			$is_enabled      = isset( $data[3] ) ? absint( $data[3] ) : 1;
			$is_wildcard     = ( false !== strpos( $source_url, '*' ) ) ? 1 : 0;

			// Validate redirect type.
			if ( ! in_array( $redirect_type, array( 301, 302 ), true ) ) {
				$redirect_type = 301;
			}

			// Check for existing redirect with same source.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table_name} WHERE source_url = %s",
					$source_url
				)
			);

			$redirect_data = array(
				'source_url'      => $source_url,
				'destination_url' => $destination_url,
				'redirect_type'   => $redirect_type,
				'is_wildcard'     => $is_wildcard,
				'is_enabled'      => $is_enabled,
			);

			$format = array( '%s', '%s', '%d', '%d', '%d' );

			if ( $existing ) {
				// Update existing redirect.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update( $table_name, $redirect_data, array( 'id' => $existing ), $format, array( '%d' ) );
			} else {
				// Insert new redirect.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->insert( $table_name, $redirect_data, $format );
			}

			$imported++;
		}

		fclose( $handle );

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		if ( get_option( 's301r_use_htaccess', 0 ) ) {
			$htaccess = new S301R_Htaccess();
			$htaccess->update_rules();
		}

		return array(
			'imported' => $imported,
			'errors'   => $errors,
		);
	}

	/**
	 * Validate a CSV row.
	 *
	 * @param array $data    The row data.
	 * @param int   $row_num The row number.
	 * @return true|WP_Error True if valid, WP_Error otherwise.
	 */
	private function validate_row( $data, $row_num ) {
		if ( count( $data ) < 2 ) {
			return new WP_Error(
				'invalid_row',
				/* translators: %d: Row number */
				sprintf( __( 'Row %d: Missing required columns (source_url and destination_url).', 'simple-301-redirects' ), $row_num )
			);
		}

		if ( empty( trim( $data[0] ) ) || empty( trim( $data[1] ) ) ) {
			return new WP_Error(
				'empty_values',
				/* translators: %d: Row number */
				sprintf( __( 'Row %d: Source and destination URLs cannot be empty.', 'simple-301-redirects' ), $row_num )
			);
		}

		if ( isset( $data[2] ) && ! empty( $data[2] ) && ! in_array( absint( $data[2] ), array( 301, 302 ), true ) ) {
			return new WP_Error(
				'invalid_type',
				/* translators: %d: Row number */
				sprintf( __( 'Row %d: Redirect type must be 301 or 302.', 'simple-301-redirects' ), $row_num )
			);
		}

		return true;
	}

	/**
	 * Sanitize source URL.
	 *
	 * @param string $url The URL to sanitize.
	 * @return string Sanitized URL.
	 */
	private function sanitize_source_url( $url ) {
		$url = sanitize_text_field( trim( $url ) );

		// Parse and keep only the path.
		$parsed = wp_parse_url( $url );
		if ( isset( $parsed['path'] ) ) {
			$url = $parsed['path'];
		}

		// Ensure leading slash.
		if ( 0 !== strpos( $url, '/' ) ) {
			$url = '/' . $url;
		}

		return $url;
	}

	/**
	 * Sanitize destination URL.
	 *
	 * @param string $url The URL to sanitize.
	 * @return string Sanitized URL.
	 */
	private function sanitize_destination_url( $url ) {
		$url = sanitize_text_field( trim( $url ) );

		// If it's an absolute URL, validate it.
		if ( 0 === strpos( $url, 'http' ) ) {
			return esc_url_raw( $url );
		}

		// For relative URLs, ensure leading slash.
		if ( 0 !== strpos( $url, '/' ) ) {
			$url = '/' . $url;
		}

		return $url;
	}
}
