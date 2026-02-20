<?php

namespace BoatBookingCore\Core;

/**
 * Customizer Settings
 */
class Customizer {

	public function __construct() {
		add_action( 'customize_register', array( $this, 'register_settings' ) );
		add_action( 'wp_head', array( $this, 'output_customizer_css' ) );
	}

	/**
	 * Register settings
	 */
	public function register_settings( $wp_customize ) {
		// Panel
		$wp_customize->add_panel( 'bbc_boat_settings', array(
			'title'       => __( 'Boat Booking', 'boat-booking-core' ),
			'description' => __( 'Customize boat archive and styling', 'boat-booking-core' ),
			'priority'    => 30,
		) );

		// Section: Archive Page
		$wp_customize->add_section( 'bbc_archive_section', array(
			'title' => __( 'Archive Page', 'boat-booking-core' ),
			'panel' => 'bbc_boat_settings',
		) );

		// Show Sidebar
		$wp_customize->add_setting( 'bbc_show_sidebar', array(
			'default'   => true,
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( 'bbc_show_sidebar', array(
			'label'    => __( 'Show Filters Sidebar', 'boat-booking-core' ),
			'section'  => 'bbc_archive_section',
			'type'     => 'checkbox',
		) );

		// Grid Columns
		$wp_customize->add_setting( 'bbc_grid_columns', array(
			'default'   => '3',
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( 'bbc_grid_columns', array(
			'label'    => __( 'Grid Columns (Desktop)', 'boat-booking-core' ),
			'section'  => 'bbc_archive_section',
			'type'     => 'select',
			'choices'  => array(
				'2' => '2 Columns',
				'3' => '3 Columns',
				'4' => '4 Columns',
			),
		) );

		// Section: Filter Visibility
		$wp_customize->add_section( 'bbc_filters_section', array(
			'title' => __( 'Archive Filters', 'boat-booking-core' ),
			'panel' => 'bbc_boat_settings',
		) );

		$filters = array(
			'bbc_filter_type'     => __( 'Show Boat Type', 'boat-booking-core' ),
			'bbc_filter_location' => __( 'Show Location', 'boat-booking-core' ),
			'bbc_filter_price'    => __( 'Show Price Range', 'boat-booking-core' ),
			'bbc_filter_guests'   => __( 'Show Guests', 'boat-booking-core' ),
			'bbc_filter_cabins'   => __( 'Show Cabins', 'boat-booking-core' ),
		);

		foreach ( $filters as $id => $label ) {
			$wp_customize->add_setting( $id, array(
				'default'   => true,
				'transport' => 'refresh',
			) );
			$wp_customize->add_control( $id, array(
				'label'    => $label,
				'section'  => 'bbc_filters_section',
				'type'     => 'checkbox',
			) );
		}

		// Section: Styling
		$wp_customize->add_section( 'bbc_styling_section', array(
			'title' => __( 'Card Styling', 'boat-booking-core' ),
			'panel' => 'bbc_boat_settings',
		) );

		// Card Elements Visibility
		$card_elements = array(
			'bbc_card_show_location' => __( 'Show Location', 'boat-booking-core' ),
			'bbc_card_show_price'    => __( 'Show Price', 'boat-booking-core' ),
			'bbc_card_show_excerpt'  => __( 'Show Excerpt', 'boat-booking-core' ),
			'bbc_card_show_specs'    => __( 'Show Specs', 'boat-booking-core' ),
			'bbc_card_show_button'   => __( 'Show "View Details" Button', 'boat-booking-core' ),
		);

		foreach ( $card_elements as $id => $label ) {
			$wp_customize->add_setting( $id, array(
				'default'   => true,
				'transport' => 'refresh',
			) );
			$wp_customize->add_control( $id, array(
				'label'    => $label,
				'section'  => 'bbc_styling_section',
				'type'     => 'checkbox',
			) );
		}

		// Card Background
		$wp_customize->add_setting( 'bbc_card_bg_color', array(
			'default'   => '#ffffff',
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, 'bbc_card_bg_color', array(
			'label'    => __( 'Card Background', 'boat-booking-core' ),
			'section'  => 'bbc_styling_section',
		) ) );

		// Price Color
		$wp_customize->add_setting( 'bbc_price_color', array(
			'default'   => '#1a73e8',
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, 'bbc_price_color', array(
			'label'    => __( 'Price Color', 'boat-booking-core' ),
			'section'  => 'bbc_styling_section',
		) ) );

		// Button Color
		$wp_customize->add_setting( 'bbc_btn_bg_color', array(
			'default'   => '#f8f9fa',
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, 'bbc_btn_bg_color', array(
			'label'    => __( 'Button Background', 'boat-booking-core' ),
			'section'  => 'bbc_styling_section',
		) ) );
		
		// Button Text Color
		$wp_customize->add_setting( 'bbc_btn_text_color', array(
			'default'   => '#333333',
			'transport' => 'refresh',
		) );
		$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, 'bbc_btn_text_color', array(
			'label'    => __( 'Button Text Color', 'boat-booking-core' ),
			'section'  => 'bbc_styling_section',
		) ) );
	}

	/**
	 * Output CSS
	 */
	public function output_customizer_css() {
		?>
		<style type="text/css">
			/* Customizer CSS */
			.bbc-boat-grid-card, .bbc-boat-card {
				background-color: <?php echo get_theme_mod( 'bbc_card_bg_color', '#ffffff' ); ?>;
			}
			.bbc-price-amount, .bbc-boat-grid-price-amount {
				color: <?php echo get_theme_mod( 'bbc_price_color', '#1a73e8' ); ?>;
			}
			.bbc-btn-secondary, .bbc-boat-grid-view-btn {
				background-color: <?php echo get_theme_mod( 'bbc_btn_bg_color', '#f8f9fa' ); ?>;
				color: <?php echo get_theme_mod( 'bbc_btn_text_color', '#333333' ); ?>;
			}
			.bbc-boats-grid.bbc-view-grid {
				grid-template-columns: repeat(<?php echo get_theme_mod( 'bbc_grid_columns', '3' ); ?>, 1fr);
			}
			
			/* Sidebar Visibility */
			<?php if ( ! get_theme_mod( 'bbc_show_sidebar', true ) ) : ?>
				.bbc-archive-sidebar { display: none !important; }
				.bbc-archive-layout { grid-template-columns: 1fr !important; }
			<?php endif; ?>

			/* Filter Visibility */
			<?php if ( ! get_theme_mod( 'bbc_filter_type', true ) ) : ?>
				.bbc-filter-group:has(select[name="boat_type"]) { display: none !important; }
			<?php endif; ?>
			<?php if ( ! get_theme_mod( 'bbc_filter_location', true ) ) : ?>
				.bbc-filter-group:has(select[name="location"]) { display: none !important; }
			<?php endif; ?>
			<?php if ( ! get_theme_mod( 'bbc_filter_price', true ) ) : ?>
				.bbc-filter-group:has(input[name="price_min"]) { display: none !important; }
			<?php endif; ?>
			<?php if ( ! get_theme_mod( 'bbc_filter_guests', true ) ) : ?>
				.bbc-filter-group:has(select[name="min_guests"]) { display: none !important; }
			<?php endif; ?>
			<?php if ( ! get_theme_mod( 'bbc_filter_cabins', true ) ) : ?>
				.bbc-filter-group:has(select[name="min_cabins"]) { display: none !important; }
			<?php endif; ?>

			/* Element Visibility Control via CSS */
			<?php if ( ! get_theme_mod( 'bbc_card_show_price', true ) ) : ?>
				.bbc-price-value, .bbc-price-unit-wrapper { display: none !important; }
			<?php endif; ?>

			<?php if ( ! get_theme_mod( 'bbc_card_show_location', true ) ) : ?>
				.bbc-boat-location { display: none !important; }
			<?php endif; ?>

			<?php if ( ! get_theme_mod( 'bbc_card_show_excerpt', true ) ) : ?>
				.bbc-boat-excerpt, .bbc-boat-grid-excerpt { display: none !important; }
			<?php endif; ?>

			<?php if ( ! get_theme_mod( 'bbc_card_show_specs', true ) ) : ?>
				.bbc-boat-specs, .bbc-boat-grid-specs { display: none !important; }
			<?php endif; ?>

			<?php if ( ! get_theme_mod( 'bbc_card_show_button', true ) ) : ?>
				.bbc-boat-footer, .bbc-boat-grid-view-btn { display: none !important; }
			<?php endif; ?>
		</style>
		<?php
	}
}
