<?php
/**
 * Admin Menu
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Admin_Menu {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }
    
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('Smart Moving', 'smart-moving'),
            __('Smart Moving', 'smart-moving'),
            'manage_options',
            'smart-moving',
            array($this, 'render_main_page'),
            'dashicons-cart',
            26
        );
        
        // Add Service (redirect to new post)
        add_submenu_page(
            'smart-moving',
            __('Add Service', 'smart-moving'),
            __('Add Service', 'smart-moving'),
            'manage_options',
            'post-new.php?post_type=moving_service'
        );
        
        // All Services
        add_submenu_page(
            'smart-moving',
            __('All Services', 'smart-moving'),
            __('All Services', 'smart-moving'),
            'manage_options',
            'edit.php?post_type=moving_service'
        );
        
        // Orders
        add_submenu_page(
            'smart-moving',
            __('Orders / Requests', 'smart-moving'),
            __('Orders / Requests', 'smart-moving'),
            'manage_options',
            'smart-moving-orders',
            array($this, 'render_orders_page')
        );
        
        // Settings
        add_submenu_page(
            'smart-moving',
            __('Settings', 'smart-moving'),
            __('Settings', 'smart-moving'),
            'manage_options',
            'smart-moving-settings',
            array($this, 'render_settings_page')
        );
        
        // Remove the duplicate first submenu item
        remove_submenu_page('smart-moving', 'smart-moving');
    }
    
    public function render_main_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Smart Moving Service Builder', 'smart-moving'); ?></h1>
            <p><?php _e('Welcome to Smart Moving Service Builder! Use the menu to manage your services and orders.', 'smart-moving'); ?></p>
            
            <div class="smart-moving-dashboard">
                <div class="smart-moving-card">
                    <h2><?php _e('Quick Start', 'smart-moving'); ?></h2>
                    <ol>
                        <li><a href="<?php echo admin_url('admin.php?page=smart-moving-settings'); ?>"><?php _e('Configure Settings', 'smart-moving'); ?></a> - <?php _e('Set up Google Maps API and pricing', 'smart-moving'); ?></li>
                        <li><a href="<?php echo admin_url('post-new.php?post_type=moving_service'); ?>"><?php _e('Create Your First Service', 'smart-moving'); ?></a> - <?php _e('Add inventory items and options', 'smart-moving'); ?></li>
                        <li><?php _e('Copy the generated shortcode and paste it into any page', 'smart-moving'); ?></li>
                        <li><a href="<?php echo admin_url('admin.php?page=smart-moving-orders'); ?>"><?php _e('Manage Orders', 'smart-moving'); ?></a> - <?php _e('View and process customer requests', 'smart-moving'); ?></li>
                    </ol>
                </div>
                
                <div class="smart-moving-card">
                    <h2><?php _e('Statistics', 'smart-moving'); ?></h2>
                    <?php
                    global $wpdb;
                    $table_name = $wpdb->prefix . 'smart_moving_orders';
                    
                    $total_orders = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
                    $pending_orders = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'pending'");
                    $total_revenue = $wpdb->get_var("SELECT SUM(total_price) FROM $table_name WHERE status IN ('processing', 'completed')");
                    ?>
                    <ul>
                        <li><strong><?php _e('Total Orders:', 'smart-moving'); ?></strong> <?php echo intval($total_orders); ?></li>
                        <li><strong><?php _e('Pending Orders:', 'smart-moving'); ?></strong> <?php echo intval($pending_orders); ?></li>
                        <li><strong><?php _e('Total Revenue:', 'smart-moving'); ?></strong> $<?php echo number_format(floatval($total_revenue), 2); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function render_orders_page() {
        Smart_Moving_Orders::get_instance()->render_orders_page();
    }
    
    public function render_settings_page() {
        Smart_Moving_Settings::get_instance()->render_settings_page();
    }
}