<?php

namespace BoatBookingCore\Notifications;

/**
 * Email Notification System
 * Handles all email notifications for the boat booking plugin
 */
class EmailNotifications {

	/**
	 * Initialize email notifications
	 */
	public static function init() {
		add_action( 'bbc_booking_created', array( __CLASS__, 'send_booking_confirmation' ), 10, 2 );
		add_action( 'bbc_booking_status_changed', array( __CLASS__, 'send_status_update' ), 10, 3 );
		add_action( 'bbc_payment_completed', array( __CLASS__, 'send_payment_confirmation' ), 10, 2 );
		add_action( 'bbc_booking_reminder', array( __CLASS__, 'send_booking_reminder' ), 10, 1 );
	}

	/**
	 * Send booking confirmation emails
	 */
	public static function send_booking_confirmation( $booking_id, $booking_data ) {
		// Resolve the item post — boat bookings use boat_id; package bookings have boat_id=0 and item_id set
		$item_post_id = ! empty( $booking_data['boat_id'] )
			? intval( $booking_data['boat_id'] )
			: ( ! empty( $booking_data['item_id'] ) ? intval( $booking_data['item_id'] ) : 0 );

		$boat = $item_post_id ? get_post( $item_post_id ) : null;

		if ( ! $boat ) {
			error_log( 'BBC: send_booking_confirmation — cannot resolve item post for booking #' . $booking_id );
			return;
		}

		// Retrieve the confirmation reference code
		$reference = ! empty( $booking_data['reference'] ) ? $booking_data['reference'] : '';
		if ( empty( $reference ) ) {
			$reference = get_post_meta( $booking_id, '_bbc_booking_reference', true );
		}
		if ( empty( $reference ) ) {
			global $wpdb;
			$reference = $wpdb->get_var( $wpdb->prepare(
				"SELECT booking_reference FROM {$wpdb->prefix}bbc_bookings WHERE id = %d",
				$booking_id
			) );
		}

		// Send to customer
		self::send_customer_confirmation( $booking_id, $booking_data, $boat, (string) $reference );

		// Send to admin
		self::send_admin_notification( $booking_id, $booking_data, $boat, (string) $reference );
	}

	/**
	 * Send confirmation email to customer
	 */
	private static function send_customer_confirmation( $booking_id, $booking_data, $boat, $reference = '' ) {
		$to = $booking_data['guest_email'];
		$subject = sprintf( 
			__( 'Your Booking Confirmation - %s', 'boat-booking-core' ), 
			get_bloginfo( 'name' ) 
		);

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$message = self::get_email_template( 'customer-confirmation', array(
			'booking_id'    => $booking_id,
			'reference'     => $reference,
			'guest_name'    => $booking_data['guest_name'],
			'guest_email'   => $booking_data['guest_email'],
			'boat_title'    => $boat->post_title,
			'boat_url'      => get_permalink( $boat->ID ),
			'start_date'    => self::format_date( $booking_data['start_date'] ),
			'end_date'      => self::format_date( $booking_data['end_date'] ),
			'total_price'   => $booking_data['total_price'],
			'status'        => $booking_data['status'],
			'booking_mode'  => get_post_meta( $boat->ID, '_bbc_booking_mode', true ),
		) );

		$email_settings = get_option( 'bbc_email_settings', array() );
		$admin_email = ! empty( $email_settings['admin_email'] ) ? $email_settings['admin_email'] : get_option( 'admin_email' );
		$headers[] = 'Reply-To: ' . $admin_email;

		$sent = wp_mail( $to, $subject, $message, $headers );

		// Log email status - store in custom table, not post_meta
		if ( $sent ) {
			global $wpdb;
			$wpdb->update(
				$wpdb->prefix . 'bbc_bookings',
				array( 'confirmation_email_sent' => current_time( 'mysql' ) ),
				array( 'id' => $booking_id ),
				array( '%s' ),
				array( '%d' )
			);
		} else {
			error_log( 'BBC: Failed to send confirmation email to ' . $to );
		}

		return $sent;
	}

	/**
	 * Send notification email to admin
	 */
	private static function send_admin_notification( $booking_id, $booking_data, $boat, $reference = '' ) {
		$email_settings = get_option( 'bbc_email_settings', array() );
		$admin_email = ! empty( $email_settings['admin_email'] ) ? $email_settings['admin_email'] : get_option( 'admin_email' );
		$notification_emails = ! empty( $email_settings['notification_emails'] ) ? $email_settings['notification_emails'] : $admin_email;

		$to = $notification_emails;
		$subject = sprintf( 
			__( 'New Booking #%d - %s', 'boat-booking-core' ), 
			$booking_id,
			$boat->post_title
		);

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);

		$message = self::get_email_template( 'admin-notification', array(
			'booking_id'    => $booking_id,
			'reference'     => $reference,
			'guest_name'    => $booking_data['guest_name'],
			'guest_email'   => $booking_data['guest_email'],
			'guest_phone'   => ! empty( $booking_data['guest_phone'] ) ? $booking_data['guest_phone'] : '',
			'boat_title'    => $boat->post_title,
			'boat_url'      => get_permalink( $boat->ID ),
			'admin_url'     => admin_url( 'admin.php?page=boat-booking-list&action=view&booking_id=' . $booking_id ),
			'start_date'    => self::format_date( $booking_data['start_date'] ),
			'end_date'      => self::format_date( $booking_data['end_date'] ),
			'total_price'   => $booking_data['total_price'],
			'status'        => $booking_data['status'],
			'booking_mode'  => get_post_meta( $boat->ID, '_bbc_booking_mode', true ),
		) );

		return wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Send booking status update email
	 */
	public static function send_status_update( $booking_id, $old_status, $new_status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking ) {
			return false;
		}

		$boat = get_post( $booking->boat_id );
		if ( ! $boat ) {
			return false;
		}

		$to = $booking->guest_email;
		
		// Determine email type based on status
		$template = '';
		$subject = '';

		switch ( $new_status ) {
			case 'confirmed':
				$template = 'booking-confirmed';
				$subject = __( 'Your Booking Has Been Confirmed!', 'boat-booking-core' );
				break;
			case 'cancelled':
				$template = 'booking-cancelled';
				$subject = __( 'Your Booking Has Been Cancelled', 'boat-booking-core' );
				break;
			case 'completed':
				$template = 'booking-completed';
				$subject = __( 'Thank You for Sailing With Us!', 'boat-booking-core' );
				break;
			default:
				$template = 'status-update';
				$subject = sprintf( __( 'Booking Status Update: %s', 'boat-booking-core' ), ucfirst( $new_status ) );
				break;
		}

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$message = self::get_email_template( $template, array(
			'booking_id'    => $booking_id,
			'guest_name'    => $booking->guest_name,
			'guest_email'   => $booking->guest_email,
			'boat_title'    => $boat->post_title,
			'boat_url'      => get_permalink( $boat->ID ),
			'start_date'    => self::format_date( $booking->start_date ),
			'end_date'      => self::format_date( $booking->end_date ),
			'total_price'   => $booking->total_price,
			'old_status'    => $old_status,
			'new_status'    => $new_status,
		) );

		return wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Send payment confirmation email
	 */
	public static function send_payment_confirmation( $booking_id, $payment_data ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking ) {
			return false;
		}

		$item_post_id = ! empty( $booking->boat_id )
			? intval( $booking->boat_id )
			: ( ! empty( $booking->item_id ) ? intval( $booking->item_id ) : 0 );

		$boat = $item_post_id ? get_post( $item_post_id ) : null;

		if ( ! $boat ) {
			return false;
		}

		// Retrieve confirmation reference code
		$reference = ! empty( $booking->booking_reference ) ? $booking->booking_reference : '';
		if ( empty( $reference ) ) {
			$reference = get_post_meta( $booking_id, '_bbc_booking_reference', true );
		}

		$to      = $booking->guest_email;
		$subject = sprintf( __( 'Payment Confirmed - %s', 'boat-booking-core' ), get_bloginfo( 'name' ) );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$message = self::get_email_template( 'payment-confirmation', array(
			'booking_id'      => $booking_id,
			'reference'       => (string) $reference,
			'guest_name'      => $booking->guest_name,
			'boat_title'      => $boat->post_title,
			'boat_url'        => get_permalink( $boat->ID ),
			'start_date'      => self::format_date( $booking->start_date ),
			'end_date'        => self::format_date( $booking->end_date ),
			'total_price'     => $booking->total_price,
			'amount_paid'     => ! empty( $payment_data['amount'] ) ? $payment_data['amount'] : $booking->paid_amount,
			'payment_method'  => $payment_data['method'],
			'transaction_id'  => $payment_data['transaction_id'],
		) );

		return wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Send booking reminder email
	 */
	public static function send_booking_reminder( $booking_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $booking_id ) );

		if ( ! $booking || $booking->status !== 'confirmed' ) {
			return false;
		}

		$item_post_id = ! empty( $booking->boat_id )
			? intval( $booking->boat_id )
			: ( ! empty( $booking->item_id ) ? intval( $booking->item_id ) : 0 );

		$boat = $item_post_id ? get_post( $item_post_id ) : null;

		if ( ! $boat ) {
			return false;
		}

		$to = $booking->guest_email;
		$subject = __( 'Reminder: Your Boat Trip is Coming Up!', 'boat-booking-core' );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$marina_name = get_post_meta( $boat->ID, '_bbc_marina_name', true );
		$boarding_instructions = get_post_meta( $boat->ID, '_bbc_boarding_instructions', true );

		$message = self::get_email_template( 'booking-reminder', array(
			'booking_id'            => $booking_id,
			'guest_name'            => $booking->guest_name,
			'boat_title'            => $boat->post_title,
			'boat_url'              => get_permalink( $boat->ID ),
			'start_date'            => self::format_date( $booking->start_date ),
			'end_date'              => self::format_date( $booking->end_date ),
			'marina_name'           => $marina_name,
			'boarding_instructions' => $boarding_instructions,
		) );

		return wp_mail( $to, $subject, $message, $headers );
	}

	/**
	 * Get email template
	 */
	private static function get_email_template( $template_name, $data ) {
		// Check for custom template in theme
		$theme_template = locate_template( 'boat-booking-core/emails/' . $template_name . '.php' );
		
		if ( $theme_template ) {
			ob_start();
			extract( $data );
			include $theme_template;
			return ob_get_clean();
		}

		// Use default template
		$template_method = 'get_' . str_replace( '-', '_', $template_name ) . '_template';
		
		if ( method_exists( __CLASS__, $template_method ) ) {
			return call_user_func( array( __CLASS__, $template_method ), $data );
		}

		// Fallback to generic template
		return self::get_generic_template( $template_name, $data );
	}

	/**
	 * Customer confirmation email template
	 */
	private static function get_customer_confirmation_template( $data ) {
		extract( $data );
		
		$status_text = $status === 'pending_approval' 
			? __( 'Pending Approval', 'boat-booking-core' ) 
			: __( 'Confirmed', 'boat-booking-core' );

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<style>
				body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
				.container { max-width: 600px; margin: 0 auto; padding: 20px; }
				.header { background: #1a365d; color: white; padding: 30px; text-align: center; }
				.content { background: #f9f9f9; padding: 30px; }
				.booking-details { background: white; padding: 20px; margin: 20px 0; border-left: 4px solid #c9a962; }
				.footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
				.button { display: inline-block; padding: 12px 24px; background: #c9a962; color: white; text-decoration: none; border-radius: 4px; }
				table { width: 100%; border-collapse: collapse; }
				td { padding: 8px 0; border-bottom: 1px solid #eee; }
				td:first-child { font-weight: bold; width: 40%; }
			</style>
		</head>
		<body>
			<div class="container">
				<div class="header">
					<h1><?php _e( 'Booking Confirmation', 'boat-booking-core' ); ?></h1>
					<p><?php echo get_bloginfo( 'name' ); ?></p>
				</div>
				
				<div class="content">
					<p><?php printf( __( 'Dear %s,', 'boat-booking-core' ), esc_html( $guest_name ) ); ?></p>
					
					<?php if ( $status === 'pending_approval' ) : ?>
						<p><?php _e( 'Thank you for your booking request! We have received your inquiry and will review it shortly. You will receive another email once your booking is confirmed.', 'boat-booking-core' ); ?></p>
					<?php else : ?>
						<p><?php _e( 'Thank you for your booking! We are pleased to confirm your reservation.', 'boat-booking-core' ); ?></p>
					<?php endif; ?>
					
					<?php if ( ! empty( $reference ) ) : ?>
					<div style="background:#1a365d;color:#fff;text-align:center;padding:24px 20px;margin:20px 0;border-radius:6px;">
						<p style="margin:0 0 6px 0;font-size:12px;letter-spacing:2px;text-transform:uppercase;opacity:0.8;"><?php _e( 'Your Confirmation Code', 'boat-booking-core' ); ?></p>
						<p style="margin:0;font-size:30px;font-weight:bold;letter-spacing:5px;font-family:monospace;"><?php echo esc_html( $reference ); ?></p>
					</div>
					<?php endif; ?>

					<div class="booking-details">
						<h3><?php _e( 'Booking Details', 'boat-booking-core' ); ?></h3>
						<table>
							<?php if ( ! empty( $reference ) ) : ?>
							<tr>
								<td><?php _e( 'Confirmation Code:', 'boat-booking-core' ); ?></td>
								<td><strong><?php echo esc_html( $reference ); ?></strong></td>
							</tr>
							<?php endif; ?>
							<tr>
								<td><?php _e( 'Booking ID:', 'boat-booking-core' ); ?></td>
								<td>#<?php echo $booking_id; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Boat:', 'boat-booking-core' ); ?></td>
								<td><a href="<?php echo esc_url( $boat_url ); ?>"><?php echo esc_html( $boat_title ); ?></a></td>
							</tr>
							<tr>
								<td><?php _e( 'Start Date:', 'boat-booking-core' ); ?></td>
								<td><?php echo $start_date; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'End Date:', 'boat-booking-core' ); ?></td>
								<td><?php echo $end_date; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Total Price:', 'boat-booking-core' ); ?></td>
								<td>$<?php echo number_format( $total_price, 2 ); ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Status:', 'boat-booking-core' ); ?></td>
								<td><strong><?php echo $status_text; ?></strong></td>
							</tr>
						</table>
					</div>
					
					<p style="text-align: center;">
						<a href="<?php echo esc_url( $boat_url ); ?>" class="button"><?php _e( 'View Boat Details', 'boat-booking-core' ); ?></a>
					</p>
					
				<?php if ( $status === 'pending_approval' ) : ?>
					<p><small><?php _e( 'Please note: Your booking is pending approval. We will contact you within 24 hours to confirm availability.', 'boat-booking-core' ); ?></small></p>
				<?php endif; ?>
				</div>
				
				<div class="footer">
					<p><?php _e( 'If you have any questions, please contact us at:', 'boat-booking-core' ); ?> <?php echo get_option( 'admin_email' ); ?></p>
					<p>&copy; <?php echo date( 'Y' ); ?> <?php echo get_bloginfo( 'name' ); ?></p>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Admin notification email template
	 */
	private static function get_admin_notification_template( $data ) {
		extract( $data );
		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<style>
				body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
				.container { max-width: 600px; margin: 0 auto; padding: 20px; }
				.header { background: #1a365d; color: white; padding: 20px; text-align: center; }
				.content { background: #f9f9f9; padding: 30px; }
				.booking-details { background: white; padding: 20px; margin: 20px 0; border-left: 4px solid #c9a962; }
				table { width: 100%; border-collapse: collapse; }
				td { padding: 8px 0; border-bottom: 1px solid #eee; }
				td:first-child { font-weight: bold; width: 40%; }
				.button { display: inline-block; padding: 12px 24px; background: #c9a962; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px; }
			</style>
		</head>
		<body>
			<div class="container">
				<div class="header">
					<h2><?php _e( 'New Booking Alert', 'boat-booking-core' ); ?></h2>
				</div>
				
				<div class="content">
					<p><?php _e( 'A new booking has been received:', 'boat-booking-core' ); ?></p>
					
					<div class="booking-details">
						<h3><?php _e( 'Booking Information', 'boat-booking-core' ); ?></h3>
						<table>
							<?php if ( ! empty( $reference ) ) : ?>
							<tr>
								<td><?php _e( 'Confirmation Code:', 'boat-booking-core' ); ?></td>
								<td><strong><?php echo esc_html( $reference ); ?></strong></td>
							</tr>
							<?php endif; ?>
							<tr>
								<td><?php _e( 'Booking ID:', 'boat-booking-core' ); ?></td>
								<td>#<?php echo $booking_id; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Boat:', 'boat-booking-core' ); ?></td>
								<td><?php echo esc_html( $boat_title ); ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Guest Name:', 'boat-booking-core' ); ?></td>
								<td><?php echo esc_html( $guest_name ); ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Guest Email:', 'boat-booking-core' ); ?></td>
								<td><?php echo esc_html( $guest_email ); ?></td>
							</tr>
							<?php if ( $guest_phone ) : ?>
							<tr>
								<td><?php _e( 'Phone:', 'boat-booking-core' ); ?></td>
								<td><?php echo esc_html( $guest_phone ); ?></td>
							</tr>
							<?php endif; ?>
							<tr>
								<td><?php _e( 'Dates:', 'boat-booking-core' ); ?></td>
								<td><?php echo $start_date; ?> - <?php echo $end_date; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Total:', 'boat-booking-core' ); ?></td>
								<td>$<?php echo number_format( $total_price, 2 ); ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Status:', 'boat-booking-core' ); ?></td>
								<td><?php echo ucfirst( $status ); ?></td>
							</tr>
						</table>
						
						<a href="<?php echo esc_url( $admin_url ); ?>" class="button"><?php _e( 'View in Dashboard', 'boat-booking-core' ); ?></a>
					</div>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Payment confirmation email template
	 */
	private static function get_payment_confirmation_template( $data ) {
		extract( $data );
		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<style>
				body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
				.container { max-width: 600px; margin: 0 auto; padding: 20px; }
				.header { background: #1a365d; color: white; padding: 30px; text-align: center; }
				.content { background: #f9f9f9; padding: 30px; }
				.booking-details { background: white; padding: 20px; margin: 20px 0; border-left: 4px solid #c9a962; }
				.footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
				.button { display: inline-block; padding: 12px 24px; background: #c9a962; color: white; text-decoration: none; border-radius: 4px; }
				table { width: 100%; border-collapse: collapse; }
				td { padding: 8px 0; border-bottom: 1px solid #eee; }
				td:first-child { font-weight: bold; width: 40%; }
			</style>
		</head>
		<body>
			<div class="container">
				<div class="header">
					<h1><?php _e( 'Payment Confirmed!', 'boat-booking-core' ); ?></h1>
					<p><?php echo get_bloginfo( 'name' ); ?></p>
				</div>

				<div class="content">
					<p><?php printf( __( 'Dear %s,', 'boat-booking-core' ), esc_html( $guest_name ) ); ?></p>
					<p><?php _e( 'Great news! Your payment has been successfully processed and your booking is now confirmed. Please keep your confirmation code safe — you may need it at check-in.', 'boat-booking-core' ); ?></p>

					<?php if ( ! empty( $reference ) ) : ?>
					<div style="background:#1a365d;color:#fff;text-align:center;padding:24px 20px;margin:20px 0;border-radius:6px;">
						<p style="margin:0 0 6px 0;font-size:12px;letter-spacing:2px;text-transform:uppercase;opacity:0.8;"><?php _e( 'Your Confirmation Code', 'boat-booking-core' ); ?></p>
						<p style="margin:0;font-size:30px;font-weight:bold;letter-spacing:5px;font-family:monospace;"><?php echo esc_html( $reference ); ?></p>
					</div>
					<?php endif; ?>

					<div class="booking-details">
						<h3><?php _e( 'Booking Summary', 'boat-booking-core' ); ?></h3>
						<table>
							<?php if ( ! empty( $reference ) ) : ?>
							<tr>
								<td><?php _e( 'Confirmation Code:', 'boat-booking-core' ); ?></td>
								<td><strong><?php echo esc_html( $reference ); ?></strong></td>
							</tr>
							<?php endif; ?>
							<tr>
								<td><?php _e( 'Booking ID:', 'boat-booking-core' ); ?></td>
								<td>#<?php echo $booking_id; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Boat/Package:', 'boat-booking-core' ); ?></td>
								<td><a href="<?php echo esc_url( $boat_url ); ?>"><?php echo esc_html( $boat_title ); ?></a></td>
							</tr>
							<tr>
								<td><?php _e( 'Start Date:', 'boat-booking-core' ); ?></td>
								<td><?php echo $start_date; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'End Date:', 'boat-booking-core' ); ?></td>
								<td><?php echo $end_date; ?></td>
							</tr>
							<tr>
								<td><?php _e( 'Amount Paid:', 'boat-booking-core' ); ?></td>
								<td><strong>$<?php echo number_format( $amount_paid, 2 ); ?></strong></td>
							</tr>
							<tr>
								<td><?php _e( 'Payment Method:', 'boat-booking-core' ); ?></td>
								<td><?php echo esc_html( ucfirst( $payment_method ) ); ?></td>
							</tr>
							<?php if ( ! empty( $transaction_id ) ) : ?>
							<tr>
								<td><?php _e( 'Transaction ID:', 'boat-booking-core' ); ?></td>
								<td><small><?php echo esc_html( $transaction_id ); ?></small></td>
							</tr>
							<?php endif; ?>
						</table>
					</div>

					<p style="text-align: center;">
						<a href="<?php echo esc_url( $boat_url ); ?>" class="button"><?php _e( 'View Booking Details', 'boat-booking-core' ); ?></a>
					</p>
				</div>

				<div class="footer">
					<p><?php _e( 'If you have any questions, please contact us at:', 'boat-booking-core' ); ?> <?php echo get_option( 'admin_email' ); ?></p>
					<p>&copy; <?php echo date( 'Y' ); ?> <?php echo get_bloginfo( 'name' ); ?></p>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Generic template fallback
	 */
	private static function get_generic_template( $template_name, $data ) {
		// Get currency from settings
		$general_settings = get_option( 'bbc_general_settings', array() );
		$currency = ! empty( $general_settings['currency'] ) ? $general_settings['currency'] : 'USD';
		$currency_symbol = '$'; // Could be expanded to support multiple currencies
		
		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<style>
				body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; padding: 20px; background: #f5f5f5; }
				.container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; }
				h2 { color: #2271b1; }
				table { width: 100%; border-collapse: collapse; margin: 20px 0; }
				td { padding: 10px; border-bottom: 1px solid #eee; }
				td:first-child { font-weight: bold; color: #666; }
			</style>
		</head>
		<body>
			<div class="container">
				<h2><?php echo esc_html( ucfirst( str_replace( '-', ' ', $template_name ) ) ); ?></h2>
				<table>
					<?php foreach ( $data as $key => $value ) : ?>
						<?php if ( is_scalar( $value ) && ! empty( $value ) ) : ?>
							<tr>
								<td><?php echo esc_html( ucfirst( str_replace( '_', ' ', $key ) ) ); ?></td>
								<td><?php echo esc_html( $value ); ?></td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</table>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Format date for display
	 */
	private static function format_date( $date ) {
		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) );
	}
}
