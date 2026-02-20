/**
 * Availability Blocker Admin Scripts
 */

jQuery(document).ready(function($) {
    
    // Initialize date range picker
    if ($('.bbc-daterange-picker').length) {
        $('.bbc-daterange-picker').flatpickr({
            mode: 'range',
            enableTime: true,
            dateFormat: 'Y-m-d H:i',
            time_24hr: false,
            minuteIncrement: 30,
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    $('#block_start_date').val(instance.formatDate(selectedDates[0], 'Y-m-d H:i:s'));
                    $('#block_end_date').val(instance.formatDate(selectedDates[1], 'Y-m-d H:i:s'));
                }
            }
        });
    }
    
    // Add block form submission
    $('#bbc-add-block-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');
        
        $submitBtn.prop('disabled', true).text('Adding...');
        
        $.ajax({
            url: bbc_blocks.ajax_url,
            type: 'POST',
            data: {
                action: 'bbc_add_block',
                nonce: bbc_blocks.nonce,
                boat_id: $('#block_boat_id').val(),
                start_date: $('#block_start_date').val(),
                end_date: $('#block_end_date').val(),
                reason: $('#block_reason').val()
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    location.reload();
                } else {
                    alert(response.data.message || 'An error occurred.');
                    $submitBtn.prop('disabled', false).text('Block Dates');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $submitBtn.prop('disabled', false).text('Block Dates');
            }
        });
    });
    
    // Delete block
    $(document).on('click', '.bbc-delete-block', function(e) {
        e.preventDefault();
        
        if (!confirm(bbc_blocks.strings.confirm_delete)) {
            return;
        }
        
        var $button = $(this);
        var blockId = $button.data('block-id');
        
        $button.prop('disabled', true).text('Removing...');
        
        $.ajax({
            url: bbc_blocks.ajax_url,
            type: 'POST',
            data: {
                action: 'bbc_delete_block',
                nonce: bbc_blocks.nonce,
                block_id: blockId
            },
            success: function(response) {
                if (response.success) {
                    $button.closest('tr').fadeOut(300, function() {
                        $(this).remove();
                    });
                } else {
                    alert(response.data.message || 'An error occurred.');
                    $button.prop('disabled', false).text('Remove');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                $button.prop('disabled', false).text('Remove');
            }
        });
    });
    
});
