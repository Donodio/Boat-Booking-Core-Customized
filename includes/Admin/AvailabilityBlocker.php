<?php
/**
 * Manual Availability Blocking
 * Admin interface for blocking dates manually
 */

namespace BoatBookingCore\Admin;

class AvailabilityBlocker {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_block_menu' ) );
		add_action( 'wp_ajax_bbc_add_block', array( $this, 'ajax_add_block' ) );
		add_action( 'wp_ajax_bbc_delete_block', array( $this, 'ajax_delete_block' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	public function add_block_menu() {
		add_submenu_page(
			'boat-booking-core',
			__( 'Block Dates', 'boat-booking-core' ),
			__( 'Block Dates', 'boat-booking-core' ),
			'manage_options',
			'boat-booking-blocks',
			array( $this, 'render_block_page' )
		);
	}

	public function enqueue_scripts( $hook ) {
		if ( $hook !== 'bookings_page_boat-booking-blocks' ) {
			return;
		}

		// Enqueue flatpickr for date selection
		wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), '4.6.13' );
		wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true );

		wp_enqueue_script( 'bbc-availability-blocker', BOAT_BOOKING_CORE_URL . 'admin/js/availability-blocker.js', array( 'jquery', 'flatpickr' ), BOAT_BOOKING_CORE_VERSION, true );
		
		wp_localize_script( 'bbc-availability-blocker', 'bbc_blocks', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'bbc_admin_nonce' ),
			'strings'  => array(
				'confirm_delete' => __( 'Are you sure you want to remove this block?', 'boat-booking-core' ),
			),
		) );
	}

	public function render_block_page() {
		global $wpdb;
		
		// Get all boats
		$boats = get_posts( array(
			'post_type' => 'boat',
			'posts_per_page' => -1,
		));

		// Get existing blocks
		$table = $wpdb->prefix . 'bbc_availability';
		$blocks = $wpdb->get_results( "SELECT * FROM $table WHERE type = 'manual' ORDER BY start_date DESC" );
		?>
		<div class="wrap">
			<h1><?php _e( 'Block Availability', 'boat-booking-core' ); ?></h1>
			
			<div class="bbc-block-form-wrap" style="background: #fff; padding: 20px; margin: 20px 0; border-radius: 4px; max-width: 600px;">
				<h2><?php _e( 'Add New Block', 'boat-booking-core' ); ?></h2>
				
				<form id="bbc-add-block-form">
					<?php wp_nonce_field( 'bbc_admin_nonce' ); ?>
					
					<table class="form-table">
						<tr>
							<th><label for="block_boat_id"><?php _e( 'Boat', 'boat-booking-core' ); ?></label></th>
							<td>
								<select name="boat_id" id="block_boat_id" required>
									<option value=""><?php _e( 'Select a boat...', 'boat-booking-core' ); ?></option>
									<?php foreach ( $boats as $boat ) : ?>
										<option value="<?php echo $boat->ID; ?>"><?php echo esc_html( $boat->post_title ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><label for="block_dates"><?php _e( 'Date Range', 'boat-booking-core' ); ?></label></th>
							<td>
								<input type="text" id="block_dates" class="regular-text bbc-daterange-picker" placeholder="<?php _e( 'Select date range...', 'boat-booking-core' ); ?>" required>
								<input type="hidden" name="start_date" id="block_start_date">
								<input type="hidden" name="end_date" id="block_end_date">
							</td>
						</tr>
						<tr>
							<th><label for="block_reason"><?php _e( 'Reason', 'boat-booking-core' ); ?></label></th>
							<td>
								<input type="text" name="reason" id="block_reason" class="regular-text" placeholder="<?php _e( 'e.g., Maintenance, Private Event, Holiday', 'boat-booking-core' ); ?>">
							</td>
						</tr>
					</table>
					
					<p class="submit">
						<button type="submit" class="button button-primary"><?php _e( 'Block Dates', 'boat-booking-core' ); ?></button>
					</p>
				</form>
			</div>
			
			<h2><?php _e( 'Existing Blocks', 'boat-booking-core' ); ?></h2>
			
			<?php if ( $blocks ) : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php _e( 'Boat', 'boat-booking-core' ); ?></th>
							<th><?php _e( 'Start Date', 'boat-booking-core' ); ?></th>
							<th><?php _e( 'End Date', 'boat-booking-core' ); ?></th>
							<th><?php _e( 'Reason', 'boat-booking-core' ); ?></th>
							<th><?php _e( 'Actions', 'boat-booking-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $blocks as $block ) : 
							$boat = get_post( $block->boat_id );
						?>
							<tr data-block-id="<?php echo $block->id; ?>">
								<td><?php echo $boat ? esc_html( $boat->post_title ) : __( 'Unknown Boat', 'boat-booking-core' ); ?></td>
								<td><?php echo date_i18n( 'M j, Y H:i', strtotime( $block->start_date ) ); ?></td>
								<td><?php echo date_i18n( 'M j, Y H:i', strtotime( $block->end_date ) ); ?></td>
								<td><?php echo esc_html( $block->reason ); ?></td>
								<td>
									<button type="button" class="button button-small button-link-delete bbc-delete-block" data-block-id="<?php echo $block->id; ?>">
										<?php _e( 'Remove', 'boat-booking-core' ); ?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p><?php _e( 'No manual blocks found.', 'boat-booking-core' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	public function ajax_add_block() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'boat-booking-core' ) ) );
		}

		$boat_id = isset( $_POST['boat_id'] ) ? intval( $_POST['boat_id'] ) : 0;
		$start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( $_POST['start_date'] ) : '';
		$end_date = isset( $_POST['end_date'] ) ? sanitize_text_field( $_POST['end_date'] ) : '';
		$reason = isset( $_POST['reason'] ) ? sanitize_text_field( $_POST['reason'] ) : '';

		if ( ! $boat_id || ! $start_date || ! $end_date ) {
			wp_send_json_error( array( 'message' => __( 'Missing required fields.', 'boat-booking-core' ) ) );
		}

		// Validate that inputs are real dates and start is before end
		$start_dt = \DateTime::createFromFormat( 'Y-m-d H:i:s', $start_date )
			?: \DateTime::createFromFormat( 'Y-m-d H:i', $start_date )
			?: \DateTime::createFromFormat( 'Y-m-d', $start_date );
		$end_dt   = \DateTime::createFromFormat( 'Y-m-d H:i:s', $end_date )
			?: \DateTime::createFromFormat( 'Y-m-d H:i', $end_date )
			?: \DateTime::createFromFormat( 'Y-m-d', $end_date );

		if ( ! $start_dt || ! $end_dt || $start_dt >= $end_dt ) {
			wp_send_json_error( array( 'message' => __( 'Invalid date range. Start must be before end.', 'boat-booking-core' ) ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_availability';

		// Prevent duplicate overlapping manual blocks for the same boat
		$overlap = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table WHERE boat_id = %d AND type = 'manual' AND start_date < %s AND end_date > %s",
			$boat_id, $end_date, $start_date
		) );
		if ( $overlap > 0 ) {
			wp_send_json_error( array( 'message' => __( 'An overlapping manual block already exists for this boat. Please check the existing blocks.', 'boat-booking-core' ) ) );
		}

		$result = $wpdb->insert(
			$table,
			array(
				'boat_id'    => $boat_id,
				'start_date' => $start_date,
				'end_date'   => $end_date,
				'type'       => 'manual',
				'reason'     => $reason,
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);

		// Invalidate the blocked-dates cache for this boat
		\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $boat_id );

		if ( $result ) {
			wp_send_json_success( array( 
				'message' => __( 'Block added successfully.', 'boat-booking-core' ),
				'block_id' => $wpdb->insert_id,
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to add block.', 'boat-booking-core' ) ) );
		}
	}

	public function ajax_delete_block() {
		check_ajax_referer( 'bbc_admin_nonce', 'nonce' );
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'boat-booking-core' ) ) );
		}

		$block_id = isset( $_POST['block_id'] ) ? intval( $_POST['block_id'] ) : 0;

		if ( ! $block_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid block ID.', 'boat-booking-core' ) ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'bbc_availability';

		// Fetch boat_id before deleting so we can invalidate the cache
		$block = $wpdb->get_row( $wpdb->prepare( "SELECT boat_id FROM $table WHERE id = %d", $block_id ) );

		$result = $wpdb->delete( $table, array( 'id' => $block_id ), array( '%d' ) );

		if ( $result && $block ) {
			\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $block->boat_id );
		}

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Block removed successfully.', 'boat-booking-core' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to remove block.', 'boat-booking-core' ) ) );
		}
	}
}
