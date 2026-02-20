/**
 * Boat Booking Core Admin Scripts
 */

jQuery(document).ready(function($) {
    
    // Gallery Image Upload
    var file_frame;
    
    $(document).on('click', '#bbc-add-gallery-images', function(e) {
        e.preventDefault();
        
        if (file_frame) {
            file_frame.open();
            return;
        }
        
        file_frame = wp.media.frames.file_frame = wp.media({
            title: 'Select Images',
            button: {
                text: 'Add to Gallery'
            },
            multiple: true
        });
        
        file_frame.on('select', function() {
            var attachments = file_frame.state().get('selection').toJSON();
            
            attachments.forEach(function(attachment) {
                var html = '<div class="bbc-gallery-item" data-id="' + attachment.id + '">';
                html += '<img src="' + attachment.sizes.thumbnail.url + '" alt="">';
                html += '<button type="button" class="bbc-remove-image button">×</button>';
                html += '<input type="hidden" name="bbc_gallery[]" value="' + attachment.id + '">';
                html += '</div>';
                
                $('#bbc-gallery-preview').append(html);
            });
        });
        
        file_frame.open();
    });
    
    // Remove Gallery Image
    $(document).on('click', '.bbc-remove-image', function(e) {
        e.preventDefault();
        $(this).closest('.bbc-gallery-item').remove();
    });
    
    // Tab Navigation (if needed)
    $('.bbc-tab-nav button').on('click', function() {
        var tabId = $(this).data('tab');
        
        $('.bbc-tab-nav button').removeClass('active');
        $(this).addClass('active');
        
        $('.bbc-tab-content').removeClass('active');
        $('#' + tabId).addClass('active');
    });
    
    // Sortable Gallery
    if ($('#bbc-gallery-preview').length) {
        $('#bbc-gallery-preview').sortable({
            items: '.bbc-gallery-item',
            cursor: 'move',
            opacity: 0.7
        });
    }
    
    // Amenities Select All/None
    $('.bbc-amenity-category h4').append('<span class="bbc-select-all" style="float:right;cursor:pointer;color:#0073aa;font-size:12px;font-weight:normal;">Select All</span>');
    
    $(document).on('click', '.bbc-select-all', function(e) {
        e.preventDefault();
        var $category = $(this).closest('.bbc-amenity-category');
        var $checkboxes = $category.find('input[type="checkbox"]');
        var allChecked = $checkboxes.length === $checkboxes.filter(':checked').length;
        
        $checkboxes.prop('checked', !allChecked);
        $(this).text(allChecked ? 'Select All' : 'Deselect All');
    });
    
});
