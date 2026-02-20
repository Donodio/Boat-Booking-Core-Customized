<?php

namespace BoatBookingCore\Frontend;

/**
 * Customer Booking History
 * Displays user's booking history
 */
class BookingHistory {

	public function __construct() {
		add_shortcode( 'my_bookings', array( $this, 'render_booking_history' ) );
		add_action( 'wp_ajax_bbc_cancel_booking', array( $this, 'ajax_cancel_booking' ) );
		add_action( 'template_redirect', array( $this, 'protect_booking_history_page' ) );
	}

	/**
	 * Protect booking history page - redirect to login if not logged in
	 */
	public function protect_booking_history_page() {
		if ( is_page() ) {
			$page_content = get_post_field( 'post_content', get_the_ID() );
			if ( has_shortcode( $page_content, 'my_bookings' ) && ! is_user_logged_in() ) {
				wp_redirect( wp_login_url( get_permalink() ) );
				exit;
			}
		}
	}

	/**
	 * Render booking history shortcode
	 */
	public function render_booking_history( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '<div class="bbc-login-required">' . 
				sprintf( 
					__( 'Please <a href="%s">log in</a> to view your bookings.', 'boat-booking-core' ),
					esc_url( wp_login_url( get_permalink() ) )
				) . 
				'</div>';
		}

		$user_id = get_current_user_id();
		$bookings = $this->get_user_bookings( $user_id );

		ob_start();
		?>
		<div class="bbc-booking-history-wrap">
			<h2><?php _e( 'My Bookings', 'boat-booking-core' ); ?></h2>
			
			<?php if ( ! empty( $bookings ) ) : ?>
				<div class="bbc-booking-list">
					<?php foreach ( $bookings as $booking ) : 
						$boat = get_post( $booking->boat_id );
						if ( ! $boat ) continue;
						
						$gallery = get_post_meta( $boat->ID, '_bbc_gallery', true );
						$image = '';
						if ( ! empty( $gallery ) && is_array( $gallery ) ) {
							$image = wp_get_attachment_image_url( $gallery[0], 'medium' );
						} elseif ( has_post_thumbnail( $boat->ID ) ) {
							$image = get_the_post_thumbnail_url( $boat->ID, 'medium' );
						}
						
						$can_cancel = $this->can_cancel_booking( $booking );
					?>
						<div class="bbc-booking-history-item" data-booking-id="<?php echo $booking->id; ?>">
							<?php if ( $image ) : ?>
							<div class="bbc-history-image">
								<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $boat->post_title ); ?>">
							</div>
							<?php endif; ?>
							
							<div class="bbc-history-details">
								<h3><a href="<?php echo get_permalink( $boat->ID ); ?>"><?php echo esc_html( $boat->post_title ); ?></a></h3>
								<div class="bbc-history-meta">
									<span>
										<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
											<line x1="16" y1="2" x2="16" y2="6"/>
											<line x1="8" y1="2" x2="8" y2="6"/>
											<line x1="3" y1="10" x2="21" y2="10"/>
										</svg>
										<?php echo date_i18n( 'M j, Y', strtotime( $booking->start_date ) ); ?> - 
										<?php echo date_i18n( 'M j, Y', strtotime( $booking->end_date ) ); ?>
									</span>
									<span>
										<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<circle cx="12" cy="12" r="10"/>
											<polyline points="12 6 12 12 16 14"/>
										</svg>
										<?php echo date_i18n( 'g:i A', strtotime( $booking->start_date ) ); ?>
									</span>
									<span>
										<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
											<circle cx="12" cy="10" r="3"/>
										</svg>
										<?php 
										$location = get_post_meta( $boat->ID, '_bbc_location', true );
										echo $location ? esc_html( $location ) : __( 'Location not specified', 'boat-booking-core' );
										?>
									</span>
								</div>
								<div class="bbc-history-price">
									$<?php echo number_format( $booking->total_price, 2 ); ?>
								</div>
							</div>
							
							<div class="bbc-history-status">
								<span class="status-badge <?php echo esc_attr( $booking->status ); ?>">
									<?php echo esc_html( ucfirst( str_replace( '_', ' ', $booking->status ) ) ); ?>
								</span>
								
								<?php if ( $can_cancel ) : ?>
									<button type="button" class="bbc-btn bbc-btn-outline bbc-cancel-booking" 
										data-booking-id="<?php echo $booking->id; ?>"
										style="margin-top: 15px; padding: 8px 16px; font-size: 13px;">
										<?php _e( 'Cancel Booking', 'boat-booking-core' ); ?>
									</button>
								<?php endif; ?>
								
								<?php if ( $booking->status === 'completed' && ! $this->has_review( $booking->id ) ) : ?>
									<a href="<?php echo add_query_arg( array( 'action' => 'review', 'booking_id' => $booking->id ), get_permalink() ); ?>" 
									   class="bbc-btn bbc-btn-secondary" style="margin-top: 15px; padding: 8px 16px; font-size: 13px;">
										<?php _e( 'Write Review', 'boat-booking-core' ); ?>
									</a>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="bbc-no-bookings">
					<p><?php _e( 'You have no bookings yet.', 'boat-booking-core' ); ?></p>
					<a href="<?php echo get_post_type_archive_link( 'boat' ); ?>" class="bbc-btn bbc-btn-primary">
						<?php _e( 'Browse Boats', 'boat-booking-core' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get user's bookings
	 */
	private function get_user_bookings( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table WHERE user_id = %d ORDER BY start_date DESC",
			$user_id
		) );
	}

	/**
	 * Check if user can cancel booking
	 */
	private function can_cancel_booking( $booking ) {
		// Can cancel if:
		// 1. Status is confirmed or pending_approval
		// 2. Start date is more than 48 hours away
		$can_cancel_status = in_array( $booking->status, array( 'confirmed', 'pending_approval', 'pending_payment' ) );
		$start_timestamp = strtotime( $booking->start_date );
		$hours_until = ( $start_timestamp - time() ) / 3600;
		
		return $can_cancel_status && $hours_until > 48;
	}

	/**
	 * Check if booking has a review
	 */
	private function has_review( $booking_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_reviews';
		
		$count = $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM $table WHERE booking_id = %d",
			$booking_id
		) );
		
		return $count > 0;
	}

	/**
	 * AJAX cancel booking
	 */
	public function ajax_cancel_booking() {
		check_ajax_referer( 'bbc_booking_nonce', 'nonce' );
		
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'boat-booking-core' ) ) );
		}
		
		$booking_id = isset( $_POST['booking_id'] ) ? intval( $_POST['booking_id'] ) : 0;
		
		if ( ! $booking_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid booking.', 'boat-booking-core' ) ) );
		}
		
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		
		// Verify booking belongs to user
		$booking = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table WHERE id = %d AND user_id = %d",
			$booking_id,
			get_current_user_id()
		) );
		
		if ( ! $booking ) {
			wp_send_json_error( array( 'message' => __( 'Booking not found.', 'boat-booking-core' ) ) );
		}
		
		// Check if can cancel
		if ( ! $this->can_cancel_booking( $booking ) ) {
			wp_send_json_error( array( 'message' => __( 'This booking cannot be cancelled. Cancellations must be made at least 48 hours in advance.', 'boat-booking-core' ) ) );
		}
		
		// Update status
		$updated = $wpdb->update(
			$table,
			array( 'status' => 'cancelled' ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
		
		if ( $updated ) {
			// Send cancellation email
			do_action( 'bbc_booking_status_changed', $booking_id, $booking->status, 'cancelled' );
			
			// Remove from availability
			$wpdb->delete(
				$wpdb->prefix . 'bbc_availability',
				array( 'booking_id' => $booking_id ),
				array( '%d' )
			);
			
			wp_send_json_success( array( 'message' => __( 'Booking cancelled successfully.', 'boat-booking-core' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to cancel booking.', 'boat-booking-core' ) ) );
		}
	}
}
