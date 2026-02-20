# Boat Booking Core - Architecture & Theme Integration Guide

## Safe Architecture Principles

This plugin is designed with safety and compatibility in mind:

### 1. **Namespace Isolation**
- All classes use the `BoatBookingCore\` namespace
- Prevents class name conflicts with other plugins

### 2. **Defensive Programming**
- All code wrapped in `class_exists()` and `function_exists()` checks
- Try-catch blocks prevent fatal errors
- Graceful fallbacks when dependencies are missing

### 3. **Singleton Pattern**
- Main plugin class uses singleton pattern to prevent multiple instances
- Prevents memory leaks and conflicts

### 4. **Safe Autoloading**
- Custom autoloader with namespace prefix checking
- Only loads BoatBookingCore classes
- Won't interfere with other autoloaders

### 5. **Error Handling**
- All critical operations wrapped in try-catch blocks
- Errors logged to debug log instead of breaking the site
- Silent failures where appropriate to prevent user-facing errors

## Theme Integration

### Template Hierarchy

The plugin follows WordPress template hierarchy standards. Themes can override any plugin template by creating files in the theme directory:

```
your-theme/
├── boat-booking-core/
│   ├── single-boat.php          # Single boat page
│   ├── archive-boat.php         # Boat archive page
│   ├── booking-form.php         # Booking form template
│   └── content-boat.php         # Boat content partial
```

### Template Override Priority

1. **Theme templates** (highest priority)
   - `your-theme/boat-booking-core/{template}.php`
   - `your-theme/{template}.php`

2. **Plugin templates** (fallback)
   - `plugins/boat-booking-core/templates/{template}.php`

### Available Template Hooks

#### Filters

```php
// Filter the single boat template
add_filter( 'single_template', 'my_theme_single_boat_template', 10, 3 );

// Filter the archive template
add_filter( 'archive_template', 'my_theme_archive_boat_template', 10, 3 );

// Filter the booking form template path
add_filter( 'bbc_booking_form_template', 'my_theme_booking_form_template' );
```

#### Actions

```php
// Before booking form
add_action( 'bbc_before_booking_form', 'my_theme_before_booking_form', 10, 1 );

// After booking form
add_action( 'bbc_after_booking_form', 'my_theme_after_booking_form', 10, 1 );

// Before boat content
add_action( 'bbc_before_boat_content', 'my_theme_before_boat_content' );

// After boat content
add_action( 'bbc_after_boat_content', 'my_theme_after_boat_content' );
```

### Custom Templates in Your Theme

#### Example: Custom Single Boat Template

Create `your-theme/boat-booking-core/single-boat.php`:

```php
<?php
/**
 * Custom Single Boat Template
 * Copy this to your-theme/boat-booking-core/single-boat.php
 */
get_header();

while ( have_posts() ) :
    the_post();
    
    // Your custom layout here
    ?>
    <article class="my-custom-boat">
        <h1><?php the_title(); ?></h1>
        
        <!-- Custom content -->
        <div class="my-custom-content">
            <?php the_content(); ?>
        </div>
        
        <!-- Include booking form -->
        <?php echo do_shortcode( '[bbc_booking_form boat_id="' . get_the_ID() . '"]' ); ?>
    </article>
    <?php
endwhile;

get_footer();
```

#### Example: Custom Booking Form

Create `your-theme/boat-booking-core/booking-form.php`:

```php
<?php
/**
 * Custom Booking Form Template
 * Variables available: $boat_id, $price_hour, $price_day, $price_week, $max_guests, $widget_id
 */
?>
<div class="my-custom-booking-form" id="<?php echo esc_attr( $widget_id ); ?>">
    <!-- Your custom form HTML -->
    <form class="my-booking-form">
        <!-- Custom fields -->
    </form>
</div>
```

### CSS Customization

#### Override Plugin Styles

```css
/* In your theme's style.css */

/* Override boat card styles */
.bbc-boat-card {
    border-radius: 0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

/* Override price styling */
.bbc-price-amount {
    font-size: 48px;
    color: #your-color;
}

/* Override booking form */
.bbc-booking-widget {
    background: #your-background;
}
```

#### CSS Variables

The plugin uses CSS variables for easy customization:

```css
:root {
    --bbc-primary-color: #2271b1;
    --bbc-secondary-color: #135e96;
    --bbc-accent-color: #00a0d2;
    --bbc-border-radius: 8px;
    --bbc-font-heading: 'Playfair Display', Georgia, serif;
    --bbc-font-body: 'Inter', sans-serif;
}

/* Override in your theme */
:root {
    --bbc-primary-color: #your-primary-color;
    --bbc-secondary-color: #your-secondary-color;
    --bbc-accent-color: #your-accent-color;
}
```

### Functions for Theme Developers

#### Get Template Path

```php
// Get the path to a template (checks theme first, then plugin)
$template_path = boat_booking_core()->get_template_path( 'booking-form.php' );
```

#### Load Template Part

```php
// Load a template part (with theme override support)
boat_booking_core()->get_template_part( 'content', 'boat', array(
    'boat_id' => get_the_ID(),
) );
```

#### Check if Plugin is Active

```php
// Safe way to check if plugin is active
if ( function_exists( 'boat_booking_core' ) ) {
    // Plugin is active, safe to use
}
```

### JavaScript Integration

The plugin exposes safe global functions:

```javascript
// Format price
var formatted = window.bbcFormatPrice(1500, '$'); // Returns "$1,500.00"

// Calculate duration
var duration = window.bbcCalculateDuration('2024-01-01', '2024-01-03');
```

### Shortcodes

```php
// Booking form shortcode
[bbc_booking_form boat_id="123"]

// In PHP
echo do_shortcode( '[bbc_booking_form boat_id="' . get_the_ID() . '"]' );
```

## Database Safety

### Tables Created
- `wp_bbc_bookings` - Booking records
- `wp_bbc_availability` - Availability calendar
- `wp_bbc_reviews` - Boat reviews

### Safe Database Operations
- All queries use `$wpdb->prepare()`
- SQL syntax compatible with MySQL and SQLite
- Automatic table creation on activation
- Safe schema updates

## Best Practices for Theme Integration

1. **Always use theme templates** instead of modifying plugin files
2. **Use CSS variables** for easy color customization
3. **Hook into actions/filters** instead of modifying templates when possible
4. **Check for plugin existence** before using plugin functions
5. **Test on staging** before deploying to production

## Troubleshooting

### Critical Error
If you see "There has been a critical error":
1. Check the debug log: `wp-content/debug.log`
2. Disable other plugins to identify conflicts
3. Switch to a default theme to rule out theme issues
4. Ensure all plugin files are present and not corrupted

### Template Not Overriding
1. Clear browser cache
2. Clear WordPress cache (if using caching plugin)
3. Check file permissions on theme files
4. Ensure template is in correct location: `your-theme/boat-booking-core/`

### CSS Not Loading
1. Check if assets are enqueued (view page source)
2. Check for JavaScript errors in console
3. Ensure jQuery is loaded
4. Check for plugin conflicts

## Support

For issues or questions:
1. Check the debug log first
2. Disable all other plugins and test
3. Switch to default theme and test
4. Contact support with error messages from debug log
