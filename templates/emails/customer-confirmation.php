<?php
/**
 * Customer Confirmation Email Template
 *
 * Variables available:
 * $booking_id - Booking ID
 * $guest_name - Customer name
 * $guest_email - Customer email
 * $boat_title - Boat name
 * $boat_url - Boat URL
 * $start_date - Booking start date
 * $end_date - Booking end date
 * $total_price - Total price
 * $status - Booking status
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8">
	<title><?php _e( 'Booking Confirmation', 'boat-booking-core' ); ?></title>
</head>
<body style="margin: 0; padding: 20px; background-color: #f5f5f5; font-family: Arial, sans-serif;">
	<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
		
		<!-- Header -->
		<div style="background: linear-gradient(135deg, #2271b1, #135e96); padding: 30px; text-align: center;">
			<h1 style="color: #ffffff; margin: 0; font-size: 24px;"><?php _e( 'Booking Confirmed!', 'boat-booking-core' ); ?></h1>
		</div>
		
		<!-- Content -->
		<div style="padding: 30px;">
			<p style="font-size: 16px; color: #333; margin-bottom: 20px;">
				<?php printf( __( 'Dear %s,', 'boat-booking-core' ), esc_html( $guest_name ) ); ?>
			</p>
			
			<p style="font-size: 15px; color: #555; line-height: 1.6;">
				<?php _e( 'Thank you for your booking! We\'re excited to have you on board. Here are your booking details:', 'boat-booking-core' ); ?>
			</p>
			
			<!-- Booking Details -->
			<div style="background: #f9f9f9; border-radius: 8px; padding: 20px; margin: 20px 0;">
				<h3 style="margin: 0 0 15px 0; color: #2271b1; font-size: 18px;"><?php echo esc_html( $boat_title ); ?></h3>
				
				<table style="width: 100%; border-collapse: collapse;">
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Booking Reference:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;">#<?php echo esc_html( $booking_id ); ?></td>
					</tr>
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Check-in:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;"><?php echo esc_html( $start_date ); ?></td>
					</tr>
					<tr>
						<td style="padding: 8px 0; color: #666; font-size: 14px;"><strong><?php _e( 'Check-out:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 8px 0; color: #333; font-size: 14px; text-align: right;"><?php echo esc_html( $end_date ); ?></td>
					</tr>
					<tr style="border-top: 1px solid #eee;">
						<td style="padding: 12px 0; color: #2271b1; font-size: 16px;"><strong><?php _e( 'Total:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 12px 0; color: #2271b1; font-size: 18px; text-align: right; font-weight: bold;">$<?php echo number_format( $total_price, 2 ); ?></td>
					</tr>
				</table>
			</div>
			
			<!-- CTA Button -->
			<div style="text-align: center; margin: 30px 0;">
				<a href="<?php echo esc_url( $boat_url ); ?>" style="display: inline-block; background: #2271b1; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 15px;">
					<?php _e( 'View Boat Details', 'boat-booking-core' ); ?>
				</a>
			</div>
			
			<p style="font-size: 14px; color: #666; margin-top: 30px;">
				<?php _e( 'If you have any questions, please don\'t hesitate to contact us.', 'boat-booking-core' ); ?>
			</p>
		</div>
		
		<!-- Footer -->
		<div style="background: #f5f5f5; padding: 20px; text-align: center; font-size: 12px; color: #999;">
			<p style="margin: 0;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		</div>
	</div>
</body>
</html>
