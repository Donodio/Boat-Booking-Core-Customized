<?php
/**
 * Single Boat Template
 * Displays individual boat details
 */

get_header();

try {
    while (have_posts()):
        the_post();

        $boat_id = get_the_ID();

        // Efficient single-query meta retrieval
        $all_meta = get_post_custom($boat_id);

        $get_m = function ($key, $default = '') use ($all_meta) {
            $k = '_bbc_' . $key;
            return isset($all_meta[$k][0]) ? maybe_unserialize($all_meta[$k][0]) : $default;
        };

        // Get all boat meta with defaults
        $price_day = $get_m('price_day', 0);
        $price_hour = $get_m('price_hour', 0);
        $price_week = $get_m('price_week', 0);
        $boat_type = $get_m('boat_type');
        $location = $get_m('location');
        $marina_name = $get_m('marina_name');
        $max_guests = $get_m('max_guests', 12);
        $max_guests_day = $get_m('max_guests_day', $max_guests);
        $max_guests_sleep = $get_m('max_guests_sleep');
        $length = $get_m('length');
        $length_unit = $get_m('length_unit', 'ft');
        $beam = $get_m('beam');
        $draft = $get_m('draft');
        $cabins = $get_m('cabins');
        $berths = $get_m('berths');
        $bathrooms = $get_m('bathrooms');
        $crew = $get_m('crew');
        $year_built = $get_m('year_built');
        $builder = $get_m('builder');
        $model = $get_m('model');
        $captain = $get_m('captain_included');
        $fuel_included = $get_m('fuel_included');
        $security_deposit = $get_m('security_deposit');
        $gallery = $get_m('gallery', array());
        $amenities = $get_m('amenities', array());
        $condition = $get_m('condition');
        $cancellation_policy = $get_m('cancellation_policy');
        $smoking_allowed = $get_m('smoking_allowed');
        $pets_allowed = $get_m('pets_allowed');
        $children_allowed = $get_m('children_allowed');
        $rules = $get_m('rules');
        $opening_hours = $get_m('opening_hours', array());
        $day_pricing = $get_m('day_pricing', array());
        $hourly_pricing = $get_m('hourly_pricing', array());
        $daily_pricing = $get_m('daily_pricing', array());
        $weekly_pricing = $get_m('weekly_pricing', array());

        // Calculate lowest prices - SAME LOGIC AS booking-form.php
        $lowest_hourly = 0;
        $lowest_daily = 0;
        $lowest_weekly = 0;

        // 1. Calculate Lowest Hourly (same as booking-form.php)
        if (!empty($hourly_pricing) && is_array($hourly_pricing)) {
            foreach ($hourly_pricing as $month => $days) {
                if (is_array($days)) {
                    foreach ($days as $day_key => $day_data) {
                        if (empty($day_data['enabled']))
                            continue;
                        if (isset($day_data['slots']) && is_array($day_data['slots'])) {
                            foreach ($day_data['slots'] as $slot) {
                                if (isset($slot['price']) && $slot['price'] !== '') {
                                    $p = floatval($slot['price']);
                                    if ($lowest_hourly === 0 || $p < $lowest_hourly)
                                        $lowest_hourly = $p;
                                }
                            }
                        }
                    }
                }
            }
        }

        // 2. Calculate Lowest Daily
        if (!empty($daily_pricing) && is_array($daily_pricing)) {
            foreach ($daily_pricing as $month => $dates) {
                if (is_array($dates)) {
                    foreach ($dates as $date => $price) {
                        $p = floatval($price);
                        if ($p > 0) {
                            if ($lowest_daily === 0 || $p < $lowest_daily)
                                $lowest_daily = $p;
                        }
                    }
                }
            }
        }

        // 3. Calculate Lowest Weekly
        $available_weeks = array();
        if (!empty($weekly_pricing) && is_array($weekly_pricing)) {
            foreach ($weekly_pricing as $month => $vals) {
                if (is_numeric($vals)) {
                    $vals = array(1 => $vals);
                }
                if (is_array($vals)) {
                    foreach ($vals as $wk => $p) {
                        $p = floatval($p);
                        if ($p > 0) {
                            if (!isset($available_weeks[$wk]) || $p < $available_weeks[$wk]) {
                                $available_weeks[$wk] = $p;
                            }
                        }
                    }
                }
            }
        }
        $lowest_weekly = isset($available_weeks[1]) ? $available_weeks[1] : (count($available_weeks) > 0 ? min($available_weeks) : 0);

        // Determine which price to show - prioritize hourly, then daily, then weekly
        $lowest_price = $lowest_hourly ?: ($lowest_daily ?: $lowest_weekly);

        // Video URL for embed
        $video_url = $get_m('video_url');
        $video_embed = '';
        if ($video_url) {
            // YouTube - extract video ID, use privacy-enhanced mode, hide ALL overlays
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches)) {
                $video_id = $matches[1];
                $video_embed = '<iframe width="100%" height="360" src="https://www.youtube-nocookie.com/embed/' . esc_attr($video_id) . '?rel=0&modestbranding=1&controls=0&disablekb=1&fs=0&iv_load_policy=3&showinfo=0&cc_load_policy=0&playsinline=1" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen style="max-width: 100%; border-radius: 8px;"></iframe>';
            }
        }

        // Boat type label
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
        $boat_type_label = isset($boat_types[$boat_type]) ? $boat_types[$boat_type] : $boat_type;

        // Get hero image
        $hero_image = '';
        if (!empty($gallery) && is_array($gallery)) {
            $hero_image = wp_get_attachment_image_url($gallery[0], 'full');
        }
        if (!$hero_image && has_post_thumbnail()) {
            $hero_image = get_the_post_thumbnail_url(get_the_ID(), 'full');
        }
        ?>

        <div class="bbc-single-boat">
            <!-- Hero Header - Compact -->
            <div class="bbc-boat-hero" <?php if ($hero_image): ?>style="background-image: url('<?php echo esc_url($hero_image); ?>');" <?php endif; ?>>
                <div class="bbc-hero-overlay"></div>
                <div class="bbc-hero-content">
                    <div class="bbc-container">
                        <div class="bbc-hero-text">
                            <?php if ($boat_type_label): ?>
                                <span class="bbc-hero-type"><?php echo esc_html($boat_type_label); ?></span>
                            <?php endif; ?>
                            <h1 class="bbc-boat-name"><?php the_title(); ?></h1>
                            <?php if ($location): ?>
                                <div class="bbc-hero-location">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                        <circle cx="12" cy="10" r="3" />
                                    </svg>
                                    <?php echo esc_html($location); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="bbc-container bbc-main-content">
                <div class="bbc-single-layout">
                    <!-- Left Column -->
                    <div class="bbc-main-content-area">
                        <!-- Gallery -->
                        <?php if (!empty($gallery) || has_post_thumbnail()): ?>
                            <div class="bbc-gallery-section">
                                <div class="bbc-main-gallery">
                                    <?php
                                    $main_images = !empty($gallery) ? $gallery : (has_post_thumbnail() ? array(get_post_thumbnail_id()) : array());
                                    foreach ($main_images as $index => $image_id):
                                        $image_url = wp_get_attachment_image_url($image_id, 'large');
                                        if ($image_url): ?>
                                            <div class="bbc-gallery-slide <?php echo $index === 0 ? 'active' : ''; ?>"
                                                data-index="<?php echo $index; ?>"
                                                data-full="<?php echo esc_url(wp_get_attachment_image_url($image_id, 'full')); ?>">
                                                <img src="<?php echo esc_url($image_url); ?>" alt="<?php the_title_attribute(); ?>">
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>

                                <?php if (count($gallery) > 1): ?>
                                    <div class="bbc-gallery-thumbs">
                                        <?php foreach ($gallery as $index => $image_id):
                                            $thumb_url = wp_get_attachment_image_url($image_id, 'thumbnail');
                                            $full_url = wp_get_attachment_image_url($image_id, 'large');
                                            if ($thumb_url): ?>
                                                <div class="bbc-thumb <?php echo $index === 0 ? 'active' : ''; ?>"
                                                    data-index="<?php echo $index; ?>" data-full="<?php echo esc_url($full_url); ?>">
                                                    <img src="<?php echo esc_url($thumb_url); ?>" alt="">
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>


                        <?php
                        // Marine-themed icons
                        $info_icons = array(
                            'boat_type' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 21h20L18 10H6L2 21z"/><path d="M12 10V5"/><path d="M8 5h8v5H8z"/></svg>',
                            'length' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20M2 12l3-3m0 6l-3-3M22 12l-3-3m0 6l3-3"/></svg>',
                            'guests' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M2 20c0-4 4-6 10-6s10 2 10 6"/></svg>',
                            'cabins' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v3"/></svg>',
                            'bathrooms' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 8h10v8a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V8z"/><path d="M7 16v4M17 16v4M12 8V4"/></svg>',
                        );
                        ?>

                        <!-- Info Cards -->
                        <div class="bbc-info-cards">
                            <?php if ($boat_type_label): ?>
                                <div class="bbc-info-card">
                                    <?php echo $info_icons['boat_type']; ?>
                                    <span class="bbc-info-content">
                                        <span class="bbc-card-label"><?php _e('Type', 'boat-booking-core'); ?></span>
                                        <span class="bbc-card-value"><?php echo esc_html($boat_type_label); ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <?php if ($length): ?>
                                <div class="bbc-info-card">
                                    <?php echo $info_icons['length']; ?>
                                    <span class="bbc-info-content">
                                        <span class="bbc-card-label"><?php _e('Length', 'boat-booking-core'); ?></span>
                                        <span class="bbc-card-value"><?php echo esc_html($length . ' ' . $length_unit); ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <?php if ($max_guests): ?>
                                <div class="bbc-info-card">
                                    <?php echo $info_icons['guests']; ?>
                                    <span class="bbc-info-content">
                                        <span class="bbc-card-label"><?php _e('Guests', 'boat-booking-core'); ?></span>
                                        <span class="bbc-card-value"><?php echo esc_html($max_guests); ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <?php if ($cabins): ?>
                                <div class="bbc-info-card">
                                    <?php echo $info_icons['cabins']; ?>
                                    <span class="bbc-info-content">
                                        <span class="bbc-card-label"><?php _e('Cabins', 'boat-booking-core'); ?></span>
                                        <span class="bbc-card-value"><?php echo esc_html($cabins); ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <?php if ($bathrooms): ?>
                                <div class="bbc-info-card">
                                    <?php echo $info_icons['bathrooms']; ?>
                                    <span class="bbc-info-content">
                                        <span class="bbc-card-label"><?php _e('Bathrooms', 'boat-booking-core'); ?></span>
                                        <span class="bbc-card-value"><?php echo esc_html($bathrooms); ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="bbc-content-section">
                            <h2 class="bbc-section-title"><?php _e('About This Boat', 'boat-booking-core'); ?></h2>
                            <div class="bbc-description">
                                <?php the_content(); ?>
                            </div>
                        </div>

                        <!-- Amenities -->
                        <?php if (!empty($amenities)): ?>
                            <?php
                            $amenity_data = array(
                                'gps' => array('label' => __('GPS/Chart Plotter', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>', 'category' => 'navigation'),
                                'radar' => array('label' => __('Radar', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>', 'category' => 'navigation'),
                                'autopilot' => array('label' => __('Autopilot', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83"/></svg>', 'category' => 'navigation'),
                                'vhf_radio' => array('label' => __('VHF Radio', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M10 20v-6h4l3-4v10"/></svg>', 'category' => 'navigation'),
                                'depth_sounder' => array('label' => __('Depth Sounder', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20M12 2v20M4 6l8 12M20 6L12 18"/></svg>', 'category' => 'navigation'),
                                'wind_instrument' => array('label' => __('Wind Instrument', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12"/></svg>', 'category' => 'navigation'),
                                'compass' => array('label' => __('Compass', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="12 2 15 12 12 22 9 12"/></svg>', 'category' => 'navigation'),
                                'ac' => array('label' => __('Air Conditioning', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v8M12 18v4M4 9h8M4 15h8M2 12h4M18 12h4M6 6l6 6M18 6l-6 6"/></svg>', 'category' => 'comfort'),
                                'heating' => array('label' => __('Heating', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22c4.97 0 9-4.03 9-9 0-4.97-9-13-9-13S3 9.03 3 14c0 4.97 4.03 9 9 9z"/><path d="M8 10a4 4 0 0 1 8 0"/></svg>', 'category' => 'comfort'),
                                'generator' => array('label' => __('Generator', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>', 'category' => 'comfort'),
                                'hot_water' => array('label' => __('Hot Water', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2c-2 3-2 5 2 7 0 0-2 2-2 4 0 2.5 4 4 4 4M5 21a7.5 7.5 0 0 1 14 0"/></svg>', 'category' => 'comfort'),
                                'jacuzzi' => array('label' => __('Jacuzzi', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M9 12h6M12 9v6"/></svg>', 'category' => 'comfort'),
                                'shower' => array('label' => __('Outdoor Shower', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v12M5 21l7-6 7 6M7 5h10"/></svg>', 'category' => 'comfort'),
                                'sun_bed' => array('label' => __('Sun Bed', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 6V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg>', 'category' => 'comfort'),
                                'bimini' => array('label' => __('Bimini Top', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18h18M3 18v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6"/></svg>', 'category' => 'comfort'),
                                'tv' => array('label' => __('TV/DVD', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M8 14h8M12 10v4"/></svg>', 'category' => 'entertainment'),
                                'wifi' => array('label' => __('WiFi', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.5 8.5a6 6 0 0 1 7 0"/></svg>', 'category' => 'entertainment'),
                                'sound_system' => array('label' => __('Sound System', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5L6 9H2v6h4l5 4V5zM19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>', 'category' => 'entertainment'),
                                'speakers' => array('label' => __('Exterior Speakers', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M19 10v4a5 5 0 0 1-5 5M2 10v4a5 5 0 0 0 5 5"/></svg>', 'category' => 'entertainment'),
                                'kayak' => array('label' => __('Kayak', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 20h18M7 20v-8l5-5 3 3v5"/></svg>', 'category' => 'water_toys'),
                                'paddleboard' => array('label' => __('Paddleboard', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="8" width="20" height="8" rx="2"/><path d="M10 4v4"/></svg>', 'category' => 'water_toys'),
                                'snorkel_gear' => array('label' => __('Snorkeling Gear', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a5 5 0 0 0-5 5v6a5 5 0 0 0 10 0V7a5 5 0 0 0-5-5z"/><path d="M8 16h8M10 16v4"/></svg>', 'category' => 'water_toys'),
                                'fishing_gear' => array('label' => __('Fishing Gear', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6M9 10l3 6M15 10l-3 6M4 14v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg>', 'category' => 'water_toys'),
                                'tender' => array('label' => __('Dinghy', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 21a8 8 0 0 1 13.292-6M5 21V9h14v12"/></svg>', 'category' => 'water_toys'),
                                'jet_ski' => array('label' => __('Jet Ski', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18h18M6 18V8a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v10"/></svg>', 'category' => 'water_toys'),
                                'water_ski' => array('label' => __('Water Skis', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20h16M9 20v-8l3-6M15 20v-4l-3-6"/></svg>', 'category' => 'water_toys'),
                                'tube' => array('label' => __('Tube', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg>', 'category' => 'water_toys'),
                                'seabob' => array('label' => __('Sea Bob', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="8" rx="8" ry="4"/><path d="M4 12v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg>', 'category' => 'water_toys'),
                                'kitchen' => array('label' => __('Kitchen/Galley', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20M21 6H3a2 2 0 0 0-2 2v10"/></svg>', 'category' => 'kitchen'),
                                'refrigerator' => array('label' => __('Refrigerator', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M2 8h20M8 8V4h8v4"/></svg>', 'category' => 'kitchen'),
                                'microwave' => array('label' => __('Microwave', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M8 8h8M8 12h4"/></svg>', 'category' => 'kitchen'),
                                'coffee_maker' => array('label' => __('Coffee Maker', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V8z"/><path d="M6 8V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/></svg>', 'category' => 'kitchen'),
                                'stove' => array('label' => __('Stove', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><circle cx="8" cy="10" r="2"/><circle cx="16" cy="10" r="2"/><circle cx="8" cy="16" r="2"/><circle cx="16" cy="16" r="2"/></svg>', 'category' => 'kitchen'),
                                'ice_maker' => array('label' => __('Ice Maker', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v10M6 6l6 12M12 18l6-12M6 12l6 6"/></svg>', 'category' => 'kitchen'),
                                'bbq' => array('label' => __('BBQ/Grill', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h18M5 10V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v4M6 14v4a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-4"/></svg>', 'category' => 'kitchen'),
                                'freezer' => array('label' => __('Freezer', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><path d="M2 8h20M8 8V4h8v4"/></svg>', 'category' => 'kitchen'),
                                'dishwasher' => array('label' => __('Dishwasher', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 10h12M6 14h12"/></svg>', 'category' => 'kitchen'),
                                'bath_towels' => array('label' => __('Bath Towels', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="6" width="16" height="12" rx="2"/><path d="M4 6V4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v2"/></svg>', 'category' => 'other'),
                                'bed_linen' => array('label' => __('Bed Linen', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h20M2 16h20M6 8v8M10 8v8M14 8v8M18 8v8"/></svg>', 'category' => 'other'),
                                'soft_drinks' => array('label' => __('Soft Drinks', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 10h14M5 14h14M12 2v12"/></svg>', 'category' => 'other'),
                                'ice' => array('label' => __('Ice', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v10M6 6l6 12M12 18l6-12"/></svg>', 'category' => 'other'),
                                'safety_equipment' => array('label' => __('Safety Equipment', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>', 'category' => 'other'),
                                'life_jackets' => array('label' => __('Life Jackets', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12a8 8 0 0 1 16 0M12 4v16"/></svg>', 'category' => 'other'),
                                'first_aid' => array('label' => __('First Aid Kit', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 12h6M12 9v6"/></svg>', 'category' => 'other'),
                                'anchor' => array('label' => __('Anchor', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="5" r="3"/><path d="M12 8v8M8 20h8M5 8l7-4 7 4"/></svg>', 'category' => 'other'),
                                'swim_platform' => array('label' => __('Swim Platform', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 14h18M2 14a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2"/></svg>', 'category' => 'other'),
                                'swim_ladder' => array('label' => __('Swim Ladder', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M10 4v16M16 4v16M20 8l-4 8-4-8"/></svg>', 'category' => 'other'),
                                'spare_anchor' => array('label' => __('Spare Anchor', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="5" r="3"/><path d="M12 8v8"/></svg>', 'category' => 'other'),
                                'spare_fuel' => array('label' => __('Spare Fuel', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 22h18M6 22V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/></svg>', 'category' => 'other'),
                                'bin' => array('label' => __('Bin', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>', 'category' => 'other'),
                                'dining_table' => array('label' => __('Dining Table', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="8" width="18" height="8" rx="1"/><path d="M6 8V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg>', 'category' => 'other'),
                                'bluetooth' => array('label' => __('Bluetooth', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5L6 9H2v6h4l5 4V5zM19 8l-4 8-4-8"/></svg>', 'category' => 'other'),
                                'usb' => array('label' => __('USB Ports', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9 9v6h6"/></svg>', 'category' => 'other'),
                                'diving_mask' => array('label' => __('Diving Mask', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>', 'category' => 'other'),
                                'fish_finder' => array('label' => __('Fish Finder', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20M12 2v20M4 6l8 12M20 6L12 18"/></svg>', 'category' => 'other'),
                                'anchor_chain' => array('label' => __('Anchor Chain', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8" cy="12" r="3"/><circle cx="16" cy="12" r="3"/><circle cx="12" cy="6" r="3"/><circle cx="12" cy="18" r="3"/></svg>', 'category' => 'other'),
                                'electric_winch' => array('label' => __('Electric Winch', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="6"/><path d="M12 8v8M8 12h8"/></svg>', 'category' => 'other'),
                                'gps_plotter' => array('label' => __('GPS Plotter', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>', 'category' => 'navigation'),
                                'satellite_phone' => array('label' => __('Satellite Phone', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>', 'category' => 'navigation'),
                                'transom_shower' => array('label' => __('Transom Shower', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v12M5 21l7-6 7 6M7 5h10"/></svg>', 'category' => 'comfort'),
                                'flybridge' => array('label' => __('Flybridge', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18l9-7 9 7M5 21v-8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v8"/></svg>', 'category' => 'comfort'),
                                'crew' => array('label' => __('Crew Available', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>', 'category' => 'other'),
                                'fuel_included' => array('label' => __('Fuel Included', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 22h18M6 22V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/></svg>', 'category' => 'other'),
                                'skipper' => array('label' => __('Skipper Included', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>', 'category' => 'other'),
                                'hair_dryer' => array('label' => __('Hair Dryer', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2c-2 3-2 5 2 7 0 0-2 2-2 4 0 2.5 4 4 4 4"/></svg>', 'category' => 'comfort'),
                                'washing_machine' => array('label' => __('Washing Machine', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><circle cx="12" cy="12" r="6"/><path d="M12 8v8"/></svg>', 'category' => 'other'),
                                'dryer' => array('label' => __('Dryer', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2"/><circle cx="12" cy="12" r="6"/><path d="M12 8v8"/></svg>', 'category' => 'other'),
                                'grill' => array('label' => __('Grill', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10h18M5 10V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v4"/></svg>', 'category' => 'kitchen'),
                                'outsideshower' => array('label' => __('Outside Shower', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v12M5 21l7-6 7 6"/></svg>', 'category' => 'comfort'),
                                'teak' => array('label' => __('Teak Deck', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="1"/><path d="M2 8h20M6 8v8M10 8v8M14 8v8M18 8v8"/></svg>', 'category' => 'other'),
                                'airconditioning' => array('label' => __('Air Conditioning', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v8M12 18v4M4 9h8M4 15h8M2 12h4M18 12h4M6 6l6 6M18 6l-6 6"/></svg>', 'category' => 'comfort'),
                                'satnav' => array('label' => __('Satellite Navigation', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>', 'category' => 'navigation'),
                                'bow_thruster' => array('label' => __('Bow Thruster', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6M12 22v6M4.93 4.93l4.24 4.24M14.83 14.83l4.24 4.24M2 12h6M22 12h6M4.93 19.07l4.24-4.24M14.83 9.17l4.24-4.24"/></svg>', 'category' => 'navigation'),
                                'stern_thruster' => array('label' => __('Stern Thruster', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v6M12 22v6M4.93 4.93l4.24 4.24M14.83 14.83l4.24 4.24M2 12h6M22 12h6"/></svg>', 'category' => 'navigation'),
                                'autopilot' => array('label' => __('Autopilot', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83"/></svg>', 'category' => 'navigation'),
                                'chartplotter' => array('label' => __('Chart Plotter', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>', 'category' => 'navigation'),
                                'samsungtv' => array('label' => __('Smart TV', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M8 14h8M12 10v4"/></svg>', 'category' => 'entertainment'),
                                'mp3' => array('label' => __('MP3 Player', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>', 'category' => 'entertainment'),
                                'cdplayer' => array('label' => __('CD Player', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/><path d="M12 3v4"/></svg>', 'category' => 'entertainment'),
                                'hydraulic' => array('label' => __('Hydraulic Bathing Platform', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 14h18M2 14a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2"/></svg>', 'category' => 'other'),
                                'aircon' => array('label' => __('Air Conditioning', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v8M12 18v4M4 9h8M4 15h8M2 12h4M18 12h4M6 6l6 6M18 6l-6 6"/></svg>', 'category' => 'comfort'),
                                'radararch' => array('label' => __('Radar Arch', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18h18M3 18v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8"/></svg>', 'category' => 'navigation'),
                                'holdingtank' => array('label' => __('Holding Tank', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h12"/></svg>', 'category' => 'other'),
                                'watermaker' => array('label' => __('Water Maker', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2c-2 3-2 5 2 7 0 0-2 2-2 4 0 2.5 4 4 4 4M12 2v6"/></svg>', 'category' => 'other'),
                                'inverter' => array('label' => __('Inverter', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>', 'category' => 'other'),
                                'solarpanel' => array('label' => __('Solar Panels', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 6v6"/></svg>', 'category' => 'other'),
                                'gennaker' => array('label' => __('Gennaker', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20L20 4"/></svg>', 'category' => 'water_toys'),
                                'spinnaker' => array('label' => __('Spinnaker', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4v16M4 8l8-4 8 4M4 16l8 4 8-4"/></svg>', 'category' => 'water_toys'),
                                'electricanchor' => array('label' => __('Electric Anchor', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="5" r="3"/><path d="M12 8v8M8 20h8"/></svg>', 'category' => 'other'),
                                'cockpittable' => array('label' => __('Cockpit Table', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="8" width="18" height="8" rx="1"/><path d="M6 8V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/></svg>', 'category' => 'other'),
                                'cushion' => array('label' => __('Cushions', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/></svg>', 'category' => 'comfort'),
                                'cd' => array('label' => __('CD Player', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg>', 'category' => 'entertainment'),
                                'dinghy_engine' => array('label' => __('Dinghy with Engine', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 21a8 8 0 0 1 13.292-6"/></svg>', 'category' => 'water_toys'),
                                'outboard' => array('label' => __('Outboard Engine', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>', 'category' => 'other'),
                                'canon' => array('label' => __('Cannon', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 16V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v10"/></svg>', 'category' => 'water_toys'),
                                'bath' => array('label' => __('Bath', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16a1 1 0 0 1 1 1v3a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-3a1 1 0 0 1 1-1z"/></svg>', 'category' => 'comfort'),
                                'toilet' => array('label' => __('Toilet', 'boat-booking-core'), 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8h12M6 8v8a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V8M6 16v4M18 16v4"/></svg>', 'category' => 'comfort'),
                            );

                            $categories = array(
                                'navigation' => __('Navigation & Electronics', 'boat-booking-core'),
                                'comfort' => __('Comfort & Climate', 'boat-booking-core'),
                                'entertainment' => __('Entertainment', 'boat-booking-core'),
                                'water_toys' => __('Water Toys & Activities', 'boat-booking-core'),
                                'kitchen' => __('Kitchen & Galley', 'boat-booking-core'),
                            );

                            $grouped_amenities = array();
                            foreach ($amenities as $amenity) {
                                if (isset($amenity_data[$amenity])) {
                                    $cat = $amenity_data[$amenity]['category'];
                                    if (!isset($grouped_amenities[$cat])) {
                                        $grouped_amenities[$cat] = array();
                                    }
                                    $grouped_amenities[$cat][$amenity] = $amenity_data[$amenity];
                                } else {
                                    if (!isset($grouped_amenities['other'])) {
                                        $grouped_amenities['other'] = array();
                                    }
                                    $grouped_amenities['other'][$amenity] = array(
                                        'label' => ucfirst(str_replace('_', ' ', $amenity)),
                                        'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg>',
                                        'category' => 'other',
                                    );
                                }
                            }
                            ?>

                            <?php foreach ($grouped_amenities as $cat_key => $cat_amenities): ?>
                                <div class="bbc-content-section">
                                    <h2 class="bbc-section-title">
                                        <?php echo esc_html($categories[$cat_key] ?? __('Other Features', 'boat-booking-core')); ?>
                                    </h2>
                                    <div class="bbc-amenities-grid bbc-amenities-grid-fixed">
                                        <?php foreach ($cat_amenities as $amenity => $data): ?>
                                            <div class="bbc-amenity-item">
                                                <?php echo $data['icon']; ?>
                                                <span><?php echo esc_html($data['label']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Video Section -->
                        <?php if ($video_embed): ?>
                            <div class="bbc-content-section bbc-video-tour-section">
                                <h2 class="bbc-section-title"><?php _e('Video Tour', 'boat-booking-core'); ?></h2>
                                <div class="bbc-video-container">
                                    <?php echo $video_embed; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Specifications -->
                        <div class="bbc-content-section">
                            <h2 class="bbc-section-title"><?php _e('Specifications', 'boat-booking-core'); ?></h2>
                            <div class="bbc-specs-grid">
                                <div class="bbc-specs-column">
                                    <?php if ($builder): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Builder', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($builder); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($model): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Model', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($model); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($year_built): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Year Built', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($year_built); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($beam): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Beam', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($beam); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="bbc-specs-column">
                                    <?php if ($draft): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Draft', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($draft); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($berths): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Berths', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($berths); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($crew): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Crew', 'boat-booking-core'); ?></span>
                                            <span class="bbc-spec-value"><?php echo esc_html($crew); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($condition): ?>
                                        <div class="bbc-spec-row">
                                            <span class="bbc-spec-name"><?php _e('Condition', 'boat-booking-core'); ?></span>
                                            <span
                                                class="bbc-spec-value"><?php echo esc_html(ucfirst(str_replace('_', ' ', $condition))); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <!-- Policies & Rules -->
                        <?php
                        $has_policies = $cancellation_policy || $smoking_allowed || $pets_allowed || $children_allowed || $rules;
                        if ($has_policies): ?>
                            <div class="bbc-content-section">
                                <h2 class="bbc-section-title"><?php _e('Policies & Rules', 'boat-booking-core'); ?></h2>
                                <div class="bbc-specs-grid bbc-policies-grid">
                                    <div class="bbc-specs-column">
                                        <?php if ($cancellation_policy): ?>
                                            <div class="bbc-spec-row">
                                                <span class="bbc-spec-name"><?php _e('Cancellation', 'boat-booking-core'); ?></span>
                                                <span
                                                    class="bbc-spec-value"><?php echo esc_html(ucfirst($cancellation_policy)); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($smoking_allowed): ?>
                                            <div class="bbc-spec-row">
                                                <span class="bbc-spec-name"><?php _e('Smoking', 'boat-booking-core'); ?></span>
                                                <span
                                                    class="bbc-spec-value"><?php echo esc_html($smoking_allowed === 'outside_only' ? 'Outside Only' : ucfirst($smoking_allowed)); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bbc-specs-column">
                                        <?php if ($pets_allowed): ?>
                                            <div class="bbc-spec-row">
                                                <span class="bbc-spec-name"><?php _e('Pets', 'boat-booking-core'); ?></span>
                                                <span class="bbc-spec-value"><?php echo esc_html(ucfirst($pets_allowed)); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($children_allowed): ?>
                                            <div class="bbc-spec-row">
                                                <span class="bbc-spec-name"><?php _e('Children', 'boat-booking-core'); ?></span>
                                                <span class="bbc-spec-value"><?php echo esc_html(ucfirst($children_allowed)); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($rules): ?>
                                    <div class="bbc-house-rules-card">
                                        <h3 class="bbc-rules-subtitle"><?php _e('House Rules', 'boat-booking-core'); ?></h3>
                                        <div class="bbc-rules-content">
                                            <?php echo nl2br(esc_html($rules)); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Operating Hours -->
                        <?php if (!empty($opening_hours)): ?>
                            <div class="bbc-content-section bbc-hours-section">
                                <h2 class="bbc-section-title"><?php _e('Operating Hours', 'boat-booking-core'); ?></h2>
                                <div class="bbc-hours-grid bbc-sleek-hours">
                                    <?php
                                    $day_labels = array('monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday');
                                    foreach ($day_labels as $day_key => $day_label):
                                        $hours = isset($opening_hours[$day_key]) ? $opening_hours[$day_key] : null;
                                        if ($hours):
                                            $is_closed = empty($hours['enabled']);
                                            ?>
                                            <div class="bbc-hours-card <?php echo $is_closed ? 'bbc-hours-closed' : ''; ?>">
                                                <div class="bbc-hours-day-name"><?php echo esc_html($day_label); ?></div>
                                                <div class="bbc-hours-time-status">
                                                    <?php if (!$is_closed): ?>
                                                        <span class="bbc-time-range"><?php echo esc_html($hours['open']); ?> –
                                                            <?php echo esc_html($hours['close']); ?></span>
                                                    <?php else: ?>
                                                        <span class="bbc-closed-label"><?php _e('Closed', 'boat-booking-core'); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endif;
                                    endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right Column - Booking Sidebar -->
                    <aside class="bbc-booking-sidebar">
                        <div class="bbc-booking-card" id="bbc-booking-card">
                            <!-- Pricing Summary -->
                            <div class="bbc-price-header">
                                <div class="bbc-price-main">
                                    <span class="bbc-price-from"><?php _e('from', 'boat-booking-core'); ?></span>
                                    <span class="bbc-price-amount">$<?php echo number_format($lowest_price); ?></span>
                                </div>

                                <!-- Compact Info Line: Security Deposit, Guests, Check-in, Check-out -->
                                <div class="bbc-compact-info">
                                    <?php if ($security_deposit): ?>
                                        <span class="bbc-compact-item">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                            </svg>
                                            Deposit: $<?php echo number_format($security_deposit); ?>
                                        </span>
                                        <span class="bbc-compact-sep">|</span>
                                    <?php endif; ?>
                                    <?php if ($max_guests_day): ?>
                                        <span class="bbc-compact-item">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                            </svg>
                                            <?php echo $max_guests_day; ?> guests
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($check_in = get_post_meta($boat_id, '_bbc_check_in_time', true)): ?>
                                        <?php if ($max_guests_day || $security_deposit): ?><span class="bbc-compact-sep">|</span><?php endif; ?>
                                        <span class="bbc-compact-item">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10" />
                                                <polyline points="12 6 12 12 16 14" />
                                            </svg>
                                            In: <?php echo esc_html($check_in); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($check_out = get_post_meta($boat_id, '_bbc_check_out_time', true)): ?>
                                        <?php if ($max_guests_day || $check_in || $security_deposit): ?><span class="bbc-compact-sep">|</span><?php endif; ?>
                                        <span class="bbc-compact-item">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10" />
                                                <polyline points="12 6 12 12 16 14" />
                                            </svg>
                                            Out: <?php echo esc_html($check_out); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="bbc-booking-features">
                                <?php if ($captain === 'yes'): ?>
                                    <div class="bbc-feature-item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                            <circle cx="12" cy="7" r="4" />
                                        </svg>
                                        <?php _e('Captain Included', 'boat-booking-core'); ?>
                                    </div>
                                <?php elseif ($captain === 'optional'): ?>
                                    <div class="bbc-feature-item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                            <circle cx="12" cy="7" r="4" />
                                        </svg>
                                        <?php _e('Captain Available', 'boat-booking-core'); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($fuel_included === 'yes'): ?>
                                    <div class="bbc-feature-item">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2">
                                            <path d="M3 22h18M6 22V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16" />
                                            <path d="M6 12h12" />
                                        </svg>
                                        <?php _e('Fuel Included', 'boat-booking-core'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Booking Form Directly in Sidebar -->
                            <div class="bbc-booking-form-container">
                                <?php
                                try {
                                    echo do_shortcode('[bbc_booking_form boat_id="' . $boat_id . '"]');
                                } catch (Exception $e) {
                                    echo '<p class="bbc-error">Booking form is temporarily unavailable.</p>';
                                }
                                ?>
                            </div>

                            <div class="bbc-inquiry-note">
                                <?php _e('Free cancellation up to 48 hours before departure', 'boat-booking-core'); ?>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Gallery thumbnail click functionality
                document.querySelectorAll('.bbc-thumb').forEach(function (thumb) {
                    thumb.addEventListener('click', function () {
                        var fullSrc = this.getAttribute('data-full');
                        var index = this.getAttribute('data-index');
                        var activeSlide = document.querySelector('.bbc-gallery-slide.active');
                        if (activeSlide && fullSrc) {
                            var mainImg = activeSlide.querySelector('img');
                            if (mainImg) {
                                mainImg.src = fullSrc;
                            }
                        }
                        // Update active states
                        document.querySelectorAll('.bbc-thumb').forEach(function (t) { t.classList.remove('active'); });
                        this.classList.add('active');
                        document.querySelectorAll('.bbc-gallery-slide').forEach(function (s) { s.classList.remove('active'); });
                        var targetSlide = document.querySelector('.bbc-gallery-slide[data-index="' + index + '"]');
                        if (targetSlide) { targetSlide.classList.add('active'); }
                    });
                });
            });
        </script>

        <?php
    endwhile;

} catch (Exception $e) {
    echo '<div class="bbc-error">Unable to load boat details. Please try again later.</div>';
    error_log('Boat Booking Core Template Error: ' . $e->getMessage());
}
?>

<?php get_footer(); ?>