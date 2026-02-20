<?php

namespace BoatBookingCore\Frontend;

/**
 * Search functionality for boats
 */
class SearchHandler
{

	public function __construct()
	{
		add_action('wp_ajax_bbc_search_boats', array($this, 'ajax_search_boats'));
		add_action('wp_ajax_nopriv_bbc_search_boats', array($this, 'ajax_search_boats'));
		add_action('wp_ajax_bbc_filter_boats', array($this, 'ajax_filter_boats'));
		add_action('wp_ajax_nopriv_bbc_filter_boats', array($this, 'ajax_filter_boats'));
		add_action('wp_ajax_bbc_calculate_price', array($this, 'ajax_calculate_price'));
		add_shortcode('boat_search', array($this, 'render_search_form'));
		add_action('pre_get_posts', array($this, 'modify_archive_query'));
	}

	/**
	 * AJAX search for boats
	 */
	public function ajax_search_boats()
	{
		check_ajax_referer('bbc_booking_nonce', 'nonce');

		$search_query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
		$location = isset($_POST['location']) ? sanitize_text_field($_POST['location']) : '';
		$boat_type = isset($_POST['boat_type']) ? sanitize_text_field($_POST['boat_type']) : '';
		$min_price = isset($_POST['min_price']) ? floatval($_POST['min_price']) : 0;
		$max_price = isset($_POST['max_price']) ? floatval($_POST['max_price']) : 0;
		$guests = isset($_POST['guests']) ? intval($_POST['guests']) : 0;
		$date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
		$date_to = isset($_POST['date_to']) ? sanitize_text_field($_POST['date_to']) : '';

		$args = array(
			'post_type' => 'boat',
			'posts_per_page' => 20,
			'post_status' => 'publish',
		);

		$meta_query = array();

		// Search query
		if ($search_query) {
			$args['s'] = $search_query;
		}

		// Location filter
		if ($location) {
			$meta_query[] = array(
				'key' => '_bbc_location',
				'value' => $location,
				'compare' => 'LIKE',
			);
		}

		// Boat type filter
		if ($boat_type) {
			$meta_query[] = array(
				'key' => '_bbc_boat_type',
				'value' => $boat_type,
				'compare' => '=',
			);
		}

		// Price range filter
		if ($min_price || $max_price) {
			$price_query = array('relation' => 'OR');

			if ($min_price && $max_price) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => array($min_price, $max_price),
					'type' => 'NUMERIC',
					'compare' => 'BETWEEN',
				);
			} elseif ($min_price) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $min_price,
					'type' => 'NUMERIC',
					'compare' => '>=',
				);
			} elseif ($max_price) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $max_price,
					'type' => 'NUMERIC',
					'compare' => '<=',
				);
			}

			$meta_query[] = $price_query;
		}

		// Guests filter
		if ($guests) {
			$meta_query[] = array(
				'key' => '_bbc_max_guests',
				'value' => $guests,
				'type' => 'NUMERIC',
				'compare' => '>=',
			);
		}

		if (!empty($meta_query)) {
			if (count($meta_query) > 1) {
				$meta_query['relation'] = 'AND';
			}
			$args['meta_query'] = $meta_query;
		}

		$query = new \WP_Query($args);
		$results = array();

		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();

				$boat_id = get_the_ID();
				$price_day = get_post_meta($boat_id, '_bbc_price_day', true);
				$price_hour = get_post_meta($boat_id, '_bbc_price_hour', true);
				$location_meta = get_post_meta($boat_id, '_bbc_location', true);
				$max_guests = get_post_meta($boat_id, '_bbc_max_guests', true);
				$length = get_post_meta($boat_id, '_bbc_length', true);
				$length_unit = get_post_meta($boat_id, '_bbc_length_unit', true) ?: 'ft';
				$gallery = get_post_meta($boat_id, '_bbc_gallery', true);

				// Get first gallery image
				$image = '';
				if (!empty($gallery) && is_array($gallery)) {
					$image = wp_get_attachment_image_url($gallery[0], 'medium');
				} elseif (has_post_thumbnail()) {
					$image = get_the_post_thumbnail_url($boat_id, 'medium');
				}

				$results[] = array(
					'id' => $boat_id,
					'title' => get_the_title(),
					'url' => get_permalink(),
					'excerpt' => wp_trim_words(get_the_excerpt(), 20),
					'image' => $image,
					'price_day' => $price_day ? '$' . number_format($price_day) : '',
					'price_hour' => $price_hour ? '$' . number_format($price_hour) : '',
					'location' => $location_meta,
					'guests' => $max_guests,
					'length' => $length ? $length . ' ' . $length_unit : '',
				);
			}
		}

		wp_reset_postdata();

		wp_send_json_success(array(
			'results' => $results,
			'total' => $query->found_posts,
		));
	}

	/**
	 * AJAX filter boats for archive page
	 */
	public function ajax_filter_boats()
	{
		$boat_type = isset($_GET['boat_type']) ? sanitize_text_field(wp_unslash($_GET['boat_type'])) : '';
		$location = isset($_GET['location']) ? sanitize_text_field(wp_unslash($_GET['location'])) : '';
		$price_min = isset($_GET['price_min']) ? floatval($_GET['price_min']) : 0;
		$price_max = isset($_GET['price_max']) ? floatval($_GET['price_max']) : 0;
		$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;

		$args = array(
			'post_type' => 'boat',
			'posts_per_page' => 20,
			'post_status' => 'publish',
		);

		$meta_query = array();

		// Boat type filter
		if ($boat_type) {
			$meta_query[] = array(
				'key' => '_bbc_boat_type',
				'value' => $boat_type,
				'compare' => '=',
			);
		}

		// Location filter
		if ($location) {
			$meta_query[] = array(
				'key' => '_bbc_location',
				'value' => $location,
				'compare' => 'LIKE',
			);
		}

		// Price range filter
		if ($price_min || $price_max) {
			$price_query = array('relation' => 'OR');
			if ($price_min && $price_max) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => array($price_min, $price_max),
					'type' => 'NUMERIC',
					'compare' => 'BETWEEN',
				);
			} elseif ($price_min) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $price_min,
					'type' => 'NUMERIC',
					'compare' => '>=',
				);
			} elseif ($price_max) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $price_max,
					'type' => 'NUMERIC',
					'compare' => '<=',
				);
			}
			$meta_query[] = $price_query;
		}

		// Guests filter
		if ($guests) {
			$meta_query[] = array(
				'key' => '_bbc_max_guests',
				'value' => $guests,
				'type' => 'NUMERIC',
				'compare' => '>=',
			);
		}

		if (!empty($meta_query)) {
			if (count($meta_query) > 1) {
				$meta_query['relation'] = 'AND';
			}
			$args['meta_query'] = $meta_query;
		}

		$query = new \WP_Query($args);

		if ($query->have_posts()) {
			ob_start();
			while ($query->have_posts()) {
				$query->the_post();
				$boat_id = get_the_ID();

				$price_day = get_post_meta($boat_id, '_bbc_price_day', true);
				$boat_type_val = get_post_meta($boat_id, '_bbc_boat_type', true);
				$location_val = get_post_meta($boat_id, '_bbc_location', true);
				$length = get_post_meta($boat_id, '_bbc_length', true);
				$length_unit = get_post_meta($boat_id, '_bbc_length_unit', true) ?: 'ft';
				$max_guests = get_post_meta($boat_id, '_bbc_max_guests', true);
				$cabins = get_post_meta($boat_id, '_bbc_cabins', true);

				$boat_types = array(
					'yacht' => __('Yacht', 'boat-booking-core'),
					'sailboat' => __('Sailboat', 'boat-booking-core'),
					'catamaran' => __('Catamaran', 'boat-booking-core'),
					'motorboat' => __('Motorboat', 'boat-booking-core'),
					'fishing' => __('Fishing Boat', 'boat-booking-core'),
				);
				$boat_type_label = isset($boat_types[$boat_type_val]) ? $boat_types[$boat_type_val] : '';

				$main_image = get_the_post_thumbnail_url($boat_id, 'medium_large');

				// Output card HTML
				echo '<article class="bbc-boat-card">';
				echo '<a href="' . get_permalink() . '" class="bbc-boat-card-link">';
				echo '<div class="bbc-boat-image-wrap">';
				if ($main_image) {
					echo '<img src="' . esc_url($main_image) . '" class="bbc-boat-image" style="width: 100%; height: 100%; object-fit: cover;">';
				} else {
					echo '<div class="bbc-boat-image bbc-no-image"><span>' . __('No Image', 'boat-booking-core') . '</span></div>';
				}
				if ($boat_type_label) {
					echo '<span class="bbc-boat-type">' . esc_html($boat_type_label) . '</span>';
				}
				echo '</div>';
				echo '<div class="bbc-boat-content">';
				echo '<div class="bbc-name-price-row">';
				echo '<h3 class="bbc-boat-name">' . get_the_title() . '</h3>';
				echo '<div class="bbc-price-block">';
				if ($price_day) {
					echo '<span class="bbc-price-amount">$' . number_format($price_day) . '</span>';
					echo '<span class="bbc-price-unit">/ ' . __('day', 'boat-booking-core') . '</span>';
				}
				echo '</div></div>';
				if ($location_val) {
					echo '<div class="bbc-location-row"><span class="bbc-boat-location">' . esc_html($location_val) . '</span></div>';
				}
				$excerpt = get_the_excerpt();
				if ($excerpt) {
					echo '<div class="bbc-boat-excerpt">' . esc_html($excerpt) . '</div>';
				}
				echo '<div class="bbc-boat-specs">';
				if ($length) {
					echo '<span class="bbc-spec-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="18" rx="2"/><path d="M8 21h8"/><path d="M12 3v4"/></svg><span>' . esc_html($length . ' ' . $length_unit) . '</span></span>';
				}
				if ($max_guests) {
					echo '<span class="bbc-spec-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><span>' . esc_html($max_guests) . '</span></span>';
				}
				if ($cabins) {
					echo '<span class="bbc-spec-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg><span>' . esc_html($cabins) . '</span></span>';
				}
				echo '</div>';
				echo '<div class="bbc-boat-footer"><span class="bbc-book-btn">' . __('Book Now', 'boat-booking-core') . '</span></div>';
				echo '</div></a></article>';
			}
			$html = ob_get_clean();
			wp_reset_postdata();

			wp_send_json_success(array(
				'boats' => $query->posts,
				'html' => $html,
				'total' => $query->found_posts,
			));
		} else {
			wp_send_json_success(array(
				'boats' => array(),
				'html' => '',
				'total' => 0,
				'message' => __('No boats match your filters. Try adjusting your search criteria.', 'boat-booking-core'),
			));
		}
	}

	/**
	 * AJAX calculate price
	 */
	public function ajax_calculate_price()
	{
		check_ajax_referer('bbc_admin_nonce', 'nonce');

		$boat_id = isset($_POST['boat_id']) ? intval($_POST['boat_id']) : 0;
		$start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
		$end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';

		if (!$boat_id || !$start_date || !$end_date) {
			wp_send_json_error(array('message' => __('Missing required parameters', 'boat-booking-core')));
		}

		$price = \BoatBookingCore\Models\PricingCalculator::calculate($boat_id, $start_date, $end_date);

		wp_send_json_success(array(
			'price' => $price,
		));
	}

	/**
	 * Render search form shortcode
	 */
	public function render_search_form($atts)
	{
		$atts = shortcode_atts(array(
			'show_location' => 'yes',
			'show_type' => 'yes',
			'show_dates' => 'yes',
			'layout' => 'horizontal',
			'button_text' => __('Search', 'boat-booking-core'),
			'results_page' => '',
		), $atts);

		$layout_class = $atts['layout'] === 'vertical' ? 'layout-vertical' : 'layout-horizontal';
		$unique_id = 'bbc-search-' . uniqid();

		$boat_types = array(
			'yacht' => __('Yacht', 'boat-booking-core'),
			'sailboat' => __('Sailboat', 'boat-booking-core'),
			'catamaran' => __('Catamaran', 'boat-booking-core'),
			'motorboat' => __('Motorboat', 'boat-booking-core'),
			'fishing' => __('Fishing Boat', 'boat-booking-core'),
		);

		// Use custom results page or default
		if (!empty($atts['results_page'])) {
			$search_action = get_permalink($atts['results_page']);
		} else {
			$boats_page_id = get_option('bbc_boats_page_id');
			$search_action = $boats_page_id ? get_permalink($boats_page_id) : get_post_type_archive_link('boat');
		}

		ob_start();
		?>
		<div class="bbc-search-wrapper-v2" id="<?php echo esc_attr($unique_id); ?>">
			<form class="bbc-search-form-v2 <?php echo esc_attr($layout_class); ?>" method="get"
				action="<?php echo esc_url($search_action); ?>">

				<?php if ($atts['show_type'] === 'yes'): ?>
					<div class="bbc-search-group-v2 bbc-field-type">
						<label for="<?php echo esc_attr($unique_id); ?>_boat_type"><?php _e('Boat Type', 'boat-booking-core'); ?></label>
						<select name="boat_type" id="<?php echo esc_attr($unique_id); ?>_boat_type" class="bbc-search-select-clean-v2">
							<option value=""><?php _e('All Types', 'boat-booking-core'); ?></option>
							<?php foreach ($boat_types as $value => $label): ?>
								<option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($label); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="bbc-search-divider-v2"></div>
				<?php endif; ?>

				<?php if ($atts['show_location'] === 'yes'): ?>
					<div class="bbc-search-group-v2 bbc-field-location">
						<label for="<?php echo esc_attr($unique_id); ?>_location"><?php _e('Pick-up Location', 'boat-booking-core'); ?></label>
						<input type="text" name="location" id="<?php echo esc_attr($unique_id); ?>_location" 
							placeholder="<?php _e('Enter location', 'boat-booking-core'); ?>"
							class="bbc-search-input-clean-v2" autocomplete="off">
					</div>
					<div class="bbc-search-divider-v2"></div>
				<?php endif; ?>

				<?php if ($atts['show_dates'] === 'yes'): ?>
					<div class="bbc-search-group-v2 bbc-field-date">
						<label for="<?php echo esc_attr($unique_id); ?>_date_from"><?php _e('From', 'boat-booking-core'); ?></label>
						<input type="date" name="date_from" id="<?php echo esc_attr($unique_id); ?>_date_from" 
							class="bbc-search-input-clean-v2 bbc-date-input">
					</div>
					<div class="bbc-search-divider-v2"></div>

					<div class="bbc-search-group-v2 bbc-field-date">
						<label for="<?php echo esc_attr($unique_id); ?>_date_to"><?php _e('To', 'boat-booking-core'); ?></label>
						<input type="date" name="date_to" id="<?php echo esc_attr($unique_id); ?>_date_to" 
							class="bbc-search-input-clean-v2 bbc-date-input">
					</div>
				<?php endif; ?>

				<button type="submit" class="bbc-search-submit-btn-v2">
					<span class="bbc-btn-text"><?php echo esc_html($atts['button_text']); ?></span>
					<svg class="bbc-btn-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
						<circle cx="11" cy="11" r="8"></circle>
						<path d="m21 21-4.35-4.35"></path>
					</svg>
				</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Modify archive query based on search parameters
	 */
	public function modify_archive_query($query)
	{
		if (!is_admin() && $query->is_main_query() && is_post_type_archive('boat')) {
			$meta_query = array('relation' => 'AND');

			// Location filter
			if (!empty($_GET['location'])) {
				$meta_query[] = array(
					'key' => '_bbc_location',
					'value' => sanitize_text_field($_GET['location']),
					'compare' => 'LIKE',
				);
			}

			// Boat type filter
			if (!empty($_GET['boat_type'])) {
				$meta_query[] = array(
					'key' => '_bbc_boat_type',
					'value' => sanitize_text_field($_GET['boat_type']),
					'compare' => '=',
				);
			}

			// Guests filter (support both 'guests' and 'min_guests')
			$guests = 0;
			if (!empty($_GET['guests'])) {
				$guests = intval($_GET['guests']);
			} elseif (!empty($_GET['min_guests'])) {
				$guests = intval($_GET['min_guests']);
			}

			if ($guests > 0) {
				$meta_query[] = array(
					'key' => '_bbc_max_guests',
					'value' => $guests,
					'type' => 'NUMERIC',
					'compare' => '>=',
				);
			}

			// Cabins filter
			if (!empty($_GET['min_cabins'])) {
				$meta_query[] = array(
					'key' => '_bbc_cabins',
					'value' => intval($_GET['min_cabins']),
					'type' => 'NUMERIC',
					'compare' => '>=',
				);
			}

			// Price range filter (support min_price/max_price and price_min/price_max)
			$min_price = 0;
			if (!empty($_GET['min_price'])) {
				$min_price = floatval($_GET['min_price']);
			} elseif (!empty($_GET['price_min'])) {
				$min_price = floatval($_GET['price_min']);
			}

			$max_price = 0;
			if (!empty($_GET['max_price'])) {
				$max_price = floatval($_GET['max_price']);
			} elseif (!empty($_GET['price_max'])) {
				$max_price = floatval($_GET['price_max']);
			}

			if ($min_price || $max_price) {
				// Filter by daily price
				if ($min_price && $max_price) {
					$meta_query[] = array(
						'key' => '_bbc_price_day',
						'value' => array($min_price, $max_price),
						'type' => 'NUMERIC',
						'compare' => 'BETWEEN',
					);
				} elseif ($min_price) {
					$meta_query[] = array(
						'key' => '_bbc_price_day',
						'value' => $min_price,
						'type' => 'NUMERIC',
						'compare' => '>=',
					);
				} elseif ($max_price) {
					$meta_query[] = array(
						'key' => '_bbc_price_day',
						'value' => $max_price,
						'type' => 'NUMERIC',
						'compare' => '<=',
					);
				}
			}

			if (count($meta_query) > 1) {
				$query->set('meta_query', $meta_query);
			}

			// Order by
			if (!empty($_GET['orderby'])) {
				switch ($_GET['orderby']) {
					case 'price':
						$query->set('meta_key', '_bbc_price_day');
						$query->set('orderby', 'meta_value_num');
						$query->set('order', 'ASC');
						break;
					case 'price_desc':
						$query->set('meta_key', '_bbc_price_day');
						$query->set('orderby', 'meta_value_num');
						$query->set('order', 'DESC');
						break;
					case 'title':
						$query->set('orderby', 'title');
						$query->set('order', 'ASC');
						break;
					case 'date':
					default:
						$query->set('orderby', 'date');
						$query->set('order', 'DESC');
						break;
				}
			}
		}
	}
}
