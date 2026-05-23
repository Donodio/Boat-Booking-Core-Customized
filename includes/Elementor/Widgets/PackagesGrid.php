<?php

namespace BoatBookingCore\Elementor\Widgets;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Packages Grid Elementor Widget
 *
 * Renders a grid of bbc_package posts using the packages-grid.php template.
 * Widget settings are passed to the template via $widget_settings so the
 * template can conditionally show/hide sections and apply Elementor style values.
 */
class PackagesGrid extends \Elementor\Widget_Base {

	public function get_name() {
		return 'bbc_packages_grid';
	}

	public function get_title() {
		return __( 'Packages Grid', 'boat-booking-core' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'boat-booking' );
	}

	public function get_style_depends() {
		return array( 'boat-booking-public' );
	}

	// -------------------------------------------------------------------------
	// Controls
	// -------------------------------------------------------------------------

	protected function register_controls() {

		// ---- Content: Query ----
		$this->start_controls_section( 'section_query', array(
			'label' => __( 'Packages', 'boat-booking-core' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'packages_per_page', array(
			'label'   => __( 'Packages to Show', 'boat-booking-core' ),
			'type'    => \Elementor\Controls_Manager::NUMBER,
			'default' => -1,
			'min'     => -1,
			'max'     => 100,
			'step'    => 1,
		) );

		$this->add_responsive_control( 'grid_columns', array(
			'label'          => __( 'Columns', 'boat-booking-core' ),
			'type'           => \Elementor\Controls_Manager::SELECT,
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'options'        => array( '1' => '1', '2' => '2', '3' => '3' ),
			'selectors'      => array(
				'{{WRAPPER}} .bbc-packages-grid' => '--bbc-pkg-cols: {{VALUE}};',
			),
		) );

		$this->add_control( 'filter_by_label', array(
			'label'       => __( 'Filter by Label / Theme', 'boat-booking-core' ),
			'type'        => \Elementor\Controls_Manager::TEXT,
			'placeholder' => __( "e.g. Valentine's Day", 'boat-booking-core' ),
			'description' => __( "Leave empty to show all packages.", 'boat-booking-core' ),
		) );

		$this->add_control( 'order_by', array(
			'label'   => __( 'Order By', 'boat-booking-core' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'date',
			'options' => array(
				'date'       => __( 'Publish Date', 'boat-booking-core' ),
				'title'      => __( 'Title', 'boat-booking-core' ),
				'menu_order' => __( 'Menu Order', 'boat-booking-core' ),
				'rand'       => __( 'Random', 'boat-booking-core' ),
			),
		) );

		$this->end_controls_section();

		// ---- Content: Display ----
		$this->start_controls_section( 'section_display', array(
			'label' => __( 'Display Options', 'boat-booking-core' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'show_boats', array(
			'label'        => __( 'Show Included Boats', 'boat-booking-core' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => __( 'Show', 'boat-booking-core' ),
			'label_off'    => __( 'Hide', 'boat-booking-core' ),
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'show_features', array(
			'label'        => __( 'Show Features List', 'boat-booking-core' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => __( 'Show', 'boat-booking-core' ),
			'label_off'    => __( 'Hide', 'boat-booking-core' ),
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'show_amenities', array(
			'label'        => __( 'Show Amenities', 'boat-booking-core' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => __( 'Show', 'boat-booking-core' ),
			'label_off'    => __( 'Hide', 'boat-booking-core' ),
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'show_durations', array(
			'label'        => __( 'Show Duration Pills', 'boat-booking-core' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => __( 'Show', 'boat-booking-core' ),
			'label_off'    => __( 'Hide', 'boat-booking-core' ),
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'show_gallery', array(
			'label'        => __( 'Show Gallery Strip', 'boat-booking-core' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => __( 'Show', 'boat-booking-core' ),
			'label_off'    => __( 'Hide', 'boat-booking-core' ),
			'return_value' => 'yes',
			'default'      => 'yes',
		) );

		$this->add_control( 'cta_text', array(
			'label'   => __( 'Button Text', 'boat-booking-core' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => __( 'Book This Package', 'boat-booking-core' ),
		) );

		$this->end_controls_section();

		// ---- Style: Card ----
		$this->start_controls_section( 'section_style_card', array(
			'label' => __( 'Card', 'boat-booking-core' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'card_bg', array(
			'label'     => __( 'Background Color', 'boat-booking-core' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .bbc-package-card' => 'background: {{VALUE}};' ),
		) );

		$this->add_control( 'card_radius', array(
			'label'      => __( 'Border Radius', 'boat-booking-core' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'selectors'  => array( '{{WRAPPER}} .bbc-package-card' => 'border-radius: {{SIZE}}px;' ),
		) );

		$this->add_control( 'hero_height', array(
			'label'      => __( 'Hero Image Height (px)', 'boat-booking-core' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 120, 'max' => 400 ) ),
			'default'    => array( 'size' => 220, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .bbc-pkg-hero' => 'height: {{SIZE}}px;' ),
		) );

		$this->add_control( 'grid_gap', array(
			'label'      => __( 'Grid Gap', 'boat-booking-core' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'    => array( 'size' => 28, 'unit' => 'px' ),
			'selectors'  => array( '{{WRAPPER}} .bbc-packages-grid' => 'gap: {{SIZE}}px;' ),
		) );

		$this->end_controls_section();

		// ---- Style: Typography ----
		$this->start_controls_section( 'section_style_typo', array(
			'label' => __( 'Typography', 'boat-booking-core' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'title_color', array(
			'label'     => __( 'Title Color', 'boat-booking-core' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .bbc-pkg-title' => 'color: {{VALUE}};' ),
		) );

		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
			'name'     => 'title_typography',
			'label'    => __( 'Title Typography', 'boat-booking-core' ),
			'selector' => '{{WRAPPER}} .bbc-pkg-title',
		) );

		$this->add_control( 'price_color', array(
			'label'     => __( 'Price Color', 'boat-booking-core' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .bbc-pkg-price' => 'color: {{VALUE}};' ),
		) );

		$this->end_controls_section();

		// ---- Style: CTA Button ----
		$this->start_controls_section( 'section_style_cta', array(
			'label' => __( 'Book Button', 'boat-booking-core' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'cta_bg', array(
			'label'     => __( 'Background Color', 'boat-booking-core' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .bbc-pkg-cta' => 'background: {{VALUE}};' ),
		) );

		$this->add_control( 'cta_text_color', array(
			'label'     => __( 'Text Color', 'boat-booking-core' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'selectors' => array( '{{WRAPPER}} .bbc-pkg-cta' => 'color: {{VALUE}};' ),
		) );

		$this->add_control( 'cta_radius', array(
			'label'      => __( 'Border Radius', 'boat-booking-core' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => array( 'px' ),
			'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'selectors'  => array( '{{WRAPPER}} .bbc-pkg-cta' => 'border-radius: {{SIZE}}px;' ),
		) );

		$this->end_controls_section();
	}

	// -------------------------------------------------------------------------
	// Render
	// -------------------------------------------------------------------------

	protected function render() {
		$settings = $this->get_settings_for_display();

		$query_args = array(
			'post_type'      => 'bbc_package',
			'post_status'    => 'publish',
			'posts_per_page' => intval( $settings['packages_per_page'] ),
			'orderby'        => sanitize_key( $settings['order_by'] ?? 'date' ),
			'order'          => 'DESC',
		);

		$label = trim( $settings['filter_by_label'] ?? '' );
		if ( $label !== '' ) {
			$query_args['meta_query'] = array(
				array(
					'key'     => '_bbc_pkg_label',
					'value'   => sanitize_text_field( $label ),
					'compare' => '=',
				),
			);
		}

		$query    = new \WP_Query( $query_args );
		$packages = $query->posts;

		// Pass settings to template so it can apply show/hide and overrides
		$widget_settings = $settings;

		$template_path = BOAT_BOOKING_CORE_PATH . 'templates/packages-grid.php';
		if ( ! file_exists( $template_path ) ) {
			echo '<p class="bbc-error">Packages template not found.</p>';
			return;
		}

		include $template_path;
	}
}
