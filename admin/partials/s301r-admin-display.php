<?php
/**
 * Main admin display template.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get current tab.
$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'redirects';

// Define tabs.
$tabs = array(
	'redirects'     => __( 'Redirects', 'simple-301-redirects' ),
	'add-new'       => __( 'Add New', 'simple-301-redirects' ),
	'import-export' => __( 'Import/Export', 'simple-301-redirects' ),
	'settings'      => __( 'Settings', 'simple-301-redirects' ),
);

// Check for edit mode.
$edit_id  = isset( $_GET['redirect_id'] ) ? absint( $_GET['redirect_id'] ) : 0;
$redirect = null;

if ( $edit_id && 'add-new' === $current_tab ) {
	$redirect        = S301R_Admin::get_redirect( $edit_id );
	$tabs['add-new'] = __( 'Edit Redirect', 'simple-301-redirects' );
}

// Display messages.
$message = isset( $_GET['message'] ) ? sanitize_key( $_GET['message'] ) : '';
?>

<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Simple 301 Redirects', 'simple-301-redirects' ); ?></h1>
	<hr class="wp-header-end">

	<?php
	// Admin notices.
	if ( 'saved' === $message ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Redirect saved successfully.', 'simple-301-redirects' ); ?></p>
		</div>
		<?php
	} elseif ( 'deleted' === $message ) {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Redirect deleted successfully.', 'simple-301-redirects' ); ?></p>
		</div>
		<?php
	} elseif ( 'imported' === $message ) {
		$imported = isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0;
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %d: Number of redirects imported */
					esc_html( _n( '%d redirect imported successfully.', '%d redirects imported successfully.', $imported, 'simple-301-redirects' ) ),
					$imported
				);
				?>
			</p>
		</div>
		<?php
	}

	settings_errors( 's301r' );
	?>

	<nav class="nav-tab-wrapper wp-clearfix">
		<?php
		foreach ( $tabs as $tab_slug => $tab_title ) {
			$tab_url = add_query_arg(
				array(
					'page' => 's301r-redirects',
					'tab'  => $tab_slug,
				),
				admin_url( 'tools.php' )
			);

			$active_class = ( $current_tab === $tab_slug ) ? ' nav-tab-active' : '';

			printf(
				'<a href="%s" class="nav-tab%s">%s</a>',
				esc_url( $tab_url ),
				esc_attr( $active_class ),
				esc_html( $tab_title )
			);
		}
		?>
	</nav>

	<div class="s301r-admin-content">
		<?php
		switch ( $current_tab ) {
			case 'add-new':
				include S301R_PLUGIN_DIR . 'admin/partials/s301r-add-edit-form.php';
				break;

			case 'import-export':
				$import_export = new S301R_Import_Export();
				include S301R_PLUGIN_DIR . 'admin/partials/s301r-import-export.php';
				break;

			case 'settings':
				$settings = new S301R_Settings();
				include S301R_PLUGIN_DIR . 'admin/partials/s301r-settings-display.php';
				break;

			default:
				// Redirects list.
				?>
				<form method="get">
					<input type="hidden" name="page" value="s301r-redirects">
					<?php
					$this->list_table->prepare_items();
					$this->list_table->search_box( __( 'Search Redirects', 'simple-301-redirects' ), 's301r_search' );
					$this->list_table->display();
					?>
				</form>
				<?php
				break;
		}
		?>
	</div>
</div>
