<?php
/**
 * Settings page template.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get current settings.
$use_htaccess        = get_option( 's301r_use_htaccess', 0 );
$delete_on_uninstall = get_option( 's301r_delete_on_uninstall', 0 );

// Get htaccess status.
$htaccess_status = $settings->get_htaccess_status();
?>

<div class="s301r-settings-wrapper">
	<h3><?php esc_html_e( 'Plugin Settings', 'simple-301-redirects' ); ?></h3>

	<form method="post" action="">
		<?php wp_nonce_field( 's301r_settings', 's301r_settings_nonce' ); ?>

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Redirect Method', 'simple-301-redirects' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="s301r_use_htaccess" value="1" <?php checked( $use_htaccess ); ?> <?php disabled( ! $htaccess_status['available'] ); ?>>
								<?php esc_html_e( 'Use htaccess/mod_rewrite for redirects', 'simple-301-redirects' ); ?>
							</label>

							<?php if ( $htaccess_status['available'] ) : ?>
								<p class="description">
									<?php esc_html_e( 'When enabled, redirects are handled by Apache before PHP loads, making them faster. This requires Apache with mod_rewrite.', 'simple-301-redirects' ); ?>
								</p>

								<?php if ( $use_htaccess ) : ?>
									<p class="description">
										<span class="dashicons dashicons-yes-alt" style="color: #00a32a;"></span>
										<?php esc_html_e( 'htaccess rules are active.', 'simple-301-redirects' ); ?>
									</p>
								<?php endif; ?>
							<?php else : ?>
								<div class="s301r-htaccess-warning">
									<strong><?php esc_html_e( 'htaccess is not available', 'simple-301-redirects' ); ?></strong>
									<?php
									if ( ! $htaccess_status['file_exists'] ) {
										esc_html_e( 'The .htaccess file does not exist.', 'simple-301-redirects' );
									} elseif ( ! $htaccess_status['writable'] ) {
										esc_html_e( 'The .htaccess file is not writable. Please check file permissions.', 'simple-301-redirects' );
									} else {
										esc_html_e( 'mod_rewrite is not available. You may not be using Apache, or mod_rewrite is not enabled.', 'simple-301-redirects' );
									}
									?>
									<br>
									<?php esc_html_e( 'Redirects will be handled by PHP instead (this works on all servers).', 'simple-301-redirects' ); ?>
								</div>
							<?php endif; ?>
						</fieldset>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Uninstall Behavior', 'simple-301-redirects' ); ?></th>
					<td>
						<fieldset>
							<label>
								<input type="checkbox" name="s301r_delete_on_uninstall" value="1" <?php checked( $delete_on_uninstall ); ?>>
								<?php esc_html_e( 'Delete all data when plugin is uninstalled', 'simple-301-redirects' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'When checked, all redirects and settings will be permanently deleted if you delete this plugin. Leave unchecked to preserve data for reinstallation.', 'simple-301-redirects' ); ?>
							</p>
						</fieldset>
					</td>
				</tr>
			</tbody>
		</table>

		<?php submit_button( __( 'Save Settings', 'simple-301-redirects' ), 'primary', 's301r_save_settings' ); ?>
	</form>

	<hr>

	<h3><?php esc_html_e( 'Tools', 'simple-301-redirects' ); ?></h3>

	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Reset Hit Counters', 'simple-301-redirects' ); ?></th>
				<td>
					<form method="post" action="" style="display: inline;">
						<?php wp_nonce_field( 's301r_reset_hits', 's301r_reset_hits_nonce' ); ?>
						<button type="submit" name="s301r_reset_all_hits" class="button" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to reset all hit counters? This cannot be undone.', 'simple-301-redirects' ) ); ?>');">
							<?php esc_html_e( 'Reset All Hit Counters', 'simple-301-redirects' ); ?>
						</button>
					</form>
					<p class="description">
						<?php esc_html_e( 'Reset the hit counter for all redirects to zero.', 'simple-301-redirects' ); ?>
					</p>
				</td>
			</tr>

			<?php if ( $use_htaccess && $htaccess_status['available'] ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Regenerate htaccess Rules', 'simple-301-redirects' ); ?></th>
				<td>
					<form method="post" action="" style="display: inline;">
						<?php wp_nonce_field( 's301r_regenerate_htaccess', 's301r_regenerate_htaccess_nonce' ); ?>
						<button type="submit" name="s301r_regenerate_htaccess" class="button">
							<?php esc_html_e( 'Regenerate Rules', 'simple-301-redirects' ); ?>
						</button>
					</form>
					<p class="description">
						<?php esc_html_e( 'Manually regenerate the htaccess redirect rules. Useful if rules become out of sync.', 'simple-301-redirects' ); ?>
					</p>
				</td>
			</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<hr>

	<h3><?php esc_html_e( 'System Information', 'simple-301-redirects' ); ?></h3>

	<table class="widefat" style="max-width: 500px;">
		<tbody>
			<tr>
				<td><strong><?php esc_html_e( 'Plugin Version', 'simple-301-redirects' ); ?></strong></td>
				<td><?php echo esc_html( S301R_VERSION ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'WordPress Version', 'simple-301-redirects' ); ?></strong></td>
				<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'PHP Version', 'simple-301-redirects' ); ?></strong></td>
				<td><?php echo esc_html( phpversion() ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Server Software', 'simple-301-redirects' ); ?></strong></td>
				<td><?php echo esc_html( isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : __( 'Unknown', 'simple-301-redirects' ) ); ?></td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'mod_rewrite Available', 'simple-301-redirects' ); ?></strong></td>
				<td>
					<?php if ( $htaccess_status['available'] ) : ?>
						<span style="color: #00a32a;"><?php esc_html_e( 'Yes', 'simple-301-redirects' ); ?></span>
					<?php else : ?>
						<span style="color: #d63638;"><?php esc_html_e( 'No', 'simple-301-redirects' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><strong><?php esc_html_e( 'Active Redirect Method', 'simple-301-redirects' ); ?></strong></td>
				<td>
					<?php
					if ( $use_htaccess && $htaccess_status['available'] ) {
						esc_html_e( 'htaccess (Apache mod_rewrite)', 'simple-301-redirects' );
					} else {
						esc_html_e( 'PHP (WordPress template_redirect)', 'simple-301-redirects' );
					}
					?>
				</td>
			</tr>
		</tbody>
	</table>
</div>
