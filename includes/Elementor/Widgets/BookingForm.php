<?php

namespace BoatBookingCore\Elementor\Widgets;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class BookingForm extends \Elementor\Widget_Base
{

	public function get_name()
	{
		return 'bbc_booking_form';
	}

	public function get_title()
	{
		return __('Boat Booking Form', 'boat-booking-core');
	}

	public function get_icon()
	{
		return 'eicon-form-horizontal';
	}

	public function get_categories()
	{
		return array('boat-booking');
	}

	/**
	 * Register style dependencies
	 * FAULT TOLERANCE: Ensure styles always load when widget is used
	 */
	public function get_style_depends()
	{
		return array('boat-booking-public');
	}

	protected function register_controls()
	{
		$this->start_controls_section(
			'bbc_booking_form_section_unique_v1',
			array(
				'label' => __('Content', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'entity_type',
			array(
				'label'   => __( 'Book a', 'boat-booking-core' ),
				'type'    => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'boat'    => array( 'title' => __( 'Boat', 'boat-booking-core' ),    'icon' => 'eicon-anchor' ),
					'package' => array( 'title' => __( 'Package', 'boat-booking-core' ), 'icon' => 'eicon-gallery-grid' ),
				),
				'default' => 'boat',
				'toggle'  => false,
			)
		);

		$this->add_control(
			'bbc_select_boat',
			array(
				'label'       => __('Select Boat', 'boat-booking-core'),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'options'     => $this->get_boats_list(),
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'entity_type' => 'boat' ),
			)
		);

		$this->add_control(
			'select_package',
			array(
				'label'       => __( 'Select Package', 'boat-booking-core' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'options'     => $this->get_packages_list(),
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'entity_type' => 'package' ),
			)
		);

		$this->add_control(
			'booking_mode',
			array(
				'label' => __('Booking Mode', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'both' => __('Both Hourly & Daily', 'boat-booking-core'),
					'hourly' => __('Hourly Only', 'boat-booking-core'),
					'daily' => __('Daily Only', 'boat-booking-core'),
				),
				'default' => 'both',
			)
		);

		$this->add_control(
			'payment_gateway',
			array(
				'label' => __('Payment Gateway', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'stripe' => __('Stripe', 'boat-booking-core'),
					'paypal' => __('PayPal', 'boat-booking-core'),
					'manual' => __('Manual/Bank Transfer', 'boat-booking-core'),
				),
				'default' => 'manual',
			)
		);

		$this->add_control(
			'thank_you_page',
			array(
				'label' => __('Thank You Page', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT2,
				'options' => $this->get_pages_list(),
				'default' => '',
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		// Widget Container Style
		$this->start_controls_section(
			'widget_container_style',
			array(
				'label' => __('Container', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'form_background',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-booking-widget' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name' => 'form_border',
				'selector' => '{{WRAPPER}} .bbc-booking-widget',
				'default' => array(
					'border_type' => 'solid',
					'width' => array('top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1),
					'color' => '#eeeeee',
				),
			)
		);

		$this->add_control(
			'form_border_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 12),
				'selectors' => array(
					'{{WRAPPER}} .bbc-booking-widget' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name' => 'form_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-booking-widget',
				'default' => array(
					'name' => 'none',
					'value' => array(
						'color' => '#000000',
						'x' => 0,
						'y' => 2,
						'blur' => 12,
						'spread' => 0,
					),
				),
			)
		);

		$this->add_responsive_control(
			'form_padding',
			array(
				'label' => __('Padding', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em', '%'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-booking-widget' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Primary Colors Section
		$this->start_controls_section(
			'primary_colors_section',
			array(
				'label' => __('Primary Colors', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'primary_color',
			array(
				'label' => __('Primary Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-btn-primary' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-step.active .bbc-step-number' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-calendar-day.selected' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-thumb.active' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'primary_text_color',
			array(
				'label' => __('Primary Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-btn-primary' => 'color: {{VALUE}};',
					'{{WRAPPER}} .bbc-step.active .bbc-step-number' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label' => __('Price Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-value' => 'color: {{VALUE}};',
					'{{WRAPPER}} .bbc-total-price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		// Button Style Section
		$this->start_controls_section(
			'button_style_section',
			array(
				'label' => __('Buttons', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .bbc-btn',
				'default' => array(
					'font_size' => array('unit' => 'px', 'size' => 16),
					'font_weight' => '600',
				),
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 8),
				'selectors' => array(
					'{{WRAPPER}} .bbc-btn' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'button_padding',
			array(
				'label' => __('Padding', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-btn' => 'padding: {{TOP}}px {{RIGHT}}px {{BOTTOM}}px {{LEFT}}px;',
				),
			)
		);

		$this->add_control(
			'button_hover_transform',
			array(
				'label' => __('Hover Lift', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				'default' => array('size' => 2),
				'selectors' => array(
					'{{WRAPPER}} .bbc-btn-primary:hover' => 'transform: translateY(-{{SIZE}}px);',
				),
			)
		);

		$this->end_controls_section();

		// Input Fields Style
		$this->start_controls_section(
			'input_style_section',
			array(
				'label' => __('Input Fields', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'input_bg_color',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group input' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group select' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group textarea' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_border_color',
			array(
				'label' => __('Border Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#e0e0e0',
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group input' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group select' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group textarea' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_focus_color',
			array(
				'label' => __('Focus Border Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group input:focus' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group select:focus' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-field-group textarea:focus' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'input_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 15,
					),
				),
				'default' => array('size' => 8),
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group input' => 'border-radius: {{SIZE}}px;',
					'{{WRAPPER}} .bbc-field-group select' => 'border-radius: {{SIZE}}px;',
					'{{WRAPPER}} .bbc-field-group textarea' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'input_typography',
				'selector' => '{{WRAPPER}} .bbc-field-group input, {{WRAPPER}} .bbc-field-group select, {{WRAPPER}} .bbc-field-group textarea',
				'default' => array(
					'font_size' => array('unit' => 'px', 'size' => 15),
				),
			)
		);

		$this->end_controls_section();

		// Label Style Section
		$this->start_controls_section(
			'label_style_section',
			array(
				'label' => __('Labels', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#444444',
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'label_weight',
			array(
				'label' => __('Font Weight', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'400' => __('Normal', 'boat-booking-core'),
					'500' => __('Medium', 'boat-booking-core'),
					'600' => __('Semi Bold', 'boat-booking-core'),
					'700' => __('Bold', 'boat-booking-core'),
				),
				'default' => '500',
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group label' => 'font-weight: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'label_margin',
			array(
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 8),
				'selectors' => array(
					'{{WRAPPER}} .bbc-field-group label' => 'margin-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Step Indicator Style
		$this->start_controls_section(
			'step_style_section',
			array(
				'label' => __('Step Indicators', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'step_inactive_color',
			array(
				'label' => __('Inactive Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#e5e5e5',
				'selectors' => array(
					'{{WRAPPER}} .bbc-step:not(.active) .bbc-step-number' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-step:not(.active) .bbc-step-number' => 'color: #666666;',
				),
			)
		);

		$this->add_control(
			'step_line_color',
			array(
				'label' => __('Line Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#e5e5e5',
				'selectors' => array(
					'{{WRAPPER}} .bbc-booking-steps::before' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		// Summary Box Style
		$this->start_controls_section(
			'summary_style_section',
			array(
				'label' => __('Summary Box', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'summary_bg_color',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#fafafa',
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-calculation' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .bbc-booking-summary' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'summary_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 15,
					),
				),
				'default' => array('size' => 10),
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-calculation' => 'border-radius: {{SIZE}}px;',
					'{{WRAPPER}} .bbc-booking-summary' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Price Display Style
		$this->start_controls_section(
			'price_display_style',
			array(
				'label' => __('Price Display', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'price_value_typography',
				'selector' => '{{WRAPPER}} .bbc-price-value',
				'default' => array(
					'font_size' => array('unit' => 'px', 'size' => 20),
					'font_weight' => '700',
				),
			)
		);

		$this->end_controls_section();
	}

	private function get_boats_list()
	{
		$boats = get_posts(array(
			'post_type' => 'boat',
			'posts_per_page' => -1,
			'post_status' => 'publish',
		));
		$options = array('' => __('Auto-detect from page', 'boat-booking-core'));
		foreach ($boats as $boat) {
			$options[$boat->ID] = $boat->post_title;
		}
		return $options;
	}

	private function get_pages_list()
	{
		$pages = get_posts(array(
			'post_type' => 'page',
			'posts_per_page' => -1,
			'post_status' => 'publish',
		));
		$options = array();
		foreach ($pages as $page) {
			$options[$page->ID] = $page->post_title;
		}
		return $options;
	}

	private function get_packages_list()
	{
		$packages = get_posts( array(
			'post_type'      => 'bbc_package',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		$options = array( '' => __( 'Select a package…', 'boat-booking-core' ) );
		foreach ( $packages as $pkg ) {
			$options[ $pkg->ID ] = $pkg->post_title;
		}
		return $options;
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();

		// ---- Package booking branch ----
		$entity_type = $settings['entity_type'] ?? 'boat';
		if ( $entity_type === 'package' ) {
			// Widget setting takes precedence; fall back to ?bbc_package URL parameter so the
			// "Book This Package" button on the packages grid can pass the package ID dynamically.
			$package_id = ! empty( $settings['select_package'] ) ? intval( $settings['select_package'] ) : 0;
			if ( ! $package_id && ! empty( $_GET['bbc_package'] ) ) {
				$package_id = intval( $_GET['bbc_package'] );
			}
			if ( ! $package_id ) {
				echo '<p>' . esc_html__( 'No package selected. Edit this widget and choose a package.', 'boat-booking-core' ) . '</p>';
				return;
			}

			$durations       = get_post_meta( $package_id, '_bbc_pkg_durations', true );
			$max_guests      = (int) get_post_meta( $package_id, '_bbc_pkg_max_guests', true ) ?: 20;
			$min_guests      = (int) get_post_meta( $package_id, '_bbc_pkg_min_guests', true ) ?: 1;
			$addon_ids       = get_post_meta( $package_id, '_bbc_pkg_addon_ids', true );
			$payment_gateway = $settings['payment_gateway'];
			$thank_you_page  = $settings['thank_you_page'];
			$widget_id       = 'bbc-pkg-booking-' . uniqid();

			if ( ! is_array( $durations ) ) $durations = array();
			if ( ! is_array( $addon_ids ) ) $addon_ids = array();

			// Build included add-ons list for display
			$global_addons   = get_option( 'bbc_global_addons', array() );
			$included_addons = array();
			foreach ( $global_addons as $cat ) {
				foreach ( ( $cat['items'] ?? array() ) as $item ) {
					if ( in_array( $item['id'] ?? '', $addon_ids, true ) ) {
						$included_addons[] = $item;
					}
				}
			}

			wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true );
			wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), '4.6.13' );

			$template_path = BOAT_BOOKING_CORE_PATH . 'templates/package-booking-form.php';
			if ( ! file_exists( $template_path ) ) {
				echo '<p class="bbc-error">' . esc_html__( 'Package booking form template not found.', 'boat-booking-core' ) . '</p>';
				return;
			}
			include $template_path;
			return;
		}

		// ---- Boat booking (existing logic below) ----

		// Get boat ID
		$boat_id = !empty($settings['bbc_select_boat']) ? $settings['bbc_select_boat'] : ( !empty($settings['select_boat']) ? $settings['select_boat'] : get_the_ID() );

		if (!$boat_id) {
			echo '<p>' . __('No boat selected.', 'boat-booking-core') . '</p>';
			return;
		}

		// Get boat data
		$price_hour = get_post_meta($boat_id, '_bbc_price_hour', true);
		$price_day = get_post_meta($boat_id, '_bbc_price_day', true);
		$price_week = get_post_meta($boat_id, '_bbc_price_week', true);
		$max_guests = get_post_meta($boat_id, '_bbc_max_guests', true);

		// Get monthly pricing structures
		$hourly_pricing = get_post_meta($boat_id, '_bbc_hourly_pricing', true);
		$daily_pricing = get_post_meta($boat_id, '_bbc_daily_pricing', true);
		$weekly_pricing = get_post_meta($boat_id, '_bbc_weekly_pricing', true);
		if (!is_array($hourly_pricing))
			$hourly_pricing = array();
		if (!is_array($daily_pricing))
			$daily_pricing = array();
		if (!is_array($weekly_pricing))
			$weekly_pricing = array();

		// Get blocked/booked dates for frontend calendar
		global $wpdb;
		$blocked_dates = array();
		$table_avail = $wpdb->prefix . 'bbc_availability';
		$table_bookings = $wpdb->prefix . 'bbc_bookings';
		$today = date('Y-m-d');
		$future = date('Y-m-d', strtotime('+12 months'));

		$blocks = $wpdb->get_results($wpdb->prepare(
			"SELECT start_date, end_date FROM $table_avail WHERE boat_id = %d AND end_date >= %s AND start_date <= %s",
			$boat_id,
			$today,
			$future
		));
		$bookings = $wpdb->get_results($wpdb->prepare(
			"SELECT start_date, end_date FROM $table_bookings WHERE boat_id = %d AND status IN ('confirmed','pending','pending_payment') AND end_date >= %s AND start_date <= %s",
			$boat_id,
			$today,
			$future
		));
		foreach (array_merge($blocks, $bookings) as $row) {
			$s = strtotime($row->start_date);
			$e = strtotime($row->end_date);
			for ($t = $s; $t <= $e; $t = strtotime('+1 day', $t)) {
				$blocked_dates[] = date('Y-m-d', $t);
			}
		}
		$blocked_dates = array_values(array_unique($blocked_dates));

		// Get add-ons
		$addons = get_post_meta($boat_id, '_bbc_addons', true);
		if (!is_array($addons))
			$addons = array();

		$booking_mode = $settings['booking_mode'];
		$payment_gateway = $settings['payment_gateway'];
		$thank_you_page = $settings['thank_you_page'];

		// Generate unique widget ID
		$widget_id = 'bbc-booking-' . uniqid();

		// Enqueue Flatpickr for date/time picking
		wp_enqueue_script('flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr', array(), '4.6.13', true);
		wp_enqueue_style('flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), '4.6.13');

		?>
		<div class="bbc-booking-widget" id="<?php echo esc_attr($widget_id); ?>"
			data-boat-id="<?php echo esc_attr($boat_id); ?>" data-payment="<?php echo esc_attr($payment_gateway); ?>"
			data-thankyou="<?php echo esc_attr($thank_you_page); ?>">

			<!-- Progress Steps -->
			<div class="bbc-booking-steps">
				<div class="bbc-step active" data-step="1">
					<span class="bbc-step-number">1</span>
					<span class="bbc-step-label"><?php _e('Select Date', 'boat-booking-core'); ?></span>
				</div>
				<div class="bbc-step" data-step="2">
					<span class="bbc-step-number">2</span>
					<span class="bbc-step-label"><?php _e('Your Details', 'boat-booking-core'); ?></span>
				</div>
				<div class="bbc-step" data-step="3">
					<span class="bbc-step-number">3</span>
					<span class="bbc-step-label"><?php _e('Payment', 'boat-booking-core'); ?></span>
				</div>
			</div>

			<!-- Step 1: Date Selection -->
			<div class="bbc-booking-step-content active" data-step="1">
				<div class="bbc-price-summary">
					<?php if ($price_day): ?>
						<div class="bbc-price-item">
							<span class="bbc-price-label"><?php _e('Daily Rate', 'boat-booking-core'); ?></span>
							<span class="bbc-price-value">$<?php echo number_format($price_day); ?></span>
						</div>
					<?php endif; ?>
					<?php if ($price_hour): ?>
						<div class="bbc-price-item">
							<span class="bbc-price-label"><?php _e('Hourly Rate', 'boat-booking-core'); ?></span>
							<span class="bbc-price-value">$<?php echo number_format($price_hour); ?></span>
						</div>
					<?php endif; ?>
					<?php if ($price_week): ?>
						<div class="bbc-price-item">
							<span class="bbc-price-label"><?php _e('Weekly Rate', 'boat-booking-core'); ?></span>
							<span class="bbc-price-value">$<?php echo number_format($price_week); ?></span>
						</div>
					<?php endif; ?>
				</div>

				<!-- Date/Time Pickers -->
				<div class="bbc-date-picker-section">
					<?php if ($booking_mode === 'both' || $booking_mode === 'hourly'): ?>
						<div class="bbc-datetime-row">
							<div class="bbc-field-group">
								<label><?php _e('Start Date & Time', 'boat-booking-core'); ?></label>
								<input type="text" class="bbc-datetime-input" id="<?php echo esc_attr($widget_id); ?>_start"
									placeholder="<?php _e('Select start date and time', 'boat-booking-core'); ?>">
							</div>
							<div class="bbc-field-group">
								<label><?php _e('End Date & Time', 'boat-booking-core'); ?></label>
								<input type="text" class="bbc-datetime-input" id="<?php echo esc_attr($widget_id); ?>_end"
									placeholder="<?php _e('Select end date and time', 'boat-booking-core'); ?>">
							</div>
						</div>
					<?php else: ?>
						<div class="bbc-datetime-row">
							<div class="bbc-field-group">
								<label><?php _e('Start Date', 'boat-booking-core'); ?></label>
								<input type="text" class="bbc-date-input" id="<?php echo esc_attr($widget_id); ?>_start_date"
									placeholder="<?php _e('Select start date', 'boat-booking-core'); ?>">
							</div>
							<div class="bbc-field-group">
								<label><?php _e('End Date', 'boat-booking-core'); ?></label>
								<input type="text" class="bbc-date-input" id="<?php echo esc_attr($widget_id); ?>_end_date"
									placeholder="<?php _e('Select end date', 'boat-booking-core'); ?>">
							</div>
						</div>
					<?php endif; ?>

					<div class="bbc-field-group">
						<label><?php _e('Number of Guests', 'boat-booking-core'); ?></label>
						<select class="bbc-guests-select" id="<?php echo esc_attr($widget_id); ?>_guests">
							<?php for ($i = 1; $i <= ($max_guests ? $max_guests : 12); $i++): ?>
								<option value="<?php echo $i; ?>">
									<?php echo $i . ' ' . _n('Guest', 'Guests', $i, 'boat-booking-core'); ?></option>
							<?php endfor; ?>
						</select>
					</div>
				</div>

				<!-- Price Calculation Display -->
				<div class="bbc-price-calculation" style="display: none;">
					<div class="bbc-calculation-row">
						<span class="bbc-calc-label"><?php _e('Duration', 'boat-booking-core'); ?></span>
						<span class="bbc-calc-value bbc-duration"></span>
					</div>
					<div class="bbc-calculation-row">
						<span class="bbc-calc-label"><?php _e('Rate Used', 'boat-booking-core'); ?></span>
						<span class="bbc-calc-value bbc-rate-used"></span>
					</div>
					<div class="bbc-calculation-row bbc-total-row">
						<span class="bbc-calc-label"><?php _e('Total', 'boat-booking-core'); ?></span>
						<span class="bbc-calc-value bbc-total-price"></span>
					</div>
				</div>

				<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-next-step">
					<?php _e('Continue to Details', 'boat-booking-core'); ?>
				</button>
			</div>

			<?php if (!empty($addons)): ?>
				<!-- Add-ons Step (between date and guest details) -->
				<div class="bbc-booking-step-content" data-step="1b">
					<h3 style="margin:0 0 8px;font-size:18px;font-weight:700;">
						<?php _e('Enhance Your Experience', 'boat-booking-core'); ?></h3>
					<p style="margin:0 0 16px;color:#666;font-size:14px;">
						<?php _e('Select optional add-ons for your trip.', 'boat-booking-core'); ?></p>
					<div class="bbc-addons-section">
						<?php foreach ($addons as $cat_idx => $category):
							if (empty($category['category']) || empty($category['items']))
								continue;
							?>
							<div class="bbc-addon-category" data-cat-idx="<?php echo esc_attr($cat_idx); ?>">
								<h4 class="bbc-addon-cat-title"><?php echo esc_html($category['category']); ?></h4>
								<div class="bbc-addon-items-list">
									<?php foreach ($category['items'] as $item_idx => $item):
										if (empty($item['name']))
											continue;
										$addon_id = 'addon_' . $cat_idx . '_' . $item_idx;
										$price_type = isset($item['price_type']) ? $item['price_type'] : 'fixed';
										$price_label = '';
										switch ($price_type) {
											case 'per_person':
												$price_label = __('/person', 'boat-booking-core');
												break;
											case 'per_hour':
												$price_label = __('/hour', 'boat-booking-core');
												break;
											case 'per_day':
												$price_label = __('/day', 'boat-booking-core');
												break;
											default:
												$price_label = '';
												break;
										}
										?>
										<label class="bbc-addon-item" for="<?php echo esc_attr($widget_id . '_' . $addon_id); ?>">
											<input type="checkbox" class="bbc-addon-checkbox"
												id="<?php echo esc_attr($widget_id . '_' . $addon_id); ?>"
												data-addon-name="<?php echo esc_attr($item['name']); ?>"
												data-addon-price="<?php echo esc_attr($item['price'] ?? 0); ?>"
												data-addon-price-type="<?php echo esc_attr($price_type); ?>"
												data-addon-cat="<?php echo esc_attr($category['category']); ?>">
											<span class="bbc-addon-info">
												<span class="bbc-addon-name"><?php echo esc_html($item['name']); ?></span>
												<?php if (!empty($item['description'])): ?>
													<span class="bbc-addon-desc"><?php echo esc_html($item['description']); ?></span>
												<?php endif; ?>
											</span>
											<span class="bbc-addon-price-tag">
												$<?php echo number_format(floatval($item['price'] ?? 0), 0); ?><?php echo esc_html($price_label); ?>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<!-- Add-ons Price Subtotal -->
					<div class="bbc-addons-subtotal"
						style="margin-top:14px;padding:12px 16px;background:#f0f6ff;border-radius:8px;display:flex;justify-content:space-between;align-items:center;font-weight:600;">
						<span><?php _e('Add-ons Total:', 'boat-booking-core'); ?></span>
						<span class="bbc-addons-total-value">$0</span>
					</div>

					<div class="bbc-booking-navigation" style="margin-top:18px;">
						<button type="button" class="bbc-btn bbc-btn-outline bbc-btn-prev-step">
							<?php _e('Back', 'boat-booking-core'); ?>
						</button>
						<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-next-step">
							<?php _e('Continue to Details', 'boat-booking-core'); ?>
						</button>
					</div>
				</div>
			<?php endif; ?>

			<!-- Step 2: Guest Details -->
			<div class="bbc-booking-step-content" data-step="2">
				<div class="bbc-guest-fields">
					<div class="bbc-field-group">
						<label><?php _e('Full Name', 'boat-booking-core'); ?> *</label>
						<input type="text" class="bbc-guest-name" id="<?php echo esc_attr($widget_id); ?>_name" required>
					</div>
					<div class="bbc-field-group">
						<label><?php _e('Email Address', 'boat-booking-core'); ?> *</label>
						<input type="email" class="bbc-guest-email" id="<?php echo esc_attr($widget_id); ?>_email" required>
					</div>
					<div class="bbc-field-group">
						<label><?php _e('Phone Number', 'boat-booking-core'); ?></label>
						<input type="tel" class="bbc-guest-phone" id="<?php echo esc_attr($widget_id); ?>_phone">
					</div>
					<div class="bbc-field-group">
						<label><?php _e('Special Requests or Notes', 'boat-booking-core'); ?></label>
						<textarea class="bbc-guest-notes" id="<?php echo esc_attr($widget_id); ?>_notes" rows="3"></textarea>
					</div>
				</div>

				<div class="bbc-booking-summary">
					<h4><?php _e('Booking Summary', 'boat-booking-core'); ?></h4>
					<div class="bbc-summary-details">
						<p><strong><?php _e('Date:', 'boat-booking-core'); ?></strong> <span class="bbc-summary-dates"></span>
						</p>
						<p><strong><?php _e('Guests:', 'boat-booking-core'); ?></strong> <span
								class="bbc-summary-guests"></span></p>
						<p><strong><?php _e('Total:', 'boat-booking-core'); ?></strong> <span
								class="bbc-summary-total"></span></p>
					</div>
				</div>

				<div class="bbc-booking-navigation">
					<button type="button" class="bbc-btn bbc-btn-outline bbc-btn-prev-step">
						<?php _e('Back', 'boat-booking-core'); ?>
					</button>
					<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-next-step">
						<?php _e('Continue to Payment', 'boat-booking-core'); ?>
					</button>
				</div>
			</div>

			<!-- Step 3: Payment -->
			<div class="bbc-booking-step-content" data-step="3">
				<?php if ($payment_gateway === 'stripe'): ?>
					<div class="bbc-payment-stripe">
						<p><?php _e('Stripe payment form will be loaded here.', 'boat-booking-core'); ?></p>
						<div class="bbc-stripe-card-element">
							<input type="text" placeholder="<?php _e('Card Number', 'boat-booking-core'); ?>"
								class="bbc-card-number">
							<div class="bbc-card-expiry-cvc">
								<input type="text" placeholder="<?php _e('MM/YY', 'boat-booking-core'); ?>"
									class="bbc-card-expiry">
								<input type="text" placeholder="<?php _e('CVC', 'boat-booking-core'); ?>" class="bbc-card-cvc">
							</div>
						</div>
					</div>
				<?php elseif ($payment_gateway === 'paypal'): ?>
					<div class="bbc-payment-paypal">
						<p><?php _e('You will be redirected to PayPal to complete your payment.', 'boat-booking-core'); ?></p>
						<button type="button" class="bbc-btn bbc-btn-paypal">
							<?php _e('Pay with PayPal', 'boat-booking-core'); ?>
						</button>
					</div>
				<?php else: ?>
					<div class="bbc-payment-manual">
						<div class="bbc-manual-payment-info">
							<h4><?php _e('Bank Transfer Details', 'boat-booking-core'); ?></h4>
							<p><?php _e('Please transfer the booking amount to:', 'boat-booking-core'); ?></p>
							<div class="bbc-bank-details">
								<p><strong><?php _e('Bank:', 'boat-booking-core'); ?></strong>
									<?php _e('Your Bank Name', 'boat-booking-core'); ?></p>
								<p><strong><?php _e('Account:', 'boat-booking-core'); ?></strong>
									<?php _e('123456789', 'boat-booking-core'); ?></p>
								<p><strong><?php _e('Reference:', 'boat-booking-core'); ?></strong> <span
										class="bbc-booking-reference"></span></p>
							</div>
						</div>
						<p class="bbc-payment-note">
							<?php _e('Your booking will be confirmed once payment is received.', 'boat-booking-core'); ?></p>
					</div>
				<?php endif; ?>

				<div class="bbc-booking-navigation">
					<button type="button" class="bbc-btn bbc-btn-outline bbc-btn-prev-step">
						<?php _e('Back', 'boat-booking-core'); ?>
					</button>
					<button type="button" class="bbc-btn bbc-btn-primary bbc-btn-complete-booking">
						<?php _e('Complete Booking', 'boat-booking-core'); ?>
					</button>
				</div>
			</div>

			<!-- Success Message -->
			<div class="bbc-booking-success" style="display: none;">
				<div class="bbc-success-icon">✓</div>
				<h3><?php _e('Booking Request Received!', 'boat-booking-core'); ?></h3>
				<p class="bbc-success-message"></p>
				<p class="bbc-reference-number"><?php _e('Reference:', 'boat-booking-core'); ?> <span
						class="bbc-final-reference"></span></p>
				<a href="#" class="bbc-btn bbc-btn-primary"><?php _e('Return to Boats', 'boat-booking-core'); ?></a>
			</div>

			<!-- Hidden Data -->
			<div class="bbc-booking-data" style="display: none;" data-boat-id="<?php echo esc_attr($boat_id); ?>"
				data-price-hour="<?php echo esc_attr($price_hour); ?>" data-price-day="<?php echo esc_attr($price_day); ?>"
				data-price-week="<?php echo esc_attr($price_week); ?>" data-mode="<?php echo esc_attr($booking_mode); ?>"
				data-hourly-pricing="<?php echo htmlspecialchars(json_encode($hourly_pricing), ENT_QUOTES, 'UTF-8'); ?>"
				data-daily-pricing="<?php echo htmlspecialchars(json_encode($daily_pricing), ENT_QUOTES, 'UTF-8'); ?>"
				data-weekly-pricing="<?php echo htmlspecialchars(json_encode($weekly_pricing), ENT_QUOTES, 'UTF-8'); ?>"
				data-blocked-dates="<?php echo htmlspecialchars(json_encode($blocked_dates), ENT_QUOTES, 'UTF-8'); ?>">
			</div>
		</div>

		<style>
			.bbc-booking-widget {
				background: #fff;
				padding: 28px;
				border-radius: 12px;
				box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
				border: 1px solid #e5e5e5;
				max-width: 100%;
				margin: 0 auto;
				font-family: inherit;
			}

			.bbc-booking-steps {
				display: flex;
				justify-content: space-between;
				margin-bottom: 30px;
				position: relative;
			}

			.bbc-booking-steps::before {
				content: '';
				position: absolute;
				top: 16px;
				left: 40px;
				right: 40px;
				height: 2px;
				background: #e5e5e5;
				z-index: 0;
			}

			.bbc-step {
				display: flex;
				flex-direction: column;
				align-items: center;
				position: relative;
				z-index: 1;
			}

			.bbc-step-number {
				width: 34px;
				height: 34px;
				border-radius: 50%;
				background: #e5e5e5;
				color: #666;
				display: flex;
				align-items: center;
				justify-content: center;
				font-weight: 600;
				font-size: 15px;
				margin-bottom: 8px;
			}

			.bbc-step.active .bbc-step-number {
				background: #1a73e8;
				color: #fff;
			}

			.bbc-step.completed .bbc-step-number {
				background: #34a853;
				color: #fff;
			}

			.bbc-step-label {
				font-size: 13px;
				color: #666;
			}

			.bbc-step.active .bbc-step-label {
				color: #1a73e8;
				font-weight: 600;
			}

			.bbc-booking-step-content {
				display: none;
			}

			.bbc-booking-step-content.active {
				display: block;
			}

			.bbc-price-summary {
				display: flex;
				gap: 24px;
				margin-bottom: 24px;
				padding-bottom: 20px;
				border-bottom: 1px solid #e5e5e5;
			}

			.bbc-price-item {
				text-align: center;
				flex: 1;
			}

			.bbc-price-label {
				display: block;
				font-size: 13px;
				color: #666;
				margin-bottom: 6px;
			}

			.bbc-price-value {
				font-size: 20px;
				font-weight: 700;
				color: #1a73e8;
			}

			.bbc-field-group {
				margin-bottom: 18px;
			}

			.bbc-field-group label {
				display: block;
				font-size: 15px;
				font-weight: 600;
				margin-bottom: 8px;
			}

			.bbc-field-group input,
			.bbc-field-group select,
			.bbc-field-group textarea {
				width: 100%;
				padding: 14px 16px;
				border: 1px solid #ddd;
				border-radius: 8px;
				font-size: 16px;
				font-family: inherit;
			}

			.bbc-field-group input:focus,
			.bbc-field-group select:focus {
				outline: none;
				border-color: #1a73e8;
			}

			.bbc-datetime-row {
				display: grid;
				grid-template-columns: 1fr 1fr;
				gap: 16px;
			}

			@media (max-width: 500px) {
				.bbc-datetime-row {
					grid-template-columns: 1fr;
				}
			}

			.bbc-price-calculation {
				background: #f8f9fa;
				padding: 20px;
				border-radius: 10px;
				margin-bottom: 24px;
			}

			.bbc-calculation-row {
				display: flex;
				justify-content: space-between;
				padding: 10px 0;
				border-bottom: 1px solid #e5e5e5;
			}

			.bbc-calculation-row:last-child {
				border-bottom: none;
			}

			.bbc-total-row {
				font-size: 20px;
				font-weight: 700;
				color: #1a73e8;
				margin-top: 12px;
				padding-top: 16px;
				border-top: 2px solid #1a73e8;
			}

			.bbc-btn {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				padding: 16px 28px;
				font-size: 16px;
				font-weight: 600;
				border-radius: 8px;
				cursor: pointer;
				transition: all 0.2s;
				border: none;
				text-decoration: none;
			}

			.bbc-btn-primary {
				background: #1a73e8;
				color: #fff;
				width: 100%;
			}

			.bbc-btn-primary:hover {
				background: #1557b0;
				transform: translateY(-2px);
			}

			.bbc-btn-outline {
				background: transparent;
				border: 1px solid #ddd;
				color: #666;
			}

			.bbc-btn-outline:hover {
				background: #f5f5f5;
			}

			.bbc-btn-paypal {
				background: #0070ba;
				color: #fff;
				width: 100%;
			}

			.bbc-booking-navigation {
				display: flex;
				gap: 14px;
				margin-top: 24px;
			}

			.bbc-booking-navigation .bbc-btn {
				flex: 1;
			}

			.bbc-booking-summary {
				background: #f8f9fa;
				padding: 20px;
				border-radius: 10px;
				margin-bottom: 24px;
			}

			.bbc-booking-summary h4 {
				margin: 0 0 16px 0;
				font-size: 18px;
			}

			.bbc-summary-details p {
				margin: 10px 0;
				font-size: 15px;
			}

			.bbc-manual-payment-info {
				background: #f8f9fa;
				padding: 20px;
				border-radius: 10px;
				margin-bottom: 20px;
			}

			.bbc-manual-payment-info h4 {
				margin: 0 0 12px 0;
				font-size: 18px;
			}

			.bbc-bank-details p {
				margin: 8px 0;
				font-size: 15px;
			}

			.bbc-payment-note {
				font-size: 14px;
				color: #666;
			}

			.bbc-booking-success {
				text-align: center;
				padding: 50px 24px;
			}

			.bbc-success-icon {
				width: 70px;
				height: 70px;
				border-radius: 50%;
				background: #34a853;
				color: #fff;
				font-size: 36px;
				display: flex;
				align-items: center;
				justify-content: center;
				margin: 0 auto 24px;
			}

			.bbc-booking-success h3 {
				font-size: 26px;
				margin-bottom: 14px;
			}

			.bbc-reference-number {
				font-size: 18px;
				margin: 24px 0;
			}
		</style>

		<script>
			document.addEventListener('DOMContentLoaded', function () {
				const widget = document.querySelector('#<?php echo $widget_id; ?>');
				if (!widget) return;

				const bookingData = widget.querySelector('.bbc-booking-data');
				const boatId = bookingData.dataset.boatId;
				const priceHour = parseFloat(bookingData.dataset.priceHour) || 0;
				const priceDay = parseFloat(bookingData.dataset.priceDay) || 0;
				const priceWeek = parseFloat(bookingData.dataset.priceWeek) || 0;
				const mode = bookingData.dataset.mode;
				const paymentGateway = widget.dataset.payment;
				const thankYouPage = widget.dataset.thankyou;

				let currentStep = 1;
				let selectedStart = null;
				let selectedEnd = null;
				let calculatedTotal = 0;
				let bookingReference = 'BBK-' + Math.random().toString(36).substr(2, 9).toUpperCase();

				// Initialize Flatpickr for date/time inputs
				const startInput = document.getElementById('<?php echo $widget_id; ?>_start');
				const endInput = document.getElementById('<?php echo $widget_id; ?>_end');
				const startDateInput = document.getElementById('<?php echo $widget_id; ?>_start_date');
				const endDateInput = document.getElementById('<?php echo $widget_id; ?>_end_date');

				const datetimeConfig = {
					enableTime: true,
					dateFormat: 'Y-m-d H:i',
					minDate: 'today',
					time_24hr: false,
					onChange: function (selectedDates, dateStr, instance) {
						if (selectedDates.length > 0) {
							if (instance.element.id.indexOf('_start') > -1) {
								selectedStart = selectedDates[0];
								// Set end min date
								if (endInput) {
									endInput._flatpickr.set('minDate', selectedStart);
								}
								// Auto-calculate if end is already set
								if (endInput && endInput.value) {
									calculatePrice();
								}
							} else if (instance.element.id.indexOf('_end') > -1) {
								selectedEnd = selectedDates[0];
								calculatePrice();
							}
						}
					}
				};

				const dateConfig = {
					enableTime: false,
					dateFormat: 'Y-m-d',
					minDate: 'today',
					onChange: function (selectedDates, dateStr, instance) {
						if (selectedDates.length > 0) {
							if (instance.element.id.indexOf('_start_date') > -1) {
								selectedStart = selectedDates[0];
								if (endDateInput) {
									endDateInput._flatpickr.set('minDate', selectedStart);
								}
								if (endDateInput && endDateInput.value) {
									selectedEnd = new Date(endDateInput.value + ' 12:00:00');
									calculatePrice();
								}
							} else if (instance.element.id.indexOf('_end_date') > -1) {
								selectedEnd = new Date(selectedDates[0] + ' 12:00:00');
								calculatePrice();
							}
						}
					}
				};

				if (startInput && typeof flatpickr !== 'undefined') {
					flatpickr(startInput, datetimeConfig);
				}
				if (endInput && typeof flatpickr !== 'undefined') {
					flatpickr(endInput, datetimeConfig);
				}
				if (startDateInput && typeof flatpickr !== 'undefined') {
					flatpickr(startDateInput, dateConfig);
				}
				if (endDateInput && typeof flatpickr !== 'undefined') {
					flatpickr(endDateInput, dateConfig);
				}

				// Step navigation
				widget.querySelectorAll('.bbc-btn-next-step').forEach(btn => {
					btn.addEventListener('click', function () {
						if (validateStep(currentStep)) {
							if (currentStep === 1) {
								// Calculate price is already done on date change
							}
							if (currentStep === 2) {
								updateSummary();
							}
							currentStep++;
							updateStepDisplay();
						}
					});
				});

				widget.querySelectorAll('.bbc-btn-prev-step').forEach(btn => {
					btn.addEventListener('click', function () {
						currentStep--;
						updateStepDisplay();
					});
				});

				function updateStepDisplay() {
					widget.querySelectorAll('.bbc-step').forEach((step, idx) => {
						const stepNum = idx + 1;
						step.classList.remove('active', 'completed');
						if (stepNum === currentStep) {
							step.classList.add('active');
						} else if (stepNum < currentStep) {
							step.classList.add('completed');
						}
					});

					widget.querySelectorAll('.bbc-booking-step-content').forEach(content => {
						content.classList.remove('active');
						if (parseInt(content.dataset.step) === currentStep) {
							content.classList.add('active');
						}
					});
				}

				function validateStep(step) {
					if (step === 1) {
						// Get values from inputs
						const startVal = document.getElementById('<?php echo $widget_id; ?>_start')?.value ||
							document.getElementById('<?php echo $widget_id; ?>_start_date')?.value;
						const endVal = document.getElementById('<?php echo $widget_id; ?>_end')?.value ||
							document.getElementById('<?php echo $widget_id; ?>_end_date')?.value;

						if (!startVal) {
							alert('<?php _e('Please select start date/time', 'boat-booking-core'); ?>');
							return false;
						}
						if (!endVal) {
							alert('<?php _e('Please select end date/time', 'boat-booking-core'); ?>');
							return false;
						}

						// Parse dates properly
						const start = new Date(document.getElementById('<?php echo $widget_id; ?>_start')?.value ||
							document.getElementById('<?php echo $widget_id; ?>_start_date')?.value + ' 09:00');
						const end = new Date(document.getElementById('<?php echo $widget_id; ?>_end')?.value ||
							document.getElementById('<?php echo $widget_id; ?>_end_date')?.value + ' 17:00');

						if (end <= start) {
							alert('<?php _e('End date must be after start date', 'boat-booking-core'); ?>');
							return false;
						}

						selectedStart = start;
						selectedEnd = end;

						if (calculatedTotal === 0) {
							calculatePrice();
						}
					}
					if (step === 2) {
						const name = document.getElementById('<?php echo $widget_id; ?>_name')?.value;
						const email = document.getElementById('<?php echo $widget_id; ?>_email')?.value;
						if (!name || !email) {
							alert('<?php _e('Please fill in your name and email', 'boat-booking-core'); ?>');
							return false;
						}
					}
					return true;
				}

				function calculatePrice() {
					if (!selectedStart || !selectedEnd) return;

					const durationMs = selectedEnd - selectedStart;
					const durationHours = durationMs / (1000 * 60 * 60);
					const durationDays = durationHours / 24;

					let rateUsed = '';
					let total = 0;

					if (priceWeek > 0 && durationDays >= 7) {
						const weeks = Math.ceil(durationDays / 7);
						total = weeks * priceWeek;
						rateUsed = 'Weekly ($' + priceWeek + '/week)';
					} else if (priceDay > 0 && durationHours >= 24) {
						const days = Math.ceil(durationHours / 24);
						total = days * priceDay;
						rateUsed = 'Daily ($' + priceDay + '/day)';
					} else if (priceHour > 0) {
						total = durationHours * priceHour;
						rateUsed = 'Hourly ($' + priceHour + '/hour)';
					} else if (priceDay > 0) {
						total = priceDay;
						rateUsed = 'Daily ($' + priceDay + '/day)';
					}

					calculatedTotal = Math.round(total * 100) / 100;

					const calcEl = widget.querySelector('.bbc-price-calculation');
					if (calcEl) {
						calcEl.style.display = 'block';
						calcEl.querySelector('.bbc-duration').textContent = formatDuration(durationHours);
						calcEl.querySelector('.bbc-rate-used').textContent = rateUsed || 'N/A';
						calcEl.querySelector('.bbc-total-price').textContent = '$' + calculatedTotal.toFixed(2);
					}
				}

				function formatDuration(hours) {
					if (hours >= 24) {
						const days = Math.floor(hours / 24);
						const remainingHours = Math.round(hours % 24);
						if (remainingHours === 0) {
							return days + ' day' + (days > 1 ? 's' : '');
						}
						return days + ' day' + (days > 1 ? 's' : '') + ' ' + remainingHours + ' hour' + (remainingHours > 1 ? 's' : '');
					}
					return Math.round(hours) + ' hour' + (hours > 1 ? 's' : '');
				}

				function updateSummary() {
					const guests = document.getElementById('<?php echo $widget_id; ?>_guests');
					widget.querySelector('.bbc-summary-dates').textContent = selectedStart.toLocaleDateString() + ' - ' + selectedEnd.toLocaleDateString();
					widget.querySelector('.bbc-summary-guests').textContent = guests ? guests.value : '1';
					widget.querySelector('.bbc-summary-total').textContent = '$' + calculatedTotal.toFixed(2);
					widget.querySelector('.bbc-booking-reference').textContent = bookingReference;
				}

				// Complete booking
				widget.querySelector('.bbc-btn-complete-booking').addEventListener('click', function () {
					const guests = document.getElementById('<?php echo $widget_id; ?>_guests');
					const name = document.getElementById('<?php echo $widget_id; ?>_name')?.value || '';
					const email = document.getElementById('<?php echo $widget_id; ?>_email')?.value || '';
					const phone = document.getElementById('<?php echo $widget_id; ?>_phone')?.value || '';
					const notes = document.getElementById('<?php echo $widget_id; ?>_notes')?.value || '';

					const formData = new FormData();
					formData.append('action', 'bbc_create_booking');
					formData.append('nonce', '<?php echo wp_create_nonce('bbc_booking_nonce'); ?>');
					formData.append('boat_id', boatId);
					formData.append('start_date', selectedStart.toISOString());
					formData.append('end_date', selectedEnd.toISOString());
					formData.append('guest_name', name);
					formData.append('guest_email', email);
					formData.append('guest_phone', phone);
					formData.append('notes', notes);
					formData.append('total_price', calculatedTotal);
					formData.append('guests', guests ? guests.value : 1);
					formData.append('payment_method', paymentGateway);

					// Show loading
					this.textContent = '<?php _e('Processing...', 'boat-booking-core'); ?>';
					this.disabled = true;

					fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
						method: 'POST',
						body: formData
					})
						.then(response => response.json())
						.then(data => {
							if (data.success) {
								widget.querySelectorAll('.bbc-booking-step-content').forEach(el => el.style.display = 'none');
								widget.querySelector('.bbc-booking-steps').style.display = 'none';
								widget.querySelector('.bbc-booking-success').style.display = 'block';
								widget.querySelector('.bbc-success-message').textContent = data.data.message || '<?php _e('Your booking has been received and is pending confirmation.', 'boat-booking-core'); ?>';
								widget.querySelector('.bbc-final-reference').textContent = data.data.booking_id || bookingReference;

								if (thankYouPage && data.data.redirect) {
									setTimeout(() => {
										window.location.href = data.data.redirect;
									}, 3000);
								}
							} else {
								alert(data.data.message || '<?php _e('An error occurred. Please try again.', 'boat-booking-core'); ?>');
								this.textContent = '<?php _e('Complete Booking', 'boat-booking-core'); ?>';
								this.disabled = false;
							}
						})
						.catch(error => {
							console.error('Error:', error);
							alert('<?php _e('An error occurred. Please try again.', 'boat-booking-core'); ?>');
							this.textContent = '<?php _e('Complete Booking', 'boat-booking-core'); ?>';
							this.disabled = false;
						});
				});
			});
		</script>
		<?php
	}
}
