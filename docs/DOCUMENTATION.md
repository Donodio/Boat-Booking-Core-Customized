# Boat Booking Core - Complete Documentation

## Table of Contents
1. [Installation & Setup](#installation--setup)
2. [Configuration Guide](#configuration-guide)
3. [Managing Boats](#managing-boats)
4. [Payment Gateways](#payment-gateways)
5. [Time Slots](#time-slots)
6. [iCal Integration](#ical-integration)
7. [Email Notifications](#email-notifications)
8. [Shortcodes](#shortcodes)
9. [Elementor Widgets](#elementor-widgets)
10. [Customization](#customization)
11. [Troubleshooting](#troubleshooting)
12. [Developer Guide](#developer-guide)

---

## Installation & Setup

### Requirements
- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.6+ or SQLite (WordPress Playground compatible)
- SSL certificate (recommended for payments)

### Installation Steps

1. **Download the plugin** from the repository
2. **Upload to WordPress:**
   - Go to Plugins → Add New → Upload Plugin
   - Select `boat-booking-core.zip`
   - Click "Install Now"
3. **Activate the plugin**
4. **Run the setup wizard** (if prompted)
5. **Configure basic settings** (see Configuration Guide)

### Initial Configuration

After activation:
1. Go to **Bookings → Settings**
2. Set your currency
3. Configure email addresses
4. Set up payment gateways
5. Create your first boat

---

## Configuration Guide

### General Settings
**Location:** Bookings → Settings → General

| Setting | Description | Default |
|---------|-------------|---------|
| Currency | Payment currency (USD, EUR, GBP, AUD, CAD) | USD |
| Date Format | How dates are displayed | F j, Y |

### Email Settings
**Location:** Bookings → Settings → Email Notifications

| Setting | Description |
|---------|-------------|
| Admin Email | Main email for booking notifications |
| Notification Recipients | Additional emails (comma-separated) |
| From Name | Sender name for all emails |
| From Address | Sender email address |

### Payment Gateways

#### Stripe Configuration
**Location:** Bookings → Settings → Stripe

1. **Mode:** Test or Live
2. **Publishable Key:** From Stripe Dashboard
3. **Secret Key:** From Stripe Dashboard
4. **Webhook Secret:** (Optional) For webhook verification

**Stripe Webhook URL:** `https://yoursite.com/?bbc-stripe-webhook=1`

#### PayPal Configuration
**Location:** Bookings → Settings → PayPal

1. **Enable PayPal:** Check to activate
2. **Sandbox Mode:** Enable for testing
3. **PayPal Email:** Your business email address

**PayPal IPN URL:** `https://yoursite.com/?bbc-paypal-ipn=1`

---

## Managing Boats

### Adding a New Boat

1. Go to **Boats → Add New**
2. **Basic Information:**
   - Title (e.g., "Ocean Voyager 45")
   - Description
   - Boat Type (Yacht, Sailboat, etc.)
   - Year Built, Builder, Model

3. **Pricing & Booking:**
   - Hourly Rate
   - Daily Rate
   - Weekly Rate
   - Security Deposit
   - Booking Mode (Instant or Manual Approval)

4. **Specifications:**
   - Length, Beam, Draft
   - Max Speed, Cruising Speed
   - Guest Capacity
   - Cabins, Bathrooms, Berths

5. **Features & Amenities:**
   - Check all applicable features
   - Organized by category (Navigation, Comfort, Entertainment, Luxury)

6. **Location:**
   - City/Location
   - Marina Name
   - GPS Coordinates
   - Boarding Instructions

7. **Time Slots:**
   - Booking Mode Type (Flexible, Slots, Both)
   - Enable/Configure time slots

8. **Policies:**
   - Cancellation Policy
   - Check-in/Check-out Times
   - House Rules

9. **Photo Gallery:**
   - Upload multiple images
   - Drag to reorder

10. **Publish**

### Managing Bookings

**Location:** Bookings → All Bookings

**Features:**
- View all bookings in table format
- Filter by status, date, boat
- Update booking status inline
- Delete bookings
- Export to CSV

**Location:** Bookings → Calendar

**Features:**
- Visual calendar view
- See all bookings and blocks
- Color-coded by status
- Click to view details

**Location:** Bookings → Block Dates

**Features:**
- Manually block unavailable dates
- Add reason for block
- View and remove existing blocks

---

## Payment Gateways

### Available Gateways

1. **Stripe** - Credit/Debit cards
2. **PayPal** - PayPal accounts and cards
3. **Manual** - Pay on arrival

### Booking Workflow

**Instant Booking:**
1. Customer selects dates/time
2. Enters details
3. Chooses payment method
4. Completes payment
5. Booking confirmed automatically

**Manual Approval:**
1. Customer requests booking
2. Admin reviews request
3. Admin approves/rejects
4. If approved, customer pays
5. Booking confirmed after payment

### Payment Statuses

- **Unpaid:** Booking created, payment pending
- **Paid:** Payment successful
- **Pending:** Payment in progress
- **Failed:** Payment failed

---

## Time Slots

### Understanding Time Slots

Time slots allow customers to book predefined time periods instead of custom hours.

### Available Time Slots

| Slot | Default Time | Duration |
|------|--------------|----------|
| Morning | 7:00 - 12:00 | 5 hours |
| Afternoon | 13:00 - 18:00 | 5 hours |
| Full Day | 9:00 - 17:00 | 8 hours |
| Half Day (AM) | 9:00 - 13:00 | 4 hours |
| Half Day (PM) | 14:00 - 18:00 | 4 hours |

### Booking Mode Types

1. **Flexible:** Customers choose any start/end times
2. **Fixed Time Slots:** Customers choose from available slots only
3. **Both:** Customers can choose either option

### Configuring Time Slots

1. Edit a boat
2. Go to "Time Slots" meta box
3. Select "Booking Mode Type"
4. Enable desired slots
5. Customize times if needed
6. Save

### Pricing with Time Slots

- Slots 4+ hours use daily rate (if available)
- Shorter slots use hourly rate
- Price calculated automatically

---

## iCal Integration

### iCal Import (External to Site)

**Purpose:** Sync external bookings (Airbnb, Boatsetter, etc.)

**Setup:**
1. Get iCal URL from external platform
2. Edit boat
3. Paste URL in "iCal Import URL" field
4. Save - bookings auto-import

**Supported Platforms:**
- Airbnb Experiences
- Boatsetter
- GetMyBoat
- Boat Renter
- Any standard iCal source

### iCal Export (Site to External)

**Purpose:** Show your bookings in external calendars

**Feed URL:** `https://yoursite.com/boat/{ID}/feed/ical/`

**Includes:**
- All confirmed bookings
- Manual blocks
- iCal imported blocks

**Usage:**
- Google Calendar: Add by URL
- Apple Calendar: Subscribe
- Outlook: Open calendar from web

---

## Email Notifications

### Automated Emails

**Customer Emails:**
1. **Booking Confirmation** - Sent immediately after booking
2. **Status Update** - When status changes
3. **Payment Confirmation** - After successful payment
4. **Reminder** - 24-48 hours before trip

**Admin Emails:**
1. **New Booking Alert** - For every new booking
2. **Status Updates** - When customer cancels

### Email Templates

Templates are built into the plugin with professional HTML design.

**Template Variables:**
- `{booking_id}`
- `{guest_name}`
- `{boat_title}`
- `{start_date}`
- `{end_date}`
- `{total_price}`

### Customizing Emails

Currently, templates are built-in. For custom templates, copy files from:
`templates/emails/` to your theme: `your-theme/boat-booking-core/emails/`

---

## Shortcodes

### `[boat_search]`

**Purpose:** Display search form

**Usage:** `[boat_search]`

**Attributes:**
- `show_location="yes/no"` - Show location filter
- `show_type="yes/no"` - Show boat type filter
- `show_guests="yes/no"` - Show guests filter
- `show_price="yes/no"` - Show price filter

**Example:**
```
[boat_search show_location="yes" show_type="yes"]
```

### `[my_bookings]`

**Purpose:** Show customer's booking history

**Usage:** `[my_bookings]`

**Requirements:** User must be logged in

**Features:**
- Shows all past and upcoming bookings
- Allows cancellation (if >48 hours)
- Shows review prompt for completed trips

---

## Elementor Widgets

### Available Widgets

1. **Boat Listing Grid** - Display boats in grid
2. **Boat Search** - Search form
3. **Booking Form** - Complete booking form
4. **Availability Calendar** - Show availability (NEW)

### Using Widgets

1. Edit page with Elementor
2. Search for "Boat" in widgets panel
3. Drag widget to page
4. Configure settings
5. Save

### Widget Settings

**Boat Listing Grid:**
- Posts per page
- Order by
- Filter by boat type
- Show/hide elements

**Booking Form:**
- Select specific boat (optional)
- Show/hide pricing
- Custom labels

**Availability Calendar:**
- Select boat
- Default view (month/week/day)
- Color scheme

---

## Customization

### Template Overrides

Copy templates from plugin to your theme:

**From:**
`wp-content/plugins/boat-booking-core/templates/`

**To:**
`your-theme/boat-booking-core/`

**Template Files:**
- `single-boat.php` - Single boat page
- `page-boat-listing.php` - Listing page
- `archive-boat.php` - Archive page

### CSS Customization

**Method 1: Custom CSS (Recommended)**
Add to Appearance → Customize → Additional CSS:

```css
/* Change primary button color */
.bbc-btn-primary {
    background: #your-color;
}

/* Change price color */
.bbc-price-amount {
    color: #your-color;
}
```

**Method 2: Theme Integration**
The plugin now uses CSS variables that inherit from your theme:

```css
:root {
    --bbc-primary: var(--wp--preset--color--primary, #1a365d);
    --bbc-secondary: var(--wp--preset--color--secondary, #c9a962);
    --bbc-text: var(--wp--preset--color--foreground, #2d3748);
}
```

### Hooks & Filters

**Actions:**
```php
// After booking created
do_action( 'bbc_booking_created', $booking_id, $booking_data );

// After status change
do_action( 'bbc_booking_status_changed', $booking_id, $old_status, $new_status );

// After payment
do_action( 'bbc_payment_completed', $booking_id, $payment_data );
```

**Filters:**
```php
// Modify booking data before save
$booking_data = apply_filters( 'bbc_before_create_booking', $booking_data );

// Modify email recipients
$recipients = apply_filters( 'bbc_email_recipients', $recipients, $booking_id );
```

---

## Troubleshooting

### Common Issues

**1. Database Tables Not Found**

**Symptom:** "Database tables not found" error

**Solution:**
- Visit: `yoursite.com/wp-content/plugins/boat-booking-core/health-check.php`
- Or deactivate and reactivate plugin

**2. Emails Not Sending**

**Symptom:** No email notifications received

**Solutions:**
- Check spam folders
- Install SMTP plugin (WP Mail SMTP)
- Verify email settings in Bookings → Settings
- Check server mail logs

**3. PayPal Payments Not Working**

**Symptom:** PayPal redirect fails

**Solutions:**
- Verify PayPal email address
- Check sandbox vs live mode
- Ensure IPN is enabled in PayPal account
- Check PayPal IPN history

**4. iCal Import Not Working**

**Symptom:** External bookings not appearing

**Solutions:**
- Verify iCal URL is correct
- Check URL is publicly accessible
- Manually trigger import by re-saving boat
- Check error logs

**5. Stripe Payment Fails**

**Symptom:** Stripe checkout doesn't load

**Solutions:**
- Verify API keys are correct
- Check test vs live mode
- Ensure webhook URL is correct
- Check Stripe Dashboard for errors

### Debug Mode

Enable WordPress debug:
```php
// Add to wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

Check log: `wp-content/debug.log`

---

## Developer Guide

### Plugin Architecture

```
boat-booking-core/
├── includes/
│   ├── Core/           # Plugin foundation
│   ├── Admin/          # Admin functionality
│   ├── Frontend/       # Public functionality
│   ├── Models/         # Data models
│   ├── Integrations/   # Payment, iCal
│   └── Notifications/  # Emails
├── templates/          # Template files
├── assets/             # CSS, JS, images
└── boat-booking-core.php
```

### Database Schema

**wp_bbc_bookings:**
- id, boat_id, user_id
- guest_name, guest_email, guest_phone
- start_date, end_date
- status, payment_status
- total_price, paid_amount
- notes, created_at

**wp_bbc_availability:**
- id, boat_id
- start_date, end_date
- type (booking, manual, ical)
- booking_id, reason

**wp_bbc_reviews:**
- id, boat_id, booking_id
- user_id, rating, review
- status, created_at

### Adding Custom Payment Gateway

```php
class MyCustomGateway implements PaymentGatewayInterface {
    public function get_id() { return 'custom'; }
    public function get_title() { return 'Custom'; }
    public function is_enabled() { return true; }
    
    public function process_payment( $booking_id, $amount, $currency ) {
        // Process payment logic
        return array( 'success' => true, 'redirect' => $url );
    }
    
    public function handle_webhook() {
        // Handle IPN/webhook
    }
}

// Register
do_action( 'bbc_register_gateways', function( $manager ) {
    $manager->register_gateway( new MyCustomGateway() );
} );
```

### REST API Endpoints

The plugin uses standard WordPress REST API for boats (CPT).

**Available endpoints:**
- `GET /wp-json/wp/v2/boat` - List boats
- `GET /wp-json/wp/v2/boat/{id}` - Single boat
- `POST /wp-json/wp/v2/boat` - Create boat (requires auth)

---

## Support & Updates

### Getting Help

1. **Documentation:** This file
2. **Health Check:** `/health-check.php`
3. **WordPress.org:** Plugin support forum
4. **GitHub:** Issue tracker

### Staying Updated

1. Enable auto-updates in Plugins page
2. Check for updates regularly
3. Read changelog before updating
4. Backup before major updates

---

## Changelog

### Version 1.0.0 - Initial Release
- ✅ Custom Boat post type
- ✅ Booking engine with availability checking
- ✅ Stripe & PayPal integration
- ✅ iCal import & export
- ✅ Email notifications
- ✅ Time slots (Morning, Afternoon, Full Day, Half Day)
- ✅ Manual date blocking
- ✅ Admin dashboard with calendar
- ✅ Elementor widgets
- ✅ Guest & user checkout
- ✅ CSV export
- ✅ 50+ boat meta fields
- ✅ Custom templates
- ✅ SQLite compatibility

---

**End of Documentation**

For additional help, visit the plugin health check page or contact support.
