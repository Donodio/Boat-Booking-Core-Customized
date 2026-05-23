<?php

namespace BoatBookingCore\Models;

/**
 * Package Custom Post Type
 *
 * Registers the `bbc_package` CPT for themed boat packages
 * (e.g. Valentine's Day, Women's Day) that bundle multiple boats
 * with a combined price, discount, and optional add-ons.
 */
class PackageCPT {

	/** Bump this string whenever the CPT slug/args change to force a rewrite flush. */
	const REWRITE_VERSION = '1.1';

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );
		add_filter( 'single_template', array( $this, 'single_template' ) );
	}

	/**
	 * Auto-flush rewrite rules when the CPT is first registered or slug changes.
	 * Stores the flushed version under 'bbc_pkg_rewrite_version'.
	 */
	public function maybe_flush_rewrite_rules() {
		if ( get_option( 'bbc_pkg_rewrite_version' ) !== self::REWRITE_VERSION ) {
			flush_rewrite_rules();
			update_option( 'bbc_pkg_rewrite_version', self::REWRITE_VERSION );
		}
	}

	/**
	 * Serve the plugin's single-bbc_package.php template when no theme template exists.
	 * Theme templates take priority (WordPress template hierarchy).
	 */
	public function single_template( $template ) {
		global $post;
		if ( $post && $post->post_type === 'bbc_package' ) {
			// Check if the active theme provides a template first
			$theme_template = locate_template( array(
				'single-bbc_package.php',
				'boat-booking-core/single-bbc_package.php',
			) );
			if ( $theme_template ) {
				return $theme_template;
			}
			// Fallback to plugin template
			$plugin_template = BOAT_BOOKING_CORE_PATH . 'templates/single-bbc_package.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}
		return $template;
	}

	public function register() {
		$labels = array(
			'name'               => __( 'Packages', 'boat-booking-core' ),
			'singular_name'      => __( 'Package', 'boat-booking-core' ),
			'add_new'            => __( 'Add New', 'boat-booking-core' ),
			'add_new_item'       => __( 'Add New Package', 'boat-booking-core' ),
			'edit_item'          => __( 'Edit Package', 'boat-booking-core' ),
			'new_item'           => __( 'New Package', 'boat-booking-core' ),
			'view_item'          => __( 'View Package', 'boat-booking-core' ),
			'search_items'       => __( 'Search Packages', 'boat-booking-core' ),
			'not_found'          => __( 'No packages found', 'boat-booking-core' ),
			'not_found_in_trash' => __( 'No packages found in trash', 'boat-booking-core' ),
			'menu_name'          => __( 'Packages', 'boat-booking-core' ),
		);

		register_post_type( 'bbc_package', array(
			'labels'        => $labels,
			'public'        => true,
			'has_archive'   => true,
			'rewrite'       => array( 'slug' => 'boat-packages', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'thumbnail' ),
			'menu_position' => 6,
			'menu_icon'     => 'dashicons-star-filled',
			'show_in_rest'  => true,
			'capability_type' => 'post',
		) );
	}
}
