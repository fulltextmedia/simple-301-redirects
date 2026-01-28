<?php
/**
 * Redirects list table.
 *
 * @package Simple_301_Redirects
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load WP_List_Table if not available.
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class S301R_List_Table
 *
 * Displays redirects in a WordPress admin list table.
 */
class S301R_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'redirect',
				'plural'   => 'redirects',
				'ajax'     => true,
			)
		);
	}

	/**
	 * Get table columns.
	 *
	 * @return array Column definitions.
	 */
	public function get_columns() {
		return array(
			'cb'              => '<input type="checkbox" />',
			'source_url'      => __( 'Source URL', 'simple-301-redirects' ),
			'destination_url' => __( 'Destination URL', 'simple-301-redirects' ),
			'redirect_type'   => __( 'Type', 'simple-301-redirects' ),
			'hit_count'       => __( 'Hits', 'simple-301-redirects' ),
			'is_enabled'      => __( 'Status', 'simple-301-redirects' ),
		);
	}

	/**
	 * Get sortable columns.
	 *
	 * @return array Sortable column definitions.
	 */
	public function get_sortable_columns() {
		return array(
			'source_url'    => array( 'source_url', false ),
			'redirect_type' => array( 'redirect_type', false ),
			'hit_count'     => array( 'hit_count', true ),
			'is_enabled'    => array( 'is_enabled', false ),
		);
	}

	/**
	 * Get bulk actions.
	 *
	 * @return array Bulk action definitions.
	 */
	public function get_bulk_actions() {
		return array(
			'bulk_delete'  => __( 'Delete', 'simple-301-redirects' ),
			'bulk_enable'  => __( 'Enable', 'simple-301-redirects' ),
			'bulk_disable' => __( 'Disable', 'simple-301-redirects' ),
		);
	}

	/**
	 * Prepare items for display.
	 */
	public function prepare_items() {
		global $wpdb;

		$table_name = $wpdb->prefix . 's301r_redirects';

		// Set up column headers.
		$this->_column_headers = array(
			$this->get_columns(),
			array(),
			$this->get_sortable_columns(),
		);

		// Process bulk actions.
		$this->process_bulk_action();

		// Pagination.
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;

		// Build query.
		$where = '1=1';

		// Search filter.
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		if ( ! empty( $search ) ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare(
				' AND (source_url LIKE %s OR destination_url LIKE %s)',
				$like,
				$like
			);
		}

		// Sorting.
		$orderby_whitelist = array( 'source_url', 'redirect_type', 'hit_count', 'is_enabled' );
		$orderby           = isset( $_REQUEST['orderby'] ) && in_array( $_REQUEST['orderby'], $orderby_whitelist, true )
			? sanitize_key( $_REQUEST['orderby'] )
			: 'id';

		$order = isset( $_REQUEST['order'] ) && in_array( strtoupper( $_REQUEST['order'] ), array( 'ASC', 'DESC' ), true )
			? strtoupper( sanitize_key( $_REQUEST['order'] ) )
			: 'DESC';

		// Get total items.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_items = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE {$where}" );

		// Get items.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);

		// Set pagination args.
		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Process bulk actions.
	 */
	public function process_bulk_action() {
		$action = $this->current_action();

		if ( ! $action ) {
			return;
		}

		// Verify nonce.
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_key( $_REQUEST['_wpnonce'] ) : '';
		if ( ! wp_verify_nonce( $nonce, 'bulk-' . $this->_args['plural'] ) ) {
			return;
		}

		// Check capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$redirect_ids = isset( $_REQUEST['redirect'] ) ? array_map( 'absint', (array) $_REQUEST['redirect'] ) : array();

		if ( empty( $redirect_ids ) ) {
			return;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 's301r_redirects';

		switch ( $action ) {
			case 'bulk_delete':
				foreach ( $redirect_ids as $id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );
				}
				break;

			case 'bulk_enable':
				foreach ( $redirect_ids as $id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update( $table_name, array( 'is_enabled' => 1 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
				}
				break;

			case 'bulk_disable':
				foreach ( $redirect_ids as $id ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update( $table_name, array( 'is_enabled' => 0 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
				}
				break;
		}

		// Invalidate cache.
		S301R_Cache::invalidate();

		// Sync htaccess if enabled.
		if ( get_option( 's301r_use_htaccess', 0 ) ) {
			$htaccess = new S301R_Htaccess();
			$htaccess->update_rules();
		}
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param object $item The current item.
	 * @return string Checkbox HTML.
	 */
	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="redirect[]" value="%d" />',
			$item->id
		);
	}

	/**
	 * Render the source URL column with row actions.
	 *
	 * @param object $item The current item.
	 * @return string Column HTML.
	 */
	public function column_source_url( $item ) {
		$edit_url   = add_query_arg(
			array(
				'page'        => 's301r-redirects',
				'tab'         => 'add-new',
				'redirect_id' => $item->id,
			),
			admin_url( 'tools.php' )
		);
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'        => 's301r-redirects',
					'action'      => 'delete',
					'redirect_id' => $item->id,
				),
				admin_url( 'tools.php' )
			),
			's301r_delete'
		);

		$actions = array(
			'edit'   => sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), __( 'Edit', 'simple-301-redirects' ) ),
			'delete' => sprintf(
				'<a href="%s" class="s301r-delete" data-id="%d">%s</a>',
				esc_url( $delete_url ),
				$item->id,
				__( 'Delete', 'simple-301-redirects' )
			),
		);

		$wildcard_badge = $item->is_wildcard ? ' <span class="s301r-badge s301r-badge-wildcard">' . esc_html__( 'Wildcard', 'simple-301-redirects' ) . '</span>' : '';

		return sprintf(
			'<strong><a href="%s" class="row-title">%s</a></strong>%s%s',
			esc_url( $edit_url ),
			esc_html( $item->source_url ),
			$wildcard_badge,
			$this->row_actions( $actions )
		);
	}

	/**
	 * Render the destination URL column.
	 *
	 * @param object $item The current item.
	 * @return string Column HTML.
	 */
	public function column_destination_url( $item ) {
		$url = $item->destination_url;

		// Truncate long URLs for display.
		$display_url = strlen( $url ) > 50 ? substr( $url, 0, 47 ) . '...' : $url;

		return sprintf(
			'<a href="%s" target="_blank" title="%s">%s</a>',
			esc_url( $url ),
			esc_attr( $url ),
			esc_html( $display_url )
		);
	}

	/**
	 * Render the redirect type column.
	 *
	 * @param object $item The current item.
	 * @return string Column HTML.
	 */
	public function column_redirect_type( $item ) {
		$class = 301 === (int) $item->redirect_type ? 's301r-badge-301' : 's301r-badge-302';
		return sprintf(
			'<span class="s301r-badge %s">%d</span>',
			esc_attr( $class ),
			(int) $item->redirect_type
		);
	}

	/**
	 * Render the hit count column.
	 *
	 * @param object $item The current item.
	 * @return string Column HTML.
	 */
	public function column_hit_count( $item ) {
		return sprintf(
			'<span class="s301r-hit-count" data-id="%d">%s</span>
			<button type="button" class="button-link s301r-reset-hits" data-id="%d" title="%s">
				<span class="dashicons dashicons-image-rotate"></span>
			</button>',
			$item->id,
			number_format_i18n( $item->hit_count ),
			$item->id,
			esc_attr__( 'Reset hits', 'simple-301-redirects' )
		);
	}

	/**
	 * Render the status column.
	 *
	 * @param object $item The current item.
	 * @return string Column HTML.
	 */
	public function column_is_enabled( $item ) {
		$enabled = (bool) $item->is_enabled;
		$class   = $enabled ? 's301r-status-enabled' : 's301r-status-disabled';
		$label   = $enabled ? __( 'Enabled', 'simple-301-redirects' ) : __( 'Disabled', 'simple-301-redirects' );

		return sprintf(
			'<button type="button" class="button s301r-toggle-status %s" data-id="%d">%s</button>',
			esc_attr( $class ),
			$item->id,
			esc_html( $label )
		);
	}

	/**
	 * Default column renderer.
	 *
	 * @param object $item        The current item.
	 * @param string $column_name The column name.
	 * @return string Column HTML.
	 */
	public function column_default( $item, $column_name ) {
		return esc_html( $item->$column_name );
	}

	/**
	 * Message to display when no items are found.
	 */
	public function no_items() {
		esc_html_e( 'No redirects found.', 'simple-301-redirects' );
	}

	/**
	 * Extra controls to be displayed between bulk actions and pagination.
	 *
	 * @param string $which Top or bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		?>
		<div class="alignleft actions">
			<a href="<?php echo esc_url( add_query_arg( array( 'page' => 's301r-redirects', 'tab' => 'add-new' ), admin_url( 'tools.php' ) ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Add New', 'simple-301-redirects' ); ?>
			</a>
		</div>
		<?php
	}
}
