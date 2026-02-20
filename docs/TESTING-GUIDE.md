# Boat Booking Core - Testing Guide

## Overview
A comprehensive boat rental booking plugin has been built with:
- 50+ boat meta fields (specifications, amenities, pricing, policies)
- Custom listing and single boat templates (Seafarer-inspired design)
- Email notification system
- Booking management dashboard
- Customer booking history
- Search functionality
- CSV export

## Test Script
Run the test data generator:
```
http://yoursite.com/wp-content/plugins/boat-booking-core/test-data.php?bbc_test=run
```
*Note: Requires admin login*

## What Gets Created

### Sample Boat: "Ocean Voyager 45 - Luxury Yacht"
- **Type:** Yacht
- **Length:** 45 ft
- **Guests:** 12 (day), 6 (overnight)
- **Cabins:** 3 | **Bathrooms:** 2
- **Pricing:** $350/hr, $2,200/day, $12,000/week
- **Captain:** Included
- **Location:** Miami, FL - Marina Bay Yacht Club
- **Amenities:** GPS, A/C, WiFi, Kitchen, Sun Pad, etc.

### Sample Booking
- **Guest:** John Test (test@example.com)
- **Dates:** 3 days from now, 9am-6pm
- **Status:** Confirmed
- **Total:** $2,200.00

## Manual Testing Steps

### 1. Check Plugin Activation
- Go to **Plugins** → Verify "Boat Booking Core" is active
- Database tables should exist: `wp_bbc_bookings`, `wp_bbc_availability`, `wp_bbc_reviews`

### 2. Create a Boat (if test script not used)
1. Go to **Boats** → **Add New**
2. Fill in:
   - Title: "Your Boat Name"
   - Content: Description
3. Check all meta boxes appear:
   - Pricing & Booking
   - Basic Information
   - Specifications
   - Features & Amenities
   - Location & Operations
   - Photo Gallery
   - Policies & Additional Info
4. Set featured image and gallery
5. Publish

### 3. Test Boat Listing Page
**Option A:** Create page with "Boat Listing" template
1. Pages → Add New
2. Title: "Our Fleet"
3. Template: "Boat Listing" (Page Attributes)
4. Publish
5. View page - should show filters and boat grid

**Option B:** Visit archive
```
http://yoursite.com/boat/
```

**Test Features:**
- [ ] Grid view displays correctly
- [ ] List view toggle works
- [ ] Filters work (type, location, price, guests)
- [ ] Boat cards show image, title, price, specs
- [ ] "View Details" button links to single boat

### 4. Test Single Boat Page
Visit any boat page:
```
http://yoursite.com/boat/sample-boat/
```

**Check Display:**
- [ ] Hero section with title and location
- [ ] Boat type badge
- [ ] Photo gallery (or featured image)
- [ ] Quick specs boxes (Length, Guests, Cabins, Bathrooms)
- [ ] Description content
- [ ] Amenities grid with icons
- [ ] Full specifications table
- [ ] Booking sidebar with pricing
- [ ] "Check Availability" button

### 5. Test Admin Booking Dashboard
Go to **Bookings** → **All Bookings**

**Test Features:**
- [ ] Stats cards show correct counts
- [ ] Bookings table displays
- [ ] Filters work (search, status, dates)
- [ ] Status dropdown updates booking
- [ ] Delete button removes booking
- [ ] CSV export downloads file
- [ ] Pagination works

**Add Booking:**
1. Click "Add New"
2. Fill in form
3. Submit
4. Verify booking appears in list

### 6. Test Booking Form (Frontend)
On single boat page:
1. Select dates in booking form
2. Fill guest details
3. Submit
4. Check:
   - [ ] Success message shown
   - [ ] Booking appears in admin
   - [ ] Email notifications sent (check mail log)

### 7. Test Customer Booking History
Create page:
1. Pages → Add New
2. Title: "My Bookings"
3. Content: `[my_bookings]`
4. Publish

**Test:**
- [ ] Redirects to login if not logged in
- [ ] Shows bookings for logged-in user
- [ ] Cancel button appears for cancelable bookings
- [ ] Review button appears for completed bookings

### 8. Test Email Notifications
Configure email in **Bookings** → **Settings**:
- Admin email
- Notification recipients
- From name/address

**Trigger Emails:**
1. Create new booking
2. Check email inbox or server mail log
3. Verify confirmation email received
4. Change booking status in admin
5. Verify status update email sent

### 9. Test Search Shortcode
Create page:
1. Add `[boat_search]` shortcode
2. Test form submission
3. Verify results filtered correctly

## Files Structure
```
boat-booking-core/
├── boat-booking-core.php
├── test-data.php (test generator)
├── admin/
│   ├── css/
│   │   ├── bbc-admin.css
│   │   └── dashboard.css
│   └── js/
│       ├── bbc-admin.js
│       └── dashboard.js
├── includes/
│   ├── Admin/
│   │   ├── Admin.php
│   │   ├── BookingDashboard.php
│   │   ├── CalendarHandler.php
│   │   ├── MetaBoxes.php
│   │   └── Settings.php
│   ├── Core/
│   │   ├── Activator.php
│   │   ├── Deactivator.php
│   │   ├── Loader.php
│   │   ├── Plugin.php
│   │   └── TemplateLoader.php
│   ├── Frontend/
│   │   ├── BookingHandler.php
│   │   ├── BookingHistory.php
│   │   └── SearchHandler.php
│   ├── Models/
│   │   ├── BoatCPT.php
│   │   ├── BookingEngine.php
│   │   └── PricingCalculator.php
│   ├── Notifications/
│   │   ├── CronJobs.php
│   │   └── EmailNotifications.php
│   └── Integrations/
│       ├── PaymentGatewayInterface.php
│       ├── ManualGateway.php
│       ├── StripeGateway.php
│       ├── PaymentManager.php
│       ├── ICalImporter.php
│       └── ICalParser.php
├── templates/
│   ├── page-boat-listing.php
│   ├── single-boat.php
│   └── archive-boat.php
└── public/
    ├── css/
    │   └── boat-booking-public.css (1,100+ lines)
    └── js/
        └── boat-booking-public.js
```

## Troubleshooting

### **Boats not showing on listing page:**
- Check boat is published
- Verify template assigned correctly
- Check if filters are too restrictive

### **Meta boxes not showing:**
- Deactivate and reactivate plugin
- Check for JavaScript errors in console
- Verify WordPress version compatibility

### **Emails not sending:**
- Check server mail configuration
- Install SMTP plugin (WP Mail SMTP)
- Check spam folders
- Verify email settings in plugin

### **Database errors:**
- Deactivate and reactivate plugin to create tables
- Check MySQL version (5.6+)
- Verify database user has CREATE TABLE permissions

## Next Steps

Once testing is complete:

1. **Create actual boats** with real photos
2. **Configure payment gateway** (Stripe keys in Settings)
3. **Set up SMTP** for reliable email delivery
4. **Create pages:**
   - Boat Listing (template or shortcode)
   - My Bookings (shortcode)
   - Contact/About pages
5. **Test end-to-end** booking flow
6. **Launch!** 🚀

## Support

For issues:
1. Check error logs: `/wp-content/debug.log`
2. Verify plugin version
3. Check browser console for JS errors
4. Review database tables are created

---

**Plugin Version:** 1.0.0
**Total Files:** 39
**Total Size:** ~340KB
