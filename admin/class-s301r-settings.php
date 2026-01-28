<?php
/**
 * Settings page handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_Settings
 *
 * Handles plugin settings page.
 */
class S301R_Settings {

	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_settings' ) );
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			's301r_settings',
			's301r_use_htaccess',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);

		register_setting(
			's301r_settings',
			's301r_delete_on_uninstall',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);
	}

	/**
	 * Handle settings form submission.
	 */
	public function handle_settings() {
		if ( ! isset( $_POST['s301r_save_settings'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_POST['s301r_settings_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['s301r_settings_nonce'] ), 's301r_settings' ) ) {
			add_settings_error( 's301r', 's301r_settings_error', __( 'Security check failed.', 'simple-301-redirects' ), 'error' );
			return;
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			add_settings_error( 's301r', 's301r_settings_error', __( 'Permission denied.', 'simple-301-redirects' ), 'error' );
			return;
		}

		// Save settings.
		$use_htaccess        = isset( $_POST['s301r_use_htaccess'] ) ? 1 : 0;
		$delete_on_uninstall = isset( $_POST['s301r_delete_on_uninstall'] ) ? 1 : 0;

		$old_use_htaccess = get_option( 's301r_use_htaccess', 0 );

		update_option( 's301r_use_htaccess', $use_htaccess );
		update_option( 's301r_delete_on_uninstall', $delete_on_uninstall );

		// Handle htaccess changes.
		$htaccess = new S301R_Htaccess();

		if ( $use_htaccess && ! $old_use_htaccess ) {
			// Enabling htaccess - write rules.
			$result = $htaccess->update_rules();
			if ( is_wp_error( $result ) ) {
				add_settings_error( 's301r', 's301r_htaccess_error', $result->get_error_message(), 'error' );
			}
		} elseif ( ! $use_htaccess && $old_use_htaccess ) {
			// Disabling htaccess - remove rules.
			$htaccess->remove_rules();
		}

		add_settings_error( 's301r', 's301r_settings_updated', __( 'Settings saved.', 'simple-301-redirects' ), 'success' );
	}

	/**
	 * Handle reset all hits action.
	 */
	public function handle_reset_all_hits() {
		if ( ! isset( $_POST['s301r_reset_all_hits'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_POST['s301r_settings_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['s301r_settings_nonce'] ), 's301r_settings' ) ) {
			return;
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "UPDATE {$table_name} SET hit_count = 0" );

		add_settings_error( 's301r', 's301r_hits_reset', __( 'All hit counters have been reset.', 'simple-301-redirects' ), 'success' );
	}

	/**
	 * Get htaccess status for display.
	 *
	 * @return array Status information.
	 */
	public function get_htaccess_status() {
		$htaccess = new S301R_Htaccess();
		return $htaccess->get_status();
	}
}
