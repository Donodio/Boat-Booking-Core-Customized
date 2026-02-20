<?php

namespace BoatBookingCore\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

/**
 * Booking Button Widget
 */
class BookingButton extends Widget_Base {

	public function get_name() {
		return 'booking-button';
	}

	public function get_title() {
		return __( 'Booking Button', 'boat-booking-core' );
	}

	public function get_icon() {
		return 'eicon-button';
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
				'description' => __( 'Leave empty to use current boat', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'button_text',
			[
				'label' => __( 'Button Text', 'boat-booking-core' ),
				'type' => Controls_Manager::TEXT,
				'default' => __( 'Book Now', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'button_link',
			[
				'label' => __( 'Custom Link', 'boat-booking-core' ),
				'type' => Controls_Manager::URL,
				'placeholder' => __( 'https://your-link.com', 'boat-booking-core' ),
				'description' => __( 'Leave empty to link to boat page', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'show_price',
			[
				'label' => __( 'Show Price', 'boat-booking-core' ),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __( 'Yes', 'boat-booking-core' ),
				'label_off' => __( 'No', 'boat-booking-core' ),
				'return_value' => 'yes',
				'default' => 'no',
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
			'button_align',
			[
				'label' => __( 'Alignment', 'boat-booking-core' ),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'left' => [
						'title' => __( 'Left', 'boat-booking-core' ),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => __( 'Center', 'boat-booking-core' ),
						'icon' => 'eicon-text-align-center',
					],
					'right' => [
						'title' => __( 'Right', 'boat-booking-core' ),
						'icon' => 'eicon-text-align-right',
					],
				],
				'default' => 'left',
				'toggle' => true,
			]
		);

		$this->add_control(
			'button_color',
			[
				'label' => __( 'Background Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'text_color',
			[
				'label' => __( 'Text Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_width',
			[
				'label' => __( 'Width', 'boat-booking-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range' => [
					'px' => [
						'min' => 50,
						'max' => 500,
					],
					'%' => [
						'min' => 10,
						'max' => 100,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'width: {{SIZE}}{{UNIT}};',
				],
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
					'{{WRAPPER}} .bbc-booking-button-wrap' => 'background-color: {{VALUE}};',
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
					'{{WRAPPER}} .bbc-booking-button-wrap' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'container_border',
				'selector' => '{{WRAPPER}} .bbc-booking-button-wrap',
			]
		);

		$this->add_responsive_control(
			'container_border_radius',
			[
				'label' => __( 'Border Radius', 'boat-booking-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-button-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'container_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-booking-button-wrap',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			[
				'label' => __( 'Button', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .bbc-booking-btn',
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label' => __( 'Text Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_background_color',
			[
				'label' => __( 'Background Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'button_border',
				'selector' => '{{WRAPPER}} .bbc-booking-btn',
			]
		);

		$this->add_responsive_control(
			'button_border_radius',
			[
				'label' => __( 'Border Radius', 'boat-booking-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', '%' ],
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label' => __( 'Padding', 'boat-booking-core' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'button_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-booking-btn',
			]
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab(
			'button_tab_normal',
			[
				'label' => __( 'Normal', 'boat-booking-core' ),
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_tab_hover',
			[
				'label' => __( 'Hover', 'boat-booking-core' ),
			]
		);

		$this->add_control(
			'button_hover_text_color',
			[
				'label' => __( 'Hover Text Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_background_color',
			[
				'label' => __( 'Hover Background Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label' => __( 'Hover Border Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_transform',
			[
				'label' => __( 'Hover Lift', 'boat-booking-core' ),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'none' => __( 'None', 'boat-booking-core' ),
					'translateY(-2px)' => __( 'Lift 2px', 'boat-booking-core' ),
					'translateY(-4px)' => __( 'Lift 4px', 'boat-booking-core' ),
					'translateY(-6px)' => __( 'Lift 6px', 'boat-booking-core' ),
				],
				'default' => 'translateY(-2px)',
				'selectors' => [
					'{{WRAPPER}} .bbc-booking-btn:hover' => 'transform: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();

		$this->start_controls_section(
			'section_price_style',
			[
				'label' => __( 'Price Display', 'boat-booking-core' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'price_typography',
				'selector' => '{{WRAPPER}} .bbc-button-price',
			]
		);

		$this->add_control(
			'price_text_color',
			[
				'label' => __( 'Price Color', 'boat-booking-core' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-button-price' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'price_margin_top',
			[
				'label' => __( 'Price Margin Top', 'boat-booking-core' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-button-price' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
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
		
		if ( ! empty( $settings['button_link']['url'] ) ) {
			$link = $settings['button_link']['url'];
		} else {
			$link = get_permalink( $boat_id );
		}
		
		$target = ! empty( $settings['button_link']['is_external'] ) ? ' target="_blank"' : '';
		$nofollow = ! empty( $settings['button_link']['nofollow'] ) ? ' rel="nofollow"' : '';
		
		$align = $settings['button_align'];
		?>
		<div class="bbc-booking-button-wrap" style="text-align: <?php echo esc_attr( $align ); ?>;">
			<a href="<?php echo esc_url( $link ); ?>" class="bbc-booking-btn bbc-btn bbc-btn-primary"<?php echo $target . $nofollow; ?>>
				<?php echo esc_html( $settings['button_text'] ); ?>
			</a>
			
			<?php if ( $settings['show_price'] === 'yes' && get_post_type( $boat_id ) === 'boat' ) : ?>
				<?php $price_day = get_post_meta( $boat_id, '_bbc_price_day', true ); ?>
				<?php if ( $price_day ) : ?>
					<div class="bbc-button-price" style="margin-top: 10px; font-size: 14px; color: #666;">
						<?php _e( 'From', 'boat-booking-core' ); ?> $<?php echo number_format( $price_day, 2 ); ?> / <?php _e( 'day', 'boat-booking-core' ); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
