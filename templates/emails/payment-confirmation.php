<?php
/**
 * Payment Confirmation Email Template
 *
 * Variables available:
 * $booking_id - Booking ID
 * $guest_name - Customer name
 * $boat_title - Boat name
 * $boat_url - Boat URL
 * $start_date - Booking start date
 * $end_date - Booking end date
 * $total_price - Total price
 * $amount - Amount paid
 * $transaction_id - Transaction ID
 * $payment_method - Payment method
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title><?php _e( 'Payment Confirmation', 'boat-booking-core' ); ?></title>
</head>
<body style="margin: 0; padding: 20px; background-color: #f5f5f5; font-family: Arial, sans-serif;">
	<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
		
		<!-- Header -->
		<div style="background: linear-gradient(135deg, #00a676, #008060); padding: 30px; text-align: center;">
			<h1 style="color: #ffffff; margin: 0; font-size: 24px;"><?php _e( 'Payment Received', 'boat-booking-core' ); ?></h1>
		</div>
		
		<!-- Content -->
		<div style="padding: 30px;">
			<p style="font-size: 16px; color: #333; margin-bottom: 20px;">
				<?php printf( __( 'Dear %s,', 'boat-booking-core' ), esc_html( $guest_name ) ); ?>
			</p>
			
			<p style="font-size: 15px; color: #555; line-height: 1.6;">
				<?php _e( 'Great news! Your payment has been successfully processed. Your booking is now fully confirmed.', 'boat-booking-core' ); ?>
			</p>
			
			<!-- Payment Details -->
			<div style="background: #e8f5e9; border-radius: 8px; padding: 20px; margin: 20px 0; border-left: 4px solid #00a676;">
				<h3 style="margin: 0 0 15px 0; color: #008060; font-size: 16px;"><?php _e( 'Payment Receipt', 'boat-booking-core' ); ?></h3>
				
				<table style="width: 100%; border-collapse: collapse;">
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Booking ID:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;">#<?php echo esc_html( $booking_id ); ?></td>
					</tr>
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Boat:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;"><?php echo esc_html( $boat_title ); ?></td>
					</tr>
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Amount Paid:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #008060; font-size: 18px; text-align: right; font-weight: bold;">$<?php echo number_format( isset( $amount ) ? $amount : $total_price, 2 ); ?></td>
					</tr>
					<?php if ( ! empty( $transaction_id ) ) : ?>
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Transaction ID:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right; font-family: monospace;"><?php echo esc_html( $transaction_id ); ?></td>
					</tr>
					<?php endif; ?>
				</table>
			</div>
			
			<!-- Booking Summary -->
			<div style="background: #f9f9f9; border-radius: 8px; padding: 20px; margin: 20px 0;">
				<h4 style="margin: 0 0 10px 0; color: #333; font-size: 14px;"><?php _e( 'Booking Summary', 'boat-booking-core' ); ?></h4>
				<p style="margin: 5px 0; font-size: 14px; color: #555;">
					<strong><?php _e( 'Check-in:', 'boat-booking-core' ); ?></strong> <?php echo esc_html( $start_date ); ?><br>
					<strong><?php _e( 'Check-out:', 'boat-booking-core' ); ?></strong> <?php echo esc_html( $end_date ); ?>
				</p>
			</div>
			
			<!-- CTA Button -->
			<div style="text-align: center; margin: 30px 0;">
				<a href="<?php echo esc_url( $boat_url ); ?>" style="display: inline-block; background: #008060; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 15px;">
					<?php _e( 'View Booking Details', 'boat-booking-core' ); ?>
				</a>
			</div>
			
			<p style="font-size: 14px; color: #666; margin-top: 30px;">
				<?php _e( 'Thank you for your business! We look forward to seeing you soon.', 'boat-booking-core' ); ?>
			</p>
		</div>
		
		<!-- Footer -->
		<div style="background: #f5f5f5; padding: 20px; text-align: center; font-size: 12px; color: #999;">
			<p style="margin: 0;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		</div>
	</div>
</body>
</html>
