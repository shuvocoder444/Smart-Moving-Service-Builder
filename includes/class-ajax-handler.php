<?php
/**
 * AJAX Handler
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Ajax_Handler {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_smart_moving_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_nopriv_smart_moving_submit_booking', array($this, 'submit_booking'));
        add_action('wp_ajax_smart_moving_calculate_distance', array($this, 'calculate_distance'));
        add_action('wp_ajax_nopriv_smart_moving_calculate_distance', array($this, 'calculate_distance'));
    }
    
    public function submit_booking() {
        check_ajax_referer('smart_moving_nonce', 'nonce');
        
        $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
        
        if (!$service_id) {
            wp_send_json_error(array('message' => __('Invalid service ID.', 'smart-moving')));
        }
        
        // Sanitize and validate input
        $customer_name = sanitize_text_field($_POST['customer_name'] ?? '');
        $customer_email = sanitize_email($_POST['customer_email'] ?? '');
        $customer_phone = sanitize_text_field($_POST['customer_phone'] ?? '');
        $pickup_address = sanitize_text_field($_POST['pickup_address'] ?? '');
        $delivery_address = sanitize_text_field($_POST['delivery_address'] ?? '');
        $distance = sanitize_text_field($_POST['distance'] ?? '');
        $total_price = floatval($_POST['total_price'] ?? 0);
        
        if (empty($customer_name) || empty($customer_email) || empty($pickup_address) || empty($delivery_address)) {
            wp_send_json_error(array('message' => __('Please fill all required fields.', 'smart-moving')));
        }
        
        // Collect inventory data
        $inventory_data = array();
        if (isset($_POST['inventory']) && is_array($_POST['inventory'])) {
            foreach ($_POST['inventory'] as $index => $item) {
                if (isset($item['selected']) && $item['selected'] === '1') {
                    $inventory_data[$index] = array(
                        'quantity' => intval($item['quantity'] ?? 1),
                        'price' => floatval($item['price'] ?? 0)
                    );
                }
            }
        }
        
        // Collect service data
        $service_data = array(
            'floor_from' => sanitize_text_field($_POST['floor_from'] ?? ''),
            'floor_to' => sanitize_text_field($_POST['floor_to'] ?? ''),
            'elevator_available' => isset($_POST['elevator_available']) ? '1' : '0',
            'packing_option' => sanitize_text_field($_POST['packing_option'] ?? ''),
            'operators_required' => sanitize_text_field($_POST['operators_required'] ?? ''),
            'preferred_date' => sanitize_text_field($_POST['preferred_date'] ?? ''),
            'special_instructions' => sanitize_textarea_field($_POST['special_instructions'] ?? '')
        );
        
        // Save to database
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'service_id' => $service_id,
                'customer_name' => $customer_name,
                'customer_email' => $customer_email,
                'customer_phone' => $customer_phone,
                'pickup_address' => $pickup_address,
                'delivery_address' => $delivery_address,
                'distance' => $distance,
                'inventory_data' => json_encode($inventory_data),
                'total_price' => $total_price,
                'service_data' => json_encode($service_data),
                'status' => 'pending'
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%s')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Failed to save booking.', 'smart-moving')));
        }
        
        $order_id = $wpdb->insert_id;
        
        // Check if WooCommerce integration is enabled
        $settings = get_option('smart_moving_settings', array());
        
        if (isset($settings['enable_woocommerce']) && $settings['enable_woocommerce'] && class_exists('WooCommerce')) {
            $woo_integration = Smart_Moving_WooCommerce::get_instance();
            $cart_result = $woo_integration->add_to_cart($service_id, $order_id, $total_price, array(
                'customer_name' => $customer_name,
                'customer_email' => $customer_email,
                'pickup_address' => $pickup_address,
                'delivery_address' => $delivery_address,
                'distance' => $distance,
                'inventory_data' => $inventory_data,
                'service_data' => $service_data
            ));
            
            if ($cart_result) {
                wp_send_json_success(array(
                    'message' => __('Added to cart successfully!', 'smart-moving'),
                    'redirect' => wc_get_checkout_url()
                ));
            }
        }
        
        // Send email notification
        $this->send_email_notification($order_id, $service_id, $customer_name, $customer_email);
        
        wp_send_json_success(array(
            'message' => __('Booking submitted successfully! We will contact you soon.', 'smart-moving')
        ));
    }
    
    private function send_email_notification($order_id, $service_id, $customer_name, $customer_email) {
        $service = get_post($service_id);
        $admin_email = get_option('admin_email');
        
        $subject = sprintf(__('New Moving Service Request #%d', 'smart-moving'), $order_id);
        $message = sprintf(
            __("New booking request:\n\nService: %s\nCustomer: %s\nEmail: %s\n\nView details in admin panel.", 'smart-moving'),
            $service->post_title,
            $customer_name,
            $customer_email
        );
        
        wp_mail($admin_email, $subject, $message);
        
        // Send confirmation to customer
        $customer_subject = __('Booking Confirmation', 'smart-moving');
        $customer_message = sprintf(
            __("Dear %s,\n\nThank you for your booking request. We have received your request and will contact you soon.\n\nBest regards", 'smart-moving'),
            $customer_name
        );
        
        wp_mail($customer_email, $customer_subject, $customer_message);
    }
    
    public function calculate_distance() {
        check_ajax_referer('smart_moving_nonce', 'nonce');
        
        // This would typically call Google Maps Distance Matrix API
        // For now, return a placeholder
        wp_send_json_success(array(
            'distance' => '10 km',
            'distance_km' => 10
        ));
    }
}