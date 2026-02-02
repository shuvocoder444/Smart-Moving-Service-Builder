jQuery(document).ready(function($) {
    
    let floorIndex = $('#floor-pricing-rows tr').length;
    
    // Add floor row
    $('#add-floor-row').on('click', function() {
        const template = $('#floor-pricing-row-template').html();
        const newRow = template.replace(/\{\{INDEX\}\}/g, floorIndex);
        $('#floor-pricing-rows').append(newRow);
        floorIndex++;
    });
    
    // Remove floor row
    $(document).on('click', '.remove-floor-row', function() {
        if ($('#floor-pricing-rows tr').length > 1) {
            $(this).closest('tr').remove();
            updateFloorIndices();
        } else {
            alert('At least one floor must be defined.');
        }
    });
    
    function updateFloorIndices() {
        $('#floor-pricing-rows tr').each(function(index) {
            $(this).find('input').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    const newName = name.replace(/\[\d+\]/, '[' + index + ']');
                    $(this).attr('name', newName);
                }
            });
        });
        floorIndex = $('#floor-pricing-rows tr').length;
    }
    
});