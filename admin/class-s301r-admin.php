<?php
/**
 * Admin controller.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Admin
 *
 * Handles all admin functionality.
 */
class S301R_Admin {

	/**
	 * The list table instance.
	 *
	 * @var S301R_List_Table
	 */
	private $list_table;

	/**
	 * Initialize admin hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_s301r_toggle_redirect', array( $this, 'ajax_toggle_redirect' ) );
		add_action( 'wp_ajax_s301r_delete_redirect', array( $this, 'ajax_delete_redirect' ) );
		add_action( 'wp_ajax_s301r_reset_hits', array( $this, 'ajax_reset_hits' ) );
	}

	/**
	 * Register the admin menu under Tools.
	 */
	public function register_menu() {
		$hook = add_management_page(
			__( '301 Redirects', 'simple-301-redirects' ),
			__( '301 Redirects', 'simple-301-redirects' ),
			'manage_options',
			's301r-redirects',
			array( $this, 'display_admin_page' )
		);

		// Load list table on the correct screen.
		add_action( "load-{$hook}", array( $this, 'load_list_table' ) );
	}

	/**
	 * Load the list table class.
	 */
	public function load_list_table() {
		$this->list_table = new S301R_List_Table();
	}

	/**
	 * Enqueue admin CSS and JavaScript.
	 *
	 * @param string $hook The current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		// Only load on our plugin pages.
		if ( 'tools_page_s301r-redirects' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			's301r-admin',
			S301R_PLUGIN_URL . 'admin/css/s301r-admin.css',
			array(),
			S301R_VERSION
		);

		wp_enqueue_script(
			's301r-admin',
			S301R_PLUGIN_URL . 'admin/js/s301r-admin.js',
			array( 'jquery' ),
			S301R_VERSION,
			true
		);

		wp_localize_script(
			's301r-admin',
			's301r',
			array(
				'ajax_url'           => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 's301r_ajax' ),
				'confirm_delete'     => __( 'Are you sure you want to delete this redirect?', 'simple-301-redirects' ),
				'confirm_bulk_delete' => __( 'Are you sure you want to delete the selected redirects?', 'simple-301-redirects' ),
				'confirm_reset_hits' => __( 'Are you sure you want to reset the hit counter?', 'simple-301-redirects' ),
			)
		);
	}

	/**
	 * Display the main admin page.
	 */
	public function display_admin_page() {
		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'simple-301-redirects' ) );
		}

		// Get current tab.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'redirects';

		// Include the main view.
		include S301R_PLUGIN_DIR . 'admin/partials/s301r-admin-display.php';
	}

	/**
	 * Handle form submissions and actions.
	 */
	public function handle_actions() {
		// Handle save redirect.
		if ( isset( $_POST['s301r_save_redirect'] ) ) {
			$this->save_redirect();
		}

		// Handle single delete.
		if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['redirect_id'] ) ) {
			$this->delete_redirect();
		}
	}

	/**
	 * Save a redirect (add or edit).
	 */
	private function save_redirect() {
		// Verify nonce.
		if ( ! isset( $_POST['s301r_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['s301r_nonce'] ), 's301r_save_redirect' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'simple-301-redirects' ) );
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'simple-301-redirects' ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// Sanitize and validate input.
		$redirect_id     = isset( $_POST['redirect_id'] ) ? absint( $_POST['redirect_id'] ) : 0;
		$source_url      = isset( $_POST['source_url'] ) ? $this->sanitize_source_url( wp_unslash( $_POST['source_url'] ) ) : '';
		$destination_url = isset( $_POST['destination_url'] ) ? $this->sanitize_destination_url( wp_unslash( $_POST['destination_url'] ) ) : '';
		$redirect_type   = isset( $_POST['redirect_type'] ) ? absint( $_POST['redirect_type'] ) : 301;
		$is_enabled      = isset( $_POST['is_enabled'] ) ? 1 : 0;

		// Validate required fields.
		if ( empty( $source_url ) || empty( $destination_url ) ) {
			add_settings_error(
				's301r',
				's301r_error',
				__( 'Source and destination URLs are required.', 'simple-301-redirects' ),
				'error'
			);
			return;
		}

		// Validate redirect type.
		if ( ! in_array( $redirect_type, array( 301, 302 ), true ) ) {
			$redirect_type = 301;
		}

		// Detect wildcard.
		$is_wildcard = ( false !== strpos( $source_url, '*' ) ) ? 1 : 0;

		// Prepare data.
		$data = array(
			'source_url'      => $source_url,
			'destination_url' => $destination_url,
			'redirect_type'   => $redirect_type,
			'is_wildcard'     => $is_wildcard,
			'is_enabled'      => $is_enabled,
		);

		$format = array( '%s', '%s', '%d', '%d', '%d' );

		// Insert or update.
		if ( $redirect_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $table_name, $data, array( 'id' => $redirect_id ), $format, array( '%d' ) );
			$message = __( 'Redirect updated successfully.', 'simple-301-redirects' );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert( $table_name, $data, $format );
			$message = __( 'Redirect added successfully.', 'simple-301-redirects' );
		}

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		$this->maybe_sync_htaccess();

		// Redirect back to list with success message.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 's301r-redirects',
					'message' => 'saved',
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Delete a redirect.
	 */
	private function delete_redirect() {
		// Verify nonce.
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 's301r_delete' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'simple-301-redirects' ) );
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'simple-301-redirects' ) );
		}

		global $wpdb;
		$table_name  = $wpdb->prefix . 's301r_redirects';
		$redirect_id = absint( $_GET['redirect_id'] );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $table_name, array( 'id' => $redirect_id ), array( '%d' ) );

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		$this->maybe_sync_htaccess();

		// Redirect back to list.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 's301r-redirects',
					'message' => 'deleted',
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * AJAX handler: Toggle redirect enabled/disabled.
	 */
	public function ajax_toggle_redirect() {
		check_ajax_referer( 's301r_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'simple-301-redirects' ) ) );
		}

		$redirect_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( ! $redirect_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'simple-301-redirects' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// Get current status.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$current = $wpdb->get_var(
			$wpdb->prepare( "SELECT is_enabled FROM {$table_name} WHERE id = %d", $redirect_id )
		);

		if ( null === $current ) {
			wp_send_json_error( array( 'message' => __( 'Redirect not found.', 'simple-301-redirects' ) ) );
		}

		// Toggle status.
		$new_status = $current ? 0 : 1;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$table_name,
			array( 'is_enabled' => $new_status ),
			array( 'id' => $redirect_id ),
			array( '%d' ),
			array( '%d' )
		);

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		$this->maybe_sync_htaccess();

		wp_send_json_success(
			array(
				'new_status' => $new_status,
				'label'      => $new_status ? __( 'Enabled', 'simple-301-redirects' ) : __( 'Disabled', 'simple-301-redirects' ),
			)
		);
	}

	/**
	 * AJAX handler: Delete redirect.
	 */
	public function ajax_delete_redirect() {
		check_ajax_referer( 's301r_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'simple-301-redirects' ) ) );
		}

		$redirect_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( ! $redirect_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'simple-301-redirects' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $table_name, array( 'id' => $redirect_id ), array( '%d' ) );

		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete redirect.', 'simple-301-redirects' ) ) );
		}

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		$this->maybe_sync_htaccess();

		wp_send_json_success( array( 'message' => __( 'Redirect deleted.', 'simple-301-redirects' ) ) );
	}

	/**
	 * AJAX handler: Reset hit counter.
	 */
	public function ajax_reset_hits() {
		check_ajax_referer( 's301r_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'simple-301-redirects' ) ) );
		}

		$redirect_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( ! $redirect_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid redirect ID.', 'simple-301-redirects' ) ) );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$table_name,
			array( 'hit_count' => 0 ),
			array( 'id' => $redirect_id ),
			array( '%d' ),
			array( '%d' )
		);

		wp_send_json_success( array( 'message' => __( 'Hit counter reset.', 'simple-301-redirects' ) ) );
	}

	/**
	 * Sanitize source URL.
	 *
	 * @param string $url The URL to sanitize.
	 * @return string Sanitized URL.
	 */
	private function sanitize_source_url( $url ) {
		$url = sanitize_text_field( $url );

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
		$url = sanitize_text_field( $url );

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

	/**
	 * Sync htaccess if the option is enabled.
	 */
	private function maybe_sync_htaccess() {
		if ( get_option( 's301r_use_htaccess', 0 ) ) {
			$htaccess = new S301R_Htaccess();
			$htaccess->update_rules();
		}
	}

	/**
	 * Get a redirect by ID.
	 *
	 * @param int $redirect_id The redirect ID.
	 * @return object|null Redirect object or null.
	 */
	public static function get_redirect( $redirect_id ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d", $redirect_id )
		);
	}
}
