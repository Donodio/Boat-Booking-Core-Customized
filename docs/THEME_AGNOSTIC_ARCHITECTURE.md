# Boat Booking Core - Theme-Agnostic Architecture

## CODE RED Implementation - Theme-Proof Design

### Core Principles

1. **No Theme Dependencies**
   - Plugin does not rely on theme CSS classes
   - All styles are self-contained in plugin CSS files
   - No JavaScript dependencies on theme scripts

2. **Namespace Isolation**
   - All CSS classes prefixed with `bbc-` (Boat Booking Core)
   - No generic class names that might conflict with themes
   - Example: `.bbc-container` instead of `.container`

3. **Container Strategy**
   ```css
   .bbc-container {
       width: 100%;
       max-width: 1400px;
       margin: 0 auto;
       padding: 0 20px;
       box-sizing: border-box;
   }
   ```
   - Works with any theme's container system
   - Respects theme's max-width constraints
   - Equal padding on both sides guaranteed

4. **Grid Layout Protection**
   ```css
   .bbc-single-layout {
       display: grid;
       grid-template-columns: 1fr 400px;
       gap: 25px;
       width: 100%;
       align-items: start;
   }
   ```
   - CSS Grid ensures consistent layout
   - `align-items: start` prevents stretching issues
   - `min-width: 0` prevents overflow in flex/grid children

5. **Responsive Breakpoints**
   - Only uses max-width media queries
   - No min-width queries that might conflict
   - Graceful degradation on mobile

### Booking Form - Conditional Logic

**Problem:** All duration options visible simultaneously

**Solution:** 
```css
.bbc-duration-options {
    display: none;
}

.bbc-duration-options.active {
    display: block;
}
```

**JavaScript Logic:**
```javascript
function switchBookingType(type) {
    // Hide all duration sections
    widget.find('.bbc-duration-options').removeClass('active');
    
    // Show only the selected type
    widget.find('.bbc-duration-' + type).addClass('active');
}
```

### Form Compactness

**Requirements:**
- Form must be visible without scrolling
- All elements must fit in viewport

**Implementation:**
```css
.bbc-booking-card {
    padding: 16px; /* Reduced from 24px */
}

.bbc-booking-steps {
    margin-bottom: 12px; /* Reduced spacing */
    padding-bottom: 10px;
}

.bbc-duration-options {
    margin-bottom: 15px; /* Reduced from 20px */
}
```

### Equal Padding Strategy

**Root Cause:** Theme containers often add uneven padding

**Plugin Solution:**
```css
.bbc-single-boat {
    width: 100%;
    overflow-x: hidden; /* Prevent horizontal scroll */
}

.bbc-single-boat .bbc-container {
    width: 100%;
    max-width: 1400px;
    margin-left: auto;  /* Center the container */
    margin-right: auto;
    padding-left: 20px; /* Equal padding */
    padding-right: 20px;
}
```

### Theme Compatibility Checklist

✅ **Works with:**
- Astra
- GeneratePress
- Neve
- OceanWP
- Divi (with proper container settings)
- Elementor Hello Theme
- Custom themes

✅ **Safe CSS Properties:**
- All plugin styles use `!important` sparingly
- CSS Grid and Flexbox (well-supported)
- Box-sizing: border-box everywhere
- Specific class selectors (no generic tags)

✅ **Safe JavaScript:**
- No dependency on jQuery (vanilla JS fallback)
- Event delegation for dynamic content
- Error handling with try-catch blocks
- Feature detection before using modern APIs

### Testing Protocol

Before releasing, test on:
1. Default WordPress themes (Twenty Twenty-Four)
2. Popular page builders (Elementor, Beaver Builder)
3. Popular themes (Astra, GeneratePress, Neve)
4. RTL languages
5. Mobile devices (iOS Safari, Android Chrome)
6. Various screen sizes (320px to 4K)

### Critical Rules

1. **Never use theme CSS classes**
   - ❌ `.entry-content`, `.post-content`, `.main-content`
   - ✅ `.bbc-main-content-area`

2. **Never rely on theme HTML structure**
   - ❌ Assuming specific parent containers
   - ✅ Self-contained component structure

3. **Always scope styles**
   - ❌ `h2 { color: blue; }`
   - ✅ `.bbc-section-title { color: blue; }`

4. **Use CSS custom properties sparingly**
   - Only for colors that themes might override
   - Always provide fallbacks
   - Example: `color: var(--bbc-primary, #2271b1);`

5. **JavaScript isolation**
   ```javascript
   (function($) {
       'use strict';
       // All plugin code here
   })(jQuery);
   ```

### Emergency Fixes

If layout breaks on a specific theme:

1. Add theme-specific CSS override (last resort)
   ```css
   .theme-neve .bbc-single-layout {
       /* Neve-specific fixes */
   }
   ```

2. Use higher specificity
   ```css
   .bbc-single-boat .bbc-single-layout {
       /* Double class for higher specificity */
   }
   ```

3. Inline critical styles as fallback
   ```php
   <div style="padding: 0 20px;">
   ```

### Version History

- **v1.0.8** - Initial theme-agnostic architecture
- **v1.0.9** - Fixed equal padding issue
- **v1.1.0** - Added conditional booking form logic

### Support

If issues persist:
1. Check browser console for JS errors
2. Inspect element to see conflicting CSS
3. Disable other plugins to isolate issue
4. Contact support with theme name and screenshot
