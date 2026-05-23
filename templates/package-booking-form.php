<?php
/**
 * Package Booking Form Template
 *
 * Variables provided by BookingForm::render() when entity_type = 'package':
 *   $package_id      int     - Post ID of the bbc_package
 *   $durations       array   - [['label'=>'', 'hours'=>4, 'price'=>500], ...]
 *   $max_guests      int
 *   $min_guests      int
 *   $included_addons array   - global addon items included in this package
 *   $payment_gateway string  - stripe|paypal|manual
 *   $thank_you_page  int|''  - Page ID for redirect after booking
 *   $widget_id       string  - Unique widget instance ID
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$pkg_title    = get_the_title( $package_id );
$pkg_price    = floatval( get_post_meta( $package_id, '_bbc_pkg_price', true ) );
$pkg_location = get_post_meta( $package_id, '_bbc_pkg_location', true );
$thank_you_url = $thank_you_page ? get_permalink( $thank_you_page ) : home_url( '/' );

// Nonce for AJAX
$nonce = wp_create_nonce( 'bbc_booking_nonce' );
$ajax_url = admin_url( 'admin-ajax.php' );

// Enabled gateways + addons timing
$gen_settings      = get_option( 'bbc_general_settings', array() );
$enabled_gw        = ! empty( $gen_settings['enabled_gateways'] ) ? $gen_settings['enabled_gateways'] : array( 'stripe' => '1', 'paypal' => '1', 'manual' => '1' );
$addons_timing_pkg = isset( $gen_settings['addons_timing'] ) ? $gen_settings['addons_timing'] : 'during_booking';

// Optional add-ons (global add-ons not already included in package)
$global_addons_all = isset( $global_addons ) ? $global_addons : get_option( 'bbc_global_addons', array() );
$pkg_addon_ids     = isset( $addon_ids ) ? $addon_ids : array();
$optional_addon_cats = array();
foreach ( $global_addons_all as $cat ) {
	$opt_items = array_values( array_filter( $cat['items'] ?? array(), function( $item ) use ( $pkg_addon_ids ) {
		return ! in_array( $item['id'] ?? '', $pkg_addon_ids, true );
	} ) );
	if ( ! empty( $opt_items ) ) {
		$optional_addon_cats[] = array( 'category' => $cat['category'] ?? '', 'items' => $opt_items );
	}
}

// Default first enabled gateway for JS
$first_gw = ! empty( $enabled_gw['stripe'] ) ? 'stripe' : ( ! empty( $enabled_gw['paypal'] ) ? 'paypal' : 'manual' );
?>
<div class="bbc-booking-widget bbc-pkg-booking-widget" id="<?php echo esc_attr( $widget_id ); ?>"
	data-package-id="<?php echo esc_attr( $package_id ); ?>"
	data-nonce="<?php echo esc_attr( $nonce ); ?>"
	data-ajax="<?php echo esc_url( $ajax_url ); ?>"
	data-thankyou="<?php echo esc_url( $thank_you_url ); ?>"
	data-payment="<?php echo esc_attr( $payment_gateway ); ?>">

	<!-- Step indicator -->
	<div class="bbc-booking-steps">
		<div class="bbc-step active" data-step="1">
			<div class="bbc-step-number">1</div>
			<div class="bbc-step-label"><?php _e( 'Select', 'boat-booking-core' ); ?></div>
		</div>
		<div class="bbc-step-line"></div>
		<div class="bbc-step" data-step="2">
			<div class="bbc-step-number">2</div>
			<div class="bbc-step-label"><?php _e( 'Details', 'boat-booking-core' ); ?></div>
		</div>
		<div class="bbc-step-line"></div>
		<div class="bbc-step" data-step="3">
			<div class="bbc-step-number">3</div>
			<div class="bbc-step-label"><?php _e( 'Confirm', 'boat-booking-core' ); ?></div>
		</div>
	</div>

	<!-- Step 1: Duration + Date + Guests -->
	<div class="bbc-booking-step-content bbc-step-active" data-step="1">
		<h3 style="margin:0 0 4px;font-size:18px;font-weight:700;"><?php echo esc_html( $pkg_title ); ?></h3>
		<?php if ( $pkg_location ) : ?>
			<p style="margin:0 0 20px;color:#666;font-size:13px;">📍 <?php echo esc_html( $pkg_location ); ?></p>
		<?php else : ?>
			<div style="margin-bottom:20px;"></div>
		<?php endif; ?>

		<?php if ( empty( $durations ) ) : ?>
			<div style="padding:14px;background:#fff3cd;border-radius:8px;border:1px solid #ffd966;color:#856404;font-size:14px;margin-bottom:20px;">
				<?php _e( 'No duration options configured for this package yet. Please contact us to book.', 'boat-booking-core' ); ?>
			</div>
		<?php else : ?>

		<!-- Duration options -->
		<div class="bbc-field-group" style="margin-bottom:20px;">
			<label style="display:block;font-weight:600;font-size:14px;margin-bottom:10px;"><?php _e( 'Choose Duration', 'boat-booking-core' ); ?></label>
			<div class="bbc-pkg-duration-options" id="<?php echo esc_attr( $widget_id ); ?>_durations">
				<?php foreach ( $durations as $i => $dur ) :
					$hours = floatval( $dur['hours'] ?? 0 );
					$price = floatval( $dur['price'] ?? 0 );
					$label = $dur['label'] ?? '';
					$hrs_display = ( $hours == intval( $hours ) ) ? intval( $hours ) : $hours;
				?>
					<label class="bbc-pkg-dur-option<?php echo $i === 0 ? ' selected' : ''; ?>">
						<input type="radio" name="<?php echo esc_attr( $widget_id ); ?>_duration"
							class="bbc-pkg-dur-radio"
							value="<?php echo esc_attr( $i ); ?>"
							data-label="<?php echo esc_attr( $label ); ?>"
							data-hours="<?php echo esc_attr( $hours ); ?>"
							data-price="<?php echo esc_attr( $price ); ?>"
							<?php checked( $i, 0 ); ?>>
						<div class="bbc-pkg-dur-info">
							<span class="bbc-pkg-dur-label"><?php echo esc_html( $label ); ?></span>
							<span class="bbc-pkg-dur-meta"><?php echo esc_html( $hrs_display ); ?> <?php _e( 'hrs', 'boat-booking-core' ); ?></span>
						</div>
						<span class="bbc-pkg-dur-price">$<?php echo number_format( $price, 0 ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Date selection -->
		<div class="bbc-field-group" style="margin-bottom:20px;">
			<label for="<?php echo esc_attr( $widget_id ); ?>_date" style="display:block;font-weight:600;font-size:14px;margin-bottom:8px;">
				<?php _e( 'Select Date', 'boat-booking-core' ); ?>
			</label>
			<input type="text" id="<?php echo esc_attr( $widget_id ); ?>_date"
				class="bbc-pkg-date-picker"
				placeholder="<?php esc_attr_e( 'Choose a date', 'boat-booking-core' ); ?>"
				readonly style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;cursor:pointer;box-sizing:border-box;">
		</div>

		<!-- Guests -->
		<div class="bbc-field-group" style="margin-bottom:24px;">
			<label for="<?php echo esc_attr( $widget_id ); ?>_guests" style="display:block;font-weight:600;font-size:14px;margin-bottom:8px;">
				<?php _e( 'Number of Guests', 'boat-booking-core' ); ?>
			</label>
			<select id="<?php echo esc_attr( $widget_id ); ?>_guests" class="bbc-pkg-guests-select"
				style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;box-sizing:border-box;">
				<?php for ( $g = $min_guests; $g <= max( $min_guests, $max_guests ); $g++ ) : ?>
					<option value="<?php echo esc_attr( $g ); ?>"><?php echo esc_html( $g ); ?> <?php echo $g === 1 ? _e( 'guest', 'boat-booking-core' ) : _e( 'guests', 'boat-booking-core' ); ?></option>
				<?php endfor; ?>
			</select>
		</div>

		<!-- Price summary -->
		<div class="bbc-pkg-price-summary" style="padding:14px 18px;background:#f0f6ff;border-radius:10px;margin-bottom:20px;">
			<div style="display:flex;justify-content:space-between;align-items:center;">
				<span style="font-size:14px;color:#444;"><?php _e( 'Package Price', 'boat-booking-core' ); ?></span>
				<span class="bbc-pkg-selected-price" style="font-size:22px;font-weight:700;color:#0066cc;">
					<?php if ( ! empty( $durations ) ) : ?>
						$<?php echo number_format( floatval( $durations[0]['price'] ?? 0 ), 0 ); ?>
					<?php endif; ?>
				</span>
			</div>
			<div style="font-size:12px;color:#888;margin-top:4px;">
				<span class="bbc-pkg-selected-label"><?php echo esc_html( $durations[0]['label'] ?? '' ); ?></span>
			</div>
		</div>

		<button type="button" class="bbc-btn bbc-btn-primary bbc-pkg-next-step" style="width:100%;">
			<?php _e( 'Continue to Details', 'boat-booking-core' ); ?>
		</button>

		<?php endif; /* durations not empty */ ?>
	</div>

	<!-- Step 2: Guest Details -->
	<div class="bbc-booking-step-content" data-step="2" style="display:none;">
		<h3 style="margin:0 0 20px;font-size:18px;font-weight:700;"><?php _e( 'Your Details', 'boat-booking-core' ); ?></h3>

		<div class="bbc-field-group" style="margin-bottom:14px;">
			<label style="display:block;font-size:14px;font-weight:600;margin-bottom:6px;"><?php _e( 'Full Name *', 'boat-booking-core' ); ?></label>
			<input type="text" class="bbc-pkg-field bbc-input" name="guest_name"
				placeholder="<?php esc_attr_e( 'Your full name', 'boat-booking-core' ); ?>"
				style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;box-sizing:border-box;">
		</div>

		<div class="bbc-field-group" style="margin-bottom:14px;">
			<label style="display:block;font-size:14px;font-weight:600;margin-bottom:6px;"><?php _e( 'Email Address *', 'boat-booking-core' ); ?></label>
			<input type="email" class="bbc-pkg-field bbc-input" name="guest_email"
				placeholder="<?php esc_attr_e( 'your@email.com', 'boat-booking-core' ); ?>"
				style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;box-sizing:border-box;">
		</div>

		<div class="bbc-field-group" style="margin-bottom:14px;">
			<label style="display:block;font-size:14px;font-weight:600;margin-bottom:6px;"><?php _e( 'Phone Number', 'boat-booking-core' ); ?></label>
			<input type="tel" class="bbc-pkg-field bbc-input" name="guest_phone"
				placeholder="<?php esc_attr_e( '+234 ...', 'boat-booking-core' ); ?>"
				style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;box-sizing:border-box;">
		</div>

		<div class="bbc-field-group" style="margin-bottom:20px;">
			<label style="display:block;font-size:14px;font-weight:600;margin-bottom:6px;"><?php _e( 'Special Requests', 'boat-booking-core' ); ?></label>
			<textarea class="bbc-pkg-field bbc-input" name="notes" rows="3"
				placeholder="<?php esc_attr_e( 'Any special requirements or requests...', 'boat-booking-core' ); ?>"
				style="width:100%;padding:10px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:15px;box-sizing:border-box;resize:vertical;"></textarea>
		</div>

		<?php if ( ! empty( $included_addons ) ) : ?>
			<div style="padding:14px;background:#f8f9fa;border-radius:10px;margin-bottom:20px;">
				<h4 style="margin:0 0 10px;font-size:14px;font-weight:700;color:#333;"><?php _e( 'Included in This Package', 'boat-booking-core' ); ?></h4>
				<div style="display:flex;flex-direction:column;gap:0;">
					<?php foreach ( $included_addons as $addon ) :
						$addon_desc = $addon['description'] ?? '';
					?>
					<div style="display:flex;align-items:flex-start;gap:8px;padding:7px 0;border-bottom:1px solid #eee;">
						<svg width="14" height="14" viewBox="0 0 12 12" fill="none" style="flex-shrink:0;margin-top:2px;"><path d="M2 6l3 3 5-5" stroke="#2d7a3a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<div style="min-width:0;">
							<div style="font-size:13px;font-weight:600;color:#222;line-height:1.3;"><?php echo esc_html( $addon['name'] ?? '' ); ?></div>
							<?php if ( $addon_desc ) : ?>
							<div style="font-size:11px;color:#777;line-height:1.4;margin-top:2px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo esc_html( $addon_desc ); ?></div>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $addons_timing_pkg === 'during_booking' && ! empty( $optional_addon_cats ) ) : ?>
		<div class="bbc-pkg-addons-wrapper" style="margin-bottom:20px;">
			<button type="button" class="bbc-pkg-addons-toggle" style="width:100%;padding:10px 14px;background:#f8f9fa;border:1.5px dashed #bbb;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600;color:#444;text-align:left;">
				<?php _e( '+ Add Optional Extras', 'boat-booking-core' ); ?>
			</button>
			<div class="bbc-pkg-addons-panel" style="display:none;margin-top:10px;border:1.5px solid #e0e5ec;border-radius:8px;padding:14px;background:#fff;">
				<?php foreach ( $optional_addon_cats as $cat ) : ?>
				<div style="margin-bottom:14px;">
					<?php if ( $cat['category'] ) : ?>
					<div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#888;margin-bottom:8px;"><?php echo esc_html( $cat['category'] ); ?></div>
					<?php endif; ?>
					<?php foreach ( $cat['items'] as $item ) :
						$item_price = floatval( $item['price'] ?? 0 );
						$item_price_type = $item['price_type'] ?? 'fixed';
						$price_label = '$' . number_format( $item_price, 0 ) . ( $item_price_type === 'per_person' ? ' / person' : '' );
					?>
					<label style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;cursor:pointer;border-bottom:1px solid #f5f5f5;">
						<input type="checkbox" class="bbc-pkg-addon-cb"
							data-name="<?php echo esc_attr( $item['name'] ?? '' ); ?>"
							data-price="<?php echo esc_attr( $item_price ); ?>"
							data-price-type="<?php echo esc_attr( $item_price_type ); ?>"
							data-cat="<?php echo esc_attr( $cat['category'] ); ?>"
							style="width:16px;height:16px;cursor:pointer;flex-shrink:0;margin-top:2px;">
						<span style="flex:1;min-width:0;">
							<span style="display:block;font-size:13px;font-weight:600;color:#222;line-height:1.3;"><?php echo esc_html( $item['name'] ?? '' ); ?></span>
							<?php if ( ! empty( $item['description'] ) ) : ?>
							<span style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:11px;color:#777;line-height:1.4;margin-top:2px;"><?php echo esc_html( $item['description'] ); ?></span>
							<?php endif; ?>
						</span>
						<span style="font-weight:600;color:#0066cc;white-space:nowrap;font-size:13px;flex-shrink:0;"><?php echo esc_html( $price_label ); ?></span>
					</label>
					<?php endforeach; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<div style="display:flex;gap:10px;">
			<button type="button" class="bbc-btn bbc-btn-outline bbc-pkg-prev-step" style="flex:0 0 auto;padding:12px 20px;">
				&#8592; <?php _e( 'Back', 'boat-booking-core' ); ?>
			</button>
			<button type="button" class="bbc-btn bbc-btn-primary bbc-pkg-next-step" style="flex:1;">
				<?php _e( 'Review Booking', 'boat-booking-core' ); ?>
			</button>
		</div>
	</div>

	<!-- Step 3: Confirm + Payment -->
	<div class="bbc-booking-step-content" data-step="3" style="display:none;">
		<h3 style="margin:0 0 20px;font-size:18px;font-weight:700;"><?php _e( 'Confirm Your Booking', 'boat-booking-core' ); ?></h3>

		<!-- Summary card -->
		<div class="bbc-pkg-confirm-summary" style="background:#f8f9fa;border-radius:10px;padding:16px 20px;margin-bottom:20px;font-size:14px;line-height:1.7;">
			<div style="display:flex;justify-content:space-between;border-bottom:1px solid #eee;padding-bottom:10px;margin-bottom:10px;">
				<span style="font-weight:700;font-size:15px;"><?php echo esc_html( $pkg_title ); ?></span>
			</div>
			<div style="display:flex;justify-content:space-between;"><span style="color:#666;"><?php _e( 'Duration', 'boat-booking-core' ); ?></span><span class="bbc-pkg-summary-duration" style="font-weight:600;"></span></div>
			<div style="display:flex;justify-content:space-between;"><span style="color:#666;"><?php _e( 'Date', 'boat-booking-core' ); ?></span><span class="bbc-pkg-summary-date" style="font-weight:600;"></span></div>
			<div style="display:flex;justify-content:space-between;"><span style="color:#666;"><?php _e( 'Time', 'boat-booking-core' ); ?></span><span class="bbc-pkg-summary-time" style="font-weight:600;"></span></div>
			<div style="display:flex;justify-content:space-between;"><span style="color:#666;"><?php _e( 'Guests', 'boat-booking-core' ); ?></span><span class="bbc-pkg-summary-guests" style="font-weight:600;"></span></div>
			<div style="display:flex;justify-content:space-between;"><span style="color:#666;"><?php _e( 'Name', 'boat-booking-core' ); ?></span><span class="bbc-pkg-summary-name" style="font-weight:600;"></span></div>
			<div class="bbc-pkg-summary-addons-row" style="display:none;justify-content:space-between;">
				<span style="color:#666;"><?php _e( 'Add-ons', 'boat-booking-core' ); ?></span>
				<span class="bbc-pkg-summary-addons-total" style="font-weight:600;"></span>
			</div>
			<div style="display:flex;justify-content:space-between;border-top:1px solid #eee;padding-top:10px;margin-top:10px;">
				<span style="font-weight:700;"><?php _e( 'Total', 'boat-booking-core' ); ?></span>
				<span class="bbc-pkg-summary-total" style="font-weight:700;font-size:18px;color:#0066cc;"></span>
			</div>
		</div>

		<!-- Payment method -->
		<?php $gw_count = count( array_filter( $enabled_gw ) ); ?>
		<?php if ( $gw_count > 1 ) : ?>
		<div class="bbc-pkg-payment-section" style="margin-bottom:20px;">
			<div style="font-size:13px;font-weight:700;color:#444;margin-bottom:10px;"><?php _e( 'Pay with', 'boat-booking-core' ); ?></div>
			<div class="bbc-pkg-payment-options" style="display:flex;gap:10px;flex-wrap:wrap;">
				<?php if ( ! empty( $enabled_gw['stripe'] ) ) : ?>
				<label class="bbc-pkg-payment-card<?php echo $first_gw === 'stripe' ? ' is-selected' : ''; ?>" style="flex:1;min-width:80px;border:1.5px solid <?php echo $first_gw === 'stripe' ? '#0066cc' : '#ddd'; ?>;border-radius:10px;padding:12px;cursor:pointer;text-align:center;transition:all .2s;">
					<input type="radio" class="bbc-pkg-payment-radio" name="<?php echo esc_attr($widget_id); ?>_payment" value="stripe" <?php checked($first_gw, 'stripe'); ?> style="display:none;">
					<svg width="24" height="16" viewBox="0 0 24 16" fill="none" style="display:block;margin:0 auto 4px;"><rect width="24" height="16" rx="3" fill="#635bff"/><path d="M10.2 5.6c0-.56.46-1 1.1-1 .66 0 1.1.45 1.1 1.1l-1.3.27c-.05-.27-.22-.37-.44-.37-.25 0-.46.13-.46.37 0 .22.17.32.5.4l.42.1c.75.18 1.18.57 1.18 1.24 0 .7-.56 1.19-1.36 1.19-.75 0-1.3-.43-1.34-1.1l1.3-.27c.05.32.23.48.5.48.28 0 .48-.14.48-.38 0-.22-.15-.33-.5-.41l-.42-.1c-.73-.18-1.16-.55-1.16-1.22z" fill="#fff"/></svg>
					<span style="font-size:12px;font-weight:600;"><?php _e('Card', 'boat-booking-core'); ?></span>
				</label>
				<?php endif; ?>
				<?php if ( ! empty( $enabled_gw['paypal'] ) ) : ?>
				<label class="bbc-pkg-payment-card<?php echo $first_gw === 'paypal' ? ' is-selected' : ''; ?>" style="flex:1;min-width:80px;border:1.5px solid <?php echo $first_gw === 'paypal' ? '#0066cc' : '#ddd'; ?>;border-radius:10px;padding:12px;cursor:pointer;text-align:center;transition:all .2s;">
					<input type="radio" class="bbc-pkg-payment-radio" name="<?php echo esc_attr($widget_id); ?>_payment" value="paypal" <?php checked($first_gw, 'paypal'); ?> style="display:none;">
					<svg width="24" height="16" viewBox="0 0 24 16" fill="none" style="display:block;margin:0 auto 4px;"><rect width="24" height="16" rx="3" fill="#003087"/><text x="3" y="12" font-size="9" font-weight="bold" fill="#009cde" font-family="Arial">Pay</text><text x="11" y="12" font-size="9" font-weight="bold" fill="#012169" font-family="Arial">Pal</text></svg>
					<span style="font-size:12px;font-weight:600;">PayPal</span>
				</label>
				<?php endif; ?>
				<?php if ( ! empty( $enabled_gw['manual'] ) ) : ?>
				<label class="bbc-pkg-payment-card<?php echo $first_gw === 'manual' ? ' is-selected' : ''; ?>" style="flex:1;min-width:80px;border:1.5px solid <?php echo $first_gw === 'manual' ? '#0066cc' : '#ddd'; ?>;border-radius:10px;padding:12px;cursor:pointer;text-align:center;transition:all .2s;">
					<input type="radio" class="bbc-pkg-payment-radio" name="<?php echo esc_attr($widget_id); ?>_payment" value="manual" <?php checked($first_gw, 'manual'); ?> style="display:none;">
					<svg width="24" height="16" viewBox="0 0 24 16" fill="none" style="display:block;margin:0 auto 4px;"><rect width="24" height="16" rx="3" fill="#4caf50"/><path d="M5 8h14M12 4v8" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>
					<span style="font-size:12px;font-weight:600;"><?php _e('At Location', 'boat-booking-core'); ?></span>
				</label>
				<?php endif; ?>
			</div>
		</div>
		<?php elseif ( ! empty( $enabled_gw['manual'] ) ) : ?>
			<div style="padding:14px;background:#fff3cd;border-radius:10px;border:1px solid #ffd966;margin-bottom:20px;font-size:13px;color:#856404;">
				<?php _e( 'Payment via bank transfer / at location. Our team will contact you with details after booking.', 'boat-booking-core' ); ?>
			</div>
		<?php endif; ?>

		<div class="bbc-pkg-booking-error" style="display:none;padding:12px;background:#ffeaea;border-radius:8px;color:#c0392b;font-size:14px;margin-bottom:16px;"></div>
		<div class="bbc-pkg-booking-success" style="display:none;padding:16px;background:#e6f4ea;border-radius:10px;color:#2d7a3a;font-size:14px;margin-bottom:16px;text-align:center;">
			<strong>✅ <?php _e( 'Booking Confirmed!', 'boat-booking-core' ); ?></strong><br>
			<?php _e( 'Reference:', 'boat-booking-core' ); ?> <span class="bbc-pkg-final-reference" style="font-weight:700;"></span>
		</div>

		<div style="display:flex;gap:10px;">
			<button type="button" class="bbc-btn bbc-btn-outline bbc-pkg-prev-step" style="flex:0 0 auto;padding:12px 20px;">
				&#8592; <?php _e( 'Back', 'boat-booking-core' ); ?>
			</button>
			<button type="button" class="bbc-btn bbc-btn-primary bbc-pkg-submit-booking" style="flex:1;" id="<?php echo esc_attr( $widget_id ); ?>_submit">
				<?php _e( 'Complete Booking', 'boat-booking-core' ); ?>
			</button>
		</div>
	</div>

</div>

<style>
/* ── Package Booking Widget Styles ── */
.bbc-pkg-booking-widget { max-width:100%; }

/* Step Indicator */
.bbc-pkg-booking-widget .bbc-booking-steps {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	margin: 0 0 28px;
	padding: 0;
}
.bbc-pkg-booking-widget .bbc-step {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 7px;
	position: relative;
	z-index: 1;
}
.bbc-step-line {
	flex: 1;
	height: 2px;
	background: #e0e5ec;
	margin-top: 15px;
	min-width: 16px;
}
.bbc-pkg-booking-widget .bbc-step-number {
	width: 30px;
	height: 30px;
	border-radius: 50%;
	border: 2px solid #dde2ea;
	background: #fff;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 13px;
	font-weight: 600;
	color: #bbb;
	transition: all .25s;
	font-family: inherit;
}
.bbc-pkg-booking-widget .bbc-step.active .bbc-step-number {
	background: #0066cc;
	border-color: #0066cc;
	color: #fff;
	box-shadow: 0 0 0 4px rgba(0,102,204,.12);
}
.bbc-pkg-booking-widget .bbc-step.completed .bbc-step-number {
	background: #0066cc;
	border-color: #0066cc;
	color: #fff;
	font-size: 0;
}
.bbc-pkg-booking-widget .bbc-step.completed .bbc-step-number::after {
	content: "✓";
	font-size: 14px;
	line-height: 1;
}
.bbc-pkg-booking-widget .bbc-step-label {
	font-size: 11px;
	font-weight: 600;
	color: #ccc;
	text-transform: uppercase;
	letter-spacing: .05em;
	white-space: nowrap;
}
.bbc-pkg-booking-widget .bbc-step.active .bbc-step-label,
.bbc-pkg-booking-widget .bbc-step.completed .bbc-step-label { color: #0066cc; }

/* Buttons */
.bbc-pkg-booking-widget .bbc-btn {
	padding: 12px 16px;
	border: none;
	border-radius: 10px;
	font-size: 14px;
	font-weight: 600;
	cursor: pointer;
	transition: all .2s;
	text-align: center;
	font-family: inherit;
}
.bbc-pkg-booking-widget .bbc-btn-primary {
	background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
	color: #fff;
	box-shadow: 0 2px 8px rgba(0,102,204,.3);
}
.bbc-pkg-booking-widget .bbc-btn-primary:hover {
	transform: translateY(-1px);
	box-shadow: 0 4px 12px rgba(0,102,204,.4);
}
.bbc-pkg-booking-widget .bbc-btn-outline {
	background: #fff;
	color: #666;
	border: 1.5px solid #ddd;
}
.bbc-pkg-booking-widget .bbc-btn-outline:hover {
	border-color: #0066cc;
	color: #0066cc;
	background: #f0f6ff;
}
.bbc-pkg-duration-options { display:flex; flex-direction:column; gap:8px; }
.bbc-pkg-dur-option {
	display:flex; align-items:center; gap:12px;
	padding:12px 16px; border:1.5px solid #ddd; border-radius:10px;
	cursor:pointer; transition:all .2s;
}
.bbc-pkg-dur-option:hover,
.bbc-pkg-dur-option.selected { border-color:#0066cc; background:#f0f6ff; }
.bbc-pkg-dur-option input[type="radio"] { display:none; }
.bbc-pkg-dur-info { flex:1; }
.bbc-pkg-dur-label { display:block; font-weight:600; font-size:14px; }
.bbc-pkg-dur-meta { font-size:12px; color:#888; }
.bbc-pkg-dur-price { font-weight:700; font-size:16px; color:#0066cc; white-space:nowrap; }
</style>

<script>
(function() {
	var wid = <?php echo json_encode( $widget_id ); ?>;
	var widget = document.getElementById(wid);
	if (!widget) return;

	var currentStep = 1;
	var selected = {
		durationLabel: <?php echo json_encode( $durations[0]['label'] ?? '' ); ?>,
		durationHours: <?php echo json_encode( floatval( $durations[0]['hours'] ?? 0 ) ); ?>,
		durationPrice: <?php echo json_encode( floatval( $durations[0]['price'] ?? 0 ) ); ?>,
		date: '',
		guests: <?php echo intval( $min_guests ); ?>,
		name: '', email: '', phone: '', notes: '',
		startDate: '', endDate: '',
		addons: [],
		addonsTotal: 0,
		paymentMethod: <?php echo json_encode( $first_gw ); ?>,
	};

	// Duration option click
	widget.querySelectorAll('.bbc-pkg-dur-option').forEach(function(opt) {
		opt.addEventListener('click', function() {
			widget.querySelectorAll('.bbc-pkg-dur-option').forEach(function(o) { o.classList.remove('selected'); });
			opt.classList.add('selected');
			var radio = opt.querySelector('.bbc-pkg-dur-radio');
			radio.checked = true;
			selected.durationLabel = radio.dataset.label;
			selected.durationHours = parseFloat(radio.dataset.hours);
			selected.durationPrice = parseFloat(radio.dataset.price);
			widget.querySelector('.bbc-pkg-selected-price').textContent = '$' + Math.round(selected.durationPrice).toLocaleString();
			widget.querySelector('.bbc-pkg-selected-label').textContent = selected.durationLabel;
		});
	});

	// Flatpickr date picker — defer until all scripts (including footer scripts) are loaded
	function bbcInitDatePicker() {
		var dateInput = document.getElementById(wid + '_date');
		if (!dateInput) return;
		if (typeof flatpickr !== 'undefined') {
			flatpickr(dateInput, {
				minDate: 'today',
				dateFormat: 'Y-m-d',
				onChange: function(selectedDates, dateStr) {
					selected.date = dateStr;
				}
			});
		} else {
			// Fallback: use native date input
			dateInput.removeAttribute('readonly');
			dateInput.type = 'date';
			dateInput.min = new Date().toISOString().split('T')[0];
			dateInput.addEventListener('change', function() {
				selected.date = this.value;
			});
		}
	}
	document.addEventListener('DOMContentLoaded', bbcInitDatePicker);

	// Guests
	var guestSel = widget.querySelector('.bbc-pkg-guests-select');
	if (guestSel) {
		guestSel.addEventListener('change', function() { selected.guests = parseInt(this.value); recalcAddons(); });
	}

	// Add-ons toggle
	var addonsToggle = widget.querySelector('.bbc-pkg-addons-toggle');
	var addonsPanel = widget.querySelector('.bbc-pkg-addons-panel');
	if (addonsToggle && addonsPanel) {
		addonsToggle.addEventListener('click', function() {
			var isOpen = addonsPanel.style.display !== 'none';
			addonsPanel.style.display = isOpen ? 'none' : '';
			addonsToggle.textContent = isOpen ? <?php echo json_encode( '+ ' . __( 'Add Optional Extras', 'boat-booking-core' ) ); ?> : <?php echo json_encode( '− ' . __( 'Hide Extras', 'boat-booking-core' ) ); ?>;
		});
	}

	// Add-ons checkboxes
	function recalcAddons() {
		var total = 0;
		var addons = [];
		widget.querySelectorAll('.bbc-pkg-addon-cb:checked').forEach(function(cb) {
			var price = parseFloat(cb.dataset.price) || 0;
			var type  = cb.dataset.priceType || 'fixed';
			var amt   = type === 'per_person' ? price * selected.guests : price;
			total += amt;
			addons.push({ name: cb.dataset.name, price: price, price_type: type, category: cb.dataset.cat });
		});
		selected.addonsTotal = total;
		selected.addons = addons;
	}
	widget.addEventListener('change', function(e) {
		if (e.target && e.target.classList.contains('bbc-pkg-addon-cb')) recalcAddons();
	});

	// Payment method selection
	widget.querySelectorAll('.bbc-pkg-payment-radio').forEach(function(radio) {
		radio.addEventListener('change', function() {
			selected.paymentMethod = this.value;
			widget.querySelectorAll('.bbc-pkg-payment-card').forEach(function(card) {
				var isActive = card.querySelector('.bbc-pkg-payment-radio') === radio;
				card.classList.toggle('is-selected', isActive);
				card.style.borderColor = isActive ? '#0066cc' : '#ddd';
			});
		});
	});

	// Step navigation helpers
	function showStep(n) {
		widget.querySelectorAll('.bbc-booking-step-content').forEach(function(el) {
			el.style.display = 'none';
			el.classList.remove('bbc-step-active');
		});
		var target = widget.querySelector('.bbc-booking-step-content[data-step="' + n + '"]');
		if (target) { target.style.display = ''; target.classList.add('bbc-step-active'); }
		widget.querySelectorAll('.bbc-step').forEach(function(el) {
			var s = parseInt(el.dataset.step);
			el.classList.toggle('active', s === n);
			el.classList.toggle('completed', s < n);
		});
		currentStep = n;
	}

	function fillSummary() {
		var dateObj = selected.date ? new Date(selected.date) : null;
		var dateStr = dateObj ? dateObj.toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'}) : '—';
		var startHour = 8;
		var endHour = startHour + selected.durationHours;
		var startTime = String(Math.floor(startHour)).padStart(2,'0') + ':00';
		var endTime = String(Math.floor(endHour)).padStart(2,'0') + (endHour % 1 === 0.5 ? ':30' : ':00');

		recalcAddons();
		var grandTotal = selected.durationPrice + selected.addonsTotal;

		widget.querySelector('.bbc-pkg-summary-duration').textContent = selected.durationLabel + ' (' + selected.durationHours + ' hrs)';
		widget.querySelector('.bbc-pkg-summary-date').textContent = dateStr;
		widget.querySelector('.bbc-pkg-summary-time').textContent = startTime + ' – ' + endTime;
		widget.querySelector('.bbc-pkg-summary-guests').textContent = selected.guests + ' guest' + (selected.guests > 1 ? 's' : '');
		widget.querySelector('.bbc-pkg-summary-name').textContent = selected.name;
		widget.querySelector('.bbc-pkg-summary-total').textContent = '$' + Math.round(grandTotal).toLocaleString();

		var addonsRow = widget.querySelector('.bbc-pkg-summary-addons-row');
		if (addonsRow) {
			if (selected.addonsTotal > 0) {
				addonsRow.style.display = 'flex';
				widget.querySelector('.bbc-pkg-summary-addons-total').textContent = '$' + Math.round(selected.addonsTotal).toLocaleString();
			} else {
				addonsRow.style.display = 'none';
			}
		}

		// Compute start/end datetime for server
		var d = selected.date;
		selected.startDate = d + ' ' + startTime + ':00';
		selected.endDate   = d + ' ' + endTime + ':00';
	}

	// Next step buttons
	widget.querySelectorAll('.bbc-pkg-next-step').forEach(function(btn) {
		btn.addEventListener('click', function() {
			if (currentStep === 1) {
				if (!selected.date) { alert(<?php echo json_encode( __( 'Please select a date.', 'boat-booking-core' ) ); ?>); return; }
				showStep(2);
			} else if (currentStep === 2) {
				selected.name  = (widget.querySelector('[name="guest_name"]').value || '').trim();
				selected.email = (widget.querySelector('[name="guest_email"]').value || '').trim();
				selected.phone = (widget.querySelector('[name="guest_phone"]').value || '').trim();
				selected.notes = (widget.querySelector('[name="notes"]').value || '').trim();
				if (!selected.name || !selected.email) { alert(<?php echo json_encode( __( 'Please fill in your name and email.', 'boat-booking-core' ) ); ?>); return; }
				fillSummary();
				showStep(3);
			}
		});
	});

	// Back buttons
	widget.querySelectorAll('.bbc-pkg-prev-step').forEach(function(btn) {
		btn.addEventListener('click', function() { showStep(currentStep - 1); });
	});

	// Submit booking
	var submitBtn = document.getElementById(wid + '_submit');
	if (submitBtn) {
		submitBtn.addEventListener('click', function() {
			submitBtn.disabled = true;
			submitBtn.textContent = <?php echo json_encode( __( 'Processing…', 'boat-booking-core' ) ); ?>;
			widget.querySelector('.bbc-pkg-booking-error').style.display = 'none';

			var grandTotal = selected.durationPrice + selected.addonsTotal;
			var body = new URLSearchParams({
				action:          'bbc_create_package_booking',
				nonce:           widget.dataset.nonce,
				package_id:      widget.dataset.packageId,
				duration_label:  selected.durationLabel,
				duration_hours:  selected.durationHours,
				start_date:      selected.startDate,
				end_date:        selected.endDate,
				guests:          selected.guests,
				guest_name:      selected.name,
				guest_email:     selected.email,
				guest_phone:     selected.phone,
				notes:           selected.notes,
				total_price:     grandTotal,
				payment_method:  selected.paymentMethod,
				selected_addons: JSON.stringify(selected.addons),
				addons_total:    selected.addonsTotal,
			});

			fetch(widget.dataset.ajax, { method: 'POST', body: body, headers: {'Content-Type': 'application/x-www-form-urlencoded'} })
				.then(function(r) { return r.json(); })
				.then(function(data) {
					if (data.success) {
						var ref = data.data.reference || '';
						var redirect = data.data.redirect || '';
						if (redirect) { window.location.href = redirect; return; }
						widget.querySelector('.bbc-pkg-final-reference').textContent = ref;
						widget.querySelector('.bbc-pkg-booking-success').style.display = '';
						submitBtn.style.display = 'none';
						widget.querySelector('.bbc-pkg-prev-step').style.display = 'none';
						if (widget.dataset.thankyou && widget.dataset.thankyou !== '') {
							setTimeout(function() {
								window.location.href = widget.dataset.thankyou + (widget.dataset.thankyou.indexOf('?') > -1 ? '&' : '?') + 'booking_ref=' + encodeURIComponent(ref);
							}, 2500);
						}
					} else {
						var errEl = widget.querySelector('.bbc-pkg-booking-error');
						errEl.textContent = (data.data && data.data.message) ? data.data.message : <?php echo json_encode( __( 'An error occurred. Please try again.', 'boat-booking-core' ) ); ?>;
						errEl.style.display = '';
						submitBtn.disabled = false;
						submitBtn.textContent = <?php echo json_encode( __( 'Complete Booking', 'boat-booking-core' ) ); ?>;
					}
				})
				.catch(function() {
					var errEl = widget.querySelector('.bbc-pkg-booking-error');
					errEl.textContent = <?php echo json_encode( __( 'Network error. Please try again.', 'boat-booking-core' ) ); ?>;
					errEl.style.display = '';
					submitBtn.disabled = false;
					submitBtn.textContent = <?php echo json_encode( __( 'Complete Booking', 'boat-booking-core' ) ); ?>;
				});
		});
	}
})();
</script>
