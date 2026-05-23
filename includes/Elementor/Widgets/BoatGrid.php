<?php

namespace BoatBookingCore\Elementor\Widgets;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class BoatGrid extends \Elementor\Widget_Base
{

	public function get_name()
	{
		return 'bbc_boat_grid';
	}

	public function get_title()
	{
		return __('Boat Grid', 'boat-booking-core');
	}

	public function get_icon()
	{
		return 'eicon-gallery-grid';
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
		// Content Section
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __('Content', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'section_title',
			array(
				'label' => __('Section Title', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => __('Available Boats', 'boat-booking-core'),
				'placeholder' => __('Enter section title', 'boat-booking-core'),
			)
		);

		$this->add_control(
			'boats_per_page',
			array(
				'label' => __('Number of Boats', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 50,
				'step' => 1,
				'default' => 6,
			)
		);

		$this->add_responsive_control(
			'grid_columns',
			array(
				'label'          => __('Columns', 'boat-booking-core'),
				'type'           => \Elementor\Controls_Manager::SELECT,
				'options'        => array(
					'1' => __('1 Column', 'boat-booking-core'),
					'2' => __('2 Columns', 'boat-booking-core'),
					'3' => __('3 Columns', 'boat-booking-core'),
					'4' => __('4 Columns', 'boat-booking-core'),
					'5' => __('5 Columns', 'boat-booking-core'),
					'6' => __('6 Columns', 'boat-booking-core'),
				),
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'selectors'      => array(
					'{{WRAPPER}} .bbc-boats-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				),
			)
		);

		$this->add_control(
			'boat_type_filter',
			array(
				'label' => __('Filter by Boat Type', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'' => __('All Types', 'boat-booking-core'),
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
				),
				'default' => '',
			)
		);

		$this->add_control(
			'show_boat_price',
			array(
				'label' => __('Show Price', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'boat-booking-core'),
				'label_off' => __('Hide', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			)
		);

		$this->add_control(
			'show_quick_specs',
			array(
				'label' => __('Show Quick Specs', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'boat-booking-core'),
				'label_off' => __('Hide', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			)
		);

		$this->add_control(
			'show_star_rating',
			array(
				'label' => __('Show Star Rating', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			)
		);

		$this->add_control(
			'show_condition_badge',
			array(
				'label' => __('Show Condition Badge', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			)
		);

		$this->add_control(
			'show_details_button',
			array(
				'label' => __('Show Details Button', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			)
		);

		$this->add_control(
			'details_button_text',
			array(
				'label' => __('Details Button Text', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => __('Details', 'boat-booking-core'),
				'condition' => array('show_details_button' => 'yes'),
			)
		);

		$this->add_control(
			'primary_button_text',
			array(
				'label' => __('Primary Button Text', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => __('Quick Book', 'boat-booking-core'),
			)
		);

		$this->add_control(
			'show_image_overlay',
			array(
				'label' => __('Image Gradient Overlay', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			)
		);

		$this->add_control(
			'show_guest_count',
			array(
				'label' => __('Show Guest Count', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => '',
			)
		);

		$this->add_control(
			'order_by',
			array(
				'label' => __('Order By', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'date' => __('Date (Newest)', 'boat-booking-core'),
					'modified' => __('Modified', 'boat-booking-core'),
					'title' => __('Title (A-Z)', 'boat-booking-core'),
					'rand' => __('Random', 'boat-booking-core'),
					'menu_order' => __('Menu Order', 'boat-booking-core'),
				),
				'default' => 'date',
			)
		);

		$this->add_control(
			'sort_order',
			array(
				'label' => __('Order', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'DESC' => __('Descending', 'boat-booking-core'),
					'ASC' => __('Ascending', 'boat-booking-core'),
				),
				'default' => 'DESC',
			)
		);

		$this->end_controls_section();

		// Section Title Style
		$this->start_controls_section(
			'section_title_style',
			array(
				'label' => __('Section Title', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_text_color',
			array(
				'label' => __('Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#222222',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-grid-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'title_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-grid-title',
			)
		);

		$this->add_responsive_control(
			'title_margin_bottom',
			array(
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default' => array('size' => 20),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-grid-title' => 'margin-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->add_responsive_control(
			'title_alignment',
			array(
				'label' => __('Alignment', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::CHOOSE,
				'options' => array(
					'left' => array(
						'title' => __('Left', 'boat-booking-core'),
						'icon' => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __('Center', 'boat-booking-core'),
						'icon' => 'eicon-text-align-center',
					),
					'right' => array(
						'title' => __('Right', 'boat-booking-core'),
						'icon' => 'eicon-text-align-right',
					),
				),
				'default' => 'left',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-grid-title' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		// Container Layout Section
		$this->start_controls_section(
			'container_layout_section',
			array(
				'label' => __('Container Layout', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'container_max_width',
			array(
				'label' => __('Max Width', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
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
				'type' => \Elementor\Controls_Manager::SWITCHER,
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
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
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

		// Card Container Style
		$this->start_controls_section(
			'card_container_style',
			array(
				'label' => __('Card Container', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-card' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name' => 'card_border',
				'label' => __('Border', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card',
			)
		);

		$this->add_control(
			'card_border_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default' => array('size' => 12),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-card' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name' => 'card_box_shadow',
				'label' => __('Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name' => 'card_hover_box_shadow',
				'label' => __('Hover Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card:hover',
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label' => __('Content Padding', 'boat-booking-core'),
				'description' => __('Padding around the content area (below image)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em', '%'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_full_padding',
			array(
				'label' => __('Full Card Padding', 'boat-booking-core'),
				'description' => __('Padding around the entire card including image area. Use this instead of Content Padding for uniform spacing.', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Card Image Style
		$this->start_controls_section(
			'card_image_style',
			array(
				'label' => __('Card Image', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'image_height',
			array(
				'label' => __('Height (px)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 100,
						'max' => 400,
						'step' => 10,
					),
				),
				'default' => array('size' => 200),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-image-wrap' => 'height: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'image_border_radius',
			array(
				'label' => __('Top Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 12),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-image-wrap' => 'border-top-left-radius: {{SIZE}}px; border-top-right-radius: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Card Boat Name Style
		$this->start_controls_section(
			'boat_name_style',
			array(
				'label' => __('Boat Name', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'name_text_color',
			array(
				'label' => __('Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#111111',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-name' => 'color: {{VALUE}} !important;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'name_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-name',
			)
		);

		$this->add_responsive_control(
			'name_margin_bottom',
			array(
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 4),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-name' => 'margin-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Card Location Style
		$this->start_controls_section(
			'card_location_style',
			array(
				'label' => __('Location', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'location_color',
			array(
				'label' => __('Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#888888',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-location' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'location_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-location',
			)
		);

		$this->add_responsive_control(
			'location_margin_bottom',
			array(
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 10),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-location' => 'margin-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Card Quick Specs Style
		$this->start_controls_section(
			'quick_specs_style',
			array(
				'label' => __('Quick Specs', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'specs_icon_color',
			array(
				'label' => __('Icon Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-spec-item svg' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'specs_icon_size',
			array(
				'label' => __('Icon Size (px)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 12,
						'max' => 32,
					),
				),
				'default' => array('size' => 16),
				'selectors' => array(
					'{{WRAPPER}} .bbc-spec-item svg' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'specs_text_color',
			array(
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#555555',
				'selectors' => array(
					'{{WRAPPER}} .bbc-spec-item span' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'specs_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-spec-item span',
			)
		);

		$this->add_responsive_control(
			'specs_icon_text_gap',
			array(
				'label' => __('Space Between Icon & Text', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 2,
						'max' => 15,
					),
				),
				'default' => array('size' => 6),
				'selectors' => array(
					'{{WRAPPER}} .bbc-spec-item' => 'gap: {{SIZE}}px;',
				),
			)
		);

		$this->add_responsive_control(
			'specs_items_gap',
			array(
				'label' => __('Gap Between Spec Items', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 8,
						'max' => 80,
					),
				),
				'default' => array('size' => 16),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-specs' => 'gap: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Card Price Style
		$this->start_controls_section(
			'card_price_style',
			array(
				'label' => __('Price', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'price_amount_color',
			array(
				'label' => __('Amount Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-amount' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'price_amount_typography',
				'label' => __('Amount Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-price-amount',
			)
		);

		$this->add_control(
			'price_unit_color',
			array(
				'label' => __('Unit Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#888888',
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-unit' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'price_unit_typography',
				'label' => __('Unit Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-price-unit',
			)
		);

		$this->add_responsive_control(
			'price_margin_top',
			array(
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default' => array('size' => 12),
				'selectors' => array(
					'{{WRAPPER}} .bbc-price-block' => 'margin-top: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Card Hover Style
		$this->start_controls_section(
			'card_hover_style',
			array(
				'label' => __('Card Hover', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'hover_border_color',
			array(
				'label' => __('Border Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-card:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name' => 'hover_box_shadow',
				'label' => __('Box Shadow', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-card:hover',
			)
		);

		$this->add_control(
			'hover_lift',
			array(
				'label' => __('Lift Amount (px)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 15,
					),
				),
				'default' => array('size' => 4),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-card:hover' => 'transform: translateY(-{{SIZE}}px);',
				),
			)
		);

		$this->end_controls_section();

		// Boat Type Badge Style
		$this->start_controls_section(
			'badge_style_section',
			array(
				'label' => __('Boat Type Badge', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'badge_background',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => 'rgba(26, 115, 232, 0.9)',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-type' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'badge_text_color',
			array(
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-type' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'badge_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-type',
			)
		);

		$this->add_responsive_control(
			'badge_padding',
			array(
				'label' => __('Padding', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em'),
				'default' => array(
					'top' => 6,
					'right' => 12,
					'bottom' => 6,
					'left' => 12,
					'unit' => 'px',
				),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-type' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'badge_border_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 25,
					),
				),
				'default' => array('size' => 18),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-type' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_responsive_control(
			'badge_margin',
			array(
				'label' => __('Margin', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em'),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-type' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Excerpt Style
		$this->start_controls_section(
			'excerpt_style_section',
			array(
				'label' => __('Excerpt', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'show_excerpt',
			array(
				'label' => __('Show Excerpt', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'label_on' => __('Show', 'boat-booking-core'),
				'label_off' => __('Hide', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			)
		);

		$this->add_control(
			'excerpt_color',
			array(
				'label' => __('Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#666666',
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-excerpt' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'excerpt_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-excerpt',
			)
		);

		$this->add_responsive_control(
			'excerpt_margin_top',
			array(
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 20,
					),
				),
				'default' => array('size' => 12),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-excerpt' => 'margin-top: {{SIZE}}px;',
				),
			)
		);

		$this->add_responsive_control(
			'excerpt_margin_bottom',
			array(
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default' => array('size' => 14),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boat-excerpt' => 'margin-bottom: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// View Details Button Style
		$this->start_controls_section(
			'view_button_style_section',
			array(
				'label' => __('View Details Button', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'view_button_text',
			array(
				'label' => __('Button Text', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'default' => __('View Details', 'boat-booking-core'),
			)
		);

		$this->add_control(
			'view_button_background',
			array(
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1a73e8',
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'view_button_text_color',
			array(
				'label' => __('Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'view_button_hover_background',
			array(
				'label' => __('Hover Background', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#1557b0',
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'view_button_hover_text_color',
			array(
				'label' => __('Hover Text Color', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::COLOR,
				'default' => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name' => 'view_button_typography',
				'label' => __('Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-book-btn',
			)
		);

		$this->add_control(
			'view_button_border_radius',
			array(
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 4,
						'max' => 20,
					),
				),
				'default' => array('size' => 10),
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'view_button_padding',
			array(
				'label' => __('Padding', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array('px', 'em'),
				'default' => array(
					'top' => 14,
					'right' => 20,
					'bottom' => 14,
					'left' => 20,
					'unit' => 'px',
				),
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'view_button_icon_size',
			array(
				'label' => __('Icon Size (px)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 14,
						'max' => 24,
					),
				),
				'default' => array('size' => 18),
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn svg' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
				),
			)
		);


		$this->add_control(
			'view_button_margin_top',
			array(
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 0,
						'max' => 30,
					),
				),
				'default' => array('size' => 0),
				'selectors' => array(
					'{{WRAPPER}} .bbc-book-btn' => 'margin-top: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();

		// Grid Layout Style
		$this->start_controls_section(
			'grid_layout_style',
			array(
				'label' => __('Grid Layout', 'boat-booking-core'),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'grid_gap',
			array(
				'label' => __('Gap Between Cards (px)', 'boat-booking-core'),
				'type' => \Elementor\Controls_Manager::SLIDER,
				'range' => array(
					'px' => array(
						'min' => 10,
						'max' => 50,
						'step' => 5,
					),
				),
				'default' => array('size' => 24),
				'selectors' => array(
					'{{WRAPPER}} .bbc-boats-grid' => 'gap: {{SIZE}}px;',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();

		$boats_per_page = intval($settings['boats_per_page']);

		$args = array(
			'post_type' => 'boat',
			'posts_per_page' => $boats_per_page,
			'post_status' => 'publish',
			'orderby' => $settings['order_by'],
			'order' => $settings['sort_order'],
		);

		if (!empty($settings['boat_type_filter'])) {
			$args['meta_query'] = array(
				array(
					'key' => '_bbc_boat_type',
					'value' => $settings['boat_type_filter'],
					'compare' => '=',
				),
			);
		}

		$query = new \WP_Query($args);

		echo '<div class="bbc-boat-listing-widget">';

		if ($settings['section_title']) {
			echo '<h2 class="bbc-boat-grid-title" style="margin-bottom: 24px;">' . esc_html($settings['section_title']) . '</h2>';
		}

		echo '<div class="bbc-boats-grid">';

		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();
				$boat_id = get_the_ID();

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

				$dynamic_title = array_filter([$year_built, $builder, $model]);
				$dynamic_title_str = !empty($dynamic_title) ? implode(' ', $dynamic_title) : get_the_title();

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

				$main_image = get_the_post_thumbnail_url($boat_id, 'medium_large');

				// Condition badge
				$condition = $get_m('condition');
				$condition_labels = array(
					'new' => __('New Listing', 'boat-booking-core'),
					'like_new' => __('Like New', 'boat-booking-core'),
					'excellent' => __('Excellent', 'boat-booking-core'),
				);
				$condition_label = isset($condition_labels[$condition]) ? $condition_labels[$condition] : '';

				// Star rating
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
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
										<span><?php echo esc_html($max_guests); ?> <?php _e('Guests', 'boat-booking-core'); ?></span>
									</div>
									<?php if ($location): ?>
									<div class="bbc-meta-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
										<span><?php echo esc_html($location); ?></span>
									</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ($settings['show_excerpt'] === 'yes'): ?>
								<?php $excerpt = get_the_excerpt(); ?>
								<?php if ($excerpt): ?>
									<div class="bbc-boat-excerpt"><?php echo wp_trim_words($excerpt, 20); ?></div>
								<?php endif; ?>
							<?php endif; ?>

							<?php if ($settings['show_quick_specs'] === 'yes'): ?>
								<div class="bbc-boat-specs">
									<div class="bbc-spec-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
											<path d="M2 3h20v14H2z" /><path d="M2 17l4 4h12l4-4" /><path d="M12 3v14" />
										</svg>
										<span><?php echo esc_html($length . ' ' . $length_unit); ?></span>
									</div>
									<div class="bbc-spec-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
											<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
										</svg>
										<span><?php echo esc_html($max_guests); ?></span>
									</div>
									<div class="bbc-spec-item">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
											<path d="M2 4v16" /><path d="M2 8h18a2 2 0 0 1 2 2v10" /><path d="M2 17h20" /><path d="M6 8v9" />
										</svg>
										<span><?php echo esc_html($cabins); ?></span>
									</div>
								</div>
							<?php endif; ?>

							<div class="bbc-boat-footer<?php echo $show_details ? ' bbc-dual-buttons' : ''; ?>">
								<?php if ($show_details): ?>
									<span class="bbc-details-btn"><?php echo esc_html($details_text); ?></span>
								<?php endif; ?>
								<span class="bbc-book-btn"><?php echo esc_html($settings['view_button_text'] ?: $primary_text); ?></span>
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

		echo '</div>';
		echo '</div>';
	}

	private function get_display_price($boat_id)
	{
		// Use Dynamic Lowest Price (CACHED)
		$lowest_price = function_exists('bbc_get_lowest_price') ? bbc_get_lowest_price($boat_id) : 0;
		$price_day = get_post_meta($boat_id, '_bbc_price_day', true);

		if ($lowest_price == 0) {
			$lowest_price = $price_day ?: get_post_meta($boat_id, '_bbc_price_hour', true);
		}

		$is_daily = (float) $lowest_price == (float) $price_day;
		$unit = $is_daily ? __('/ Day', 'boat-booking-core') : __('/ Hour', 'boat-booking-core');

		return array(
			'price' => $lowest_price,
			'unit' => $unit,
			'is_daily' => $is_daily
		);
	}
}
