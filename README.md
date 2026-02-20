# Boat Booking Core - Stage 1 (COMPLETE)

A modular WordPress booking plugin designed for scalability.

## Features (Stage 1 - Production Ready)
- **Custom Post Type**: `boat` for managing boat listings.
- **Booking Engine**: Prevents overlapping bookings, supports hourly/daily rentals.
- **Pricing Calculator**: Dynamic pricing based on hourly/daily rates.
- **Availability Management**: Tracks manual blocks, bookings, and iCal imports.
- **iCal Integration**: Import availability from external calendars (Airbnb, Boatsetter, etc.).
- **Elementor Widgets**:
  - Boat Listing Grid
  - Single Boat Booking Form with real-time pricing
- **Payment Gateways**:
  - **Stripe Checkout**: Full integration with webhooks
  - Manual Payment / Pay on Arrival (fallback)

## Installation
1. Upload the plugin folder to `wp-content/plugins/`.
2. Activate the plugin via WordPress Admin.
3. Configure Stripe: Go to **Bookings → Settings** and add your Stripe API keys.
4. Use Elementor to add "Boat Listing" and "Booking Form" widgets to your pages.

## Stripe Setup
1. Get your API keys from [Stripe Dashboard](https://dashboard.stripe.com).
2. Go to **Bookings → Settings** in WordPress Admin.
3. Enter your Publishable and Secret keys.
4. Set up the webhook URL: `https://yoursite.com/?bbc-stripe-webhook=1`
   - Subscribe to `checkout.session.completed` events.
5. Toggle between Test and Live mode.

## Developer Notes
- **Architecture**: Modular with PSR-4 autoloading.
- **Database**: Creates `wp_bbc_bookings` and `wp_bbc_availability` tables.
- **Extensibility**: Use `PaymentGatewayInterface` to add new gateways (PayPal, Square, etc.).

## Usage Flow
1. **Admin**: Add a Boat → Set pricing & iCal URL → Choose Instant or Manual booking.
2. **User**: Select dates → See real-time price → Submit booking → Pay via Stripe.
3. **Admin**: View bookings in Calendar view or Dashboard table.

## Next Steps (Stage 2 Ideas)
- Multi-vendor marketplace
- Reviews and ratings
- Dynamic pricing (seasonal rates)
- SMS/email notifications
- Google Calendar two-way sync
