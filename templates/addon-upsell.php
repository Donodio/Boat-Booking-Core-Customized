<?php
/**
 * Add-ons Upsell Page Template
 *
 * Rendered by [bbc_addon_upsell] shortcode after Stripe payment completes,
 * when addons_timing === 'post_booking'.
 *
 * Variables available: $booking_id, $booking, $boat_id, $addons
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="bbc-upsell-wrap" id="bbc-upsell-<?php echo esc_attr( $booking_id ); ?>">

	<?php if ( ! $booking_id || ! $booking ) : ?>
		<p class="bbc-upsell-notice">
			<?php esc_html_e( 'No booking found. Please complete a booking first.', 'boat-booking-core' ); ?>
		</p>
		<?php return; ?>
	<?php endif; ?>

	<div class="bbc-upsell-booking-summary">
		<h3><?php esc_html_e( 'Your Booking', 'boat-booking-core' ); ?></h3>
		<p><strong><?php echo esc_html( get_the_title( $booking->boat_id ) ); ?></strong></p>
		<p><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $booking->start_date ) ) ); ?> &mdash; <?php echo esc_html( date_i18n( 'M j, Y', strtotime( $booking->end_date ) ) ); ?></p>
		<?php
		$guests = intval( get_post_meta( $booking_id, '_bbc_guests', true ) );
		if ( $guests > 0 ) :
		?>
		<p><?php printf( esc_html( _n( '%d guest', '%d guests', $guests, 'boat-booking-core' ) ), $guests ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( empty( $addons ) ) : ?>
		<p class="bbc-upsell-notice">
			<?php esc_html_e( 'No optional extras are available for this booking.', 'boat-booking-core' ); ?>
		</p>
	<?php else : ?>

		<p class="bbc-upsell-notice">
			<?php esc_html_e( 'Your booking is confirmed! Would you like to add any optional extras?', 'boat-booking-core' ); ?>
		</p>

		<div class="bbc-upsell-addons-section">
			<h2><?php esc_html_e( 'Optional Extras', 'boat-booking-core' ); ?></h2>

			<?php foreach ( $addons as $category ) : ?>
				<?php if ( empty( $category['items'] ) ) continue; ?>
				<div class="bbc-upsell-addon-category">
					<div class="bbc-upsell-cat-header"><?php echo esc_html( $category['category'] ); ?></div>
					<div class="bbc-upsell-cat-items">
						<?php foreach ( $category['items'] as $item ) : ?>
							<label class="bbc-addon-row">
								<input type="checkbox" class="bbc-addon-checkbox bbc-upsell-checkbox"
									data-addon-name="<?php echo esc_attr( $item['name'] ); ?>"
									data-addon-price="<?php echo esc_attr( $item['price'] ); ?>"
									data-addon-price-type="<?php echo esc_attr( $item['price_type'] ?? 'fixed' ); ?>"
									data-addon-cat="<?php echo esc_attr( $category['category'] ); ?>">
								<span class="bbc-addon-info">
									<span class="bbc-addon-name"><?php echo esc_html( $item['name'] ); ?></span>
								</span>
								<span class="bbc-addon-price-tag">
									$<?php echo esc_html( number_format( floatval( $item['price'] ), 0 ) ); ?>
									<small>
										<?php
										switch ( $item['price_type'] ?? 'fixed' ) {
											case 'per_person': esc_html_e( 'per person', 'boat-booking-core' ); break;
											case 'per_hour':   esc_html_e( 'per hour', 'boat-booking-core' ); break;
											case 'per_day':    esc_html_e( 'per day', 'boat-booking-core' ); break;
											default:           esc_html_e( 'per booking', 'boat-booking-core' ); break;
										}
										?>
									</small>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="bbc-upsell-total-bar">
			<span class="bbc-upsell-total-label"><?php esc_html_e( 'Extras total:', 'boat-booking-core' ); ?></span>
			<span class="bbc-upsell-total-amount" id="bbc-upsell-total">$0</span>
		</div>

		<div class="bbc-upsell-actions">
			<button type="button" id="bbc-upsell-pay" class="bbc-btn-addon-pay" disabled>
				<?php esc_html_e( 'Add & Pay', 'boat-booking-core' ); ?>
			</button>
			<button type="button" id="bbc-upsell-skip" class="bbc-btn-addon-skip">
				<?php esc_html_e( 'Skip — go to confirmation', 'boat-booking-core' ); ?>
			</button>
		</div>

	<?php endif; ?>

</div><!-- .bbc-upsell-wrap -->

<script>
(function ($) {
	var bookingId   = <?php echo intval( $booking_id ); ?>;
	var guests      = <?php echo intval( get_post_meta( $booking_id, '_bbc_guests', true ) ) ?: 1; ?>;
	var durationHrs = <?php
		$start_ts = strtotime( $booking->start_date );
		$end_ts   = strtotime( $booking->end_date );
		echo max( 1, intval( ceil( ( $end_ts - $start_ts ) / 3600 ) ) );
	?>;
	var durationDays = <?php echo max( 1, intval( ceil( ( $end_ts - $start_ts ) / 86400 ) ) ); ?>;
	var confirmUrl  = <?php
		$pages   = get_option( 'bbc_page_settings', array() );
		$conf_id = ! empty( $pages['confirmation_page'] ) ? intval( $pages['confirmation_page'] ) : 0;
		echo wp_json_encode( $conf_id ? add_query_arg( 'booking_id', $booking_id, get_permalink( $conf_id ) ) : home_url( '/?booking_id=' . $booking_id ) );
	?>;

	function calculateUpsellTotal() {
		var total = 0;
		$('.bbc-upsell-checkbox:checked').each(function () {
			var price     = parseFloat($(this).data('addon-price')) || 0;
			var priceType = $(this).data('addon-price-type') || 'fixed';
			switch (priceType) {
				case 'per_person': total += price * guests; break;
				case 'per_hour':   total += price * durationHrs; break;
				case 'per_day':    total += price * durationDays; break;
				default:           total += price; break;
			}
		});
		return Math.round(total * 100) / 100;
	}

	$(document).on('change', '.bbc-upsell-checkbox', function () {
		var total = calculateUpsellTotal();
		$('#bbc-upsell-total').text('$' + total.toFixed(0));
		$('#bbc-upsell-pay').prop('disabled', total <= 0);
	});

	$('#bbc-upsell-skip').on('click', function () {
		window.location.href = confirmUrl;
	});

	$('#bbc-upsell-pay').on('click', function () {
		var btn = $(this);
		btn.prop('disabled', true).text('<?php echo esc_js( __( 'Processing...', 'boat-booking-core' ) ); ?>');

		var selectedAddons = [];
		$('.bbc-upsell-checkbox:checked').each(function () {
			selectedAddons.push({
				name:       $(this).data('addon-name'),
				price:      parseFloat($(this).data('addon-price')) || 0,
				price_type: $(this).data('addon-price-type') || 'fixed',
				category:   $(this).data('addon-cat') || ''
			});
		});

		$.post(boat_booking_ajax.ajax_url, {
			action:          'bbc_initiate_addon_payment',
			nonce:           boat_booking_ajax.nonce,
			booking_id:      bookingId,
			selected_addons: JSON.stringify(selectedAddons)
		}, function (response) {
			if (response.success && response.data && response.data.redirect) {
				window.location.href = response.data.redirect;
			} else {
				alert(response.data && response.data.message ? response.data.message : '<?php echo esc_js( __( 'Error. Please try again.', 'boat-booking-core' ) ); ?>');
				btn.prop('disabled', false).text('<?php echo esc_js( __( 'Add & Pay', 'boat-booking-core' ) ); ?>');
			}
		});
	});
})(jQuery);
</script>
