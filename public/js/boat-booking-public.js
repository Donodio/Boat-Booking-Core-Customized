/**
 * Boat Booking Core - Public JavaScript
 * Handles booking form with price-card calendar
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        initBookingWidgets();
        initSearchFormDateFields();
    });

    function initSearchFormDateFields() {
        // Make the entire date field group clickable, not just the calendar icon
        $(document).on('click', '.bbc-field-date', function (e) {
            if ($(e.target).is('input')) return; // already clicking the input itself
            var input = $(this).find('input[type="date"]');
            if (input.length) {
                try { input[0].showPicker(); } catch (ex) { input.trigger('focus'); }
            }
        });
    }

    function initBookingWidgets() {
        $('.bbc-booking-widget').each(function () {
            var widget = $(this);
            var widgetId = widget.attr('id');

            if (!widgetId) return;

            var data = widget.find('.bbc-booking-data');
            if (!data.length) return;

            var boatId = data.data('boat-id');
            var priceHour = parseFloat(data.data('price-hour')) || 0;
            var priceDay = parseFloat(data.data('price-day')) || 0;
            var priceWeek = parseFloat(data.data('price-week')) || 0;

            if (!boatId) {
                console.warn('Boat Booking Widget Error: boat-id missing for widget ' + widgetId);
                return;
            }

            // Get pricing data (New Monthly Structure)
            var hourlyPricing = {};
            var dailyPricing = {};
            var weeklyPricing = {};
            var blockedDates = [];

            try {
                if (data.attr('data-hourly-pricing')) hourlyPricing = JSON.parse(data.attr('data-hourly-pricing'));
                if (data.attr('data-daily-pricing')) dailyPricing = JSON.parse(data.attr('data-daily-pricing'));
                if (data.attr('data-weekly-pricing')) weeklyPricing = JSON.parse(data.attr('data-weekly-pricing'));
                if (data.attr('data-blocked-dates')) blockedDates = JSON.parse(data.attr('data-blocked-dates'));
            } catch (e) {
                // Silent fail in production
            }

            // Map day names
            var dayMap = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
            var dayMapShort = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            var monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

            function getMonthKey(date) {
                var m = date.getMonth() + 1;
                return date.getFullYear() + '-' + (m < 10 ? '0' + m : m);
            }

            function formatDate(date) {
                if (!date) return '';
                var year = date.getFullYear();
                var month = String(date.getMonth() + 1).padStart(2, '0');
                var day = String(date.getDate()).padStart(2, '0');
                return year + '-' + month + '-' + day;
            }

            // Function to get price for a specific date
            function getPriceForDate(date, duration, bookingType) {
                var mKey = getMonthKey(date);

                if (bookingType === 'daily') {
                    var dKey = formatDate(date);
                    if (dailyPricing[mKey] && dailyPricing[mKey][dKey]) {
                        return parseFloat(dailyPricing[mKey][dKey]);
                    }
                    return null;
                }

                if (bookingType === 'weekly') {
                    var weeks = Math.round(duration / 168) || 1;
                    if (weeklyPricing[mKey]) {
                        if (typeof weeklyPricing[mKey] === 'object' && weeklyPricing[mKey][weeks]) {
                            return parseFloat(weeklyPricing[mKey][weeks]);
                        }
                        if (typeof weeklyPricing[mKey] === 'number') {
                            return parseFloat(weeklyPricing[mKey]);
                        }
                    }
                    return null;
                }

                // Hourly - check month's weekday slot
                var dayName = dayMap[date.getDay()];
                if (hourlyPricing[mKey] && hourlyPricing[mKey][dayName]) {
                    var dayData = hourlyPricing[mKey][dayName];
                    if (!dayData.enabled) return null;

                    if (dayData.slots && Array.isArray(dayData.slots)) {
                        for (var i = 0; i < dayData.slots.length; i++) {
                            var slot = dayData.slots[i];
                            var d = String(slot.duration);
                            var searchD = String(duration);

                            // Exact match
                            if (d === searchD && slot.price) return parseFloat(slot.price);

                            // Half day mapping
                            if (searchD === 'half_day_am' && (d === 'morning_half' || d === 'half_day_am') && slot.price) return parseFloat(slot.price);
                            if (searchD === 'half_day_pm' && (d === 'evening_half' || d === 'half_day_pm') && slot.price) return parseFloat(slot.price);
                        }
                    }
                }

                return null;
            }

            // Check if a date is blocked
            function isDateBlocked(date) {
                var dKey = formatDate(date);
                return blockedDates.indexOf(dKey) !== -1;
            }

            // Check if a date is enabled
            function isDayEnabled(date, bookingType) {
                // Always check blocked dates first
                if (isDateBlocked(date)) return false;

                var mKey = getMonthKey(date);

                if (bookingType === 'daily') {
                    var dKey = formatDate(date);
                    if (dailyPricing[mKey] && dailyPricing[mKey][dKey]) return true;
                    return !!priceDay;
                }

                if (bookingType === 'weekly') return true;

                // Hourly
                var dayName = dayMap[date.getDay()];
                if (hourlyPricing[mKey] && hourlyPricing[mKey][dayName]) {
                    return !!hourlyPricing[mKey][dayName].enabled;
                }

                return false;
            }

            var currentStep = 1;
            var selectedStart = null;
            var selectedEnd = null;
            var selectedDuration = 0;
            var selectedRate = 0;
            var calculatedTotal = 0;
            var bookingRef = 'BBK-' + Math.random().toString(36).substr(2, 8).toUpperCase();
            var widgetCurrentWeeks = 1;

            var priceBox = document.getElementById(widgetId + '_price_box');

            // Date input elements
            var hourlyDateInput = document.getElementById(widgetId + '_hourly_date');
            var dailyStartInput = document.getElementById(widgetId + '_daily_start');
            var dailyEndInput = document.getElementById(widgetId + '_daily_end');
            var weeklyStartInput = document.getElementById(widgetId + '_weekly_start');
            var weeklyEndInput = document.getElementById(widgetId + '_weekly_end');



            function formatDateDisplay(date) {
                if (!date) return '';
                return dayMapShort[date.getDay()] + ', ' + monthNames[date.getMonth()].substring(0, 3) + ' ' + date.getDate();
            }

            // =========================================
            // PRICE CARD CALENDAR RENDERER
            // =========================================

            function renderPriceCardCalendar(containerId, bookingType) {
                var container = document.getElementById(containerId);
                if (!container) return;

                var now = new Date();
                var currentMonth = now.getMonth();
                var currentYear = now.getFullYear();

                // Store current view month on the container
                if (!container.dataset.viewMonth) {
                    container.dataset.viewMonth = currentMonth;
                    container.dataset.viewYear = currentYear;
                }

                var viewMonth = parseInt(container.dataset.viewMonth);
                var viewYear = parseInt(container.dataset.viewYear);

                // Get current selected duration for pricing
                var currentDuration = getCurrentDuration(bookingType);

                // Build calendar HTML
                var html = '';
                html += '<div class="bbc-price-calendar">';

                // Month navigation header
                html += '<div class="bbc-cal-header">';
                html += '<button type="button" class="bbc-cal-nav bbc-cal-prev" data-dir="-1">&lsaquo;</button>';
                html += '<span class="bbc-cal-month-label">' + monthNames[viewMonth] + ' ' + viewYear + '</span>';
                html += '<button type="button" class="bbc-cal-nav bbc-cal-next" data-dir="1">&rsaquo;</button>';
                html += '</div>';

                // Day of week headers
                html += '<div class="bbc-cal-weekdays">';
                var weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                for (var w = 0; w < 7; w++) {
                    html += '<div class="bbc-cal-weekday">' + weekdays[w] + '</div>';
                }
                html += '</div>';

                // Calendar grid
                html += '<div class="bbc-cal-grid">';

                var firstDay = new Date(viewYear, viewMonth, 1);
                var startingDay = firstDay.getDay();
                var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                // Empty cells before first day
                for (var e = 0; e < startingDay; e++) {
                    html += '<div class="bbc-date-card bbc-date-empty"></div>';
                }

                // Date cards
                for (var d = 1; d <= daysInMonth; d++) {
                    var cellDate = new Date(viewYear, viewMonth, d);
                    var isPast = cellDate < today;
                    var isDisabled = isPast || !isDayEnabled(cellDate, bookingType);
                    var price = getPriceForDate(cellDate, currentDuration, bookingType);

                    // Fall back to flat rate when monthly pricing data isn't configured
                    if (price === null) {
                        if (bookingType === 'daily' && priceDay > 0) price = priceDay;
                        else if (bookingType === 'hourly' && priceHour > 0) price = priceHour;
                    }

                    var isSelected = false;
                    var isInRange = false;
                    if (selectedStart && formatDate(cellDate) === formatDate(selectedStart)) {
                        isSelected = true;
                    }
                    if (selectedEnd && formatDate(cellDate) === formatDate(selectedEnd)) {
                        isSelected = true;
                    }
                    if (selectedStart && selectedEnd && cellDate > selectedStart && cellDate < selectedEnd) {
                        isInRange = true;
                    }

                    var cardClass = 'bbc-date-card';
                    if (isDisabled) cardClass += ' bbc-date-disabled';
                    if (isSelected) cardClass += ' bbc-date-selected';
                    if (isInRange) cardClass += ' bbc-date-in-range';
                    if (cellDate.getDay() === 0 || cellDate.getDay() === 6) cardClass += ' bbc-date-weekend';

                    html += '<div class="' + cardClass + '" data-date="' + formatDate(cellDate) + '">';
                    html += '<span class="bbc-card-day">' + d + '</span>';

                    // Show price for daily and hourly (but NOT weekly, as requested)
                    if (bookingType !== 'weekly' && !isDisabled && price !== null) {
                        html += '<span class="bbc-card-price">$' + Math.round(price) + '</span>';
                    } else if (isDisabled && !isPast) {
                        html += '<span class="bbc-card-price bbc-card-closed">—</span>';
                    }
                    html += '</div>';
                }

                html += '</div>'; // bbc-cal-grid
                html += '</div>'; // bbc-price-calendar

                container.innerHTML = html;

                // Attach events

                // Navigation
                container.querySelectorAll('.bbc-cal-nav').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        var dir = parseInt(this.dataset.dir);
                        var vm = parseInt(container.dataset.viewMonth) + dir;
                        var vy = parseInt(container.dataset.viewYear);
                        if (vm > 11) { vm = 0; vy++; }
                        if (vm < 0) { vm = 11; vy--; }
                        // Don't go before current month
                        var nowM = new Date().getMonth();
                        var nowY = new Date().getFullYear();
                        if (vy < nowY || (vy === nowY && vm < nowM)) return;
                        container.dataset.viewMonth = vm;
                        container.dataset.viewYear = vy;
                        renderPriceCardCalendar(containerId, bookingType);
                    });
                });

                // Date card clicks
                container.querySelectorAll('.bbc-date-card:not(.bbc-date-disabled):not(.bbc-date-empty)').forEach(function (card) {
                    card.addEventListener('click', function () {
                        var dateStr = this.dataset.date;
                        var parts = dateStr.split('-');
                        var clickedDate = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));

                        handleDateCardClick(clickedDate, bookingType, containerId);
                    });
                });
            }

            function getCurrentDuration(bookingType) {
                if (bookingType === 'hourly') {
                    var active = widget.find('.bbc-duration-hourly .bbc-duration-btn.active');
                    if (active.length) {
                        return active.data('hours') || 4;
                    }
                    return 4;
                }
                if (bookingType === 'daily') {
                    return 24; // full day
                }
                if (bookingType === 'weekly') {
                    var active = widget.find('.bbc-duration-weekly .bbc-duration-btn.active');
                    if (active.length) {
                        return active.data('hours') || 168;
                    }
                    return 168;
                }
                return 4;
            }

            function handleDateCardClick(date, bookingType, containerId) {
                if (bookingType === 'hourly') {
                    // Single date selection
                    selectedStart = date;
                    selectedEnd = null;

                    if (hourlyDateInput) {
                        hourlyDateInput.value = formatDate(date);
                    }

                    // Show time picker
                    var timeContainer = document.getElementById(widgetId + '_hourly_time_container');
                    if (timeContainer) {
                        timeContainer.style.display = 'block';
                        generateTimeSlots(timeContainer);
                    }

                    // Update price based on selected date
                    var activeDuration = widget.find('.bbc-duration-hourly .bbc-duration-btn.active');
                    if (activeDuration.length) {
                        var dur = activeDuration.data('hours');
                        var datePrice = getPriceForDate(date, dur, 'hourly');
                        if (datePrice) {
                            selectedRate = datePrice;
                            calculatedTotal = datePrice;
                            // Update the duration button's displayed price to this date's price
                            activeDuration.find('.bbc-dur-price').text('$' + Math.round(datePrice));
                        }
                    }

                    updatePriceSummary();
                    renderPriceCardCalendar(containerId, bookingType);

                } else if (bookingType === 'daily') {
                    // Range selection
                    if (!selectedStart || selectedEnd) {
                        // First click or reset
                        selectedStart = date;
                        selectedEnd = null;
                        if (dailyStartInput) dailyStartInput.value = formatDate(date);
                        if (dailyEndInput) dailyEndInput.value = '';
                    } else {
                        // Second click
                        if (date < selectedStart) {
                            selectedEnd = selectedStart;
                            selectedStart = date;
                        } else {
                            selectedEnd = date;
                        }
                        if (dailyStartInput) dailyStartInput.value = formatDate(selectedStart);
                        if (dailyEndInput) dailyEndInput.value = formatDate(selectedEnd);

                        // Calculate total from all dates in range
                        var total = 0;
                        var tempDate = new Date(selectedStart);
                        var days = 0;
                        while (tempDate <= selectedEnd) {
                            var dayPrice = getPriceForDate(tempDate, 24, 'daily');
                            if (dayPrice) total += dayPrice;
                            else total += priceDay;
                            days++;
                            tempDate.setDate(tempDate.getDate() + 1);
                        }
                        calculatedTotal = total;
                        selectedDuration = days * 24;
                        selectedRate = total;
                    }

                    updateDailySummary();
                    updatePriceSummary();
                    renderPriceCardCalendar(containerId, bookingType);

                } else if (bookingType === 'weekly') {
                    // Select start and auto-calculate end based on number of weeks
                    selectedStart = date;
                    var daysToAdd = (widgetCurrentWeeks * 7) - 1;
                    var endDate = new Date(date);
                    endDate.setDate(endDate.getDate() + daysToAdd);
                    selectedEnd = endDate;

                    if (weeklyStartInput) weeklyStartInput.value = formatDate(selectedStart);
                    if (weeklyEndInput) weeklyEndInput.value = formatDate(selectedEnd);

                    selectedDuration = widgetCurrentWeeks * 7 * 24;

                    // Calculate weekly total — sum each day's price
                    var weekTotal = 0;
                    var activeWeeklyBtn = widget.find('.bbc-duration-weekly .bbc-duration-btn.active');
                    if (activeWeeklyBtn.length) {
                        weekTotal = parseFloat(activeWeeklyBtn.data('rate')) || priceWeek * widgetCurrentWeeks;
                    } else {
                        weekTotal = priceWeek * widgetCurrentWeeks;
                    }

                    selectedRate = weekTotal;
                    calculatedTotal = weekTotal;

                    updatePriceSummary();
                    renderPriceCardCalendar(containerId, bookingType);
                }
            }

            function generateTimeSlots(container) {
                var grid = container.querySelector('.bbc-time-picker-grid');
                if (!grid) return;

                var html = '';
                for (var h = 7; h <= 20; h++) {
                    var time24 = (h < 10 ? '0' : '') + h + ':00';
                    var ampm = h < 12 ? 'AM' : 'PM';
                    var hour12 = h > 12 ? h - 12 : h;
                    html += '<button type="button" class="bbc-time-btn" data-time="' + time24 + '">' + hour12 + ':00 ' + ampm + '</button>';
                }
                grid.innerHTML = html;

                // Attach click events
                grid.querySelectorAll('.bbc-time-btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        grid.querySelectorAll('.bbc-time-btn').forEach(function (b) { b.classList.remove('active'); });
                        this.classList.add('active');
                    });
                });
            }

            // =========================================
            // INITIALIZE CALENDARS
            // =========================================

            function initPriceCalendars() {
                var hourlyCalId = widgetId + '_hourly_calendar';
                var dailyCalId = widgetId + '_daily_calendar';
                var weeklyCalId = widgetId + '_weekly_calendar';

                if (document.getElementById(hourlyCalId)) {
                    renderPriceCardCalendar(hourlyCalId, 'hourly');
                }
                if (document.getElementById(dailyCalId)) {
                    renderPriceCardCalendar(dailyCalId, 'daily');
                }
                if (document.getElementById(weeklyCalId)) {
                    renderPriceCardCalendar(weeklyCalId, 'weekly');
                }
            }

            // Initialize calendars
            initPriceCalendars();

            function updateDailySummary() {
                var summary = widget.find('.bbc-range-days');
                if (selectedStart && selectedEnd) {
                    var days = Math.ceil((selectedEnd - selectedStart) / (1000 * 60 * 60 * 24)) + 1;
                    summary.text(days + ' day' + (days > 1 ? 's' : '') + ' selected — $' + Math.round(calculatedTotal));
                } else if (selectedStart) {
                    summary.text('Select end date');
                } else {
                    summary.text('0 days selected');
                }
            }

            // Booking type selection
            widget.find('input[name="' + widgetId + '_booking_type"]').on('change', function () {
                switchBookingType(this.value);
            });

            // Duration button clicks
            widget.on('click', '.bbc-duration-btn', function (e) {
                e.preventDefault();
                var btn = $(this);
                updateSelectedDuration(btn);

                var currentType = widget.find('input[name="' + widgetId + '_booking_type"]:checked').val() || 'hourly';

                // Handle weekly duration changes
                if (currentType === 'weekly' && btn.closest('.bbc-duration-weekly').length) {
                    widgetCurrentWeeks = parseInt(btn.data('weeks')) || 1;

                    // Clear selection
                    selectedStart = null;
                    selectedEnd = null;
                    selectedDuration = 0;
                    selectedRate = 0;
                    calculatedTotal = 0;

                    if (weeklyStartInput) weeklyStartInput.value = '';
                    if (weeklyEndInput) weeklyEndInput.value = '';

                    // Re-render calendar
                    renderPriceCardCalendar(widgetId + '_weekly_calendar', 'weekly');
                    updatePriceSummary();
                }

                // Handle hourly duration changes - re-render calendar with new prices
                if (currentType === 'hourly') {
                    // Reset date selection when changing duration
                    selectedStart = null;
                    selectedEnd = null;
                    if (hourlyDateInput) hourlyDateInput.value = '';
                    var timeContainer = document.getElementById(widgetId + '_hourly_time_container');
                    if (timeContainer) timeContainer.style.display = 'none';

                    renderPriceCardCalendar(widgetId + '_hourly_calendar', 'hourly');
                }

                // Show/hide session selector for half-day
                var sessionSelector = document.getElementById(widgetId + '_session_selector');
                if (sessionSelector) {
                    var isHalfDay = btn.data('is-half-day') === true || btn.data('hours') === 'half_day_am' || btn.data('hours') === 'half_day_pm';
                    if (currentType === 'hourly' && isHalfDay) {
                        sessionSelector.style.display = 'block';
                        var session = btn.data('hours') === 'half_day_am' ? 'morning' : 'afternoon';
                        widget.find('.bbc-session-btn').removeClass('active');
                        widget.find('.bbc-session-btn[data-session="' + session + '"]').addClass('active');
                    } else {
                        sessionSelector.style.display = 'none';
                    }
                }
            });

            // Session button clicks
            widget.on('click', '.bbc-session-btn', function () {
                widget.find('.bbc-session-btn').removeClass('active');
                $(this).addClass('active');
            });

            function switchBookingType(type) {
                widget.find('.bbc-type-option').removeClass('active');
                widget.find('.bbc-duration-options').removeClass('active');
                widget.find('.bbc-date-section').removeClass('active');

                widget.find('.bbc-type-option[data-type="' + type + '"]').addClass('active');
                widget.find('.bbc-duration-' + type).addClass('active');
                widget.find('.bbc-' + type + '-date-section').addClass('active');

                // Reset states
                selectedStart = null;
                selectedEnd = null;
                selectedDuration = 0;
                selectedRate = 0;
                calculatedTotal = 0;

                if (type !== 'hourly') {
                    var timeContainer = document.getElementById(widgetId + '_hourly_time_container');
                    if (timeContainer) timeContainer.style.display = 'none';
                    var sessionSelector = document.getElementById(widgetId + '_session_selector');
                    if (sessionSelector) sessionSelector.style.display = 'none';
                }

                if (type !== 'daily') {
                    widget.find('.bbc-range-days').text('0 days selected');
                }

                selectFirstDuration(type);

                // Re-render calendars for the active type
                if (type === 'hourly') renderPriceCardCalendar(widgetId + '_hourly_calendar', 'hourly');
                if (type === 'daily') renderPriceCardCalendar(widgetId + '_daily_calendar', 'daily');
                if (type === 'weekly') renderPriceCardCalendar(widgetId + '_weekly_calendar', 'weekly');
            }

            function selectFirstDuration(type) {
                var section = widget.find('.bbc-duration-' + type);
                if (section.length) {
                    var firstBtn = section.find('.bbc-duration-btn').first();
                    if (firstBtn.length) {
                        section.find('.bbc-duration-btn').removeClass('active');
                        firstBtn.addClass('active');
                        updateSelectedDuration(firstBtn);
                    }
                }
            }

            function updateSelectedDuration(btn) {
                widget.find('.bbc-duration-btn').removeClass('active');
                btn.addClass('active');

                selectedDuration = parseInt(btn.data('hours')) || 0;
                selectedRate = parseFloat(btn.data('rate')) || 0;
                calculatedTotal = selectedRate;

                updatePriceSummary();
            }

            function updatePriceSummary() {
                if (!priceBox) return;

                var durationSpan = priceBox.querySelector('.bbc-summary-duration');
                var totalSpan = priceBox.querySelector('.bbc-summary-total');

                if (!durationSpan || !totalSpan) return;

                var currentType = widget.find('input[name="' + widgetId + '_booking_type"]:checked').val() || 'hourly';

                if (currentType === 'hourly') {
                    var activeDuration = widget.find('.bbc-duration-hourly .bbc-duration-btn.active');
                    if (activeDuration.length) {
                        var hours = activeDuration.data('hours');
                        var rate = parseFloat(activeDuration.data('rate')) || priceHour;

                        // If a date is selected, get the actual price for that date
                        if (selectedStart) {
                            var datePrice = getPriceForDate(selectedStart, hours, 'hourly');
                            if (datePrice) {
                                rate = datePrice;
                            }
                        }

                        calculatedTotal = rate;
                        selectedDuration = parseInt(hours) || 0;
                        selectedRate = rate;
                    }
                } else if (currentType === 'daily') {
                    // calculatedTotal is already computed in handleDateCardClick
                } else if (currentType === 'weekly') {
                    var activeWeekly = widget.find('.bbc-duration-weekly .bbc-duration-btn.active');
                    if (activeWeekly.length) {
                        var weeks = parseInt(activeWeekly.data('weeks')) || 1;
                        selectedDuration = weeks * 24 * 7;
                        selectedRate = parseFloat(activeWeekly.data('rate')) || priceWeek;
                        calculatedTotal = selectedRate;
                    }
                }

                // Update display
                if (selectedDuration >= 168) {
                    var weeks = Math.round(selectedDuration / 168 * 10) / 10;
                    durationSpan.textContent = weeks + ' week' + (weeks > 1 ? 's' : '');
                } else if (selectedDuration >= 24) {
                    var days = Math.round(selectedDuration / 24 * 10) / 10;
                    durationSpan.textContent = days + ' day' + (days > 1 ? 's' : '');
                } else if (selectedDuration > 0) {
                    durationSpan.textContent = selectedDuration + ' hour' + (selectedDuration > 1 ? 's' : '');
                } else {
                    durationSpan.textContent = '-';
                }

                totalSpan.textContent = '$' + (calculatedTotal ? calculatedTotal.toFixed(2) : '0.00');
            }

            // =========================================
            // ADD-ONS LOGIC
            // =========================================

            function calculateAddonsTotal() {
                var total = 0;
                var guests = parseInt(widget.find('.bbc-guests-select').val()) || 1;
                var durationHours = selectedDuration || 0;
                var durationDays = Math.max(1, Math.ceil(durationHours / 24));

                widget.find('.bbc-addon-checkbox:checked').each(function () {
                    var price = parseFloat($(this).data('addon-price')) || 0;
                    var priceType = $(this).data('addon-price-type') || 'fixed';

                    switch (priceType) {
                        case 'per_person':
                            total += price * guests;
                            break;
                        case 'per_hour':
                            total += price * Math.max(1, durationHours);
                            break;
                        case 'per_day':
                            total += price * durationDays;
                            break;
                        default: // fixed
                            total += price;
                            break;
                    }
                });
                return Math.round(total * 100) / 100;
            }

            function updateAddonsUI() {
                var addonsTotal = calculateAddonsTotal();
                widget.find('.bbc-addons-total-value').text('$' + addonsTotal.toFixed(0));
                var checked = widget.find('.bbc-addon-checkbox:checked').length;
                var chip = widget.find('.bbc-addons-count-chip');
                if (checked > 0) {
                    chip.text(checked + ' selected · $' + addonsTotal.toFixed(0)).show();
                } else {
                    chip.hide();
                }
            }

            function getSelectedAddons() {
                var addons = [];
                widget.find('.bbc-addon-checkbox:checked').each(function () {
                    addons.push({
                        name: $(this).data('addon-name'),
                        price: parseFloat($(this).data('addon-price')) || 0,
                        price_type: $(this).data('addon-price-type') || 'fixed',
                        category: $(this).data('addon-cat') || ''
                    });
                });
                return addons;
            }

            // Recalculate add-ons when checkboxes change
            widget.on('change', '.bbc-addon-checkbox', function () {
                updateAddonsUI();
            });

            // Guest selection - recalculate add-ons on change
            widget.find('.bbc-guests-select').on('change', function () {
                updateAddonsUI();
            });

            // Add-ons master toggle
            widget.on('click', '.bbc-addons-toggle', function () {
                var panel = widget.find('.bbc-addons-panel');
                var icon = $(this).find('.bbc-addons-toggle-icon');
                if (panel.is(':hidden')) {
                    panel.slideDown(200);
                    icon.text('－');
                    // Open first category by default
                    panel.find('.bbc-category-items').first().show();
                } else {
                    panel.slideUp(200);
                    icon.text('＋');
                }
            });

            // Category accordion toggles
            widget.on('click', '.bbc-category-toggle', function () {
                var items = $(this).siblings('.bbc-category-items');
                var chevron = $(this).find('.bbc-cat-chevron');
                if (items.is(':hidden')) {
                    items.slideDown(150);
                    chevron.html('&#9650;');
                } else {
                    items.slideUp(150);
                    chevron.html('&#9660;');
                }
            });

            // Initialize with first available type
            var initiallySelected = widget.find('input[name="' + widgetId + '_booking_type"]:checked');
            if (initiallySelected.length) {
                switchBookingType(initiallySelected.val());
            } else {
                switchBookingType('hourly');
            }

            // Ensure session selector is hidden on init
            var sessionSelector = document.getElementById(widgetId + '_session_selector');
            if (sessionSelector) {
                sessionSelector.style.display = 'none';
            }

            // Navigation - Continue to Details
            widget.find('#' + widgetId + '_next1').on('click', function () {
                var currentType = widget.find('input[name="' + widgetId + '_booking_type"]:checked').val();
                var validationError = '';

                if (!selectedStart) {
                    validationError = 'Please select a date';
                } else if (currentType === 'hourly') {
                    if (!widget.find('.bbc-duration-hourly .bbc-duration-btn.active').length) {
                        validationError = 'Please select a duration';
                    }
                } else if (currentType === 'daily') {
                    if (!selectedEnd) {
                        validationError = 'Please select an end date';
                    }
                } else if (currentType === 'weekly') {
                    if (!selectedEnd) {
                        validationError = 'Please select a start date';
                    }
                }

                if (validationError) {
                    alert(validationError);
                    return;
                }

                currentStep = 2;
                updateSteps();
            });

            // Step 2 - Review Details
            widget.find('#' + widgetId + '_next2').on('click', function () {
                var name = widget.find('#' + widgetId + '_name').val();
                var email = widget.find('#' + widgetId + '_email').val();

                if (!name || !email) {
                    alert('Please fill name and email');
                    return;
                }

                currentStep = 3;
                updateSteps();

                var selectedType = widget.find('input[name="' + widgetId + '_booking_type"]:checked');
                var typeLabel = selectedType.length ? selectedType.val().charAt(0).toUpperCase() + selectedType.val().slice(1) : '';

                var durationText = '';
                if (selectedDuration >= 168) {
                    var weeks = selectedDuration / 168;
                    durationText = weeks + ' week' + (weeks > 1 ? 's' : '');
                } else if (selectedDuration >= 24) {
                    var days = selectedDuration / 24;
                    durationText = days + ' day' + (days > 1 ? 's' : '');
                } else {
                    durationText = selectedDuration + ' hour' + (selectedDuration > 1 ? 's' : '');
                }

                var startStr = selectedStart ? formatDateDisplay(selectedStart) : '';
                var endStr = selectedEnd ? formatDateDisplay(selectedEnd) : '';
                var timeStr = '';

                if (selectedEnd && typeLabel !== 'Hourly') {
                    timeStr = startStr + ' — ' + endStr;
                } else {
                    timeStr = startStr;
                }

                var summaryText = timeStr + ' (' + typeLabel + ', ' + durationText + ')';
                widget.find('.bbc-summary-dates').text(summaryText);
                widget.find('.bbc-summary-guests').text(widget.find('#' + widgetId + '_guests').val());
                widget.find('.bbc-summary-base-price').text('$' + calculatedTotal.toFixed(2));

                // Include add-ons in the total
                var addonsTotal = calculateAddonsTotal();
                var grandTotal = calculatedTotal + addonsTotal;
                widget.find('.bbc-summary-total').text('$' + grandTotal.toFixed(2));
                if (addonsTotal > 0) {
                    widget.find('.bbc-summary-addons-total').text('$' + addonsTotal.toFixed(2));
                    widget.find('.bbc-addons-summary-row').show();
                } else {
                    widget.find('.bbc-addons-summary-row').hide();
                }
            });

            // Back button
            widget.find('.bbc-btn-prev-step').on('click', function () {
                currentStep--;
                updateSteps();
            });

            // Complete booking
            widget.find('#' + widgetId + '_complete').on('click', function () {
                var btn = $(this);
                btn.prop('disabled', true).text('Processing...');

                var paymentMethod = 'manual';
                var paymentRadio = widget.find('input[name="' + widgetId + '_payment_method"]:checked');
                if (paymentRadio.length) {
                    paymentMethod = paymentRadio.val();
                }

                var formData = new FormData();
                formData.append('action', 'bbc_create_booking');
                formData.append('nonce', boat_booking_ajax.nonce);
                formData.append('boat_id', boatId);
                // For hourly bookings selectedEnd is null; compute it from start + duration
                var endDateToSubmit = selectedEnd;
                if (!endDateToSubmit && selectedStart && selectedDuration > 0) {
                    endDateToSubmit = new Date(selectedStart.getTime() + selectedDuration * 3600 * 1000);
                }
                formData.append('start_date', selectedStart ? selectedStart.toISOString() : '');
                formData.append('end_date', endDateToSubmit ? endDateToSubmit.toISOString() : '');
                formData.append('guest_name', widget.find('#' + widgetId + '_name').val());
                formData.append('guest_email', widget.find('#' + widgetId + '_email').val());
                formData.append('guest_phone', widget.find('#' + widgetId + '_phone').val());
                formData.append('notes', widget.find('#' + widgetId + '_notes').val());

                // Include add-ons in the total
                var addonsTotal = calculateAddonsTotal();
                var grandTotal = calculatedTotal + addonsTotal;
                formData.append('total_price', grandTotal);
                formData.append('base_price', calculatedTotal);
                formData.append('addons_total', addonsTotal);
                formData.append('guests', widget.find('#' + widgetId + '_guests').val());
                formData.append('payment_method', paymentMethod);
                formData.append('booking_type', widget.find('input[name="' + widgetId + '_booking_type"]:checked').val() || 'hourly');
                formData.append('duration_hours', selectedDuration);

                // Send selected add-ons
                var selectedAddons = getSelectedAddons();
                formData.append('selected_addons', JSON.stringify(selectedAddons));

                $.ajax({
                    url: boat_booking_ajax.ajax_url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (!response.success) {
                            var msg = (response.data && response.data.message) ? response.data.message : 'Booking failed. Please try again.';
                            alert(msg);
                            btn.prop('disabled', false).text('Pay & Book Now');
                            return;
                        }
                        // For gateway payments the server returns a Stripe/PayPal redirect URL
                        if (response.data && response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            // Fallback: show inline success (manual / no redirect configured)
                            widget.find('.bbc-booking-step-content').hide();
                            widget.find('.bbc-booking-steps').hide();
                            widget.find('.bbc-success-message').show();
                            if (response.data && response.data.booking_id) {
                                widget.find('.bbc-ref').text(response.data.booking_id);
                            }
                        }
                    },
                    error: function () {
                        alert('Error. Please try again.');
                        btn.prop('disabled', false).text('Pay & Book Now');
                    }
                });
            });

            function updateSteps() {
                widget.find('.bbc-step').removeClass('active');
                widget.find('.bbc-step').eq(currentStep - 1).addClass('active');

                widget.find('.bbc-booking-step-content').removeClass('active');
                widget.find('.bbc-booking-step-content[data-step="' + currentStep + '"]').addClass('active');
            }
        });
    }

})(jQuery);
