<?php

namespace BoatBookingCore\Elementor;

/**
 * Elementor Integration
 */
class ElementorInit
{

	public function __construct()
	{
		add_action('elementor/widgets/register', array($this, 'register_widgets'));
		add_action('elementor/elements/categories_registered', array($this, 'add_elementor_widget_categories'));
		add_action('wp_enqueue_scripts', array($this, 'register_styles'));
	}

	public function register_styles()
	{
		$css_url = BOAT_BOOKING_CORE_URL . 'public/css/boat-booking-public.css';
		$version = defined('BOAT_BOOKING_CORE_VERSION') ? BOAT_BOOKING_CORE_VERSION : '1.0.0';
		wp_register_style('boat-booking-public', $css_url, array(), $version);
	}

	/**
	 * Register all widgets
	 */
	public function register_widgets($widgets_manager)
	{
		require_once(__DIR__ . '/Widgets/BoatListing.php');
		$widgets_manager->register(new Widgets\BoatListing());

		require_once(__DIR__ . '/Widgets/BoatGrid.php');
		$widgets_manager->register(new Widgets\BoatGrid());

		require_once(__DIR__ . '/Widgets/BoatSearch.php');
		$widgets_manager->register(new Widgets\BoatSearch());

		require_once(__DIR__ . '/Widgets/AvailabilityCalendar.php');
		$widgets_manager->register(new Widgets\AvailabilityCalendar());

		require_once(__DIR__ . '/Widgets/SingleBoatInfo.php');
		$widgets_manager->register(new Widgets\SingleBoatInfo());

		require_once(__DIR__ . '/Widgets/BookingButton.php');
		$widgets_manager->register(new Widgets\BookingButton());

		require_once(__DIR__ . '/Widgets/BookingForm.php');
		$widgets_manager->register(new Widgets\BookingForm());

		require_once(__DIR__ . '/Widgets/PackagesGrid.php');
		$widgets_manager->register(new Widgets\PackagesGrid());
	}

	/**
	 * Add custom widget category
	 */
	public function add_elementor_widget_categories($elements_manager)
	{
		$elements_manager->add_category(
			'boat-booking',
			[
				'title' => __('Boat Booking', 'boat-booking-core'),
				'icon' => 'eicon-anchor',
			]
		);
	}
}
