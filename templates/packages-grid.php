<?php
/**
 * Packages Grid Template
 * Used by the [bbc_packages] shortcode.
 *
 * Available variables: $packages (WP_Post[]), $atts (shortcode attributes)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Pre-load global addons once (not inside the loop)
$global_addons = get_option( 'bbc_global_addons', array() );

// Widget settings support: Elementor widget passes $widget_settings; shortcode uses defaults
$_ws_show_boats     = isset( $widget_settings ) ? ( $widget_settings['show_boats']     === 'yes' ) : true;
$_ws_show_features  = isset( $widget_settings ) ? ( $widget_settings['show_features']  === 'yes' ) : true;
$_ws_show_amenities = isset( $widget_settings ) ? ( $widget_settings['show_amenities'] === 'yes' ) : true;
$_ws_show_durations = isset( $widget_settings ) ? ( $widget_settings['show_durations'] === 'yes' ) : true;
$_ws_show_gallery   = isset( $widget_settings ) ? ( $widget_settings['show_gallery']   === 'yes' ) : true;
$_ws_cta_text       = isset( $widget_settings ) ? ( $widget_settings['cta_text'] ?: __( 'Book This Package', 'boat-booking-core' ) ) : __( 'Book This Package', 'boat-booking-core' );

// Difficulty labels
$_difficulty_labels = array(
	'easy'        => __( 'Easy', 'boat-booking-core' ),
	'moderate'    => __( 'Moderate', 'boat-booking-core' ),
	'adventurous' => __( 'Adventurous', 'boat-booking-core' ),
);
$_difficulty_colors = array(
	'easy'        => '#2e7d32',
	'moderate'    => '#e65100',
	'adventurous' => '#c62828',
);
?>
<div class="bbc-packages-grid"<?php if ( isset( $widget_settings ) ) : ?> style="grid-template-columns: repeat(var(--bbc-pkg-cols, 3), 1fr);"<?php endif; ?>>
	<?php if ( empty( $packages ) ) : ?>
		<p class="bbc-packages-empty"><?php _e( 'No packages available at this time.', 'boat-booking-core' ); ?></p>
	<?php else : ?>
		<?php foreach ( $packages as $package ) :
			$pkg_id       = $package->ID;
			$price        = floatval( get_post_meta( $pkg_id, '_bbc_pkg_price',    true ) );
			$discount     = floatval( get_post_meta( $pkg_id, '_bbc_pkg_discount', true ) );
			$label        = get_post_meta( $pkg_id, '_bbc_pkg_label',      true );
			$valid_from   = get_post_meta( $pkg_id, '_bbc_pkg_valid_from', true );
			$valid_to     = get_post_meta( $pkg_id, '_bbc_pkg_valid_to',   true );
			$features     = get_post_meta( $pkg_id, '_bbc_pkg_features',      true );
			$boat_ids     = get_post_meta( $pkg_id, '_bbc_pkg_boats',         true );
			$addon_ids    = get_post_meta( $pkg_id, '_bbc_pkg_addon_ids',     true );
			$durations    = get_post_meta( $pkg_id, '_bbc_pkg_durations',     true );
			$gallery_ids  = get_post_meta( $pkg_id, '_bbc_pkg_gallery',       true );
			$amenities    = get_post_meta( $pkg_id, '_bbc_pkg_amenities',     true );
			$location     = get_post_meta( $pkg_id, '_bbc_pkg_location',      true );
			$difficulty   = get_post_meta( $pkg_id, '_bbc_pkg_difficulty',    true );
			if ( ! is_array( $features ) )   $features   = array();
			if ( ! is_array( $boat_ids ) )   $boat_ids   = array();
			if ( ! is_array( $addon_ids ) )  $addon_ids  = array();
			if ( ! is_array( $durations ) )  $durations  = array();
			if ( ! is_array( $gallery_ids ) ) $gallery_ids = array();
			if ( ! is_array( $amenities ) )  $amenities  = array();

			// Original price before discount
			$original_price = 0;
			if ( $discount > 0 && $price > 0 ) {
				$original_price = round( $price / ( 1 - $discount / 100 ), 2 );
			}

			// Availability string
			$avail = '';
			if ( $valid_from && $valid_to ) {
				$avail = date_i18n( get_option( 'date_format' ), strtotime( $valid_from ) ) . ' – ' . date_i18n( get_option( 'date_format' ), strtotime( $valid_to ) );
			} elseif ( $valid_from ) {
				$avail = __( 'From', 'boat-booking-core' ) . ' ' . date_i18n( get_option( 'date_format' ), strtotime( $valid_from ) );
			}

			// Included add-on names
			$included_addons = array();
			foreach ( $global_addons as $cat ) {
				if ( empty( $cat['items'] ) ) continue;
				foreach ( $cat['items'] as $item ) {
					if ( in_array( $item['id'], $addon_ids, true ) ) {
						$included_addons[] = $item['name'];
					}
				}
			}

			$has_image = has_post_thumbnail( $pkg_id );
		?>
		<div class="bbc-package-card<?php echo $discount > 0 ? ' bbc-pkg-has-discount' : ''; ?>">

			<?php if ( $discount > 0 ) : ?>
				<div class="bbc-pkg-ribbon"><?php echo intval( $discount ); ?>% OFF</div>
			<?php endif; ?>

			<!-- Hero image / colour block -->
			<div class="bbc-pkg-hero<?php echo ! $has_image ? ' bbc-pkg-hero-plain' : ''; ?>">
				<?php if ( $has_image ) : ?>
					<?php echo get_the_post_thumbnail( $pkg_id, 'medium_large', array( 'class' => 'bbc-pkg-hero-img' ) ); ?>
				<?php endif; ?>
				<?php if ( $difficulty && isset( $_difficulty_labels[ $difficulty ] ) ) : ?>
					<div class="bbc-pkg-difficulty-badge" style="background:<?php echo esc_attr( $_difficulty_colors[ $difficulty ] ); ?>;">
						<?php echo esc_html( $_difficulty_labels[ $difficulty ] ); ?>
					</div>
				<?php endif; ?>
				<div class="bbc-pkg-hero-overlay">
					<?php if ( $label ) : ?>
						<span class="bbc-pkg-label"><?php echo esc_html( $label ); ?></span>
					<?php endif; ?>
					<h3 class="bbc-pkg-title"><?php echo esc_html( $package->post_title ); ?></h3>
					<?php if ( $location ) : ?>
						<p class="bbc-pkg-avail">
							<svg class="bbc-pkg-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 2a4 4 0 0 1 4 4c0 3-4 8-4 8S4 9 4 6a4 4 0 0 1 4-4z" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="6" r="1.5" stroke="currentColor" stroke-width="1.2"/></svg>
							<?php echo esc_html( $location ); ?>
						</p>
					<?php elseif ( $avail ) : ?>
						<p class="bbc-pkg-avail">
							<svg class="bbc-pkg-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2" y="3" width="12" height="11" rx="1.5" stroke="currentColor" stroke-width="1.4"/><path d="M5 1v3M11 1v3M2 7h12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
							<?php echo esc_html( $avail ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>

			<!-- Gallery strip -->
			<?php if ( $_ws_show_gallery && ! empty( $gallery_ids ) ) :
				$strip_ids = array_slice( $gallery_ids, 0, 4 );
			?>
				<div class="bbc-pkg-gallery-strip">
					<?php foreach ( $strip_ids as $gid ) :
						$img = wp_get_attachment_image_src( $gid, array( 80, 60 ) );
						if ( ! $img ) continue;
					?>
						<div class="bbc-pkg-gallery-thumb">
							<img src="<?php echo esc_url( $img[0] ); ?>" alt="" loading="lazy">
						</div>
					<?php endforeach; ?>
					<?php if ( count( $gallery_ids ) > 4 ) : ?>
						<div class="bbc-pkg-gallery-more">+<?php echo count( $gallery_ids ) - 4; ?></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<!-- Card body -->
			<div class="bbc-pkg-body">

				<?php if ( $package->post_excerpt || $package->post_content ) : ?>
					<p class="bbc-pkg-desc"><?php echo esc_html( $package->post_excerpt ?: wp_trim_words( $package->post_content, 22 ) ); ?></p>
				<?php endif; ?>

				<?php if ( $_ws_show_boats && ! empty( $boat_ids ) ) : ?>
					<div class="bbc-pkg-boats">
						<span class="bbc-pkg-section-label">
							<svg class="bbc-pkg-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1 11l2-5h10l2 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 11c0 1.1.9 2 2 2h6a2 2 0 0 0 2-2" stroke="currentColor" stroke-width="1.4"/><path d="M8 6V3M6 3h4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
							<?php _e( 'Included Boats', 'boat-booking-core' ); ?>
						</span>
						<div class="bbc-pkg-boat-row">
							<?php foreach ( $boat_ids as $bid ) :
								$boat = get_post( $bid );
								if ( ! $boat ) continue;
							?>
								<div class="bbc-pkg-boat-chip">
									<?php if ( has_post_thumbnail( $bid ) ) : ?>
										<?php echo get_the_post_thumbnail( $bid, array( 36, 36 ), array( 'class' => 'bbc-pkg-boat-avatar' ) ); ?>
									<?php else : ?>
										<span class="bbc-pkg-boat-avatar bbc-pkg-boat-avatar-placeholder">
											<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 17l3-8h12l3 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 17a3 3 0 0 0 6 0m0 0a3 3 0 0 0 6 0" stroke="currentColor" stroke-width="1.5"/></svg>
										</span>
									<?php endif; ?>
									<span class="bbc-pkg-boat-name"><?php echo esc_html( $boat->post_title ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $_ws_show_features && ! empty( $features ) ) : ?>
					<ul class="bbc-pkg-features">
						<?php foreach ( $features as $f ) : ?>
							<li>
								<span class="bbc-pkg-check">
									<svg viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
								</span>
								<?php echo esc_html( $f ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if ( $_ws_show_amenities && ! empty( $amenities ) ) :
					$amenity_icons = array(
						'catering' => '🍽️', 'open_bar' => '🍹', 'snacks' => '🥗', 'champagne' => '🥂', 'meals_included' => '🍱',
						'dj' => '🎧', 'live_music' => '🎵', 'sound_system' => '🔊', 'bluetooth' => '📶', 'projector' => '📽️',
						'snorkeling' => '🤿', 'kayaking' => '🛶', 'paddleboard' => '🏄', 'fishing' => '🎣', 'diving' => '🤿',
						'ac' => '❄️', 'jacuzzi' => '♨️', 'sun_beds' => '🌤️', 'crew_service' => '👨‍✈️', 'towels' => '🏊', 'wifi' => '📡',
						'life_jackets' => '🛟', 'first_aid' => '🩹', 'safety_equipment' => '⛑️', 'gps' => '🛰️',
					);
					$amenity_labels = array(
						'catering' => 'Catering', 'open_bar' => 'Open Bar', 'snacks' => 'Snacks', 'champagne' => 'Champagne', 'meals_included' => 'Meals',
						'dj' => 'DJ', 'live_music' => 'Live Music', 'sound_system' => 'Sound', 'bluetooth' => 'Bluetooth', 'projector' => 'Projector',
						'snorkeling' => 'Snorkeling', 'kayaking' => 'Kayaking', 'paddleboard' => 'Paddleboard', 'fishing' => 'Fishing', 'diving' => 'Diving',
						'ac' => 'A/C', 'jacuzzi' => 'Jacuzzi', 'sun_beds' => 'Sun Beds', 'crew_service' => 'Crew', 'towels' => 'Towels', 'wifi' => 'Wi-Fi',
						'life_jackets' => 'Life Jackets', 'first_aid' => 'First Aid', 'safety_equipment' => 'Safety', 'gps' => 'GPS',
					);
					$show_amenities = array_slice( $amenities, 0, 6 );
				?>
					<div class="bbc-pkg-amenities-row">
						<?php foreach ( $show_amenities as $amenity_key ) : ?>
							<span class="bbc-pkg-amenity-tag">
								<?php echo isset( $amenity_icons[ $amenity_key ] ) ? esc_html( $amenity_icons[ $amenity_key ] ) : '✓'; ?>
								<?php echo esc_html( $amenity_labels[ $amenity_key ] ?? ucfirst( str_replace( '_', ' ', $amenity_key ) ) ); ?>
							</span>
						<?php endforeach; ?>
						<?php if ( count( $amenities ) > 6 ) : ?>
							<span class="bbc-pkg-amenity-tag bbc-pkg-amenity-more">+<?php echo count( $amenities ) - 6; ?> more</span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $included_addons ) ) : ?>
					<div class="bbc-pkg-addons">
						<span class="bbc-pkg-section-label">
							<svg class="bbc-pkg-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="8" cy="8" r="6" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v6M5 8h6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
							<?php _e( 'Includes', 'boat-booking-core' ); ?>
						</span>
						<div class="bbc-pkg-addon-tags">
							<?php foreach ( $included_addons as $addon_name ) : ?>
								<span class="bbc-pkg-addon-tag"><?php echo esc_html( $addon_name ); ?></span>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

			</div><!-- /.bbc-pkg-body -->

			<!-- Footer: price + CTA -->
			<div class="bbc-pkg-footer">
				<?php if ( $_ws_show_durations && ! empty( $durations ) ) : ?>
					<div class="bbc-pkg-duration-pills">
						<?php foreach ( array_slice( $durations, 0, 3 ) as $dur ) :
							$h = floatval( $dur['hours'] ?? 0 );
							$p = floatval( $dur['price'] ?? 0 );
							$h_str = ( $h == intval( $h ) ) ? intval( $h ) : $h;
						?>
							<span class="bbc-pkg-dur-pill">
								<?php echo esc_html( $h_str ); ?>h
								<?php if ( $p > 0 ) : ?><span class="bbc-pkg-dur-pill-price"> · $<?php echo number_format( $p, 0 ); ?></span><?php endif; ?>
							</span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="bbc-pkg-footer-bottom">
					<div class="bbc-pkg-price-area">
						<?php if ( $original_price > 0 ) : ?>
							<span class="bbc-pkg-original-price">$<?php echo number_format( $original_price, 2 ); ?></span>
						<?php endif; ?>
						<?php if ( $price > 0 ) : ?>
							<div class="bbc-pkg-price">
								<span class="bbc-pkg-currency">$</span><?php echo number_format( $price, 0 ); ?>
							</div>
							<span class="bbc-pkg-per"><?php _e( 'from', 'boat-booking-core' ); ?></span>
						<?php elseif ( ! empty( $durations ) ) : ?>
							<div class="bbc-pkg-price">
								<span class="bbc-pkg-currency">$</span><?php echo number_format( floatval( $durations[0]['price'] ?? 0 ), 0 ); ?>
							</div>
							<span class="bbc-pkg-per"><?php _e( 'from', 'boat-booking-core' ); ?></span>
						<?php else : ?>
							<div class="bbc-pkg-price bbc-pkg-price-poa"><?php _e( 'POA', 'boat-booking-core' ); ?></div>
						<?php endif; ?>
					</div>
					<?php
						$_pkg_page_settings   = get_option( 'bbc_page_settings', array() );
						$_pkg_booking_page_id = ! empty( $_pkg_page_settings['package_booking_page'] ) ? intval( $_pkg_page_settings['package_booking_page'] ) : 0;
						$_pkg_cta_url         = $_pkg_booking_page_id
							? add_query_arg( 'bbc_package', $pkg_id, get_permalink( $_pkg_booking_page_id ) )
							: get_permalink( $pkg_id );
					?>
					<a href="<?php echo esc_url( $_pkg_cta_url ); ?>" class="bbc-pkg-cta">
						<?php echo esc_html( $_ws_cta_text ); ?>
						<svg viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 7h10M8 3l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				</div>
			</div>

		</div><!-- /.bbc-package-card -->
		<?php endforeach; ?>
	<?php endif; ?>
</div>

<style>
/* ── Grid layout ─────────────────────────────────────────────────────────── */
.bbc-packages-grid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
	gap: 32px;
}
.bbc-packages-empty {
	color: #888;
	font-style: italic;
	text-align: center;
	padding: 40px 0;
}

/* ── Card shell ──────────────────────────────────────────────────────────── */
.bbc-package-card {
	position: relative;
	background: #fff;
	border-radius: 18px;
	overflow: hidden;
	box-shadow: 0 2px 8px rgba(0,0,0,.06), 0 12px 32px rgba(0,0,0,.08);
	display: flex;
	flex-direction: column;
	transition: transform .2s ease, box-shadow .2s ease;
}
.bbc-package-card:hover {
	transform: translateY(-4px);
	box-shadow: 0 8px 24px rgba(0,0,0,.1), 0 24px 48px rgba(0,0,0,.1);
}

/* ── Discount ribbon ─────────────────────────────────────────────────────── */
.bbc-pkg-ribbon {
	position: absolute;
	top: 20px;
	right: -1px;
	background: #e63946;
	color: #fff;
	font-size: 11px;
	font-weight: 800;
	letter-spacing: .6px;
	padding: 5px 12px 5px 14px;
	border-radius: 2px 0 0 2px;
	z-index: 10;
	text-transform: uppercase;
	box-shadow: -2px 2px 6px rgba(0,0,0,.2);
}
.bbc-pkg-ribbon::after {
	content: '';
	position: absolute;
	right: 0;
	bottom: -6px;
	border-right: 6px solid #8b1a22;
	border-top: 6px solid transparent;
}

/* ── Hero image ──────────────────────────────────────────────────────────── */
.bbc-pkg-hero {
	position: relative;
	height: 220px;
	overflow: hidden;
	flex-shrink: 0;
}
.bbc-pkg-hero-plain {
	background: linear-gradient(135deg, #0a2540 0%, #0066cc 100%);
}
.bbc-pkg-hero-img {
	width: 100%;
	height: 100%;
	object-fit: cover;
	display: block;
	transition: transform .4s ease;
}
.bbc-package-card:hover .bbc-pkg-hero-img {
	transform: scale(1.04);
}
.bbc-pkg-hero-overlay {
	position: absolute;
	inset: 0;
	background: linear-gradient(to top, rgba(5,20,50,.82) 0%, rgba(5,20,50,.18) 55%, transparent 100%);
	display: flex;
	flex-direction: column;
	justify-content: flex-end;
	padding: 20px 22px;
}
.bbc-pkg-hero-plain .bbc-pkg-hero-overlay {
	background: none;
}
.bbc-pkg-label {
	display: inline-block;
	background: rgba(255,255,255,.18);
	backdrop-filter: blur(6px);
	border: 1px solid rgba(255,255,255,.3);
	color: #fff;
	font-size: 10px;
	font-weight: 700;
	letter-spacing: 1.2px;
	text-transform: uppercase;
	padding: 4px 10px;
	border-radius: 20px;
	margin-bottom: 8px;
	align-self: flex-start;
}
.bbc-pkg-title {
	font-size: 21px;
	font-weight: 700;
	color: #fff;
	margin: 0 0 6px;
	line-height: 1.25;
	text-shadow: 0 1px 4px rgba(0,0,0,.3);
}
.bbc-pkg-avail {
	display: flex;
	align-items: center;
	gap: 5px;
	font-size: 12px;
	color: rgba(255,255,255,.8);
	margin: 0;
}

/* ── Shared icon size ────────────────────────────────────────────────────── */
.bbc-pkg-icon {
	width: 14px;
	height: 14px;
	flex-shrink: 0;
	vertical-align: middle;
}

/* ── Body ────────────────────────────────────────────────────────────────── */
.bbc-pkg-body {
	padding: 22px 22px 14px;
	flex: 1;
	display: flex;
	flex-direction: column;
	gap: 16px;
}
.bbc-pkg-desc {
	font-size: 14px;
	color: #555;
	line-height: 1.6;
	margin: 0;
}

/* ── Section label ───────────────────────────────────────────────────────── */
.bbc-pkg-section-label {
	display: flex;
	align-items: center;
	gap: 5px;
	font-size: 10px;
	font-weight: 700;
	text-transform: uppercase;
	letter-spacing: .8px;
	color: #0066cc;
	margin-bottom: 10px;
}

/* ── Boat chips ──────────────────────────────────────────────────────────── */
.bbc-pkg-boats { margin: 0; }
.bbc-pkg-boat-row {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.bbc-pkg-boat-chip {
	display: flex;
	align-items: center;
	gap: 7px;
	background: #f4f7fb;
	border: 1px solid #e0e8f4;
	border-radius: 30px;
	padding: 4px 12px 4px 4px;
	font-size: 12px;
	color: #333;
}
.bbc-pkg-boat-avatar {
	width: 28px;
	height: 28px;
	border-radius: 50%;
	object-fit: cover;
	flex-shrink: 0;
}
.bbc-pkg-boat-avatar-placeholder {
	display: flex;
	align-items: center;
	justify-content: center;
	background: #dde8f5;
	color: #0066cc;
}
.bbc-pkg-boat-avatar-placeholder svg {
	width: 16px;
	height: 16px;
}
.bbc-pkg-boat-name {
	font-weight: 500;
	white-space: nowrap;
	max-width: 120px;
	overflow: hidden;
	text-overflow: ellipsis;
}

/* ── Features list ───────────────────────────────────────────────────────── */
.bbc-pkg-features {
	list-style: none;
	margin: 0;
	padding: 0;
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 7px 12px;
}
.bbc-pkg-features li {
	display: flex;
	align-items: flex-start;
	gap: 7px;
	font-size: 13px;
	color: #333;
	line-height: 1.4;
}
.bbc-pkg-check {
	width: 18px;
	height: 18px;
	border-radius: 50%;
	background: #e8f5e9;
	color: #2e7d32;
	display: flex;
	align-items: center;
	justify-content: center;
	flex-shrink: 0;
	margin-top: 1px;
}
.bbc-pkg-check svg {
	width: 10px;
	height: 10px;
}

/* ── Add-on tags ─────────────────────────────────────────────────────────── */
.bbc-pkg-addons { margin: 0; }
.bbc-pkg-addon-tags {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
}
.bbc-pkg-addon-tag {
	background: #fff8e1;
	border: 1px solid #ffe082;
	color: #7a5800;
	font-size: 11px;
	font-weight: 600;
	padding: 3px 9px;
	border-radius: 12px;
}

/* ── Gallery strip ───────────────────────────────────────────────────────── */
.bbc-pkg-gallery-strip {
	display: flex;
	gap: 4px;
	padding: 0 4px 4px;
	background: #000;
}
.bbc-pkg-gallery-thumb {
	flex: 1;
	height: 52px;
	overflow: hidden;
}
.bbc-pkg-gallery-thumb img {
	width: 100%;
	height: 100%;
	object-fit: cover;
	display: block;
	opacity: .85;
	transition: opacity .2s;
}
.bbc-pkg-gallery-thumb:hover img { opacity: 1; }
.bbc-pkg-gallery-more {
	flex: 0 0 52px;
	height: 52px;
	background: rgba(0,0,0,.55);
	color: #fff;
	font-size: 13px;
	font-weight: 700;
	display: flex;
	align-items: center;
	justify-content: center;
}

/* ── Difficulty badge ────────────────────────────────────────────────────── */
.bbc-pkg-difficulty-badge {
	position: absolute;
	top: 14px;
	left: 14px;
	color: #fff;
	font-size: 10px;
	font-weight: 700;
	letter-spacing: .6px;
	text-transform: uppercase;
	padding: 3px 10px;
	border-radius: 20px;
	z-index: 12;
}

/* ── Amenities row ───────────────────────────────────────────────────────── */
.bbc-pkg-amenities-row {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
}
.bbc-pkg-amenity-tag {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	background: #f0f4ff;
	color: #334;
	border: 1px solid #dde6ff;
	border-radius: 20px;
	padding: 3px 10px;
	font-size: 11px;
	font-weight: 500;
}
.bbc-pkg-amenity-more {
	background: #f5f5f5;
	color: #888;
	border-color: #e0e0e0;
}

/* ── Duration pills ──────────────────────────────────────────────────────── */
.bbc-pkg-duration-pills {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
	padding: 12px 22px 0;
}
.bbc-pkg-dur-pill {
	background: #e8f0fe;
	color: #1a56db;
	border: 1px solid #c7d9ff;
	border-radius: 20px;
	padding: 3px 12px;
	font-size: 12px;
	font-weight: 600;
}
.bbc-pkg-dur-pill-price {
	color: #555;
	font-weight: 500;
}

/* ── Footer: price + CTA ─────────────────────────────────────────────────── */
.bbc-pkg-footer {
	border-top: 1px solid #f0f0f0;
	background: #fafcff;
}
.bbc-pkg-footer-bottom {
	padding: 14px 22px 18px;
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 14px;
}
.bbc-pkg-price-area {
	display: flex;
	flex-direction: column;
	gap: 1px;
}
.bbc-pkg-original-price {
	font-size: 12px;
	color: #aaa;
	text-decoration: line-through;
	line-height: 1;
}
.bbc-pkg-price {
	font-size: 28px;
	font-weight: 800;
	color: #0a2540;
	line-height: 1;
	display: flex;
	align-items: flex-start;
	gap: 2px;
}
.bbc-pkg-price-poa {
	font-size: 20px;
}
.bbc-pkg-currency {
	font-size: 16px;
	font-weight: 700;
	margin-top: 4px;
	color: #0066cc;
}
.bbc-pkg-per {
	font-size: 11px;
	color: #999;
	margin-top: 2px;
}
.bbc-pkg-cta {
	display: inline-flex;
	align-items: center;
	gap: 7px;
	background: linear-gradient(135deg, #0066cc, #004fb8);
	color: #fff;
	padding: 12px 20px;
	border-radius: 10px;
	font-size: 13px;
	font-weight: 700;
	text-decoration: none;
	white-space: nowrap;
	box-shadow: 0 4px 12px rgba(0,102,204,.3);
	transition: background .18s ease, box-shadow .18s ease, transform .15s ease;
	flex-shrink: 0;
}
.bbc-pkg-cta svg {
	width: 14px;
	height: 14px;
	transition: transform .18s ease;
}
.bbc-pkg-cta:hover {
	background: linear-gradient(135deg, #0052a3, #003d8f);
	color: #fff;
	box-shadow: 0 6px 16px rgba(0,102,204,.4);
	transform: translateY(-1px);
}
.bbc-pkg-cta:hover svg {
	transform: translateX(3px);
}

/* ── Responsive ──────────────────────────────────────────────────────────── */
@media (max-width: 640px) {
	.bbc-packages-grid { grid-template-columns: 1fr; gap: 20px; }
	.bbc-pkg-features { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
	.bbc-pkg-footer-bottom { flex-direction: column; align-items: stretch; }
	.bbc-pkg-cta { justify-content: center; }
	.bbc-pkg-price-area { flex-direction: row; align-items: baseline; gap: 8px; }
}
</style>
