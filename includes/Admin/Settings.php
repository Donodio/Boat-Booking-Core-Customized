<?php

namespace BoatBookingCore\Admin;

/**
 * Plugin Settings
 */
class Settings {

	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_bbc_create_page', array( $this, 'handle_create_page' ) );
		add_action( 'admin_post_bbc_save_payment_settings', array( $this, 'handle_save_payment_settings' ) );
		add_filter( 'plugin_action_links_boat-booking-core/boat-booking-core.php', array( $this, 'add_settings_link' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_head', array( __CLASS__, 'output_dynamic_css' ) );
	}

	/**
	 * Enqueue admin scripts for color picker
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( strpos( $hook, 'boat-booking-settings' ) !== false ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			add_action( 'admin_footer', array( $this, 'color_picker_init_script' ) );
		}
	}

	/**
	 * Initialize color picker script
	 */
	public function color_picker_init_script() {
		?>
		<script>
		jQuery(document).ready(function($) {
			$('.bbc-color-picker').wpColorPicker();
		});
		</script>
		<?php
	}

	/**
	 * Add settings link to plugin action links
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . admin_url( 'admin.php?page=boat-booking-settings' ) . '">' . __( 'Settings', 'boat-booking-core' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public function register_settings() {
		// Page Settings
		register_setting( 'bbc_page_settings', 'bbc_page_settings', array( $this, 'sanitize_page_settings' ) );

		add_settings_section(
			'bbc_pages_section',
			__( 'Page Configuration', 'boat-booking-core' ),
			array( $this, 'render_pages_section' ),
			'boat-booking-settings-pages'
		);

		// Search Results Page
		add_settings_field(
			'bbc_search_results_page',
			__( 'Search Results Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_search_results_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'search_results_page',
				'description' => __( 'Select the page where boat search results are displayed.', 'boat-booking-core' ),
			)
		);

		// Thank You Page
		add_settings_field(
			'bbc_thank_you_page',
			__( 'Thank You Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_thank_you_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'thank_you_page',
				'description' => __( 'Page shown after successful booking.', 'boat-booking-core' ),
				'create_button' => true,
				'page_type' => 'thank_you',
			)
		);

		// Booking Confirmation Page
		add_settings_field(
			'bbc_confirmation_page',
			__( 'Booking Confirmation Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_confirmation_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'confirmation_page',
				'description' => __( 'Page for booking confirmation details.', 'boat-booking-core' ),
				'create_button' => true,
				'page_type' => 'confirmation',
			)
		);

		// Booking Cancellation Page
		add_settings_field(
			'bbc_cancellation_page',
			__( 'Booking Cancellation Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_cancellation_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'cancellation_page',
				'description' => __( 'Page shown when a booking is cancelled.', 'boat-booking-core' ),
				'create_button' => true,
				'page_type' => 'cancellation',
			)
		);

		// Payment Redirect Page
		add_settings_field(
			'bbc_payment_redirect_page',
			__( 'Payment Redirect Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_payment_redirect_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'payment_redirect_page',
				'description' => __( 'Page for payment processing/redirect.', 'boat-booking-core' ),
				'create_button' => true,
				'page_type' => 'payment_redirect',
			)
		);

		// Add-on Upsell Page
		add_settings_field(
			'bbc_addon_upsell_page',
			__( 'Add-on Upsell Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for' => 'bbc_addon_upsell_page',
				'option_name' => 'bbc_page_settings',
				'field_name' => 'addon_upsell_page',
				'description' => __( 'Page shown after booking payment when "After Payment" add-on mode is enabled. Add the [bbc_addon_upsell] shortcode to this page.', 'boat-booking-core' ),
				'create_button' => true,
				'page_type' => 'addon_upsell',
			)
		);

		// Package Booking Page
		add_settings_field(
			'bbc_package_booking_page',
			__( 'Package Booking Page', 'boat-booking-core' ),
			array( $this, 'render_page_select_field' ),
			'boat-booking-settings-pages',
			'bbc_pages_section',
			array(
				'label_for'   => 'bbc_package_booking_page',
				'option_name' => 'bbc_page_settings',
				'field_name'  => 'package_booking_page',
				'description' => __( 'Page with the Booking Form widget set to "Package" mode. "Book This Package" buttons on package cards will link here with ?bbc_package=ID.', 'boat-booking-core' ),
			)
		);

		// General Settings (currency, add-ons timing)
		register_setting( 'bbc_general_settings', 'bbc_general_settings', array( $this, 'sanitize_general_settings' ) );

		add_settings_section(
			'bbc_general_section',
			__( 'General Settings', 'boat-booking-core' ),
			array( $this, 'render_general_section' ),
			'boat-booking-settings-general'
		);

		add_settings_field(
			'bbc_currency',
			__( 'Currency', 'boat-booking-core' ),
			array( $this, 'render_select_field' ),
			'boat-booking-settings-general',
			'bbc_general_section',
			array(
				'label_for' => 'bbc_currency',
				'option_name' => 'bbc_general_settings',
				'field_name' => 'currency',
				'default' => 'USD',
				'options' => array(
					'USD' => 'USD — US Dollar',
					'EUR' => 'EUR — Euro',
					'GBP' => 'GBP — British Pound',
					'AUD' => 'AUD — Australian Dollar',
					'CAD' => 'CAD — Canadian Dollar',
					'CHF' => 'CHF — Swiss Franc',
					'JPY' => 'JPY — Japanese Yen',
					'SGD' => 'SGD — Singapore Dollar',
					'NZD' => 'NZD — New Zealand Dollar',
				),
			)
		);

		add_settings_field(
			'bbc_addons_timing',
			__( 'Add-ons Display', 'boat-booking-core' ),
			array( $this, 'render_addons_timing_field' ),
			'boat-booking-settings-general',
			'bbc_general_section'
		);

		add_settings_field(
			'bbc_boat_types',
			__( 'Boat Types', 'boat-booking-core' ),
			array( $this, 'render_boat_types_field' ),
			'boat-booking-settings-general',
			'bbc_general_section'
		);

		add_settings_field(
			'bbc_enabled_gateways',
			__( 'Enabled Payment Gateways', 'boat-booking-core' ),
			array( $this, 'render_enabled_gateways_field' ),
			'boat-booking-settings-general',
			'bbc_general_section'
		);

		// Styling Settings
		register_setting( 'bbc_styling_settings', 'bbc_styling_settings', array( $this, 'sanitize_styling_settings' ) );

		add_settings_section(
			'bbc_styling_section',
			__( 'Global Styling', 'boat-booking-core' ),
			array( $this, 'render_styling_section' ),
			'boat-booking-settings-styling'
		);

		// Primary Color
		add_settings_field(
			'bbc_primary_color',
			__( 'Primary Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_primary_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'primary_color',
				'default' => '#2271b1',
			)
		);

		// Secondary Color
		add_settings_field(
			'bbc_secondary_color',
			__( 'Secondary Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_secondary_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'secondary_color',
				'default' => '#135e96',
			)
		);

		// Accent Color
		add_settings_field(
			'bbc_accent_color',
			__( 'Accent Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_accent_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'accent_color',
				'default' => '#00a0d2',
			)
		);

		// Border Radius
		add_settings_field(
			'bbc_border_radius',
			__( 'Border Radius', 'boat-booking-core' ),
			array( $this, 'render_border_radius_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_border_radius',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'border_radius',
				'default' => '8',
			)
		);

		// Text Color
		add_settings_field(
			'bbc_text_color',
			__( 'Text Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_text_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'text_color',
				'default' => '#1e1e1e',
			)
		);

		// Background Color
		add_settings_field(
			'bbc_background_color',
			__( 'Background Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_background_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'background_color',
				'default' => '#ffffff',
			)
		);

		// Card Background Color
		add_settings_field(
			'bbc_card_bg_color',
			__( 'Card Background', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_card_bg_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'card_bg_color',
				'default' => '#ffffff',
			)
		);

		// Price Color
		add_settings_field(
			'bbc_price_color',
			__( 'Price Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_price_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'price_color',
				'default' => '#2271b1',
			)
		);

		// Button Text Color
		add_settings_field(
			'bbc_button_text_color',
			__( 'Button Text Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_button_text_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'button_text_color',
				'default' => '#ffffff',
			)
		);

		// Button Hover Color
		add_settings_field(
			'bbc_button_hover_color',
			__( 'Button Hover Color', 'boat-booking-core' ),
			array( $this, 'render_color_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_button_hover_color',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'button_hover_color',
				'default' => '#135e96',
			)
		);

		// Font Family
		add_settings_field(
			'bbc_font_family',
			__( 'Font Family', 'boat-booking-core' ),
			array( $this, 'render_select_field' ),
			'boat-booking-settings-styling',
			'bbc_styling_section',
			array(
				'label_for' => 'bbc_font_family',
				'option_name' => 'bbc_styling_settings',
				'field_name' => 'font_family',
				'options' => array(
					'' => __( 'Theme Default', 'boat-booking-core' ),
					'Inter' => 'Inter',
					'Roboto' => 'Roboto',
					'Open Sans' => 'Open Sans',
					'Lato' => 'Lato',
					'Montserrat' => 'Montserrat',
					'Poppins' => 'Poppins',
					'Nunito' => 'Nunito',
				),
			)
		);

		// Boat Detail Layout Settings
		register_setting( 'bbc_boat_detail_settings', 'bbc_boat_detail_settings', array( $this, 'sanitize_boat_detail_settings' ) );

		add_settings_section(
			'bbc_boat_detail_section',
			__( 'Boat Details Page Layout', 'boat-booking-core' ),
			array( $this, 'render_boat_detail_section' ),
			'boat-booking-settings-boat-detail'
		);

		add_settings_field(
			'bbc_detail_sections_order',
			__( 'Section Order & Visibility', 'boat-booking-core' ),
			array( $this, 'render_sections_order_field' ),
			'boat-booking-settings-boat-detail',
			'bbc_boat_detail_section'
		);

		add_settings_field(
			'bbc_detail_hide_specs',
			__( 'Hide Specs Bar', 'boat-booking-core' ),
			array( $this, 'render_checkbox_field' ),
			'boat-booking-settings-boat-detail',
			'bbc_boat_detail_section',
			array(
				'label_for' => 'bbc_detail_hide_specs',
				'option_name' => 'bbc_boat_detail_settings',
				'field_name' => 'hide_specs_bar',
				'label' => __( 'Hide the quick specs bar below the hero section', 'boat-booking-core' ),
			)
		);

		add_settings_field(
			'bbc_detail_hide_related',
			__( 'Hide Related Vessels', 'boat-booking-core' ),
			array( $this, 'render_checkbox_field' ),
			'boat-booking-settings-boat-detail',
			'bbc_boat_detail_section',
			array(
				'label_for' => 'bbc_detail_hide_related',
				'option_name' => 'bbc_boat_detail_settings',
				'field_name' => 'hide_related',
				'label' => __( 'Hide the "Related Vessels" section at the bottom', 'boat-booking-core' ),
			)
		);

		// Stripe Settings
		register_setting( 'bbc_stripe_settings', 'bbc_stripe_settings', array( $this, 'sanitize_stripe_settings' ) );

		add_settings_section(
			'bbc_stripe_section',
			__( 'Stripe Configuration', 'boat-booking-core' ),
			array( $this, 'render_stripe_section' ),
			'boat-booking-settings-payments'
		);

		add_settings_field(
			'bbc_stripe_mode',
			__( 'Mode', 'boat-booking-core' ),
			array( $this, 'render_stripe_mode_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section'
		);

		add_settings_field(
			'bbc_stripe_test_publishable_key',
			__( 'Test Publishable Key', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section',
			array(
				'option_name' => 'bbc_stripe_settings',
				'field_name' => 'test_publishable_key',
				'type' => 'text',
			)
		);

		add_settings_field(
			'bbc_stripe_test_secret_key',
			__( 'Test Secret Key', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section',
			array(
				'option_name' => 'bbc_stripe_settings',
				'field_name' => 'test_secret_key',
				'type' => 'password',
			)
		);

		add_settings_field(
			'bbc_stripe_live_publishable_key',
			__( 'Live Publishable Key', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section',
			array(
				'option_name' => 'bbc_stripe_settings',
				'field_name' => 'live_publishable_key',
				'type' => 'text',
			)
		);

		add_settings_field(
			'bbc_stripe_live_secret_key',
			__( 'Live Secret Key', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section',
			array(
				'option_name' => 'bbc_stripe_settings',
				'field_name' => 'live_secret_key',
				'type' => 'password',
			)
		);

		add_settings_field(
			'bbc_stripe_webhook_secret',
			__( 'Webhook Signing Secret', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_stripe_section',
			array(
				'option_name' => 'bbc_stripe_settings',
				'field_name' => 'webhook_secret',
				'type' => 'password',
				'default' => '',
			)
		);

		// PayPal Settings
		register_setting( 'bbc_paypal_settings', 'bbc_paypal_settings', array( $this, 'sanitize_paypal_settings' ) );

		add_settings_section(
			'bbc_paypal_section',
			__( 'PayPal Configuration', 'boat-booking-core' ),
			array( $this, 'render_paypal_section' ),
			'boat-booking-settings-payments'
		);

		add_settings_field(
			'bbc_paypal_enabled',
			__( 'Enable PayPal', 'boat-booking-core' ),
			array( $this, 'render_checkbox_field' ),
			'boat-booking-settings-payments',
			'bbc_paypal_section',
			array(
				'option_name' => 'bbc_paypal_settings',
				'field_name' => 'enabled',
				'label' => __( 'Enable PayPal payments', 'boat-booking-core' ),
			)
		);

		add_settings_field(
			'bbc_paypal_sandbox',
			__( 'Sandbox Mode', 'boat-booking-core' ),
			array( $this, 'render_checkbox_field' ),
			'boat-booking-settings-payments',
			'bbc_paypal_section',
			array(
				'option_name' => 'bbc_paypal_settings',
				'field_name' => 'sandbox',
				'label' => __( 'Use PayPal sandbox for testing', 'boat-booking-core' ),
			)
		);

		add_settings_field(
			'bbc_paypal_sandbox_email',
			__( 'Sandbox PayPal Email', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_paypal_section',
			array(
				'option_name' => 'bbc_paypal_settings',
				'field_name' => 'sandbox_email',
				'type' => 'email',
				'description' => __( 'Your PayPal sandbox (test) business email address.', 'boat-booking-core' ),
			)
		);

		add_settings_field(
			'bbc_paypal_live_email',
			__( 'Live PayPal Email', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_paypal_section',
			array(
				'option_name' => 'bbc_paypal_settings',
				'field_name' => 'live_email',
				'type' => 'email',
				'description' => __( 'Your PayPal live (production) business email address.', 'boat-booking-core' ),
			)
		);

		// Email Settings
		register_setting( 'bbc_email_settings', 'bbc_email_settings', array( $this, 'sanitize_email_settings' ) );

		add_settings_section(
			'bbc_email_section',
			__( 'Email Notifications', 'boat-booking-core' ),
			array( $this, 'render_email_section' ),
			'boat-booking-settings-emails'
		);

		add_settings_field(
			'bbc_admin_email',
			__( 'Admin Email', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-emails',
			'bbc_email_section',
			array(
				'option_name' => 'bbc_email_settings',
				'field_name' => 'admin_email',
				'type' => 'email',
				'default' => get_option( 'admin_email' ),
			)
		);

		add_settings_field(
			'bbc_from_name',
			__( 'From Name', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-emails',
			'bbc_email_section',
			array(
				'option_name' => 'bbc_email_settings',
				'field_name' => 'from_name',
				'type' => 'text',
				'default' => get_bloginfo( 'name' ),
			)
		);

		add_settings_field(
			'bbc_from_email',
			__( 'From Email', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-emails',
			'bbc_email_section',
			array(
				'option_name' => 'bbc_email_settings',
				'field_name' => 'from_email',
				'type' => 'email',
				'default' => get_option( 'admin_email' ),
			)
		);

		// Advanced Settings
		register_setting( 'bbc_advanced_settings', 'bbc_advanced_settings', array( $this, 'sanitize_advanced_settings' ) );

		add_settings_section(
			'bbc_advanced_section',
			__( 'Advanced Settings', 'boat-booking-core' ),
			array( $this, 'render_advanced_section' ),
			'boat-booking-settings-advanced'
		);

		add_settings_field(
			'bbc_delete_data_on_uninstall',
			__( 'Data Cleanup', 'boat-booking-core' ),
			array( $this, 'render_checkbox_field' ),
			'boat-booking-settings-advanced',
			'bbc_advanced_section',
			array(
				'option_name' => 'bbc_advanced_settings',
				'field_name' => 'delete_data_on_uninstall',
				'label' => __( 'Delete all data when uninstalling the plugin (boats, bookings, settings)', 'boat-booking-core' ),
			)
		);

		// Search Form Settings
		register_setting( 'bbc_search_form_settings', 'bbc_search_form_settings', array( $this, 'sanitize_search_form_settings' ) );

		add_settings_section(
			'bbc_search_form_section',
			__( 'Search Form Configuration', 'boat-booking-core' ),
			array( $this, 'render_search_form_section' ),
			'boat-booking-settings-search-form'
		);

		add_settings_field(
			'bbc_search_bg_style',
			__( 'Form Background', 'boat-booking-core' ),
			array( $this, 'render_search_bg_style' ),
			'boat-booking-settings-search-form',
			'bbc_search_form_section'
		);

		add_settings_field(
			'bbc_search_button_text',
			__( 'Search Button Label', 'boat-booking-core' ),
			array( $this, 'render_search_button_text' ),
			'boat-booking-settings-search-form',
			'bbc_search_form_section'
		);

		add_settings_field(
			'bbc_search_fields_config',
			__( 'Form Fields', 'boat-booking-core' ),
			array( $this, 'render_search_fields_config' ),
			'boat-booking-settings-search-form',
			'bbc_search_form_section'
		);
	}

	/**
	 * Return the default field configuration
	 */
	public static function get_default_search_fields() {
		return array(
			array( 'enabled' => '1', 'label' => 'Destination', 'name' => 'location',  'type' => 'text',   'placeholder' => 'Where to?',    'icon' => 'location', 'options_source' => ''            ),
			array( 'enabled' => '1', 'label' => 'Dates',       'name' => 'dates',     'type' => 'date',   'placeholder' => 'Select dates', 'icon' => 'calendar', 'options_source' => ''            ),
			array( 'enabled' => '1', 'label' => 'Guests',      'name' => 'guests',    'type' => 'select', 'placeholder' => 'How many?',    'icon' => 'guests',   'options_source' => 'guests_list' ),
		);
	}

	/**
	 * Sanitize page settings
	 */
	public function sanitize_page_settings( $input ) {
		$sanitized = array();
		$page_fields = array( 'search_results_page', 'thank_you_page', 'confirmation_page', 'cancellation_page', 'payment_redirect_page', 'addon_upsell_page', 'package_booking_page' );
		
		foreach ( $page_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$sanitized[ $field ] = absint( $input[ $field ] );
			}
		}
		
		return $sanitized;
	}

	/**
	 * Sanitize styling settings
	 */
	public function sanitize_styling_settings( $input ) {
		$sanitized = array();
		
		// Color fields
		$color_fields = array( 'primary_color', 'secondary_color', 'accent_color', 'text_color', 'background_color', 'card_bg_color', 'price_color', 'button_text_color', 'button_hover_color' );
		foreach ( $color_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$sanitized[ $field ] = sanitize_hex_color( $input[ $field ] );
			}
		}
		
		// Numeric fields
		if ( isset( $input['border_radius'] ) ) {
			$sanitized['border_radius'] = absint( $input['border_radius'] );
		}
		
		// Text fields
		if ( isset( $input['font_family'] ) ) {
			$sanitized['font_family'] = sanitize_text_field( $input['font_family'] );
		}
		
		return $sanitized;
	}

	/**
	 * Sanitize Stripe settings
	 */
	public function sanitize_stripe_settings( $input ) {
		$sanitized = array();
		
		if ( isset( $input['mode'] ) ) {
			$sanitized['mode'] = in_array( $input['mode'], array( 'test', 'live' ) ) ? $input['mode'] : 'test';
		}
		if ( isset( $input['test_publishable_key'] ) ) {
			$sanitized['test_publishable_key'] = sanitize_text_field( $input['test_publishable_key'] );
		}
		if ( isset( $input['test_secret_key'] ) ) {
			$sanitized['test_secret_key'] = sanitize_text_field( $input['test_secret_key'] );
		}
		if ( isset( $input['live_publishable_key'] ) ) {
			$sanitized['live_publishable_key'] = sanitize_text_field( $input['live_publishable_key'] );
		}
		if ( isset( $input['live_secret_key'] ) ) {
			$sanitized['live_secret_key'] = sanitize_text_field( $input['live_secret_key'] );
		}
		if ( isset( $input['webhook_secret'] ) ) {
			$sanitized['webhook_secret'] = sanitize_text_field( $input['webhook_secret'] );
		}
		
		return $sanitized;
	}

	/**
	 * Sanitize PayPal settings
	 */
	public function sanitize_paypal_settings( $input ) {
		$sanitized = array();

		$sanitized['enabled']       = ! empty( $input['enabled'] ) ? 1 : 0;
		$sanitized['sandbox']       = ! empty( $input['sandbox'] ) ? 1 : 0;
		$sanitized['sandbox_email'] = isset( $input['sandbox_email'] ) ? sanitize_email( $input['sandbox_email'] ) : '';
		$sanitized['live_email']    = isset( $input['live_email'] ) ? sanitize_email( $input['live_email'] ) : '';

		return $sanitized;
	}

	/**
	 * Sanitize email settings
	 */
	public function sanitize_email_settings( $input ) {
		$sanitized = array();
		
		if ( isset( $input['admin_email'] ) ) {
			$sanitized['admin_email'] = sanitize_email( $input['admin_email'] );
		}
		if ( isset( $input['from_name'] ) ) {
			$sanitized['from_name'] = sanitize_text_field( $input['from_name'] );
		}
		if ( isset( $input['from_email'] ) ) {
			$sanitized['from_email'] = sanitize_email( $input['from_email'] );
		}
		
		return $sanitized;
	}

	/**
	 * Sanitize general settings
	 */
	public function sanitize_general_settings( $input ) {
		$sanitized = array();

		$allowed_currencies = array( 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'CHF', 'JPY', 'SGD', 'NZD' );
		$sanitized['currency'] = isset( $input['currency'] ) && in_array( $input['currency'], $allowed_currencies, true )
			? $input['currency']
			: 'USD';

		$sanitized['addons_timing'] = isset( $input['addons_timing'] ) && $input['addons_timing'] === 'post_booking'
			? 'post_booking'
			: 'during_booking';

		// Boat types
		$sanitized['boat_types'] = array();
		if ( ! empty( $input['boat_types'] ) && is_array( $input['boat_types'] ) ) {
			foreach ( $input['boat_types'] as $bt ) {
				$val   = sanitize_key( $bt['value'] ?? '' );
				$label = sanitize_text_field( $bt['label'] ?? '' );
				if ( $val && $label ) {
					$sanitized['boat_types'][] = array( 'value' => $val, 'label' => $label );
				}
			}
		}

		// Enabled payment gateways
		$sanitized['enabled_gateways'] = array();
		foreach ( array( 'stripe', 'paypal', 'manual' ) as $gw ) {
			if ( ! empty( $input['enabled_gateways'][ $gw ] ) ) {
				$sanitized['enabled_gateways'][ $gw ] = '1';
			}
		}

		return $sanitized;
	}

	/**
	 * Render general section description
	 */
	public function render_general_section() {
		echo '<p>' . __( 'Configure general plugin settings including currency and add-on display options.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render add-ons timing field
	 */
	public function render_addons_timing_field() {
		$settings = get_option( 'bbc_general_settings', array() );
		$timing = isset( $settings['addons_timing'] ) ? $settings['addons_timing'] : 'during_booking';
		?>
		<fieldset>
			<label style="display:block; margin-bottom:8px;">
				<input type="radio" name="bbc_general_settings[addons_timing]" value="during_booking" <?php checked( $timing, 'during_booking' ); ?>>
				<?php _e( '<strong>During booking</strong> — Add-ons are shown inside the booking form before payment. Customers choose extras as part of the booking process.', 'boat-booking-core' ); ?>
			</label>
			<label style="display:block;">
				<input type="radio" name="bbc_general_settings[addons_timing]" value="post_booking" <?php checked( $timing, 'post_booking' ); ?>>
				<?php _e( '<strong>After payment (upsell)</strong> — Add-ons are shown on a separate page after the customer completes payment. Customers pay for add-ons in a second checkout. Requires the "Add-on Upsell Page" to be configured above.', 'boat-booking-core' ); ?>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Render boat types repeater field
	 */
	public function render_boat_types_field() {
		$settings = get_option( 'bbc_general_settings', array() );
		$types    = ! empty( $settings['boat_types'] ) ? $settings['boat_types'] : array(
			array( 'value' => 'yacht',   'label' => 'Yacht' ),
			array( 'value' => 'boat',    'label' => 'Boat' ),
			array( 'value' => 'pontoon', 'label' => 'Pontoon' ),
			array( 'value' => 'jet_ski', 'label' => 'Jet Ski' ),
		);
		?>
		<table class="widefat" style="max-width:600px;">
			<thead>
				<tr>
					<th><?php _e( 'Value (slug)', 'boat-booking-core' ); ?></th>
					<th><?php _e( 'Label (displayed)', 'boat-booking-core' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody id="bbc-boat-types-body">
				<?php foreach ( $types as $i => $bt ) : ?>
				<tr class="bbc-boat-type-row">
					<td><input type="text" name="bbc_general_settings[boat_types][<?php echo $i; ?>][value]" value="<?php echo esc_attr( $bt['value'] ); ?>" class="regular-text" placeholder="e.g. pontoon"></td>
					<td><input type="text" name="bbc_general_settings[boat_types][<?php echo $i; ?>][label]" value="<?php echo esc_attr( $bt['label'] ); ?>" class="regular-text" placeholder="e.g. Pontoon"></td>
					<td><button type="button" class="button bbc-boat-type-remove"><?php _e( 'Remove', 'boat-booking-core' ); ?></button></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button bbc-boat-type-add"><?php _e( '+ Add Boat Type', 'boat-booking-core' ); ?></button></p>
		<p class="description"><?php _e( 'Define the boat types shown in the search form and boat type dropdowns.', 'boat-booking-core' ); ?></p>
		<?php
	}

	/**
	 * Render enabled payment gateways checkboxes
	 */
	public function render_enabled_gateways_field() {
		$settings = get_option( 'bbc_general_settings', array() );
		$enabled  = isset( $settings['enabled_gateways'] ) ? $settings['enabled_gateways'] : array( 'stripe' => '1', 'paypal' => '1', 'manual' => '1' );
		$gateways = array(
			'stripe' => __( 'Stripe (Credit/Debit Card)', 'boat-booking-core' ),
			'paypal' => __( 'PayPal', 'boat-booking-core' ),
			'manual' => __( 'Pay at Location', 'boat-booking-core' ),
		);
		foreach ( $gateways as $slug => $label ) : ?>
		<label style="display:block; margin-bottom:6px;">
			<input type="checkbox" name="bbc_general_settings[enabled_gateways][<?php echo esc_attr( $slug ); ?>]" value="1" <?php checked( ! empty( $enabled[ $slug ] ) ); ?>>
			<?php echo esc_html( $label ); ?>
		</label>
		<?php endforeach;
		echo '<p class="description">' . __( 'Choose which payment options appear at checkout. Gateways must also be configured in the Payments tab.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Sanitize advanced settings
	 */
	public function sanitize_advanced_settings( $input ) {
		$sanitized = array();
		
		$sanitized['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0;
		
		return $sanitized;
	}

	/**
	 * Sanitize boat detail settings
	 */
	public function sanitize_boat_detail_settings( $input ) {
		$sanitized = array();

		$allowed_sections = array( 'description', 'amenities', 'captain', 'reviews' );

		// Sections order
		$sanitized['sections_order'] = array();
		if ( ! empty( $input['sections_order'] ) && is_array( $input['sections_order'] ) ) {
			foreach ( $input['sections_order'] as $s ) {
				$s = sanitize_key( $s );
				if ( in_array( $s, $allowed_sections, true ) ) {
					$sanitized['sections_order'][] = $s;
				}
			}
		}
		if ( empty( $sanitized['sections_order'] ) ) {
			$sanitized['sections_order'] = $allowed_sections;
		}

		// Hidden sections
		$sanitized['hidden_sections'] = array();
		if ( ! empty( $input['hidden_sections'] ) && is_array( $input['hidden_sections'] ) ) {
			foreach ( $input['hidden_sections'] as $s ) {
				$s = sanitize_key( $s );
				if ( in_array( $s, $allowed_sections, true ) ) {
					$sanitized['hidden_sections'][] = $s;
				}
			}
		}

		$sanitized['hide_specs_bar']  = ! empty( $input['hide_specs_bar'] ) ? 1 : 0;
		$sanitized['hide_related']    = ! empty( $input['hide_related'] ) ? 1 : 0;

		return $sanitized;
	}

	/**
	 * Render boat detail section description
	 */
	public function render_boat_detail_section() {
		echo '<p>' . __( 'Control the layout of the single boat/yacht details page. Drag sections to reorder, and uncheck to hide.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render sections order + visibility field (sortable with checkboxes)
	 */
	public function render_sections_order_field() {
		$settings = get_option( 'bbc_boat_detail_settings', array() );
		$order    = ! empty( $settings['sections_order'] )
			? $settings['sections_order']
			: array( 'description', 'amenities', 'captain', 'reviews' );
		$hidden   = ! empty( $settings['hidden_sections'] ) ? $settings['hidden_sections'] : array();

		$labels = array(
			'description' => __( 'Description / Overview', 'boat-booking-core' ),
			'amenities'   => __( 'Onboard Amenities', 'boat-booking-core' ),
			'captain'     => __( 'Meet Your Captain', 'boat-booking-core' ),
			'reviews'     => __( 'Guest Reviews', 'boat-booking-core' ),
		);
		?>
		<div id="bbc-sections-sortable" style="max-width:500px;">
			<?php foreach ( $order as $i => $section ) :
				$is_hidden = in_array( $section, $hidden, true );
				$label     = isset( $labels[ $section ] ) ? $labels[ $section ] : ucfirst( $section );
			?>
			<div class="bbc-section-item" style="display:flex;align-items:center;gap:10px;padding:10px 14px;margin-bottom:6px;background:#f6f7f7;border:1px solid #c3c4c7;border-radius:4px;cursor:grab;">
				<span class="dashicons dashicons-menu" style="color:#787c82;cursor:grab;"></span>
				<input type="hidden" name="bbc_boat_detail_settings[sections_order][<?php echo $i; ?>]" value="<?php echo esc_attr( $section ); ?>">
				<label style="flex:1;margin:0;cursor:pointer;">
					<input type="checkbox" name="bbc_boat_detail_settings[hidden_sections][]" value="<?php echo esc_attr( $section ); ?>" <?php checked( $is_hidden ); ?> style="margin-right:6px;">
					<span style="<?php echo $is_hidden ? 'text-decoration:line-through;color:#787c82;' : ''; ?>"><?php echo esc_html( $label ); ?></span>
					<small style="color:#787c82;"> — <?php echo $is_hidden ? __( 'Hidden', 'boat-booking-core' ) : __( 'Visible', 'boat-booking-core' ); ?></small>
				</label>
			</div>
			<?php endforeach; ?>
		</div>
		<p class="description"><?php _e( 'Drag to reorder. Check the box to <strong>hide</strong> a section. Unchecked sections are visible.', 'boat-booking-core' ); ?></p>
		<script>
		jQuery(document).ready(function($) {
			if ($.fn.sortable) {
				$('#bbc-sections-sortable').sortable({
					handle: '.dashicons-menu',
					update: function() {
						$(this).find('.bbc-section-item').each(function(i) {
							$(this).find('input[type="hidden"]').attr('name', 'bbc_boat_detail_settings[sections_order][' + i + ']');
						});
					}
				});
			}
			$('#bbc-sections-sortable').on('change', 'input[type="checkbox"]', function() {
				var $label = $(this).next('span');
				var $small = $label.next('small');
				if ($(this).is(':checked')) {
					$label.css({'text-decoration':'line-through','color':'#787c82'});
					$small.text(' — <?php echo esc_js( __( 'Hidden', 'boat-booking-core' ) ); ?>');
				} else {
					$label.css({'text-decoration':'none','color':''});
					$small.text(' — <?php echo esc_js( __( 'Visible', 'boat-booking-core' ) ); ?>');
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * Render pages section description
	 */
	public function render_pages_section() {
		echo '<p>' . __( 'Configure the pages used for different stages of the booking process. Use the "Create Page" button to auto-generate pages with appropriate content.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render styling section description
	 */
	public function render_styling_section() {
		echo '<p>' . __( 'Configure global styling options that will be applied to all plugin widgets and templates.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render page select field with optional create button
	 */
	public function render_page_select_field( $args ) {
		$option_name = $args['option_name'];
		$field_name = $args['field_name'];
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$create_button = isset( $args['create_button'] ) ? $args['create_button'] : false;
		$page_type = isset( $args['page_type'] ) ? $args['page_type'] : '';
		
		$options = get_option( $option_name, array() );
		$selected = isset( $options[ $field_name ] ) ? $options[ $field_name ] : 0;
		
		wp_dropdown_pages( array(
			'name' => $option_name . '[' . $field_name . ']',
			'id' => $args['label_for'],
			'selected' => $selected,
			'show_option_none' => __( '-- Select Page --', 'boat-booking-core' ),
			'option_none_value' => 0,
		) );
		
		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		
		if ( $create_button && $page_type ) {
			echo '<p>';
			echo '<a href="' . wp_nonce_url( admin_url( 'admin-post.php?action=bbc_create_page&type=' . $page_type ), 'bbc_create_page_' . $page_type ) . '" class="button button-secondary">' . __( 'Create Page', 'boat-booking-core' ) . '</a>';
			echo '</p>';
		}
		
		if ( $selected ) {
			$edit_link = get_edit_post_link( $selected );
			$view_link = get_permalink( $selected );
			echo '<p class="description">';
			echo '<a href="' . esc_url( $edit_link ) . '" target="_blank">' . __( 'Edit', 'boat-booking-core' ) . '</a> | ';
			echo '<a href="' . esc_url( $view_link ) . '" target="_blank">' . __( 'View', 'boat-booking-core' ) . '</a>';
			echo '</p>';
		}
	}

	/**
	 * Render color picker field
	 */
	public function render_color_field( $args ) {
		$option_name = $args['option_name'];
		$field_name = $args['field_name'];
		$default = isset( $args['default'] ) ? $args['default'] : '#000000';
		
		$options = get_option( $option_name, array() );
		$value = isset( $options[ $field_name ] ) ? $options[ $field_name ] : $default;
		
		echo '<input type="text" name="' . esc_attr( $option_name . '[' . $field_name . ']' ) . '" id="' . esc_attr( $args['label_for'] ) . '" value="' . esc_attr( $value ) . '" class="bbc-color-picker" data-default-color="' . esc_attr( $default ) . '" />';
	}

	/**
	 * Render border radius field
	 */
	public function render_border_radius_field( $args ) {
		$option_name = $args['option_name'];
		$field_name = $args['field_name'];
		$default = isset( $args['default'] ) ? $args['default'] : 8;
		
		$options = get_option( $option_name, array() );
		$value = isset( $options[ $field_name ] ) ? $options[ $field_name ] : $default;
		
		echo '<input type="number" name="' . esc_attr( $option_name . '[' . $field_name . ']' ) . '" id="' . esc_attr( $args['label_for'] ) . '" value="' . esc_attr( $value ) . '" min="0" max="50" class="small-text" /> px';
		echo '<p class="description">' . __( 'Border radius for buttons, cards, and form elements.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render Stripe mode field
	 */
	public function render_stripe_mode_field() {
		$settings = get_option( 'bbc_stripe_settings', array() );
		$mode = isset( $settings['mode'] ) ? $settings['mode'] : 'test';
		?>
		<select name="bbc_stripe_settings[mode]">
			<option value="test" <?php selected( $mode, 'test' ); ?>><?php _e( 'Test Mode', 'boat-booking-core' ); ?></option>
			<option value="live" <?php selected( $mode, 'live' ); ?>><?php _e( 'Live Mode', 'boat-booking-core' ); ?></option>
		</select>
		<p class="description"><?php _e( 'Use Test Mode for development.', 'boat-booking-core' ); ?></p>
		<?php
	}

	/**
	 * Render text field
	 */
	public function render_text_field( $args ) {
		$option_name = $args['option_name'];
		$field_name  = $args['field_name'];
		$type        = isset( $args['type'] ) ? $args['type'] : 'text';
		$default     = isset( $args['default'] ) ? $args['default'] : '';
		$description = isset( $args['description'] ) ? $args['description'] : '';

		$options = get_option( $option_name, array() );
		$value   = isset( $options[ $field_name ] ) ? $options[ $field_name ] : $default;

		echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $option_name . '[' . $field_name . ']' ) . '" value="' . esc_attr( $value ) . '" class="regular-text" />';
		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
	}

	/**
	 * Render checkbox field
	 */
	public function render_checkbox_field( $args ) {
		$option_name = $args['option_name'];
		$field_name = $args['field_name'];
		$label = isset( $args['label'] ) ? $args['label'] : '';
		
		$options = get_option( $option_name, array() );
		$checked = ! empty( $options[ $field_name ] ) ? true : false;
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $option_name . '[' . $field_name . ']' ); ?>" value="1" <?php checked( $checked ); ?>>
			<?php echo esc_html( $label ); ?>
		</label>
		<?php
	}

	/**
	 * Render select field
	 */
	public function render_select_field( $args ) {
		$option_name = $args['option_name'];
		$field_name = $args['field_name'];
		$options_list = isset( $args['options'] ) ? $args['options'] : array();
		$default = isset( $args['default'] ) ? $args['default'] : '';
		
		$options = get_option( $option_name, array() );
		$value = isset( $options[ $field_name ] ) ? $options[ $field_name ] : $default;
		
		echo '<select name="' . esc_attr( $option_name . '[' . $field_name . ']' ) . '" id="' . esc_attr( $args['label_for'] ) . '">';
		foreach ( $options_list as $opt_value => $opt_label ) {
			echo '<option value="' . esc_attr( $opt_value ) . '" ' . selected( $value, $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Render Stripe section
	 */
	public function render_stripe_section() {
		$webhook_url = add_query_arg( 'bbc-stripe-webhook', '1', home_url( '/' ) );
		?>
		<p><?php _e( 'Configure Stripe payment gateway. You can get your API keys from your Stripe Dashboard.', 'boat-booking-core' ); ?></p>

		<div style="background:#f0f6fc;border:1px solid #c3d9f0;border-radius:6px;padding:16px 18px;margin:8px 0 18px;">
			<p style="margin:0 0 8px;font-weight:600;color:#1d2327;">
				<?php _e( 'Your Webhook Endpoint URL', 'boat-booking-core' ); ?>
			</p>
			<p style="margin:0 0 10px;color:#646970;font-size:13px;">
				<?php _e( 'Copy this URL and paste it into <strong>Stripe Dashboard → Developers → Webhooks → Add endpoint</strong>. Then paste the generated signing secret below.', 'boat-booking-core' ); ?>
			</p>
			<div style="display:flex;align-items:center;gap:8px;">
				<input
					type="text"
					id="bbc-stripe-webhook-url"
					value="<?php echo esc_attr( $webhook_url ); ?>"
					readonly
					style="flex:1;font-family:monospace;font-size:13px;background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:6px 10px;color:#1d2327;"
				/>
				<button
					type="button"
					id="bbc-copy-webhook-url"
					class="button"
					style="white-space:nowrap;"
					onclick="
						var el = document.getElementById('bbc-stripe-webhook-url');
						el.select();
						document.execCommand('copy');
						var btn = document.getElementById('bbc-copy-webhook-url');
						btn.textContent = '<?php esc_attr_e( 'Copied!', 'boat-booking-core' ); ?>';
						btn.style.color = '#00a32a';
						setTimeout(function(){ btn.textContent = '<?php esc_attr_e( 'Copy URL', 'boat-booking-core' ); ?>'; btn.style.color = ''; }, 2000);
					"
				><?php _e( 'Copy URL', 'boat-booking-core' ); ?></button>
			</div>
			<p style="margin:10px 0 0;color:#646970;font-size:12px;">
				<?php _e( 'Recommended events to listen to: <code>checkout.session.completed</code>, <code>payment_intent.payment_failed</code>', 'boat-booking-core' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render PayPal section
	 */
	public function render_paypal_section() {
		echo '<p>' . __( 'Configure PayPal payment gateway for accepting payments.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render email section description
	 */
	public function render_email_section() {
		echo '<p>' . __( 'Configure email notification settings for booking confirmations and updates.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render advanced section description
	 */
	public function render_advanced_section() {
		echo '<p>' . __( 'Advanced plugin settings. Use with caution.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Handle payment settings save (both Stripe + PayPal in one submission)
	 */
	public function handle_save_payment_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Permission denied', 'boat-booking-core' ) );
		}

		check_admin_referer( 'bbc_save_payment_settings', 'bbc_payment_nonce' );

		// Save Stripe settings
		if ( isset( $_POST['bbc_stripe_settings'] ) ) {
			$stripe_input = $_POST['bbc_stripe_settings'];
			update_option( 'bbc_stripe_settings', $this->sanitize_stripe_settings( $stripe_input ) );
		}

		// Save PayPal settings
		if ( isset( $_POST['bbc_paypal_settings'] ) ) {
			$paypal_input = $_POST['bbc_paypal_settings'];
			update_option( 'bbc_paypal_settings', $this->sanitize_paypal_settings( $paypal_input ) );
		}

		wp_redirect( admin_url( 'admin.php?page=boat-booking-settings&tab=payments&message=settings_saved' ) );
		exit;
	}

	/**
	 * Handle page creation via admin post
	 */
	public function handle_create_page() {
		if ( ! isset( $_GET['type'] ) || ! isset( $_GET['_wpnonce'] ) ) {
			wp_die( __( 'Invalid request', 'boat-booking-core' ) );
		}
		
		$page_type = sanitize_key( $_GET['type'] );
		
		if ( ! wp_verify_nonce( $_GET['_wpnonce'], 'bbc_create_page_' . $page_type ) ) {
			wp_die( __( 'Security check failed', 'boat-booking-core' ) );
		}
		
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Permission denied', 'boat-booking-core' ) );
		}
		
		$page_id = $this->create_page( $page_type );
		
		if ( $page_id ) {
			// Update the page setting
			$options = get_option( 'bbc_page_settings', array() );
			$field_map = array(
				'thank_you' => 'thank_you_page',
				'confirmation' => 'confirmation_page',
				'cancellation' => 'cancellation_page',
				'payment_redirect' => 'payment_redirect_page',
				'addon_upsell' => 'addon_upsell_page',
			);
			
			if ( isset( $field_map[ $page_type ] ) ) {
				$options[ $field_map[ $page_type ] ] = $page_id;
				update_option( 'bbc_page_settings', $options );
			}
			
			wp_redirect( admin_url( 'admin.php?page=boat-booking-settings&tab=pages&message=page_created' ) );
		} else {
			wp_redirect( admin_url( 'admin.php?page=boat-booking-settings&tab=pages&message=page_error' ) );
		}
		exit;
	}

	/**
	 * Create a page with appropriate content
	 */
	private function create_page( $type ) {
		$pages_config = array(
			'thank_you' => array(
				'title' => __( 'Booking Thank You', 'boat-booking-core' ),
				'slug' => 'booking-thank-you',
				'content' => $this->get_thank_you_page_content(),
			),
			'confirmation' => array(
				'title' => __( 'Booking Confirmation', 'boat-booking-core' ),
				'slug' => 'booking-confirmation',
				'content' => $this->get_confirmation_page_content(),
			),
			'cancellation' => array(
				'title' => __( 'Booking Cancelled', 'boat-booking-core' ),
				'slug' => 'booking-cancelled',
				'content' => $this->get_cancellation_page_content(),
			),
			'payment_redirect' => array(
				'title' => __( 'Payment Processing', 'boat-booking-core' ),
				'slug' => 'payment-processing',
				'content' => $this->get_payment_redirect_page_content(),
			),
			'addon_upsell' => array(
				'title' => __( 'Booking Extras', 'boat-booking-core' ),
				'slug' => 'booking-extras',
				'content' => '[bbc_addon_upsell]',
			),
		);
		
		if ( ! isset( $pages_config[ $type ] ) ) {
			return false;
		}
		
		$config = $pages_config[ $type ];
		
		$page_data = array(
			'post_title' => $config['title'],
			'post_name' => $config['slug'],
			'post_content' => $config['content'],
			'post_status' => 'publish',
			'post_type' => 'page',
		);
		
		$page_id = wp_insert_post( $page_data, true );
		
		if ( is_wp_error( $page_id ) ) {
			return false;
		}
		
		return $page_id;
	}

	/**
	 * Get Thank You page content
	 */
	private function get_thank_you_page_content() {
		return '<!-- wp:group {"className":"bbc-thank-you-page"} -->
<div class="wp-block-group bbc-thank-you-page">
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="has-text-align-center">' . __( 'Thank You for Your Booking!', 'boat-booking-core' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . __( 'Your booking request has been received successfully. We have sent a confirmation email to your email address.', 'boat-booking-core' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><strong>' . __( 'Booking Reference:', 'boat-booking-core' ) . '</strong> [booking_reference]</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . home_url() . '">' . __( 'Return to Home', 'boat-booking-core' ) . '</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . home_url( '/boats' ) . '">' . __( 'Browse More Boats', 'boat-booking-core' ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->';
	}

	/**
	 * Get Confirmation page content
	 */
	private function get_confirmation_page_content() {
		return '<!-- wp:group {"className":"bbc-confirmation-page"} -->
<div class="wp-block-group bbc-confirmation-page">
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="has-text-align-center">' . __( 'Booking Confirmed', 'boat-booking-core' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . __( 'Your booking has been confirmed. Please review your booking details below.', 'boat-booking-core' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><strong>' . __( 'Booking Reference:', 'boat-booking-core' ) . '</strong> [booking_reference]</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . home_url() . '">' . __( 'Return to Home', 'boat-booking-core' ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->';
	}

	/**
	 * Get Cancellation page content
	 */
	private function get_cancellation_page_content() {
		return '<!-- wp:group {"className":"bbc-cancellation-page"} -->
<div class="wp-block-group bbc-cancellation-page">
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="has-text-align-center">' . __( 'Booking Cancelled', 'boat-booking-core' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . __( 'Your booking has been cancelled. If you have any questions, please contact us.', 'boat-booking-core' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . home_url( '/boats' ) . '">' . __( 'Browse Boats', 'boat-booking-core' ) . '</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . home_url() . '">' . __( 'Return to Home', 'boat-booking-core' ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->';
	}

	/**
	 * Get Payment Redirect page content
	 */
	private function get_payment_redirect_page_content() {
		return '<!-- wp:group {"className":"bbc-payment-redirect-page"} -->
<div class="wp-block-group bbc-payment-redirect-page">
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="has-text-align-center">' . __( 'Processing Payment', 'boat-booking-core' ) . '</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">' . __( 'Please wait while we redirect you to the secure payment gateway...', 'boat-booking-core' ) . '</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->';
	}

	/**
	 * Render search form section description
	 */
	public function render_search_form_section() {
		echo '<p>' . __( 'Control which fields appear in the [boat_search] form, their order, visual style, and icons.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render background style radio buttons
	 */
	public function render_search_bg_style() {
		$opts  = get_option( 'bbc_search_form_settings', [] );
		$value = ! empty( $opts['bg_style'] ) ? $opts['bg_style'] : 'glass';
		$options = [
			'glass'       => __( 'Glassmorphism (dark blur)', 'boat-booking-core' ),
			'transparent' => __( 'Transparent (no background)', 'boat-booking-core' ),
			'plain'       => __( 'Plain (solid white card)', 'boat-booking-core' ),
		];
		foreach ( $options as $key => $label ) {
			$checked = $value === $key ? 'checked' : '';
			echo '<label style="display:block;margin-bottom:6px;">';
			echo '<input type="radio" name="bbc_search_form_settings[bg_style]" value="' . esc_attr( $key ) . '" ' . $checked . '> ';
			echo esc_html( $label );
			echo '</label>';
		}
	}

	/**
	 * Render button text input
	 */
	public function render_search_button_text() {
		$opts  = get_option( 'bbc_search_form_settings', [] );
		$value = isset( $opts['button_text'] ) && $opts['button_text'] !== '' ? $opts['button_text'] : __( 'Search Fleet', 'boat-booking-core' );
		echo '<input type="text" name="bbc_search_form_settings[button_text]" value="' . esc_attr( $value ) . '" class="regular-text">';
		echo '<p class="description">' . __( 'Text displayed on the search form submit button.', 'boat-booking-core' ) . '</p>';
	}

	/**
	 * Render repeater UI for per-field configuration
	 */
	public function render_search_fields_config() {
		$opts   = get_option( 'bbc_search_form_settings', [] );
		$fields = ! empty( $opts['fields'] ) && is_array( $opts['fields'] ) ? $opts['fields'] : self::get_default_search_fields();

		$types = [
			'text'   => __( 'Text input', 'boat-booking-core' ),
			'select' => __( 'Dropdown', 'boat-booking-core' ),
			'date'   => __( 'Date picker', 'boat-booking-core' ),
			'number' => __( 'Number', 'boat-booking-core' ),
		];
		$icons = [
			''         => __( '— None —', 'boat-booking-core' ),
			'boat'     => __( 'Boat / Anchor', 'boat-booking-core' ),
			'location' => __( 'Map pin', 'boat-booking-core' ),
			'calendar' => __( 'Calendar', 'boat-booking-core' ),
			'guests'   => __( 'People / Guests', 'boat-booking-core' ),
			'search'   => __( 'Search', 'boat-booking-core' ),
			'clock'    => __( 'Clock', 'boat-booking-core' ),
		];
		$sources = [
			''            => __( '— None (free input) —', 'boat-booking-core' ),
			'boat_types'  => __( 'Boat Types', 'boat-booking-core' ),
			'guests_list' => __( 'Guests 1–20', 'boat-booking-core' ),
		];

		echo '<div id="bbc-search-fields-repeater" style="max-width:1100px;">';
		echo '<table class="widefat striped" style="margin-top:6px;">';
		echo '<thead><tr>';
		echo '<th style="width:40px;">' . __( 'On', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Label', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Field Name', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Type', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Placeholder', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Icon', 'boat-booking-core' ) . '</th>';
		echo '<th>' . __( 'Options Source', 'boat-booking-core' ) . '</th>';
		echo '<th style="width:70px;"></th>';
		echo '</tr></thead>';
		echo '<tbody class="bbc-fields-rows">';

		$i = 0;
		foreach ( $fields as $f ) {
			$this->render_search_field_row( $i, $f, $types, $icons, $sources, false );
			$i++;
		}
		echo '</tbody></table>';

		echo '<p style="margin-top:10px;"><button type="button" class="button button-secondary" id="bbc-add-search-field">+ ' . __( 'Add Field', 'boat-booking-core' ) . '</button></p>';
		echo '<p class="description">' . __( 'Drag rows into the order you want fields to appear on the form (order is saved top-to-bottom). Toggle "On" to show/hide a field, change the label/placeholder, rename the HTML field name, switch field type, pick an icon, and choose an options source for dropdowns.', 'boat-booking-core' ) . '</p>';

		// Hidden template row for JS cloning
		echo '<script type="text/html" id="bbc-search-field-row-tpl">';
		$this->render_search_field_row( '__INDEX__', [
			'enabled' => '1', 'label' => '', 'name' => '', 'type' => 'text',
			'placeholder' => '', 'icon' => '', 'options_source' => '',
		], $types, $icons, $sources, true );
		echo '</script>';

		echo '</div>';
	}

	/**
	 * Render a single repeater row (also used for JS template)
	 */
	protected function render_search_field_row( $i, $f, $types, $icons, $sources, $is_template = false ) {
		$f = wp_parse_args( (array) $f, [
			'enabled' => '1', 'label' => '', 'name' => '', 'type' => 'text',
			'placeholder' => '', 'icon' => '', 'options_source' => '',
		] );
		$base = 'bbc_search_form_settings[fields][' . $i . ']';
		$checked = ! empty( $f['enabled'] ) ? 'checked' : '';

		echo '<tr class="bbc-field-row-admin" data-index="' . esc_attr( $i ) . '">';
		echo '<td style="text-align:center;"><input type="checkbox" name="' . esc_attr( $base ) . '[enabled]" value="1" ' . $checked . '></td>';
		echo '<td><input type="text" name="' . esc_attr( $base ) . '[label]" value="' . esc_attr( $f['label'] ) . '" class="regular-text" style="width:100%;"></td>';
		echo '<td><input type="text" name="' . esc_attr( $base ) . '[name]" value="' . esc_attr( $f['name'] ) . '" class="regular-text" style="width:100%;" pattern="[a-z0-9_]+"></td>';

		echo '<td><select name="' . esc_attr( $base ) . '[type]" style="width:100%;">';
		foreach ( $types as $tv => $tl ) {
			$sel = $f['type'] === $tv ? 'selected' : '';
			echo '<option value="' . esc_attr( $tv ) . '" ' . $sel . '>' . esc_html( $tl ) . '</option>';
		}
		echo '</select></td>';

		echo '<td><input type="text" name="' . esc_attr( $base ) . '[placeholder]" value="' . esc_attr( $f['placeholder'] ) . '" class="regular-text" style="width:100%;"></td>';

		echo '<td><select name="' . esc_attr( $base ) . '[icon]" style="width:100%;">';
		foreach ( $icons as $iv => $il ) {
			$sel = $f['icon'] === $iv ? 'selected' : '';
			echo '<option value="' . esc_attr( $iv ) . '" ' . $sel . '>' . esc_html( $il ) . '</option>';
		}
		echo '</select></td>';

		echo '<td><select name="' . esc_attr( $base ) . '[options_source]" style="width:100%;">';
		foreach ( $sources as $sv => $sl ) {
			$sel = $f['options_source'] === $sv ? 'selected' : '';
			echo '<option value="' . esc_attr( $sv ) . '" ' . $sel . '>' . esc_html( $sl ) . '</option>';
		}
		echo '</select></td>';

		echo '<td style="text-align:center;"><button type="button" class="button button-link-delete bbc-remove-field" title="' . esc_attr__( 'Remove', 'boat-booking-core' ) . '">&times;</button></td>';
		echo '</tr>';
	}

	/**
	 * Sanitize search form settings
	 */
	public function sanitize_search_form_settings( $input ) {
		$clean = [];

		// Background style
		$bg = isset( $input['bg_style'] ) ? $input['bg_style'] : 'glass';
		$clean['bg_style'] = in_array( $bg, [ 'glass', 'transparent', 'plain' ], true ) ? $bg : 'glass';

		// Button text
		$clean['button_text'] = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : __( 'Search Fleet', 'boat-booking-core' );

		// Fields repeater
		$allowed_types   = [ 'text', 'select', 'date', 'number' ];
		$allowed_icons   = [ '', 'boat', 'location', 'calendar', 'guests', 'search', 'clock' ];
		$allowed_sources = [ '', 'boat_types', 'guests_list' ];

		$fields = [];
		if ( ! empty( $input['fields'] ) && is_array( $input['fields'] ) ) {
			foreach ( $input['fields'] as $row ) {
				if ( ! is_array( $row ) ) continue;

				$name = isset( $row['name'] ) ? sanitize_key( $row['name'] ) : '';
				if ( $name === '' ) continue; // require a field name

				$type = isset( $row['type'] ) && in_array( $row['type'], $allowed_types, true ) ? $row['type'] : 'text';
				$icon = isset( $row['icon'] ) && in_array( $row['icon'], $allowed_icons, true ) ? $row['icon'] : '';
				$src  = isset( $row['options_source'] ) && in_array( $row['options_source'], $allowed_sources, true ) ? $row['options_source'] : '';

				$fields[] = [
					'enabled'        => ! empty( $row['enabled'] ) ? '1' : '0',
					'label'          => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
					'name'           => $name,
					'type'           => $type,
					'placeholder'    => isset( $row['placeholder'] ) ? sanitize_text_field( $row['placeholder'] ) : '',
					'icon'           => $icon,
					'options_source' => $src,
				];
			}
		}

		if ( empty( $fields ) ) {
			$fields = self::get_default_search_fields();
		}
		$clean['fields'] = $fields;

		return $clean;
	}

	/**
	 * Output dynamic CSS with global styling
	 */
	public static function output_dynamic_css() {
		$styling = get_option( 'bbc_styling_settings', array() );
		$primary = isset( $styling['primary_color'] ) ? $styling['primary_color'] : '#2271b1';
		$secondary = isset( $styling['secondary_color'] ) ? $styling['secondary_color'] : '#135e96';
		$accent = isset( $styling['accent_color'] ) ? $styling['accent_color'] : '#00a0d2';
		$text = isset( $styling['text_color'] ) ? $styling['text_color'] : '#1e1e1e';
		$bg = isset( $styling['background_color'] ) ? $styling['background_color'] : '#ffffff';
		$card_bg = isset( $styling['card_bg_color'] ) ? $styling['card_bg_color'] : '#ffffff';
		$price = isset( $styling['price_color'] ) ? $styling['price_color'] : '#2271b1';
		$btn_text = isset( $styling['button_text_color'] ) ? $styling['button_text_color'] : '#ffffff';
		$btn_hover = isset( $styling['button_hover_color'] ) ? $styling['button_hover_color'] : '#135e96';
		$border_radius = isset( $styling['border_radius'] ) ? $styling['border_radius'] : 8;
		$font_family = isset( $styling['font_family'] ) ? $styling['font_family'] : '';
		
		$css = "
		:root {
			--bbc-primary-color: {$primary};
			--bbc-secondary-color: {$secondary};
			--bbc-accent-color: {$accent};
			--bbc-text-color: {$text};
			--bbc-bg-color: {$bg};
			--bbc-card-bg: {$card_bg};
			--bbc-price-color: {$price};
			--bbc-btn-text: {$btn_text};
			--bbc-btn-hover: {$btn_hover};
			--bbc-border-radius: {$border_radius}px;
		}
		
		.bbc-button,
		.bbc-book-btn,
		.bbc-boat-grid-view-btn,
		.bbc-booking-form button[type='submit'] {
			background-color: var(--bbc-primary-color);
			color: var(--bbc-btn-text);
			border-radius: var(--bbc-border-radius);
		}
		
		.bbc-button:hover,
		.bbc-book-btn:hover,
		.bbc-boat-grid-view-btn:hover,
		.bbc-booking-form button[type='submit']:hover {
			background-color: var(--bbc-btn-hover);
		}
		
		.bbc-price,
		.bbc-price-amount,
		.bbc-boat-grid-price-amount,
		.boat-listing-price {
			color: var(--bbc-price-color);
		}
		
		.bbc-card,
		.bbc-boat-card,
		.boat-listing-card {
			border-radius: var(--bbc-border-radius);
			background-color: var(--bbc-card-bg);
		}
		
		.bbc-boat-content,
		.bbc-boat-listing-widget {
			color: var(--bbc-text-color);
		}
		";
		
		if ( $font_family ) {
			$css .= "
			.bbc-boat-listing-widget,
			.bbc-booking-widget,
			.bbc-search-wrapper-v2 {
				font-family: '{$font_family}', sans-serif;
			}";
		}
		
		printf( '<style id="bbc-dynamic-css">%s</style>', $css );
	}
}
