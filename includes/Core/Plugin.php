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

		// Register Packages CPT (always, so posts are accessible on frontend too)
		if (class_exists('\BoatBookingCore\Models\PackageCPT')) {
			try {
				new \BoatBookingCore\Models\PackageCPT();
			} catch (Exception $e) {
				// CPT may already be registered
			}
		}

		// Global Add-ons admin page (admin only, feature-gated)
		if (is_admin() && class_exists('\BoatBookingCore\Core\FeatureGate') && class_exists('\BoatBookingCore\Admin\GlobalAddonsAdmin')) {
			if (\BoatBookingCore\Core\FeatureGate::is_enabled(\BoatBookingCore\Core\FeatureGate::GLOBAL_ADDONS)) {
				try {
					new \BoatBookingCore\Admin\GlobalAddonsAdmin();
				} catch (Exception $e) {
					// Continue without global addons admin
				}
			}
		}

		// Package meta boxes (admin only, feature-gated)
		if (is_admin() && class_exists('\BoatBookingCore\Core\FeatureGate') && class_exists('\BoatBookingCore\Admin\PackageMetaBoxes')) {
			if (\BoatBookingCore\Core\FeatureGate::is_enabled(\BoatBookingCore\Core\FeatureGate::PACKAGES)) {
				try {
					new \BoatBookingCore\Admin\PackageMetaBoxes();
				} catch (Exception $e) {
					// Continue without package meta boxes
				}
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
		// Suppress Elementor v2 editor script dependency notice.
		// Elementor 3.26+ registers "elementor-v2-editor-components" before its own
		// sub-modules are registered, triggering a false _doing_it_wrong() warning.
		// This filter silences only that specific notice; all other WP notices remain.
		add_filter( 'doing_it_wrong_trigger_error', function ( $trigger, $function, $message ) {
			if ( $function === 'WP_Scripts::add' && strpos( $message, 'elementor-v2-editor' ) !== false ) {
				return false;
			}
			return $trigger;
		}, 10, 3 );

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
		add_shortcode('bbc_addon_upsell', array($this, 'render_addon_upsell_shortcode'));
		add_shortcode('bbc_packages', array($this, 'render_packages_shortcode'));
	}

	public function render_packages_shortcode($atts)
	{
		try {
			$atts = shortcode_atts(array(
				'label'    => '',
				'per_page' => -1,
			), $atts, 'bbc_packages');

			$query_args = array(
				'post_type'      => 'bbc_package',
				'post_status'    => 'publish',
				'posts_per_page' => intval($atts['per_page']),
				'orderby'        => 'date',
				'order'          => 'DESC',
			);

			if (!empty($atts['label'])) {
				$query_args['meta_query'] = array(
					array(
						'key'     => '_bbc_pkg_label',
						'value'   => sanitize_text_field($atts['label']),
						'compare' => '=',
					),
				);
			}

			$query    = new \WP_Query($query_args);
			$packages = $query->posts;

			$template_path = BOAT_BOOKING_CORE_PATH . 'templates/packages-grid.php';
			if (!file_exists($template_path)) {
				return '<p class="bbc-error">Packages template not found.</p>';
			}

			ob_start();
			include $template_path;
			return ob_get_clean();

		} catch (\Exception $e) {
			return '';
		} catch (\Error $e) {
			return '';
		}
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

	public function render_addon_upsell_shortcode( $atts )
	{
		try {
			$booking_id = isset( $_GET['booking_id'] ) ? intval( $_GET['booking_id'] ) : 0;

			if ( ! $booking_id ) {
				return '<p class="bbc-upsell-notice">' . esc_html__( 'No booking found.', 'boat-booking-core' ) . '</p>';
			}

			global $wpdb;
			$booking = $wpdb->get_row( $wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}bbc_bookings WHERE id = %d",
				$booking_id
			) );

			if ( ! $booking ) {
				return '<p class="bbc-upsell-notice">' . esc_html__( 'Booking not found.', 'boat-booking-core' ) . '</p>';
			}

			$boat_id = intval( $booking->boat_id );
			$addons  = get_post_meta( $boat_id, '_bbc_addons', true );
			if ( ! is_array( $addons ) ) {
				$addons = array();
			}

			$template_path = BOAT_BOOKING_CORE_PATH . 'templates/addon-upsell.php';
			if ( ! file_exists( $template_path ) ) {
				return '<p class="bbc-error">Upsell template not found.</p>';
			}

			ob_start();
			include $template_path;
			return ob_get_clean();

		} catch ( \Exception $e ) {
			return '';
		} catch ( \Error $e ) {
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
