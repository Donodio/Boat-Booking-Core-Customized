<?php
/**
 * Booking Form Template
 * 
 * This template can be overridden by copying it to:
 * your-theme/boat-booking-core/booking-form.php
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Safety check - ensure we have required variables
if (empty($boat_id) || empty($widget_id)) {
	return '<div class="bbc-booking-error">Booking form requires a valid boat.</div>';
}

// Variables available: $boat_id, $lowest_hourly, $lowest_daily, $lowest_weekly, $max_guests, $widget_id
$general_settings  = get_option( 'bbc_general_settings', array() );
$bbc_addons_timing = isset( $general_settings['addons_timing'] ) ? $general_settings['addons_timing'] : 'during_booking';
?>

<div class="bbc-booking-widget" id="<?php echo esc_attr($widget_id); ?>"
	data-boat-id="<?php echo esc_attr($boat_id); ?>">

	<!-- Progress Steps -->
	<div class="bbc-booking-steps">
		<div class="bbc-step active" data-step="1">
			<span class="bbc-step-number">1</span>
			<span class="bbc-step-label"><?php _e('Select Date', 'boat-booking-core'); ?></span>
		</div>
		<div class="bbc-step" data-step="2">
			<span class="bbc-step-number">2</span>
			<span class="bbc-step-label"><?php _e('Your Details', 'boat-booking-core'); ?></span>
		</div>
		<div class="bbc-step" data-step="3">
			<span class="bbc-step-number">3</span>
			<span class="bbc-step-label"><?php _e('Confirm', 'boat-booking-core'); ?></span>
		</div>
	</div>

	<!-- Booking Mode Notice -->
	<?php
	$booking_mode = get_post_meta($boat_id, '_bbc_booking_mode', true);
	if (empty($booking_mode)) {
		$booking_mode = 'instant';
	}
	?>
	<?php if ($booking_mode === 'instant'): ?>
		<div class="bbc-booking-mode-notice bbc-mode-instant">
			<span class="bbc-mode-icon">✓</span>
			<span class="bbc-mode-text"><?php _e('Instant Booking - Pay Now', 'boat-booking-core'); ?></span>
		</div>
	<?php else: ?>
		<div class="bbc-booking-mode-notice bbc-mode-manual">
			<span class="bbc-mode-icon">⏱</span>
			<span class="bbc-mode-text"><?php _e('Request Booking - Await Approval', 'boat-booking-core'); ?></span>
		</div>
	<?php endif; ?>

	<!-- Step 1: Date Selection -->
	<div class="bbc-booking-step-content active" data-step="1">
		<h3 class="bbc-step-title"><?php _e('Choose Your Booking', 'boat-booking-core'); ?></h3>

		<?php
		// Fetch new pricing structures
		$hourly_pricing = get_post_meta($boat_id, '_bbc_hourly_pricing', true);
		$daily_pricing = get_post_meta($boat_id, '_bbc_daily_pricing', true);
		$weekly_pricing = get_post_meta($boat_id, '_bbc_weekly_pricing', true);

		// Initialize lowest prices
		$lowest_hourly = 0;
		$lowest_daily = 0;
		$lowest_weekly = 0;
		$lowest_by_duration = array();

		// 1. Calculate Lowest Hourly
		if (!empty($hourly_pricing) && is_array($hourly_pricing)) {
			foreach ($hourly_pricing as $month => $days) {
				if (is_array($days)) {
					foreach ($days as $day_key => $day_data) {
						if (empty($day_data['enabled']))
							continue;
						if (isset($day_data['slots']) && is_array($day_data['slots'])) {
							foreach ($day_data['slots'] as $slot) {
								if (isset($slot['price']) && $slot['price'] !== '') {
									$p = floatval($slot['price']);
									$dur = isset($slot['duration']) ? $slot['duration'] : '';

									if ($lowest_hourly === 0 || $p < $lowest_hourly)
										$lowest_hourly = $p;

									if ($dur && (!isset($lowest_by_duration[$dur]) || $p < $lowest_by_duration[$dur])) {
										$lowest_by_duration[$dur] = $p;
									}
								}
							}
						}
					}
				}
			}
		}

		// 2. Calculate Lowest Daily
		if (!empty($daily_pricing) && is_array($daily_pricing)) {
			foreach ($daily_pricing as $month => $dates) {
				if (is_array($dates)) {
					foreach ($dates as $date => $price) {
						$p = floatval($price);
						if ($p > 0) {
							if ($lowest_daily === 0 || $p < $lowest_daily)
								$lowest_daily = $p;
						}
					}
				}
			}
		}

		// 3. Calculate Lowest Weekly
		$available_weeks = array();
		if (!empty($weekly_pricing) && is_array($weekly_pricing)) {
			foreach ($weekly_pricing as $month => $vals) {
				if (is_numeric($vals)) {
					$vals = array(1 => $vals);
				}
				if (is_array($vals)) {
					foreach ($vals as $wk => $p) {
						$p = floatval($p);
						if ($p > 0) {
							if (!isset($available_weeks[$wk]) || $p < $available_weeks[$wk]) {
								$available_weeks[$wk] = $p;
							}
						}
					}
				}
			}
		}
		$lowest_weekly = isset($available_weeks[1]) ? $available_weeks[1] : (count($available_weeks) > 0 ? min($available_weeks) : 0);

		// Fallbacks (if any old data or manual override needed, though we removed old fields)
		// We'll trust the new data structures.
		
		$has_hourly = $lowest_hourly > 0 || (isset($lowest_hourly) && $lowest_hourly === 0.0 && !empty($hourly_pricing));
		$has_daily = $lowest_daily > 0;
		$has_weekly = $lowest_weekly > 0;

		// Debug Data
		echo '<!-- BBC DEBUG: Hourly Items: ' . (is_array($hourly_pricing) ? count($hourly_pricing) : 0) . ' -->';
		if (is_array($hourly_pricing) && !empty($hourly_pricing)) {
			echo '<!-- BBC DEBUG: First Month: ' . key($hourly_pricing) . ' -->';
		}
		?>
		<?php if ($has_hourly || $has_daily || $has_weekly): ?>
			<!-- Booking Type Selector -->
			<div class="bbc-booking-types">
				<?php if ($has_hourly): ?>
					<div class="bbc-type-option active" data-type="hourly">
						<input type="radio" name="<?php echo esc_attr($widget_id); ?>_booking_type"
							id="<?php echo esc_attr($widget_id); ?>_type_hourly" value="hourly" checked>
						<label for="<?php echo esc_attr($widget_id); ?>_type_hourly">
							<span class="bbc-type-icon">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
									stroke-width="2">
									<circle cx="12" cy="12" r="10"></circle>
									<polyline points="12 6 12 12 16 14"></polyline>
								</svg>
							</span>
							<span class="bbc-type-name"><?php _e('Hourly', 'boat-booking-core'); ?></span>
							<span class="bbc-type-price"><?php _e('from', 'boat-booking-core'); ?>
								$<?php echo number_format($lowest_hourly); ?></span>
						</label>
					</div>
				<?php endif; ?>
				<?php if ($has_daily): ?>
					<div class="bbc-type-option<?php echo !$has_hourly ? ' active' : ''; ?>" data-type="daily">
						<input type="radio" name="<?php echo esc_attr($widget_id); ?>_booking_type"
							id="<?php echo esc_attr($widget_id); ?>_type_daily" value="daily" <?php echo !$has_hourly ? 'checked' : ''; ?>>
						<label for="<?php echo esc_attr($widget_id); ?>_type_daily">
							<span class="bbc-type-icon">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
									stroke-width="2">
									<circle cx="12" cy="12" r="5"></circle>
									<line x1="12" y1="1" x2="12" y2="3"></line>
									<line x1="12" y1="21" x2="12" y2="23"></line>
									<line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
									<line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
									<line x1="1" y1="12" x2="3" y2="12"></line>
									<line x1="21" y1="12" x2="23" y2="12"></line>
									<line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
									<line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
								</svg>
							</span>
							<span class="bbc-type-name"><?php _e('Daily', 'boat-booking-core'); ?></span>
							<span class="bbc-type-price"><?php _e('from', 'boat-booking-core'); ?>
								$<?php echo number_format($lowest_daily); ?>/day</span>
						</label>
					</div>
				<?php endif; ?>
				<?php if ($has_weekly): ?>
					<div class="bbc-type-option" data-type="weekly">
						<input type="radio" name="<?php echo esc_attr($widget_id); ?>_booking_type"
							id="<?php echo esc_attr($widget_id); ?>_type_weekly" value="weekly">
						<label for="<?php echo esc_attr($widget_id); ?>_type_weekly">
							<span class="bbc-type-icon">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
									stroke-width="2">
									<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
									<line x1="16" y1="2" x2="16" y2="6"></line>
									<line x1="8" y1="2" x2="8" y2="6"></line>
									<line x1="3" y1="10" x2="21" y2="10"></line>
								</svg>
							</span>
							<span class="bbc-type-name"><?php _e('Weekly', 'boat-booking-core'); ?></span>
							<span class="bbc-type-price"><?php _e('from', 'boat-booking-core'); ?>
								$<?php echo number_format($lowest_weekly); ?>/wk</span>
						</label>
					</div>
				<?php endif; ?>
			</div>

			<?php
			// Dynamic Hourly Options from Data
			$available_durations = array(); // [duration] => min_price
		
			// Half day flags
			$has_half_day_am = false;
			$min_half_day_am = 0;
			$has_half_day_pm = false;
			$min_half_day_pm = 0;

			if (!empty($hourly_pricing) && is_array($hourly_pricing)) {
				foreach ($hourly_pricing as $month => $days) {
					if (is_array($days))
						foreach ($days as $day_data) {
							if (empty($day_data['enabled']))
								continue;
							if (!empty($day_data['slots']) && is_array($day_data['slots'])) {
								foreach ($day_data['slots'] as $slot) {
									if (empty($slot['price']))
										continue;
									$d = $slot['duration'];
									$p = floatval($slot['price']);

									if ($d === 'morning_half' || $d === 'half_day_am') {
										$has_half_day_am = true;
										if ($min_half_day_am === 0 || $p < $min_half_day_am)
											$min_half_day_am = $p;
									} elseif ($d === 'evening_half' || $d === 'half_day_pm') {
										$has_half_day_pm = true;
										if ($min_half_day_pm === 0 || $p < $min_half_day_pm)
											$min_half_day_pm = $p;
									} else {
										$d_float = floatval($d);
										if ($d_float > 0) {
											if (!isset($available_durations[$d_float]) || $p < $available_durations[$d_float]) {
												$available_durations[$d_float] = $p;
											}
										}
									}
								}
							}
						}
				}
			}
			ksort($available_durations);
			?>

			<?php if ($has_hourly): ?>
				<!-- Hourly Duration Options -->
				<div class="bbc-duration-options bbc-duration-hourly active"
					id="<?php echo esc_attr($widget_id); ?>_hourly_options">
					<label><?php _e('Duration', 'boat-booking-core'); ?></label>
					<div class="bbc-duration-grid">
						<?php foreach ($available_durations as $hours => $price): ?>
							<button type="button" class="bbc-duration-btn" data-hours="<?php echo esc_attr($hours); ?>"
								data-rate="<?php echo esc_attr($price); ?>">
								<span class="dur-hours"><?php echo $hours; ?> Hours</span>
								<span class="bbc-dur-price"><?php _e('from', 'boat-booking-core'); ?>
									<strong>$<?php echo number_format($price); ?></strong></span>
							</button>
						<?php endforeach; ?>

						<?php if ($has_half_day_am): ?>
							<button type="button" class="bbc-duration-btn" data-hours="half_day_am"
								data-rate="<?php echo esc_attr($min_half_day_am); ?>" data-is-half-day="true">
								<span class="dur-hours">Half Day AM</span>
								<span class="bbc-dur-price"><?php _e('from', 'boat-booking-core'); ?>
									<strong>$<?php echo number_format($min_half_day_am); ?></strong></span>
							</button>
						<?php endif; ?>

						<?php if ($has_half_day_pm): ?>
							<button type="button" class="bbc-duration-btn" data-hours="half_day_pm"
								data-rate="<?php echo esc_attr($min_half_day_pm); ?>" data-is-half-day="true">
								<span class="dur-hours">Half Day PM</span>
								<span class="bbc-dur-price"><?php _e('from', 'boat-booking-core'); ?>
									<strong>$<?php echo number_format($min_half_day_pm); ?></strong></span>
							</button>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<!-- Half Day Session Selector (Hidden by default, shown via JS) -->
			<div class="bbc-session-selector" id="<?php echo esc_attr($widget_id); ?>_session_selector"
				style="display: none;">
				<label><?php _e('Select Session', 'boat-booking-core'); ?></label>
				<div class="bbc-session-options">
					<button type="button" class="bbc-session-btn active" data-session="morning">
						<span class="session-label">Morning</span>
					</button>
					<button type="button" class="bbc-session-btn" data-session="afternoon">
						<span class="session-label">Afternoon</span>
					</button>
				</div>
			</div>

			<?php if ($has_daily): ?>
				<!-- Daily Duration Options -->
				<div class="bbc-duration-options bbc-duration-daily" id="<?php echo esc_attr($widget_id); ?>_daily_options">
					<label><?php _e('Duration', 'boat-booking-core'); ?></label>
					<div class="bbc-duration-grid">
						<button type="button" class="bbc-duration-btn" data-hours="24"
							data-rate="<?php echo esc_attr($lowest_daily); ?>" data-is-full-day="true">
							<span class="dur-hours">Full Day</span>
							<span class="bbc-dur-price"><strong>$<?php echo number_format($lowest_daily); ?></strong></span>
						</button>
					</div>
				</div>
			<?php endif; ?>

			<?php if ($has_weekly): ?>
				<!-- Weekly Duration Options -->
				<div class="bbc-duration-options bbc-duration-weekly" id="<?php echo esc_attr($widget_id); ?>_weekly_options">
					<label><?php _e('Duration', 'boat-booking-core'); ?></label>
					<div class="bbc-duration-grid">
						<?php
						ksort($available_weeks);
						foreach ($available_weeks as $wk => $p):
							$hours = $wk * 168;
							?>
							<button type="button" class="bbc-duration-btn" data-hours="<?php echo esc_attr($hours); ?>"
								data-rate="<?php echo esc_attr($p); ?>" data-weeks="<?php echo esc_attr($wk); ?>">
								<span class="dur-hours"><?php echo $wk; ?> Week<?php echo $wk > 1 ? 's' : ''; ?></span>
								<span class="bbc-dur-price"><strong>$<?php echo number_format($p); ?></strong></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		<?php else: ?>
			<div class="bbc-no-availability">
				<p><?php _e('No availability configured for this boat.', 'boat-booking-core'); ?></p>
				<?php if (current_user_can('edit_posts')): ?>
					<p><small><?php _e('Admin: Please configure pricing in the boat settings.', 'boat-booking-core'); ?></small>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<!-- Date Selection Container -->
		<div class="bbc-date-selection-container">

			<!-- Hourly: Price Card Calendar -->
			<div class="bbc-date-section bbc-hourly-date-section active" data-booking-type="hourly">
				<h4><?php _e('Select Date & Time', 'boat-booking-core'); ?></h4>
				<div class="bbc-price-calendar-wrapper" id="<?php echo esc_attr($widget_id); ?>_hourly_calendar">
					<!-- Price card calendar rendered by JS -->
				</div>
				<div class="bbc-time-picker-wrapper" id="<?php echo esc_attr($widget_id); ?>_hourly_time_container"
					style="display: none;">
					<label><?php _e('Select Time', 'boat-booking-core'); ?></label>
					<div class="bbc-time-picker-grid">
						<!-- Time slots will be dynamically generated -->
					</div>
				</div>
				<input type="hidden" class="bbc-date-input bbc-datetime-picker"
					id="<?php echo esc_attr($widget_id); ?>_hourly_date">
			</div>

			<!-- Daily: Price Card Calendar -->
			<div class="bbc-date-section bbc-daily-date-section" data-booking-type="daily">
				<h4><?php _e('Select Dates', 'boat-booking-core'); ?></h4>
				<div class="bbc-price-calendar-wrapper" id="<?php echo esc_attr($widget_id); ?>_daily_calendar">
					<!-- Price card calendar rendered by JS -->
				</div>
				<div class="bbc-range-summary" id="<?php echo esc_attr($widget_id); ?>_daily_summary">
					<span class="bbc-range-days">0 days selected</span>
				</div>
				<input type="hidden" class="bbc-date-input bbc-range-start"
					id="<?php echo esc_attr($widget_id); ?>_daily_start">
				<input type="hidden" class="bbc-date-input bbc-range-end"
					id="<?php echo esc_attr($widget_id); ?>_daily_end">
			</div>

			<!-- Weekly: Price Card Calendar -->
			<div class="bbc-date-section bbc-weekly-date-section" data-booking-type="weekly">
				<h4><?php _e('Select Week Start', 'boat-booking-core'); ?></h4>
				<div class="bbc-price-calendar-wrapper" id="<?php echo esc_attr($widget_id); ?>_weekly_calendar">
					<!-- Price card calendar rendered by JS -->
				</div>
				<div class="bbc-weekly-info">
					<span class="bbc-weekly-badge"><?php _e('Weekly Rentals', 'boat-booking-core'); ?></span>
				</div>
				<input type="hidden" id="<?php echo esc_attr($widget_id); ?>_weekly_start">
				<input type="hidden" id="<?php echo esc_attr($widget_id); ?>_weekly_end">
			</div>

		</div>

		<!-- Guest Selection -->
		<div class="bbc-guests-section">
			<label
				for="<?php echo esc_attr($widget_id); ?>_guests"><?php _e('Number of Guests', 'boat-booking-core'); ?></label>
			<select class="bbc-guests-select" id="<?php echo esc_attr($widget_id); ?>_guests">
				<?php for ($i = 1; $i <= ($max_guests ? $max_guests : 12); $i++): ?>
					<option value="<?php echo $i; ?>">
						<?php echo $i . ' ' . _n('Guest', 'Guests', $i, 'boat-booking-core'); ?>
					</option>
				<?php endfor; ?>
			</select>
		</div>

		<!-- Price Summary -->
		<div class="bbc-price-summary-box" id="<?php echo esc_attr($widget_id); ?>_price_box">
			<div class="bbc-summary-row">
				<span><?php _e('Duration:', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-duration">-</span>
			</div>
			<div class="bbc-summary-row bbc-total-row">
				<span><?php _e('Total:', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-total">$0.00</span>
			</div>
		</div>

		<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-next-step"
			id="<?php echo esc_attr($widget_id); ?>_next1">
			<?php _e('Continue to Details', 'boat-booking-core'); ?>
		</button>
	</div>

	<!-- Step 2: Guest Details -->
	<div class="bbc-booking-step-content" data-step="2">
		<div class="bbc-field-group">
			<label for="<?php echo esc_attr($widget_id); ?>_name"><?php _e('Full Name', 'boat-booking-core'); ?>
				*</label>
			<input type="text" class="bbc-guest-name" id="<?php echo esc_attr($widget_id); ?>_name" required>
		</div>
		<div class="bbc-field-group">
			<label for="<?php echo esc_attr($widget_id); ?>_email"><?php _e('Email', 'boat-booking-core'); ?>
				*</label>
			<input type="email" class="bbc-guest-email" id="<?php echo esc_attr($widget_id); ?>_email" required>
		</div>
		<div class="bbc-field-group">
			<label for="<?php echo esc_attr($widget_id); ?>_phone"><?php _e('Phone', 'boat-booking-core'); ?></label>
			<input type="tel" class="bbc-guest-phone" id="<?php echo esc_attr($widget_id); ?>_phone">
		</div>
		<div class="bbc-field-group">
			<label for="<?php echo esc_attr($widget_id); ?>_notes"><?php _e('Notes', 'boat-booking-core'); ?></label>
			<textarea class="bbc-notes" id="<?php echo esc_attr($widget_id); ?>_notes" rows="3"></textarea>
		</div>

		<?php
		// Build display add-ons: global (filtered by boat's enabled IDs) + legacy per-boat add-ons
		$_bbc_global_addons = get_option( 'bbc_global_addons', array() );
		$_bbc_enabled_ids   = get_post_meta( $boat_id, '_bbc_enabled_addon_ids', true );
		if ( ! is_array( $_bbc_enabled_ids ) ) $_bbc_enabled_ids = array();
		$_bbc_legacy_addons = get_post_meta( $boat_id, '_bbc_addons', true );
		if ( ! is_array( $_bbc_legacy_addons ) ) $_bbc_legacy_addons = array();

		$bbc_addons = array();
		foreach ( $_bbc_global_addons as $_cat ) {
			if ( empty( $_cat['items'] ) ) continue;
			$_items = array_values( array_filter( $_cat['items'], function( $i ) use ( $_bbc_enabled_ids ) {
				return ! empty( $i['id'] ) && in_array( $i['id'], $_bbc_enabled_ids, true );
			} ) );
			if ( ! empty( $_items ) ) {
				$bbc_addons[] = array( 'category' => $_cat['category'], 'items' => $_items );
			}
		}
		foreach ( $_bbc_legacy_addons as $_cat ) {
			$bbc_addons[] = $_cat;
		}

		if ( $bbc_addons_timing !== 'post_booking' && ! empty( $bbc_addons ) ):
		?>
		<!-- Add-ons Section -->
		<div class="bbc-addons-wrapper">
			<button type="button" class="bbc-addons-toggle">
				<span class="bbc-addons-toggle-icon">＋</span>
				<span class="bbc-addons-toggle-label"><?php _e('Add Optional Extras', 'boat-booking-core'); ?></span>
				<span class="bbc-addons-count-chip" style="display:none;"></span>
			</button>
			<div class="bbc-addons-panel" style="display:none;">
				<?php foreach ( $bbc_addons as $cat_idx => $category ):
					if ( empty( $category['category'] ) || empty( $category['items'] ) ) continue;
				?>
				<div class="bbc-addon-category-block">
					<button type="button" class="bbc-category-toggle">
						<span><?php echo esc_html( $category['category'] ); ?></span>
						<span class="bbc-cat-chevron">&#9660;</span>
					</button>
					<div class="bbc-category-items">
						<?php foreach ( $category['items'] as $item_idx => $item ):
							if ( empty( $item['name'] ) ) continue;
							$item_price      = floatval( $item['price'] ?? 0 );
							$item_price_type = sanitize_key( $item['price_type'] ?? 'fixed' );
							$item_desc       = ! empty( $item['description'] ) ? $item['description'] : '';
							switch ( $item_price_type ) {
								case 'per_person': $price_label = __( 'per person', 'boat-booking-core' ); break;
								case 'per_hour':   $price_label = __( 'per hour', 'boat-booking-core' ); break;
								case 'per_day':    $price_label = __( 'per day', 'boat-booking-core' ); break;
								default:           $price_label = __( 'per booking', 'boat-booking-core' ); break;
							}
						?>
						<label class="bbc-addon-row">
							<input type="checkbox" class="bbc-addon-checkbox"
								data-addon-name="<?php echo esc_attr( $item['name'] ); ?>"
								data-addon-price="<?php echo esc_attr( $item_price ); ?>"
								data-addon-price-type="<?php echo esc_attr( $item_price_type ); ?>"
								data-addon-cat="<?php echo esc_attr( $category['category'] ); ?>">
							<span class="bbc-addon-info">
								<span class="bbc-addon-name"><?php echo esc_html( $item['name'] ); ?></span>
								<?php if ( $item_desc ) : ?>
								<span class="bbc-addon-desc"><?php echo esc_html( $item_desc ); ?></span>
								<?php endif; ?>
							</span>
							<span class="bbc-addon-price-tag">
								$<?php echo number_format( $item_price, 2 ); ?>
								<small><?php echo esc_html( $price_label ); ?></small>
							</span>
						</label>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<div class="bbc-nav-row">
			<button type="button"
				class="bbc-btn bbc-btn-outline bbc-btn-prev-step"><?php _e('Back', 'boat-booking-core'); ?></button>
			<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-next-step"
				id="<?php echo esc_attr($widget_id); ?>_next2"><?php _e('Review Booking', 'boat-booking-core'); ?></button>
		</div>
	</div>

	<!-- Step 3: Confirmation -->
	<div class="bbc-booking-step-content" data-step="3">

		<!-- Booking Summary Card -->
		<div class="bbc-summary-card">
			<div class="bbc-summary-card-title"><?php _e('Booking Summary', 'boat-booking-core'); ?></div>
			<div class="bbc-summary-line">
				<span class="bbc-summary-label"><?php _e('Dates', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-value bbc-summary-dates"></span>
			</div>
			<div class="bbc-summary-line">
				<span class="bbc-summary-label"><?php _e('Guests', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-value bbc-summary-guests"></span>
			</div>
			<div class="bbc-summary-line">
				<span class="bbc-summary-label"><?php _e('Base price', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-value bbc-summary-base-price"></span>
			</div>
			<div class="bbc-summary-line bbc-addons-summary-row" style="display:none;">
				<span class="bbc-summary-label"><?php _e('Add-ons', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-value bbc-summary-addons-total"></span>
			</div>
			<div class="bbc-summary-divider"></div>
			<div class="bbc-summary-line bbc-summary-total-row">
				<span class="bbc-summary-label"><?php _e('Total', 'boat-booking-core'); ?></span>
				<span class="bbc-summary-value bbc-summary-total"></span>
			</div>
		</div>

		<?php if ($booking_mode === 'instant'): ?>
		<!-- Payment Method -->
		<div class="bbc-payment-method-section">
			<div class="bbc-payment-method-title"><?php _e('Pay with', 'boat-booking-core'); ?></div>
			<div class="bbc-payment-options">
			<?php
				$_bbc_gw = bbc_get_enabled_gateways();
				$_bbc_gw_first = ! empty( $_bbc_gw['stripe'] ) ? 'stripe' : ( ! empty( $_bbc_gw['paypal'] ) ? 'paypal' : 'manual' );
			?>

				<?php if ( ! empty( $_bbc_gw['stripe'] ) ) : ?>
				<label class="bbc-payment-card">
					<input type="radio" name="<?php echo esc_attr($widget_id); ?>_payment_method" value="stripe" <?php echo $_bbc_gw_first === 'stripe' ? 'checked' : ''; ?>>
					<span class="bbc-payment-card-inner">
						<span class="bbc-payment-logo">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60" width="38" height="38"><rect width="60" height="60" rx="9" fill="#635BFF"/><path d="M30.4 22c-2.1 0-4.4.9-4.4 3.5 0 5.2 7.2 3.8 7.2 6.5 0 1.4-1.3 1.9-2.9 1.9-2.1 0-3.9-.8-3.9-.8v3.1s1.7.7 4.1.7c2.6 0 5-.9 5-4.1 0-5.3-7.2-3.8-7.2-6.5 0-1.2 1.2-1.7 2.6-1.7 1.7 0 3.4.7 3.4.7v-3s-1.6-.3-3.9-.3z" fill="#fff"/></svg>
						</span>
						<span class="bbc-payment-card-label">
							<strong><?php _e('Credit / Debit Card', 'boat-booking-core'); ?></strong>
							<small>Visa, Mastercard, Amex &amp; more</small>
						</span>
						<span class="bbc-payment-card-check">&#10003;</span>
					</span>
				</label>
				<?php endif; ?>

				<?php if ( ! empty( $_bbc_gw['paypal'] ) ) : ?>
				<label class="bbc-payment-card">
					<input type="radio" name="<?php echo esc_attr($widget_id); ?>_payment_method" value="paypal" <?php echo $_bbc_gw_first === 'paypal' ? 'checked' : ''; ?>>
					<span class="bbc-payment-card-inner">
						<span class="bbc-payment-logo">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60" width="38" height="38"><rect width="60" height="60" rx="9" fill="#fff" stroke="#e5e7eb" stroke-width="1.5"/><path d="M38 18.8c1 1.2 1.4 2.8 1.1 4.7-.7 4.7-3.1 6.4-7 6.4h-1.7c-.5 0-1 .4-1.1.9l-1.2 7.2H25c-.4 0-.6-.3-.6-.7l2.5-15.8c.2-.9.9-1.6 1.8-1.6H35c1.3 0 2.3.3 3 1z" fill="#009cde"/><path d="M41.5 15.8c.6 1 .9 2.2.7 3.7-.7 5-3.4 7-7.9 7h-1.1c-.6 0-1.2.5-1.3 1.1l-1.4 8.5h-3.3c-.4 0-.6-.3-.5-.8l2.7-16.8c.2-1 1-1.7 2-1.7h6.4c1.6 0 2.7.4 3.2 1z" fill="#003087"/></svg>
						</span>
						<span class="bbc-payment-card-label">
							<strong>PayPal</strong>
							<small><?php _e('Pay with your PayPal account', 'boat-booking-core'); ?></small>
						</span>
						<span class="bbc-payment-card-check">&#10003;</span>
					</span>
				</label>
				<?php endif; ?>

				<?php if ( ! empty( $_bbc_gw['manual'] ) ) : ?>
				<label class="bbc-payment-card">
					<input type="radio" name="<?php echo esc_attr($widget_id); ?>_payment_method" value="manual" <?php echo $_bbc_gw_first === 'manual' ? 'checked' : ''; ?>>
					<span class="bbc-payment-card-inner">
						<span class="bbc-payment-logo bbc-payment-logo-manual">
							<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 60" width="38" height="38"><rect width="60" height="60" rx="9" fill="#f4f4f5"/><rect x="14" y="20" width="32" height="22" rx="3" fill="#d4d4d8"/><rect x="14" y="26" width="32" height="5" fill="#a1a1aa"/><rect x="18" y="35" width="10" height="3" rx="1.5" fill="#71717a"/></svg>
						</span>
						<span class="bbc-payment-card-label">
							<strong><?php _e('Pay at Location', 'boat-booking-core'); ?></strong>
							<small><?php _e('Pay in person on the day', 'boat-booking-core'); ?></small>
						</span>
						<span class="bbc-payment-card-check">&#10003;</span>
					</span>
				</label>
				<?php endif; ?>

			</div>
		</div>
		<?php endif; ?>

		<p class="bbc-note"><?php _e('You will receive a confirmation email after booking.', 'boat-booking-core'); ?></p>

		<div class="bbc-nav-row">
			<button type="button" class="bbc-btn bbc-btn-outline bbc-btn-prev-step"><?php _e('Back', 'boat-booking-core'); ?></button>
			<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-complete" id="<?php echo esc_attr($widget_id); ?>_complete">
				<?php if ($booking_mode === 'instant'): ?>
					<?php _e('Pay & Book Now', 'boat-booking-core'); ?>
				<?php else: ?>
					<?php _e('Confirm Booking', 'boat-booking-core'); ?>
				<?php endif; ?>
			</button>
		</div>
	</div>	<!-- Success -->
	<div class="bbc-success-message" style="display: none;">
		<div class="bbc-success-icon">✓</div>
		<h3><?php _e('Booking Received!', 'boat-booking-core'); ?></h3>
		<p><?php _e('Check your email for confirmation.', 'boat-booking-core'); ?></p>
		<p><?php _e('Reference:', 'boat-booking-core'); ?> <strong class="bbc-ref"></strong></p>
	</div>

	<?php
	$blocked_dates = \BoatBookingCore\Models\BookingEngine::get_blocked_dates_for_js( $boat_id );
	?>
	<div class="bbc-booking-data" data-boat-id="<?php echo esc_attr($boat_id); ?>"
		data-price-hour="<?php echo esc_attr($lowest_hourly); ?>"
		data-price-day="<?php echo esc_attr($lowest_daily); ?>"
		data-price-week="<?php echo esc_attr($lowest_weekly); ?>"
		data-hourly-pricing="<?php echo htmlspecialchars(json_encode($hourly_pricing), ENT_QUOTES, 'UTF-8'); ?>"
		data-daily-pricing="<?php echo htmlspecialchars(json_encode($daily_pricing), ENT_QUOTES, 'UTF-8'); ?>"
		data-weekly-pricing="<?php echo htmlspecialchars(json_encode($weekly_pricing), ENT_QUOTES, 'UTF-8'); ?>"
		data-blocked-dates="<?php echo htmlspecialchars(json_encode($blocked_dates), ENT_QUOTES, 'UTF-8'); ?>"
		data-min-hours="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_min_rental_hours', true) ?: 1); ?>"
		data-min-days="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_min_rental_days', true) ?: 1); ?>"
		data-booking-mode="<?php echo esc_attr($booking_mode); ?>"
		data-half-day-morning-start="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_half_day_morning_start', true) ?: '07:00'); ?>"
		data-half-day-morning-end="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_half_day_morning_end', true) ?: '13:00'); ?>"
		data-half-day-afternoon-start="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_half_day_afternoon_start', true) ?: '13:00'); ?>"
		data-half-day-afternoon-end="<?php echo esc_attr(get_post_meta($boat_id, '_bbc_half_day_afternoon_end', true) ?: '20:00'); ?>">
	</div>
</div>
<style>
	.bbc-dur-price strong {
		color: #1e73be;
		white-space: nowrap;
	}

	.bbc-dur-price {
		display: block;
	}

	/* Ensure duration buttons look good */
	.bbc-duration-grid {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
		gap: 10px;
	}
</style>