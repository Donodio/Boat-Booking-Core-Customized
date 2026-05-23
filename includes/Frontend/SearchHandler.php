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

				$boat_types = bbc_get_boat_types_assoc();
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
			'layout'        => 'horizontal',
			'button_text'   => '',
			'results_page'  => '',
			'show_location' => 'yes',
			'show_type'     => 'yes',
			'show_dates'    => 'yes',
			'show_guests'   => 'yes',
		), $atts);

		// Read admin search form settings
		$s = get_option('bbc_search_form_settings', []);

		// Default button text (shortcode att > saved setting > "Search Fleet")
		if (!empty($atts['button_text'])) {
			$button_text = $atts['button_text'];
		} elseif (!empty($s['button_text'])) {
			$button_text = $s['button_text'];
		} else {
			$button_text = __('Search Fleet', 'boat-booking-core');
		}

		// Fields — fall back to defaults if not configured
		if (!empty($s['fields']) && is_array($s['fields'])) {
			$fields = $s['fields'];
		} elseif (class_exists('\BoatBookingCore\Admin\Settings')) {
			$fields = \BoatBookingCore\Admin\Settings::get_default_search_fields();
		} else {
			$fields = array();
		}

		// Apply Elementor show/hide toggles — these control presence independently of the admin repeater.
		// show_X='no' removes the matching field; show_X='yes' ensures one exists (adds a default row if missing).
		$has_field = function ($name) use (&$fields) {
			foreach ($fields as $f) {
				if (!empty($f['name']) && $f['name'] === $name) return true;
			}
			return false;
		};
		$ensure_field = function ($defaults) use (&$fields, $has_field) {
			if (!$has_field($defaults['name'])) {
				$fields[] = $defaults;
			} else {
				// Force enabled if it exists but is disabled
				foreach ($fields as &$f) {
					if (!empty($f['name']) && $f['name'] === $defaults['name']) {
						$f['enabled'] = '1';
					}
				}
				unset($f);
			}
		};
		$remove_field = function ($name) use (&$fields) {
			$fields = array_values(array_filter($fields, function ($f) use ($name) {
				return empty($f['name']) || $f['name'] !== $name;
			}));
		};

		if ($atts['show_location'] === 'no') {
			$remove_field('location');
		} else {
			$ensure_field(['enabled'=>'1','label'=>'Destination','name'=>'location','type'=>'text','placeholder'=>'Where to?','icon'=>'location','options_source'=>'']);
		}
		if ($atts['show_type'] === 'no') {
			$remove_field('boat_type');
		} else {
			$ensure_field(['enabled'=>'1','label'=>'Boat Type','name'=>'boat_type','type'=>'select','placeholder'=>'All Types','icon'=>'boat','options_source'=>'boat_types']);
		}
		if ($atts['show_dates'] === 'no') {
			$remove_field('dates');
			$remove_field('date_from');
			$remove_field('date_to');
			// also remove any other date-typed field
			$fields = array_values(array_filter($fields, function ($f) {
				return empty($f['type']) || $f['type'] !== 'date';
			}));
		} else {
			if (!$has_field('dates') && !$has_field('date_from') && !$has_field('date_to')) {
				$ensure_field(['enabled'=>'1','label'=>'Dates','name'=>'dates','type'=>'date','placeholder'=>'Select dates','icon'=>'calendar','options_source'=>'']);
			}
		}
		if ($atts['show_guests'] === 'no') {
			$remove_field('guests');
		} else {
			$ensure_field(['enabled'=>'1','label'=>'Guests','name'=>'guests','type'=>'select','placeholder'=>'How many?','icon'=>'guests','options_source'=>'guests_list']);
		}

		// Filter to only enabled fields with a name
		$fields = array_values(array_filter($fields, function ($f) {
			return !empty($f['enabled']) && $f['enabled'] === '1' && !empty($f['name']);
		}));

		$unique_id  = 'bbc-search-' . uniqid();
		$boat_types = function_exists('bbc_get_boat_types_assoc') ? bbc_get_boat_types_assoc() : array();

		// Use custom results page or default
		if (!empty($atts['results_page'])) {
			$search_action = get_permalink($atts['results_page']);
		} else {
			$boats_page_id = get_option('bbc_boats_page_id');
			$search_action = $boats_page_id ? get_permalink($boats_page_id) : get_post_type_archive_link('boat');
		}

		// Icon library — matches the OC Search Form widget's icon_map
		$icons = array(
			'boat'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 21c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.5 0 2.5 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1"/><path d="M19.38 20A11.6 11.6 0 0 0 21 14l-9-4-9 4c0 2.9.94 5.34 2.81 7.76"/><path d="M19 13V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v6"/><path d="M12 1v4"/></svg>',
			'location' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
			'calendar' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
			'guests'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
			'search'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
			'clock'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
		);

		// Build grid-template-columns to match OC Elementor widget exactly
		$col_count = count($fields);
		$cols      = array();
		for ($i = 0; $i < $col_count; $i++) {
			$cols[] = '1fr';
			if ($i < $col_count - 1) $cols[] = 'auto';
		}
		$cols[] = 'auto'; // divider before button
		$cols[] = 'auto'; // button
		$grid_cols = implode(' ', $cols);

		// Enqueue Flatpickr for themed date pickers
		wp_enqueue_style('flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', [], '4.6.13');
		wp_enqueue_script('flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', [], '4.6.13', true);

		// Scoped wrapper class for safe style block (matches OC: `.oc-sf` + unique id)
		ob_start();
		?>
		<style>
		#<?php echo esc_attr($unique_id); ?>.oc-sf{display:grid;grid-template-columns:<?php echo esc_html($grid_cols); ?>;align-items:stretch;background:rgba(26,34,51,.75);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border:1px solid rgba(217,178,48,.12);border-radius:1rem;overflow:hidden;width:100%;padding:.5rem;box-shadow:0 8px 32px rgba(0,0,0,.4)}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__field{padding:.5rem 1.25rem;display:flex;flex-direction:column;gap:.35rem;cursor:pointer;min-width:0;position:relative}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__field:hover{background:rgba(255,255,255,.02)}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__label{font-size:.6rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:var(--primary,#d9b230);white-space:nowrap;pointer-events:none}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__input-wrap{display:flex;align-items:center;gap:.5rem}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__icon{flex-shrink:0;color:rgba(240,236,227,.45);display:flex;pointer-events:none}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__input{background:none;border:none;outline:none;font-size:.9375rem;color:var(--text,#f0ece3);width:100%;font-family:inherit;padding:0;cursor:inherit}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__input::placeholder{color:rgba(240,236,227,.5)}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__select{background:none;border:none;outline:none;font-size:.9375rem;color:var(--text,#f0ece3);width:100%;font-family:inherit;cursor:pointer;appearance:none;-webkit-appearance:none;padding:0}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__select option{background:#0a101a;color:#f0ece3}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__chevron{flex-shrink:0;color:rgba(240,236,227,.45);pointer-events:none;display:flex}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__divider{width:1px;background:rgba(255,255,255,.1);align-self:center;height:36px;flex-shrink:0}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__btn{display:flex;align-items:center;justify-content:center;gap:.625rem;background:var(--primary,#d9b230);color:#0a0f1a;border:none;padding:1rem 2.5rem;font-size:.9375rem;font-weight:800;letter-spacing:.04em;cursor:pointer;white-space:nowrap;font-family:inherit;flex-shrink:0;transition:opacity .2s;border-radius:12px;min-width:180px}
		#<?php echo esc_attr($unique_id); ?> .oc-sf__btn:hover{opacity:.88}
		@media(max-width:768px){#<?php echo esc_attr($unique_id); ?>.oc-sf{grid-template-columns:1fr!important;max-width:480px;border-radius:.875rem;padding:.75rem}#<?php echo esc_attr($unique_id); ?> .oc-sf__divider{width:100%;height:1px}#<?php echo esc_attr($unique_id); ?> .oc-sf__btn{width:100%;padding:1rem 1.5rem;border-radius:.75rem}}
		/* Dark-themed Flatpickr calendar to match OC design */
		.oc-sf-fp.flatpickr-calendar{background:#111a28!important;border:1px solid rgba(217,178,48,.2)!important;box-shadow:0 12px 40px rgba(0,0,0,.5)!important}
		.oc-sf-fp .flatpickr-day{color:#f0ece3!important}
		.oc-sf-fp .flatpickr-day.selected,.oc-sf-fp .flatpickr-day.selected:hover,.oc-sf-fp .flatpickr-day.startRange,.oc-sf-fp .flatpickr-day.endRange{background:#d9b230!important;border-color:#d9b230!important;color:#0a0f1a!important}
		.oc-sf-fp .flatpickr-day.inRange{background:rgba(217,178,48,.2)!important;border-color:rgba(217,178,48,.2)!important;color:#f0ece3!important;box-shadow:-5px 0 0 rgba(217,178,48,.2),5px 0 0 rgba(217,178,48,.2)!important}
		.oc-sf-fp .flatpickr-day:hover{background:rgba(217,178,48,.15)!important}
		.oc-sf-fp .flatpickr-day.flatpickr-disabled,.oc-sf-fp .flatpickr-day.prevMonthDay,.oc-sf-fp .flatpickr-day.nextMonthDay{color:#94a3b8!important;opacity:.4}
		.oc-sf-fp .flatpickr-months,.oc-sf-fp .flatpickr-months .flatpickr-month,.oc-sf-fp .flatpickr-weekdays,.oc-sf-fp span.flatpickr-weekday{background:#0a0f1a!important;color:#94a3b8!important;fill:#94a3b8!important}
		.oc-sf-fp .flatpickr-current-month,.oc-sf-fp .flatpickr-current-month .flatpickr-monthDropdown-months,.oc-sf-fp .flatpickr-current-month input.cur-year{color:#f0ece3!important;background:transparent!important}
		.oc-sf-fp .flatpickr-current-month .flatpickr-monthDropdown-months .flatpickr-monthDropdown-month{background:#111a28!important;color:#f0ece3!important}
		.oc-sf-fp .flatpickr-prev-month,.oc-sf-fp .flatpickr-next-month{fill:#d9b230!important;color:#d9b230!important}
		.oc-sf-fp .flatpickr-prev-month:hover svg,.oc-sf-fp .flatpickr-next-month:hover svg{fill:#d9b230!important}
		</style>
		<form id="<?php echo esc_attr($unique_id); ?>" class="oc-sf" action="<?php echo esc_url($search_action); ?>" method="get">
			<?php
			$idx = 0;
			foreach ($fields as $f) :
				$ftype   = !empty($f['type']) ? $f['type'] : 'text';
				$fname   = sanitize_key($f['name']);
				$flabel  = !empty($f['label']) ? $f['label'] : ucwords(str_replace('_', ' ', $fname));
				$fplace  = isset($f['placeholder']) ? $f['placeholder'] : '';
				$ficon   = !empty($f['icon']) && isset($icons[$f['icon']]) ? $icons[$f['icon']] : '';
				$fsrc    = isset($f['options_source']) ? $f['options_source'] : '';
				?>
				<div class="oc-sf__field">
					<span class="oc-sf__label"><?php echo esc_html($flabel); ?></span>
					<div class="oc-sf__input-wrap">
						<?php if ($ficon) : ?>
							<span class="oc-sf__icon"><?php echo $ficon; // safe, static library ?></span>
						<?php endif; ?>
						<?php if ($ftype === 'select') : ?>
							<select class="oc-sf__select" name="<?php echo esc_attr($fname); ?>">
								<?php if ($fplace !== '') : ?>
									<option value=""><?php echo esc_html($fplace); ?></option>
								<?php endif; ?>
								<?php if ($fsrc === 'boat_types') : ?>
									<?php foreach ($boat_types as $v => $l) : ?>
										<option value="<?php echo esc_attr($v); ?>"><?php echo esc_html($l); ?></option>
									<?php endforeach; ?>
								<?php elseif ($fsrc === 'guests_list') : ?>
									<?php foreach ([1,2,3,4,5,6,7,8,9,10,12,15,20] as $n) : ?>
										<option value="<?php echo (int) $n; ?>"><?php echo (int) $n; ?> <?php echo esc_html(_n('guest', 'guests', $n, 'boat-booking-core')); ?></option>
									<?php endforeach; ?>
								<?php endif; ?>
							</select>
							<span class="oc-sf__chevron"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
						<?php elseif ($ftype === 'date') : ?>
							<input class="oc-sf__input oc-sf__date" type="text" name="<?php echo esc_attr($fname); ?>" placeholder="<?php echo esc_attr($fplace); ?>" readonly autocomplete="off" data-fp-name="<?php echo esc_attr($fname); ?>">
						<?php elseif ($ftype === 'number') : ?>
							<input class="oc-sf__input" type="number" name="<?php echo esc_attr($fname); ?>" placeholder="<?php echo esc_attr($fplace); ?>" min="0">
						<?php else : ?>
							<input class="oc-sf__input" type="text" name="<?php echo esc_attr($fname); ?>" placeholder="<?php echo esc_attr($fplace); ?>" autocomplete="off">
						<?php endif; ?>
					</div>
				</div>
				<?php if ($idx < count($fields) - 1) : ?>
					<div class="oc-sf__divider"></div>
				<?php endif; ?>
				<?php $idx++;
			endforeach; ?>

			<div class="oc-sf__divider"></div>
			<button class="oc-sf__btn" type="submit">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				<?php echo esc_html($button_text); ?>
			</button>
		</form>
		<script>
		(function(){
			var form = document.getElementById('<?php echo esc_js($unique_id); ?>');
			if (!form) return;

			// Click anywhere on a field to focus its input/select/date
			form.querySelectorAll('.oc-sf__field').forEach(function(field){
				field.addEventListener('click', function(e){
					if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT') return;
					var target = field.querySelector('input, select');
					if (!target) return;
					if (target.tagName === 'SELECT') {
						target.focus();
						// Try to open the native dropdown
						try {
							var ev = document.createEvent('MouseEvents');
							ev.initMouseEvent('mousedown', true, true, window);
							target.dispatchEvent(ev);
						} catch(err) {}
					} else if (target.classList.contains('oc-sf__date') && target._flatpickr) {
						target._flatpickr.open();
					} else {
						target.focus();
						if (typeof target.click === 'function') target.click();
					}
				});
			});

			// Init Flatpickr on date fields once the library is ready
			function initFP(){
				if (typeof window.flatpickr === 'undefined') {
					return setTimeout(initFP, 50);
				}
				var dates = form.querySelectorAll('.oc-sf__date');
				if (!dates.length) return;

				// If there are exactly two date inputs named date_from / date_to, link them;
				// otherwise use single-mode for each.
				var fromEl = form.querySelector('.oc-sf__date[data-fp-name="date_from"]');
				var toEl   = form.querySelector('.oc-sf__date[data-fp-name="date_to"]');

				if (fromEl && toEl) {
					var fromFP = window.flatpickr(fromEl, {
						dateFormat: 'Y-m-d',
						minDate: 'today',
						disableMobile: true,
						appendTo: document.body,
						onOpen: function(_, __, fp){ fp.calendarContainer.classList.add('oc-sf-fp'); },
						onChange: function(sel){ if (toFP && sel[0]) toFP.set('minDate', sel[0]); }
					});
					var toFP = window.flatpickr(toEl, {
						dateFormat: 'Y-m-d',
						minDate: 'today',
						disableMobile: true,
						appendTo: document.body,
						onOpen: function(_, __, fp){ fp.calendarContainer.classList.add('oc-sf-fp'); }
					});
					dates.forEach(function(el){
						if (el === fromEl || el === toEl) return;
						window.flatpickr(el, {
							dateFormat: 'Y-m-d', minDate: 'today', disableMobile: true,
							appendTo: document.body,
							onOpen: function(_, __, fp){ fp.calendarContainer.classList.add('oc-sf-fp'); }
						});
					});
				} else {
					dates.forEach(function(el){
						// If field name is "dates" we use range mode (single calendar, two values)
						var isRange = el.getAttribute('data-fp-name') === 'dates';
						window.flatpickr(el, {
							mode: isRange ? 'range' : 'single',
							dateFormat: 'Y-m-d',
							minDate: 'today',
							disableMobile: true,
							appendTo: document.body,
							onOpen: function(_, __, fp){ fp.calendarContainer.classList.add('oc-sf-fp'); }
						});
					});
				}
			}

			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', initFP);
			} else {
				initFP();
			}
		})();
		</script>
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
