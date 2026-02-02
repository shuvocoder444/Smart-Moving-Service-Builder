<?php
/**
 * Plugin Name: Smart Moving Service Builder
 * Plugin URI: https://example.com
 * Description: Advanced Moving & Delivery Service Builder with WooCommerce integration, Google Maps, and dynamic pricing
 * Version: 1.0.0
 * Author: Your Company
 * Author URI: https://example.com
 * License: GPL v2 or later
 * Text Domain: smart-moving
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SMART_MOVING_VERSION', '1.0.0');
define('SMART_MOVING_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SMART_MOVING_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SMART_MOVING_PLUGIN_FILE', __FILE__);

/**
 * Main Plugin Class
 */
class Smart_Moving_Service_Builder {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->include_files();
        $this->init_hooks();
    }
    
    private function include_files() {
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-translations.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-post-type.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-meta-boxes.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-settings.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-shortcode.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-ajax-handler.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-woocommerce-integration.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-orders.php';
        require_once SMART_MOVING_PLUGIN_DIR . 'includes/class-admin-menu.php';
    }
    
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'init_plugin'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init_plugin() {
        // Initialize all components
        Smart_Moving_Translations::get_instance();
        Smart_Moving_Post_Type::get_instance();
        Smart_Moving_Meta_Boxes::get_instance();
        Smart_Moving_Settings::get_instance();
        Smart_Moving_Shortcode::get_instance();
        Smart_Moving_Ajax_Handler::get_instance();
        Smart_Moving_WooCommerce::get_instance();
        Smart_Moving_Orders::get_instance();
        Smart_Moving_Admin_Menu::get_instance();
    }
    
    public function enqueue_frontend_assets() {
        $settings = get_option('smart_moving_settings', array());
        $api_key = isset($settings['google_maps_api_key']) ? $settings['google_maps_api_key'] : '';
        
        wp_enqueue_style('smart-moving-frontend', SMART_MOVING_PLUGIN_URL . 'assets/css/frontend.css', array(), SMART_MOVING_VERSION);
        
        if (!empty($api_key)) {
            wp_enqueue_script('google-maps', 'https://maps.googleapis.com/maps/api/js?key=' . $api_key . '&libraries=places', array(), null, true);
        }
        
        wp_enqueue_script('smart-moving-frontend', SMART_MOVING_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), SMART_MOVING_VERSION, true);
        
        wp_localize_script('smart-moving-frontend', 'smartMovingData', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('smart_moving_nonce'),
            'settings' => $settings
        ));
    }
    
    public function enqueue_admin_assets($hook) {
        global $post_type;
        
        if ($post_type === 'moving_service' || strpos($hook, 'smart-moving') !== false) {
            wp_enqueue_media();
            wp_enqueue_style('smart-moving-admin', SMART_MOVING_PLUGIN_URL . 'assets/css/admin.css', array(), SMART_MOVING_VERSION);
            wp_enqueue_script('smart-moving-admin', SMART_MOVING_PLUGIN_URL . 'assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), SMART_MOVING_VERSION, true);
            
            wp_localize_script('smart-moving-admin', 'smartMovingAdmin', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('smart_moving_admin_nonce')
            ));
        }
    }
    
    public function activate() {
        Smart_Moving_Post_Type::get_instance()->register_post_type();
        flush_rewrite_rules();
        
        // Create orders table
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            service_id bigint(20) NOT NULL,
            customer_name varchar(255) NOT NULL,
            customer_email varchar(255) NOT NULL,
            customer_phone varchar(50) DEFAULT NULL,
            pickup_address text NOT NULL,
            delivery_address text NOT NULL,
            distance varchar(50) DEFAULT NULL,
            inventory_data longtext DEFAULT NULL,
            total_price decimal(10,2) NOT NULL,
            service_data longtext DEFAULT NULL,
            status varchar(50) DEFAULT 'pending',
            woo_order_id bigint(20) DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize the plugin
function smart_moving_service_builder() {
    return Smart_Moving_Service_Builder::get_instance();
}

smart_moving_service_builder();