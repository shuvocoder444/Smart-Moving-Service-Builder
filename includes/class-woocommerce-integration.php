<?php
/**
 * WooCommerce Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_WooCommerce {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 3);
        add_filter('woocommerce_get_item_data', array($this, 'display_cart_item_data'), 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', array($this, 'add_order_item_meta'), 10, 4);
        add_action('woocommerce_thankyou', array($this, 'update_order_reference'), 10, 1);
    }
    
    public function add_to_cart($service_id, $order_id, $price, $booking_data) {
        if (!class_exists('WooCommerce')) {
            return false;
        }
        
        $service = get_post($service_id);
        if (!$service) {
            return false;
        }
        
        // Create a virtual product for this service
        $product_id = $this->create_or_get_product($service_id, $service->post_title, $price);
        
        if (!$product_id) {
            return false;
        }
        
        // Clear cart to ensure only one service booking at a time
        WC()->cart->empty_cart();
        
        // Add to cart with custom data
        $cart_item_data = array(
            'smart_moving_order_id' => $order_id,
            'smart_moving_service_id' => $service_id,
            'smart_moving_data' => $booking_data,
            'unique_key' => md5(microtime() . rand())
        );
        
        WC()->cart->add_to_cart($product_id, 1, 0, array(), $cart_item_data);
        
        return true;
    }
    
    private function create_or_get_product($service_id, $title, $price) {
        // Check if product already exists
        $existing_product = get_posts(array(
            'post_type' => 'product',
            'meta_key' => '_smart_moving_service_id',
            'meta_value' => $service_id,
            'posts_per_page' => 1,
            'post_status' => 'publish'
        ));
        
        if (!empty($existing_product)) {
            $product_id = $existing_product[0]->ID;
            // Update price
            update_post_meta($product_id, '_regular_price', $price);
            update_post_meta($product_id, '_price', $price);
            return $product_id;
        }
        
        // Create new product
        $product = new WC_Product_Simple();
        $product->set_name($title);
        $product->set_regular_price($price);
        $product->set_price($price);
        $product->set_virtual(true);
        $product->set_sold_individually(true);
        $product->set_catalog_visibility('hidden');
        
        $product_id = $product->save();
        
        if ($product_id) {
            update_post_meta($product_id, '_smart_moving_service_id', $service_id);
        }
        
        return $product_id;
    }
    
    public function add_cart_item_data($cart_item_data, $product_id, $variation_id) {
        return $cart_item_data;
    }
    
    public function display_cart_item_data($item_data, $cart_item) {
        if (isset($cart_item['smart_moving_data'])) {
            $data = $cart_item['smart_moving_data'];
            
            if (isset($data['pickup_address'])) {
                $item_data[] = array(
                    'name' => __('Pickup Address', 'smart-moving'),
                    'value' => $data['pickup_address']
                );
            }
            
            if (isset($data['delivery_address'])) {
                $item_data[] = array(
                    'name' => __('Delivery Address', 'smart-moving'),
                    'value' => $data['delivery_address']
                );
            }
            
            if (isset($data['distance'])) {
                $item_data[] = array(
                    'name' => __('Distance', 'smart-moving'),
                    'value' => $data['distance']
                );
            }
            
            if (isset($data['customer_name'])) {
                $item_data[] = array(
                    'name' => __('Customer Name', 'smart-moving'),
                    'value' => $data['customer_name']
                );
            }
        }
        
        return $item_data;
    }
    
    public function add_order_item_meta($item, $cart_item_key, $values, $order) {
        if (isset($values['smart_moving_order_id'])) {
            $item->add_meta_data('_smart_moving_order_id', $values['smart_moving_order_id'], true);
        }
        
        if (isset($values['smart_moving_service_id'])) {
            $item->add_meta_data('_smart_moving_service_id', $values['smart_moving_service_id'], true);
        }
        
        if (isset($values['smart_moving_data'])) {
            $item->add_meta_data('_smart_moving_data', $values['smart_moving_data'], true);
        }
    }
    
    public function update_order_reference($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        foreach ($order->get_items() as $item) {
            $smart_moving_order_id = $item->get_meta('_smart_moving_order_id');
            
            if ($smart_moving_order_id) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'smart_moving_orders';
                
                $wpdb->update(
                    $table_name,
                    array(
                        'woo_order_id' => $order_id,
                        'status' => 'processing'
                    ),
                    array('id' => $smart_moving_order_id),
                    array('%d', '%s'),
                    array('%d')
                );
            }
        }
    }
}