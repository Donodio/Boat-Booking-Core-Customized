<?php
/**
 * Channel Manager — Per-boat metabox.
 *
 * Adds a "Channel Manager" metabox to the boat edit screen with one panel per
 * registered channel. Saves through {@see Settings::save_channel_settings()}
 * so encryption happens at the only allowed write path.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\ChannelRegistry;
use BoatBookingCore\ChannelManager\Encryption;
use BoatBookingCore\ChannelManager\FeatureGate;
use BoatBookingCore\ChannelManager\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BoatMetaBox {

	const NONCE = 'bbc_cm_boat_meta_nonce';

	public static function register() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post_boat', array( __CLASS__, 'save' ), 10, 2 );
	}

	public static function add() {
		add_meta_box(
			'bbc_cm_boat',
			__( 'Channel Manager', 'boat-booking-core' ),
			array( __CLASS__, 'render' ),
			'boat',
			'normal',
			'high'
		);
	}

	public static function render( \WP_Post $post ) {
		if ( ! FeatureGate::is_active() ) {
			FeatureGate::render_upgrade_card();
			return;
		}

		wp_nonce_field( self::NONCE, self::NONCE );

		$channels = ChannelRegistry::all();
		if ( empty( $channels ) ) {
			echo '<p>' . esc_html__( 'No channels are registered.', 'boat-booking-core' ) . '</p>';
			return;
		}

		echo '<div class="bbc-cm-mb">';
		foreach ( $channels as $ch ) {
			$row = Settings::get_channel_settings( $post->ID, $ch->slug() );
			self::render_channel_panel( $ch->slug(), $ch->label(), $row );
		}
		echo '</div>';
	}

	private static function render_channel_panel( $slug, $label, $row ) {
		$external_id      = $row ? (string) $row->external_boat_id : '';
		$sync_enabled     = $row ? (bool) $row->sync_enabled : false;
		$auto_push        = $row ? (bool) $row->auto_push_enabled : true;
		$last_sync_at     = $row ? (string) $row->last_sync_at : '';
		$last_sync_status = $row ? (string) $row->last_sync_status : '';
		$failures         = $row ? (int) $row->consecutive_failures : 0;
		$circuit_open     = $row && ! empty( $row->circuit_open_until ) && strtotime( $row->circuit_open_until . ' UTC' ) > time();
		$masked_key       = $row ? Encryption::mask( $row->api_key_encrypted ) : '';

		$status_dot = 'idle';
		$status_lbl = __( 'Not synchronised yet', 'boat-booking-core' );
		if ( $circuit_open ) {
			$status_dot = 'bad';
			$status_lbl = __( 'Circuit open — sync paused', 'boat-booking-core' );
		} elseif ( $last_sync_status === 'success' ) {
			$status_dot = 'good';
			$status_lbl = sprintf( __( 'Healthy — last sync %s UTC', 'boat-booking-core' ), $last_sync_at );
		} elseif ( $last_sync_status === 'failure' ) {
			$status_dot = $failures >= 3 ? 'bad' : 'warn';
			$status_lbl = sprintf( __( 'Degraded — %d consecutive failures', 'boat-booking-core' ), $failures );
		}

		?>
		<div class="bbc-cm-mb__panel" data-channel="<?php echo esc_attr( $slug ); ?>">
			<header class="bbc-cm-mb__head">
				<h3><?php echo esc_html( $label ); ?></h3>
				<span class="bbc-cm-status bbc-cm-status--<?php echo esc_attr( $status_dot ); ?>" title="<?php echo esc_attr( $status_lbl ); ?>">
					<span class="bbc-cm-status__dot" aria-hidden="true"></span>
					<span class="bbc-cm-status__label"><?php echo esc_html( $status_lbl ); ?></span>
				</span>
			</header>

			<div class="bbc-cm-mb__grid">
				<label>
					<?php
					/* translators: %s — channel name */
					printf( esc_html__( '%s Boat ID', 'boat-booking-core' ), esc_html( $label ) );
					?>
					<input type="text" name="bbc_cm[<?php echo esc_attr( $slug ); ?>][external_boat_id]" value="<?php echo esc_attr( $external_id ); ?>" placeholder="e.g. 1234567">
				</label>

				<label>
					<?php
					/* translators: %s — channel name */
					printf( esc_html__( '%s API Key', 'boat-booking-core' ), esc_html( $label ) );
					?>
					<input type="password" name="bbc_cm[<?php echo esc_attr( $slug ); ?>][api_key]" autocomplete="new-password" value="<?php echo esc_attr( $masked_key ); ?>" placeholder="<?php esc_attr_e( 'Use global default', 'boat-booking-core' ); ?>">
					<small><?php esc_html_e( 'Leave the masked dots unchanged to keep the existing key. Stored encrypted.', 'boat-booking-core' ); ?></small>
				</label>

				<label class="bbc-cm-mb__toggle">
					<input type="checkbox" name="bbc_cm[<?php echo esc_attr( $slug ); ?>][sync_enabled]" value="1" <?php checked( $sync_enabled ); ?>>
					<span><?php esc_html_e( 'Enable sync with this channel', 'boat-booking-core' ); ?></span>
				</label>

				<label class="bbc-cm-mb__toggle">
					<input type="checkbox" name="bbc_cm[<?php echo esc_attr( $slug ); ?>][auto_push_enabled]" value="1" <?php checked( $auto_push ); ?>>
					<span><?php esc_html_e( 'Auto-push availability on new bookings', 'boat-booking-core' ); ?></span>
				</label>

				<label class="bbc-cm-mb__toggle">
					<input type="checkbox" name="bbc_cm[<?php echo esc_attr( $slug ); ?>][api_key_clear]" value="1">
					<span><?php esc_html_e( 'Clear stored API key', 'boat-booking-core' ); ?></span>
				</label>
			</div>
		</div>
		<?php
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( $_POST[ self::NONCE ], self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! FeatureGate::is_active() ) {
			return;
		}
		if ( empty( $_POST['bbc_cm'] ) || ! is_array( $_POST['bbc_cm'] ) ) {
			return;
		}

		foreach ( wp_unslash( $_POST['bbc_cm'] ) as $slug => $fields ) {
			$slug = sanitize_key( $slug );
			if ( ! ChannelRegistry::get( $slug ) ) {
				continue;
			}
			$plain_key = isset( $fields['api_key'] ) ? (string) $fields['api_key'] : '';
			// Treat the masked-dots placeholder as "no change".
			$data = array(
				'boat_id'           => (int) $post_id,
				'channel'           => $slug,
				'external_boat_id'  => isset( $fields['external_boat_id'] ) ? sanitize_text_field( $fields['external_boat_id'] ) : '',
				'sync_enabled'      => ! empty( $fields['sync_enabled'] ) ? 1 : 0,
				'auto_push_enabled' => ! empty( $fields['auto_push_enabled'] ) ? 1 : 0,
				'api_key_clear'     => ! empty( $fields['api_key_clear'] ) ? 1 : 0,
			);
			if ( $plain_key !== '' && strpos( $plain_key, '•' ) === false ) {
				$data['api_key'] = $plain_key;
			}
			Settings::save_channel_settings( $data );
		}
	}
}
