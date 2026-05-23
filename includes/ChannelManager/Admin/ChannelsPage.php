<?php
/**
 * Channel Manager — Connected Channels page.
 *
 * Lists every (boat, channel) pairing with its current status, exposes a
 * "Force Sync" and "Reconcile Calendar" button, and lets an admin manually
 * close an open circuit breaker.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\ChannelRegistry;
use BoatBookingCore\ChannelManager\Reconciliation;
use BoatBookingCore\ChannelManager\Settings;
use BoatBookingCore\ChannelManager\SyncQueue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ChannelsPage {

	public static function render() {
		Menu::page_header(
			__( 'Connected Channels', 'boat-booking-core' ),
			__( 'Every boat that is currently synchronising with an external channel.', 'boat-booking-core' )
		);
		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		if ( ! empty( $_GET['notice'] ) ) {
			$notice = sanitize_key( $_GET['notice'] );
			$map    = array(
				'force_queued'    => array( 'success', __( 'Sync queued — refresh in a moment to see updated status.', 'boat-booking-core' ) ),
				'reconciled'      => array( 'success', __( 'Reconciliation complete.', 'boat-booking-core' ) ),
				'circuit_reset'   => array( 'success', __( 'Circuit breaker reset.', 'boat-booking-core' ) ),
				'error'           => array( 'error',   __( 'Action failed — see the sync log for details.', 'boat-booking-core' ) ),
			);
			if ( isset( $map[ $notice ] ) ) {
				printf( '<div class="bbc-cm-notice bbc-cm-notice--%s">%s</div>', esc_attr( $map[ $notice ][0] ), esc_html( $map[ $notice ][1] ) );
			}
		}

		$rows = self::collect_rows();

		?>
		<div class="bbc-cm-card">
			<table class="bbc-cm-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Boat', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Channel', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'External ID', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Last sync (UTC)', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Failures', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'boat-booking-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="7"><span class="bbc-cm-empty"><?php esc_html_e( 'No boats are connected to a channel yet. Open a boat in the editor to configure Channel Manager.', 'boat-booking-core' ); ?></span></td></tr>
				<?php else : foreach ( $rows as $r ) :
					$status_cls = self::status_class( $r );
					$status_lbl = self::status_label( $r );
					?>
					<tr>
						<td>
							<strong><?php echo esc_html( $r->boat_title ); ?></strong><br>
							<a href="<?php echo esc_url( get_edit_post_link( (int) $r->boat_id ) ); ?>" class="bbc-cm-link"><?php esc_html_e( 'Edit boat', 'boat-booking-core' ); ?></a>
						</td>
						<td><?php echo esc_html( $r->channel_label ); ?></td>
						<td><code><?php echo esc_html( $r->external_boat_id ); ?></code></td>
						<td><span class="bbc-cm-pill bbc-cm-pill--<?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $status_lbl ); ?></span></td>
						<td><?php echo $r->last_sync_at ? esc_html( $r->last_sync_at ) : '—'; ?></td>
						<td><?php echo esc_html( (int) $r->consecutive_failures ); ?></td>
						<td class="bbc-cm-actions">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
								<?php wp_nonce_field( 'bbc_cm_force_sync_' . $r->boat_id . '_' . $r->channel ); ?>
								<input type="hidden" name="action" value="bbc_cm_force_sync">
								<input type="hidden" name="boat_id" value="<?php echo esc_attr( (int) $r->boat_id ); ?>">
								<input type="hidden" name="channel" value="<?php echo esc_attr( $r->channel ); ?>">
								<button class="bbc-cm-btn bbc-cm-btn--small" type="submit"><?php esc_html_e( 'Force sync', 'boat-booking-core' ); ?></button>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
								<?php wp_nonce_field( 'bbc_cm_reconcile_' . $r->boat_id . '_' . $r->channel ); ?>
								<input type="hidden" name="action" value="bbc_cm_reconcile">
								<input type="hidden" name="boat_id" value="<?php echo esc_attr( (int) $r->boat_id ); ?>">
								<input type="hidden" name="channel" value="<?php echo esc_attr( $r->channel ); ?>">
								<button class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--ghost" type="submit"><?php esc_html_e( 'Reconcile', 'boat-booking-core' ); ?></button>
							</form>
							<?php if ( ! empty( $r->circuit_open_until ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
									<?php wp_nonce_field( 'bbc_cm_reset_circuit_' . $r->boat_id . '_' . $r->channel ); ?>
									<input type="hidden" name="action" value="bbc_cm_reset_circuit">
									<input type="hidden" name="boat_id" value="<?php echo esc_attr( (int) $r->boat_id ); ?>">
									<input type="hidden" name="channel" value="<?php echo esc_attr( $r->channel ); ?>">
									<button class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--warn" type="submit"><?php esc_html_e( 'Reset circuit', 'boat-booking-core' ); ?></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
		<?php

		Menu::page_footer();
	}

	/* ---------------------------------------------------------------- */
	/* admin-post handlers                                              */
	/* ---------------------------------------------------------------- */

	public static function handle_force_sync() {
		self::guard( 'bbc_cm_force_sync_' );
		$boat_id = isset( $_POST['boat_id'] ) ? (int) $_POST['boat_id'] : 0;
		$channel = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : '';

		$pending = self::pending_booking_ids_for_boat( $boat_id );
		foreach ( $pending as $booking_id ) {
			SyncQueue::run_now_booking_push( (int) $booking_id, $boat_id, $channel );
		}
		self::redirect_with_notice( 'force_queued' );
	}

	public static function handle_reconcile() {
		self::guard( 'bbc_cm_reconcile_' );
		$boat_id = isset( $_POST['boat_id'] ) ? (int) $_POST['boat_id'] : 0;
		$channel = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : '';
		Reconciliation::pull_one( $channel, $boat_id );
		self::redirect_with_notice( 'reconciled' );
	}

	public static function handle_reset_circuit() {
		self::guard( 'bbc_cm_reset_circuit_' );
		$boat_id = isset( $_POST['boat_id'] ) ? (int) $_POST['boat_id'] : 0;
		$channel = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : '';
		Settings::close_circuit( $boat_id, $channel );
		self::redirect_with_notice( 'circuit_reset' );
	}

	/* ---------------------------------------------------------------- */
	/* helpers                                                          */
	/* ---------------------------------------------------------------- */

	private static function guard( $nonce_prefix ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'boat-booking-core' ) );
		}
		$boat_id = isset( $_POST['boat_id'] ) ? (int) $_POST['boat_id'] : 0;
		$channel = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : '';
		check_admin_referer( $nonce_prefix . $boat_id . '_' . $channel );
		if ( ! \BoatBookingCore\ChannelManager\FeatureGate::is_active() ) {
			wp_die( esc_html__( 'Channel Manager is locked — upgrade to enable.', 'boat-booking-core' ) );
		}
	}

	private static function redirect_with_notice( $key ) {
		$url = add_query_arg( array( 'page' => Menu::SLUG_CHANNELS, 'notice' => $key ), admin_url( 'admin.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	private static function pending_booking_ids_for_boat( $boat_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'bbc_bookings';
		$rows  = $wpdb->get_col( $wpdb->prepare(
			"SELECT id FROM $table WHERE boat_id = %d AND status IN ('confirmed','pending','pending_payment') ORDER BY id DESC LIMIT 100",
			$boat_id
		) );
		return $rows ? array_map( 'intval', $rows ) : array();
	}

	private static function collect_rows() {
		global $wpdb;
		$table = \BoatBookingCore\ChannelManager\Activator::table( \BoatBookingCore\ChannelManager\Activator::TABLE_CHANNEL_SETTINGS );
		$rows  = $wpdb->get_results( "SELECT * FROM $table WHERE sync_enabled = 1 ORDER BY boat_id ASC" );

		$channel_labels = array();
		foreach ( ChannelRegistry::all() as $ch ) {
			$channel_labels[ $ch->slug() ] = $ch->label();
		}

		$out = array();
		foreach ( $rows as $r ) {
			$r->boat_title    = get_the_title( (int) $r->boat_id );
			$r->channel_label = isset( $channel_labels[ $r->channel ] ) ? $channel_labels[ $r->channel ] : $r->channel;
			$out[] = $r;
		}
		return $out;
	}

	private static function status_class( $row ) {
		if ( ! empty( $row->circuit_open_until ) && strtotime( $row->circuit_open_until . ' UTC' ) > time() ) {
			return 'bad';
		}
		if ( (int) $row->consecutive_failures >= 3 ) {
			return 'warn';
		}
		if ( $row->last_sync_status === 'failure' ) {
			return 'warn';
		}
		if ( $row->last_sync_status === 'success' ) {
			return 'good';
		}
		return 'idle';
	}

	private static function status_label( $row ) {
		if ( ! empty( $row->circuit_open_until ) && strtotime( $row->circuit_open_until . ' UTC' ) > time() ) {
			return __( 'Circuit open', 'boat-booking-core' );
		}
		if ( $row->last_sync_status === 'success' ) { return __( 'Healthy', 'boat-booking-core' ); }
		if ( $row->last_sync_status === 'failure' ) { return __( 'Degraded', 'boat-booking-core' ); }
		return __( 'Idle', 'boat-booking-core' );
	}
}
