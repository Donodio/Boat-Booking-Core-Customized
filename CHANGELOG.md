# Changelog

All notable changes to Boat Booking Core will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.8] - 2024-02-19

### Fixed
- Critical: PaymentManager not being initialized in Plugin.php
- Critical: PayPal webhook handler not being registered
- Critical: Stripe settings key mismatch (now reads from correct option)
- Critical: PayPal settings key mismatch (email vs business_email)
- Critical: CronJobs using SQLite-only table check (now supports MySQL)
- Fixed email booking meta storage (uses custom table instead of post_meta)
- Fixed color picker not enqueued in admin settings
- Fixed dynamic CSS not outputting to frontend
- Fixed Manual gateway not updating booking status
- Fixed PayPal cancel URL redirect
- Fixed responsive grid layouts for boat listings
- Fixed boat name color and blur issues in listing widgets
- Fixed Elementor widget selectors not matching HTML classes
- Removed console.log from JavaScript for production

### Added
- Stripe webhook signature verification support
- Stripe webhook secret setting field
- Comprehensive styling options (text, background, card, price, button colors)
- Font family selection in styling settings
- Advanced settings section with data cleanup option
- Email templates: customer-confirmation.php, admin-notification.php, payment-confirmation.php
- Proper uninstall.php for clean plugin removal
- WordPress.org compatible readme.txt
- Languages folder with POT file for translations
- Responsive column controls for Boat Grid and Listing widgets
- Container layout controls (max-width, centering, padding)
- Operating hours 7-column grid layout
- Booking form compact info on single line

### Changed
- Improved mobile responsive design across all widgets
- Better payment flow with proper page redirects
- Enhanced security with capability checks throughout admin

### Security
- Added nonce verification to all AJAX handlers
- Added capability checks to all admin functions
- Proper input sanitization and output escaping

## [1.0.7] - 2024-02-15

### Added
- Responsive column controls for Elementor widgets
- Mobile-first responsive design

### Fixed
- Mobile layout issues in search widget
- Booking form display on small screens

## [1.0.6] - 2024-02-10

### Added
- Multi-step booking form
- Booking confirmation and cancellation pages
- Improved payment flow

## [1.0.5] - 2024-02-05

### Added
- Elementor widgets (7 total)
- Availability calendar widget
- iCal import/export functionality

## [1.0.4] - 2024-02-01

### Added
- Stripe payment gateway
- PayPal Standard gateway
- Email notification system

## [1.0.3] - 2024-01-25

### Added
- Dynamic pricing calculator
- Time slot management

## [1.0.2] - 2024-01-20

### Added
- Boat custom post type
- Booking management system
- Admin dashboard

## [1.0.0] - 2024-01-15

### Added
- Initial release
- Basic boat listing functionality
- Booking engine
- Availability management
