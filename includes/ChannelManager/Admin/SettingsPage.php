<?php
/**
 * Channel Manager — Settings page.
 *
 * Stores all *global* Channel Manager configuration (channel-wide API keys,
 * Captain Hub endpoint + shared secret, circuit-breaker tuning, retention).
 * Per-boat settings live in `BoatMetaBox`.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\Encryption;
use BoatBookingCore\ChannelManager\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SettingsPage {

	public static function render() {
		Menu::page_header(
			__( 'Settings', 'boat-booking-core' ),
			__( 'Global Channel Manager configuration. Per-boat overrides live on each boat editor.', 'boat-booking-core' )
		);
		if ( ! Menu::guard_or_upsell() ) {
			return;
		}

		if ( ! empty( $_GET['settings-updated'] ) ) {
			echo '<div class="bbc-cm-notice bbc-cm-notice--success">' . esc_html__( 'Settings saved.', 'boat-booking-core' ) . '</div>';
		}

		$opts = Settings::get_all_global();
		$webhook_cnb = rest_url( 'bbc-cm/v1/clickandboat/webhook' );
		$webhook_hub = rest_url( 'bbc-cm/v1/captainhub/webhook' );

		?>
		<form class="bbc-cm-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bbc_cm_save_settings">
			<?php wp_nonce_field( 'bbc_cm_save_settings' ); ?>

			<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Click&Boat', 'boat-booking-core' ); ?></h2>

			<div class="bbc-cm-form-grid">
				<label>
					<?php esc_html_e( 'Environment', 'boat-booking-core' ); ?>
					<select name="clickandboat_sandbox">
						<option value="0" <?php selected( (int) self::val( $opts, 'clickandboat_sandbox', 0 ), 0 ); ?>><?php esc_html_e( 'Live (production)', 'boat-booking-core' ); ?></option>
						<option value="1" <?php selected( (int) self::val( $opts, 'clickandboat_sandbox', 0 ), 1 ); ?>><?php esc_html_e( 'Sandbox', 'boat-booking-core' ); ?></option>
					</select>
				</label>
				<label>
					<?php esc_html_e( 'Default API key', 'boat-booking-core' ); ?>
					<input type="password" name="clickandboat_api_key" autocomplete="new-password" value="<?php echo esc_attr( Encryption::mask( self::val( $opts, 'clickandboat_api_key', '' ) ) ); ?>">
					<small><?php esc_html_e( 'Used when a boat has no dedicated key. Leave the masked dots unchanged to keep the existing key.', 'boat-booking-core' ); ?></small>
				</label>
				<label>
					<?php esc_html_e( 'Webhook signing secret', 'boat-booking-core' ); ?>
					<input type="text" name="clickandboat_webhook_secret" value="<?php echo esc_attr( self::val( $opts, 'clickandboat_webhook_secret', '' ) ); ?>">
					<small><?php esc_html_e( 'Shared HMAC-SHA256 secret configured on the Click&Boat partner portal.', 'boat-booking-core' ); ?></small>
				</label>
				<label>
					<?php esc_html_e( 'Request timeout (seconds)', 'boat-booking-core' ); ?>
					<input type="number" min="5" max="60" name="clickandboat_timeout" value="<?php echo esc_attr( (int) self::val( $opts, 'clickandboat_timeout', 15 ) ); ?>">
				</label>
				<label class="bbc-cm-form-grid__full">
					<?php esc_html_e( 'Webhook URL (give this to Click&Boat)', 'boat-booking-core' ); ?>
					<input type="text" readonly value="<?php echo esc_attr( $webhook_cnb ); ?>" onfocus="this.select()">
				</label>
			</div>

			<hr>

			<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Captain Hub CRM', 'boat-booking-core' ); ?></h2>
			<div class="bbc-cm-form-grid">
				<label>
					<?php esc_html_e( 'Enable Captain Hub sync', 'boat-booking-core' ); ?>
					<select name="captainhub_enabled">
						<option value="0" <?php selected( (int) self::val( $opts, 'captainhub_enabled', 0 ), 0 ); ?>><?php esc_html_e( 'Off', 'boat-booking-core' ); ?></option>
						<option value="1" <?php selected( (int) self::val( $opts, 'captainhub_enabled', 0 ), 1 ); ?>><?php esc_html_e( 'On', 'boat-booking-core' ); ?></option>
					</select>
				</label>
				<label>
					<?php esc_html_e( 'API endpoint', 'boat-booking-core' ); ?>
					<input type="url" name="captainhub_endpoint" value="<?php echo esc_attr( self::val( $opts, 'captainhub_endpoint', '' ) ); ?>" placeholder="https://crm.oceancharter.example/api/bookings">
				</label>
				<label>
					<?php esc_html_e( 'Shared secret / API key', 'boat-booking-core' ); ?>
					<input type="password" name="captainhub_api_key" autocomplete="new-password" value="<?php echo esc_attr( Encryption::mask( self::val( $opts, 'captainhub_api_key', '' ) ) ); ?>">
				</label>
				<label class="bbc-cm-form-grid__full">
					<?php esc_html_e( 'Inbound webhook URL (give this to Captain Hub)', 'boat-booking-core' ); ?>
					<input type="text" readonly value="<?php echo esc_attr( $webhook_hub ); ?>" onfocus="this.select()">
				</label>
			</div>

			<hr>

			<h2 class="bbc-cm-card__title"><?php esc_html_e( 'Reliability', 'boat-booking-core' ); ?></h2>
			<div class="bbc-cm-form-grid">
				<label>
					<?php esc_html_e( 'Circuit-breaker threshold (failures)', 'boat-booking-core' ); ?>
					<input type="number" min="2" max="20" name="circuit_threshold" value="<?php echo esc_attr( (int) self::val( $opts, 'circuit_threshold', 5 ) ); ?>">
				</label>
				<label>
					<?php esc_html_e( 'Initial cooldown (minutes)', 'boat-booking-core' ); ?>
					<input type="number" min="1" max="720" name="circuit_cooldown_minutes" value="<?php echo esc_attr( (int) self::val( $opts, 'circuit_cooldown_minutes', 15 ) ); ?>">
				</label>
				<label>
					<?php esc_html_e( 'Admin alert email', 'boat-booking-core' ); ?>
					<input type="email" name="admin_alert_email" value="<?php echo esc_attr( self::val( $opts, 'admin_alert_email', get_option( 'admin_email' ) ) ); ?>">
				</label>
				<label>
					<?php esc_html_e( 'Sync log retention (days)', 'boat-booking-core' ); ?>
					<input type="number" min="7" max="365" name="log_retention_days" value="<?php echo esc_attr( (int) self::val( $opts, 'log_retention_days', 90 ) ); ?>">
				</label>
			</div>

			<p><button class="bbc-cm-btn" type="submit"><?php esc_html_e( 'Save settings', 'boat-booking-core' ); ?></button></p>
		</form>
		<?php
		Menu::page_footer();
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'boat-booking-core' ) );
		}
		check_admin_referer( 'bbc_cm_save_settings' );

		$payload = wp_unslash( $_POST );

		// Don't let masked password fields overwrite the stored encrypted blob.
		foreach ( array( 'clickandboat_api_key', 'captainhub_api_key' ) as $k ) {
			if ( isset( $payload[ $k ] ) && strpos( (string) $payload[ $k ], '•' ) !== false ) {
				unset( $payload[ $k ] );
			}
		}

		Settings::save_all_global( $payload );

		wp_safe_redirect( add_query_arg( array(
			'page'              => Menu::SLUG_SETTINGS,
			'settings-updated'  => '1',
		), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function val( $opts, $key, $default ) {
		return array_key_exists( $key, $opts ) ? $opts[ $key ] : $default;
	}
}
