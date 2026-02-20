<?php

namespace BoatBookingCore\Core;

class Plugin
{

	protected $loader;
	protected $plugin_name;
	protected $version;

	public function __construct()
	{
		$this->plugin_name = 'boat-booking-core';
		$this->version = defined('BOAT_BOOKING_CORE_VERSION') ? BOAT_BOOKING_CORE_VERSION : '1.0.0';

		// Try to ensure database tables exist, but don't fail if they do
		if (method_exists('\BoatBookingCore\Core\Activator', 'check_tables')) {
			try {
				\BoatBookingCore\Core\Activator::check_tables();
			} catch (Exception $e) {
				// Silently continue - tables may not exist yet
			}
		}

		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	private function load_dependencies_safe()
	{
		// Only load what we absolutely need, with error handling

		// Initialize Loader - minimal functionality
		if (class_exists('\BoatBookingCore\Core\Loader')) {
			$this->loader = new Loader();
		}

		// Load CPTs - only in admin or when needed
		if (class_exists('\BoatBookingCore\Models\BoatCPT')) {
			try {
				new \BoatBookingCore\Models\BoatCPT();
			} catch (Exception $e) {
				// CPT may already be registered
			}
		}

		// Load Template Loader - needed for frontend
		if (class_exists('\BoatBookingCore\Core\TemplateLoader')) {
			try {
				new \BoatBookingCore\Core\TemplateLoader();
			} catch (Exception $e) {
				// Template loader failed - continue without it
			}
		}

		// Initialize Notifications - only if classes exist
		if (class_exists('\BoatBookingCore\Notifications\EmailNotifications')) {
			try {
				\BoatBookingCore\Notifications\EmailNotifications::init();
			} catch (Exception $e) {
				// Continue without email notifications
			}
		}

		if (class_exists('\BoatBookingCore\Notifications\CronJobs')) {
			try {
				\BoatBookingCore\Notifications\CronJobs::init();
			} catch (Exception $e) {
				// Continue without cron jobs
			}
		}

		// Initialize Frontend Handlers - wrap in class_exists
		if (class_exists('\BoatBookingCore\Frontend\BookingHandler')) {
			try {
				new \BoatBookingCore\Frontend\BookingHandler();
			} catch (Exception $e) {
				// Continue without booking handler
			}
		}

		// Initialize Payment Manager - CRITICAL for payments to work
		if (class_exists('\BoatBookingCore\Integrations\PaymentManager')) {
			try {
				\BoatBookingCore\Integrations\PaymentManager::init();
			} catch (Exception $e) {
				// Continue without payment manager
			}
		}

	}

	private function define_admin_hooks()
	{
		// Admin hooks - Initialize Admin class
		if (is_admin()) {
			new \BoatBookingCore\Admin\Admin();
		}
	}

	public function init_elementor()
	{
		// Initialize Elementor - hook to plugins_loaded to be safe
		add_action('plugins_loaded', function () {
			if (defined('ELEMENTOR_VERSION')) {
				add_action('elementor/init', function () {
					if (class_exists('\BoatBookingCore\Elementor\ElementorInit')) {
						try {
							new \BoatBookingCore\Elementor\ElementorInit();
						} catch (\Exception $e) {
							// Continue without Elementor
						}
					}
				});
			}
		});
	}

	private function define_public_hooks()
	{
		// Register shortcodes
		add_shortcode('bbc_booking_form', array($this, 'render_booking_form_shortcode'));
	}

	public function render_booking_form_shortcode($atts)
	{
		// Fault-tolerant shortcode rendering
		try {
			$atts = shortcode_atts(array(
				'boat_id' => 0,
			), $atts, 'bbc_booking_form');

			$boat_id = intval($atts['boat_id']);

			// If no boat_id provided, try to get from current post
			if (!$boat_id) {
				$boat_id = get_the_ID();
			}

			// Validate we have a valid boat post
			if (!$boat_id || get_post_type($boat_id) !== 'boat') {
				return ''; // Don't show anything on non-boat pages
			}

			// Make sure constants are defined
			if (!defined('BOAT_BOOKING_CORE_PATH')) {
				return '';
			}

			// Check template exists
			$template_path = BOAT_BOOKING_CORE_PATH . 'templates/booking-form.php';
			if (!file_exists($template_path)) {
				return '<p class="bbc-error">Booking form template not found.</p>';
			}

			// Get boat pricing
			$price_hour = get_post_meta($boat_id, '_bbc_price_hour', true);
			$price_day = get_post_meta($boat_id, '_bbc_price_day', true);
			$price_week = get_post_meta($boat_id, '_bbc_price_week', true);
			$max_guests = get_post_meta($boat_id, '_bbc_max_guests', true);
			$widget_id = 'bbc-booking-' . uniqid();

			// Load template with variables in scope
			ob_start();
			extract(compact('boat_id', 'price_hour', 'price_day', 'price_week', 'max_guests', 'widget_id'));
			include $template_path;
			return ob_get_clean();

		} catch (Exception $e) {
			// Return empty on error to prevent white screen
			return '';
		} catch (Error $e) {
			// Handle PHP 7+ Error class
			return '';
		}
	}

	public function run()
	{
		if ($this->loader) {
			$this->loader->run();
		}
		// Load dependencies safely
		$this->load_dependencies_safe();

		// Initialize Elementor
		$this->init_elementor();
	}

	public function get_plugin_name()
	{
		return $this->plugin_name;
	}

	public function get_version()
	{
		return $this->version;
	}

	public function get_loader()
	{
		return $this->loader;
	}
}
