jQuery(document).ready(function($) {
    'use strict';
    
    let map, directionsService, directionsRenderer;
    let distanceService;
    let selectedItems = {};
    let customItemCounter = 0;
    
    // ==========================================
    // GOOGLE MAPS INITIALIZATION
    // ==========================================
    
    function initGoogleMaps() {
        if (typeof google === 'undefined' || !google.maps) {
            setTimeout(initGoogleMaps, 1000);
            return;
        }
        
        distanceService = new google.maps.DistanceMatrixService();
        directionsService = new google.maps.DirectionsService();
        directionsRenderer = new google.maps.DirectionsRenderer({
            suppressMarkers: false,
            polylineOptions: {
                strokeColor: '#4285F4',
                strokeWeight: 6
            }
        });
        
        // Autocomplete on both address inputs
        $('.google-places-autocomplete').each(function() {
            var autocomplete = new google.maps.places.Autocomplete(this, {
                types: ['address']
            });
            autocomplete.addListener('place_changed', function() {
                var place = autocomplete.getPlace();
                if (place && place.geometry) {
                    setTimeout(updateRoute, 500);
                }
            });
        });
    }
    
    function updateRoute() {
        var pickupAddress = $('[name="pickup_address"]').val();
        var deliveryAddress = $('[name="delivery_address"]').val();
        
        if (!pickupAddress || !deliveryAddress) return;
        if (typeof google === 'undefined' || !google.maps) return;
        
        // Distance Matrix
        distanceService.getDistanceMatrix({
            origins: [pickupAddress],
            destinations: [deliveryAddress],
            travelMode: 'DRIVING',
            unitSystem: google.maps.UnitSystem.METRIC
        }, function(response, status) {
            if (status === 'OK' && response.rows[0].elements[0].status === 'OK') {
                var element = response.rows[0].elements[0];
                var distanceText = element.distance.text;
                var distanceKm = element.distance.value / 1000;
                
                $('#distance-value').text(distanceText);
                $('.smart-moving-distance-display').show();
                $('#hidden-distance').val(distanceText);
                
                $('.smart-moving-booking-form').data('distance-km', distanceKm);
                $('.smart-moving-booking-form').data('distance-text', distanceText);
                
                // Show distance charge below map
                var pricePerKm = parseFloat(smartMovingData.settings.price_per_km) || 0;
                var currency = smartMovingData.settings.currency_symbol || '$';
                $('#distance-charge-display').text(currency + (distanceKm * pricePerKm).toFixed(2));
                
                calculateTotal();
            }
        });
        
        // Directions route on map
        directionsService.route({
            origin: pickupAddress,
            destination: deliveryAddress,
            travelMode: 'DRIVING'
        }, function(response, status) {
            if (status === 'OK') {
                if (!map) {
                    map = new google.maps.Map(document.getElementById('map-container'), {
                        zoom: 8,
                        center: {lat: 23.8103, lng: 90.4125}
                    });
                    directionsRenderer.setMap(map);
                }
                $('.map-loading').hide();
                directionsRenderer.setDirections(response);
            }
        });
    }
    
    // ==========================================
    // FLOOR & ELEVATOR — reads directly from DOM
    // ==========================================
    
    // Floor select changed
    $(document).on('change', 'select[name="floor_from"], select[name="floor_to"]', function() {
        var name = $(this).attr('name'); // "floor_from" or "floor_to"
        var type = name === 'floor_from' ? 'from' : 'to';
        var floorPrice = parseFloat($(this).find(':selected').data('price')) || 0;
        
        // If elevator is checked for this side, floor price is 0
        var elevatorName = 'elevator_' + type;
        var elevatorChecked = $('input[name="' + elevatorName + '"]').is(':checked');
        
        if (elevatorChecked) {
            $('.smart-moving-booking-form').data('floor-' + type + '-price', 0);
        } else {
            $('.smart-moving-booking-form').data('floor-' + type + '-price', floorPrice);
        }
        
        calculateTotal();
    });
    
    // Elevator checkbox changed
    $(document).on('change', 'input[name="elevator_from"], input[name="elevator_to"]', function() {
        var name = $(this).attr('name'); // "elevator_from" or "elevator_to"
        var type = name === 'elevator_from' ? 'from' : 'to';
        var isChecked = $(this).is(':checked');
        var elevatorPrice = parseFloat($(this).data('price')) || 0;
        
        // Get current floor price from the corresponding select
        var floorSelect = $('select[name="floor_' + type + '"]');
        var floorPrice = parseFloat(floorSelect.find(':selected').data('price')) || 0;
        
        if (isChecked) {
            // Elevator checked - floor price becomes 0, elevator discount applies
            $('.smart-moving-booking-form').data('floor-' + type + '-price', 0);
            $('.smart-moving-booking-form').data('elevator-' + type + '-price', elevatorPrice);
        } else {
            // Elevator unchecked - floor price restored, elevator = 0
            $('.smart-moving-booking-form').data('floor-' + type + '-price', floorPrice);
            $('.smart-moving-booking-form').data('elevator-' + type + '-price', 0);
        }
        
        calculateTotal();
    });
    
    // ==========================================
    // PACKING OPTIONS
    // ==========================================
    
    $(document).on('change', 'input[name="packing_option"]', function() {
        calculateTotal();
    });
    
    // ==========================================
    // CUSTOM ITEMS MANAGEMENT
    // ==========================================
    
    $(document).on('click', '.smart-moving-add-custom-item', function() {
        customItemCounter++;
        var template = $('#custom-item-template').html();
        var itemHtml = template
            .replace(/\{\{ITEM_ID\}\}/g, 'custom_' + customItemCounter)
            .replace(/\{\{ITEM_NUMBER\}\}/g, customItemCounter);
        $('#custom-items-container').append(itemHtml);
        $('html, body').animate({
            scrollTop: $('#custom-items-container').children().last().offset().top - 100
        }, 500);
    });
    
    $(document).on('click', '.remove-custom-item', function() {
        if (confirm('Are you sure you want to remove this item?')) {
            $(this).closest('.custom-item-wrapper').fadeOut(300, function() {
                $(this).remove();
            });
        }
    });
    
    // Photo upload preview
    $(document).on('change', '.photo-input', function() {
        var file = this.files[0];
        var photoBox = $(this).closest('.photo-upload-box');
        var preview = photoBox.find('.photo-preview');
        
        if (file && file.type.startsWith('image/')) {
            var reader = new FileReader();
            reader.onload = function(e) {
                preview.html(
                    '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">' +
                    '<button type="button" class="remove-photo" style="position:absolute;top:5px;right:5px;width:28px;height:28px;background:#dc3232;border:none;border-radius:50%;cursor:pointer;z-index:2;">' +
                    '<span class="dashicons dashicons-no" style="color:#fff;font-size:16px;"></span></button>'
                );
                photoBox.css({ 'border-style': 'solid', 'border-color': '#2271b1' });
            };
            reader.readAsDataURL(file);
        }
    });
    
    $(document).on('click', '.remove-photo', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var photoBox = $(this).closest('.photo-upload-box');
        var photoIndex = photoBox.data('photo-index');
        photoBox.find('.photo-input').val('');
        photoBox.css({ 'border-style': 'dashed', 'border-color': '#ccc' });
        photoBox.find('.photo-preview').html(
            '<span class="dashicons dashicons-plus" style="font-size:32px;color:#999;"></span>' +
            '<span style="font-size:12px;color:#666;">Photo ' + (photoIndex + 1) + '</span>'
        );
    });
    
    // ==========================================
    // TAB SWITCHING
    // ==========================================
    
    $(document).on('click', '.smart-moving-tab-button', function() {
        var tabId = $(this).data('tab');
        $('.smart-moving-tab-button').removeClass('active');
        $(this).addClass('active');
        $('.smart-moving-tab-content').removeClass('active');
        $('#' + tabId).addClass('active');
    });
    
    // ==========================================
    // PRICE CALCULATION
    // ==========================================
    
    function calculateTotal() {
        var form = $('.smart-moving-booking-form');
        var itemsTotal = 0;
        var packingTotal = 0;
        var floorTotal = 0;
        var elevatorTotal = 0;
        
        // --- Items total (checked inventory checkboxes) ---
        $('.inventory-item-checkbox:checked').each(function() {
            var itemId = $(this).data('item-id');
            var item = $('.smart-moving-inventory-item-display[data-item-id="' + itemId + '"]');
            var price = parseFloat(item.data('price')) || 0;
            var quantity = parseInt(item.find('.qty-input').val()) || 1;
            itemsTotal += price * quantity;
            selectedItems[itemId] = { price: price, quantity: quantity };
        });
        
        // --- Packing total (read checked radio directly) ---
        var packingRadio = $('input[name="packing_option"]:checked');
        if (packingRadio.length) {
            packingTotal = parseFloat(packingRadio.data('price')) || 0;
        }
        
        // --- Distance total ---
        var distanceKm = parseFloat(form.data('distance-km')) || 0;
        var pricePerKm = parseFloat(smartMovingData.settings.price_per_km) || 0;
        var distanceTotal = distanceKm * pricePerKm;
        
        // --- Floor total: read directly from selects ---
        var floorFromPrice = parseFloat(form.data('floor-from-price')) || 0;
        var floorToPrice  = parseFloat(form.data('floor-to-price'))  || 0;
        
        // If data not set yet, read directly from DOM
        if (floorFromPrice === 0) {
            var fromSelect = $('select[name="floor_from"]');
            if (fromSelect.length && fromSelect.val() !== '') {
                floorFromPrice = parseFloat(fromSelect.find(':selected').data('price')) || 0;
                // If elevator_from is checked, floor price = 0
                if ($('input[name="elevator_from"]').is(':checked')) {
                    floorFromPrice = 0;
                }
            }
        }
        if (floorToPrice === 0) {
            var toSelect = $('select[name="floor_to"]');
            if (toSelect.length && toSelect.val() !== '') {
                floorToPrice = parseFloat(toSelect.find(':selected').data('price')) || 0;
                if ($('input[name="elevator_to"]').is(':checked')) {
                    floorToPrice = 0;
                }
            }
        }
        
        floorTotal = floorFromPrice + floorToPrice;
        
        // --- Elevator discount: read directly from checkboxes ---
        var elevatorFromPrice = parseFloat(form.data('elevator-from-price')) || 0;
        var elevatorToPrice   = parseFloat(form.data('elevator-to-price'))   || 0;
        
        if (elevatorFromPrice === 0 && $('input[name="elevator_from"]').is(':checked')) {
            elevatorFromPrice = parseFloat($('input[name="elevator_from"]').data('price')) || 0;
        }
        if (elevatorToPrice === 0 && $('input[name="elevator_to"]').is(':checked')) {
            elevatorToPrice = parseFloat($('input[name="elevator_to"]').data('price')) || 0;
        }
        
        elevatorTotal = elevatorFromPrice + elevatorToPrice;
        
        // --- Grand total: elevator is an ADDED CHARGE (floor becomes 0 when elevator checked) ---
        var grandTotal = itemsTotal + packingTotal + distanceTotal + floorTotal + elevatorTotal;
        if (grandTotal < 0) grandTotal = 0;
        
        // Apply minimum price
        var minPrice = parseFloat(smartMovingData.settings.minimum_price) || 0;
        if (grandTotal > 0 && grandTotal < minPrice) {
            grandTotal = minPrice;
        }
        
        // --- Update display ---
        var currency = smartMovingData.settings.currency_symbol || '$';
        $('#items-total').text(currency + itemsTotal.toFixed(2));
        $('#packing-charge').text(currency + packingTotal.toFixed(2));
        $('#distance-charge').text(currency + distanceTotal.toFixed(2));
        $('#floor-charges').text(currency + floorTotal.toFixed(2));
        $('#elevator-charge').text(currency + elevatorTotal.toFixed(2));
        $('#total-price').text(currency + grandTotal.toFixed(2));
        $('#hidden-total-price').val(grandTotal.toFixed(2));
        
        updateItemPrices(currency);
        form.data('total-price', grandTotal);
    }
    
    function updateItemPrices(currency) {
        $('.inventory-item-checkbox').each(function() {
            var itemId = $(this).data('item-id');
            var item = $('.smart-moving-inventory-item-display[data-item-id="' + itemId + '"]');
            var basePrice = parseFloat(item.data('price')) || 0;
            var quantity = parseInt(item.find('.qty-input').val()) || 1;
            var isChecked = $(this).is(':checked');
            
            if (isChecked && quantity > 1) {
                item.find('.inventory-item-price').html(
                    currency + (basePrice * quantity).toFixed(2) +
                    ' <small style="font-size:11px;font-weight:normal;color:#666;">(' + quantity + ' × ' + currency + basePrice.toFixed(2) + ')</small>'
                );
            } else {
                item.find('.inventory-item-price').text(currency + basePrice.toFixed(2));
            }
        });
    }
    
    // ==========================================
    // EVENT HANDLERS — items & quantity
    // ==========================================
    
    // Address blur fallback (if autocomplete didn't fire)
    $('.google-places-autocomplete').on('blur', function() {
        updateRoute();
    });
    
    // Item checkbox
    $(document).on('change', '.inventory-item-checkbox', function() {
        var itemId = $(this).data('item-id');
        var item = $('.smart-moving-inventory-item-display[data-item-id="' + itemId + '"]');
        
        if ($(this).is(':checked')) {
            item.addClass('selected');
        } else {
            item.removeClass('selected');
            delete selectedItems[itemId];
        }
        calculateTotal();
    });
    
    // Quantity +
    $(document).on('click', '.qty-plus', function() {
        var itemId = $(this).data('item-id');
        var input = $('.qty-input[data-item-id="' + itemId + '"]');
        var val = parseInt(input.val()) || 1;
        input.val(val + 1);
        
        // Auto-check the item if not checked
        var checkbox = $('.inventory-item-checkbox[data-item-id="' + itemId + '"]');
        if (!checkbox.is(':checked')) {
            checkbox.prop('checked', true);
            checkbox.closest('.smart-moving-inventory-item-display').addClass('selected');
        }
        calculateTotal();
    });
    
    // Quantity -
    $(document).on('click', '.qty-minus', function() {
        var itemId = $(this).data('item-id');
        var input = $('.qty-input[data-item-id="' + itemId + '"]');
        var val = parseInt(input.val()) || 1;
        if (val > 1) {
            input.val(val - 1);
            calculateTotal();
        }
    });
    
    // Quantity manual input
    $(document).on('change', '.qty-input', function() {
        var val = parseInt($(this).val()) || 1;
        if (val < 1) $(this).val(1);
        calculateTotal();
    });
    
    // ==========================================
    // FORM SUBMISSION
    // ==========================================
    
    $('.smart-moving-booking-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('.smart-moving-submit-btn');
        var messageDiv = form.closest('.smart-moving-service-form').find('.smart-moving-message');
        
        // Recalculate one final time before sending
        calculateTotal();
        
        submitBtn.prop('disabled', true).text('Processing...');
        messageDiv.removeClass('success error').html('');
        
        var formData = new FormData(this);
        
        // *** CRITICAL: append action and nonce ***
        formData.append('action', 'smart_moving_submit_booking');
        formData.append('nonce', smartMovingData.nonce);
        
        // Append calculated prices
        formData.append('total_price', form.data('total-price') || 0);
        formData.append('distance', form.data('distance-text') || '');
        
        // Append per-item prices for server verification
        $('.inventory-item-checkbox:checked').each(function() {
            var itemId = $(this).data('item-id');
            var item = $('.smart-moving-inventory-item-display[data-item-id="' + itemId + '"]');
            formData.append('inventory[' + itemId + '][price]', item.data('price'));
        });
        
        // Floor & elevator prices
        formData.append('floor_from_price', form.data('floor-from-price') || 0);
        formData.append('floor_to_price', form.data('floor-to-price') || 0);
        formData.append('elevator_from_price_actual', form.data('elevator-from-price') || 0);
        formData.append('elevator_to_price_actual', form.data('elevator-to-price') || 0);
        
        $.ajax({
            url: smartMovingData.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    messageDiv.addClass('success').html('<p>' + response.data.message + '</p>');
                    
                    if (response.data.redirect) {
                        // WooCommerce - go to checkout
                        setTimeout(function() {
                            window.location.href = response.data.redirect;
                        }, 1500);
                    } else {
                        // Non-WooCommerce: reset form
                        form[0].reset();
                        $('.inventory-item-checkbox').prop('checked', false);
                        $('.smart-moving-inventory-item-display').removeClass('selected');
                        $('.qty-input').val(1);
                        selectedItems = {};
                        $('.smart-moving-distance-display').hide();
                        $('#custom-items-container').empty();
                        $('.smart-moving-booking-form').data('distance-km', 0);
                        $('.smart-moving-booking-form').data('distance-text', '');
                        $('.smart-moving-booking-form').data('floor-from-price', 0);
                        $('.smart-moving-booking-form').data('floor-to-price', 0);
                        $('.smart-moving-booking-form').data('elevator-from-price', 0);
                        $('.smart-moving-booking-form').data('elevator-to-price', 0);
                        calculateTotal();
                        
                        $('html, body').animate({ scrollTop: messageDiv.offset().top - 100 }, 500);
                    }
                } else {
                    messageDiv.addClass('error').html('<p>' + response.data.message + '</p>');
                }
            },
            error: function(xhr, status, error) {
                messageDiv.addClass('error').html('<p>An error occurred. Please try again.</p>');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(submitBtn.data('original-text') || 'Submit Request');
            }
        });
    });
    
    $('.smart-moving-submit-btn').each(function() {
        $(this).data('original-text', $(this).text());
    });
    
    // ==========================================
    // INITIALIZE
    // ==========================================
    
    $('.smart-moving-booking-form').data('floor-from-price', 0);
    $('.smart-moving-booking-form').data('floor-to-price', 0);
    $('.smart-moving-booking-form').data('elevator-from-price', 0);
    $('.smart-moving-booking-form').data('elevator-to-price', 0);
    
    initGoogleMaps();
    calculateTotal();
    
});