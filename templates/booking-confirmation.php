<?php
/**
 * Booking Confirmation / Thank You Page Template
 * Displays booking confirmation details
 */

get_header();

$booking_id = isset( $_GET['booking_id'] ) ? sanitize_text_field( $_GET['booking_id'] ) : 0;

if ( ! $booking_id ) {
	?>
	<div class="bbc-thank-you-page">
		<div class="bbc-container">
			<div class="bbc-thank-you-content">
				<h1><?php _e( 'Booking Confirmation', 'boat-booking-core' ); ?></h1>
				<p><?php _e( 'No booking details found.', 'boat-booking-core' ); ?></p>
				<a href="<?php echo home_url(); ?>" class="bbc-btn bbc-btn-primary"><?php _e( 'Return to Home', 'boat-booking-core' ); ?></a>
			</div>
		</div>
	</div>
	<?php
	get_footer();
	return;
}

// Try to find booking by reference or ID
global $wpdb;
$bookings_table = $wpdb->prefix . 'bbc_bookings';

// First try by reference (meta)
$booking = $wpdb->get_row( $wpdb->prepare( 
	"SELECT * FROM $bookings_table WHERE id = %d OR EXISTS (SELECT 1 FROM $wpdb->postmeta WHERE meta_key = '_bbc_booking_reference' AND meta_value = %s AND post_id = %d)",
	$booking_id, $booking_id, $booking_id
) );

if ( ! $booking ) {
	// Try by ID directly
	$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $bookings_table WHERE id = %d", $booking_id ) );
}

if ( ! $booking ) {
	?>
	<div class="bbc-thank-you-page">
		<div class="bbc-container">
			<div class="bbc-thank-you-content">
				<h1><?php _e( 'Booking Not Found', 'boat-booking-core' ); ?></h1>
				<p><?php _e( 'We could not find your booking. Please check your confirmation email.', 'boat-booking-core' ); ?></p>
				<a href="<?php echo home_url(); ?>" class="bbc-btn bbc-btn-primary"><?php _e( 'Return to Home', 'boat-booking-core' ); ?></a>
			</div>
		</div>
	</div>
	<?php
	get_footer();
	return;
}

// Get boat details
$boat = get_post( $booking->boat_id );
$boat_title = $boat ? $boat->post_title : __( 'Unknown Boat', 'boat-booking-core' );

// Get booking reference
$reference = get_post_meta( $booking->id, '_bbc_booking_reference', true );
if ( ! $reference ) {
	$reference = 'BBK-' . strtoupper( substr( md5( $booking->id . $booking->boat_id ), 0, 8 ) );
}

$status_labels = array(
	'pending' => __( 'Pending', 'boat-booking-core' ),
	'pending_payment' => __( 'Awaiting Payment', 'boat-booking-core' ),
	'pending_approval' => __( 'Pending Approval', 'boat-booking-core' ),
	'confirmed' => __( 'Confirmed', 'boat-booking-core' ),
	'completed' => __( 'Completed', 'boat-booking-core' ),
	'cancelled' => __( 'Cancelled', 'boat-booking-core' ),
);

$payment_status_labels = array(
	'unpaid' => __( 'Unpaid', 'boat-booking-core' ),
	'paid' => __( 'Paid', 'boat-booking-core' ),
	'refunded' => __( 'Refunded', 'boat-booking-core' ),
);
?>

<div class="bbc-thank-you-page">
	<div class="bbc-container">
		<div class="bbc-thank-you-content">
			<div class="bbc-success-header">
				<div class="bbc-success-icon">✓</div>
				<h1><?php _e( 'Thank You for Your Booking!', 'boat-booking-core' ); ?></h1>
				<p><?php _e( 'Your booking request has been received successfully.', 'boat-booking-core' ); ?></p>
			</div>

			<div class="bbc-booking-confirmation">
				<div class="bbc-confirmation-header">
					<div class="bbc-reference">
						<span class="bbc-ref-label"><?php _e( 'Booking Reference', 'boat-booking-core' ); ?></span>
						<span class="bbc-ref-value"><?php echo esc_html( $reference ); ?></span>
					</div>
					<div class="bbc-status">
						<span class="bbc-status-label"><?php _e( 'Status', 'boat-booking-core' ); ?></span>
						<span class="bbc-status-value bbc-status-<?php echo esc_attr( $booking->status ); ?>">
							<?php echo esc_html( $status_labels[ $booking->status ] ?? ucfirst( $booking->status ) ); ?>
						</span>
					</div>
				</div>

				<div class="bbc-confirmation-details">
					<h2><?php _e( 'Booking Details', 'boat-booking-core' ); ?></h2>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Boat', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo esc_html( $boat_title ); ?></span>
					</div>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Check-in', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo date_i18n( 'l, F j, Y \a\t g:i A', strtotime( $booking->start_date ) ); ?></span>
					</div>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Check-out', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo date_i18n( 'l, F j, Y \a\t g:i A', strtotime( $booking->end_date ) ); ?></span>
					</div>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Total Price', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value bbc-total-price">$<?php echo number_format( $booking->total_price, 2 ); ?></span>
					</div>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Payment Status', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo esc_html( $payment_status_labels[ $booking->payment_status ] ?? ucfirst( $booking->payment_status ) ); ?></span>
					</div>
				</div>

				<div class="bbc-guest-details">
					<h3><?php _e( 'Guest Information', 'boat-booking-core' ); ?></h3>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Name', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo esc_html( $booking->guest_name ); ?></span>
					</div>
					
					<div class="bbc-detail-row">
						<span class="bbc-detail-label"><?php _e( 'Email', 'boat-booking-core' ); ?></span>
						<span class="bbc-detail-value"><?php echo esc_html( $booking->guest_email ); ?></span>
					</div>
					
					<?php if ( $booking->guest_phone ) : ?>
						<div class="bbc-detail-row">
							<span class="bbc-detail-label"><?php _e( 'Phone', 'boat-booking-core' ); ?></span>
							<span class="bbc-detail-value"><?php echo esc_html( $booking->guest_phone ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( $booking->notes ) : ?>
						<div class="bbc-notes-row">
							<span class="bbc-detail-label"><?php _e( 'Special Requests', 'boat-booking-core' ); ?></span>
							<span class="bbc-detail-value"><?php echo esc_html( $booking->notes ); ?></span>
						</div>
					<?php endif; ?>
				</div>

				<div class="bbc-next-steps">
					<h3><?php _e( 'What Happens Next?', 'boat-booking-core' ); ?></h3>
					<ol>
						<li><?php _e( 'You will receive a confirmation email shortly.', 'boat-booking-core' ); ?></li>
						<li><?php _e( 'Our team will review your booking request.', 'boat-booking-core' ); ?></li>
						<li><?php _e( 'You will receive another email once your booking is confirmed.', 'boat-booking-core' ); ?></li>
						<?php if ( $booking->payment_status === 'unpaid' ) : ?>
							<li><?php _e( 'Payment instructions will be sent to your email.', 'boat-booking-core' ); ?></li>
						<?php endif; ?>
					</ol>
				</div>

				<div class="bbc-confirmation-actions">
					<a href="<?php echo get_permalink( $booking->boat_id ); ?>" class="bbc-btn bbc-btn-outline"><?php _e( 'View Boat', 'boat-booking-core' ); ?></a>
					<a href="<?php echo home_url( '/boats' ); ?>" class="bbc-btn bbc-btn-primary"><?php _e( 'Browse More Boats', 'boat-booking-core' ); ?></a>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
.bbc-thank-you-page {
	min-height: 60vh;
	padding: 40px 0;
	background: #f8f9fa;
}

.bbc-thank-you-content {
	max-width: 700px;
	margin: 0 auto;
}

.bbc-success-header {
	text-align: center;
	margin-bottom: 40px;
}

.bbc-success-icon {
	width: 80px;
	height: 80px;
	border-radius: 50%;
	background: #34a853;
	color: #fff;
	font-size: 40px;
	display: flex;
	align-items: center;
	justify-content: center;
	margin: 0 auto 20px;
}

.bbc-success-header h1 {
	font-size: 32px;
	margin-bottom: 10px;
}

.bbc-success-header p {
	font-size: 18px;
	color: #666;
}

.bbc-booking-confirmation {
	background: #fff;
	border-radius: 12px;
	box-shadow: 0 2px 12px rgba(0,0,0,0.08);
	overflow: hidden;
}

.bbc-confirmation-header {
	display: flex;
	justify-content: space-between;
	padding: 24px;
	background: #f8f9fa;
	border-bottom: 1px solid #e5e5e5;
}

.bbc-reference,
.bbc-status {
	text-align: center;
}

.bbc-ref-label,
.bbc-status-label {
	display: block;
	font-size: 12px;
	text-transform: uppercase;
	color: #666;
	margin-bottom: 4px;
}

.bbc-ref-value {
	font-size: 20px;
	font-weight: 700;
	color: #1a73e8;
}

.bbc-status-value {
	display: inline-block;
	padding: 6px 14px;
	border-radius: 20px;
	font-size: 14px;
	font-weight: 600;
}

.bbc-status-pending,
.bbc-status-pending_payment,
.bbc-status-pending_approval {
	background: #fff3e0;
	color: #f57c00;
}

.bbc-status-confirmed {
	background: #e8f5e9;
	color: #388e3c;
}

.bbc-status-completed {
	background: #e3f2fd;
	color: #1976d2;
}

.bbc-status-cancelled {
	background: #ffebee;
	color: #d32f2f;
}

.bbc-confirmation-details,
.bbc-guest-details {
	padding: 24px;
	border-bottom: 1px solid #e5e5e5;
}

.bbc-confirmation-details h2,
.bbc-guest-details h3,
.bbc-next-steps h3 {
	font-size: 20px;
	margin: 0 0 20px 0;
}

.bbc-detail-row {
	display: flex;
	justify-content: space-between;
	padding: 12px 0;
	border-bottom: 1px solid #f0f0f0;
}

.bbc-detail-row:last-child {
	border-bottom: none;
}

.bbc-detail-label {
	color: #666;
}

.bbc-detail-value {
	font-weight: 500;
}

.bbc-total-price {
	font-size: 22px;
	font-weight: 700;
	color: #1a73e8;
}

.bbc-notes-row {
	padding-top: 12px;
}

.bbc-notes-row .bbc-detail-label {
	margin-bottom: 8px;
}

.bbc-notes-row .bbc-detail-value {
	display: block;
	margin-top: 8px;
	padding: 12px;
	background: #f8f9fa;
	border-radius: 6px;
}

.bbc-next-steps {
	padding: 24px;
	background: #f8f9fa;
	border-bottom: 1px solid #e5e5e5;
}

.bbc-next-steps ol {
	margin: 0;
	padding-left: 20px;
}

.bbc-next-steps li {
	margin-bottom: 8px;
	color: #555;
}

.bbc-confirmation-actions {
	display: flex;
	gap: 12px;
	padding: 24px;
}

.bbc-confirmation-actions .bbc-btn {
	flex: 1;
	text-align: center;
}

.bbc-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	padding: 14px 24px;
	font-size: 15px;
	font-weight: 600;
	border-radius: 6px;
	text-decoration: none;
	transition: all 0.2s;
}

.bbc-btn-primary {
	background: #1a73e8;
	color: #fff;
}

.bbc-btn-primary:hover {
	background: #1557b0;
}

.bbc-btn-outline {
	background: transparent;
	border: 1px solid #ddd;
	color: #666;
}

.bbc-btn-outline:hover {
	background: #f5f5f5;
}

@media (max-width: 600px) {
	.bbc-confirmation-header {
		flex-direction: column;
		gap: 20px;
	}
	
	.bbc-detail-row {
		flex-direction: column;
		gap: 4px;
	}
	
	.bbc-confirmation-actions {
		flex-direction: column;
	}
}
</style>

<?php get_footer(); ?>
