<?php
/**
 * Channel Manager — Calendar Sync admin page.
 *
 * Connection cards + ICS feed management (import URLs and tokenised export
 * feeds). Renders inside the shared Channel Manager shell and reuses the
 * existing bbc-cm-* design system; the only additions are the connection-card
 * and toggle styles in channel-manager.css.
 *
 * All mutations go through admin-post handlers with nonce + capability +
 * licence checks.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Admin
 */

namespace BoatBookingCore\ChannelManager\Sync\Admin;

use BoatBookingCore\ChannelManager\Admin\Menu;
use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Sync\ConnectionRepository;
use BoatBookingCore\ChannelManager\Sync\Dto\Connection;
use BoatBookingCore\ChannelManager\Sync\ExportService;
use BoatBookingCore\ChannelManager\Sync\ImportService;
use BoatBookingCore\ChannelManager\Sync\ImportedEventRepository;
use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;
use BoatBookingCore\ChannelManager\Sync\RemoteFetcher;
use BoatBookingCore\ChannelManager\Sync\Scheduler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FeedsPage {

	const SLUG = 'bbc-channel-manager-sync';

	/* ============================================================ */
	/* Render                                                        */
	/* ============================================================ */

	public static function render() {
		Menu::page_header(
			__( 'Calendar Synchronization', 'boat-booking-core' ),
			__( 'Connect external calendars over iCal/ICS to keep availability in sync and prevent double bookings.', 'boat-booking-core' )
		);
		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		self::render_notice();

		$connections = ConnectionRepository::all();
		$stats       = ConnectionRepository::stats();
		$editing     = isset( $_GET['edit'] ) ? ConnectionRepository::find( (int) $_GET['edit'] ) : null;

		// Operations bar.
		?>
		<div class="bbc-cm-opsbar">
			<div class="bbc-cm-opsbar__meta">
				<span class="bbc-cm-stat__label"><?php esc_html_e( 'Connections', 'boat-booking-core' ); ?></span>
				<span class="bbc-cm-opsbar__val"><?php echo (int) $stats['active']; ?> <?php esc_html_e( 'active', 'boat-booking-core' ); ?> · <?php echo (int) $stats['import']; ?> <?php esc_html_e( 'import', 'boat-booking-core' ); ?> · <?php echo (int) $stats['export']; ?> <?php esc_html_e( 'export', 'boat-booking-core' ); ?></span>
			</div>
			<div class="bbc-cm-opsbar__cta" style="margin-left:auto;display:flex;gap:8px">
				<a class="bbc-cm-btn bbc-cm-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_LOGS ) ); ?>"><?php esc_html_e( 'View logs', 'boat-booking-core' ); ?></a>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
					<?php wp_nonce_field( 'bbc_cm_sync_all' ); ?>
					<input type="hidden" name="action" value="bbc_cm_sync_all">
					<button type="submit" class="bbc-cm-btn">&#x21bb; <?php esc_html_e( 'Sync all now', 'boat-booking-core' ); ?></button>
				</form>
			</div>
		</div>
		<?php

		self::render_test_result();
		self::render_form( $editing );
		self::render_cards( $connections );
		self::render_inline_script();

		Menu::page_footer();
	}

	/** Tiny progressive-enhancement script: copy-to-clipboard on feed URLs. */
	private static function render_inline_script() {
		?>
		<script>
		( function () {
			document.querySelectorAll( '.bbc-cm-copy' ).forEach( function ( btn ) {
				btn.addEventListener( 'click', function () {
					var text = btn.getAttribute( 'data-clip' ) || '';
					var done = function () {
						var old = btn.textContent;
						btn.textContent = '<?php echo esc_js( __( 'Copied', 'boat-booking-core' ) ); ?> ✓';
						setTimeout( function () { btn.textContent = old; }, 1500 );
					};
					if ( navigator.clipboard && navigator.clipboard.writeText ) {
						navigator.clipboard.writeText( text ).then( done, done );
					} else {
						done();
					}
				} );
			} );
		} )();
		</script>
		<?php
	}

	private static function render_cards( array $connections ) {
		echo '<h2 class="bbc-cm-card__title" style="margin-top:26px">' . esc_html__( 'Your connections', 'boat-booking-core' ) . '</h2>';

		if ( empty( $connections ) ) {
			echo '<div class="bbc-cm-card"><p class="bbc-cm-empty">' . esc_html__( 'No calendar connections yet. Add an import feed or publish an export feed above.', 'boat-booking-core' ) . '</p></div>';
			return;
		}

		echo '<div class="bbc-cm-conn-grid">';
		foreach ( $connections as $conn ) {
			self::render_card( $conn );
		}
		echo '</div>';
	}

	private static function render_card( Connection $conn ) {
		$meta       = ProviderRegistry::platform( $conn->platform );
		$color      = $meta ? $meta['color'] : '#8a97b1';
		$label      = ProviderRegistry::platform_label( $conn->platform );
		$boat_title = get_the_title( $conn->boat_id ) ?: ( '#' . $conn->boat_id );

		list( $state_cls, $state_lbl, $status_cls ) = self::status_of( $conn );

		$admin_post = admin_url( 'admin-post.php' );
		?>
		<article class="bbc-cm-conn bbc-cm-conn--<?php echo esc_attr( $state_cls ); ?>">
			<div class="bbc-cm-conn__top">
				<div class="bbc-cm-conn__icon" style="background:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( strtoupper( substr( $label, 0, 2 ) ) ); ?></div>
				<div>
					<div class="bbc-cm-conn__name"><?php echo esc_html( $label ); ?></div>
					<div class="bbc-cm-conn__sub"><?php echo esc_html( $boat_title ); ?></div>
				</div>
				<div class="bbc-cm-conn__state">
					<span class="bbc-cm-status bbc-cm-status--<?php echo esc_attr( $status_cls ); ?>"><span class="bbc-cm-status__dot"></span> <?php echo esc_html( $state_lbl ); ?></span>
				</div>
			</div>

			<div class="bbc-cm-conn__rows">
				<div class="bbc-cm-conn__row"><span class="k"><?php esc_html_e( 'Last sync', 'boat-booking-core' ); ?></span><span class="v"><?php echo esc_html( self::ago( $conn->last_success_at ) ); ?></span></div>
				<?php if ( $conn->is_import() ) : ?>
				<div class="bbc-cm-conn__row"><span class="k"><?php esc_html_e( 'Frequency', 'boat-booking-core' ); ?></span><span class="v"><?php echo esc_html( self::frequency_label( $conn->frequency ) ); ?></span></div>
				<?php endif; ?>
				<div class="bbc-cm-conn__row"><span class="k"><?php esc_html_e( 'Direction', 'boat-booking-core' ); ?></span><span class="v bbc-cm-io">
					<span class="<?php echo $conn->is_import() ? 'on' : ''; ?>">&#x21a7; <?php esc_html_e( 'Import', 'boat-booking-core' ); ?></span>
					<span class="<?php echo $conn->is_export() ? 'on' : ''; ?>">&#x21a5; <?php esc_html_e( 'Export', 'boat-booking-core' ); ?></span>
				</span></div>
				<?php if ( $conn->is_import() && $conn->events_imported ) : ?>
				<div class="bbc-cm-conn__row"><span class="k"><?php esc_html_e( 'Events', 'boat-booking-core' ); ?></span><span class="v"><?php echo (int) $conn->events_imported; ?></span></div>
				<?php endif; ?>
				<?php if ( $conn->last_status === 'failure' && $conn->last_error ) : ?>
				<div class="bbc-cm-conn__row"><span class="k" style="color:var(--cm-bad)"><?php esc_html_e( 'Error', 'boat-booking-core' ); ?></span><span class="v" style="font-weight:400"><?php echo esc_html( wp_trim_words( $conn->last_error, 10 ) ); ?></span></div>
				<?php endif; ?>
			</div>

			<?php if ( $conn->is_export() && $conn->export_token ) :
				$feed_url = ExportService::feed_url( $conn ); ?>
				<div class="bbc-cm-copyfield" style="margin-top:12px">
					<code><?php echo esc_html( $feed_url ); ?></code>
					<button type="button" class="bbc-cm-copy" data-clip="<?php echo esc_attr( $feed_url ); ?>"><?php esc_html_e( 'Copy', 'boat-booking-core' ); ?></button>
				</div>
			<?php endif; ?>

			<div class="bbc-cm-conn__foot">
				<?php if ( $conn->is_import() ) : ?>
					<?php self::mini_form( $admin_post, 'bbc_cm_sync_now', $conn->id, __( 'Sync now', 'boat-booking-core' ), 'bbc-cm-btn--small' ); ?>
					<?php self::mini_form( $admin_post, 'bbc_cm_sync_test', $conn->id, __( 'Test', 'boat-booking-core' ), 'bbc-cm-btn--small bbc-cm-btn--ghost' ); ?>
				<?php endif; ?>
				<?php if ( $conn->is_export() ) : ?>
					<?php self::mini_form( $admin_post, 'bbc_cm_sync_rotate_token', $conn->id, __( 'Rotate token', 'boat-booking-core' ), 'bbc-cm-btn--small bbc-cm-btn--ghost' ); ?>
				<?php endif; ?>
				<a class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&edit=' . $conn->id ) ); ?>"><?php esc_html_e( 'Edit', 'boat-booking-core' ); ?></a>
				<span style="flex:1"></span>
				<form method="post" action="<?php echo esc_url( $admin_post ); ?>" style="margin:0" onsubmit="return confirm('<?php echo esc_js( __( 'Disconnect this feed and remove its imported blocks?', 'boat-booking-core' ) ); ?>');">
					<?php wp_nonce_field( 'bbc_cm_sync_delete_' . $conn->id ); ?>
					<input type="hidden" name="action" value="bbc_cm_sync_delete_connection">
					<input type="hidden" name="id" value="<?php echo (int) $conn->id; ?>">
					<button type="submit" class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--danger"><?php esc_html_e( 'Disconnect', 'boat-booking-core' ); ?></button>
				</form>
			</div>
		</article>
		<?php
	}

	private static function mini_form( $action_url, $action, $id, $label, $btn_class ) {
		?>
		<form method="post" action="<?php echo esc_url( $action_url ); ?>" style="margin:0">
			<?php wp_nonce_field( $action . '_' . $id ); ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<button type="submit" class="bbc-cm-btn <?php echo esc_attr( $btn_class ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	private static function render_form( $editing ) {
		$is_edit = $editing instanceof Connection;
		?>
		<div class="bbc-cm-card">
			<h2 class="bbc-cm-card__title"><?php echo $is_edit ? esc_html__( 'Edit connection', 'boat-booking-core' ) : esc_html__( 'Add a calendar connection', 'boat-booking-core' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'bbc_cm_sync_save_connection' ); ?>
				<input type="hidden" name="action" value="bbc_cm_sync_save_connection">
				<?php if ( $is_edit ) : ?><input type="hidden" name="id" value="<?php echo (int) $editing->id; ?>"><?php endif; ?>

				<div class="bbc-cm-form-grid">
					<label><?php esc_html_e( 'Boat', 'boat-booking-core' ); ?>
						<select name="boat_id" required>
							<?php foreach ( self::boats() as $id => $title ) : ?>
								<option value="<?php echo (int) $id; ?>" <?php selected( $is_edit ? $editing->boat_id : 0, $id ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Platform', 'boat-booking-core' ); ?>
						<select name="platform">
							<?php foreach ( ProviderRegistry::platforms() as $slug => $meta ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $is_edit ? $editing->platform : 'ical', $slug ); ?>><?php echo esc_html( $meta['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Direction', 'boat-booking-core' ); ?>
						<select name="direction">
							<option value="import" <?php selected( $is_edit ? $editing->direction : 'import', 'import' ); ?>><?php esc_html_e( 'Import (pull their calendar)', 'boat-booking-core' ); ?></option>
							<option value="export" <?php selected( $is_edit ? $editing->direction : '', 'export' ); ?>><?php esc_html_e( 'Export (publish our calendar)', 'boat-booking-core' ); ?></option>
							<option value="both" <?php selected( $is_edit ? $editing->direction : '', 'both' ); ?>><?php esc_html_e( 'Both', 'boat-booking-core' ); ?></option>
						</select>
					</label>
					<label><?php esc_html_e( 'Sync frequency', 'boat-booking-core' ); ?>
						<select name="frequency">
							<?php foreach ( self::frequencies() as $key => $lbl ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $is_edit ? $editing->frequency : 'hourly', $key ); ?>><?php echo esc_html( $lbl ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="bbc-cm-form-grid__full"><?php esc_html_e( 'Import feed URL (ICS)', 'boat-booking-core' ); ?>
						<input type="url" name="import_url" placeholder="https://www.airbnb.com/calendar/ical/12345.ics?s=…" value="<?php echo $is_edit ? esc_attr( $editing->import_url ) : ''; ?>">
						<small><?php esc_html_e( 'Required for import / both. Leave blank for an export-only feed. webcal:// links are accepted.', 'boat-booking-core' ); ?></small>
					</label>
					<label class="bbc-cm-toggle" style="align-self:end">
						<input type="checkbox" name="auto_block" value="1" <?php checked( $is_edit ? $editing->auto_block : true ); ?>>
						<span class="bbc-cm-toggle__track"></span>
						<?php esc_html_e( 'Auto-block local availability from imported events', 'boat-booking-core' ); ?>
					</label>
				</div>

				<p style="margin-top:16px;display:flex;gap:8px">
					<button type="submit" class="bbc-cm-btn"><?php echo $is_edit ? esc_html__( 'Save connection', 'boat-booking-core' ) : esc_html__( 'Add connection', 'boat-booking-core' ); ?></button>
					<?php if ( $is_edit ) : ?>
						<a class="bbc-cm-btn bbc-cm-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ); ?>"><?php esc_html_e( 'Cancel', 'boat-booking-core' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>
		<?php
	}

	/* ============================================================ */
	/* Handlers                                                      */
	/* ============================================================ */

	public static function handle_save() {
		self::guard( 'bbc_cm_sync_save_connection' );

		$direction = isset( $_POST['direction'] ) ? sanitize_key( $_POST['direction'] ) : 'import';
		$import_url = isset( $_POST['import_url'] ) ? trim( wp_unslash( $_POST['import_url'] ) ) : '';

		// Validate URL early for import connections.
		if ( in_array( $direction, array( 'import', 'both' ), true ) ) {
			if ( $import_url === '' ) {
				self::redirect( 'error_url' );
			}
			$normalized = ( new RemoteFetcher() )->normalize_url( $import_url );
			if ( is_wp_error( $normalized ) ) {
				self::redirect( 'error_url' );
			}
			$import_url = $normalized;
		} else {
			$import_url = '';
		}

		$id = ConnectionRepository::save( array(
			'id'         => isset( $_POST['id'] ) ? (int) $_POST['id'] : 0,
			'boat_id'    => isset( $_POST['boat_id'] ) ? (int) $_POST['boat_id'] : 0,
			'platform'   => isset( $_POST['platform'] ) ? sanitize_key( $_POST['platform'] ) : 'ical',
			'direction'  => $direction,
			'import_url' => $import_url,
			'frequency'  => isset( $_POST['frequency'] ) ? sanitize_key( $_POST['frequency'] ) : 'hourly',
			'auto_block' => ! empty( $_POST['auto_block'] ),
			'status'     => 'active',
		) );

		self::redirect( $id ? 'saved' : 'error' );
	}

	public static function handle_delete() {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		self::guard( 'bbc_cm_sync_delete_' . $id );
		ImportedEventRepository::delete_for_connection( $id );
		ConnectionRepository::delete( $id );
		self::redirect( 'deleted' );
	}

	public static function handle_sync_now() {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		self::guard( 'bbc_cm_sync_now_' . $id );
		$result = ImportService::run( $id );
		if ( is_wp_error( $result ) ) {
			self::redirect( 'sync_error', array( 'msg' => $result->get_error_message() ) );
		}
		self::redirect( 'synced', array(
			'new'     => (int) $result['imported'],
			'updated' => (int) $result['updated'],
			'removed' => (int) $result['removed'],
		) );
	}

	public static function handle_sync_all() {
		self::guard( 'bbc_cm_sync_all' );
		// Enqueue every active import connection, then process a batch now.
		foreach ( ConnectionRepository::all( array( 'status' => 'active' ) ) as $conn ) {
			if ( $conn->is_import() ) {
				\BoatBookingCore\ChannelManager\Sync\JobRepository::enqueue( $conn->id, $conn->boat_id, 'import' );
			}
		}
		$done = Scheduler::drain( 25 );
		self::redirect( 'sync_all', array( 'done' => (int) $done ) );
	}

	public static function handle_test() {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		self::guard( 'bbc_cm_sync_test_' . $id );

		$conn     = ConnectionRepository::find( $id );
		$provider = $conn ? ProviderRegistry::provider_for_platform( $conn->platform ) : null;

		if ( ! $conn || ! $provider ) {
			set_transient( self::test_key(), array( 'ok' => false, 'message' => __( 'Connection not found.', 'boat-booking-core' ) ), 60 );
			self::redirect( 'tested' );
		}

		$result = $provider->test( $conn );
		if ( is_wp_error( $result ) ) {
			set_transient( self::test_key(), array( 'ok' => false, 'message' => $result->get_error_message() ), 60 );
		} else {
			set_transient( self::test_key(), array( 'ok' => true, 'message' => $result['message'], 'sample' => $result['sample'] ), 60 );
		}
		self::redirect( 'tested' );
	}

	public static function handle_rotate_token() {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		self::guard( 'bbc_cm_sync_rotate_token_' . $id );
		ConnectionRepository::rotate_token( $id );
		self::redirect( 'rotated' );
	}

	/* ============================================================ */
	/* Helpers                                                       */
	/* ============================================================ */

	private static function guard( $nonce_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'boat-booking-core' ) );
		}
		check_admin_referer( $nonce_action );
		if ( ! FeatureGate::is_active() ) {
			wp_die( esc_html__( 'Calendar Sync is locked — upgrade to enable.', 'boat-booking-core' ) );
		}
	}

	private static function redirect( $notice, array $extra = array() ) {
		$args = array_merge( array( 'page' => self::SLUG, 'notice' => $notice ), $extra );
		wp_safe_redirect( add_query_arg( array_map( 'rawurlencode', $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function render_notice() {
		if ( empty( $_GET['notice'] ) ) {
			return;
		}
		$notice = sanitize_key( $_GET['notice'] );
		$map = array(
			'saved'      => array( 'success', __( 'Connection saved.', 'boat-booking-core' ) ),
			'deleted'    => array( 'success', __( 'Connection disconnected.', 'boat-booking-core' ) ),
			'rotated'    => array( 'success', __( 'Export token rotated — the old feed URL is now revoked.', 'boat-booking-core' ) ),
			'error'      => array( 'error', __( 'Could not save the connection.', 'boat-booking-core' ) ),
			'error_url'  => array( 'error', __( 'Enter a valid http(s) ICS feed URL for an import connection.', 'boat-booking-core' ) ),
			'sync_error' => array( 'error', isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : __( 'Sync failed.', 'boat-booking-core' ) ),
		);
		if ( $notice === 'synced' ) {
			$msg = sprintf(
				/* translators: 1: new, 2: updated, 3: removed counts. */
				__( 'Sync complete — %1$d new, %2$d updated, %3$d removed.', 'boat-booking-core' ),
				(int) ( $_GET['new'] ?? 0 ), (int) ( $_GET['updated'] ?? 0 ), (int) ( $_GET['removed'] ?? 0 )
			);
			printf( '<div class="bbc-cm-notice bbc-cm-notice--success">%s</div>', esc_html( $msg ) );
			return;
		}
		if ( $notice === 'sync_all' ) {
			printf( '<div class="bbc-cm-notice bbc-cm-notice--success">%s</div>', esc_html( sprintf(
				/* translators: %d: jobs processed. */
				__( 'Queued all feeds — %d processed this pass; the rest run shortly in the background.', 'boat-booking-core' ),
				(int) ( $_GET['done'] ?? 0 )
			) ) );
			return;
		}
		if ( $notice === 'tested' ) {
			return; // rendered separately with sample data
		}
		if ( isset( $map[ $notice ] ) ) {
			printf( '<div class="bbc-cm-notice bbc-cm-notice--%s">%s</div>', esc_attr( $map[ $notice ][0] ), esc_html( $map[ $notice ][1] ) );
		}
	}

	private static function render_test_result() {
		if ( empty( $_GET['notice'] ) || sanitize_key( $_GET['notice'] ) !== 'tested' ) {
			return;
		}
		$res = get_transient( self::test_key() );
		delete_transient( self::test_key() );
		if ( ! is_array( $res ) ) {
			return;
		}
		$cls = ! empty( $res['ok'] ) ? 'success' : 'error';
		printf( '<div class="bbc-cm-notice bbc-cm-notice--%s">%s</div>', esc_attr( $cls ), esc_html( $res['message'] ) );
		if ( ! empty( $res['sample'] ) ) {
			echo '<div class="bbc-cm-card"><h2 class="bbc-cm-card__title">' . esc_html__( 'Sample events', 'boat-booking-core' ) . '</h2><table class="bbc-cm-table"><thead><tr><th>' . esc_html__( 'Summary', 'boat-booking-core' ) . '</th><th>' . esc_html__( 'Start', 'boat-booking-core' ) . '</th><th>' . esc_html__( 'End', 'boat-booking-core' ) . '</th></tr></thead><tbody>';
			foreach ( $res['sample'] as $s ) {
				printf( '<tr><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $s['summary'] ), esc_html( $s['start'] ), esc_html( $s['end'] ) );
			}
			echo '</tbody></table></div>';
		}
	}

	private static function test_key() {
		return 'bbc_cm_test_' . get_current_user_id();
	}

	/** Status triple: [card modifier, label, status-dot class]. */
	private static function status_of( Connection $conn ) {
		if ( $conn->status === 'paused' ) {
			return array( 'disconnected', __( 'Paused', 'boat-booking-core' ), 'idle' );
		}
		if ( $conn->last_status === 'failure' ) {
			return array( 'failed', __( 'Failed', 'boat-booking-core' ), 'bad' );
		}
		if ( $conn->last_status === 'stale' ) {
			return array( 'warning', __( 'Stale', 'boat-booking-core' ), 'warn' );
		}
		if ( $conn->last_status === 'success' ) {
			return array( 'connected', __( 'Connected', 'boat-booking-core' ), 'good' );
		}
		return array( 'disconnected', __( 'Pending first sync', 'boat-booking-core' ), 'idle' );
	}

	private static function ago( $utc ) {
		if ( ! $utc ) {
			return '—';
		}
		$ts = strtotime( $utc . ' UTC' );
		if ( ! $ts ) {
			return '—';
		}
		/* translators: %s: human time diff. */
		return sprintf( __( '%s ago', 'boat-booking-core' ), human_time_diff( $ts, time() ) );
	}

	private static function frequency_label( $key ) {
		$f = self::frequencies();
		return isset( $f[ $key ] ) ? $f[ $key ] : $key;
	}

	private static function frequencies() {
		return array(
			'quarter_hourly' => __( 'Every 15 minutes', 'boat-booking-core' ),
			'half_hourly'    => __( 'Every 30 minutes', 'boat-booking-core' ),
			'hourly'         => __( 'Every hour', 'boat-booking-core' ),
			'six_hourly'     => __( 'Every 6 hours', 'boat-booking-core' ),
			'daily'          => __( 'Daily', 'boat-booking-core' ),
		);
	}

	private static function boats() {
		$posts = get_posts( array(
			'post_type'      => 'boat',
			'posts_per_page' => 200,
			'post_status'    => 'publish',
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		$out = array();
		foreach ( $posts as $p ) {
			$out[ $p->ID ] = $p->post_title !== '' ? $p->post_title : ( '#' . $p->ID );
		}
		return $out;
	}
}
