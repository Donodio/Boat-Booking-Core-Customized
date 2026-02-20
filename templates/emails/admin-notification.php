<?php
/**
 * Admin Notification Email Template
 *
 * Variables available:
 * $booking_id - Booking ID
 * $guest_name - Customer name
 * $guest_email - Customer email
 * $guest_phone - Customer phone
 * $boat_title - Boat name
 * $boat_url - Boat URL
 * $admin_url - Admin URL to view booking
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
	<title><?php _e( 'New Booking', 'boat-booking-core' ); ?></title>
</head>
<body style="margin: 0; padding: 20px; background-color: #f5f5f5; font-family: Arial, sans-serif;">
	<div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
		
		<!-- Header -->
		<div style="background: #1e1e1e; padding: 25px; text-align: center;">
			<h1 style="color: #ffffff; margin: 0; font-size: 22px;"><?php _e( 'New Booking Received', 'boat-booking-core' ); ?></h1>
		</div>
		
		<!-- Content -->
		<div style="padding: 25px;">
			<p style="font-size: 15px; color: #333; margin-bottom: 15px;">
				<?php _e( 'A new booking has been made. Here are the details:', 'boat-booking-core' ); ?>
			</p>
			
			<!-- Booking Details -->
			<div style="background: #f9f9f9; border-radius: 6px; padding: 15px; margin: 15px 0;">
				<h3 style="margin: 0 0 10px 0; color: #2271b1; font-size: 16px;">
					<a href="<?php echo esc_url( $boat_url ); ?>" style="color: #2271b1; text-decoration: none;"><?php echo esc_html( $boat_title ); ?></a>
				</h3>
				
				<table style="width: 100%; border-collapse: collapse; font-size: 13px;">
					<tr>
						<td style="padding: 6px 0; color: #666;"><strong><?php _e( 'Booking ID:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 6px 0; color: #333; text-align: right;">#<?php echo esc_html( $booking_id ); ?></td>
					</tr>
					<tr>
						<td style="padding: 6px 0; color: #666;"><strong><?php _e( 'Status:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 6px 0; text-align: right;">
							<span style="background: #2271b1; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 11px; text-transform: uppercase;"><?php echo esc_html( $status ); ?></span>
						</td>
					</tr>
					<tr>
						<td style="padding: 6px 0; color: #666;"><strong><?php _e( 'Dates:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 6px 0; color: #333; text-align: right;"><?php echo esc_html( $start_date ); ?> - <?php echo esc_html( $end_date ); ?></td>
					</tr>
					<tr>
						<td style="padding: 6px 0; color: #666;"><strong><?php _e( 'Total:', 'boat-booking-core' ); ?></strong></td>
						<td style="padding: 6px 0; color: #2271b1; text-align: right; font-weight: bold;">$<?php echo number_format( $total_price, 2 ); ?></td>
					</tr>
				</table>
			</div>
			
			<!-- Customer Details -->
			<div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0;">
				<h4 style="margin: 0 0 10px 0; color: #856404; font-size: 14px;"><?php _e( 'Customer Information', 'boat-booking-core' ); ?></h4>
				<p style="margin: 5px 0; font-size: 13px; color: #856404;">
					<strong><?php _e( 'Name:', 'boat-booking-core' ); ?></strong> <?php echo esc_html( $guest_name ); ?><br>
					<strong><?php _e( 'Email:', 'boat-booking-core' ); ?></strong> <a href="mailto:<?php echo esc_attr( $guest_email ); ?>" style="color: #856404;"><?php echo esc_html( $guest_email ); ?></a><br>
					<?php if ( ! empty( $guest_phone ) ) : ?>
						<strong><?php _e( 'Phone:', 'boat-booking-core' ); ?></strong> <?php echo esc_html( $guest_phone ); ?>
					<?php endif; ?>
				</p>
			</div>
			
			<!-- CTA Button -->
			<div style="text-align: center; margin: 25px 0;">
				<a href="<?php echo esc_url( $admin_url ); ?>" style="display: inline-block; background: #2271b1; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px;">
					<?php _e( 'View in Admin', 'boat-booking-core' ); ?>
				</a>
			</div>
		</div>
		
		<!-- Footer -->
		<div style="background: #f5f5f5; padding: 15px; text-align: center; font-size: 11px; color: #999;">
			<p style="margin: 0;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> - <?php _e( 'Booking Notification', 'boat-booking-core' ); ?></p>
		</div>
	</div>
</body>
</html>
