<?php

namespace BoatBookingCore\Models;

class BoatCPT {

	public function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ), 0 );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );
		// Disable Gutenberg for boat post type — we use classic meta boxes for all fields
		add_filter( 'use_block_editor_for_post_type', array( $this, 'disable_gutenberg_for_boat' ), 10, 2 );
	}

	/**
	 * Disable Gutenberg block editor for boat post type
	 * All boat data is managed through classic meta boxes
	 */
	public function disable_gutenberg_for_boat( $use_block_editor, $post_type ) {
		if ( 'boat' === $post_type ) {
			return false;
		}
		return $use_block_editor;
	}

	public function register_cpt() {
		$labels = array(
			'name'                  => _x( 'Boats', 'Post Type General Name', 'boat-booking-core' ),
			'singular_name'         => _x( 'Boat', 'Post Type Singular Name', 'boat-booking-core' ),
			'menu_name'             => __( 'Boats', 'boat-booking-core' ),
			'name_admin_bar'        => __( 'Boat', 'boat-booking-core' ),
			'archives'              => __( 'Boat Archives', 'boat-booking-core' ),
			'attributes'            => __( 'Boat Attributes', 'boat-booking-core' ),
			'parent_item_colon'     => __( 'Parent Boat:', 'boat-booking-core' ),
			'all_items'             => __( 'All Boats', 'boat-booking-core' ),
			'add_new_item'          => __( 'Add New Boat', 'boat-booking-core' ),
			'add_new'               => __( 'Add New', 'boat-booking-core' ),
			'new_item'              => __( 'New Boat', 'boat-booking-core' ),
			'edit_item'             => __( 'Edit Boat', 'boat-booking-core' ),
			'update_item'           => __( 'Update Boat', 'boat-booking-core' ),
			'view_item'             => __( 'View Boat', 'boat-booking-core' ),
			'view_items'            => __( 'View Boats', 'boat-booking-core' ),
			'search_items'          => __( 'Search Boat', 'boat-booking-core' ),
			'not_found'             => __( 'Not found', 'boat-booking-core' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'boat-booking-core' ),
			'featured_image'        => __( 'Featured Image', 'boat-booking-core' ),
			'set_featured_image'    => __( 'Set featured image', 'boat-booking-core' ),
			'remove_featured_image' => __( 'Remove featured image', 'boat-booking-core' ),
			'use_featured_image'    => __( 'Use as featured image', 'boat-booking-core' ),
			'insert_into_item'      => __( 'Insert into boat', 'boat-booking-core' ),
			'uploaded_to_this_item' => __( 'Uploaded to this boat', 'boat-booking-core' ),
			'items_list'            => __( 'Boats list', 'boat-booking-core' ),
			'items_list_navigation' => __( 'Boats list navigation', 'boat-booking-core' ),
			'filter_items_list'     => __( 'Filter boats list', 'boat-booking-core' ),
		);
		$args = array(
			'label'                 => __( 'Boat', 'boat-booking-core' ),
			'description'           => __( 'Boat Listings', 'boat-booking-core' ),
			'labels'                => $labels,
			'supports'              => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
			'taxonomies'            => array( 'category', 'post_tag' ),
			'hierarchical'          => false,
			'public'                => true,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'menu_position'         => 5,
			'menu_icon'             => 'dashicons-location-alt',
			'show_in_admin_bar'     => true,
			'show_in_nav_menus'     => true,
			'can_export'            => true,
			'has_archive'           => true,
			'exclude_from_search'   => false,
			'publicly_queryable'    => true,
			'capability_type'       => 'post',
			'show_in_rest'          => true,
			'rewrite'               => array(
				'slug'       => 'boat',
				'with_front' => false,
			),
		);
		register_post_type( 'boat', $args );
	}

	/**
	 * Flush rewrite rules if needed
	 */
	public function maybe_flush_rewrite_rules() {
		$version = get_option( 'bbc_rewrite_version', '0' );
		if ( version_compare( $version, '1.0' ) < 0 ) {
			flush_rewrite_rules();
			update_option( 'bbc_rewrite_version', '1.0' );
		}
	}

	/**
	 * Force flush rewrite rules - can be called manually
	 */
	public static function flush_rewrite_rules() {
		flush_rewrite_rules();
		update_option( 'bbc_rewrite_version', '1.0' );
	}
}
