<?php
/**
 * Channel Manager — Sync Logs page.
 *
 * Paginated, filterable view of `ocean_charter_sync_logs`. Each row opens an
 * inline drawer with the full request + response JSON so support can replay
 * a failure end-to-end.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\ChannelRegistry;
use BoatBookingCore\ChannelManager\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LogsPage {

	public static function render() {
		Menu::page_header(
			__( 'Sync Logs', 'boat-booking-core' ),
			__( 'Every API call and webhook — last 90 days.', 'boat-booking-core' )
		);
		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		$args = array(
			'channel'  => isset( $_GET['channel'] ) ? sanitize_key( $_GET['channel'] ) : '',
			'status'   => isset( $_GET['status'] )  ? sanitize_key( $_GET['status'] )  : '',
			'event'    => isset( $_GET['event'] )   ? sanitize_text_field( $_GET['event'] ) : '',
			'search'   => isset( $_GET['s'] )       ? sanitize_text_field( $_GET['s'] )    : '',
			'paged'    => isset( $_GET['paged'] )   ? max( 1, (int) $_GET['paged'] )       : 1,
			'per_page' => 25,
		);

		$result   = Logger::query( $args );
		$total    = (int) $result['total'];
		$rows     = $result['rows'];
		$max_page = max( 1, (int) ceil( $total / $args['per_page'] ) );

		?>
		<form class="bbc-cm-card bbc-cm-filters" method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( Menu::SLUG_LOGS ); ?>">
			<label><?php esc_html_e( 'Channel', 'boat-booking-core' ); ?>
				<select name="channel">
					<option value=""><?php esc_html_e( 'All channels', 'boat-booking-core' ); ?></option>
					<?php foreach ( ChannelRegistry::all() as $ch ) : ?>
						<option value="<?php echo esc_attr( $ch->slug() ); ?>" <?php selected( $args['channel'], $ch->slug() ); ?>><?php echo esc_html( $ch->label() ); ?></option>
					<?php endforeach; ?>
					<option value="captain_hub" <?php selected( $args['channel'], 'captain_hub' ); ?>>Captain Hub CRM</option>
				</select>
			</label>
			<label><?php esc_html_e( 'Status', 'boat-booking-core' ); ?>
				<select name="status">
					<option value="">—</option>
					<option value="success" <?php selected( $args['status'], 'success' ); ?>><?php esc_html_e( 'Success', 'boat-booking-core' ); ?></option>
					<option value="failure" <?php selected( $args['status'], 'failure' ); ?>><?php esc_html_e( 'Failure', 'boat-booking-core' ); ?></option>
					<option value="retry"   <?php selected( $args['status'], 'retry' ); ?>><?php esc_html_e( 'Retry', 'boat-booking-core' ); ?></option>
					<option value="pending" <?php selected( $args['status'], 'pending' ); ?>><?php esc_html_e( 'Pending', 'boat-booking-core' ); ?></option>
				</select>
			</label>
			<label><?php esc_html_e( 'Event', 'boat-booking-core' ); ?>
				<input type="text" name="event" value="<?php echo esc_attr( $args['event'] ); ?>" placeholder="e.g. block.push">
			</label>
			<label><?php esc_html_e( 'Search', 'boat-booking-core' ); ?>
				<input type="search" name="s" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Error text, external id…', 'boat-booking-core' ); ?>">
			</label>
			<button class="bbc-cm-btn bbc-cm-btn--small" type="submit"><?php esc_html_e( 'Filter', 'boat-booking-core' ); ?></button>
			<a class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_LOGS ) ); ?>"><?php esc_html_e( 'Reset', 'boat-booking-core' ); ?></a>
		</form>

		<div class="bbc-cm-card">
			<table class="bbc-cm-table bbc-cm-table--logs">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When (UTC)', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Channel', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Direction', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Event', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Boat', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'HTTP', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Attempt', 'boat-booking-core' ); ?></th>
						<th><?php esc_html_e( 'Duration', 'boat-booking-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="9" class="bbc-cm-empty"><?php esc_html_e( 'No log entries match these filters.', 'boat-booking-core' ); ?></td></tr>
				<?php else : foreach ( $rows as $row ) : ?>
					<tr class="bbc-cm-log-row bbc-cm-log-row--<?php echo esc_attr( $row->status ); ?>">
						<td><?php echo esc_html( $row->created_at ); ?></td>
						<td><?php echo esc_html( $row->channel ); ?></td>
						<td><?php echo esc_html( $row->direction ); ?></td>
						<td><code><?php echo esc_html( $row->event ); ?></code></td>
						<td><?php echo $row->boat_id ? esc_html( get_the_title( (int) $row->boat_id ) ) : '—'; ?></td>
						<td><span class="bbc-cm-pill bbc-cm-pill--<?php echo esc_attr( self::status_class( $row->status ) ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
						<td><?php echo (int) $row->http_code ?: '—'; ?></td>
						<td><?php echo esc_html( $row->attempt ); ?></td>
						<td><?php echo esc_html( $row->duration_ms ); ?> ms</td>
					</tr>
					<?php if ( $row->error_message || $row->request_payload || $row->response_payload ) : ?>
						<tr class="bbc-cm-log-detail">
							<td colspan="9">
								<?php if ( $row->error_message ) : ?>
									<p class="bbc-cm-error"><strong><?php esc_html_e( 'Error:', 'boat-booking-core' ); ?></strong> <?php echo esc_html( $row->error_message ); ?></p>
								<?php endif; ?>
								<details>
									<summary><?php esc_html_e( 'Request payload', 'boat-booking-core' ); ?></summary>
									<pre class="bbc-cm-pre"><?php echo esc_html( self::pretty( $row->request_payload ) ); ?></pre>
								</details>
								<details>
									<summary><?php esc_html_e( 'Response payload', 'boat-booking-core' ); ?></summary>
									<pre class="bbc-cm-pre"><?php echo esc_html( self::pretty( $row->response_payload ) ); ?></pre>
								</details>
							</td>
						</tr>
					<?php endif; ?>
				<?php endforeach; endif; ?>
				</tbody>
			</table>

			<?php if ( $max_page > 1 ) : ?>
				<nav class="bbc-cm-pager">
					<?php
					$base = add_query_arg( array_merge( $args, array( 'page' => Menu::SLUG_LOGS ) ), admin_url( 'admin.php' ) );
					for ( $i = max( 1, $args['paged'] - 3 ); $i <= min( $max_page, $args['paged'] + 3 ); $i++ ) {
						$url = add_query_arg( 'paged', $i, $base );
						$cls = $i === $args['paged'] ? ' is-active' : '';
						printf( '<a class="bbc-cm-pager__btn%s" href="%s">%d</a>', esc_attr( $cls ), esc_url( $url ), $i );
					}
					?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
		Menu::page_footer();
	}

	private static function status_class( $status ) {
		switch ( $status ) {
			case 'success': return 'good';
			case 'failure': return 'bad';
			case 'retry':   return 'warn';
			default:        return 'idle';
		}
	}

	private static function pretty( $payload ) {
		if ( $payload === null || $payload === '' ) {
			return '';
		}
		$decoded = json_decode( $payload, true );
		if ( $decoded === null ) {
			return (string) $payload;
		}
		return wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
