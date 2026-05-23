<?php
/**
 * Channel Manager — Freemius feature gate.
 *
 * Centralised premium check. Every Channel Manager entry point (admin pages,
 * webhook routes, queued jobs, AJAX handlers, BoatMetaBox) must call
 * {@see FeatureGate::is_active()} before executing privileged work. The gate
 * fails closed: if Freemius is unavailable or the licence cannot be verified
 * the feature is treated as locked.
 *
 * Plan slug `channel_manager` is recognised in addition to any "pro" or
 * "bundle" plan so the module can ship inside a Pro/Bundle SKU without code
 * changes.
 *
 * @package BoatBookingCore\ChannelManager
 */

namespace BoatBookingCore\ChannelManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FeatureGate {

	/** Plan slugs (lowercased) that grant access to the Channel Manager. */
	const ACCEPTED_PLAN_SLUGS = array( 'channel_manager', 'channel-manager', 'pro', 'professional', 'bundle', 'agency' );

	/**
	 * Authoritative active-licence check.
	 *
	 * @return bool true when the current site has a valid licence on a plan
	 *              that includes the Channel Manager add-on.
	 */
	public static function is_active() {
		// Dev override — useful for local QA without a live licence.
		if ( defined( 'BBC_CM_FORCE_ACTIVE' ) && BBC_CM_FORCE_ACTIVE ) {
			return true;
		}

		if ( ! function_exists( 'bbp_fs' ) ) {
			return false;
		}

		$fs = bbp_fs();
		if ( ! is_object( $fs ) ) {
			return false;
		}

		// `can_use_premium_code` is the catch-all premium gate.
		if ( ! method_exists( $fs, 'can_use_premium_code' ) || ! $fs->can_use_premium_code() ) {
			return false;
		}

		// If a specific plan is required and the SDK can resolve it, enforce.
		if ( method_exists( $fs, 'is_plan' ) ) {
			foreach ( self::ACCEPTED_PLAN_SLUGS as $slug ) {
				if ( $fs->is_plan( $slug, true ) ) {
					return true;
				}
			}
		}

		// Fall back to a generic premium check when plan info isn't available.
		return method_exists( $fs, 'is_premium' ) ? (bool) $fs->is_premium() : false;
	}

	/**
	 * Marketing copy + upgrade URL shown in admin upsell notices.
	 *
	 * @return array{title:string,body:string,cta:string,url:string}
	 */
	public static function upsell_payload() {
		$url = '#';
		if ( function_exists( 'bbp_fs' ) ) {
			$fs = bbp_fs();
			if ( is_object( $fs ) && method_exists( $fs, 'get_upgrade_url' ) ) {
				$url = $fs->get_upgrade_url();
			}
		}

		return array(
			'title' => __( 'Channel Manager is a premium add-on', 'boat-booking-core' ),
			'body'  => __( 'Connect Click&Boat, GetMyBoat, Boatsetter and the Captain Hub CRM to your fleet — eliminate double bookings and let availability flow automatically. Available on Pro and Bundle plans.', 'boat-booking-core' ),
			'cta'   => __( 'Upgrade to unlock', 'boat-booking-core' ),
			'url'   => $url,
		);
	}

	/**
	 * Render the canonical upgrade card. Reuse across every locked surface so
	 * the upsell looks identical everywhere.
	 */
	public static function render_upgrade_card() {
		$p = self::upsell_payload();
		?>
		<div class="bbc-cm-upgrade-card" role="region" aria-label="<?php echo esc_attr( $p['title'] ); ?>">
			<div class="bbc-cm-upgrade-card__inner">
				<span class="bbc-cm-upgrade-card__badge"><?php esc_html_e( 'PRO', 'boat-booking-core' ); ?></span>
				<h2 class="bbc-cm-upgrade-card__title"><?php echo esc_html( $p['title'] ); ?></h2>
				<p class="bbc-cm-upgrade-card__body"><?php echo esc_html( $p['body'] ); ?></p>
				<ul class="bbc-cm-upgrade-card__features">
					<li><?php esc_html_e( 'Click&Boat two-way sync (availability + bookings)', 'boat-booking-core' ); ?></li>
					<li><?php esc_html_e( 'Captain Hub CRM bi-directional integration', 'boat-booking-core' ); ?></li>
					<li><?php esc_html_e( 'Automatic conflict prevention across all channels', 'boat-booking-core' ); ?></li>
					<li><?php esc_html_e( 'Daily reconciliation + circuit-breaker reliability', 'boat-booking-core' ); ?></li>
					<li><?php esc_html_e( 'Full audit log of every API call', 'boat-booking-core' ); ?></li>
				</ul>
				<a class="bbc-cm-upgrade-card__cta" href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['cta'] ); ?></a>
			</div>
		</div>
		<?php
	}
}
