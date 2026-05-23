<?php
/**
 * Channel Manager — Conflict center admin page.
 *
 * Operational list of open sync conflicts (double bookings, stale feeds,
 * timezone ambiguity, duplicates, failed imports) with quick resolve / ignore
 * actions. Reuses the bbc-cm-* alert styling.
 *
 * @package BoatBookingCore\ChannelManager\Sync\Admin
 */

namespace BoatBookingCore\ChannelManager\Sync\Admin;

use BoatBookingCore\ChannelManager\Admin\Menu;
use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Sync\ConflictRepository;
use BoatBookingCore\ChannelManager\Sync\Providers\ProviderRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ConflictsPage {

	const SLUG = 'bbc-channel-manager-conflicts';

	public static function render() {
		Menu::page_header(
			__( 'Conflicts & Sync Issues', 'boat-booking-core' ),
			__( 'Everything that needs a human decision before it becomes a double booking.', 'boat-booking-core' )
		);
		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		if ( ! empty( $_GET['notice'] ) && sanitize_key( $_GET['notice'] ) === 'resolved' ) {
			printf( '<div class="bbc-cm-notice bbc-cm-notice--success">%s</div>', esc_html__( 'Conflict updated.', 'boat-booking-core' ) );
		}

		$counts = ConflictRepository::severity_counts();
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'open';
		$result = ConflictRepository::query( array( 'status' => $status, 'per_page' => 100 ) );

		?>
		<div class="bbc-cm-card">
			<div class="bbc-cm-card__head">
				<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Conflicts', 'boat-booking-core' ); ?></h2>
				<div style="display:flex;gap:8px;align-items:center">
					<span class="bbc-cm-pill bbc-cm-pill--bad"><?php echo (int) $counts['critical']; ?> <?php esc_html_e( 'critical', 'boat-booking-core' ); ?></span>
					<span class="bbc-cm-pill bbc-cm-pill--warn"><?php echo (int) $counts['warning']; ?> <?php esc_html_e( 'warnings', 'boat-booking-core' ); ?></span>
					<span class="bbc-cm-pill bbc-cm-pill--idle"><?php echo (int) $counts['info']; ?> <?php esc_html_e( 'info', 'boat-booking-core' ); ?></span>
				</div>
			</div>

			<?php if ( empty( $result['rows'] ) ) : ?>
				<p class="bbc-cm-empty"><?php esc_html_e( 'No open conflicts — every calendar is in agreement. 🎉', 'boat-booking-core' ); ?></p>
			<?php else : ?>
				<?php foreach ( $result['rows'] as $c ) : self::render_conflict( $c ); endforeach; ?>
			<?php endif; ?>
		</div>
		<?php

		Menu::page_footer();
	}

	private static function render_conflict( $c ) {
		$sev_map = array(
			'critical' => array( 'critical', '!' ),
			'warning'  => array( 'warning', '&#9888;' ),
			'info'     => array( 'info', 'i' ),
		);
		$sev   = isset( $sev_map[ $c->severity ] ) ? $sev_map[ $c->severity ] : $sev_map['warning'];
		$boat  = get_the_title( $c->boat_id ) ?: ( '#' . $c->boat_id );
		$color = ProviderRegistry::platform_color( $c->platform );
		$plabel = ProviderRegistry::platform_label( $c->platform );
		$admin_post = admin_url( 'admin-post.php' );
		?>
		<div class="bbc-cm-conflict bbc-cm-conflict--<?php echo esc_attr( $sev[0] ); ?>">
			<div class="bbc-cm-conflict__sev"><span class="glyph"><?php echo wp_kses_post( $sev[1] ); ?></span></div>
			<div class="bbc-cm-conflict__body">
				<div class="bbc-cm-conflict__title"><?php echo esc_html( self::type_label( $c->type ) ); ?></div>
				<div class="bbc-cm-conflict__desc"><?php echo esc_html( $c->message ); ?></div>
				<div class="bbc-cm-conflict__tags">
					<span class="bbc-cm-tag"><?php echo esc_html( $boat ); ?></span>
					<?php if ( $c->platform ) : ?>
						<span class="bbc-cm-tag"><span class="swatch" style="background:<?php echo esc_attr( $color ); ?>"></span> <?php echo esc_html( $plabel ); ?></span>
					<?php endif; ?>
					<?php if ( $c->start_utc ) : ?>
						<span class="bbc-cm-tag"><?php echo esc_html( gmdate( 'M j, Y', strtotime( $c->start_utc . ' UTC' ) ) ); ?></span>
					<?php endif; ?>
					<span class="bbc-cm-tag"><?php echo esc_html( self::ago( $c->detected_at ) ); ?></span>
				</div>
			</div>
			<div class="bbc-cm-conflict__actions">
				<?php if ( $c->local_booking_id ) : ?>
					<a class="bbc-cm-btn bbc-cm-btn--small bbc-cm-btn--ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=bbc-booking-dashboard' ) ); ?>"><?php esc_html_e( 'View booking', 'boat-booking-core' ); ?></a>
				<?php endif; ?>
				<?php self::action_form( $admin_post, $c->id, 'resolve', __( 'Resolve', 'boat-booking-core' ), 'bbc-cm-btn--small' ); ?>
				<?php self::action_form( $admin_post, $c->id, 'ignore', __( 'Ignore', 'boat-booking-core' ), 'bbc-cm-btn--small bbc-cm-btn--ghost' ); ?>
			</div>
		</div>
		<?php
	}

	private static function action_form( $url, $id, $mode, $label, $cls ) {
		?>
		<form method="post" action="<?php echo esc_url( $url ); ?>" style="margin:0">
			<?php wp_nonce_field( 'bbc_cm_sync_resolve_' . $id ); ?>
			<input type="hidden" name="action" value="bbc_cm_sync_resolve_conflict">
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<input type="hidden" name="mode" value="<?php echo esc_attr( $mode ); ?>">
			<button type="submit" class="bbc-cm-btn <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	public static function handle_resolve() {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'boat-booking-core' ) );
		}
		check_admin_referer( 'bbc_cm_sync_resolve_' . $id );
		if ( ! FeatureGate::is_active() ) {
			wp_die( esc_html__( 'Calendar Sync is locked — upgrade to enable.', 'boat-booking-core' ) );
		}
		$mode   = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : 'resolve';
		$status = $mode === 'ignore' ? ConflictRepository::STATUS_IGNORED : ConflictRepository::STATUS_RESOLVED;
		ConflictRepository::resolve( $id, get_current_user_id(), $status );

		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'notice' => 'resolved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function type_label( $type ) {
		$map = array(
			ConflictRepository::TYPE_OVERLAP   => __( 'Overlapping reservations', 'boat-booking-core' ),
			ConflictRepository::TYPE_DUPLICATE => __( 'Duplicate event', 'boat-booking-core' ),
			ConflictRepository::TYPE_TIMEZONE  => __( 'Timezone ambiguity', 'boat-booking-core' ),
			ConflictRepository::TYPE_STALE     => __( 'Stale feed', 'boat-booking-core' ),
			ConflictRepository::TYPE_IMPORT    => __( 'Import failed', 'boat-booking-core' ),
			ConflictRepository::TYPE_INVALID   => __( 'Invalid feed', 'boat-booking-core' ),
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : ucfirst( str_replace( '_', ' ', $type ) );
	}

	private static function ago( $utc ) {
		$ts = $utc ? strtotime( $utc . ' UTC' ) : 0;
		if ( ! $ts ) {
			return '';
		}
		/* translators: %s: human time diff. */
		return sprintf( __( 'detected %s ago', 'boat-booking-core' ), human_time_diff( $ts, time() ) );
	}
}
