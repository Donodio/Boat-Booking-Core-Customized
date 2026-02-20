<?php
/**
 * Template Loader
 * 
 * Provides safe template loading with theme override support
 */

namespace BoatBookingCore\Core;

if (!defined('ABSPATH')) {
	exit;
}

class TemplateLoader
{

	/**
	 * Template path in plugin
	 */
	protected $plugin_template_path;

	/**
	 * Template path in theme
	 */
	protected $theme_template_path;

	/**
	 * Constructor
	 */
	public function __construct()
	{
		$this->plugin_template_path = BOAT_BOOKING_CORE_PATH . 'templates/';
		$this->theme_template_path = 'boat-booking-core/';

		// Use lower priority to allow themes to override
		add_filter('template_include', array($this, 'template_loader'), 20);
		add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));

		// Add theme support filters
		add_filter('single_template', array($this, 'get_single_template'), 10, 3);
		add_filter('archive_template', array($this, 'get_archive_template'), 10, 3);
	}

	/**
	 * Get single boat template
	 * 
	 * @param string $template Template path
	 * @return string Template path
	 */
	public function get_single_template($template)
	{
		// Only handle boat post type
		if (get_post_type() !== 'boat') {
			return $template;
		}

		// Check if theme has a custom template first
		$theme_template = locate_template(array(
			'single-boat.php',
			'boat-booking-core/single-boat.php',
		));

		if ($theme_template) {
			return $theme_template;
		}

		// Use plugin template as fallback
		$plugin_template = $this->plugin_template_path . 'single-boat.php';
		if (file_exists($plugin_template)) {
			return $plugin_template;
		}

		return $template;
	}

	/**
	 * Get archive boat template
	 * 
	 * @param string $template Template path
	 * @return string Template path
	 */
	public function get_archive_template($template)
	{
		// Only handle boat post type
		if (!is_post_type_archive('boat') && get_post_type() !== 'boat') {
			return $template;
		}

		// Check if theme has a custom template first
		$theme_template = locate_template(array(
			'archive-boat.php',
			'boat-booking-core/archive-boat.php',
		));

		if ($theme_template) {
			return $theme_template;
		}

		// Use plugin template as fallback
		$plugin_template = $this->plugin_template_path . 'archive-boat.php';
		if (file_exists($plugin_template)) {
			return $plugin_template;
		}

		return $template;
	}

	/**
	 * Legacy template loader for backward compatibility
	 */
	public function template_loader($template)
	{
		// Let the specific filters handle it
		return $template;
	}

	/**
	 * Locate template file with theme override support
	 * 
	 * @param string $template_name Template file name
	 * @return string Template file path
	 */
	public function locate_template($template_name)
	{
		// Check theme first (with subdirectory)
		$template = locate_template(array(
			$this->theme_template_path . $template_name,
			$template_name,
		));

		// If not in theme, use plugin template
		if (!$template) {
			$template = $this->plugin_template_path . $template_name;
		}

		// Return template if it exists
		return file_exists($template) ? $template : '';
	}

	/**
	 * Get template part with theme override support
	 * 
	 * @param string $slug Template slug
	 * @param string $name Template name (optional)
	 * @param array  $args Arguments to pass to template
	 */
	public function get_template_part($slug, $name = null, $args = array())
	{
		$templates = array();

		if (isset($name)) {
			$templates[] = $this->theme_template_path . "{$slug}-{$name}.php";
			$templates[] = "{$slug}-{$name}.php";
		}

		$templates[] = $this->theme_template_path . "{$slug}.php";
		$templates[] = "{$slug}.php";

		$template = locate_template($templates);

		if (!$template) {
			$fallback = $this->plugin_template_path . "{$slug}.php";
			if (file_exists($fallback)) {
				$template = $fallback;
			}
		}

		if ($template) {
			load_template($template, false, $args);
		}
	}

	/**
	 * Enqueue public assets
	 * FAULT TOLERANCE: Always load on frontend to ensure Elementor widgets work
	 */
	public function enqueue_public_assets()
	{
		// Only on frontend (not admin)
		if (is_admin()) {
			return;
		}

		// Performance Optimization: Only load on boat posts, archives, or pages with shortcode
		$should_load = is_singular('boat') || is_post_type_archive('boat');

		if (!$should_load) {
			global $post;
			if ($post && (has_shortcode($post->post_content, 'bbc_booking_form') || has_shortcode($post->post_content, 'boat_booking_form'))) {
				$should_load = true;
			}
		}

		// Allow filtering for special cases
		$should_load = apply_filters('bbc_should_load_assets', $should_load);

		if (!$should_load) {
			return;
		}

		// Main plugin styles
		wp_enqueue_style(
			'boat-booking-public',
			BOAT_BOOKING_CORE_URL . 'public/css/boat-booking-public.css',
			array(),
			BOAT_BOOKING_CORE_VERSION
		);

		// Main plugin scripts (no longer depends on flatpickr — uses custom price-card calendar)
		wp_enqueue_script(
			'boat-booking-public',
			BOAT_BOOKING_CORE_URL . 'public/js/boat-booking-public.js',
			array('jquery'),
			BOAT_BOOKING_CORE_VERSION,
			true
		);

		// Localize script for AJAX
		wp_localize_script(
			'boat-booking-public',
			'boat_booking_ajax',
			array(
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('bbc_booking_nonce'),
			)
		);

		// Localize strings for JavaScript
		wp_localize_script(
			'boat-booking-public',
			'boat_booking_core_i18n',
			array(
				'select_date' => __('Please select a start date and time', 'boat-booking-core'),
				'fill_details' => __('Please fill name and email', 'boat-booking-core'),
				'processing' => __('Processing...', 'boat-booking-core'),
				'error' => __('Error. Please try again.', 'boat-booking-core'),
				'confirm' => __('Confirm Booking', 'boat-booking-core'),
			)
		);
	}
}
