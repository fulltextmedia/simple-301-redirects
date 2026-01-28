<?php
/**
 * Plugin Name:       Simple 301 Redirects
 * Plugin URI:        https://github.com/jesperberg/simple-301-redirects
 * Description:       A lightweight, free plugin for managing 301 and 302 redirects. Simple, fast, and no upsells.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Jesper Berg
 * Author URI:        https://github.com/jesperberg
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-301-redirects
 * Domain Path:       /languages
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'S301R_VERSION', '1.0.0' );
define( 'S301R_PLUGIN_FILE', __FILE__ );
define( 'S301R_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'S301R_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'S301R_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load plugin dependencies.
 */
function s301r_load_dependencies() {
	// Core classes.
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-activator.php';
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-deactivator.php';
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-cache.php';
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-redirect.php';
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-i18n.php';

	// Admin classes (only in admin context).
	if ( is_admin() ) {
		require_once S301R_PLUGIN_DIR . 'admin/class-s301r-admin.php';
		require_once S301R_PLUGIN_DIR . 'admin/class-s301r-list-table.php';
		require_once S301R_PLUGIN_DIR . 'admin/class-s301r-settings.php';
		require_once S301R_PLUGIN_DIR . 'admin/class-s301r-import-export.php';
	}

	// htaccess class (needed for both admin and deactivation).
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-htaccess.php';
}

/**
 * Plugin activation hook.
 */
function s301r_activate() {
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-activator.php';
	S301R_Activator::activate();
}
register_activation_hook( __FILE__, 's301r_activate' );

/**
 * Plugin deactivation hook.
 */
function s301r_deactivate() {
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-deactivator.php';
	require_once S301R_PLUGIN_DIR . 'includes/class-s301r-htaccess.php';
	S301R_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 's301r_deactivate' );

/**
 * Initialize the plugin.
 */
function s301r_init() {
	s301r_load_dependencies();

	// Load text domain.
	$i18n = new S301R_I18n();
	add_action( 'plugins_loaded', array( $i18n, 'load_textdomain' ) );

	// Initialize redirect handler (frontend only).
	if ( ! is_admin() ) {
		$redirect = new S301R_Redirect();
		add_action( 'template_redirect', array( $redirect, 'maybe_redirect' ), 1 );
	}

	// Initialize admin.
	if ( is_admin() ) {
		$admin = new S301R_Admin();
		$admin->init();
	}
}
add_action( 'plugins_loaded', 's301r_init', 0 );
