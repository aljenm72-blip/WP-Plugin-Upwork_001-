<?php
/**
 * Admin menu, list table, and single submission view for Bund Quote Requests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bund_Tool_Admin {

	const MENU_SLUG = 'bund-quote-requests';
	const PER_PAGE = 50;

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_add_to_sales' ) );
	}

	/**
	 * Handle "Add to Sales menu" action: add the Bund page under the header Sales dropdown.
	 */
	public static function handle_add_to_sales() {
		if ( ! isset( $_GET['add_to_sales'] ) || ! isset( $_GET['_wpnonce'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( $_GET['_wpnonce'] ), 'bund_add_to_sales' ) ) {
			return;
		}
		$result = Bund_Tool_Setup::ensure_in_sales_menu();
		set_transient( 'bund_tool_sales_message', $result, 45 );
		wp_safe_redirect( remove_query_arg( array( 'add_to_sales', '_wpnonce' ) ) );
		exit;
	}

	public static function add_menu() {
		add_menu_page(
			__( 'Bund Quote Requests', 'chatoyer-bund-tool' ),
			__( 'Bund Quote Requests', 'chatoyer-bund-tool' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-feedback',
			30
		);
	}

	public static function render_page() {
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		if ( $action === 'view' && $id > 0 ) {
			self::render_view( $id );
			return;
		}

		self::render_list();
	}

	protected static function render_list() {
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$offset = ( $page - 1 ) * self::PER_PAGE;
		$items  = Bund_Tool_DB::get_list( self::PER_PAGE, $offset );
		$total  = Bund_Tool_DB::get_count();
		$pages  = $total > 0 ? (int) ceil( $total / self::PER_PAGE ) : 1;

		echo '<div class="wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Bund Quote Requests', 'chatoyer-bund-tool' ) . '</h1>';
		$add_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&add_to_sales=1&_wpnonce=' . wp_create_nonce( 'bund_add_to_sales' ) );
		echo ' <a href="' . esc_url( $add_url ) . '" class="page-title-action">' . esc_html__( 'Add to Sales menu', 'chatoyer-bund-tool' ) . '</a>';
		echo '<hr class="wp-header-end">';

		$sales_msg = get_transient( 'bund_tool_sales_message' );
		if ( $sales_msg && is_array( $sales_msg ) ) {
			delete_transient( 'bund_tool_sales_message' );
			echo '<div class="notice notice-' . ( ! empty( $sales_msg['ok'] ) ? 'success' : 'error' ) . ' is-dismissible"><p>' . esc_html( $sales_msg['message'] ) . '</p></div>';
		}

		if ( empty( $items ) ) {
			echo '<p>' . esc_html__( 'No quote requests yet.', 'chatoyer-bund-tool' ) . '</p>';
			echo '</div>';
			return;
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th scope="col" class="column-id">' . esc_html__( 'ID', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-date">' . esc_html__( 'Date', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-name">' . esc_html__( 'Name', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-company">' . esc_html__( 'Company', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-email">' . esc_html__( 'Email', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-state">' . esc_html__( 'State', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-project">' . esc_html__( 'Project date', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-urgent">' . esc_html__( 'Urgent', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-configs">' . esc_html__( 'Configs', 'chatoyer-bund-tool' ) . '</th>';
		echo '<th scope="col" class="column-actions">' . esc_html__( 'Actions', 'chatoyer-bund-tool' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $items as $row ) {
			$configs = array();
			if ( ! empty( $row['configurations'] ) ) {
				$decoded = json_decode( $row['configurations'], true );
				$configs = is_array( $decoded ) ? $decoded : array();
			}
			$view_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&action=view&id=' . (int) $row['id'] );
			echo '<tr>';
			echo '<td>' . (int) $row['id'] . '</td>';
			echo '<td>' . esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row['created_at'] ) ) ) . '</td>';
			echo '<td>' . esc_html( $row['first_name'] . ' ' . $row['last_name'] ) . '</td>';
			echo '<td>' . esc_html( $row['company'] ) . '</td>';
			echo '<td><a href="mailto:' . esc_attr( $row['email'] ) . '">' . esc_html( $row['email'] ) . '</a></td>';
			echo '<td>' . esc_html( $row['state'] ) . '</td>';
			echo '<td>' . ( $row['project_date'] ? esc_html( $row['project_date'] ) : '—' ) . '</td>';
			echo '<td>' . ( ! empty( $row['is_urgent'] ) ? '<span class="dashicons dashicons-warning" style="color:#d63638" title="Urgent"></span>' : '—' ) . '</td>';
			echo '<td>' . count( $configs ) . '</td>';
			echo '<td><a href="' . esc_url( $view_url ) . '">' . esc_html__( 'View', 'chatoyer-bund-tool' ) . '</a></td>';
			echo '</tr>';
		}

		echo '</tbody></table>';

		if ( $pages > 1 ) {
			echo '<div class="tablenav bottom">';
			echo '<div class="tablenav-pages">';
			echo '<span class="pagination-links">';
			$base = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&paged=%#%' );
			echo paginate_links( array(
				'base'      => $base,
				'format'    => '',
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'total'     => $pages,
				'current'   => $page,
			) );
			echo '</span></div></div>';
		}

		echo '</div>';
	}

	protected static function render_view( $id ) {
		$row = Bund_Tool_DB::get_by_id( $id );
		if ( ! $row ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Submission not found.', 'chatoyer-bund-tool' ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'Back to list', 'chatoyer-bund-tool' ) . '</a></p></div>';
			return;
		}

		$configs = isset( $row['configurations'] ) && is_array( $row['configurations'] ) ? $row['configurations'] : array();
		$attachments = isset( $row['attachment_names'] ) && is_array( $row['attachment_names'] ) ? $row['attachment_names'] : array();

		echo '<div class="wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Quote Request #', 'chatoyer-bund-tool' ) . (int) $row['id'] . '</h1>';
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '" class="page-title-action">' . esc_html__( 'Back to list', 'chatoyer-bund-tool' ) . '</a>';
		echo '<hr class="wp-header-end">';

		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row">' . esc_html__( 'Submitted', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row['submitted_at'] ) ) ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'First name', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['first_name'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Last name', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['last_name'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Company', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['company'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Email', 'chatoyer-bund-tool' ) . '</th><td><a href="mailto:' . esc_attr( $row['email'] ) . '">' . esc_html( $row['email'] ) . '</a></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Phone', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['phone'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'State / Region', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['state'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Delivery suburb / postcode', 'chatoyer-bund-tool' ) . '</th><td>' . esc_html( $row['delivery_location'] ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Required project date', 'chatoyer-bund-tool' ) . '</th><td>' . ( $row['project_date'] ? esc_html( $row['project_date'] ) : '—' ) . ( ! empty( $row['is_urgent'] ) ? ' <span style="color:#d63638;font-weight:600">(' . esc_html__( 'Urgent', 'chatoyer-bund-tool' ) . ')</span>' : '' ) . '</td></tr>';
		echo '</table>';

		if ( ! empty( $configs ) ) {
			echo '<div class="bund-admin-section" data-section="configs">';
			echo '<div class="bund-admin-section-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin:16px 0 0 0;">';
			echo '<h2 style="margin:0;">' . esc_html__( 'Bund configurations', 'chatoyer-bund-tool' ) . '</h2>';
			echo '<button type="button" class="button bund-admin-toggle-btn" data-section="configs" aria-expanded="true">' . esc_html__( 'Collapse', 'chatoyer-bund-tool' ) . '</button>';
			echo '</div>';
			echo '<div class="bund-admin-section-content" data-section="configs" style="margin-top:8px;">';
			echo '<table class="wp-list-table widefat fixed striped">';
			echo '<thead><tr>';
			echo '<th style="width:32px;"></th>';
			echo '<th>#</th><th>' . esc_html__( 'Internal (L × W × H)', 'chatoyer-bund-tool' ) . '</th><th>' . esc_html__( 'Material', 'chatoyer-bund-tool' ) . '</th><th>' . esc_html__( 'Capacity', 'chatoyer-bund-tool' ) . '</th><th>' . esc_html__( 'Footprint', 'chatoyer-bund-tool' ) . '</th><th>' . esc_html__( 'Qty', 'chatoyer-bund-tool' ) . '</th><th>' . esc_html__( 'Accessories', 'chatoyer-bund-tool' ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $configs as $i => $c ) {
				$acc = isset( $c['accessories'] ) && is_array( $c['accessories'] ) ? implode( ', ', $c['accessories'] ) : '';
				$acc_full = isset( $c['accessories'] ) && is_array( $c['accessories'] ) ? $c['accessories'] : array();
				echo '<tr class="bund-config-main-row" data-row="' . ( $i + 1 ) . '">';
				echo '<td><button type="button" class="button button-small bund-row-toggle" data-row="' . ( $i + 1 ) . '" aria-expanded="false" title="' . esc_attr__( 'Expand / Collapse', 'chatoyer-bund-tool' ) . '">+</button></td>';
				echo '<td>' . ( $i + 1 ) . '</td>';
				echo '<td>' . esc_html( isset( $c['internal'] ) ? $c['internal'] : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $c['material'] ) ? $c['material'] : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $c['capacity'] ) ? $c['capacity'] : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $c['footprint'] ) ? $c['footprint'] : '' ) . '</td>';
				echo '<td>' . esc_html( isset( $c['qty'] ) ? $c['qty'] : '' ) . '</td>';
				echo '<td>' . esc_html( $acc ? $acc : '—' ) . '</td>';
				echo '</tr>';
				echo '<tr class="bund-config-detail-row" data-row="' . ( $i + 1 ) . '" style="display:none;">';
				echo '<td colspan="8" style="background:#f6f7f7;padding:10px 12px;">';
				echo '<strong>' . esc_html__( 'Config ', 'chatoyer-bund-tool' ) . ( $i + 1 ) . ':</strong> ';
				echo esc_html( isset( $c['internal'] ) ? $c['internal'] : '' ) . ' · ' . esc_html( isset( $c['material'] ) ? $c['material'] : '' );
				if ( ! empty( $acc_full ) ) {
					echo '<br><strong>' . esc_html__( 'Accessories', 'chatoyer-bund-tool' ) . ':</strong> ' . esc_html( implode( ', ', $acc_full ) );
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
			echo '</div></div>';
		}

		if ( ! empty( $row['notes'] ) ) {
			echo '<div class="bund-admin-section" data-section="notes">';
			echo '<div class="bund-admin-section-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin:16px 0 0 0;">';
			echo '<h2 style="margin:0;">' . esc_html__( 'Additional notes', 'chatoyer-bund-tool' ) . '</h2>';
			echo '<button type="button" class="button bund-admin-toggle-btn" data-section="notes" aria-expanded="true">' . esc_html__( 'Collapse', 'chatoyer-bund-tool' ) . '</button>';
			echo '</div>';
			echo '<div class="bund-admin-section-content" data-section="notes" style="margin-top:8px;">';
			echo '<p style="white-space:pre-wrap">' . esc_html( $row['notes'] ) . '</p>';
			echo '</div></div>';
		}

		if ( ! empty( $attachments ) ) {
			echo '<div class="bund-admin-section" data-section="attachments">';
			echo '<div class="bund-admin-section-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin:16px 0 0 0;">';
			echo '<h2 style="margin:0;">' . esc_html__( 'Attachments', 'chatoyer-bund-tool' ) . '</h2>';
			echo '<button type="button" class="button bund-admin-toggle-btn" data-section="attachments" aria-expanded="true">' . esc_html__( 'Collapse', 'chatoyer-bund-tool' ) . '</button>';
			echo '</div>';
			echo '<div class="bund-admin-section-content" data-section="attachments" style="margin-top:8px;">';
			echo '<ul>';
			foreach ( $attachments as $item ) {
				$name = is_array( $item ) ? ( isset( $item['name'] ) ? $item['name'] : '' ) : (string) $item;
				$url  = is_array( $item ) && ! empty( $item['url'] ) ? $item['url'] : '';
				if ( $url !== '' ) {
					echo '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $name ) . '</a></li>';
				} else {
					echo '<li>' . esc_html( $name ) . '</li>';
				}
			}
			echo '</ul>';
			echo '</div></div>';
		}

		?>
		<script>
		(function() {
			var toggleSection = function(btn) {
				var section = btn.getAttribute('data-section');
				var content = document.querySelector('.bund-admin-section-content[data-section="' + section + '"]');
				if (!content) return;
				var isExpanded = content.style.display !== 'none';
				content.style.display = isExpanded ? 'none' : '';
				btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
				btn.textContent = isExpanded ? '<?php echo esc_js( __( 'Expand', 'chatoyer-bund-tool' ) ); ?>' : '<?php echo esc_js( __( 'Collapse', 'chatoyer-bund-tool' ) ); ?>';
			};
			document.querySelectorAll('.bund-admin-toggle-btn').forEach(function(btn) {
				btn.addEventListener('click', function() { toggleSection(btn); });
			});
			document.querySelectorAll('.bund-row-toggle').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var row = btn.getAttribute('data-row');
					var detail = document.querySelector('.bund-config-detail-row[data-row="' + row + '"]');
					if (!detail) return;
					var isExpanded = detail.style.display !== 'none';
					detail.style.display = isExpanded ? 'none' : 'table-row';
					btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
					btn.textContent = isExpanded ? '+' : '−';
				});
			});
		})();
		</script>
		<?php
		echo '</div>';
	}
}
