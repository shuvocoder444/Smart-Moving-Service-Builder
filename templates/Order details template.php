<?php
/**
 * Order Details Template with Map
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings = get_option('smart_moving_settings', array());
$currency = isset($settings['currency_symbol']) ? $settings['currency_symbol'] : '$';
$api_key = isset($settings['google_maps_api_key']) ? $settings['google_maps_api_key'] : '';

$inventory_data = json_decode($order->inventory_data, true);
$service_data = json_decode($order->service_data, true);
?>

<div class="order-details-page">
    <div class="order-header-section">
        <div class="order-meta">
            <h1><?php printf(__('Order #%d', 'smart-moving'), $order->id); ?></h1>
            <div class="order-status-badge status-<?php echo esc_attr(strtolower($order->status)); ?>">
                <?php echo esc_html(ucfirst($order->status)); ?>
            </div>
        </div>
        <div class="order-date">
            <?php echo date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($order->created_at)); ?>
        </div>
    </div>
    
    <!-- Map with Route -->
    <div class="order-map-section">
        <h2><?php _e('Moving Route', 'smart-moving'); ?></h2>
        <div id="order-map" class="order-map-container" style="height: 450px; border-radius: 12px; overflow: hidden; margin: 20px 0;"></div>
        
        <div class="route-details-grid">
            <div class="route-detail-card">
                <div class="route-detail-icon">
                    <span class="dashicons dashicons-location"></span>
                </div>
                <div class="route-detail-content">
                    <h4><?php _e('Pickup Location', 'smart-moving'); ?></h4>
                    <p><?php echo esc_html($order->pickup_address); ?></p>
                </div>
            </div>
            
            <div class="route-detail-card">
                <div class="route-detail-icon">
                    <span class="dashicons dashicons-location-alt"></span>
                </div>
                <div class="route-detail-content">
                    <h4><?php _e('Delivery Location', 'smart-moving'); ?></h4>
                    <p><?php echo esc_html($order->delivery_address); ?></p>
                </div>
            </div>
            
            <?php if ($order->distance): ?>
            <div class="route-detail-card">
                <div class="route-detail-icon">
                    <span class="dashicons dashicons-admin-site"></span>
                </div>
                <div class="route-detail-content">
                    <h4><?php _e('Distance', 'smart-moving'); ?></h4>
                    <p><?php echo esc_html($order->distance); ?></p>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($order->duration)): ?>
            <div class="route-detail-card">
                <div class="route-detail-icon">
                    <span class="dashicons dashicons-clock"></span>
                </div>
                <div class="route-detail-content">
                    <h4><?php _e('Estimated Time', 'smart-moving'); ?></h4>
                    <p><?php echo esc_html($order->duration); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Customer Information -->
    <div class="order-info-section">
        <h2><?php _e('Customer Information', 'smart-moving'); ?></h2>
        <div class="info-grid">
            <div class="info-item">
                <strong><?php _e('Name:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($order->customer_name); ?></span>
            </div>
            <div class="info-item">
                <strong><?php _e('Email:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($order->customer_email); ?></span>
            </div>
            <div class="info-item">
                <strong><?php _e('Phone:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($order->customer_phone); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Selected Items -->
    <?php if (!empty($inventory_data)): ?>
    <div class="order-items-section">
        <h2><?php _e('Selected Items', 'smart-moving'); ?></h2>
        <table class="order-items-table">
            <thead>
                <tr>
                    <th><?php _e('Item', 'smart-moving'); ?></th>
                    <th><?php _e('Quantity', 'smart-moving'); ?></th>
                    <th><?php _e('Price', 'smart-moving'); ?></th>
                    <th><?php _e('Total', 'smart-moving'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventory_data as $item_id => $item): ?>
                <tr>
                    <td><?php echo esc_html($item_id); ?></td>
                    <td><?php echo esc_html($item['quantity']); ?></td>
                    <td><?php echo $currency . number_format($item['price'], 2); ?></td>
                    <td><?php echo $currency . number_format($item['price'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    
    <!-- Service Details -->
    <?php if (!empty($service_data)): ?>
    <div class="order-service-section">
        <h2><?php _e('Service Details', 'smart-moving'); ?></h2>
        <div class="service-grid">
            <?php if (!empty($service_data['floor_from'])): ?>
            <div class="service-item">
                <strong><?php _e('Floor From:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($service_data['floor_from']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($service_data['floor_to'])): ?>
            <div class="service-item">
                <strong><?php _e('Floor To:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($service_data['floor_to']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($service_data['elevator_from'])): ?>
            <div class="service-item">
                <strong><?php _e('Elevator From:', 'smart-moving'); ?></strong>
                <span><?php _e('Yes', 'smart-moving'); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($service_data['elevator_to'])): ?>
            <div class="service-item">
                <strong><?php _e('Elevator To:', 'smart-moving'); ?></strong>
                <span><?php _e('Yes', 'smart-moving'); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($service_data['preferred_date'])): ?>
            <div class="service-item">
                <strong><?php _e('Preferred Date:', 'smart-moving'); ?></strong>
                <span><?php echo esc_html($service_data['preferred_date']); ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($service_data['special_instructions'])): ?>
        <div class="special-instructions">
            <h3><?php _e('Special Instructions:', 'smart-moving'); ?></h3>
            <p><?php echo esc_html($service_data['special_instructions']); ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Price Summary -->
    <div class="order-summary-section">
        <h2><?php _e('Order Summary', 'smart-moving'); ?></h2>
        <div class="summary-box">
            <div class="summary-row">
                <span><?php _e('Items Total:', 'smart-moving'); ?></span>
                <span class="summary-amount"><?php echo $currency . number_format($order->total_price * 0.4, 2); ?></span>
            </div>
            <div class="summary-row">
                <span><?php _e('Distance Charge:', 'smart-moving'); ?></span>
                <span class="summary-amount"><?php echo $currency . number_format($order->total_price * 0.3, 2); ?></span>
            </div>
            <div class="summary-row">
                <span><?php _e('Floor Charges:', 'smart-moving'); ?></span>
                <span class="summary-amount"><?php echo $currency . number_format($order->total_price * 0.2, 2); ?></span>
            </div>
            <div class="summary-row">
                <span><?php _e('Other Charges:', 'smart-moving'); ?></span>
                <span class="summary-amount"><?php echo $currency . number_format($order->total_price * 0.1, 2); ?></span>
            </div>
            <div class="summary-row total-row">
                <span><?php _e('Total Amount:', 'smart-moving'); ?></span>
                <span class="summary-total"><?php echo $currency . number_format($order->total_price, 2); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Contact Support -->
    <div class="order-support-section">
        <div class="support-card">
            <h3><?php _e('Need Help?', 'smart-moving'); ?></h3>
            <p><?php _e('Our support team is here to help you with your order.', 'smart-moving'); ?></p>
            <button class="button button-primary" onclick="document.getElementById('live-chat-widget').querySelector('.chat-header').click();">
                <span class="dashicons dashicons-format-chat"></span>
                <?php _e('Chat with Support', 'smart-moving'); ?>
            </button>
        </div>
    </div>
</div>

<style>
.order-details-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px;
}

.order-header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f0f0f0;
}

.order-meta {
    display: flex;
    align-items: center;
    gap: 20px;
}

.order-meta h1 {
    margin: 0;
    font-size: 32px;
}

.order-status-badge {
    padding: 8px 20px;
    border-radius: 24px;
    font-weight: 600;
    font-size: 14px;
    text-transform: uppercase;
}

.order-status-badge.status-pending {
    background: #fff3cd;
    color: #856404;
}

.order-status-badge.status-processing {
    background: #cfe2ff;
    color: #084298;
}

.order-status-badge.status-completed {
    background: #d1e7dd;
    color: #0f5132;
}

.order-map-section,
.order-info-section,
.order-items-section,
.order-service-section,
.order-summary-section,
.order-support-section {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.order-map-section h2,
.order-info-section h2,
.order-items-section h2,
.order-service-section h2,
.order-summary-section h2 {
    margin-top: 0;
    margin-bottom: 20px;
    font-size: 24px;
    color: #333;
}

.order-map-container {
    background: #f5f5f5;
    border: 2px solid #e0e0e0;
}

.route-details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.route-detail-card {
    display: flex;
    gap: 15px;
    padding: 20px;
    background: #f9f9f9;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
}

.route-detail-icon {
    flex-shrink: 0;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0073aa;
    color: #fff;
    border-radius: 50%;
}

.route-detail-icon .dashicons {
    font-size: 24px;
    width: 24px;
    height: 24px;
}

.route-detail-content h4 {
    margin: 0 0 8px 0;
    font-size: 14px;
    color: #666;
    text-transform: uppercase;
}

.route-detail-content p {
    margin: 0;
    font-size: 16px;
    color: #333;
    font-weight: 600;
}

.info-grid,
.service-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.info-item,
.service-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.info-item strong,
.service-item strong {
    color: #666;
    font-size: 14px;
}

.info-item span,
.service-item span {
    color: #333;
    font-size: 16px;
}

.order-items-table {
    width: 100%;
    border-collapse: collapse;
}

.order-items-table th,
.order-items-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

.order-items-table th {
    background: #f9f9f9;
    font-weight: 600;
    color: #333;
}

.summary-box {
    background: #f9f9f9;
    padding: 25px;
    border-radius: 8px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e0e0e0;
    font-size: 16px;
}

.summary-row.total-row {
    border-top: 2px solid #0073aa;
    border-bottom: none;
    margin-top: 10px;
    padding-top: 20px;
    font-size: 20px;
    font-weight: 700;
}

.summary-total {
    color: #0073aa;
}

.support-card {
    text-align: center;
    padding: 40px;
    background: linear-gradient(135deg, #0073aa 0%, #005a87 100%);
    color: #fff;
    border-radius: 12px;
}

.support-card h3 {
    margin: 0 0 15px 0;
    font-size: 24px;
}

.support-card p {
    margin: 0 0 25px 0;
    font-size: 16px;
    opacity: 0.9;
}

.support-card .button {
    background: #fff;
    color: #0073aa;
    border: none;
    padding: 15px 30px;
    font-size: 16px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.support-card .button:hover {
    background: #f5f5f5;
}

@media (max-width: 768px) {
    .order-header-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .route-details-grid,
    .info-grid,
    .service-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php if ($api_key): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo esc_attr($api_key); ?>&libraries=places"></script>
<script>
jQuery(document).ready(function($) {
    // Initialize map with route
    const pickup = '<?php echo esc_js($order->pickup_address); ?>';
    const delivery = '<?php echo esc_js($order->delivery_address); ?>';
    
    if (pickup && delivery) {
        const directionsService = new google.maps.DirectionsService();
        const directionsRenderer = new google.maps.DirectionsRenderer({
            suppressMarkers: false,
            polylineOptions: {
                strokeColor: '#4285F4',
                strokeWeight: 6
            }
        });
        
        const map = new google.maps.Map(document.getElementById('order-map'), {
            zoom: 8,
            center: {lat: 23.8103, lng: 90.4125}
        });
        
        directionsRenderer.setMap(map);
        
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