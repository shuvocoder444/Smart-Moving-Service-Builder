jQuery(document).ready(function($) {
    
    let tabIndex = $('.smart-moving-tab-wrapper').length;
    let singleItemIndex = $('.smart-moving-single-item').length;
    
    // ==========================================
    // TAB MANAGEMENT
    // ==========================================
    
    // Add new tab
    $('#smart-moving-add-tab').on('click', function() {
        const template = $('#smart-moving-tab-template').html();
        const newTab = template.replace(/\{\{TAB_INDEX\}\}/g, tabIndex);
        $('#smart-moving-tabs-container').append(newTab);
        tabIndex++;
    });
    
    // Remove tab
    $(document).on('click', '.smart-moving-remove-tab', function() {
        if (confirm('Are you sure you want to remove this tab and all its items?')) {
            $(this).closest('.smart-moving-tab-wrapper').remove();
            updateTabIndices();
        }
    });
    
    // Duplicate tab
    $(document).on('click', '.smart-moving-duplicate-tab', function() {
        const tabWrapper = $(this).closest('.smart-moving-tab-wrapper');
        const clonedTab = tabWrapper.clone();
        
        // Update tab name
        const tabName = clonedTab.find('.tab-name-input').val();
        clonedTab.find('.tab-name-input').val(tabName + ' (Copy)');
        
        // Insert after current tab
        tabWrapper.after(clonedTab);
        updateTabIndices();
    });
    
    // Toggle tab content
    $(document).on('click', '.smart-moving-toggle-tab', function() {
        const tabWrapper = $(this).closest('.smart-moving-tab-wrapper');
        const tabContent = tabWrapper.find('.tab-content');
        const icon = $(this).find('.dashicons');
        
        tabContent.slideToggle(200);
        icon.toggleClass('dashicons-arrow-down-alt2 dashicons-arrow-up-alt2');
    });
    
    // Make tabs sortable
    $('#smart-moving-tabs-container').sortable({
        handle: '.tab-drag-handle',
        placeholder: 'tab-placeholder',
        update: function(event, ui) {
            updateTabIndices();
        }
    });
    
    // ==========================================
    // TAB ITEMS MANAGEMENT
    // ==========================================
    
    // Add item to tab
    $(document).on('click', '.smart-moving-add-tab-item', function() {
        const tabIndex = $(this).data('tab-index');
        const itemsContainer = $(this).siblings('.tab-items-container');
        const itemIndex = itemsContainer.find('.smart-moving-tab-item').length;
        
        const template = $('#smart-moving-tab-item-template').html();
        const newItem = template.replace(/\{\{TAB_INDEX\}\}/g, tabIndex).replace(/\{\{ITEM_INDEX\}\}/g, itemIndex);
        
        itemsContainer.append(newItem);
    });
    
    // Remove item from tab
    $(document).on('click', '.smart-moving-remove-item', function() {
        if (confirm('Are you sure you want to remove this item?')) {
            const tabWrapper = $(this).closest('.smart-moving-tab-wrapper');
            $(this).closest('.smart-moving-tab-item').remove();
            updateTabItemIndices(tabWrapper);
        }
    });
    
    // Duplicate item
    $(document).on('click', '.smart-moving-duplicate-item', function() {
        const item = $(this).closest('.smart-moving-tab-item');
        const clonedItem = item.clone();
        
        // Update item name
        const itemName = clonedItem.find('.item-label-input').val();
        clonedItem.find('.item-label-input').val(itemName + ' (Copy)');
        
        item.after(clonedItem);
        
        const tabWrapper = $(this).closest('.smart-moving-tab-wrapper');
        updateTabItemIndices(tabWrapper);
    });
    
    // Toggle item details
    $(document).on('click', '.smart-moving-toggle-item', function() {
        const item = $(this).closest('.smart-moving-tab-item, .smart-moving-single-item');
        const details = item.find('.item-details');
        const icon = $(this).find('.dashicons');
        
        details.slideToggle(200);
        icon.toggleClass('dashicons-arrow-down-alt2 dashicons-arrow-up-alt2');
    });
    
    // Make items sortable within each tab
    $(document).on('mouseenter', '.tab-items-container', function() {
        if (!$(this).hasClass('ui-sortable')) {
            $(this).sortable({
                handle: '.item-drag-handle',
                placeholder: 'item-placeholder',
                update: function(event, ui) {
                    const tabWrapper = $(this).closest('.smart-moving-tab-wrapper');
                    updateTabItemIndices(tabWrapper);
                }
            });
        }
    });
    
    // ==========================================
    // SINGLE ITEMS MANAGEMENT
    // ==========================================
    
    // Add single item
    $('#smart-moving-add-single-item').on('click', function() {
        const template = $('#smart-moving-single-item-template').html();
        const newItem = template.replace(/\{\{INDEX\}\}/g, singleItemIndex);
        $('#smart-moving-single-items-container').append(newItem);
        singleItemIndex++;
    });
    
    // Remove single item
    $(document).on('click', '.smart-moving-remove-single-item', function() {
        if (confirm('Are you sure you want to remove this item?')) {
            $(this).closest('.smart-moving-single-item').remove();
            updateSingleItemIndices();
        }
    });
    
    // Make single items sortable
    $('#smart-moving-single-items-container').sortable({
        handle: '.item-drag-handle',
        placeholder: 'item-placeholder',
        update: function(event, ui) {
            updateSingleItemIndices();
        }
    });
    
    // ==========================================
    // IMAGE UPLOAD
    // ==========================================
    
    $(document).on('click', '.smart-moving-upload-image', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const wrapper = button.closest('.item-image-wrapper');
        
        const mediaUploader = wp.media({
            title: 'Choose Image',
            button: {
                text: 'Use this image'
            },
            multiple: false
        });
        
        mediaUploader.on('select', function() {
            const attachment = mediaUploader.state().get('selection').first().toJSON();
            wrapper.find('.item-image-id').val(attachment.id);
            wrapper.find('.item-image-preview').html('<img src="' + attachment.url + '" alt="">');
            wrapper.find('.smart-moving-remove-image').show();
        });
        
        mediaUploader.open();
    });
    
    $(document).on('click', '.smart-moving-remove-image', function(e) {
        e.preventDefault();
        
        const wrapper = $(this).closest('.item-image-wrapper');
        wrapper.find('.item-image-id').val('');
        wrapper.find('.item-image-preview').html('');
        $(this).hide();
    });
    
    // ==========================================
    // INDEX UPDATE FUNCTIONS
    // ==========================================
    
    function updateTabIndices() {
        $('.smart-moving-tab-wrapper').each(function(tabIdx) {
            $(this).attr('data-tab-index', tabIdx);
            
            // Update tab fields
            $(this).find('> .tab-header input[type="checkbox"]').attr('name', 'smart_moving_tabs[' + tabIdx + '][tab_enabled]');
            $(this).find('> .tab-header input[type="text"]').attr('name', 'smart_moving_tabs[' + tabIdx + '][tab_name]');
            $(this).find('.tab-items-container').attr('data-tab-index', tabIdx);
            $(this).find('.smart-moving-add-tab-item').attr('data-tab-index', tabIdx);
            
            // Update all items in this tab
            updateTabItemIndices($(this));
        });
        
        tabIndex = $('.smart-moving-tab-wrapper').length;
    }
    
    function updateTabItemIndices(tabWrapper) {
        const tabIdx = tabWrapper.attr('data-tab-index');
        
        tabWrapper.find('.smart-moving-tab-item').each(function(itemIdx) {
            $(this).attr('data-item-index', itemIdx);
            
            // Update all input names
            $(this).find('input[type="checkbox"]').attr('name', 'smart_moving_tabs[' + tabIdx + '][items][' + itemIdx + '][enabled]');
            $(this).find('.item-label-input').attr('name', 'smart_moving_tabs[' + tabIdx + '][items][' + itemIdx + '][label]');
            $(this).find('.item-price-input').attr('name', 'smart_moving_tabs[' + tabIdx + '][items][' + itemIdx + '][price]');
            $(this).find('textarea').attr('name', 'smart_moving_tabs[' + tabIdx + '][items][' + itemIdx + '][description]');
            $(this).find('.item-image-id').attr('name', 'smart_moving_tabs[' + tabIdx + '][items][' + itemIdx + '][image]');
        });
    }
    
    function updateSingleItemIndices() {
        $('.smart-moving-single-item').each(function(idx) {
            $(this).attr('data-index', idx);
            
            $(this).find('input[type="checkbox"]').attr('name', 'smart_moving_single_items[' + idx + '][enabled]');
            $(this).find('.item-label-input').attr('name', 'smart_moving_single_items[' + idx + '][label]');
            $(this).find('.item-price-input').attr('name', 'smart_moving_single_items[' + idx + '][price]');
            $(this).find('textarea').attr('name', 'smart_moving_single_items[' + idx + '][description]');
            $(this).find('.item-image-id').attr('name', 'smart_moving_single_items[' + idx + '][image]');
        });
        
        singleItemIndex = $('.smart-moving-single-item').length;
    }
    
    // ==========================================
    // SHORTCODE COPY
    // ==========================================
    
    $(document).on('click', '.smart-moving-copy-btn', function() {
        const shortcodeId = $(this).data('shortcode-id');
        const input = document.getElementById(shortcodeId);
        
        input.select();
        input.setSelectionRange(0, 99999);
        
        document.execCommand('copy');
        
        const originalText = $(this).text();
        $(this).text('Copied!');
        
        setTimeout(() => {
            $(this).text(originalText);
        }, 2000);
    });
    
});