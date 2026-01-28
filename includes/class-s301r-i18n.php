<?php
/**
 * Internationalization handler.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class S301R_I18n
 *
 * Loads the plugin text domain for translations.
 */
class S301R_I18n {

	/**
	 * Load the plugin text domain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'simple-301-redirects',
			false,
			dirname( S301R_PLUGIN_BASENAME ) . '/languages/'
		);
	}
}
