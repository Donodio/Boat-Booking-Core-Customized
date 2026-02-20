/**
 * Boat Booking Core - Admin Dashboard Scripts
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        // Initialize date pickers
        if ($('.bbc-date-picker').length) {
            $('.bbc-date-picker').flatpickr({
                dateFormat: 'Y-m-d',
                allowInput: true
            });
        }
        
        // Date range picker for add booking form
        if ($('.bbc-daterange-picker').length) {
            var dateRangePicker = $('.bbc-daterange-picker').flatpickr({
                mode: 'range',
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                time_24hr: false,
                minuteIncrement: 30,
                onChange: function(selectedDates, dateStr, instance) {
                    if (selectedDates.length === 2) {
                        $('#start_date').val(instance.formatDate(selectedDates[0], 'Y-m-d H:i:s'));
                        $('#end_date').val(instance.formatDate(selectedDates[1], 'Y-m-d H:i:s'));
                    }
                }
            });
        }
        
        // Status update via AJAX
        $(document).on('change', '.bbc-status-select', function() {
            var $select = $(this);
            var bookingId = $select.data('booking-id');
            var newStatus = $select.val();
            
            $select.prop('disabled', true);
            
            $.ajax({
                url: bbc_dashboard.ajax_url,
                type: 'POST',
                data: {
                    action: 'bbc_update_booking_status',
                    nonce: bbc_dashboard.nonce,
                    booking_id: bookingId,
                    status: newStatus
                },
                success: function(response) {
                    if (response.success) {
                        // Update status class
                        $select.removeClass('status-pending_approval status-confirmed status-pending_payment status-completed status-cancelled');
                        $select.addClass('status-' + newStatus);
                        
                        // Show success message
                        showNotice('success', bbc_dashboard.strings.status_updated);
                    } else {
                        showNotice('error', response.data.message || bbc_dashboard.strings.error);
                    }
                },
                error: function() {
                    showNotice('error', bbc_dashboard.strings.error);
                },
                complete: function() {
                    $select.prop('disabled', false);
                }
            });
        });
        
        // Delete booking
        $(document).on('click', '.bbc-delete-booking', function(e) {
            e.preventDefault();
            
            if (!confirm(bbc_dashboard.strings.confirm_delete)) {
                return;
            }
            
            var $button = $(this);
            var bookingId = $button.data('booking-id');
            
            $button.prop('disabled', true).text('Deleting...');
            
            $.ajax({
                url: bbc_dashboard.ajax_url,
                type: 'POST',
                data: {
                    action: 'bbc_delete_booking',
                    nonce: bbc_dashboard.nonce,
                    booking_id: bookingId
                },
                success: function(response) {
                    if (response.success) {
                        $button.closest('tr').fadeOut(300, function() {
                            $(this).remove();
                        });
                        showNotice('success', response.data.message);
                    } else {
                        showNotice('error', response.data.message || bbc_dashboard.strings.error);
                        $button.prop('disabled', false).text('Delete');
                    }
                },
                error: function() {
                    showNotice('error', bbc_dashboard.strings.error);
                    $button.prop('disabled', false).text('Delete');
                }
            });
        });
        
        // Export to CSV
        $(document).on('click', '.bbc-export-btn', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var originalText = $button.text();
            
            $button.prop('disabled', true).text('Exporting...');
            
            $.ajax({
                url: bbc_dashboard.ajax_url,
                type: 'POST',
                data: {
                    action: 'bbc_export_bookings',
                    nonce: bbc_dashboard.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Download the CSV file
                        var csvContent = atob(response.data.csv);
                        var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                        var link = document.createElement('a');
                        
                        if (link.download !== undefined) {
                            var url = URL.createObjectURL(blob);
                            link.setAttribute('href', url);
                            link.setAttribute('download', response.data.filename);
                            link.style.visibility = 'hidden';
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }
                        
                        showNotice('success', 'Bookings exported successfully.');
                    } else {
                        showNotice('error', response.data.message || bbc_dashboard.strings.error);
                    }
                },
                error: function() {
                    showNotice('error', bbc_dashboard.strings.error);
                },
                complete: function() {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });
        
        // Calculate price button
        $(document).on('click', '#bbc-calculate-price', function(e) {
            e.preventDefault();
            
            var boatId = $('#boat_id').val();
            var startDate = $('#start_date').val();
            var endDate = $('#end_date').val();
            
            if (!boatId || !startDate || !endDate) {
                alert('Please select a boat and date range first.');
                return;
            }
            
            var $button = $(this);
            $button.prop('disabled', true).text('Calculating...');
            
            $.ajax({
                url: bbc_dashboard.ajax_url,
                type: 'POST',
                data: {
                    action: 'bbc_calculate_price',
                    nonce: bbc_dashboard.nonce,
                    boat_id: boatId,
                    start_date: startDate,
                    end_date: endDate
                },
                success: function(response) {
                    if (response.success) {
                        $('#total_price').val(response.data.price);
                    } else {
                        alert(response.data.message || 'Could not calculate price.');
                    }
                },
                error: function() {
                    alert('Error calculating price.');
                },
                complete: function() {
                    $button.prop('disabled', false).text('Calculate Price');
                }
            });
        });
        
        // Helper function to show admin notices
        function showNotice(type, message) {
            var noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
            var notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Insert after the h1
            $('.wrap h1').first().after(notice);
            
            // Auto-dismiss after 3 seconds
            setTimeout(function() {
                notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
        
    });
    
})(jQuery);
