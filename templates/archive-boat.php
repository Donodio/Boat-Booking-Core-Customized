<?php
/**
 * Archive Template for Boats
 * Displays the boat archive with sidebar filters
 */

get_header();

$boats_page_id = get_option( 'bbc_boats_page_id', 0 );
?>

<div class="bbc-boats-archive">
    <div class="bbc-container">
        <header class="bbc-archive-header">
            <h1 class="bbc-archive-title"><?php post_type_archive_title(); ?></h1>
            <p class="bbc-archive-subtitle"><?php _e( 'Browse our collection of premium boats available for charter', 'boat-booking-core' ); ?></p>
        </header>

        <div class="bbc-archive-layout">
            <!-- Sidebar Filters -->
            <aside class="bbc-archive-sidebar">
                <div class="bbc-filters-widget">
                    <h3 class="bbc-filters-title"><?php _e( 'Filter Boats', 'boat-booking-core' ); ?></h3>

                    <form method="get" action="<?php echo get_post_type_archive_link( 'boat' ); ?>" class="bbc-filters-form">
                        <!-- Boat Type Filter -->
                        <?php if ( get_theme_mod( 'bbc_filter_type', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Boat Type', 'boat-booking-core' ); ?></label>
                            <select name="boat_type" class="bbc-filter-select">
                                <option value=""><?php _e( 'All Types', 'boat-booking-core' ); ?></option>
                                <option value="yacht" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'yacht' ); ?>><?php _e( 'Yacht', 'boat-booking-core' ); ?></option>
                                <option value="sailboat" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'sailboat' ); ?>><?php _e( 'Sailboat', 'boat-booking-core' ); ?></option>
                                <option value="catamaran" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'catamaran' ); ?>><?php _e( 'Catamaran', 'boat-booking-core' ); ?></option>
                                <option value="motorboat" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'motorboat' ); ?>><?php _e( 'Motorboat', 'boat-booking-core' ); ?></option>
                                <option value="fishing" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'fishing' ); ?>><?php _e( 'Fishing Boat', 'boat-booking-core' ); ?></option>
                                <option value="rib" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'rib' ); ?>><?php _e( 'RIB / Inflatable', 'boat-booking-core' ); ?></option>
                                <option value="gulet" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'gulet' ); ?>><?php _e( 'Gulet', 'boat-booking-core' ); ?></option>
                                <option value="mega_yacht" <?php selected( isset( $_GET['boat_type'] ) && $_GET['boat_type'] === 'mega_yacht' ); ?>><?php _e( 'Mega Yacht', 'boat-booking-core' ); ?></option>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Location Filter -->
                        <?php
                        if ( get_theme_mod( 'bbc_filter_location', true ) ) :
                            $locations = get_posts( array(
                                'post_type' => 'boat',
                                'posts_per_page' => -1,
                                'fields' => 'ids',
                            ) );
                            $location_options = array();
                            foreach ( $locations as $boat_id ) {
                                $location = get_post_meta( $boat_id, '_bbc_location', true );
                                if ( $location ) {
                                    $location_options[$location] = $location;
                                }
                            }
                            $location_options = array_unique( $location_options );
                            if ( ! empty( $location_options ) ) :
                            ?>
                                <div class="bbc-filter-group">
                                    <label class="bbc-filter-label"><?php _e( 'Location', 'boat-booking-core' ); ?></label>
                                    <select name="location" class="bbc-filter-select">
                                        <option value=""><?php _e( 'All Locations', 'boat-booking-core' ); ?></option>
                                        <?php foreach ( $location_options as $location ) : ?>
                                            <option value="<?php echo esc_attr( $location ); ?>" <?php selected( isset( $_GET['location'] ) && $_GET['location'] === $location ); ?>>
                                                <?php echo esc_html( $location ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif;
                        endif; ?>

                        <!-- Price Range -->
                        <?php if ( get_theme_mod( 'bbc_filter_price', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Price Range', 'boat-booking-core' ); ?></label>
                            <div class="bbc-price-inputs">
                                <input type="number" name="price_min" placeholder="<?php _e( 'Min', 'boat-booking-core' ); ?>" value="<?php echo isset( $_GET['price_min'] ) ? esc_attr( $_GET['price_min'] ) : ''; ?>" class="bbc-filter-input">
                                <span>-</span>
                                <input type="number" name="price_max" placeholder="<?php _e( 'Max', 'boat-booking-core' ); ?>" value="<?php echo isset( $_GET['price_max'] ) ? esc_attr( $_GET['price_max'] ) : ''; ?>" class="bbc-filter-input">
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Guests -->
                        <?php if ( get_theme_mod( 'bbc_filter_guests', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Min Guests', 'boat-booking-core' ); ?></label>
                            <select name="min_guests" class="bbc-filter-select">
                                <option value=""><?php _e( 'Any', 'boat-booking-core' ); ?></option>
                                <option value="2" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '2' ); ?>>2+</option>
                                <option value="4" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '4' ); ?>>4+</option>
                                <option value="6" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '6' ); ?>>6+</option>
                                <option value="8" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '8' ); ?>>8+</option>
                                <option value="10" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '10' ); ?>>10+</option>
                                <option value="12" <?php selected( isset( $_GET['min_guests'] ) && $_GET['min_guests'] === '12' ); ?>>12+</option>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Cabins -->
                        <?php if ( get_theme_mod( 'bbc_filter_cabins', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Min Cabins', 'boat-booking-core' ); ?></label>
                            <select name="min_cabins" class="bbc-filter-select">
                                <option value=""><?php _e( 'Any', 'boat-booking-core' ); ?></option>
                                <option value="1" <?php selected( isset( $_GET['min_cabins'] ) && $_GET['min_cabins'] === '1' ); ?>>1+</option>
                                <option value="2" <?php selected( isset( $_GET['min_cabins'] ) && $_GET['min_cabins'] === '2' ); ?>>2+</option>
                                <option value="3" <?php selected( isset( $_GET['min_cabins'] ) && $_GET['min_cabins'] === '3' ); ?>>3+</option>
                                <option value="4" <?php selected( isset( $_GET['min_cabins'] ) && $_GET['min_cabins'] === '4' ); ?>>4+</option>
                                <option value="5" <?php selected( isset( $_GET['min_cabins'] ) && $_GET['min_cabins'] === '5' ); ?>>5+</option>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Filter Buttons -->
                        <div class="bbc-filter-buttons">
                            <button type="submit" class="bbc-btn bbc-btn-primary bbc-btn-block"><?php _e( 'Apply Filters', 'boat-booking-core' ); ?></button>
                            <a href="<?php echo get_post_type_archive_link( 'boat' ); ?>" class="bbc-btn bbc-btn-outline bbc-btn-block"><?php _e( 'Clear Filters', 'boat-booking-core' ); ?></a>
                        </div>
                    </form>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="bbc-archive-main">
                <!-- Results Count & Sort -->
                <div class="bbc-archive-toolbar">
                    <div class="bbc-results-count">
                        <?php
                        global $wp_query;
                        $total = $wp_query->found_posts;
                        echo sprintf( _n( '%d boat available', '%d boats available', $total, 'boat-booking-core' ), $total );
                        ?>
                    </div>
                    <div class="bbc-sort-options">
                        <form method="get" class="bbc-sort-form">
                            <select name="orderby" class="bbc-sort-select" onchange="this.form.submit()">
                                <option value="date" <?php selected( isset( $_GET['orderby'] ) && $_GET['orderby'] === 'date' ); ?>><?php _e( 'Newest First', 'boat-booking-core' ); ?></option>
                                <option value="title" <?php selected( isset( $_GET['orderby'] ) && $_GET['orderby'] === 'title' ); ?>><?php _e( 'Name (A-Z)', 'boat-booking-core' ); ?></option>
                                <option value="price" <?php selected( isset( $_GET['orderby'] ) && $_GET['orderby'] === 'price' ); ?>><?php _e( 'Price (Low-High)', 'boat-booking-core' ); ?></option>
                                <option value="price_desc" <?php selected( isset( $_GET['orderby'] ) && $_GET['orderby'] === 'price_desc' ); ?>><?php _e( 'Price (High-Low)', 'boat-booking-core' ); ?></option>
                            </select>
                            <?php foreach ( $_GET as $key => $value ) : ?>
                                <?php if ( $key !== 'orderby' && $key !== 'paged' ) : ?>
                                    <input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </form>
                    </div>
                </div>

                <!-- Boats Grid -->
                <div class="bbc-boats-grid bbc-view-grid">
                    <?php if ( have_posts() ) : ?>
                        <?php while ( have_posts() ) : the_post(); 
                            $boat_id = get_the_ID();
                            $price_day = get_post_meta( $boat_id, '_bbc_price_day', true );
                            $boat_type = get_post_meta( $boat_id, '_bbc_boat_type', true );
                            $location = get_post_meta( $boat_id, '_bbc_location', true );
                            $length = get_post_meta( $boat_id, '_bbc_length', true );
                            $length_unit = get_post_meta( $boat_id, '_bbc_length_unit', true ) ?: 'ft';
                            $max_guests = get_post_meta( $boat_id, '_bbc_max_guests', true );
                            $cabins = get_post_meta( $boat_id, '_bbc_cabins', true );
                            $gallery = get_post_meta( $boat_id, '_bbc_gallery', true ) ?: array();

                            $boat_types = array(
                                'yacht' => __( 'Yacht', 'boat-booking-core' ),
                                'sailboat' => __( 'Sailboat', 'boat-booking-core' ),
                                'catamaran' => __( 'Catamaran', 'boat-booking-core' ),
                                'motorboat' => __( 'Motorboat', 'boat-booking-core' ),
                                'fishing' => __( 'Fishing Boat', 'boat-booking-core' ),
                                'rib' => __( 'RIB / Inflatable', 'boat-booking-core' ),
                                'jet_ski' => __( 'Jet Ski', 'boat-booking-core' ),
                                'houseboat' => __( 'Houseboat', 'boat-booking-core' ),
                                'gulet' => __( 'Gulet', 'boat-booking-core' ),
                                'mega_yacht' => __( 'Mega Yacht', 'boat-booking-core' ),
                            );
                            $boat_type_label = isset( $boat_types[ $boat_type ] ) ? $boat_types[ $boat_type ] : $boat_type;

                            $main_image = '';
                            if ( ! empty( $gallery ) && is_array( $gallery ) ) {
                                $main_image = wp_get_attachment_image_url( $gallery[0], 'medium_large' );
                            }
                            if ( ! $main_image && has_post_thumbnail() ) {
                                $main_image = get_the_post_thumbnail_url( get_the_ID(), 'medium_large' );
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
                                            <h2 class="bbc-boat-title">
                                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                            </h2>
                                            <?php if ( get_theme_mod( 'bbc_card_show_price', true ) ) : ?>
                                            <div class="bbc-price-value">
                                                <?php if ( $price_day ) : ?>
                                                    <span class="bbc-price-amount">$<?php echo number_format( $price_day ); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="bbc-boat-subheader-row">
                                            <?php if ( $location && get_theme_mod( 'bbc_card_show_location', true ) ) : ?>
                                                <div class="bbc-boat-location">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                                        <circle cx="12" cy="10" r="3"/>
                                                    </svg>
                                                    <?php echo esc_html( $location ); ?>
                                                </div>
                                            <?php else: ?>
                                                <div></div>
                                            <?php endif; ?>

                                            <?php if ( get_theme_mod( 'bbc_card_show_price', true ) ) : ?>
                                            <div class="bbc-price-unit-wrapper">
                                                <?php if ( $price_day ) : ?>
                                                    <span class="bbc-price-unit">/ <?php _e( 'day', 'boat-booking-core' ); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ( get_theme_mod( 'bbc_card_show_excerpt', true ) ) : ?>
                                        <div class="bbc-boat-excerpt">
                                            <?php echo get_the_excerpt(); ?>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ( get_theme_mod( 'bbc_card_show_specs', true ) ) : ?>
                                        <div class="bbc-boat-specs">
                                            <?php if ( $length ) : ?>
                                                <span class="bbc-spec-item">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                                                        <path d="M6 10h.01M6 14h.01"/>
                                                    </svg>
                                                    <?php echo esc_html( $length . ' ' . $length_unit ); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if ( $max_guests ) : ?>
                                                <span class="bbc-spec-item">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                                        <circle cx="9" cy="7" r="4"/>
                                                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                                    </svg>
                                                    <?php printf( __( '%d guests', 'boat-booking-core' ), $max_guests ); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if ( $cabins ) : ?>
                                                <span class="bbc-spec-item">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                                        <polyline points="9 22 9 12 15 12 15 22"/>
                                                    </svg>
                                                    <?php printf( __( '%d cabins', 'boat-booking-core' ), $cabins ); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ( get_theme_mod( 'bbc_card_show_button', true ) ) : ?>
                                        <div class="bbc-boat-footer">
                                            <a href="<?php the_permalink(); ?>" class="bbc-btn bbc-btn-secondary bbc-btn-block">
                                                <?php _e( 'View Details', 'boat-booking-core' ); ?>
                                            </a>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </article>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <div class="bbc-no-results">
                            <h3><?php _e( 'No boats found', 'boat-booking-core' ); ?></h3>
                            <p><?php _e( 'Try adjusting your filters', 'boat-booking-core' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ( $wp_query->max_num_pages > 1 ) : ?>
                    <div class="bbc-pagination">
                        <?php
                        echo paginate_links( array(
                            'total' => $wp_query->max_num_pages,
                            'current' => max( 1, get_query_var( 'paged' ) ),
                            'prev_text' => __( '&laquo;' ),
                            'next_text' => __( '&raquo;' ),
                        ) );
                        ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</div>

<?php get_footer(); ?>
