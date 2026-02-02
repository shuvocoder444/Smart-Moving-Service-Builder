<?php
/**
 * Checkout Page Template with Map
 * Shows complete order summary with route map
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get order data from session or transient
$order_data = isset($_SESSION['smart_moving_order']) ? $_SESSION['smart_moving_order'] : get_transient('smart_moving_order_' . session_id());

if (!$order_data) {
    wp_redirect(home_url());
    exit;
}

$settings = get_option('smart_moving_settings', array());
$currency = isset($settings['currency_symbol']) ? $settings['currency_symbol'] : '$';
$api_key = isset($settings['google_maps_api_key']) ? $settings['google_maps_api_key'] : '';
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('Checkout - Moving Service', 'smart-moving'); ?></title>
    <?php wp_head(); ?>
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        background: #f5f7fa;
        margin: 0;
        padding: 0;
    }
    
    .checkout-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
    }
    
    .checkout-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .checkout-header h1 {
        font-size: 36px;
        color: #2d3748;
        margin-bottom: 10px;
    }
    
    .checkout-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 30px;
    }
    
    .checkout-main {
        display: flex;
        flex-direction: column;
        gap: 25px;
    }
    
    .checkout-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.07);
        padding: 30px;
    }
    
    .card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }
    
    .card-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
    }
    
    .card-header h2 {
        margin: 0;
        font-size: 22px;
        color: #2d3748;
    }
    
    /* Map Card */
    .map-container {
        height: 400px;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 20px;
        border: 3px solid #e2e8f0;
    }
    
    .route-info {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .route-point {
        padding: 15px;
        background: #f7fafc;
        border-radius: 10px;
        border-left: 4px solid #667eea;
    }
    
    .route-point.destination {
        border-left-color: #f56565;
    }
    
    .route-label {
        font-size: 12px;
        color: #718096;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .route-address {
        color: #2d3748;
        font-weight: 500;
    }
    
    .distance-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #edf2f7;
        padding: 10px 20px;
        border-radius: 20px;
        margin-top: 15px;
    }
    
    .distance-badge strong {
        color: #667eea;
    }
    
    /* Items List */
    .items-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        background: #f7fafc;
        border-radius: 10px;
    }
    
    .item-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .item-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 700;
        font-size: 18px;
    }
    
    .item-details h4 {
        margin: 0 0 5px 0;
        color: #2d3748;
    }
    
    .item-quantity {
        font-size: 13px;
        color: #718096;
    }
    
    .item-price {
        font-size: 18px;
        font-weight: 700;
        color: #667eea;
    }
    
    /* Order Summary Sidebar */
    .order-summary {
        position: sticky;
        top: 20px;
        height: fit-content;
    }
    
    .summary-rows {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .summary-row.total {
        border-top: 2px solid #667eea;
        border-bottom: none;
        padding-top: 20px;
        margin-top: 10px;
    }
    
    .summary-row.total .summary-value {
        font-size: 28px;
        color: #667eea;
    }
    
    .summary-label {
        color: #718096;
        font-weight: 500;
    }
    
    .summary-value {
        font-weight: 700;
        color: #2d3748;
        font-size: 18px;
    }
    
    .checkout-button {
        width: 100%;
        padding: 18px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 18px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    
    .checkout-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
    }
    
    .security-badge {
        text-align: center;
        margin-top: 15px;
        padding: 12px;
        background: #f7fafc;
        border-radius: 8px;
        font-size: 13px;
        color: #718096;
    }
    
    /* Customer Info */
    .customer-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
    
    .info-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    .info-label {
        font-size: 13px;
        color: #718096;
        text-transform: uppercase;
        font-weight: 600;
    }
    
    .info-value {
        color: #2d3748;
        font-weight: 500;
        font-size: 16px;
    }
    
    @media (max-width: 968px) {
        .checkout-grid {
            grid-template-columns: 1fr;
        }
        
        .order-summary {
            position: static;
        }
        
        .customer-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>
<body>
    
<div class="checkout-container">
    <div class="checkout-header">
        <h1>🚚 <?php _e('Checkout', 'smart-moving'); ?></h1>
        <p><?php _e('Review your moving service details', 'smart-moving'); ?></p>
    </div>
    
    <div class="checkout-grid">
        <!-- Main Content -->
        <div class="checkout-main">
            
            <!-- Route Map -->
            <div class="checkout-card">
                <div class="card-header">
                    <div class="card-icon">🗺️</div>
                    <h2><?php _e('Moving Route', 'smart-moving'); ?></h2>
                </div>
                
                <div id="checkout-map" class="map-container"></div>
                
                <div class="route-info">
                    <div class="route-point">
                        <div class="route-label"><?php _e('Pickup Location', 'smart-moving'); ?></div>
                        <div class="route-address"><?php echo esc_html($order_data['pickup_address']); ?></div>
                    </div>
                    <div class="route-point destination">
                        <div class="route-label"><?php _e('Delivery Location', 'smart-moving'); ?></div>
                        <div class="route-address"><?php echo esc_html($order_data['delivery_address']); ?></div>
                    </div>
                </div>
                
                <?php if (!empty($order_data['distance'])): ?>
                <div class="distance-badge">
                    <span>📏</span>
                    <strong><?php echo esc_html($order_data['distance']); ?></strong>
                    <?php if (!empty($order_data['duration'])): ?>
                        <span>•</span>
                        <span>⏱️ <?php echo esc_html($order_data['duration']); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Selected Items -->
            <?php if (!empty($order_data['inventory'])): ?>
            <div class="checkout-card">
                <div class="card-header">
                    <div class="card-icon">📦</div>
                    <h2><?php _e('Selected Items', 'smart-moving'); ?></h2>
                </div>
                
                <div class="items-list">
                    <?php foreach ($order_data['inventory'] as $item_id => $item): ?>
                    <div class="item-row">
                        <div class="item-info">
                            <div class="item-icon"><?php echo intval($item['quantity']); ?>x</div>
                            <div class="item-details">
                                <h4><?php echo esc_html(ucwords(str_replace('_', ' ', $item_id))); ?></h4>
                                <div class="item-quantity"><?php printf(__('Quantity: %d', 'smart-moving'), $item['quantity']); ?></div>
                            </div>
                        </div>
                        <div class="item-price"><?php echo $currency . number_format($item['price'] * $item['quantity'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Customer Information -->
            <div class="checkout-card">
                <div class="card-header">
                    <div class="card-icon">👤</div>
                    <h2><?php _e('Customer Information', 'smart-moving'); ?></h2>
                </div>
                
                <div class="customer-grid">
                    <div class="info-field">
                        <div class="info-label"><?php _e('Full Name', 'smart-moving'); ?></div>
                        <div class="info-value"><?php echo esc_html($order_data['customer_name']); ?></div>
                    </div>
                    <div class="info-field">
                        <div class="info-label"><?php _e('Email', 'smart-moving'); ?></div>
                        <div class="info-value"><?php echo esc_html($order_data['customer_email']); ?></div>
                    </div>
                    <div class="info-field">
                        <div class="info-label"><?php _e('Phone', 'smart-moving'); ?></div>
                        <div class="info-value"><?php echo esc_html($order_data['customer_phone']); ?></div>
                    </div>
                    <?php if (!empty($order_data['preferred_date'])): ?>
                    <div class="info-field">
                        <div class="info-label"><?php _e('Preferred Date', 'smart-moving'); ?></div>
                        <div class="info-value"><?php echo esc_html($order_data['preferred_date']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
        
        <!-- Order Summary Sidebar -->
        <div class="order-summary">
            <div class="checkout-card">
                <div class="card-header">
                    <div class="card-icon">💰</div>
                    <h2><?php _e('Order Summary', 'smart-moving'); ?></h2>
                </div>
                
                <div class="summary-rows">
                    <div class="summary-row">
                        <span class="summary-label"><?php _e('Items Total', 'smart-moving'); ?></span>
                        <span class="summary-value"><?php echo $currency . number_format($order_data['items_total'] ?? 0, 2); ?></span>
                    </div>
                    
                    <?php if (!empty($order_data['distance_charge'])): ?>
                    <div class="summary-row">
                        <span class="summary-label"><?php _e('Distance Charge', 'smart-moving'); ?></span>
                        <span class="summary-value"><?php echo $currency . number_format($order_data['distance_charge'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($order_data['floor_charges'])): ?>
                    <div class="summary-row">
                        <span class="summary-label"><?php _e('Floor Charges', 'smart-moving'); ?></span>
                        <span class="summary-value"><?php echo $currency . number_format($order_data['floor_charges'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($order_data['elevator_charges'])): ?>
                    <div class="summary-row">
                        <span class="summary-label"><?php _e('Elevator Service', 'smart-moving'); ?></span>
                        <span class="summary-value"><?php echo $currency . number_format($order_data['elevator_charges'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row total">
                        <span class="summary-label"><?php _e('Total Amount', 'smart-moving'); ?></span>
                        <span class="summary-value"><?php echo $currency . number_format($order_data['total_price'], 2); ?></span>
                    </div>
                </div>
                
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="smart_moving_process_checkout">
                    <?php wp_nonce_field('smart_moving_checkout'); ?>
                    <button type="submit" class="checkout-button">
                        <?php _e('Confirm & Pay', 'smart-moving'); ?> 💳
                    </button>
                </form>
                
                <div class="security-badge">
                    🔒 <?php _e('Secure checkout powered by SSL', 'smart-moving'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($api_key): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo esc_attr($api_key); ?>&libraries=places"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const pickup = '<?php echo esc_js($order_data['pickup_address']); ?>';
    const delivery = '<?php echo esc_js($order_data['delivery_address']); ?>';
    
    if (pickup && delivery && typeof google !== 'undefined') {
        const map = new google.maps.Map(document.getElementById('checkout-map'), {
            zoom: 8,
            center: {lat: 23.8103, lng: 90.4125},
            styles: [
                {
                    "featureType": "all",
                    "elementType": "geometry",
                    "stylers": [{"color": "#f5f5f5"}]
                },
                {
                    "featureType": "water",
                    "elementType": "geometry",
                    "stylers": [{"color": "#c9e7ff"}]
                }
            ]
        });
        
        const directionsService = new google.maps.DirectionsService();
        const directionsRenderer = new google.maps.DirectionsRenderer({
            map: map,
            suppressMarkers: false,
            polylineOptions: {
                strokeColor: '#667eea',
                strokeWeight: 6,
                strokeOpacity: 0.8
            }
        });
        
        directionsService.route({
            origin: pickup,
            destination: delivery,
            travelMode: 'DRIVING'
        }, function(response, status) {
            if (status === 'OK') {
                directionsRenderer.setDirections(response);
            }
        });
    }
});
</script>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>