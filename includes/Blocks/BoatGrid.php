<?php

namespace BoatBookingCore\Blocks;

/**
 * Boat Grid Block
 */
class BoatGrid {

	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block
	 */
	public function register_block() {
		register_block_type( 'boat-booking-core/boat-grid', array(
			'attributes'      => array(
				'boatCount' => array(
					'type'    => 'number',
					'default' => 6,
				),
				'columns'   => array(
					'type'    => 'string',
					'default' => '3',
				),
				'rows'      => array(
					'type'    => 'number',
					'default' => 2,
				),
			),
			'render_callback' => array( $this, 'render_block' ),
		) );
	}

	/**
	 * Render the block
	 */
	public function render_block( $attributes ) {
		$posts_per_page = isset( $attributes['boatCount'] ) ? intval( $attributes['boatCount'] ) : 6;
		$columns        = isset( $attributes['columns'] ) ? intval( $attributes['columns'] ) : 3;

		$args = array(
			'post_type'      => 'boat',
			'posts_per_page' => $posts_per_page,
			'post_status'    => 'publish',
		);

		$query = new \WP_Query( $args );

		ob_start();

		if ( $query->have_posts() ) {
			echo '<div class="bbc-boat-grid-wrapper">';
			echo '<div class="bbc-boat-grid" style="grid-template-columns: repeat(' . esc_attr( $columns ) . ', 1fr);">';

			while ( $query->have_posts() ) {
				$query->the_post();
				$boat_id = get_the_ID();
				
				// Get meta data
				$price_day   = get_post_meta( $boat_id, '_bbc_price_day', true );
				$boat_type   = get_post_meta( $boat_id, '_bbc_boat_type', true );
				$location    = get_post_meta( $boat_id, '_bbc_location', true );
				$length      = get_post_meta( $boat_id, '_bbc_length', true );
				$length_unit = get_post_meta( $boat_id, '_bbc_length_unit', true ) ?: 'ft';
				$max_guests  = get_post_meta( $boat_id, '_bbc_max_guests', true );
				$cabins      = get_post_meta( $boat_id, '_bbc_cabins', true );
				$gallery     = get_post_meta( $boat_id, '_bbc_gallery', true ) ?: array();

				// Boat types label mapping
				$boat_types_labels = array(
					'yacht'      => __( 'Yacht', 'boat-booking-core' ),
					'sailboat'   => __( 'Sailboat', 'boat-booking-core' ),
					'catamaran'  => __( 'Catamaran', 'boat-booking-core' ),
					'motorboat'  => __( 'Motorboat', 'boat-booking-core' ),
					'fishing'    => __( 'Fishing Boat', 'boat-booking-core' ),
					'rib'        => __( 'RIB / Inflatable', 'boat-booking-core' ),
					'jet_ski'    => __( 'Jet Ski', 'boat-booking-core' ),
					'houseboat'  => __( 'Houseboat', 'boat-booking-core' ),
					'gulet'      => __( 'Gulet', 'boat-booking-core' ),
					'mega_yacht' => __( 'Mega Yacht', 'boat-booking-core' ),
				);
				$boat_type_label = isset( $boat_types_labels[ $boat_type ] ) ? $boat_types_labels[ $boat_type ] : $boat_type;

				// Image
				$main_image = '';
				if ( ! empty( $gallery ) && is_array( $gallery ) ) {
					$main_image = wp_get_attachment_image_url( $gallery[0], 'medium_large' );
				}
				if ( ! $main_image && has_post_thumbnail() ) {
					$main_image = get_the_post_thumbnail_url( $boat_id, 'medium_large' );
				}

				?>
				<article class="bbc-boat-card">
					<a href="<?php the_permalink(); ?>" class="bbc-boat-card-link">
						<div class="bbc-boat-image-wrap">
							<?php if ( $main_image ) : ?>
								<img src="<?php echo esc_url( $main_image ); ?>" alt="<?php the_title_attribute(); ?>" class="bbc-boat-image">
							<?php else : ?>
								<div class="bbc-boat-image bbc-no-image">
									<span><?php _e( 'No Image', 'boat-booking-core' ); ?></span>
								</div>
							<?php endif; ?>

							<?php if ( $boat_type_label ) : ?>
								<span class="bbc-boat-type"><?php echo esc_html( $boat_type_label ); ?></span>
							<?php endif; ?>
						</div>

						<div class="bbc-boat-content">
							<div class="bbc-boat-header-row">
								<h2 class="bbc-boat-title"><?php the_title(); ?></h2>
								<?php if ( $price_day ) : ?>
									<div class="bbc-price-value">
										<span class="bbc-price-amount">$<?php echo number_format( $price_day ); ?></span>
									</div>
								<?php endif; ?>
							</div>

							<div class="bbc-boat-subheader-row">
								<?php if ( $location ) : ?>
									<div class="bbc-boat-location">
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
											<circle cx="12" cy="10" r="3"/>
										</svg>
										<?php echo esc_html( $location ); ?>
									</div>
								<?php else: ?>
									<div></div>
								<?php endif; ?>

								<?php if ( $price_day ) : ?>
									<div class="bbc-price-unit-wrapper">
										<span class="bbc-price-unit">/ <?php _e( 'day', 'boat-booking-core' ); ?></span>
									</div>
								<?php endif; ?>
							</div>

							<div class="bbc-boat-excerpt">
								<?php echo get_the_excerpt(); ?>
							</div>

							<div class="bbc-boat-specs">
								<?php if ( $length ) : ?>
									<span class="bbc-spec-item">
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<rect x="2" y="6" width="20" height="12" rx="2"/>
										</svg>
										<?php echo esc_html( $length . ' ' . $length_unit ); ?>
									</span>
								<?php endif; ?>
								<?php if ( $max_guests ) : ?>
									<span class="bbc-spec-item">
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
											<circle cx="9" cy="7" r="4"/>
										</svg>
										<?php echo esc_html( $max_guests ); ?>
									</span>
								<?php endif; ?>
								<?php if ( $cabins ) : ?>
									<span class="bbc-spec-item">
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
											<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
										</svg>
										<?php echo esc_html( $cabins ); ?>
									</span>
								<?php endif; ?>
							</div>

							<div class="bbc-boat-footer">
								<span class="bbc-btn bbc-btn-secondary bbc-btn-block"><?php _e( 'View Details', 'boat-booking-core' ); ?></span>
							</div>
						</div>
					</a>
				</article>
				<?php
			}
			echo '</div>'; // .bbc-boat-grid
			echo '</div>'; // .bbc-boat-grid-wrapper
		} else {
			echo '<div class="bbc-no-results">' . __( 'No boats found.', 'boat-booking-core' ) . '</div>';
		}

		wp_reset_postdata();

		return ob_get_clean();
	}
}
