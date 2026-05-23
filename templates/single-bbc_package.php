<?php
/**
 * Single Package Template
 *
 * Used automatically when a visitor lands on a bbc_package single post URL
 * (e.g. from the "Book This Package" CTA when no dedicated booking page is
 * configured in Settings › Pages › Package Booking Page).
 *
 * Wraps the package details + inline booking form inside the active theme.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

get_header();

// Bail gracefully if somehow called outside the loop
if ( ! have_posts() ) {
	echo '<p>' . esc_html__( 'Package not found.', 'boat-booking-core' ) . '</p>';
	get_footer();
	return;
}

the_post();

$package_id = get_the_ID();

// --- Package meta ---
$durations    = get_post_meta( $package_id, '_bbc_pkg_durations', true );
$gallery_ids  = get_post_meta( $package_id, '_bbc_pkg_gallery', true );
$amenities    = get_post_meta( $package_id, '_bbc_pkg_amenities', true );
$location     = get_post_meta( $package_id, '_bbc_pkg_location', true );
$max_guests   = (int) get_post_meta( $package_id, '_bbc_pkg_max_guests', true ) ?: 20;
$min_guests   = (int) get_post_meta( $package_id, '_bbc_pkg_min_guests', true ) ?: 1;
$label        = get_post_meta( $package_id, '_bbc_pkg_label', true );
$whats_in     = get_post_meta( $package_id, '_bbc_pkg_whats_included', true );
$itinerary    = get_post_meta( $package_id, '_bbc_pkg_itinerary', true );
$addon_ids    = get_post_meta( $package_id, '_bbc_pkg_addon_ids', true );
$features     = get_post_meta( $package_id, '_bbc_pkg_features', true );

if ( ! is_array( $durations ) )   $durations   = array();
if ( ! is_array( $gallery_ids ) ) $gallery_ids = array();
if ( ! is_array( $amenities ) )   $amenities   = array();
if ( ! is_array( $addon_ids ) )   $addon_ids   = array();
if ( ! is_array( $features ) )    $features    = array();

// --- Included add-ons ---
$global_addons   = get_option( 'bbc_global_addons', array() );
$included_addons = array();
foreach ( $global_addons as $cat ) {
	foreach ( ( $cat['items'] ?? array() ) as $item ) {
		if ( in_array( $item['id'] ?? '', $addon_ids, true ) ) {
			$included_addons[] = $item;
		}
	}
}

// --- Plugin settings ---
$page_settings   = get_option( 'bbc_page_settings', array() );
$thank_you_page  = ! empty( $page_settings['thank_you_page'] ) ? (int) $page_settings['thank_you_page'] : 0;
$gen_settings    = get_option( 'bbc_general_settings', array() );
$payment_gateway = ! empty( $gen_settings['payment_gateway'] ) ? $gen_settings['payment_gateway'] : 'manual';

$widget_id = 'bbc-pkg-single-' . $package_id;

// --- Enqueue assets ---
wp_enqueue_style( 'boat-booking-public', BOAT_BOOKING_CORE_URL . 'public/css/boat-booking-public.css', array(), BOAT_BOOKING_CORE_VERSION );
wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true );
wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), '4.6.13' );

// --- Amenity icon map (same as booking form template) ---
$amenity_icons = array(
	'catering' => '🍽️', 'open_bar' => '🍹', 'snacks' => '🥪', 'champagne' => '🥂', 'meals_included' => '🍱',
	'dj' => '🎧', 'live_music' => '🎵', 'sound_system' => '🔊', 'bluetooth' => '📶', 'projector' => '📽️',
	'snorkeling' => '🤿', 'kayaking' => '🛶', 'paddleboard' => '🏄', 'fishing' => '🎣', 'diving' => '🤽',
	'ac' => '❄️', 'jacuzzi' => '♨️', 'sun_beds' => '🛏️', 'crew_service' => '👨‍✈️', 'towels' => '🛁', 'wifi' => '📶',
	'life_jackets' => '🦺', 'first_aid' => '🩹', 'safety_equipment' => '⛑️', 'gps' => '🧭',
);
$amenity_labels = array(
	'catering' => 'Catering', 'open_bar' => 'Open Bar', 'snacks' => 'Snacks', 'champagne' => 'Champagne', 'meals_included' => 'Meals',
	'dj' => 'DJ', 'live_music' => 'Live Music', 'sound_system' => 'Sound System', 'bluetooth' => 'Bluetooth', 'projector' => 'Projector',
	'snorkeling' => 'Snorkeling', 'kayaking' => 'Kayaking', 'paddleboard' => 'Paddleboard', 'fishing' => 'Fishing', 'diving' => 'Diving',
	'ac' => 'A/C', 'jacuzzi' => 'Jacuzzi', 'sun_beds' => 'Sun Beds', 'crew_service' => 'Crew Service', 'towels' => 'Towels', 'wifi' => 'WiFi',
	'life_jackets' => 'Life Jackets', 'first_aid' => 'First Aid', 'safety_equipment' => 'Safety Equip.', 'gps' => 'GPS',
);
?>

<div class="bbc-single-package">

	<!-- Hero -->
	<div class="bbc-spkg-hero">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="bbc-spkg-hero-img" style="background-image:url('<?php echo esc_url( get_the_post_thumbnail_url( $package_id, 'full' ) ); ?>');">
		<?php else : ?>
			<div class="bbc-spkg-hero-img bbc-spkg-hero-placeholder">
		<?php endif; ?>
			<div class="bbc-spkg-hero-overlay">
				<?php if ( $label ) : ?>
					<span class="bbc-spkg-label"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
				<h1 class="bbc-spkg-title"><?php echo esc_html( get_the_title() ); ?></h1>
				<?php if ( $location ) : ?>
					<p class="bbc-spkg-location">
						<svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14"><path d="M8 1C5.24 1 3 3.24 3 6c0 3.75 5 9 5 9s5-5.25 5-9c0-2.76-2.24-5-5-5zm0 6.75A1.75 1.75 0 1 1 8 4.25a1.75 1.75 0 0 1 0 3.5z" fill="currentColor"/></svg>
						<?php echo esc_html( $location ); ?>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="bbc-spkg-body">

		<!-- Left: details -->
		<div class="bbc-spkg-details">

			<?php if ( ! empty( $durations ) ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( 'Duration Options', 'boat-booking-core' ); ?></h3>
				<div class="bbc-spkg-dur-pills">
					<?php foreach ( $durations as $dur ) :
						$ph = floatval( $dur['price'] ?? 0 );
						$hh = intval( $dur['hours'] ?? 0 );
					?>
					<span class="bbc-spkg-dur-pill">
						<strong><?php echo esc_html( $dur['label'] ?? '' ); ?></strong>
						<?php if ( $hh ) : ?><em><?php echo $hh; ?>h</em><?php endif; ?>
						<?php if ( $ph ) : ?>&mdash; $<?php echo number_format( $ph, 0 ); ?><?php endif; ?>
					</span>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<?php if ( ! empty( $amenities ) ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( 'Amenities', 'boat-booking-core' ); ?></h3>
				<div class="bbc-spkg-amenities">
					<?php foreach ( $amenities as $key ) :
						$icon  = $amenity_icons[ $key ]  ?? '✓';
						$lbl   = $amenity_labels[ $key ] ?? ucfirst( str_replace( '_', ' ', $key ) );
					?>
					<span class="bbc-spkg-amenity"><?php echo $icon; ?> <?php echo esc_html( $lbl ); ?></span>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<?php if ( ! empty( $features ) ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( "What's Included", 'boat-booking-core' ); ?></h3>
				<ul class="bbc-spkg-features">
					<?php foreach ( $features as $feat ) : ?>
					<li><?php echo esc_html( $feat ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>

			<?php if ( $whats_in ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( 'Package Details', 'boat-booking-core' ); ?></h3>
				<div class="bbc-spkg-text"><?php echo wp_kses_post( wpautop( $whats_in ) ); ?></div>
			</div>
			<?php endif; ?>

			<?php if ( $itinerary ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( 'Itinerary', 'boat-booking-core' ); ?></h3>
				<div class="bbc-spkg-text"><?php echo wp_kses_post( wpautop( $itinerary ) ); ?></div>
			</div>
			<?php endif; ?>

			<?php if ( ! empty( $gallery_ids ) ) : ?>
			<div class="bbc-spkg-section">
				<h3><?php esc_html_e( 'Gallery', 'boat-booking-core' ); ?></h3>
				<div class="bbc-spkg-gallery">
					<?php foreach ( $gallery_ids as $att_id ) :
						$src = wp_get_attachment_image_url( $att_id, 'medium' );
						if ( ! $src ) continue;
					?>
					<a href="#" class="bbc-spkg-gallery-item" data-lightbox="<?php echo esc_url( wp_get_attachment_image_url( $att_id, 'full' ) ); ?>">
						<img src="<?php echo esc_url( $src ); ?>" alt="" loading="lazy">
					</a>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<?php the_content(); ?>

		</div><!-- /.bbc-spkg-details -->

		<!-- Right: booking form -->
		<div class="bbc-spkg-booking-col">
			<div class="bbc-spkg-booking-sticky">
				<?php
				if ( empty( $durations ) ) {
					echo '<p class="bbc-spkg-no-durations">' . esc_html__( 'No duration options set up yet. Please contact us to book this package.', 'boat-booking-core' ) . '</p>';
				} else {
					$template_path = BOAT_BOOKING_CORE_PATH . 'templates/package-booking-form.php';
					if ( file_exists( $template_path ) ) {
						include $template_path;
					}
				}
				?>
			</div>
		</div>

	</div><!-- /.bbc-spkg-body -->

</div><!-- /.bbc-single-package -->

<style>
/* ── Fonts: match boat pages ── */
.bbc-single-package {
	font-family: var(--bbc-font-body, 'Inter', -apple-system, BlinkMacSystemFont, sans-serif);
	padding-bottom: 60px;
}
.bbc-spkg-section h3,
.bbc-pkg-booking-widget h3 {
	font-family: var(--bbc-font-heading, 'Playfair Display', Georgia, serif);
}
.bbc-pkg-booking-widget {
	font-family: var(--bbc-font-body, 'Inter', -apple-system, BlinkMacSystemFont, sans-serif);
	background: #fff;
	border: 1px solid #e8ecf4;
	border-radius: 16px;
	padding: 24px;
	box-shadow: 0 4px 24px rgba(0,0,0,.07);
}

/* Hero — full width, edge to edge */
.bbc-spkg-hero { margin-bottom: 0; border-radius: 0; overflow: hidden; }
.bbc-spkg-hero-img {
	min-height: 420px;
	background-size: cover;
	background-position: center;
	display: flex;
	align-items: flex-end;
}
.bbc-spkg-hero-placeholder { background: linear-gradient(135deg, #0a1628, #0066cc); }
.bbc-spkg-hero-overlay {
	padding: 48px 40px;
	background: linear-gradient(to top, rgba(0,0,0,.80) 0%, transparent 100%);
	width: 100%;
}
.bbc-spkg-label {
	display: inline-block;
	background: rgba(255,255,255,.18);
	color: #fff;
	font-size: 12px;
	font-weight: 600;
	letter-spacing: .06em;
	text-transform: uppercase;
	padding: 4px 12px;
	border-radius: 20px;
	border: 1px solid rgba(255,255,255,.3);
	margin-bottom: 10px;
}
.bbc-spkg-title {
	color: #fff;
	font-size: clamp(28px, 3.5vw, 44px);
	font-family: var(--bbc-font-heading, 'Playfair Display', Georgia, serif);
	margin: 0 0 8px;
	font-weight: 700;
}
.bbc-spkg-location { color: rgba(255,255,255,.85); font-size: 14px; margin: 0; display: flex; align-items: center; gap: 5px; }

/* Layout */
.bbc-spkg-body {
	max-width: 1200px;
	margin: 40px auto 0;
	padding: 0 20px;
	display: grid;
	grid-template-columns: 1fr 460px;
	gap: 40px;
	align-items: start;
}
@media (max-width: 960px) { .bbc-spkg-body { grid-template-columns: 1fr; } }

/* Details col */
.bbc-spkg-section { margin-bottom: 32px; }
.bbc-spkg-section h3 { font-size: 17px; font-weight: 700; color: #0a1628; margin: 0 0 14px; padding-bottom: 8px; border-bottom: 2px solid #e8ecf0; }

.bbc-spkg-dur-pills { display: flex; flex-wrap: wrap; gap: 10px; }
.bbc-spkg-dur-pill {
	background: #f0f6ff;
	border: 1px solid #b3d0f5;
	color: #0066cc;
	font-size: 13px;
	padding: 8px 14px;
	border-radius: 8px;
	display: flex;
	align-items: center;
	gap: 6px;
}
.bbc-spkg-dur-pill strong { color: #0a1628; }
.bbc-spkg-dur-pill em { font-style: normal; color: #555; }

.bbc-spkg-amenities { display: flex; flex-wrap: wrap; gap: 8px; }
.bbc-spkg-amenity {
	background: #f5f7fa;
	border: 1px solid #e0e5ec;
	color: #444;
	font-size: 13px;
	padding: 6px 12px;
	border-radius: 20px;
}

.bbc-spkg-features { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px; }
.bbc-spkg-features li { padding-left: 22px; position: relative; font-size: 14px; color: #444; }
.bbc-spkg-features li::before { content: '✓'; position: absolute; left: 0; color: #0066cc; font-weight: 700; }

.bbc-spkg-text { font-size: 14px; line-height: 1.7; color: #555; }

/* Gallery */
.bbc-spkg-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; }
.bbc-spkg-gallery-item { display: block; overflow: hidden; border-radius: 8px; cursor: pointer; }
.bbc-spkg-gallery-item img { width: 100%; aspect-ratio: 4/3; object-fit: cover; border-radius: 8px; transition: transform .3s; display: block; }
.bbc-spkg-gallery-item:hover img { transform: scale(1.05); }

/* Lightbox */
.bbc-lightbox {
	position: fixed; top: 0; left: 0; width: 100%; height: 100%;
	z-index: 99999; display: none; align-items: center; justify-content: center;
}
.bbc-lightbox.is-open { display: flex; }
.bbc-lightbox-overlay {
	position: absolute; top: 0; left: 0; width: 100%; height: 100%;
	background: rgba(0,0,0,.92); cursor: pointer;
}
.bbc-lightbox-img-wrap {
	position: relative; z-index: 1;
	max-width: 90vw; max-height: 85vh;
	display: flex; align-items: center; justify-content: center;
}
.bbc-lightbox-img { max-width: 90vw; max-height: 85vh; object-fit: contain; border-radius: 4px; display: block; }
.bbc-lightbox-close {
	position: fixed; top: 20px; right: 24px; z-index: 2;
	background: rgba(255,255,255,.15); border: none; color: #fff;
	width: 44px; height: 44px; border-radius: 50%; font-size: 26px;
	cursor: pointer; display: flex; align-items: center; justify-content: center;
	transition: background .2s; line-height: 1;
}
.bbc-lightbox-prev, .bbc-lightbox-next {
	position: fixed; top: 50%; transform: translateY(-50%); z-index: 2;
	background: rgba(255,255,255,.15); border: none; color: #fff;
	width: 52px; height: 52px; border-radius: 50%; font-size: 32px;
	cursor: pointer; display: flex; align-items: center; justify-content: center;
	transition: background .2s; line-height: 1;
}
.bbc-lightbox-prev { left: 20px; }
.bbc-lightbox-next { right: 20px; }
.bbc-lightbox-close:hover,
.bbc-lightbox-prev:hover,
.bbc-lightbox-next:hover { background: rgba(255,255,255,.3); }

/* Booking col */
.bbc-spkg-booking-sticky { position: sticky; top: 30px; }
.bbc-spkg-no-durations {
	background: #f5f7fa;
	border: 1px solid #e0e5ec;
	border-radius: 12px;
	padding: 24px;
	font-size: 15px;
	color: #555;
	text-align: center;
}
</style>

<!-- Lightbox -->
<div id="bbc-lightbox" class="bbc-lightbox" role="dialog" aria-modal="true">
	<div class="bbc-lightbox-overlay"></div>
	<button class="bbc-lightbox-close" aria-label="Close">&times;</button>
	<button class="bbc-lightbox-prev" aria-label="Previous">&#8249;</button>
	<button class="bbc-lightbox-next" aria-label="Next">&#8250;</button>
	<div class="bbc-lightbox-img-wrap">
		<img src="" class="bbc-lightbox-img" alt="">
	</div>
</div>

<script>
(function() {
	var lb = document.getElementById('bbc-lightbox');
	if (!lb) return;
	var items = Array.from(document.querySelectorAll('.bbc-spkg-gallery-item[data-lightbox]'));
	if (!items.length) return;
	var lbImg = lb.querySelector('.bbc-lightbox-img');
	var idx = 0;

	function open(i) {
		idx = (i + items.length) % items.length;
		lbImg.src = items[idx].dataset.lightbox;
		lb.classList.add('is-open');
		document.body.style.overflow = 'hidden';
	}
	function close() {
		lb.classList.remove('is-open');
		document.body.style.overflow = '';
		lbImg.src = '';
	}

	items.forEach(function(el, i) {
		el.addEventListener('click', function(e) { e.preventDefault(); open(i); });
	});

	lb.querySelector('.bbc-lightbox-overlay').addEventListener('click', close);
	lb.querySelector('.bbc-lightbox-close').addEventListener('click', close);
	lb.querySelector('.bbc-lightbox-prev').addEventListener('click', function() { open(idx - 1); });
	lb.querySelector('.bbc-lightbox-next').addEventListener('click', function() { open(idx + 1); });

	document.addEventListener('keydown', function(e) {
		if (!lb.classList.contains('is-open')) return;
		if (e.key === 'Escape') close();
		if (e.key === 'ArrowLeft') open(idx - 1);
		if (e.key === 'ArrowRight') open(idx + 1);
	});
})();
</script>

<?php get_footer(); ?>
