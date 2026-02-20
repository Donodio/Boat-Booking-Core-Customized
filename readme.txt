=== Boat Booking Core ===
Contributors: boatbooking
Tags: boat booking, yacht rental, charter booking, elementor, payment gateway
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A complete boat booking solution with availability management, payment processing, and Elementor integration.

== Description ==

Boat Booking Core is a comprehensive WordPress plugin designed for boat rental businesses, charter companies, and marine service providers. It provides everything you need to manage boat listings, handle bookings, process payments, and showcase your fleet.

**Key Features:**

*   **Boat Management** - Create and manage unlimited boats with detailed specifications, pricing tiers, and photo galleries
*   **Availability Calendar** - Visual availability management with day, hourly, and weekly booking modes
*   **Flexible Pricing** - Support for hourly, daily, and weekly rates with seasonal pricing
*   **Payment Integration** - Built-in support for Stripe and PayPal with manual payment options
*   **Elementor Widgets** - Beautiful, customizable widgets for Elementor page builder
*   **Block Theme Support** - Full support for Gutenberg blocks and block themes
*   **Email Notifications** - Automated emails for bookings, confirmations, and reminders
*   **Mobile Responsive** - Fully responsive design works on all devices
*   **iCal Export/Import** - Sync with external calendars and booking platforms
*   **Customizable Styling** - Global styling options to match your brand

**Elementor Widgets:**

*   Boat Grid - Display boats in responsive grid layouts
*   Boat Listing - Full listing with filters and pagination
*   Boat Search - Advanced search with date pickers
*   Booking Form - Multi-step booking wizard
*   Booking Button - Quick booking buttons
*   Availability Calendar - Interactive availability display
*   Single Boat Info - Detailed boat information display

**Payment Gateways:**

*   Stripe - Credit card payments with checkout sessions
*   PayPal Standard - PayPal payments with IPN verification
*   Manual - Pay on arrival / offline payments

**Booking Modes:**

*   Hourly Booking - Perfect for water taxis and short trips
*   Daily Booking - Full day rentals
*   Weekly Booking - Extended charters and vacations

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/boat-booking-core/`, or install through the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Boat Booking > Settings to configure the plugin
4. Create your first boat under Boats > Add New
5. Use the Elementor widgets or shortcodes to display boats and booking forms

**After Installation:**

1. Configure your payment gateways in Settings > Payments
2. Set up email notifications in Settings > Emails
3. Create required pages using Settings > Pages
4. Customize styling in Settings > Styling

== Frequently Asked Questions ==

= Does this work with Elementor? =
Yes! The plugin includes 7 dedicated Elementor widgets with full styling controls.

= Can I use it without Elementor? =
Yes, use shortcodes [bbc_booking_form] or the Gutenberg blocks included with the plugin.

= What payment gateways are supported? =
Stripe, PayPal Standard, and manual/offline payments are built-in.

= Can I set different prices for different seasons? =
Yes, you can configure hourly, daily, and weekly rates with seasonal variations.

= Is it mobile responsive? =
Yes, all widgets and templates are fully responsive.

= Can customers manage their bookings? =
Yes, users can view their booking history from their account page.

= Does it support multiple boats? =
Yes, you can create unlimited boat listings.

= Can I customize the colors and fonts? =
Yes, global styling options are available in Settings > Styling.

== Screenshots ==

1. Boat listing with grid layout and search filters
2. Single boat page with booking form
3. Admin booking dashboard
4. Elementor widget controls
5. Payment gateway settings
6. Email notification settings
7. Availability calendar

== Changelog ==

= 1.0.8 =
* Fixed critical payment gateway issues
* Fixed Stripe settings key mismatch
* Fixed PayPal webhook handler not being registered
* Fixed PayPal cancel URL redirect
* Added Stripe webhook signature verification
* Fixed CronJobs SQLite-only table check
* Fixed email booking meta storage
* Added proper color picker enqueue in admin
* Added dynamic CSS output to frontend
* Added comprehensive styling options
* Added webhook secret field for Stripe
* Added transaction_id and confirmation_email_sent columns
* Added guest_email index for performance
* Added email templates (customer-confirmation, admin-notification, payment-confirmation)
* Fixed Manual gateway to update booking status
* Fixed PaymentManager initialization
* Fixed responsive grid layouts
* Fixed boat name color/blur issues in listings
* Fixed Elementor widget selectors matching HTML classes

= 1.0.7 =
* Added responsive column controls for Boat Grid and Listing widgets
* Fixed mobile responsive issues across all widgets
* Improved search widget mobile layout
* Added operating hours 7-column layout
* Fixed booking form compact info line
* Fixed boat name styling in hero section
* Added container layout controls (max-width, centering, padding)

= 1.0.6 =
* Improved booking form UI
* Added multi-step booking process
* Added booking confirmation and cancellation pages
* Improved payment flow

= 1.0.5 =
* Added Elementor widgets
* Added availability calendar
* Added iCal import/export

= 1.0.4 =
* Added Stripe payment gateway
* Added PayPal Standard gateway
* Added email notifications

= 1.0.3 =
* Added pricing calculator
* Added time slot management

= 1.0.2 =
* Added boat custom post type
* Added booking management

= 1.0.0 =
* Initial release

== Upgrade Notice ==

= 1.0.8 =
Critical update! Fixes payment processing, webhook handlers, and multiple security issues. Update immediately.

== Security ==

This plugin follows WordPress security best practices:

* All inputs are sanitized and outputs are escaped
* Nonce verification on all forms
* Capability checks for admin functions
* Prepared statements for database queries
* No direct file access

== Privacy ==

This plugin collects the following data:

* Customer name, email, and phone (for booking purposes)
* Booking dates and payment information
* No data is sent to external servers except payment processors

== Support ==

For support, please visit our website or create an issue on GitHub.

== Credits ==

Developed by the Boat Booking Core team.
Some icons from Freepik (flaticon.com).
