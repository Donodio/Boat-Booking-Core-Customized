<?php
/**
 * Admin Booking Dashboard - Enhanced
 * Complete booking management interface
 */

namespace BoatBookingCore\Admin;

class BookingDashboard {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_booking_menu' ) );
		add_action( 'wp_ajax_bbc_update_booking_status', array( $this, 'ajax_update_booking_status' ) );
		add_action( 'wp_ajax_bbc_delete_booking', array( $this, 'ajax_delete_booking' ) );
		add_action( 'wp_ajax_bbc_export_bookings', array( $this, 'ajax_export_bookings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_booking_menu() {
		add_submenu_page(
			'boat-booking-core',
			__( 'All Bookings', 'boat-booking-core' ),
			__( 'All Bookings', 'boat-booking-core' ),
			'manage_options',
			'boat-booking-list',
			array( $this, 'render_bookings_list' )
		);

		add_submenu_page(
			'boat-booking-core',
			__( 'Add Booking', 'boat-booking-core' ),
			__( 'Add Booking', 'boat-booking-core' ),
			'manage_options',
			'boat-booking-add',
			array( $this, 'render_add_booking' )
		);
	}

	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'boat-booking' ) === false ) {
			return;
		}

		// Enqueue Date Range Picker
		wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), '4.6.13' );
		wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true );
		
		// Dashboard CSS
		wp_enqueue_style( 'bbc-dashboard', BOAT_BOOKING_CORE_URL . 'admin/css/dashboard.css', array(), BOAT_BOOKING_CORE_VERSION );
		
		// Dashboard JS
		wp_enqueue_script( 'bbc-dashboard', BOAT_BOOKING_CORE_URL . 'admin/js/dashboard.js', array( 'jquery', 'flatpickr' ), BOAT_BOOKING_CORE_VERSION, true );
		
		wp_localize_script( 'bbc-dashboard', 'bbc_dashboard', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'bbc_admin_nonce' ),
			'strings'  => array(
				'confirm_delete' => __( 'Are you sure you want to delete this booking? This action cannot be undone.', 'boat-booking-core' ),
				'status_updated' => __( 'Status updated successfully.', 'boat-booking-core' ),
				'error'          => __( 'An error occurred. Please try again.', 'boat-booking-core' ),
			),
		) );
	}

	public function render_bookings_list() {
		global $wpdb;
		
		// Check if table exists (MySQL and SQLite compatible)
		$table = $wpdb->prefix . 'bbc_bookings';
		$is_sqlite = ( $wpdb->dbh && get_class( $wpdb->dbh ) === 'SQLite3' ) || 
		             ( defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite' ) ||
		             strpos( strtolower( get_class( $wpdb ) ), 'sqlite' ) !== false;
		
		if ( $is_sqlite ) {
			$table_exists = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $table ) );
		} else {
			$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
		}
		
		if ( ! $table_exists ) {
			echo '<div class="wrap">';
			echo '<h1>' . esc_html__( 'All Bookings', 'boat-booking-core' ) . '</h1>';
			echo '<div class="notice notice-error"><p>' . 
				__( 'Database tables not found. ', 'boat-booking-core' ) . 
				'<a href="' . plugin_dir_url( dirname( dirname( __FILE__ ) ) ) . 'health-check.php">' . 
				__( 'Click here to repair', 'boat-booking-core' ) . '</a>' .
				'</p></div>';
			echo '</div>';
			return;
		}

		// Show booking detail view if requested
		if ( isset( $_GET['action'] ) && $_GET['action'] === 'view' && ! empty( $_GET['booking_id'] ) ) {
			$this->render_booking_detail( intval( $_GET['booking_id'] ) );
			return;
		}
		
		// Get filter values
		$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '';
		$date_to = isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '';
		$boat_filter = isset( $_GET['boat_id'] ) ? intval( $_GET['boat_id'] ) : 0;
		$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
		
		// Build query
		$where = array( '1=1' );
		$params = array();
		
		if ( $status_filter ) {
			$where[] = 'status = %s';
			$params[] = $status_filter;
		}
		
		if ( $date_from ) {
			$where[] = 'start_date >= %s';
			$params[] = $date_from . ' 00:00:00';
		}
		
		if ( $date_to ) {
			$where[] = 'end_date <= %s';
			$params[] = $date_to . ' 23:59:59';
		}
		
		if ( $boat_filter ) {
			$where[] = 'boat_id = %d';
			$params[] = $boat_filter;
		}
		
		if ( $search ) {
			$where[] = '(guest_name LIKE %s OR guest_email LIKE %s OR id = %d)';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
			$params[] = intval( $search );
		}
		
		$where_clause = implode( ' AND ', $where );
		
		// Pagination
		$per_page = 20;
		$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
		$offset = ( $current_page - 1 ) * $per_page;
		
		// Get total count
		$total_items = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE $where_clause", $params ) );
		$total_pages = ceil( $total_items / $per_page );
		
		// Get bookings
		$params[] = $per_page;
		$params[] = $offset;
		$bookings = $wpdb->get_results( $wpdb->prepare( 
			"SELECT * FROM $table WHERE $where_clause ORDER BY created_at DESC LIMIT %d OFFSET %d",
			$params
		) );
		
		// Get all boats for filter
		$boats = get_posts( array(
			'post_type' => 'boat',
			'posts_per_page' => -1,
			'orderby' => 'title',
			'order' => 'ASC',
		) );
		
		// Get status counts
		$status_counts = $wpdb->get_results( "SELECT status, COUNT(*) as count FROM $table GROUP BY status", OBJECT_K );
		?>
		
		<div class="wrap bbc-dashboard-wrap">
			<h1 class="wp-heading-inline"><?php _e( 'Bookings', 'boat-booking-core' ); ?></h1>
			<a href="<?php echo admin_url( 'admin.php?page=boat-booking-add' ); ?>" class="page-title-action"><?php _e( 'Add New', 'boat-booking-core' ); ?></a>
			
			<!-- Stats Cards -->
			<div class="bbc-stats-cards">
				<div class="bbc-stat-card">
					<div class="bbc-stat-number"><?php echo isset( $status_counts['confirmed'] ) ? $status_counts['confirmed']->count : 0; ?></div>
					<div class="bbc-stat-label"><?php _e( 'Confirmed', 'boat-booking-core' ); ?></div>
				</div>
				<div class="bbc-stat-card bbc-stat-pending">
					<div class="bbc-stat-number"><?php echo isset( $status_counts['pending_approval'] ) ? $status_counts['pending_approval']->count : 0; ?></div>
					<div class="bbc-stat-label"><?php _e( 'Pending Approval', 'boat-booking-core' ); ?></div>
				</div>
				<div class="bbc-stat-card bbc-stat-payment">
					<div class="bbc-stat-number"><?php echo isset( $status_counts['pending_payment'] ) ? $status_counts['pending_payment']->count : 0; ?></div>
					<div class="bbc-stat-label"><?php _e( 'Pending Payment', 'boat-booking-core' ); ?></div>
				</div>
				<div class="bbc-stat-card bbc-stat-total">
					<div class="bbc-stat-number"><?php echo $total_items; ?></div>
					<div class="bbc-stat-label"><?php _e( 'Total Bookings', 'boat-booking-core' ); ?></div>
				</div>
			</div>
			
			<!-- Filters -->
			<form method="get" class="bbc-filters-form">
				<input type="hidden" name="page" value="boat-booking-list">
				
				<div class="bbc-filters-row">
					<div class="bbc-filter-item">
						<label><?php _e( 'Search', 'boat-booking-core' ); ?></label>
						<input type="text" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php _e( 'Name, email, or ID...', 'boat-booking-core' ); ?>">
					</div>
					
					<div class="bbc-filter-item">
						<label><?php _e( 'Status', 'boat-booking-core' ); ?></label>
						<select name="status">
							<option value=""><?php _e( 'All Statuses', 'boat-booking-core' ); ?></option>
							<option value="confirmed" <?php selected( $status_filter, 'confirmed' ); ?>><?php _e( 'Confirmed', 'boat-booking-core' ); ?></option>
							<option value="pending_approval" <?php selected( $status_filter, 'pending_approval' ); ?>><?php _e( 'Pending Approval', 'boat-booking-core' ); ?></option>
							<option value="pending_payment" <?php selected( $status_filter, 'pending_payment' ); ?>><?php _e( 'Pending Payment', 'boat-booking-core' ); ?></option>
							<option value="completed" <?php selected( $status_filter, 'completed' ); ?>><?php _e( 'Completed', 'boat-booking-core' ); ?></option>
							<option value="cancelled" <?php selected( $status_filter, 'cancelled' ); ?>><?php _e( 'Cancelled', 'boat-booking-core' ); ?></option>
						</select>
					</div>
					
					<div class="bbc-filter-item">
						<label><?php _e( 'Boat', 'boat-booking-core' ); ?></label>
						<select name="boat_id">
							<option value=""><?php _e( 'All Boats', 'boat-booking-core' ); ?></option>
							<?php foreach ( $boats as $boat ) : ?>
								<option value="<?php echo $boat->ID; ?>" <?php selected( $boat_filter, $boat->ID ); ?>><?php echo esc_html( $boat->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					
					<div class="bbc-filter-item bbc-filter-dates">
						<label><?php _e( 'Date Range', 'boat-booking-core' ); ?></label>
						<input type="text" name="date_from" class="bbc-date-picker" value="<?php echo esc_attr( $date_from ); ?>" placeholder="<?php _e( 'From', 'boat-booking-core' ); ?>">
						<input type="text" name="date_to" class="bbc-date-picker" value="<?php echo esc_attr( $date_to ); ?>" placeholder="<?php _e( 'To', 'boat-booking-core' ); ?>">
					</div>
					
					<div class="bbc-filter-item bbc-filter-actions">
						<button type="submit" class="button"><?php _e( 'Filter', 'boat-booking-core' ); ?></button>
						<a href="<?php echo admin_url( 'admin.php?page=boat-booking-list' ); ?>" class="button"><?php _e( 'Reset', 'boat-booking-core' ); ?></a>
						<button type="button" class="button bbc-export-btn" data-action="bbc_export_bookings"><?php _e( 'Export CSV', 'boat-booking-core' ); ?></button>
					</div>
				</div>
			</form>
			
			<!-- Bookings Table -->
			<table class="wp-list-table widefat striped bbc-bookings-table">
				<thead>
					<tr>
						<th class="column-id" style="width:50px;"><?php _e( 'ID', 'boat-booking-core' ); ?></th>
						<th class="column-ref" style="width:130px;"><?php _e( 'Reference', 'boat-booking-core' ); ?></th>
						<th class="column-type" style="width:70px;"><?php _e( 'Type', 'boat-booking-core' ); ?></th>
						<th class="column-boat" style="width:160px;"><?php _e( 'Boat / Package', 'boat-booking-core' ); ?></th>
						<th class="column-guest"><?php _e( 'Guest', 'boat-booking-core' ); ?></th>
						<th class="column-dates" style="width:160px;"><?php _e( 'Dates', 'boat-booking-core' ); ?></th>
						<th class="column-price"><?php _e( 'Price', 'boat-booking-core' ); ?></th>
						<th class="column-status"><?php _e( 'Status', 'boat-booking-core' ); ?></th>
						<th class="column-actions"><?php _e( 'Actions', 'boat-booking-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( $bookings ) : ?>
						<?php foreach ( $bookings as $booking ) : 
							$boat = get_post( $booking->boat_id );
							$status_class = 'status-' . $booking->status;
						?>
							<tr data-booking-id="<?php echo $booking->id; ?>">
								<td class="column-id">#<?php echo $booking->id; ?></td>
								<td class="column-ref"><code><?php echo esc_html( $booking->booking_reference ?: '—' ); ?></code></td>
								<td class="column-type"><?php echo $booking->item_type === 'package' ? esc_html__( 'Package', 'boat-booking-core' ) : esc_html__( 'Boat', 'boat-booking-core' ); ?></td>
								<td class="column-boat">
									<?php if ( $boat ) : ?>
										<strong><a href="<?php echo get_edit_post_link( $boat->ID ); ?>" target="_blank"><?php echo esc_html( $boat->post_title ); ?></a></strong>
									<?php else : ?>
										<em><?php _e( 'Deleted Boat', 'boat-booking-core' ); ?></em>
									<?php endif; ?>
								</td>
								<td class="column-guest">
									<strong><?php echo esc_html( $booking->guest_name ); ?></strong><br>
									<small><?php echo esc_html( $booking->guest_email ); ?></small>
									<?php if ( $booking->guest_phone ) : ?>
										<br><small><?php echo esc_html( $booking->guest_phone ); ?></small>
									<?php endif; ?>
								</td>
								<td class="column-dates">
									<?php echo date_i18n( 'M j, Y', strtotime( $booking->start_date ) ); ?><br>
									<small><?php echo date_i18n( 'g:i A', strtotime( $booking->start_date ) ); ?></small><br>
									→<br>
									<?php echo date_i18n( 'M j, Y', strtotime( $booking->end_date ) ); ?><br>
									<small><?php echo date_i18n( 'g:i A', strtotime( $booking->end_date ) ); ?></small>
								</td>
								<td class="column-price">
									<strong>$<?php echo number_format( $booking->total_price, 2 ); ?></strong><br>
									<small><?php echo ucfirst( $booking->payment_status ); ?></small>
								</td>
								<td class="column-status">
									<select class="bbc-status-select <?php echo $status_class; ?>" data-booking-id="<?php echo $booking->id; ?>">
										<option value="pending_approval" <?php selected( $booking->status, 'pending_approval' ); ?>><?php _e( 'Pending Approval', 'boat-booking-core' ); ?></option>
										<option value="confirmed" <?php selected( $booking->status, 'confirmed' ); ?>><?php _e( 'Confirmed', 'boat-booking-core' ); ?></option>
										<option value="pending_payment" <?php selected( $booking->status, 'pending_payment' ); ?>><?php _e( 'Pending Payment', 'boat-booking-core' ); ?></option>
										<option value="completed" <?php selected( $booking->status, 'completed' ); ?>><?php _e( 'Completed', 'boat-booking-core' ); ?></option>
										<option value="cancelled" <?php selected( $booking->status, 'cancelled' ); ?>><?php _e( 'Cancelled', 'boat-booking-core' ); ?></option>
									</select>
								</td>
								<td class="column-actions">
									<a href="<?php echo admin_url( 'admin.php?page=boat-booking-list&action=view&booking_id=' . $booking->id ); ?>" class="button button-small"><?php _e( 'View', 'boat-booking-core' ); ?></a>
									<button type="button" class="button button-small button-link-delete bbc-delete-booking" data-booking-id="<?php echo $booking->id; ?>"><?php _e( 'Delete', 'boat-booking-core' ); ?></button>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr>
							<td colspan="7" style="text-align: center; padding: 40px;">
								<?php _e( 'No bookings found.', 'boat-booking-core' ); ?>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
			
			<!-- Pagination -->
			<?php if ( $total_pages > 1 ) : ?>
				<div class="tablenav">
					<div class="tablenav-pages">
						<span class="displaying-num">
							<?php printf( _n( '%s item', '%s items', $total_items, 'boat-booking-core' ), number_format_i18n( $total_items ) ); ?>
						</span>
						<span class="pagination-links">
							<?php
							echo paginate_links( array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'prev_text' => __( '&laquo;' ),
								'next_text' => __( '&raquo;' ),
								'total'     => $total_pages,
								'current'   => $current_page,
							) );
							?>
						</span>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	public function render_add_booking() {
		$boats = get_posts( array(
			'post_type'      => 'boat',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		$packages = get_posts( array(
			'post_type'      => 'bbc_package',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		?>
		<div class="wrap">
			<h1><?php _e( 'Add New Booking', 'boat-booking-core' ); ?></h1>

			<?php if ( isset( $_GET['error'] ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( urldecode( $_GET['error'] ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" class="bbc-add-booking-form" action="<?php echo admin_url( 'admin-post.php' ); ?>">
				<?php wp_nonce_field( 'bbc_add_booking', 'bbc_booking_nonce' ); ?>
				<input type="hidden" name="action" value="bbc_add_booking_admin">

				<table class="form-table">
					<tr>
						<th><label for="item_select"><?php _e( 'Boat / Package', 'boat-booking-core' ); ?></label></th>
						<td>
							<!-- Value encoded as "boat_123" or "package_456" so backend can distinguish type -->
							<select name="item_select" id="item_select" required>
								<option value=""><?php _e( 'Select a boat or package...', 'boat-booking-core' ); ?></option>
								<?php if ( $boats ) : ?>
								<optgroup label="<?php esc_attr_e( 'Boats', 'boat-booking-core' ); ?>">
									<?php foreach ( $boats as $boat ) : ?>
									<option value="boat_<?php echo $boat->ID; ?>"><?php echo esc_html( $boat->post_title ); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
								<?php if ( $packages ) : ?>
								<optgroup label="<?php esc_attr_e( 'Packages', 'boat-booking-core' ); ?>">
									<?php foreach ( $packages as $pkg ) : ?>
									<option value="package_<?php echo $pkg->ID; ?>"><?php echo esc_html( $pkg->post_title ); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="guest_name"><?php _e( 'Guest Name', 'boat-booking-core' ); ?></label></th>
						<td><input type="text" name="guest_name" id="guest_name" class="regular-text" required></td>
					</tr>
					<tr>
						<th><label for="guest_email"><?php _e( 'Guest Email', 'boat-booking-core' ); ?></label></th>
						<td><input type="email" name="guest_email" id="guest_email" class="regular-text" required></td>
					</tr>
					<tr>
						<th><label for="guest_phone"><?php _e( 'Guest Phone', 'boat-booking-core' ); ?></label></th>
						<td><input type="tel" name="guest_phone" id="guest_phone" class="regular-text"></td>
					</tr>
					<tr>
						<th><label for="date_range"><?php _e( 'Date Range', 'boat-booking-core' ); ?></label></th>
						<td>
							<input type="text" name="date_range" id="date_range" class="regular-text bbc-daterange-picker" placeholder="<?php _e( 'Select dates...', 'boat-booking-core' ); ?>" required>
							<input type="hidden" name="start_date" id="start_date">
							<input type="hidden" name="end_date" id="end_date">
						</td>
					</tr>
					<tr>
						<th><label for="total_price"><?php _e( 'Total Price', 'boat-booking-core' ); ?></label></th>
						<td>
							<input type="number" name="total_price" id="total_price" class="regular-text" step="0.01" required>
							<button type="button" class="button" id="bbc-calculate-price"><?php _e( 'Calculate Price', 'boat-booking-core' ); ?></button>
						</td>
					</tr>
					<tr>
						<th><label for="status"><?php _e( 'Status', 'boat-booking-core' ); ?></label></th>
						<td>
							<select name="status" id="status">
								<option value="confirmed"><?php _e( 'Confirmed', 'boat-booking-core' ); ?></option>
								<option value="pending_approval"><?php _e( 'Pending Approval', 'boat-booking-core' ); ?></option>
								<option value="pending_payment"><?php _e( 'Pending Payment', 'boat-booking-core' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="notes"><?php _e( 'Notes', 'boat-booking-core' ); ?></label></th>
						<td><textarea name="notes" id="notes" class="large-text" rows="4"></textarea></td>
					</tr>
				</table>
				
				<p class="submit">
					<input type="submit" class="button button-primary" value="<?php _e( 'Create Booking', 'boat-booking-core' ); ?>">
				</p>
			</form>
		</div>
		<?php
	}

	public function render_booking_detail( $booking_id ) {
		global $wpdb;
		$table   = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'Booking not found.', 'boat-booking-core' ) . '</p></div></div>';
			return;
		}

		$boat        = get_post( $booking->boat_id );
		$item_label  = $booking->item_type === 'package' ? __( 'Package', 'boat-booking-core' ) : __( 'Boat', 'boat-booking-core' );
		$item_title  = $boat ? $boat->post_title : __( 'Deleted', 'boat-booking-core' );
		$addons      = get_post_meta( $booking_id, '_bbc_selected_addons', true );
		$back_url    = admin_url( 'admin.php?page=boat-booking-list' );
		?>
		<div class="wrap">
			<h1>
				<?php echo esc_html( $item_label ); ?> <?php _e( 'Booking', 'boat-booking-core' ); ?>
				<?php if ( $booking->booking_reference ) : ?>
					&mdash; <code><?php echo esc_html( $booking->booking_reference ); ?></code>
				<?php endif; ?>
			</h1>
			<a href="<?php echo esc_url( $back_url ); ?>" class="page-title-action">&larr; <?php _e( 'Back to All Bookings', 'boat-booking-core' ); ?></a>

			<div style="display:flex;gap:24px;margin-top:24px;flex-wrap:wrap;">

				<div style="flex:2;min-width:300px;">
					<table class="form-table widefat" style="background:#fff;border-radius:4px;">
						<tbody>
							<?php if ( $booking->booking_reference ) : ?>
							<tr>
								<th style="width:200px;"><?php _e( 'Confirmation Code', 'boat-booking-core' ); ?></th>
								<td><strong style="font-size:18px;letter-spacing:3px;font-family:monospace;"><?php echo esc_html( $booking->booking_reference ); ?></strong></td>
							</tr>
							<?php endif; ?>
							<tr>
								<th><?php _e( 'Booking ID', 'boat-booking-core' ); ?></th>
								<td>#<?php echo intval( $booking->id ); ?></td>
							</tr>
							<tr>
								<th><?php _e( 'Type', 'boat-booking-core' ); ?></th>
								<td><?php echo esc_html( $item_label ); ?></td>
							</tr>
							<tr>
								<th><?php echo esc_html( $item_label ); ?></th>
								<td>
									<?php if ( $boat ) : ?>
										<a href="<?php echo get_edit_post_link( $boat->ID ); ?>" target="_blank"><?php echo esc_html( $item_title ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $item_title ); ?>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th><?php _e( 'Guest Name', 'boat-booking-core' ); ?></th>
								<td><?php echo esc_html( $booking->guest_name ); ?></td>
							</tr>
							<tr>
								<th><?php _e( 'Guest Email', 'boat-booking-core' ); ?></th>
								<td><a href="mailto:<?php echo esc_attr( $booking->guest_email ); ?>"><?php echo esc_html( $booking->guest_email ); ?></a></td>
							</tr>
							<?php if ( $booking->guest_phone ) : ?>
							<tr>
								<th><?php _e( 'Guest Phone', 'boat-booking-core' ); ?></th>
								<td><?php echo esc_html( $booking->guest_phone ); ?></td>
							</tr>
							<?php endif; ?>
							<tr>
								<th><?php _e( 'Start Date', 'boat-booking-core' ); ?></th>
								<td><?php echo date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $booking->start_date ) ); ?></td>
							</tr>
							<tr>
								<th><?php _e( 'End Date', 'boat-booking-core' ); ?></th>
								<td><?php echo date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $booking->end_date ) ); ?></td>
							</tr>
							<tr>
								<th><?php _e( 'Total Price', 'boat-booking-core' ); ?></th>
								<td><strong>$<?php echo number_format( $booking->total_price, 2 ); ?></strong></td>
							</tr>
							<tr>
								<th><?php _e( 'Payment Status', 'boat-booking-core' ); ?></th>
								<td><?php echo esc_html( ucfirst( $booking->payment_status ) ); ?></td>
							</tr>
							<?php if ( $booking->transaction_id ) : ?>
							<tr>
								<th><?php _e( 'Transaction ID', 'boat-booking-core' ); ?></th>
								<td><small><?php echo esc_html( $booking->transaction_id ); ?></small></td>
							</tr>
							<?php endif; ?>
							<?php if ( $booking->notes ) : ?>
							<tr>
								<th><?php _e( 'Notes', 'boat-booking-core' ); ?></th>
								<td><?php echo nl2br( esc_html( $booking->notes ) ); ?></td>
							</tr>
							<?php endif; ?>
							<tr>
								<th><?php _e( 'Created At', 'boat-booking-core' ); ?></th>
								<td><?php echo date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $booking->created_at ) ); ?></td>
							</tr>
						</tbody>
					</table>

					<?php if ( is_array( $addons ) && ! empty( $addons ) ) : ?>
					<h3><?php _e( 'Add-ons', 'boat-booking-core' ); ?></h3>
					<table class="widefat" style="background:#fff;">
						<thead><tr><th><?php _e( 'Name', 'boat-booking-core' ); ?></th><th><?php _e( 'Category', 'boat-booking-core' ); ?></th><th><?php _e( 'Price', 'boat-booking-core' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $addons as $addon ) : ?>
						<tr>
							<td><?php echo esc_html( $addon['name'] ?? '' ); ?></td>
							<td><?php echo esc_html( $addon['category'] ?? '' ); ?></td>
							<td>$<?php echo number_format( floatval( $addon['price'] ?? 0 ), 2 ); ?></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php endif; ?>
				</div>

				<div style="flex:1;min-width:220px;">
					<div style="background:#fff;padding:20px;border-radius:4px;border:1px solid #ddd;">
						<h3 style="margin-top:0;"><?php _e( 'Booking Status', 'boat-booking-core' ); ?></h3>
						<select class="bbc-status-select" data-booking-id="<?php echo intval( $booking->id ); ?>" style="width:100%;margin-bottom:10px;">
							<option value="pending_approval" <?php selected( $booking->status, 'pending_approval' ); ?>><?php _e( 'Pending Approval', 'boat-booking-core' ); ?></option>
							<option value="confirmed" <?php selected( $booking->status, 'confirmed' ); ?>><?php _e( 'Confirmed', 'boat-booking-core' ); ?></option>
							<option value="pending_payment" <?php selected( $booking->status, 'pending_payment' ); ?>><?php _e( 'Pending Payment', 'boat-booking-core' ); ?></option>
							<option value="completed" <?php selected( $booking->status, 'completed' ); ?>><?php _e( 'Completed', 'boat-booking-core' ); ?></option>
							<option value="cancelled" <?php selected( $booking->status, 'cancelled' ); ?>><?php _e( 'Cancelled', 'boat-booking-core' ); ?></option>
						</select>
						<p style="color:#666;font-size:12px;"><?php _e( 'Status changes are saved automatically.', 'boat-booking-core' ); ?></p>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	public function ajax_update_booking_status() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'boat-booking-core' ) ) );
		}
		
		$booking_id = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
		$new_status = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
		
		if ( ! $booking_id || ! $new_status ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'boat-booking-core' ) ) );
		}
		
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		
		// Get current status
		$current = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM $table WHERE id = %d", $booking_id ) );
		
		if ( ! $current ) {
			wp_send_json_error( array( 'message' => __( 'Booking not found.', 'boat-booking-core' ) ) );
		}
		
		$old_status = $current->status;
		
		// Update status
		$updated = $wpdb->update(
			$table,
			array( 'status' => $new_status ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
		
		if ( $updated !== false ) {
			// Trigger status change action for email notifications
			do_action( 'bbc_booking_status_changed', $booking_id, $old_status, $new_status );
			
			wp_send_json_success( array( 'message' => __( 'Status updated successfully.', 'boat-booking-core' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to update status.', 'boat-booking-core' ) ) );
		}
	}

	public function ajax_delete_booking() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'boat-booking-core' ) ) );
		}
		
		$booking_id = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
		
		if ( ! $booking_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid booking ID.', 'boat-booking-core' ) ) );
		}
		
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		
		$deleted = $wpdb->delete( $table, array( 'id' => $booking_id ), array( '%d' ) );
		
		if ( $deleted ) {
			// Also delete from availability table
			$wpdb->delete( $wpdb->prefix . 'bbc_availability', array( 'booking_id' => $booking_id ), array( '%d' ) );
			
			wp_send_json_success( array( 'message' => __( 'Booking deleted successfully.', 'boat-booking-core' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to delete booking.', 'boat-booking-core' ) ) );
		}
	}

	public function ajax_export_bookings() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'boat-booking-core' ) ) );
		}
		
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		
		// Get all bookings
		$bookings = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A );
		
		if ( empty( $bookings ) ) {
			wp_send_json_error( array( 'message' => __( 'No bookings to export.', 'boat-booking-core' ) ) );
		}
		
		// Generate CSV
		$filename = 'boat-bookings-' . date( 'Y-m-d' ) . '.csv';
		$headers = array( 'ID', 'Reference', 'Type', 'Boat / Package', 'Guest Name', 'Guest Email', 'Guest Phone', 'Start Date', 'End Date', 'Total Price', 'Status', 'Payment Status', 'Created At' );
		
		$output = fopen( 'php://temp', 'r+' );
		
		// Add BOM for Excel UTF-8
		fprintf( $output, chr(0xEF) . chr(0xBB) . chr(0xBF) );
		
		// Write headers
		fputcsv( $output, $headers );
		
		// Write data
		foreach ( $bookings as $booking ) {
			$boat = get_post( $booking['boat_id'] );
			$row = array(
				$booking['id'],
				$booking['booking_reference'] ?? '',
				$booking['item_type'] ?? 'boat',
				$boat ? $boat->post_title : 'Deleted',
				$booking['guest_name'],
				$booking['guest_email'],
				$booking['guest_phone'],
				$booking['start_date'],
				$booking['end_date'],
				$booking['total_price'],
				$booking['status'],
				$booking['payment_status'],
				$booking['created_at'],
			);
			fputcsv( $output, $row );
		}
		
		rewind( $output );
		$csv = stream_get_contents( $output );
		fclose( $output );
		
		wp_send_json_success( array(
			'csv' => base64_encode( $csv ),
			'filename' => $filename,
		) );
	}
}
