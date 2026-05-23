<?php

namespace BoatBookingCore\Admin;

/**
 * Package Meta Boxes
 *
 * Adds admin metaboxes to the bbc_package CPT:
 * - Included Boats (multi-select)
 * - Pricing (package price + discount %)
 * - Duration Options (repeatable: label, hours, price)
 * - Details (theme label, valid dates, location, guests, difficulty, cancellation, itinerary, what's included)
 * - Package Features (repeatable list)
 * - Package Gallery (media library)
 * - Package Amenities (simplified checkbox grid)
 * - Included Add-ons (global add-on checkboxes)
 */
class PackageMetaBoxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_bbc_package', array( $this, 'save_meta' ), 10, 2 );
		add_action( 'admin_head', array( $this, 'inline_styles' ) );
		add_action( 'admin_footer', array( $this, 'inline_scripts' ) );
	}

	public function register_meta_boxes() {
		add_meta_box( 'bbc_pkg_boats',     __( 'Included Boats', 'boat-booking-core' ),     array( $this, 'render_boats_box' ),     'bbc_package', 'normal', 'high' );
		add_meta_box( 'bbc_pkg_pricing',   __( 'Pricing & Discount', 'boat-booking-core' ),  array( $this, 'render_pricing_box' ),   'bbc_package', 'normal', 'high' );
		add_meta_box( 'bbc_pkg_durations', __( 'Duration Options', 'boat-booking-core' ),    array( $this, 'render_durations_box' ), 'bbc_package', 'normal', 'high' );
		add_meta_box( 'bbc_pkg_details',   __( 'Package Details', 'boat-booking-core' ),     array( $this, 'render_details_box' ),   'bbc_package', 'normal', 'default' );
		add_meta_box( 'bbc_pkg_features',  __( 'Package Features', 'boat-booking-core' ),    array( $this, 'render_features_box' ),  'bbc_package', 'normal', 'default' );
		add_meta_box( 'bbc_pkg_gallery',   __( 'Package Gallery', 'boat-booking-core' ),     array( $this, 'render_gallery_box' ),   'bbc_package', 'normal', 'default' );
		add_meta_box( 'bbc_pkg_amenities', __( 'Package Amenities', 'boat-booking-core' ),   array( $this, 'render_amenities_box' ), 'bbc_package', 'normal', 'default' );
		add_meta_box( 'bbc_pkg_addons',    __( 'Included Add-ons', 'boat-booking-core' ),    array( $this, 'render_addons_box' ),    'bbc_package', 'side', 'default' );
	}

	// -------------------------------------------------------------------------
	// Included Boats
	// -------------------------------------------------------------------------

	public function render_boats_box( $post ) {
		wp_nonce_field( 'bbc_pkg_save', 'bbc_pkg_nonce' );
		$selected_boats = get_post_meta( $post->ID, '_bbc_pkg_boats', true );
		if ( ! is_array( $selected_boats ) ) $selected_boats = array();

		$boats = get_posts( array(
			'post_type'      => 'boat',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		?>
		<p class="description"><?php _e( 'Select the boats included in this package.', 'boat-booking-core' ); ?></p>
		<?php if ( empty( $boats ) ) : ?>
			<p><?php _e( 'No boats found. Add boats first.', 'boat-booking-core' ); ?></p>
		<?php else : ?>
			<div class="bbc-pkg-boats-list">
				<?php foreach ( $boats as $boat ) : ?>
					<label class="bbc-pkg-boat-row">
						<input type="checkbox" name="bbc_pkg_boats[]"
							value="<?php echo esc_attr( $boat->ID ); ?>"
							<?php checked( in_array( (string) $boat->ID, array_map( 'strval', $selected_boats ), true ) ); ?>>
						<?php if ( has_post_thumbnail( $boat->ID ) ) : ?>
							<?php echo get_the_post_thumbnail( $boat->ID, array( 40, 40 ) ); ?>
						<?php endif; ?>
						<span><?php echo esc_html( $boat->post_title ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php
	}

	// -------------------------------------------------------------------------
	// Pricing
	// -------------------------------------------------------------------------

	public function render_pricing_box( $post ) {
		$price    = get_post_meta( $post->ID, '_bbc_pkg_price', true );
		$discount = get_post_meta( $post->ID, '_bbc_pkg_discount', true );
		?>
		<table class="form-table bbc-pkg-table">
			<tr>
				<th><label for="bbc_pkg_price"><?php _e( 'Package Price ($)', 'boat-booking-core' ); ?></label></th>
				<td>
					<input type="number" id="bbc_pkg_price" name="bbc_pkg_price"
						value="<?php echo esc_attr( $price ); ?>" min="0" step="0.01" class="regular-text">
					<p class="description"><?php _e( 'Base / starting price for this package.', 'boat-booking-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_discount"><?php _e( 'Discount (%)', 'boat-booking-core' ); ?></label></th>
				<td>
					<input type="number" id="bbc_pkg_discount" name="bbc_pkg_discount"
						value="<?php echo esc_attr( $discount ); ?>" min="0" max="100" step="1" class="small-text">
					<p class="description"><?php _e( 'Optional: percentage discount shown on the package card (e.g. 15 = 15% off).', 'boat-booking-core' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	// -------------------------------------------------------------------------
	// Duration Options
	// -------------------------------------------------------------------------

	public function render_durations_box( $post ) {
		$durations = get_post_meta( $post->ID, '_bbc_pkg_durations', true );
		if ( ! is_array( $durations ) ) $durations = array();
		$placeholder_label = esc_js( __( 'e.g. 4-Hour Sunset Cruise', 'boat-booking-core' ) );
		?>
		<p class="description"><?php _e( 'Add the available durations for this package. Each gets its own price.', 'boat-booking-core' ); ?></p>
		<div id="bbc-pkg-durations-list">
			<div class="bbc-pkg-duration-header">
				<span><?php _e( 'Label', 'boat-booking-core' ); ?></span>
				<span><?php _e( 'Hours', 'boat-booking-core' ); ?></span>
				<span><?php _e( 'Price ($)', 'boat-booking-core' ); ?></span>
				<span></span>
			</div>
			<?php foreach ( $durations as $dur ) : ?>
				<div class="bbc-pkg-duration-row">
					<input type="text" name="bbc_pkg_durations[label][]"
						value="<?php echo esc_attr( $dur['label'] ?? '' ); ?>"
						placeholder="<?php echo $placeholder_label; ?>" class="regular-text">
					<input type="number" name="bbc_pkg_durations[hours][]"
						value="<?php echo esc_attr( $dur['hours'] ?? '' ); ?>"
						min="1" step="0.5" class="small-text" placeholder="4">
					<input type="number" name="bbc_pkg_durations[price][]"
						value="<?php echo esc_attr( $dur['price'] ?? '' ); ?>"
						min="0" step="0.01" class="regular-text" placeholder="500.00">
					<button type="button" class="button bbc-pkg-remove-row">&times;</button>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" id="bbc-pkg-add-duration" style="margin-top:8px;">
			+ <?php _e( 'Add Duration', 'boat-booking-core' ); ?>
		</button>
		<?php
	}

	// -------------------------------------------------------------------------
	// Details (expanded with more fields)
	// -------------------------------------------------------------------------

	public function render_details_box( $post ) {
		$label        = get_post_meta( $post->ID, '_bbc_pkg_label', true );
		$valid_from   = get_post_meta( $post->ID, '_bbc_pkg_valid_from', true );
		$valid_to     = get_post_meta( $post->ID, '_bbc_pkg_valid_to', true );
		$location     = get_post_meta( $post->ID, '_bbc_pkg_location', true );
		$max_guests   = get_post_meta( $post->ID, '_bbc_pkg_max_guests', true );
		$min_guests   = get_post_meta( $post->ID, '_bbc_pkg_min_guests', true );
		$difficulty   = get_post_meta( $post->ID, '_bbc_pkg_difficulty', true );
		$cancellation = get_post_meta( $post->ID, '_bbc_pkg_cancellation', true );
		$included     = get_post_meta( $post->ID, '_bbc_pkg_whats_included', true );
		$itinerary    = get_post_meta( $post->ID, '_bbc_pkg_itinerary', true );
		?>
		<table class="form-table bbc-pkg-table">
			<tr>
				<th><label for="bbc_pkg_label"><?php _e( 'Theme / Label', 'boat-booking-core' ); ?></label></th>
				<td>
					<input type="text" id="bbc_pkg_label" name="bbc_pkg_label"
						value="<?php echo esc_attr( $label ); ?>" class="regular-text"
						placeholder="<?php esc_attr_e( "e.g. Valentine's Day", 'boat-booking-core' ); ?>">
					<p class="description"><?php _e( 'Displayed as a badge on the package card.', 'boat-booking-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_location"><?php _e( 'Departure / Location', 'boat-booking-core' ); ?></label></th>
				<td>
					<input type="text" id="bbc_pkg_location" name="bbc_pkg_location"
						value="<?php echo esc_attr( $location ); ?>" class="regular-text"
						placeholder="<?php esc_attr_e( 'e.g. Marina Bay, Port Harcourt', 'boat-booking-core' ); ?>">
				</td>
			</tr>
			<tr>
				<th><?php _e( 'Guest Capacity', 'boat-booking-core' ); ?></th>
				<td class="bbc-pkg-inline-fields">
					<label>
						<?php _e( 'Min', 'boat-booking-core' ); ?>
						<input type="number" name="bbc_pkg_min_guests"
							value="<?php echo esc_attr( $min_guests ?: 1 ); ?>" min="1" class="small-text">
					</label>
					&nbsp;&nbsp;
					<label>
						<?php _e( 'Max', 'boat-booking-core' ); ?>
						<input type="number" name="bbc_pkg_max_guests"
							value="<?php echo esc_attr( $max_guests ); ?>" min="1" class="small-text">
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_difficulty"><?php _e( 'Difficulty Level', 'boat-booking-core' ); ?></label></th>
				<td>
					<select id="bbc_pkg_difficulty" name="bbc_pkg_difficulty">
						<option value=""><?php _e( '— None —', 'boat-booking-core' ); ?></option>
						<option value="easy"        <?php selected( $difficulty, 'easy' ); ?>><?php _e( 'Easy — Suitable for all', 'boat-booking-core' ); ?></option>
						<option value="moderate"    <?php selected( $difficulty, 'moderate' ); ?>><?php _e( 'Moderate', 'boat-booking-core' ); ?></option>
						<option value="adventurous" <?php selected( $difficulty, 'adventurous' ); ?>><?php _e( 'Adventurous', 'boat-booking-core' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_cancellation"><?php _e( 'Cancellation Policy', 'boat-booking-core' ); ?></label></th>
				<td>
					<select id="bbc_pkg_cancellation" name="bbc_pkg_cancellation">
						<option value=""><?php _e( '— None —', 'boat-booking-core' ); ?></option>
						<option value="flexible" <?php selected( $cancellation, 'flexible' ); ?>><?php _e( 'Flexible — Full refund 24h before', 'boat-booking-core' ); ?></option>
						<option value="moderate" <?php selected( $cancellation, 'moderate' ); ?>><?php _e( 'Moderate — 50% refund 48h before', 'boat-booking-core' ); ?></option>
						<option value="strict"   <?php selected( $cancellation, 'strict' ); ?>><?php _e( 'Strict — No refund', 'boat-booking-core' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_valid_from"><?php _e( 'Available From', 'boat-booking-core' ); ?></label></th>
				<td><input type="date" id="bbc_pkg_valid_from" name="bbc_pkg_valid_from" value="<?php echo esc_attr( $valid_from ); ?>"></td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_valid_to"><?php _e( 'Available Until', 'boat-booking-core' ); ?></label></th>
				<td><input type="date" id="bbc_pkg_valid_to" name="bbc_pkg_valid_to" value="<?php echo esc_attr( $valid_to ); ?>"></td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_whats_included"><?php _e( "What's Included", 'boat-booking-core' ); ?></label></th>
				<td>
					<textarea id="bbc_pkg_whats_included" name="bbc_pkg_whats_included"
						rows="4" class="large-text"
						placeholder="<?php esc_attr_e( 'e.g. Professional captain, fuel, life jackets, towels, welcome drinks...', 'boat-booking-core' ); ?>"><?php echo esc_textarea( $included ); ?></textarea>
				</td>
			</tr>
			<tr>
				<th><label for="bbc_pkg_itinerary"><?php _e( 'Itinerary / Schedule', 'boat-booking-core' ); ?></label></th>
				<td>
					<textarea id="bbc_pkg_itinerary" name="bbc_pkg_itinerary"
						rows="5" class="large-text"
						placeholder="<?php esc_attr_e( 'e.g. 10:00 AM – Depart from Marina Bay&#10;11:30 AM – Arrive at Bonny Island&#10;1:00 PM – Lunch on deck...', 'boat-booking-core' ); ?>"><?php echo esc_textarea( $itinerary ); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}

	// -------------------------------------------------------------------------
	// Features
	// -------------------------------------------------------------------------

	public function render_features_box( $post ) {
		$features = get_post_meta( $post->ID, '_bbc_pkg_features', true );
		if ( ! is_array( $features ) ) $features = array();
		$placeholder = esc_js( __( 'Feature', 'boat-booking-core' ) );
		?>
		<p class="description"><?php _e( 'Add key highlights shown as a checklist on the package card.', 'boat-booking-core' ); ?></p>
		<div id="bbc-pkg-features-list">
			<?php foreach ( $features as $feature ) : ?>
				<div class="bbc-pkg-feature-row">
					<input type="text" name="bbc_pkg_features[]"
						value="<?php echo esc_attr( $feature ); ?>"
						placeholder="<?php esc_attr_e( 'e.g. Complimentary champagne', 'boat-booking-core' ); ?>"
						class="regular-text">
					<button type="button" class="button bbc-pkg-remove-row">&times;</button>
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" id="bbc-pkg-add-feature" style="margin-top:8px;">
			+ <?php _e( 'Add Feature', 'boat-booking-core' ); ?>
		</button>
		<?php
	}

	// -------------------------------------------------------------------------
	// Gallery
	// -------------------------------------------------------------------------

	public function render_gallery_box( $post ) {
		$gallery_ids = get_post_meta( $post->ID, '_bbc_pkg_gallery', true );
		if ( ! is_array( $gallery_ids ) ) $gallery_ids = array();
		?>
		<p class="description"><?php _e( 'Add images for the package gallery. These appear as a thumbnail strip on the card.', 'boat-booking-core' ); ?></p>
		<div class="bbc-gallery-grid" id="bbc-pkg-gallery-grid">
			<?php foreach ( $gallery_ids as $img_id ) :
				$thumb = wp_get_attachment_image_src( $img_id, 'thumbnail' );
				if ( ! $thumb ) continue;
			?>
				<div class="bbc-gallery-item" data-id="<?php echo esc_attr( $img_id ); ?>">
					<img src="<?php echo esc_url( $thumb[0] ); ?>" alt="">
					<button type="button" class="bbc-gallery-remove" title="<?php esc_attr_e( 'Remove', 'boat-booking-core' ); ?>">&times;</button>
					<input type="hidden" name="bbc_pkg_gallery[]" value="<?php echo esc_attr( $img_id ); ?>">
				</div>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" id="bbc-pkg-add-gallery-images">
			<?php _e( 'Add Images', 'boat-booking-core' ); ?>
		</button>
		<?php
	}

	// -------------------------------------------------------------------------
	// Amenities (simplified set for packages)
	// -------------------------------------------------------------------------

	public function render_amenities_box( $post ) {
		$selected = get_post_meta( $post->ID, '_bbc_pkg_amenities', true );
		if ( ! is_array( $selected ) ) $selected = array();

		$categories = array(
			__( 'Catering & Food', 'boat-booking-core' ) => array(
				'catering'       => __( 'Catering', 'boat-booking-core' ),
				'open_bar'       => __( 'Open Bar', 'boat-booking-core' ),
				'snacks'         => __( 'Snacks', 'boat-booking-core' ),
				'champagne'      => __( 'Champagne', 'boat-booking-core' ),
				'meals_included' => __( 'Meals Included', 'boat-booking-core' ),
			),
			__( 'Entertainment', 'boat-booking-core' ) => array(
				'dj'           => __( 'DJ', 'boat-booking-core' ),
				'live_music'   => __( 'Live Music', 'boat-booking-core' ),
				'sound_system' => __( 'Sound System', 'boat-booking-core' ),
				'bluetooth'    => __( 'Bluetooth Audio', 'boat-booking-core' ),
				'projector'    => __( 'Projector / Screen', 'boat-booking-core' ),
			),
			__( 'Water Activities', 'boat-booking-core' ) => array(
				'snorkeling'   => __( 'Snorkeling', 'boat-booking-core' ),
				'kayaking'     => __( 'Kayaking', 'boat-booking-core' ),
				'paddleboard'  => __( 'Paddleboard', 'boat-booking-core' ),
				'fishing'      => __( 'Fishing', 'boat-booking-core' ),
				'diving'       => __( 'Diving', 'boat-booking-core' ),
			),
			__( 'Comfort & Luxury', 'boat-booking-core' ) => array(
				'ac'           => __( 'Air Conditioning', 'boat-booking-core' ),
				'jacuzzi'      => __( 'Jacuzzi', 'boat-booking-core' ),
				'sun_beds'     => __( 'Sun Beds', 'boat-booking-core' ),
				'crew_service' => __( 'Crew Service', 'boat-booking-core' ),
				'towels'       => __( 'Towels Provided', 'boat-booking-core' ),
				'wifi'         => __( 'Wi-Fi', 'boat-booking-core' ),
			),
			__( 'Safety', 'boat-booking-core' ) => array(
				'life_jackets'      => __( 'Life Jackets', 'boat-booking-core' ),
				'first_aid'         => __( 'First Aid Kit', 'boat-booking-core' ),
				'safety_equipment'  => __( 'Safety Equipment', 'boat-booking-core' ),
				'gps'               => __( 'GPS Navigation', 'boat-booking-core' ),
			),
		);
		?>
		<div class="bbc-amenities-grid">
			<?php foreach ( $categories as $cat_name => $items ) : ?>
				<div class="bbc-amenity-category">
					<h4><?php echo esc_html( $cat_name ); ?></h4>
					<?php foreach ( $items as $key => $label ) : ?>
						<label class="bbc-amenity-label">
							<input type="checkbox" name="bbc_pkg_amenities[]"
								value="<?php echo esc_attr( $key ); ?>"
								<?php checked( in_array( $key, $selected, true ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Add-ons (from global list)
	// -------------------------------------------------------------------------

	public function render_addons_box( $post ) {
		$global_addons = get_option( 'bbc_global_addons', array() );
		$selected_ids  = get_post_meta( $post->ID, '_bbc_pkg_addon_ids', true );
		if ( ! is_array( $selected_ids ) ) $selected_ids = array();

		if ( empty( $global_addons ) ) {
			echo '<p class="description">' . esc_html__( 'No global add-ons defined yet. Go to Bookings → Add-ons to create them.', 'boat-booking-core' ) . '</p>';
			return;
		}

		echo '<p class="description">' . esc_html__( 'Tick add-ons included in this package at no extra charge.', 'boat-booking-core' ) . '</p>';
		foreach ( $global_addons as $cat ) {
			if ( empty( $cat['items'] ) ) continue;
			echo '<strong>' . esc_html( $cat['category'] ) . '</strong>';
			echo '<div style="margin: 4px 0 10px 4px;">';
			foreach ( $cat['items'] as $item ) {
				$item_id = isset( $item['id'] ) ? $item['id'] : '';
				$checked = in_array( $item_id, $selected_ids, true ) ? 'checked' : '';
				echo '<label style="display:block;margin-bottom:4px;">';
				echo '<input type="checkbox" name="bbc_pkg_addon_ids[]" value="' . esc_attr( $item_id ) . '" ' . $checked . '> ';
				echo esc_html( $item['name'] );
				echo '</label>';
			}
			echo '</div>';
		}
	}

	// -------------------------------------------------------------------------
	// Save
	// -------------------------------------------------------------------------

	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['bbc_pkg_nonce'] ) || ! wp_verify_nonce( $_POST['bbc_pkg_nonce'], 'bbc_pkg_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		// Boats
		$boats = isset( $_POST['bbc_pkg_boats'] ) && is_array( $_POST['bbc_pkg_boats'] )
			? array_map( 'intval', $_POST['bbc_pkg_boats'] )
			: array();
		update_post_meta( $post_id, '_bbc_pkg_boats', $boats );

		// Pricing
		update_post_meta( $post_id, '_bbc_pkg_price',    isset( $_POST['bbc_pkg_price'] )    ? floatval( $_POST['bbc_pkg_price'] )    : 0 );
		update_post_meta( $post_id, '_bbc_pkg_discount', isset( $_POST['bbc_pkg_discount'] ) ? floatval( $_POST['bbc_pkg_discount'] ) : 0 );

		// Duration Options
		$durations = array();
		if (
			isset( $_POST['bbc_pkg_durations']['label'] ) &&
			is_array( $_POST['bbc_pkg_durations']['label'] )
		) {
			$labels = $_POST['bbc_pkg_durations']['label'];
			$hours  = $_POST['bbc_pkg_durations']['hours'] ?? array();
			$prices = $_POST['bbc_pkg_durations']['price'] ?? array();
			foreach ( $labels as $i => $label ) {
				$label = sanitize_text_field( $label );
				if ( $label === '' ) continue;
				$durations[] = array(
					'label' => $label,
					'hours' => floatval( $hours[ $i ] ?? 0 ),
					'price' => floatval( $prices[ $i ] ?? 0 ),
				);
			}
		}
		update_post_meta( $post_id, '_bbc_pkg_durations', $durations );

		// Details
		update_post_meta( $post_id, '_bbc_pkg_label',          sanitize_text_field( $_POST['bbc_pkg_label']          ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_location',       sanitize_text_field( $_POST['bbc_pkg_location']       ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_min_guests',     intval( $_POST['bbc_pkg_min_guests']  ?? 1 ) );
		update_post_meta( $post_id, '_bbc_pkg_max_guests',     intval( $_POST['bbc_pkg_max_guests']  ?? 0 ) );
		update_post_meta( $post_id, '_bbc_pkg_difficulty',     sanitize_key( $_POST['bbc_pkg_difficulty']   ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_cancellation',   sanitize_key( $_POST['bbc_pkg_cancellation'] ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_valid_from',     sanitize_text_field( $_POST['bbc_pkg_valid_from']     ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_valid_to',       sanitize_text_field( $_POST['bbc_pkg_valid_to']       ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_whats_included', sanitize_textarea_field( $_POST['bbc_pkg_whats_included'] ?? '' ) );
		update_post_meta( $post_id, '_bbc_pkg_itinerary',      sanitize_textarea_field( $_POST['bbc_pkg_itinerary']      ?? '' ) );

		// Features
		$features = isset( $_POST['bbc_pkg_features'] ) && is_array( $_POST['bbc_pkg_features'] )
			? array_values( array_filter( array_map( 'sanitize_text_field', $_POST['bbc_pkg_features'] ) ) )
			: array();
		update_post_meta( $post_id, '_bbc_pkg_features', $features );

		// Gallery
		$gallery = isset( $_POST['bbc_pkg_gallery'] ) && is_array( $_POST['bbc_pkg_gallery'] )
			? array_map( 'intval', $_POST['bbc_pkg_gallery'] )
			: array();
		update_post_meta( $post_id, '_bbc_pkg_gallery', $gallery );

		// Amenities
		$amenities = isset( $_POST['bbc_pkg_amenities'] ) && is_array( $_POST['bbc_pkg_amenities'] )
			? array_map( 'sanitize_key', $_POST['bbc_pkg_amenities'] )
			: array();
		update_post_meta( $post_id, '_bbc_pkg_amenities', $amenities );

		// Add-ons
		$addon_ids = isset( $_POST['bbc_pkg_addon_ids'] ) && is_array( $_POST['bbc_pkg_addon_ids'] )
			? array_map( 'sanitize_key', $_POST['bbc_pkg_addon_ids'] )
			: array();
		update_post_meta( $post_id, '_bbc_pkg_addon_ids', $addon_ids );
	}

	// -------------------------------------------------------------------------
	// Styles
	// -------------------------------------------------------------------------

	public function inline_styles() {
		$screen = get_current_screen();
		if ( ! $screen || $screen->post_type !== 'bbc_package' ) return;
		?>
		<style>
		/* Boats list */
		.bbc-pkg-boats-list { display: flex; flex-direction: column; gap: 6px; max-height: 300px; overflow-y: auto; }
		.bbc-pkg-boat-row { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border: 1px solid #eee; border-radius: 4px; cursor: pointer; }
		.bbc-pkg-boat-row:hover { background: #f9f9f9; }
		.bbc-pkg-boat-row img { border-radius: 3px; object-fit: cover; }

		/* Form table */
		.bbc-pkg-table th { width: 180px; }
		.bbc-pkg-inline-fields { display: flex; align-items: center; gap: 12px; }

		/* Duration rows */
		.bbc-pkg-duration-header, .bbc-pkg-duration-row { display: grid; grid-template-columns: 1fr 80px 120px 36px; gap: 8px; align-items: center; margin-bottom: 6px; }
		.bbc-pkg-duration-row input { width: 100% !important; min-width: 0; box-sizing: border-box; }
		.bbc-pkg-duration-header { font-weight: 600; font-size: 11px; text-transform: uppercase; color: #666; padding-bottom: 4px; border-bottom: 1px solid #eee; }

		/* Feature rows */
		.bbc-pkg-feature-row { display: flex; gap: 8px; align-items: center; margin-bottom: 6px; }

		/* Gallery grid */
		.bbc-gallery-grid { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
		.bbc-gallery-item { position: relative; width: 80px; height: 80px; }
		.bbc-gallery-item img { width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
		.bbc-gallery-remove { position: absolute; top: -6px; right: -6px; width: 20px; height: 20px; border-radius: 50%; background: #cc0000; color: #fff; border: none; cursor: pointer; font-size: 14px; line-height: 1; display: flex; align-items: center; justify-content: center; padding: 0; }

		/* Amenities grid */
		.bbc-amenities-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px 20px; }
		.bbc-amenity-category h4 { margin: 0 0 6px; font-size: 12px; text-transform: uppercase; color: #666; border-bottom: 1px solid #eee; padding-bottom: 4px; }
		.bbc-amenity-label { display: block; margin-bottom: 4px; font-size: 13px; }

		/* Remove button */
		.bbc-pkg-remove-row { width: 28px; height: 28px; padding: 0; line-height: 1; font-size: 16px; display: flex; align-items: center; justify-content: center; }
		</style>
		<?php
	}

	// -------------------------------------------------------------------------
	// Scripts
	// -------------------------------------------------------------------------

	public function inline_scripts() {
		$screen = get_current_screen();
		if ( ! $screen || $screen->post_type !== 'bbc_package' ) return;
		$feat_placeholder   = esc_js( __( 'e.g. Complimentary champagne', 'boat-booking-core' ) );
		$dur_placeholder    = esc_js( __( 'e.g. 4-Hour Sunset Cruise', 'boat-booking-core' ) );
		$dur_hours_label    = esc_js( __( 'Hours', 'boat-booking-core' ) );
		$dur_price_label    = esc_js( __( 'Price ($)', 'boat-booking-core' ) );
		?>
		<script>
		jQuery(function($) {

			// ---- Features ----
			$('#bbc-pkg-add-feature').on('click', function() {
				$('#bbc-pkg-features-list').append(
					'<div class="bbc-pkg-feature-row">' +
					'<input type="text" name="bbc_pkg_features[]" placeholder="<?php echo $feat_placeholder; ?>" class="regular-text">' +
					'<button type="button" class="button bbc-pkg-remove-row">&times;</button>' +
					'</div>'
				);
			});

			// ---- Durations ----
			$('#bbc-pkg-add-duration').on('click', function() {
				$('#bbc-pkg-durations-list').append(
					'<div class="bbc-pkg-duration-row">' +
					'<input type="text" name="bbc_pkg_durations[label][]" placeholder="<?php echo $dur_placeholder; ?>" class="regular-text">' +
					'<input type="number" name="bbc_pkg_durations[hours][]" min="1" step="0.5" class="small-text" placeholder="4">' +
					'<input type="number" name="bbc_pkg_durations[price][]" min="0" step="0.01" class="regular-text" placeholder="500.00">' +
					'<button type="button" class="button bbc-pkg-remove-row">&times;</button>' +
					'</div>'
				);
			});

			// ---- Remove any repeatable row ----
			$(document).on('click', '.bbc-pkg-remove-row', function() {
				$(this).closest('.bbc-pkg-feature-row, .bbc-pkg-duration-row').remove();
			});

			// ---- Gallery ----
			var galleryFrame;
			$('#bbc-pkg-add-gallery-images').on('click', function(e) {
				e.preventDefault();
				if ( galleryFrame ) {
					galleryFrame.open();
					return;
				}
				galleryFrame = wp.media({
					title: '<?php echo esc_js( __( 'Select Package Gallery Images', 'boat-booking-core' ) ); ?>',
					button: { text: '<?php echo esc_js( __( 'Add to Gallery', 'boat-booking-core' ) ); ?>' },
					multiple: true
				});
				galleryFrame.on('select', function() {
					var selection = galleryFrame.state().get('selection');
					var $grid = $('#bbc-pkg-gallery-grid');
					selection.each(function(attachment) {
						var a = attachment.toJSON();
						var thumb = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
						$grid.append(
							'<div class="bbc-gallery-item" data-id="' + a.id + '">' +
							'<img src="' + thumb + '" alt="">' +
							'<button type="button" class="bbc-gallery-remove" title="Remove">&times;</button>' +
							'<input type="hidden" name="bbc_pkg_gallery[]" value="' + a.id + '">' +
							'</div>'
						);
					});
				});
				galleryFrame.open();
			});

			$(document).on('click', '.bbc-gallery-remove', function() {
				$(this).closest('.bbc-gallery-item').remove();
			});
		});
		</script>
		<?php
	}
}
