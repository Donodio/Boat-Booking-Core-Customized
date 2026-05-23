<?php
/**
 * Channel Manager — Dashboard page.
 *
 * Sync-health overview: counts last 24h by channel, traffic-light status per
 * connected boat, recent failures, queued jobs from Action Scheduler.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\Activator;
use BoatBookingCore\ChannelManager\ChannelRegistry;
use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Logger;
use BoatBookingCore\ChannelManager\Settings;
use BoatBookingCore\ChannelManager\SyncQueue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DashboardPage {

	public static function render() {
		Menu::page_header(
			__( 'Channel Manager', 'boat-booking-core' ),
			__( 'Single source of truth across every booking channel and your Captain Hub CRM.', 'boat-booking-core' )
		);

		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		global $wpdb;
		$logs_table = Activator::table( Activator::TABLE_SYNC_LOGS );

		$total_24h    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $logs_table WHERE created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" );
		$failed_24h   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $logs_table WHERE status='failure' AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)" );
		$success_24h  = $total_24h - $failed_24h;
		$success_rate = $total_24h ? round( ( $success_24h / $total_24h ) * 100, 1 ) : 100.0;

		$active_boats = count( Settings::get_active_boats() );
		$channels     = ChannelRegistry::all();

		$queued = 0;
		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$queued = count( as_get_scheduled_actions( array(
				'group'    => SyncQueue::GROUP,
				'status'   => 'pending',
				'per_page' => 100,
			), 'ids' ) );
		}

		?>
		<div class="bbc-cm-grid bbc-cm-grid--stats">
			<div class="bbc-cm-stat">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Sync events (24h)', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-stat__value"><?php echo esc_html( number_format_i18n( $total_24h ) ); ?></span>
			</div>
			<div class="bbc-cm-stat bbc-cm-stat--<?php echo $success_rate >= 99 ? 'good' : ( $success_rate >= 95 ? 'warn' : 'bad' ); ?>">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Success rate', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-stat__value"><?php echo esc_html( $success_rate ); ?>%</span>
			</div>
			<div class="bbc-cm-stat bbc-cm-stat--<?php echo $failed_24h === 0 ? 'good' : ( $failed_24h < 5 ? 'warn' : 'bad' ); ?>">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Failures (24h)', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-stat__value"><?php echo esc_html( number_format_i18n( $failed_24h ) ); ?></span>
			</div>
			<div class="bbc-cm-stat">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Active boats', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-stat__value"><?php echo esc_html( number_format_i18n( $active_boats ) ); ?></span>
			</div>
			<div class="bbc-cm-stat">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Queued jobs', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-stat__value"><?php echo esc_html( number_format_i18n( $queued ) ); ?></span>
			</div>
		</div>

		<div class="bbc-cm-card">
			<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Connected channels', 'boat-booking-core' ); ?></h2>
			<table class="bbc-cm-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Channel', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Connected boats', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Open circuits', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Failures (24h)', 'boat-booking-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $channels as $ch ) :
					$slug             = $ch->slug();
					$connected_count  = count( Settings::get_active_boats( $slug ) );
					$open_circuits    = (int) $wpdb->get_var( $wpdb->prepare(
						"SELECT COUNT(*) FROM " . Activator::table( Activator::TABLE_CHANNEL_SETTINGS ) . "
						 WHERE channel = %s AND circuit_open_until IS NOT NULL AND circuit_open_until > UTC_TIMESTAMP()",
						$slug
					) );
					$channel_failures = (int) $wpdb->get_var( $wpdb->prepare(
						"SELECT COUNT(*) FROM $logs_table WHERE channel = %s AND status='failure' AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)",
						$slug
					) );
					?>
					<tr>
						<td><strong><?php echo esc_html( $ch->label() ); ?></strong></td>
						<td><?php echo esc_html( number_format_i18n( $connected_count ) ); ?></td>
						<td><?php echo $open_circuits > 0 ? '<span class="bbc-cm-pill bbc-cm-pill--bad">' . esc_html( $open_circuits ) . '</span>' : esc_html( '0' ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $channel_failures ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="bbc-cm-card">
			<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Recent failures', 'boat-booking-core' ); ?></h2>
			<?php
			$recent = Logger::query( array(
				'status'   => Logger::STATUS_FAILURE,
				'per_page' => 10,
			) );
			if ( empty( $recent['rows'] ) ) {
				echo '<p class="bbc-cm-empty">' . esc_html__( 'No failures in the recent log window — nice work.', 'boat-booking-core' ) . '</p>';
			} else {
				echo '<table class="bbc-cm-table"><thead><tr>';
				echo '<th>' . esc_html__( 'Time', 'boat-booking-core' ) . '</th>';
				echo '<th>' . esc_html__( 'Channel', 'boat-booking-core' ) . '</th>';
				echo '<th>' . esc_html__( 'Event', 'boat-booking-core' ) . '</th>';
				echo '<th>' . esc_html__( 'Boat', 'boat-booking-core' ) . '</th>';
				echo '<th>' . esc_html__( 'Error', 'boat-booking-core' ) . '</th>';
				echo '</tr></thead><tbody>';
				foreach ( $recent['rows'] as $row ) {
					$boat_title = $row->boat_id ? get_the_title( (int) $row->boat_id ) : '—';
					echo '<tr>';
					echo '<td>' . esc_html( $row->created_at ) . '</td>';
					echo '<td>' . esc_html( $row->channel ) . '</td>';
					echo '<td><code>' . esc_html( $row->event ) . '</code></td>';
					echo '<td>' . esc_html( $boat_title ) . '</td>';
					echo '<td><span class="bbc-cm-error">' . esc_html( mb_strimwidth( (string) $row->error_message, 0, 140, '…' ) ) . '</span></td>';
					echo '</tr>';
				}
				echo '</tbody></table>';
			}
			?>
			<p><a class="bbc-cm-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_LOGS ) ); ?>"><?php esc_html_e( 'View full sync log →', 'boat-booking-core' ); ?></a></p>
		</div>
		<?php

		Menu::page_footer();
	}
}
