<?php

namespace BoatBookingCore\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class BoatListing extends \Elementor\Widget_Base
{

	public function get_name()
	{
		return 'bbc_boat_listing';
	}

	public function get_title()
	{
		return __('Boat Listing', 'boat-booking-core');
	}

	public function get_icon()
	{
		return 'eicon-gallery-grid';
	}

	public function get_categories()
	{
		return array('general', 'boat-booking');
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
		// Content Section
		$this->start_controls_section(
			'section_content',
			[
				'label' => __('Content', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'show_sidebar',
			[
				'label' => __('Show Filters Sidebar', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'posts_per_page',
			[
				'label' => __('Number of Boats', 'boat-booking-core'),
				'type' => Controls_Manager::NUMBER,
				'default' => 10,
				'min' => 1,
				'max' => 50,
			]
		);

		$this->add_control(
			'orderby',
			[
				'label' => __('Order By', 'boat-booking-core'),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'date' => __('Date', 'boat-booking-core'),
					'title' => __('Title', 'boat-booking-core'),
					'price' => __('Price', 'boat-booking-core'),
					'rand' => __('Random', 'boat-booking-core'),
				],
				'default' => 'date',
			]
		);

		$this->add_control(
			'order',
			[
				'label' => __('Order', 'boat-booking-core'),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'ASC' => __('Ascending', 'boat-booking-core'),
					'DESC' => __('Descending', 'boat-booking-core'),
				],
				'default' => 'DESC',
			]
		);

		$this->add_control(
			'show_star_rating',
			[
				'label' => __('Show Star Rating', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			]
		);

		$this->add_control(
			'show_condition_badge',
			[
				'label' => __('Show Condition Badge', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			]
		);

		$this->add_control(
			'show_details_button',
			[
				'label' => __('Show Details Button', 'boat-booking-core'),
				'description' => __('Adds a secondary "Details" button alongside the primary action button.', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			]
		);

		$this->add_control(
			'details_button_text',
			[
				'label' => __('Details Button Text', 'boat-booking-core'),
				'type' => Controls_Manager::TEXT,
				'default' => __('Details', 'boat-booking-core'),
				'condition' => ['show_details_button' => 'yes'],
			]
		);

		$this->add_control(
			'primary_button_text',
			[
				'label' => __('Primary Button Text', 'boat-booking-core'),
				'type' => Controls_Manager::TEXT,
				'default' => __('Quick Book', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'show_image_overlay',
			[
				'label' => __('Image Gradient Overlay', 'boat-booking-core'),
				'description' => __('Adds a gradient overlay at the bottom of the card image for rating display.', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			]
		);

		$this->add_control(
			'show_guest_count',
			[
				'label' => __('Show Guest Count', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			]
		);

		$this->end_controls_section();

		// Grid Layout Style
		$this->start_controls_section(
			'grid_layout_style',
			[
				'label' => __('Grid Layout', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'grid_columns',
			[
				'label'          => __('Columns', 'boat-booking-core'),
				'type'           => Controls_Manager::SELECT,
				'options'        => [
					'1' => __('1 Column', 'boat-booking-core'),
					'2' => __('2 Columns', 'boat-booking-core'),
					'3' => __('3 Columns', 'boat-booking-core'),
					'4' => __('4 Columns', 'boat-booking-core'),
				],
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'selectors'      => [
					'{{WRAPPER}} .bbc-boats-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				],
			]
		);

		$this->add_control(
			'grid_gap',
			[
				'label'     => __('Gap Between Cards (px)', 'boat-booking-core'),
				'type'      => Controls_Manager::SLIDER,
				'range'     => [
					'px' => [
						'min'  => 10,
						'max'  => 50,
						'step' => 5,
					],
				],
				'default'   => ['size' => 24],
				'selectors' => [
					'{{WRAPPER}} .bbc-boats-grid' => 'gap: {{SIZE}}px;',
				],
			]
		);

		$this->end_controls_section();

		// Sidebar Style Section
		$this->start_controls_section(
			'section_sidebar_style',
			[
				'label' => __('Sidebar', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'sidebar_background_color',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-archive-sidebar' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'sidebar_padding',
			[
				'label' => __('Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-archive-sidebar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// Filters Widget Style
		$this->start_controls_section(
			'section_filters_style',
			[
				'label' => __('Filters Widget', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'filters_bg_color',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-filters-widget' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'filters_padding',
			[
				'label' => __('Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-filters-widget' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'filters_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', '%'],
				'range' => [
					'px' => ['min' => 0, 'max' => 30],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-filters-widget' => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'filter_label_color',
			[
				'label' => __('Label Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-filter-label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();

		// Card Container Style
		$this->start_controls_section(
			'card_container_style',
			[
				'label' => __('Card Container', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'card_background',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-card' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'card_border',
				'label' => __('Border', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card',
			]
		);

		$this->add_control(
			'card_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 12],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-card' => 'border-radius: {{SIZE}}px;',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'card_box_shadow',
				'label' => __('Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'card_hover_box_shadow',
				'label' => __('Hover Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card:hover',
			]
		);

		$this->add_responsive_control(
			'card_content_padding',
			[
				'label' => __('Content Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// Card Image Style
		$this->start_controls_section(
			'card_image_style',
			[
				'label' => __('Card Image', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'image_height',
			[
				'label' => __('Height (px)', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 100,
						'max' => 400,
						'step' => 10,
					],
				],
				'default' => ['size' => 200],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-image-wrap' => 'height: {{SIZE}}px;',
				],
			]
		);

		$this->add_control(
			'image_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 20,
					],
				],
				'default' => ['size' => 12],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-image-wrap' => 'border-radius: {{SIZE}}px;',
				],
			]
		);

		$this->end_controls_section();

		// Boat Name Style
		$this->start_controls_section(
			'boat_name_style',
			[
				'label' => __('Boat Name', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'name_text_color',
			[
				'label' => __('Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#111111',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-name' => 'color: {{VALUE}} !important;',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'name_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-name',
			]
		);

		$this->add_responsive_control(
			'name_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 2],
				'selectors' => [
					'{{WRAPPER}} .bbc-name-price-row' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();

		// Location Style
		$this->start_controls_section(
			'card_location_style',
			[
				'label' => __('Location', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'location_color',
			[
				'label' => __('Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#888888',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-location' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'location_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-location',
			]
		);

		$this->add_responsive_control(
			'location_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 10],
				'selectors' => [
					'{{WRAPPER}} .bbc-location-row' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();

		// Price Style
		$this->start_controls_section(
			'card_price_style',
			[
				'label' => __('Price', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'price_amount_color',
			[
				'label' => __('Amount Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => [
					'{{WRAPPER}} .bbc-price-amount' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'price_amount_typography',
				'label' => __('Amount Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-price-amount',
			]
		);

		$this->add_control(
			'price_unit_color',
			[
				'label' => __('Unit Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#888888',
				'selectors' => [
					'{{WRAPPER}} .bbc-price-unit' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'price_unit_typography',
				'label' => __('Unit Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-price-unit',
			]
		);

		$this->add_responsive_control(
			'price_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 10],
				'selectors' => [
					'{{WRAPPER}} .bbc-price-block' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();

		// (Quick Specs Style section is below, after Excerpt Style)


		// Card Hover Style
		$this->start_controls_section(
			'card_hover_style',
			[
				'label' => __('Card Hover', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'hover_border_color',
			[
				'label' => __('Border Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-card:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'hover_box_shadow',
				'label' => __('Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card:hover',
			]
		);

		$this->add_control(
			'hover_lift',
			[
				'label' => __('Lift Amount (px)', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 15,
					],
				],
				'default' => ['size' => 4],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-card:hover' => 'transform: translateY(-{{SIZE}}px);',
				],
			]
		);

		$this->end_controls_section();

		// Boat Type Badge Style
		$this->start_controls_section(
			'badge_style_section',
			[
				'label' => __('Boat Type Badge', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'badge_background',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => 'rgba(26, 115, 232, 0.9)',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-type' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'badge_text_color',
			[
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-type' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'badge_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-type',
			]
		);

		$this->add_control(
			'badge_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 25,
					],
				],
				'default' => ['size' => 18],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-type' => 'border-radius: {{SIZE}}px;',
				],
			]
		);

		$this->end_controls_section();

		// Excerpt Style
		$this->start_controls_section(
			'excerpt_style_section',
			[
				'label' => __('Excerpt', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'excerpt_color',
			[
				'label' => __('Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#666666',
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-excerpt' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'excerpt_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-excerpt',
			]
		);

		$this->add_responsive_control(
			'excerpt_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 10],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-excerpt' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();

		// Quick Specs Style
		$this->start_controls_section(
			'quick_specs_style',
			[
				'label' => __('Quick Specs', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'specs_icon_color',
			[
				'label' => __('Icon Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => [
					'{{WRAPPER}} .bbc-spec-item svg' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'specs_icon_size',
			[
				'label' => __('Icon Size (px)', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 12,
						'max' => 32,
					],
				],
				'default' => ['size' => 18],
				'selectors' => [
					'{{WRAPPER}} .bbc-spec-item svg' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
				],
			]
		);

		$this->add_control(
			'specs_text_color',
			[
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#555555',
				'selectors' => [
					'{{WRAPPER}} .bbc-spec-item span' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'specs_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-spec-item span',
			]
		);

		$this->add_responsive_control(
			'specs_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 10],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'specs_item_gap',
			[
				'label' => __('Space Between Items', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'default' => ['size' => 10],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		// Book Now Button Style
		$this->start_controls_section(
			'book_button_style_section',
			[
				'label' => __('Book Now Button', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'book_button_background',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => [
					'{{WRAPPER}} .bbc-book-btn' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'book_button_text_color',
			[
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => [
					'{{WRAPPER}} .bbc-book-btn' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'book_button_hover_background',
			[
				'label' => __('Hover Background', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'default' => '#1557b0',
				'selectors' => [
					'{{WRAPPER}} .bbc-book-btn:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'book_button_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-book-btn',
			]
		);

		$this->add_control(
			'book_button_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 20,
					],
				],
				'default' => ['size' => 8],
				'selectors' => [
					'{{WRAPPER}} .bbc-book-btn' => 'border-radius: {{SIZE}}px;',
				],
			]
		);

		$this->add_control(
			'book_button_padding',
			[
				'label' => __('Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em'],
				'selectors' => [
					'{{WRAPPER}} .bbc-book-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'book_button_margin_top',
			[
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'default' => ['size' => 5],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-footer' => 'margin-top: {{SIZE}}{{UNIT}} !important;',
				],
			]
		);

		$this->end_controls_section();

		// Container Layout Section
		$this->start_controls_section(
			'container_layout_section',
			array(
				'label' => __('Container Layout', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'container_max_width',
			array(
				'label' => __('Max Width', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => array('px', '%', 'vw'),
				'range' => array(
					'px' => array(
						'min' => 600,
						'max' => 1600,
					),
					'%' => array(
						'min' => 50,
						'max' => 100,
					),
				),
				'default' => array('size' => 1400, 'unit' => 'px'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-listing-widget' => 'max-width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'container_center',
			array(
				'label' => __('Center Container', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-listing-widget' => 'margin: 0 auto;',
				),
			)
		);

		$this->add_responsive_control(
			'container_padding',
			array(
				'label' => __('Container Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em', '%'),
				'default' => array(
					'top' => 0,
					'right' => 20,
					'bottom' => 0,
					'left' => 20,
					'unit' => 'px',
				),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-listing-widget' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();
		$show_sidebar = $settings['show_sidebar'] === 'yes';
		$archive_link = get_post_type_archive_link('boat');


		// Get filter values from URL
		$filter_boat_type = isset($_GET['boat_type']) ? sanitize_text_field(wp_unslash($_GET['boat_type'])) : '';
		$filter_location = isset($_GET['location']) ? sanitize_text_field(wp_unslash($_GET['location'])) : '';
		$filter_price_min = isset($_GET['price_min']) ? floatval($_GET['price_min']) : 0;
		$filter_price_max = isset($_GET['price_max']) ? floatval($_GET['price_max']) : 0;
		$filter_guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;

		// Build Query Args
		$args = array(
			'post_type' => 'boat',
			'posts_per_page' => $settings['posts_per_page'] ? intval($settings['posts_per_page']) : 10,
			'post_status' => 'publish',
		);

		// Apply filters from URL
		$meta_query = array();

		if ($filter_boat_type) {
			$meta_query[] = array(
				'key' => '_bbc_boat_type',
				'value' => $filter_boat_type,
				'compare' => '=',
			);
		}

		if ($filter_location) {
			$meta_query[] = array(
				'key' => '_bbc_location',
				'value' => $filter_location,
				'compare' => 'LIKE',
			);
		}

		if ($filter_price_min || $filter_price_max) {
			$price_query = array('relation' => 'OR');
			if ($filter_price_min && $filter_price_max) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => array($filter_price_min, $filter_price_max),
					'type' => 'NUMERIC',
					'compare' => 'BETWEEN',
				);
			} elseif ($filter_price_min) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $filter_price_min,
					'type' => 'NUMERIC',
					'compare' => '>=',
				);
			} elseif ($filter_price_max) {
				$price_query[] = array(
					'key' => '_bbc_price_day',
					'value' => $filter_price_max,
					'type' => 'NUMERIC',
					'compare' => '<=',
				);
			}
			$meta_query[] = $price_query;
		}

		if ($filter_guests) {
			$meta_query[] = array(
				'key' => '_bbc_max_guests',
				'value' => $filter_guests,
				'type' => 'NUMERIC',
				'compare' => '>=',
			);
		}

		if (!empty($meta_query)) {
			if (count($meta_query) > 1) {
				$meta_query['relation'] = 'AND';
			}
			$args['meta_query'] = $meta_query;
		}

		// Ordering
		$orderby = $settings['orderby'];
		$order = $settings['order'];

		switch ($orderby) {
			case 'price':
				$args['meta_key'] = '_bbc_price_day';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = $order;
				break;
			case 'title':
				$args['orderby'] = 'title';
				$args['order'] = $order;
				break;
			default:
				$args['orderby'] = $orderby;
				$args['order'] = $order;
				break;
		}

		$query = new \WP_Query($args);

		// Start Output
		echo '<div class="bbc-boat-listing-widget">';

		if ($show_sidebar) {
			echo '<div class="bbc-archive-layout">';
			echo '<aside class="bbc-archive-sidebar">';
			echo '<div class="bbc-filters-widget">';
			echo '<h3 class="bbc-filters-title">' . __('Filter Boats', 'boat-booking-core') . '</h3>';

			// Get all boat types from database
			$all_boats = get_posts(array('post_type' => 'boat', 'posts_per_page' => -1, 'fields' => 'ids'));
			$db_boat_types = array();
			foreach ($all_boats as $p) {
				$t = get_post_meta($p, '_bbc_boat_type', true);
				if ($t) {
					$db_boat_types[$t] = $t;
				}
			}

			$boat_type_labels = array(
				'yacht' => __('Yacht', 'boat-booking-core'),
				'sailboat' => __('Sailboat', 'boat-booking-core'),
				'catamaran' => __('Catamaran', 'boat-booking-core'),
				'motorboat' => __('Motorboat', 'boat-booking-core'),
				'fishing' => __('Fishing Boat', 'boat-booking-core'),
				'rib' => __('RIB / Inflatable', 'boat-booking-core'),
				'jet_ski' => __('Jet Ski', 'boat-booking-core'),
				'houseboat' => __('Houseboat', 'boat-booking-core'),
				'gulet' => __('Gulet', 'boat-booking-core'),
				'mega_yacht' => __('Mega Yacht', 'boat-booking-core'),
			);
			?>
			<form method="get" action="<?php echo esc_url($archive_link); ?>" class="bbc-filters-form">
				<!-- Boat Type Filter -->
				<div class="bbc-filter-group">
					<label class="bbc-filter-label"><?php _e('Boat Type', 'boat-booking-core'); ?></label>
					<select name="boat_type" class="bbc-filter-select">
						<option value=""><?php _e('All Types', 'boat-booking-core'); ?></option>
						<?php foreach ($db_boat_types as $type_slug): ?>
							<?php if (isset($boat_type_labels[$type_slug])): ?>
								<option value="<?php echo esc_attr($type_slug); ?>" <?php selected($filter_boat_type, $type_slug); ?>>
									<?php echo esc_html($boat_type_labels[$type_slug]); ?>
								</option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</div>

				<!-- Location -->
				<div class="bbc-filter-group">
					<label class="bbc-filter-label"><?php _e('Location', 'boat-booking-core'); ?></label>
					<select name="location" class="bbc-filter-select">
						<option value=""><?php _e('All Locations', 'boat-booking-core'); ?></option>
						<?php
						$locs = array();
						foreach ($all_boats as $p) {
							$l = get_post_meta($p, '_bbc_location', true);
							if ($l) {
								$locs[$l] = $l;
							}
						}
						ksort($locs);
						foreach ($locs as $l) {
							echo '<option value="' . esc_attr($l) . '" ' . selected($filter_location, $l, false) . '>' . esc_html($l) . '</option>';
						}
						?>
					</select>
				</div>

				<!-- Price -->
				<div class="bbc-filter-group">
					<label class="bbc-filter-label"><?php _e('Price Range (Daily)', 'boat-booking-core'); ?></label>
					<div class="bbc-price-inputs">
						<input type="number" name="price_min" placeholder="<?php _e('Min', 'boat-booking-core'); ?>"
							value="<?php echo $filter_price_min ? esc_attr($filter_price_min) : ''; ?>" class="bbc-filter-input">
						<span>-</span>
						<input type="number" name="price_max" placeholder="<?php _e('Max', 'boat-booking-core'); ?>"
							value="<?php echo $filter_price_max ? esc_attr($filter_price_max) : ''; ?>" class="bbc-filter-input">
					</div>
				</div>

				<!-- Guests -->
				<div class="bbc-filter-group">
					<label class="bbc-filter-label"><?php _e('Min Guests', 'boat-booking-core'); ?></label>
					<select name="guests" class="bbc-filter-select">
						<option value=""><?php _e('Any', 'boat-booking-core'); ?></option>
						<?php for ($i = 1; $i <= 20; $i++): ?>
							<option value="<?php echo $i; ?>" <?php selected($filter_guests, $i); ?>><?php echo $i; ?>+</option>
						<?php endfor; ?>
					</select>
				</div>

				<button type="submit"
					class="bbc-btn bbc-btn-primary bbc-btn-block"><?php _e('Apply Filters', 'boat-booking-core'); ?></button>
				<a href="<?php echo esc_url($archive_link); ?>"
					class="bbc-btn bbc-btn-outline bbc-btn-block"><?php _e('Clear Filters', 'boat-booking-core'); ?></a>
			</form>
			<?php
			echo '</div>';
			echo '</aside>';

			echo '<div class="bbc-listing-main">';
			echo '<div class="bbc-boats-grid">';
		} else {
			echo '<div class="bbc-boats-grid">';
		}

		// Render Grid
		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();
				$boat_id = get_the_ID();

				// Meta (Consolidated Retrieval for better performance)
				$boat_meta = get_post_custom($boat_id);
				$get_m = function ($key) use ($boat_meta) {
					return isset($boat_meta['_bbc_' . $key][0]) ? maybe_unserialize($boat_meta['_bbc_' . $key][0]) : '';
				};

				$price_day = $get_m('price_day');
				$price_hour = $get_m('price_hour');
				$boat_type = $get_m('boat_type');
				$year_built = $get_m('year_built');
				$builder = $get_m('builder');
				$model = $get_m('model');
				$location = $get_m('location');
				$length = $get_m('length');
				$length_unit = $get_m('length_unit') ?: 'ft';
				$max_guests = $get_m('max_guests');
				$cabins = $get_m('cabins');

				// Dynamic Title: Year + Builder + Model
				$dynamic_title = array_filter([$year_built, $builder, $model]);
				$dynamic_title_str = !empty($dynamic_title) ? implode(' ', $dynamic_title) : get_the_title();

				// Dynamic Lowest Price (CACHED Details)
				$price_details = function_exists('bbc_get_lowest_price_details') ? bbc_get_lowest_price_details($boat_id) : ['price' => 0, 'duration' => '', 'unit' => '', 'type' => ''];
				$lowest_price = $price_details['price'];
				$duration_label = $price_details['duration'];
				if ($lowest_price == 0) {
					$lowest_price = $price_day ?: $price_hour;
					$duration_label = $price_day ? __('day', 'boat-booking-core') : __('hour', 'boat-booking-core');
				}

				$boat_types = array(
					'yacht' => __('Yacht', 'boat-booking-core'),
					'sailboat' => __('Sailboat', 'boat-booking-core'),
					'catamaran' => __('Catamaran', 'boat-booking-core'),
					'motorboat' => __('Motorboat', 'boat-booking-core'),
					'fishing' => __('Fishing Boat', 'boat-booking-core'),
					'rib' => __('RIB / Inflatable', 'boat-booking-core'),
					'jet_ski' => __('Jet Ski', 'boat-booking-core'),
					'houseboat' => __('Houseboat', 'boat-booking-core'),
					'gulet' => __('Gulet', 'boat-booking-core'),
					'mega_yacht' => __('Mega Yacht', 'boat-booking-core'),
				);
				$boat_type_label = isset($boat_types[$boat_type]) ? $boat_types[$boat_type] : '';

				// Image
				$main_image = get_the_post_thumbnail_url($boat_id, 'medium_large');

				// Condition badge
				$condition = $get_m('condition');
				$condition_labels = array(
					'new' => __('New Listing', 'boat-booking-core'),
					'like_new' => __('Like New', 'boat-booking-core'),
					'excellent' => __('Excellent', 'boat-booking-core'),
				);
				$condition_label = isset($condition_labels[$condition]) ? $condition_labels[$condition] : '';

				// Star rating from reviews
				$rating = '';
				$review_count = 0;
				if ($settings['show_star_rating'] === 'yes') {
					global $wpdb;
					$reviews_table = $wpdb->prefix . 'bbc_reviews';
					if ($wpdb->get_var("SHOW TABLES LIKE '{$reviews_table}'") === $reviews_table) {
						$rat = $wpdb->get_row($wpdb->prepare(
							"SELECT ROUND(AVG(rating),1) as avg_r, COUNT(*) as cnt FROM {$reviews_table} WHERE boat_id = %d AND status = 'approved'", $boat_id
						));
						if ($rat && $rat->cnt > 0) {
							$rating = $rat->avg_r;
							$review_count = $rat->cnt;
						}
					}
				}

				$show_details = $settings['show_details_button'] === 'yes';
				$primary_text = $settings['primary_button_text'] ?: __('Quick Book', 'boat-booking-core');
				$details_text = $settings['details_button_text'] ?: __('Details', 'boat-booking-core');

				?>
				<article class="bbc-boat-card">
					<a href="<?php the_permalink(); ?>" class="bbc-boat-card-link">
						<div class="bbc-boat-image-wrap">
							<?php if ($main_image): ?>
								<img src="<?php echo esc_url($main_image); ?>" class="bbc-boat-image"
									style="width: 100%; height: 100%; object-fit: cover;"
									alt="<?php echo esc_attr(get_the_title()); ?>">
							<?php else: ?>
								<div class="bbc-boat-image bbc-no-image"><span><?php _e('No Image', 'boat-booking-core'); ?></span></div>
							<?php endif; ?>

							<?php if ($settings['show_condition_badge'] === 'yes' && $condition_label): ?>
								<span class="bbc-condition-badge"><?php echo esc_html($condition_label); ?></span>
							<?php elseif ($boat_type_label): ?>
								<span class="bbc-boat-type"><?php echo esc_html($boat_type_label); ?></span>
							<?php endif; ?>

							<?php if ($settings['show_image_overlay'] === 'yes'): ?>
								<div class="bbc-image-gradient">
									<?php if ($rating): ?>
										<div class="bbc-star-rating">
											<svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
											<span class="bbc-rating-value"><?php echo esc_html($rating); ?></span>
											<span class="bbc-rating-count">(<?php echo esc_html($review_count); ?> <?php _e('reviews', 'boat-booking-core'); ?>)</span>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="bbc-boat-content">
							<div class="bbc-name-price-row">
								<h3 class="bbc-boat-name"><?php echo esc_html($dynamic_title_str); ?></h3>
								<div class="bbc-price-block">
									<?php if ($lowest_price): ?>
										<div class="bbc-price-amount">$<?php echo number_format($lowest_price); ?></div>
									<?php endif; ?>
								</div>
							</div>

							<div class="bbc-location-period-row">
								<div class="bbc-boat-location">
									<?php if ($location): ?>
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
											stroke-linejoin="round">
											<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
											<circle cx="12" cy="10" r="3" />
										</svg>
										<?php echo esc_html($location); ?>
									<?php endif; ?>
								</div>
								<div class="bbc-price-period">
									<?php if ($duration_label): ?>
										<span class="bbc-price-slash">/</span>
										<span class="bbc-price-unit"><?php echo esc_html($duration_label); ?></span>
									<?php endif; ?>
								</div>
							</div>

							<?php if ($settings['show_guest_count'] === 'yes' && $max_guests): ?>
								<div class="bbc-meta-icons">
									<div class="bbc-meta-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
											<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
										</svg>
										<span><?php echo esc_html($max_guests); ?> <?php _e('Guests', 'boat-booking-core'); ?></span>
									</div>
									<?php if ($location): ?>
									<div class="bbc-meta-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
											<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" />
										</svg>
										<span><?php echo esc_html($location); ?></span>
									</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php $excerpt = get_the_excerpt(); ?>
							<?php if ($excerpt): ?>
								<div class="bbc-boat-excerpt"><?php echo wp_trim_words($excerpt, 20); ?></div>
							<?php endif; ?>

							<div class="bbc-boat-specs">
								<div class="bbc-spec-item">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
										stroke-linejoin="round">
										<path d="M2 3h20v14H2z" />
										<path d="M2 17l4 4h12l4-4" />
										<path d="M12 3v14" />
									</svg>
									<span><?php echo esc_html($length . ' ' . $length_unit); ?></span>
								</div>
								<div class="bbc-spec-item">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
										stroke-linejoin="round">
										<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
										<circle cx="9" cy="7" r="4" />
									</svg>
									<span><?php echo esc_html($max_guests); ?></span>
								</div>
								<div class="bbc-spec-item">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
										stroke-linejoin="round">
										<path d="M2 4v16" />
										<path d="M2 8h18a2 2 0 0 1 2 2v10" />
										<path d="M2 17h20" />
										<path d="M6 8v9" />
									</svg>
									<span><?php echo esc_html($cabins); ?></span>
								</div>
							</div>

							<div class="bbc-boat-footer<?php echo $show_details ? ' bbc-dual-buttons' : ''; ?>">
								<?php if ($show_details): ?>
									<span class="bbc-details-btn"><?php echo esc_html($details_text); ?></span>
								<?php endif; ?>
								<span class="bbc-book-btn"><?php echo esc_html($primary_text); ?></span>
							</div>
						</div>
					</a>
				</article>
				<?php
			}
			wp_reset_postdata();
		} else {
			echo '<div class="bbc-no-results">' . __('No boats found.', 'boat-booking-core') . '</div>';
		}

		if ($show_sidebar) {
			echo '</div>'; // Close .bbc-boats-grid
			echo '</div>'; // .bbc-listing-main
			echo '</div>'; // .bbc-archive-layout
		} else {
			echo '</div>'; // Close .bbc-boats-grid
		}

		echo '</div>'; // .bbc-boat-listing-widget
	}
}
