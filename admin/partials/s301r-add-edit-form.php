<?php
/**
 * Add/Edit redirect form template.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get redirect data if editing.
$redirect_id     = $redirect ? $redirect->id : 0;
$source_url      = $redirect ? $redirect->source_url : '';
$destination_url = $redirect ? $redirect->destination_url : '';
$redirect_type   = $redirect ? (int) $redirect->redirect_type : 301;
$is_enabled      = $redirect ? (bool) $redirect->is_enabled : true;

$form_title = $redirect_id ? __( 'Edit Redirect', 'simple-301-redirects' ) : __( 'Add New Redirect', 'simple-301-redirects' );
?>

<div class="s301r-form-wrapper">
	<h2><?php echo esc_html( $form_title ); ?></h2>

	<form method="post" action="<?php echo esc_url( admin_url( 'tools.php?page=s301r-redirects' ) ); ?>" class="s301r-redirect-form">
		<?php wp_nonce_field( 's301r_save_redirect', 's301r_nonce' ); ?>
		<input type="hidden" name="redirect_id" value="<?php echo esc_attr( $redirect_id ); ?>">

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="source_url"><?php esc_html_e( 'Source URL', 'simple-301-redirects' ); ?></label>
					</th>
					<td>
						<input type="text" name="source_url" id="source_url" class="regular-text code" value="<?php echo esc_attr( $source_url ); ?>" required placeholder="/old-page">
						<p class="description">
							<?php esc_html_e( 'The URL path to redirect from. Use * as a wildcard (e.g., /old-blog/*).', 'simple-301-redirects' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="destination_url"><?php esc_html_e( 'Destination URL', 'simple-301-redirects' ); ?></label>
					</th>
					<td>
						<input type="text" name="destination_url" id="destination_url" class="regular-text code" value="<?php echo esc_attr( $destination_url ); ?>" required placeholder="/new-page">
						<p class="description">
							<?php esc_html_e( 'The URL to redirect to. Can be relative (/new-page) or absolute (https://example.com/page). Use * in destination to pass wildcard match.', 'simple-301-redirects' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="redirect_type"><?php esc_html_e( 'Redirect Type', 'simple-301-redirects' ); ?></label>
					</th>
					<td>
						<select name="redirect_type" id="redirect_type">
							<option value="301" <?php selected( $redirect_type, 301 ); ?>>
								<?php esc_html_e( '301 - Permanent Redirect', 'simple-301-redirects' ); ?>
							</option>
							<option value="302" <?php selected( $redirect_type, 302 ); ?>>
								<?php esc_html_e( '302 - Temporary Redirect', 'simple-301-redirects' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( '301 redirects are cached by browsers and pass SEO value. Use 302 for temporary redirects.', 'simple-301-redirects' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'simple-301-redirects' ); ?></th>
					<td>
						<label for="is_enabled">
							<input type="checkbox" name="is_enabled" id="is_enabled" value="1" <?php checked( $is_enabled ); ?>>
							<?php esc_html_e( 'Enabled', 'simple-301-redirects' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Uncheck to temporarily disable this redirect without deleting it.', 'simple-301-redirects' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>

		<?php
		submit_button(
			$redirect_id ? __( 'Update Redirect', 'simple-301-redirects' ) : __( 'Add Redirect', 'simple-301-redirects' ),
			'primary',
			's301r_save_redirect'
		);
		?>

		<?php if ( $redirect_id ) : ?>
			<a href="<?php echo esc_url( admin_url( 'tools.php?page=s301r-redirects' ) ); ?>" class="button">
				<?php esc_html_e( 'Cancel', 'simple-301-redirects' ); ?>
			</a>
		<?php endif; ?>
	</form>
</div>
