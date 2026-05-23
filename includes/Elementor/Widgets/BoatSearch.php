<?php

namespace BoatBookingCore\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

/**
 * Boat Search Widget
 */
class BoatSearch extends Widget_Base
{

	public function get_name()
	{
		return 'boat-search';
	}

	public function get_title()
	{
		return __('Boat Search', 'boat-booking-core');
	}

	public function get_icon()
	{
		return 'eicon-search';
	}

	public function get_categories()
	{
		return ['boat-booking'];
	}

	/**
	 * Register style dependencies
	 * FAULT TOLERANCE: Ensure styles always load when widget is used
	 */
	public function get_style_depends()
	{
		return ['boat-booking-public'];
	}

	protected function register_controls()
	{
		$this->start_controls_section(
			'section_content',
			[
				'label' => __('Content', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'results_page',
			[
				'label' => __('Search Results Page', 'boat-booking-core'),
				'type' => Controls_Manager::SELECT2,
				'options' => $this->get_pages_list(),
				'default' => '',
				'label_block' => true,
				'description' => __('Select the page containing the Boat Listing widget to display search results.', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'show_location',
			[
				'label' => __('Show Location Field', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_type',
			[
				'label' => __('Show Boat Type Field', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_dates',
			[
				'label' => __('Show Date Fields', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_guests',
			[
				'label' => __('Show Guests Field', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'button_text',
			[
				'label' => __('Button Text', 'boat-booking-core'),
				'type' => Controls_Manager::TEXT,
				'default' => __('Search Fleet', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'layout',
			[
				'label' => __('Layout', 'boat-booking-core'),
				'type' => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => [
					'horizontal' => __('Horizontal', 'boat-booking-core'),
					'vertical' => __('Vertical', 'boat-booking-core'),
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => __('Style', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'background_color',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-form-wrap' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_color',
			[
				'label' => __('Button Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_container_style',
			[
				'label' => __('Container', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'container_width',
			[
				'label' => __('Width', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['%', 'px', 'vw'],
				'range' => [
					'%' => [
						'min' => 1,
						'max' => 100,
					],
					'px' => [
						'min' => 1,
						'max' => 1600,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-wrapper-v2' => 'width: {{SIZE}}{{UNIT}}; max-width: none;',
				],
			]
		);

		$this->add_responsive_control(
			'container_alignment',
			[
				'label' => __('Alignment', 'boat-booking-core'),
				'type' => Controls_Manager::CHOOSE,
				'options' => [
					'flex-start' => [
						'title' => __('Left', 'boat-booking-core'),
						'icon' => 'eicon-text-align-left',
					],
					'center' => [
						'title' => __('Center', 'boat-booking-core'),
						'icon' => 'eicon-text-align-center',
					],
					'flex-end' => [
						'title' => __('Right', 'boat-booking-core'),
						'icon' => 'eicon-text-align-right',
					],
				],
				'default' => 'center',
				'selectors' => [
					'{{WRAPPER}} .elementor-widget-container' => 'display: flex; justify-content: {{VALUE}}:',
				],
			]
		);

		$this->add_responsive_control(
			'container_min_height',
			[
				'label' => __('Height (Desktop)', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 40,
						'max' => 150,
					],
				],
				'default' => [
					'size' => 56,
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-form-v2' => 'min-height: {{SIZE}}px;',
				],
			]
		);

		$this->add_responsive_control(
			'mobile_height',
			[
				'label' => __('Height (Mobile)', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 150,
					],
				],
				'default' => [
					'size' => 0,
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-form-v2' => 'height: auto;',
				],
			]
		);

		$this->add_control(
			'form_padding',
			[
				'label'     => __('Form Padding (px)', 'boat-booking-core'),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [ 'px' => [ 'min' => 0, 'max' => 30, 'step' => 1 ] ],
				'default'   => [ 'size' => 0 ],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-form-v2' => 'padding: {{SIZE}}px;',
				],
			]
		);

		$this->add_control(
			'container_background',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-form-v2' => 'background-color: {{VALUE}};',
				],
			]
		);

		// Removed border group control to avoid double borders on container
		$this->add_control(
			'wrapper_border_radius',
			[
				'label' => __('Wrapper Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-wrapper-v2' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'container_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-search-wrapper-v2',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_fields_style',
			[
				'label' => __('Fields & Dividers', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'divider_color',
			[
				'label' => __('Divider Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-divider-v2' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'field_padding',
			[
				'label' => __('Field Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em'],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-group-v2' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_labels_style',
			[
				'label' => __('Labels', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'label_typography',
				'selector' => '{{WRAPPER}} .bbc-search-group-v2 label',
			]
		);

		$this->add_control(
			'label_color',
			[
				'label' => __('Label Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-group-v2 label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'label_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', 'em'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 20,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-group-v2 label' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_inputs_style',
			[
				'label' => __('Input Fields', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'input_text_color',
			[
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-input-clean-v2, {{WRAPPER}} .bbc-search-select-clean-v2' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'input_typography',
				'selector' => '{{WRAPPER}} .bbc-search-input-clean-v2, {{WRAPPER}} .bbc-search-select-clean-v2',
			]
		);

		$this->add_control(
			'placeholder_color',
			[
				'label' => __('Placeholder Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-input-clean-v2::placeholder' => 'color: {{VALUE}}; opacity: 1;',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			[
				'label' => __('Button', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'button_typography',
				'selector' => '{{WRAPPER}} .bbc-search-submit-btn-v2',
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-submit-btn-v2' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_background_color',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-submit-btn-v2' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_background_color',
			[
				'label' => __('Hover Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-search-submit-btn-v2:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_border_radius_custom',
			[
				'label' => __('Button Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-submit-btn-v2' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label' => __('Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em'],
				'selectors' => [
					'{{WRAPPER}} .bbc-search-submit-btn-v2' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function get_pages_list() {
		$pages = get_posts( array(
			'post_type' => 'page',
			'posts_per_page' => -1,
			'post_status' => 'publish',
		) );
		$options = array( '' => __( 'Default Archive', 'boat-booking-core' ) );
		foreach ( $pages as $page ) {
			$options[ $page->ID ] = $page->post_title;
		}
		return $options;
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();

		$atts = array(
			'show_location' => ($settings['show_location'] ?? 'yes') === 'yes' ? 'yes' : 'no',
			'show_type'     => ($settings['show_type']     ?? 'yes') === 'yes' ? 'yes' : 'no',
			'show_dates'    => ($settings['show_dates']    ?? 'yes') === 'yes' ? 'yes' : 'no',
			'show_guests'   => ($settings['show_guests']   ?? 'yes') === 'yes' ? 'yes' : 'no',
			'layout'        => $settings['layout'] ?? 'horizontal',
			'button_text'   => $settings['button_text'] ?? '',
			'results_page'  => $settings['results_page'] ?? '',
		);

		$search_handler = new \BoatBookingCore\Frontend\SearchHandler();
		echo $search_handler->render_search_form($atts);
	}
}
