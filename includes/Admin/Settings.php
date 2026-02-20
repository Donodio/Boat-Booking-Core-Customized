<?php

namespace BoatBookingCore\Admin;

/**
 * Plugin Settings
 */
class Settings {

	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_bbc_create_page', array( $this, 'handle_create_page' ) );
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
			'bbc_paypal_email',
			__( 'PayPal Email', 'boat-booking-core' ),
			array( $this, 'render_text_field' ),
			'boat-booking-settings-payments',
			'bbc_paypal_section',
			array(
				'option_name' => 'bbc_paypal_settings',
				'field_name' => 'email',
				'type' => 'email',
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
	}

	/**
	 * Sanitize page settings
	 */
	public function sanitize_page_settings( $input ) {
		$sanitized = array();
		$page_fields = array( 'search_results_page', 'thank_you_page', 'confirmation_page', 'cancellation_page', 'payment_redirect_page' );
		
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
		
		$sanitized['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;
		$sanitized['sandbox'] = ! empty( $input['sandbox'] ) ? 1 : 0;
		$sanitized['email'] = isset( $input['email'] ) ? sanitize_email( $input['email'] ) : '';
		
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
	 * Sanitize advanced settings
	 */
	public function sanitize_advanced_settings( $input ) {
		$sanitized = array();
		
		$sanitized['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0;
		
		return $sanitized;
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
		$field_name = $args['field_name'];
		$type = isset( $args['type'] ) ? $args['type'] : 'text';
		$default = isset( $args['default'] ) ? $args['default'] : '';
		
		$options = get_option( $option_name, array() );
		$value = isset( $options[ $field_name ] ) ? $options[ $field_name ] : $default;
		
		echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $option_name . '[' . $field_name . ']' ) . '" value="' . esc_attr( $value ) . '" class="regular-text" />';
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
		echo '<p>' . __( 'Configure Stripe payment gateway. You can get your API keys from your Stripe Dashboard.', 'boat-booking-core' ) . '</p>';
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
