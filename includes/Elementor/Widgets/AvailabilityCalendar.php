<?php

namespace BoatBookingCore\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

/**
 * Availability Calendar Widget
 */
class AvailabilityCalendar extends Widget_Base {

	public function get_name() {
		return 'availability-calendar';
	}

	public function get_title() {
		return __( 'Availability Calendar', 'boat-booking-core' );
	}

	public function get_icon() {
		return 'eicon-calendar';
	}

	public function get_categories() {
		return [ 'boat-booking' ];
	}

	/**
	 * Register style dependencies
	 * FAULT TOLERANCE: Ensure styles always load when widget is used
	 */
	public function get_style_depends() {
		return array( 'boat-booking-public' );
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			[
				'label' => __( 'Content', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'boat_id',
			[
				'label' => __( 'Select Boat', 'boat-booking-core' ),
				'type' => Controls_Manager::SELECT,
				'options' => $this->get_boats_options(),
				'default' => '',
				'description' => __( 'Leave empty to use current boat (on single boat page)', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'title',
			[
				'label' => __( 'Title', 'boat-booking-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => __( 'Availability', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'show_legend',
			[
				'label' => __( 'Show Legend', 'boat-booking-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __( 'Yes', 'boat-booking-core' ),
				'label_off' => __( 'No', 'boat-booking-core' ),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => __( 'Style', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'available_color',
			[
				'label' => __( 'Available Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#22c55e',
			]
		);

		$this->add_control(
			'booked_color',
			[
				'label' => __( 'Booked Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#ef4444',
			]
		);

		$this->add_control(
			'blocked_color',
			[
				'label' => __( 'Blocked Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#6b7280',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_container_style',
			[
				'label' => __( 'Container', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'container_background',
			[
				'label' => __( 'Background Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-availability-calendar' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'container_padding',
			[
				'label' => __( 'Padding', 'boat-booking-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .bbc-availability-calendar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'container_border',
				'selector' => '{{WRAPPER}} .bbc-availability-calendar',
			]
		);

		$this->add_responsive_control(
			'container_border_radius',
			[
				'label' => __( 'Border Radius', 'boat-booking-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .bbc-availability-calendar' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'container_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-availability-calendar',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_title_style',
			[
				'label' => __( 'Title', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'selector' => '{{WRAPPER}} .bbc-calendar-title',
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => __( 'Title Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'title_margin_bottom',
			[
				'label' => __( 'Margin Bottom', 'boat-booking-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_legend_style',
			[
				'label' => __( 'Legend', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'legend_typography',
				'selector' => '{{WRAPPER}} .bbc-calendar-legend span',
			]
		);

		$this->add_control(
			'legend_text_color',
			[
				'label' => __( 'Text Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-legend span' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'legend_margin_bottom',
			[
				'label' => __( 'Margin Bottom', 'boat-booking-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-legend' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_calendar_grid_style',
			[
				'label' => __( 'Calendar Grid', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'day_names_typography',
				'selector' => '{{WRAPPER}} .bbc-calendar-grid > div',
			]
		);

		$this->add_control(
			'day_names_color',
			[
				'label' => __( 'Day Names Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-grid > div:first-child, {{WRAPPER}} .bbc-calendar-grid > div:nth-child(2), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(3), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(4), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(5), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(6), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(7)' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'day_names_background',
			[
				'label' => __( 'Day Names Background', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-grid > div:first-child, {{WRAPPER}} .bbc-calendar-grid > div:nth-child(2), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(3), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(4), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(5), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(6), {{WRAPPER}} .bbc-calendar-grid > div:nth-child(7)' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'day_number_color',
			[
				'label' => __( 'Day Number Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-grid > div:not(:first-child):not(:nth-child(2)):not(:nth-child(3)):not(:nth-child(4)):not(:nth-child(5)):not(:nth-child(6)):not(:nth-child(7))' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'day_number_typography',
				'label' => __( 'Day Number Typography', 'boat-booking-core' ),
				'selector' => '{{WRAPPER}} .bbc-calendar-grid > div:not(:first-child):not(:nth-child(2)):not(:nth-child(3)):not(:nth-child(4)):not(:nth-child(5)):not(:nth-child(6)):not(:nth-child(7))',
			]
		);

		$this->add_responsive_control(
			'day_border_radius',
			[
				'label' => __( 'Day Border Radius', 'boat-booking-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 12,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-calendar-grid > div:not(:first-child):not(:nth-child(2)):not(:nth-child(3)):not(:nth-child(4)):not(:nth-child(5)):not(:nth-child(6)):not(:nth-child(7))' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_status_colors_style',
			[
				'label' => __( 'Status Colors', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'available_color',
			[
				'label' => __( 'Available Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#22c55e',
			]
		);

		$this->add_control(
			'booked_color',
			[
				'label' => __( 'Booked Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#ef4444',
			]
		);

		$this->add_control(
			'blocked_color',
			[
				'label' => __( 'Blocked Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'default' => '#6b7280',
			]
		);

		$this->end_controls_section();
	}

	private function get_boats_options() {
		$boats = get_posts( array(
			'post_type' => 'boat',
			'posts_per_page' => -1,
		));

		$options = array( '' => __( 'Current Boat', 'boat-booking-core' ) );
		foreach ( $boats as $boat ) {
			$options[ $boat->ID ] = $boat->post_title;
		}

		return $options;
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		
		$boat_id = ! empty( $settings['boat_id'] ) ? intval( $settings['boat_id'] ) : get_the_ID();
		
		if ( get_post_type( $boat_id ) !== 'boat' ) {
			echo '<p>' . __( 'Please select a boat or use this widget on a boat page.', 'boat-booking-core' ) . '</p>';
			return;
		}

		$colors = array(
			'available' => $settings['available_color'],
			'booked' => $settings['booked_color'],
			'blocked' => $settings['blocked_color'],
		);

		$this->render_calendar( $boat_id, $settings['title'], $settings['show_legend'] === 'yes', $colors );
	}

	private function render_calendar( $boat_id, $title, $show_legend, $colors ) {
		global $wpdb;
		
		$table_bookings = $wpdb->prefix . 'bbc_bookings';
		$table_avail = $wpdb->prefix . 'bbc_availability';
		
		// Get next 90 days of data
		$start = date( 'Y-m-d' );
		$end = date( 'Y-m-d', strtotime( '+90 days' ) );
		
		$bookings = $wpdb->get_results( $wpdb->prepare(
			"SELECT start_date, end_date FROM $table_bookings 
			WHERE boat_id = %d AND status = 'confirmed' 
			AND start_date <= %s AND end_date >= %s",
			$boat_id, $end, $start
		) );
		
		$blocks = $wpdb->get_results( $wpdb->prepare(
			"SELECT start_date, end_date FROM $table_avail 
			WHERE boat_id = %d 
			AND start_date <= %s AND end_date >= %s",
			$boat_id, $end, $start
		) );

		$calendar_data = array();
		$current = strtotime( $start );
		$end_ts = strtotime( $end );
		
		while ( $current <= $end_ts ) {
			$date = date( 'Y-m-d', $current );
			$status = 'available';
			
			// Check bookings
			foreach ( $bookings as $booking ) {
				if ( $date >= date( 'Y-m-d', strtotime( $booking->start_date ) ) && 
				     $date <= date( 'Y-m-d', strtotime( $booking->end_date ) ) ) {
					$status = 'booked';
					break;
				}
			}
			
			// Check blocks
			if ( $status === 'available' ) {
				foreach ( $blocks as $block ) {
					if ( $date >= date( 'Y-m-d', strtotime( $block->start_date ) ) && 
					     $date <= date( 'Y-m-d', strtotime( $block->end_date ) ) ) {
						$status = 'blocked';
						break;
					}
				}
			}
			
			$calendar_data[ $date ] = $status;
			$current = strtotime( '+1 day', $current );
		}
		
		$unique_id = 'bbc-calendar-' . $boat_id . '-' . uniqid();
		?>
		<div class="bbc-availability-calendar" id="<?php echo esc_attr( $unique_id ); ?>">
			<?php if ( $title ) : ?>
				<h3 class="bbc-calendar-title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			
		<?php if ( $show_legend ) : ?>
			<div class="bbc-calendar-legend" style="display: flex; gap: 20px; margin-bottom: 20px;">
				<div style="display: flex; align-items: center; gap: 8px;">
					<div style="width: 20px; height: 20px; background: <?php echo esc_attr( $colors['available'] ); ?>; border-radius: 4px;"></div>
					<span><?php _e( 'Available', 'boat-booking-core' ); ?></span>
				</div>
				<div style="display: flex; align-items: center; gap: 8px;">
					<div style="width: 20px; height: 20px; background: <?php echo esc_attr( $colors['booked'] ); ?>; border-radius: 4px;"></div>
					<span><?php _e( 'Booked', 'boat-booking-core' ); ?></span>
				</div>
				<div style="display: flex; align-items: center; gap: 8px;">
					<div style="width: 20px; height: 20px; background: <?php echo esc_attr( $colors['blocked'] ); ?>; border-radius: 4px;"></div>
					<span><?php _e( 'Blocked', 'boat-booking-core' ); ?></span>
				</div>
			</div>
		<?php endif; ?>
			
			<div class="bbc-calendar-grid" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px;">
				<?php
				$day_names = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
				foreach ( $day_names as $day ) {
					echo '<div style="text-align: center; font-weight: bold; padding: 10px;">' . esc_html( $day ) . '</div>';
				}
				
				$first_day = strtotime( $start );
				$first_day_weekday = date( 'w', $first_day );
				
				// Empty cells for days before start
				for ( $i = 0; $i < $first_day_weekday; $i++ ) {
					echo '<div></div>';
				}
				
				// Calendar days
				foreach ( $calendar_data as $date => $status ) {
					$color = $colors[ $status ];
					$day_num = date( 'j', strtotime( $date ) );
					echo '<div style="aspect-ratio: 1; display: flex; align-items: center; justify-content: center; background: ' . esc_attr( $color ) . '; color: white; border-radius: 4px; font-size: 14px;" title="' . esc_attr( ucfirst( $status ) ) . '">' . esc_html( $day_num ) . '</div>';
				}
				?>
			</div>
		</div>
		<?php
	}
}
