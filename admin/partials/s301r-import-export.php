<?php
/**
 * Import/Export page template.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="s301r-import-export-wrapper">
	<div class="s301r-export-section">
		<h3><?php esc_html_e( 'Export Redirects', 'simple-301-redirects' ); ?></h3>
		<p><?php esc_html_e( 'Download all your redirects as a CSV file. This can be used as a backup or to import into another site.', 'simple-301-redirects' ); ?></p>

		<form method="post" action="">
			<?php wp_nonce_field( 's301r_export', 's301r_export_nonce' ); ?>
			<?php submit_button( __( 'Export to CSV', 'simple-301-redirects' ), 'secondary', 's301r_export', false ); ?>
		</form>
	</div>

	<div class="s301r-import-section">
		<h3><?php esc_html_e( 'Import Redirects', 'simple-301-redirects' ); ?></h3>
		<p><?php esc_html_e( 'Upload a CSV file to import redirects. Existing redirects with the same source URL will be updated.', 'simple-301-redirects' ); ?></p>

		<form method="post" action="" enctype="multipart/form-data" id="s301r-import-form">
			<?php wp_nonce_field( 's301r_import', 's301r_import_nonce' ); ?>

			<p>
				<input type="file" name="s301r_import_file" id="s301r-import-file" accept=".csv">
			</p>

			<?php submit_button( __( 'Import from CSV', 'simple-301-redirects' ), 'secondary', 's301r_import', false ); ?>
		</form>

		<h4><?php esc_html_e( 'CSV Format', 'simple-301-redirects' ); ?></h4>
		<p><?php esc_html_e( 'The CSV file should have the following columns:', 'simple-301-redirects' ); ?></p>

		<div class="s301r-csv-format">
			<code>source_url,destination_url,redirect_type,is_enabled
/old-page,/new-page,301,1
/blog/*,/news/*,301,1
/temp-page,https://example.com/page,302,0</code>
		</div>

		<ul>
			<li><strong>source_url</strong> <?php esc_html_e( '(required)', 'simple-301-redirects' ); ?> - <?php esc_html_e( 'The URL path to redirect from. Use * for wildcards.', 'simple-301-redirects' ); ?></li>
			<li><strong>destination_url</strong> <?php esc_html_e( '(required)', 'simple-301-redirects' ); ?> - <?php esc_html_e( 'The URL to redirect to (relative or absolute).', 'simple-301-redirects' ); ?></li>
			<li><strong>redirect_type</strong> <?php esc_html_e( '(optional)', 'simple-301-redirects' ); ?> - <?php esc_html_e( '301 or 302. Defaults to 301.', 'simple-301-redirects' ); ?></li>
			<li><strong>is_enabled</strong> <?php esc_html_e( '(optional)', 'simple-301-redirects' ); ?> - <?php esc_html_e( '1 for enabled, 0 for disabled. Defaults to 1.', 'simple-301-redirects' ); ?></li>
		</ul>
	</div>
</div>
