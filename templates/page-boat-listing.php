<?php
/**
 * Template Name: Boat Listing
 * Description: Custom template for displaying boat listings with filters
 */

get_header();

global $wpdb, $wp_query;

// Check if we're on the archive or a page
$is_archive = is_post_type_archive( 'boat' );

// Get filter values
$selected_type = isset( $_GET['boat_type'] ) ? sanitize_text_field( $_GET['boat_type'] ) : '';
$selected_location = isset( $_GET['location'] ) ? sanitize_text_field( $_GET['location'] ) : '';
$min_price = isset( $_GET['min_price'] ) ? floatval( $_GET['min_price'] ) : '';
$max_price = isset( $_GET['max_price'] ) ? floatval( $_GET['max_price'] ) : '';
$min_guests = isset( $_GET['min_guests'] ) ? intval( $_GET['min_guests'] ) : '';
$view_mode = isset( $_GET['view'] ) ? sanitize_text_field( $_GET['view'] ) : 'grid';

// Build query args
if ( $is_archive ) {
    // Use the main query for archives
    global $wp_query;
    $query = $wp_query;
    
    // Apply filters to main query
    if ( $selected_type || $selected_location || $min_price || $max_price || $min_guests ) {
        $args = array(
            'post_type' => 'boat',
            'posts_per_page' => 12,
            'paged' => get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1,
        );
        $meta_query = array();
    }
} else {
    // Custom query for pages
    $args = array(
        'post_type' => 'boat',
        'posts_per_page' => 12,
        'paged' => get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1,
    );
    $meta_query = array();
}

// Only build meta query if we're not using the main query or if filters are set
if ( ! $is_archive || ( $selected_type || $selected_location || $min_price || $max_price || $min_guests ) ) {
    $meta_query = array();

if ( $selected_type ) {
    $meta_query[] = array(
        'key' => '_bbc_boat_type',
        'value' => $selected_type,
        'compare' => '=',
    );
}

if ( $selected_location ) {
    $meta_query[] = array(
        'key' => '_bbc_location',
        'value' => $selected_location,
        'compare' => 'LIKE',
    );
}

if ( $min_price || $max_price ) {
    $price_query = array( 'relation' => 'OR' );
    
    if ( $min_price && $max_price ) {
        $price_query[] = array(
            'key' => '_bbc_price_day',
            'value' => array( $min_price, $max_price ),
            'type' => 'NUMERIC',
            'compare' => 'BETWEEN',
        );
    } elseif ( $min_price ) {
        $price_query[] = array(
            'key' => '_bbc_price_day',
            'value' => $min_price,
            'type' => 'NUMERIC',
            'compare' => '>=',
        );
    } elseif ( $max_price ) {
        $price_query[] = array(
            'key' => '_bbc_price_day',
            'value' => $max_price,
            'type' => 'NUMERIC',
            'compare' => '<=',
        );
    }
    
    $meta_query[] = $price_query;
}

if ( $min_guests ) {
    $meta_query[] = array(
        'key' => '_bbc_max_guests',
        'value' => $min_guests,
        'type' => 'NUMERIC',
        'compare' => '>=',
    );
}

if ( ! empty( $meta_query ) ) {
    if ( count( $meta_query ) > 1 ) {
        $meta_query['relation'] = 'AND';
    }
    $args['meta_query'] = $meta_query;
}

// Create query if we're not on archive or if filters are applied
if ( ! $is_archive || ( $selected_type || $selected_location || $min_price || $max_price || $min_guests ) ) {
    $query = new WP_Query( $args );
}

// Get unique values for filters
$all_types = array(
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

$locations = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bbc_location' AND meta_value != '' ORDER BY meta_value" );
?>

<div class="bbc-listing-page">
    <!-- Page Header -->
    <div class="bbc-page-header">
        <div class="bbc-container">
            <h1 class="bbc-page-title"><?php _e( 'Our Fleet', 'boat-booking-core' ); ?></h1>
            <p class="bbc-page-subtitle"><?php _e( 'Discover the perfect vessel for your next adventure', 'boat-booking-core' ); ?></p>
        </div>
    </div>

    <div class="bbc-container">
        <div class="bbc-listing-layout">
            <!-- Sidebar Filters -->
            <aside class="bbc-filters-sidebar">
                <div class="bbc-filters-wrap">
                    <h3 class="bbc-filters-title"><?php _e( 'Filter Results', 'boat-booking-core' ); ?></h3>
                    
                    <form method="get" class="bbc-filters-form" action="<?php echo esc_url( get_permalink() ); ?>">
                        <!-- Boat Type -->
                        <?php if ( get_theme_mod( 'bbc_filter_type', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Boat Type', 'boat-booking-core' ); ?></label>
                            <select name="boat_type" class="bbc-filter-select">
                                <option value=""><?php _e( 'All Types', 'boat-booking-core' ); ?></option>
                                <?php foreach ( $all_types as $value => $label ) : ?>
                                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $selected_type, $value ); ?>>
                                        <?php echo esc_html( $label ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Location -->
                        <?php if ( get_theme_mod( 'bbc_filter_location', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Location', 'boat-booking-core' ); ?></label>
                            <select name="location" class="bbc-filter-select">
                                <option value=""><?php _e( 'All Locations', 'boat-booking-core' ); ?></option>
                                <?php foreach ( $locations as $location ) : ?>
                                    <option value="<?php echo esc_attr( $location ); ?>" <?php selected( $selected_location, $location ); ?>>
                                        <?php echo esc_html( $location ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Price Range -->
                        <?php if ( get_theme_mod( 'bbc_filter_price', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Price Range (per day)', 'boat-booking-core' ); ?></label>
                            <div class="bbc-price-range">
                                <input type="number" name="min_price" placeholder="Min $" value="<?php echo esc_attr( $min_price ); ?>" class="bbc-filter-input">
                                <span>-</span>
                                <input type="number" name="max_price" placeholder="Max $" value="<?php echo esc_attr( $max_price ); ?>" class="bbc-filter-input">
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Guests -->
                        <?php if ( get_theme_mod( 'bbc_filter_guests', true ) ) : ?>
                        <div class="bbc-filter-group">
                            <label class="bbc-filter-label"><?php _e( 'Min Guests', 'boat-booking-core' ); ?></label>
                            <select name="min_guests" class="bbc-filter-select">
                                <option value=""><?php _e( 'Any', 'boat-booking-core' ); ?></option>
                                <?php for ( $i = 1; $i <= 20; $i++ ) : ?>
                                    <option value="<?php echo $i; ?>" <?php selected( $min_guests, $i ); ?>>
                                        <?php echo $i; ?>+ <?php _e( 'guests', 'boat-booking-core' ); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="bbc-btn bbc-btn-primary bbc-btn-block"><?php _e( 'Apply Filters', 'boat-booking-core' ); ?></button>
                        <a href="<?php echo esc_url( get_permalink() ); ?>" class="bbc-btn bbc-btn-outline bbc-btn-block"><?php _e( 'Reset', 'boat-booking-core' ); ?></a>
                    </form>
                </div>
            </aside>

            <!-- Main Content -->
            <div class="bbc-listing-main">
                <!-- Toolbar -->
                <div class="bbc-listing-toolbar">
                    <div class="bbc-results-count">
                        <?php printf( __( 'Showing %d boats', 'boat-booking-core' ), $query->found_posts ); ?>
                    </div>
                    
                    <div class="bbc-view-toggle">
                        <a href="<?php echo esc_url( add_query_arg( 'view', 'grid' ) ); ?>" class="bbc-view-btn <?php echo $view_mode === 'grid' ? 'active' : ''; ?>" title="<?php _e( 'Grid View', 'boat-booking-core' ); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="7" height="7"/>
                                <rect x="14" y="3" width="7" height="7"/>
                                <rect x="14" y="14" width="7" height="7"/>
                                <rect x="3" y="14" width="7" height="7"/>
                            </svg>
                        </a>
                        <a href="<?php echo esc_url( add_query_arg( 'view', 'list' ) ); ?>" class="bbc-view-btn <?php echo $view_mode === 'list' ? 'active' : ''; ?>" title="<?php _e( 'List View', 'boat-booking-core' ); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="8" y1="6" x2="21" y2="6"/>
                                <line x1="8" y1="12" x2="21" y2="12"/>
                                <line x1="8" y1="18" x2="21" y2="18"/>
                                <line x1="3" y1="6" x2="3.01" y2="6"/>
                                <line x1="3" y1="12" x2="3.01" y2="12"/>
                                <line x1="3" y1="18" x2="3.01" y2="18"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Boat Grid/List -->
                <div class="bbc-boats-wrap bbc-view-<?php echo esc_attr( $view_mode ); ?>">
                    <?php if ( $query->have_posts() ) : ?>
                        <?php while ( $query->have_posts() ) : $query->the_post(); 
                            $boat_id = get_the_ID();
                            $price_day = get_post_meta( $boat_id, '_bbc_price_day', true );
                            $price_hour = get_post_meta( $boat_id, '_bbc_price_hour', true );
                            $boat_type = get_post_meta( $boat_id, '_bbc_boat_type', true );
                            $location = get_post_meta( $boat_id, '_bbc_location', true );
                            $max_guests = get_post_meta( $boat_id, '_bbc_max_guests', true );
                            $length = get_post_meta( $boat_id, '_bbc_length', true );
                            $length_unit = get_post_meta( $boat_id, '_bbc_length_unit', true ) ?: 'ft';
                            $cabins = get_post_meta( $boat_id, '_bbc_cabins', true );
                            $captain = get_post_meta( $boat_id, '_bbc_captain_included', true );
                            $gallery = get_post_meta( $boat_id, '_bbc_gallery', true );
                            
                            // Get boat type label
                            $boat_type_label = isset( $all_types[ $boat_type ] ) ? $all_types[ $boat_type ] : $boat_type;
                            
                            // Get gallery image
                            $gallery_image = '';
                            if ( ! empty( $gallery ) && is_array( $gallery ) ) {
                                $gallery_image = wp_get_attachment_image_url( $gallery[0], 'large' );
                            }
                        ?>
                            <article class="bbc-boat-card">
                                <div class="bbc-boat-image-wrap">
                                    <?php if ( $gallery_image ) : ?>
                                        <img src="<?php echo esc_url( $gallery_image ); ?>" alt="<?php the_title_attribute(); ?>" class="bbc-boat-image">
                                    <?php elseif ( has_post_thumbnail() ) : ?>
                                        <?php the_post_thumbnail( 'large', array( 'class' => 'bbc-boat-image' ) ); ?>
                                    <?php else : ?>
                                        <div class="bbc-boat-image bbc-no-image">
                                            <span><?php _e( 'No Image', 'boat-booking-core' ); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ( $boat_type_label ) : ?>
                                        <span class="bbc-boat-type"><?php echo esc_html( $boat_type_label ); ?></span>
                                    <?php endif; ?>
                                    
                                    <?php if ( $captain === 'yes' ) : ?>
                                        <span class="bbc-boat-badge bbc-captain"><?php _e( 'Captain Included', 'boat-booking-core' ); ?></span>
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
                                                <?php elseif ( $price_hour ) : ?>
                                                    <span class="bbc-price-amount">$<?php echo number_format( $price_hour ); ?></span>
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
                                                <?php elseif ( $price_hour ) : ?>
                                                    <span class="bbc-price-unit">/ <?php _e( 'hour', 'boat-booking-core' ); ?></span>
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
                            </article>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <div class="bbc-no-results">
                            <h3><?php _e( 'No boats found', 'boat-booking-core' ); ?></h3>
                            <p><?php _e( 'Try adjusting your filters to see more results.', 'boat-booking-core' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ( $query->max_num_pages > 1 ) : ?>
                    <div class="bbc-pagination">
                        <?php
                        echo paginate_links( array(
                            'base' => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
                            'format' => '?paged=%#%',
                            'current' => max( 1, get_query_var( 'paged' ) ),
                            'total' => $query->max_num_pages,
                            'prev_text' => __( '← Previous', 'boat-booking-core' ),
                            'next_text' => __( 'Next →', 'boat-booking-core' ),
                        ) );
                        ?>
                    </div>
                <?php endif; ?>

                <?php wp_reset_postdata(); ?>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>
