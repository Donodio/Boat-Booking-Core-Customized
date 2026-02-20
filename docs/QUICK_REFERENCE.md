# Quick Reference for Theme Developers

## Check if Plugin is Active
```php
if ( function_exists( 'boat_booking_core' ) ) {
    // Safe to use plugin functions
}
```

## Display Boat Information

### Price
```php
// Display day price
echo bbc_get_price( get_the_ID(), 'day' );

// Check if price exists
if ( $price = bbc_get_price( get_the_ID(), 'hour' ) ) {
    echo 'Hourly: ' . $price;
}
```

### Location
```php
if ( $location = bbc_get_location( get_the_ID() ) ) {
    echo '<span class="location">' . esc_html( $location ) . '</span>';
}
```

### Guests
```php
$max_guests = bbc_get_max_guests( get_the_ID() );
if ( $max_guests ) {
    echo 'Max ' . $max_guests . ' guests';
}
```

### Boat Type
```php
echo bbc_get_boat_type( get_the_ID() );
```

### Gallery
```php
$images = bbc_get_gallery( get_the_ID(), 5 ); // Get 5 images
foreach ( $images as $image ) {
    echo '<img src="' . esc_url( $image ) . '">';
}
```

### Features
```php
if ( bbc_has_captain( get_the_ID() ) ) {
    echo 'Captain included';
}

if ( bbc_has_fuel_included( get_the_ID() ) ) {
    echo 'Fuel included';
}
```

### Specifications
```php
$specs = bbc_get_specs( get_the_ID() );
foreach ( $specs as $key => $value ) {
    echo ucfirst( $key ) . ': ' . esc_html( $value ) . '<br>';
}
```

## Display Booking Form

```php
// In template file
echo bbc_booking_form( get_the_ID() );

// Or using shortcode
echo do_shortcode( '[bbc_booking_form boat_id="' . get_the_ID() . '"]' );
```

## Loop Through Boats

```php
$boats = bbc_get_boats( array(
    'posts_per_page' => 6,
    'orderby' => 'date',
    'order' => 'DESC',
) );

if ( $boats->have_posts() ) :
    while ( $boats->have_posts() ) : $boats->the_post();
        // Display boat
        ?>
        <article class="my-boat-card">
            <h2><?php the_title(); ?></h2>
            <p><?php echo bbc_get_location( get_the_ID() ); ?></p>
            <p class="price"><?php echo bbc_get_price( get_the_ID(), 'day' ); ?></p>
        </article>
        <?php
    endwhile;
    wp_reset_postdata();
endif;
```

## Custom Template Structure

Create this in your theme:

```
theme/
├── boat-booking-core/
│   ├── single-boat.php          # Single boat template
│   ├── archive-boat.php         # Boat listing template
│   ├── booking-form.php         # Booking form template
│   └── content-boat.php         # Boat content partial
├── style.css
└── ...
```

## Example: Custom Single Boat Template

```php
<?php
/**
 * Template: Single Boat
 * Location: your-theme/boat-booking-core/single-boat.php
 */

get_header();

while ( have_posts() ) : the_post();
    ?>
    <article class="my-boat-single">
        <header class="boat-header">
            <h1><?php the_title(); ?></h1>
            <p class="boat-location">
                <?php echo bbc_get_location( get_the_ID() ); ?>
            </p>
        </header>
        
        <div class="boat-gallery">
            <?php 
            $images = bbc_get_gallery( get_the_ID() );
            if ( $images ) : ?>
                <img src="<?php echo esc_url( $images[0] ); ?>" alt="">
            <?php endif; ?>
        </div>
        
        <div class="boat-content">
            <?php the_content(); ?>
            
            <div class="boat-specs">
                <h3>Specifications</h3>
                <?php
                $specs = bbc_get_specs( get_the_ID() );
                foreach ( $specs as $key => $value ) :
                ?>
                    <div class="spec-row">
                        <span class="spec-label"><?php echo ucfirst( $key ); ?>:</span>
                        <span class="spec-value"><?php echo esc_html( $value ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <aside class="boat-sidebar">
            <div class="price-box">
                <span class="price"><?php echo bbc_get_price( get_the_ID(), 'day' ); ?></span>
                <span class="unit">/ day</span>
            </div>
            
            <?php echo bbc_booking_form( get_the_ID() ); ?>
        </aside>
    </article>
    <?php
endwhile;

get_footer();
```

## CSS Override Examples

```css
/* Your theme's style.css */

/* Override primary color */
:root {
    --bbc-primary-color: #your-color;
    --bbc-secondary-color: #your-secondary;
    --bbc-accent-color: #your-accent;
}

/* Override boat card */
.bbc-boat-card {
    border-radius: 0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

/* Override price display */
.bbc-price-amount {
    font-size: 48px;
    font-weight: 700;
}

/* Override booking form */
.bbc-booking-widget {
    background: #f9f9f9;
    padding: 30px;
}
```

## Common Issues & Solutions

### "Function not found" error
```php
// Always check if plugin is active
if ( function_exists( 'bbc_get_price' ) ) {
    echo bbc_get_price( get_the_ID(), 'day' );
}
```

### Template not overriding
1. Clear browser cache
2. Clear WordPress cache
3. Check file path: `your-theme/boat-booking-core/single-boat.php`
4. Ensure file permissions are correct (644)

### CSS not applying
1. Check CSS specificity
2. Use `!important` sparingly
3. Load your CSS after plugin CSS
4. Use browser dev tools to inspect

## Need More Help?

See `THEME_INTEGRATION.md` for complete documentation.
