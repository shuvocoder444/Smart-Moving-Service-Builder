<?php
/**
 * Advanced Profile Dashboard with Live Chat
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Profile_Dashboard {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_action('template_redirect', array($this, 'profile_template'));
        add_shortcode('moving_profile_dashboard', array($this, 'render_dashboard'));
        
        // AJAX Handlers
        add_action('wp_ajax_smart_moving_send_message', array($this, 'send_message'));
        add_action('wp_ajax_nopriv_smart_moving_send_message', array($this, 'send_message'));
        add_action('wp_ajax_smart_moving_get_messages', array($this, 'get_messages'));
        add_action('wp_ajax_nopriv_smart_moving_get_messages', array($this, 'get_messages'));
        add_action('wp_ajax_smart_moving_mark_read', array($this, 'mark_messages_read'));
    }
    
    public function add_rewrite_rules() {
        add_rewrite_rule('^moving-profile/?$', 'index.php?moving_profile=1', 'top');
        add_rewrite_rule('^moving-profile/([^/]+)/?$', 'index.php?moving_profile=1&section=$matches[1]', 'top');
    }
    
    public function add_query_vars($vars) {
        $vars[] = 'moving_profile';
        $vars[] = 'section';
        return $vars;
    }
    
    public function profile_template() {
        if (get_query_var('moving_profile')) {
            include SMART_MOVING_PLUGIN_DIR . 'templates/profile-dashboard.php';
            exit;
        }
    }
    
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please login to view your profile.', 'smart-moving') . ' <a href="' . wp_login_url(get_permalink()) . '">Login</a></p>';
        }
        
        $current_user = wp_get_current_user();
        $section = isset($_GET['section']) ? sanitize_text_field($_GET['section']) : 'overview';
        
        ob_start();
        ?>
        <div class="smart-moving-profile-dashboard">
            <!-- Sidebar Navigation -->
            <div class="profile-sidebar">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo get_avatar($current_user->ID, 80); ?>
                    </div>
                    <h3><?php echo esc_html($current_user->display_name); ?></h3>
                    <p><?php echo esc_html($current_user->user_email); ?></p>
                </div>
                
                <nav class="profile-menu">
                    <a href="?section=overview" class="menu-item <?php echo $section === 'overview' ? 'active' : ''; ?>">
                        <span class="dashicons dashicons-dashboard"></span>
                        <?php _e('Overview', 'smart-moving'); ?>
                    </a>
                    <a href="?section=orders" class="menu-item <?php echo $section === 'orders' ? 'active' : ''; ?>">
                        <span class="dashicons dashicons-cart"></span>
                        <?php _e('My Orders', 'smart-moving'); ?>
                    </a>
                    <a href="?section=messages" class="menu-item <?php echo $section === 'messages' ? 'active' : ''; ?>">
                        <span class="dashicons dashicons-email"></span>
                        <?php _e('Messages', 'smart-moving'); ?>
                        <?php 
                        $unread = $this->get_unread_count($current_user->ID);
                        if ($unread > 0) {
                            echo '<span class="badge">' . $unread . '</span>';
                        }
                        ?>
                    </a>
                    <a href="?section=settings" class="menu-item <?php echo $section === 'settings' ? 'active' : ''; ?>">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php _e('Settings', 'smart-moving'); ?>
                    </a>
                    <a href="<?php echo wp_logout_url(home_url()); ?>" class="menu-item">
                        <span class="dashicons dashicons-exit"></span>
                        <?php _e('Logout', 'smart-moving'); ?>
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="profile-content">
                <?php
                switch ($section) {
                    case 'overview':
                        $this->render_overview($current_user->ID);
                        break;
                    case 'orders':
                        $this->render_orders($current_user->ID);
                        break;
                    case 'messages':
                        $this->render_messages($current_user->ID);
                        break;
                    case 'settings':
                        $this->render_settings($current_user->ID);
                        break;
                    default:
                        $this->render_overview($current_user->ID);
                }
                ?>
            </div>
        </div>
        
        <!-- Live Chat Widget (Always Visible) -->
        <div id="live-chat-widget" class="live-chat-widget">
            <div class="chat-toggle" id="chat-toggle">
                <span class="dashicons dashicons-format-chat"></span>
                <span class="chat-badge" style="display: none;">0</span>
            </div>
            
            <div class="chat-window" id="chat-window" style="display: none;">
                <div class="chat-header">
                    <h4><?php _e('Live Support', 'smart-moving'); ?></h4>
                    <button class="chat-close" id="chat-close">
                        <span class="dashicons dashicons-no"></span>
                    </button>
                </div>
                
                <div class="chat-messages" id="chat-messages"></div>
                
                <div class="chat-input-area">
                    <textarea id="chat-message-input" placeholder="<?php _e('Type your message...', 'smart-moving'); ?>" rows="2"></textarea>
                    <button id="chat-send-btn" class="chat-send-btn">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                    </button>
                </div>
            </div>
        </div>
        
        <style>
        /* Profile Dashboard Styles */
        .smart-moving-profile-dashboard {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .profile-sidebar {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 0;
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .profile-header {
            text-align: center;
            padding: 30px 20px;
            border-bottom: 1px solid #eee;
        }
        
        .profile-avatar {
            margin-bottom: 15px;
        }
        
        .profile-avatar img {
            border-radius: 50%;
            border: 3px solid #0073aa;
        }
        
        .profile-header h3 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .profile-header p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }
        
        .profile-menu {
            padding: 10px 0;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
            position: relative;
        }
        
        .menu-item:hover {
            background: #f5f5f5;
            color: #0073aa;
        }
        
        .menu-item.active {
            background: #f0f7ff;
            color: #0073aa;
            border-left: 3px solid #0073aa;
        }
        
        .menu-item .dashicons {
            font-size: 20px;
            width: 20px;
            height: 20px;
        }
        
        .menu-item .badge {
            position: absolute;
            right: 20px;
            background: #dc3545;
            color: #fff;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .profile-content {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        .content-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .content-header h2 {
            margin: 0 0 10px 0;
            color: #333;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stat-card.blue {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        
        .stat-label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
        }
        
        /* Live Chat Widget */
        .live-chat-widget {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .chat-toggle {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.5);
            transition: all 0.3s;
            position: relative;
        }
        
        .chat-toggle:hover {
            transform: scale(1.1);
        }
        
        .chat-toggle .dashicons {
            color: #fff;
            font-size: 28px;
            width: 28px;
            height: 28px;
        }
        
        .chat-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: #fff;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
        
        .chat-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 380px;
            height: 500px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chat-header h4 {
            margin: 0;
        }
        
        .chat-close {
            background: transparent;
            border: none;
            color: #fff;
            cursor: pointer;
            padding: 0;
        }
        
        .chat-close .dashicons {
            font-size: 24px;
            width: 24px;
            height: 24px;
        }
        
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f8f9fa;
        }
        
        .chat-message {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }
        
        .chat-message.sent {
            flex-direction: row-reverse;
        }
        
        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        
        .message-content {
            max-width: 70%;
        }
        
        .message-bubble {
            background: #fff;
            padding: 12px 16px;
            border-radius: 18px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        
        .chat-message.sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        
        .message-time {
            font-size: 11px;
            color: #999;
            margin-top: 5px;
            padding: 0 10px;
        }
        
        .chat-input-area {
            padding: 15px;
            background: #fff;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }
        
        #chat-message-input {
            flex: 1;
            border: 1px solid #ddd;
            border-radius: 20px;
            padding: 10px 15px;
            resize: none;
            font-family: inherit;
        }
        
        #chat-message-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .chat-send-btn {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 50%;
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .chat-send-btn:hover {
            transform: scale(1.1);
        }
        
        .chat-send-btn .dashicons {
            font-size: 20px;
            width: 20px;
            height: 20px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .smart-moving-profile-dashboard {
                grid-template-columns: 1fr;
            }
            
            .profile-sidebar {
                position: static;
            }
            
            .chat-window {
                width: calc(100vw - 40px);
                right: -280px;
            }
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Chat Toggle
            $('#chat-toggle').on('click', function() {
                $('#chat-window').slideToggle(300);
                loadMessages();
            });
            
            $('#chat-close').on('click', function() {
                $('#chat-window').slideUp(300);
            });
            
            // Send Message
            $('#chat-send-btn, #chat-message-input').on('keypress click', function(e) {
                if (e.type === 'click' || (e.type === 'keypress' && e.which === 13 && !e.shiftKey)) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            
            function sendMessage() {
                const message = $('#chat-message-input').val().trim();
                if (!message) return;
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'smart_moving_send_message',
                        message: message,
                        nonce: '<?php echo wp_create_nonce('smart_moving_chat'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#chat-message-input').val('');
                            loadMessages();
                        }
                    }
                });
            }
            
            function loadMessages() {
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'smart_moving_get_messages',
                        nonce: '<?php echo wp_create_nonce('smart_moving_chat'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            displayMessages(response.data.messages);
                        }
                    }
                });
            }
            
            function displayMessages(messages) {
                const container = $('#chat-messages');
                container.empty();
                
                messages.forEach(function(msg) {
                    const messageClass = msg.sender_type === 'user' ? 'sent' : 'received';
                    const avatar = msg.sender_type === 'user' ? '<?php echo get_avatar_url(get_current_user_id(), 35); ?>' : '<?php echo plugins_url('assets/images/admin-avatar.png', SMART_MOVING_PLUGIN_FILE); ?>';
                    
                    const html = `
                        <div class="chat-message ${messageClass}">
                            <img src="${avatar}" class="message-avatar">
                            <div class="message-content">
                                <div class="message-bubble">${msg.message}</div>
                                <div class="message-time">${msg.time}</div>
                            </div>
                        </div>
                    `;
                    container.append(html);
                });
                
                container.scrollTop(container[0].scrollHeight);
            }
            
            // Auto-refresh messages every 5 seconds
            setInterval(function() {
                if ($('#chat-window').is(':visible')) {
                    loadMessages();
                }
            }, 5000);
        });
        </script>
        <?php
        return ob_get_clean();
    }
    
    private function render_overview($user_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        
        $total_orders = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE customer_email = (SELECT user_email FROM {$wpdb->users} WHERE ID = %d)", $user_id));
        $pending = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE customer_email = (SELECT user_email FROM {$wpdb->users} WHERE ID = %d) AND status = 'pending'", $user_id));
        $completed = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE customer_email = (SELECT user_email FROM {$wpdb->users} WHERE ID = %d) AND status = 'completed'", $user_id));
        $total_spent = $wpdb->get_var($wpdb->prepare("SELECT SUM(total_price) FROM $table_name WHERE customer_email = (SELECT user_email FROM {$wpdb->users} WHERE ID = %d)", $user_id));
        
        ?>
        <div class="content-header">
            <h2><?php _e('Dashboard Overview', 'smart-moving'); ?></h2>
            <p><?php _e('Welcome back! Here\'s what\'s happening with your orders.', 'smart-moving'); ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label"><?php _e('Total Orders', 'smart-moving'); ?></div>
                <div class="stat-value"><?php echo intval($total_orders); ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-label"><?php _e('Pending Orders', 'smart-moving'); ?></div>
                <div class="stat-value"><?php echo intval($pending); ?></div>
            </div>
            <div class="stat-card blue">
                <div class="stat-label"><?php _e('Completed', 'smart-moving'); ?></div>
                <div class="stat-value"><?php echo intval($completed); ?></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-label"><?php _e('Total Spent', 'smart-moving'); ?></div>
                <div class="stat-value">$<?php echo number_format(floatval($total_spent), 2); ?></div>
            </div>
        </div>
        
        <h3><?php _e('Recent Orders', 'smart-moving'); ?></h3>
        <?php $this->render_orders_list($user_id, 5); ?>
        <?php
    }
    
    private function render_orders($user_id) {
        ?>
        <div class="content-header">
            <h2><?php _e('My Orders', 'smart-moving'); ?></h2>
        </div>
        <?php $this->render_orders_list($user_id); ?>
        <?php
    }
    
    private function render_orders_list($user_id, $limit = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        $user_email = get_userdata($user_id)->user_email;
        
        $query = $wpdb->prepare("SELECT * FROM $table_name WHERE customer_email = %s ORDER BY created_at DESC", $user_email);
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $orders = $wpdb->get_results($query);
        
        if (empty($orders)) {
            echo '<p>' . __('No orders found.', 'smart-moving') . '</p>';
            return;
        }
        
        ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card" style="background: #f9f9f9; border-radius: 8px; padding: 20px; margin-bottom: 15px; border-left: 4px solid #0073aa;">
                    <div class="order-header" style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div>
                            <h4 style="margin: 0 0 5px 0;"><?php _e('Order', 'smart-moving'); ?> #<?php echo $order->id; ?></h4>
                            <p style="margin: 0; color: #666; font-size: 13px;"><?php echo date_i18n(get_option('date_format'), strtotime($order->created_at)); ?></p>
                        </div>
                        <span class="order-status status-<?php echo esc_attr($order->status); ?>" style="padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: 600; background: #28a745; color: #fff;">
                            <?php echo ucfirst($order->status); ?>
                        </span>
                    </div>
                    
                    <div class="order-details" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                        <div>
                            <strong><?php _e('From:', 'smart-moving'); ?></strong><br>
                            <?php echo esc_html($order->pickup_address); ?>
                        </div>
                        <div>
                            <strong><?php _e('To:', 'smart-moving'); ?></strong><br>
                            <?php echo esc_html($order->delivery_address); ?>
                        </div>
                        <div>
                            <strong><?php _e('Distance:', 'smart-moving'); ?></strong><br>
                            <?php echo esc_html($order->distance ?? 'N/A'); ?>
                        </div>
                        <div>
                            <strong><?php _e('Total:', 'smart-moving'); ?></strong><br>
                            <span style="font-size: 18px; color: #0073aa; font-weight: 700;">$<?php echo number_format($order->total_price, 2); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($order->distance_km): ?>
                    <!-- Map Preview for this order -->
                    <div class="order-map" id="order-map-<?php echo $order->id; ?>" style="height: 300px; border-radius: 8px; margin-top: 15px; border: 2px solid #e0e0e0;"></div>
                    <script>
                    jQuery(document).ready(function($) {
                        if (typeof google !== 'undefined') {
                            const map = new google.maps.Map(document.getElementById('order-map-<?php echo $order->id; ?>'), {
                                zoom: 8,
                                center: {lat: 23.8103, lng: 90.4125}
                            });
                            
                            const directionsService = new google.maps.DirectionsService();
                            const directionsRenderer = new google.maps.DirectionsRenderer({
                                map: map,
                                polylineOptions: {
                                    strokeColor: '#4285F4',
                                    strokeWeight: 6
                                }
                            });
                            
                            directionsService.route({
                                origin: '<?php echo esc_js($order->pickup_address); ?>',
                                destination: '<?php echo esc_js($order->delivery_address); ?>',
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
                    
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                        <button class="view-order-details" data-order-id="<?php echo $order->id; ?>" style="background: #0073aa; color: #fff; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer;">
                            <?php _e('View Details', 'smart-moving'); ?>
                        </button>
                        <button class="chat-order" data-order-id="<?php echo $order->id; ?>" style="background: #667eea; color: #fff; border: none; padding: 8px 20px; border-radius: 4px; cursor: pointer; margin-left: 10px;">
                            <?php _e('Chat Support', 'smart-moving'); ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }
    
    private function render_messages($user_id) {
        ?>
        <div class="content-header">
            <h2><?php _e('Messages', 'smart-moving'); ?></h2>
            <p><?php _e('Chat with our support team', 'smart-moving'); ?></p>
        </div>
        
        <div class="messages-container" style="background: #f8f9fa; border-radius: 12px; padding: 30px; min-height: 500px;">
            <p><?php _e('Use the live chat widget in the bottom right corner to start a conversation.', 'smart-moving'); ?></p>
        </div>
        <?php
    }
    
    private function render_settings($user_id) {
        ?>
        <div class="content-header">
            <h2><?php _e('Account Settings', 'smart-moving'); ?></h2>
        </div>
        
        <form method="post" class="settings-form">
            <?php wp_nonce_field('update_profile', 'profile_nonce'); ?>
            
            <div class="form-group">
                <label><?php _e('Display Name', 'smart-moving'); ?></label>
                <input type="text" name="display_name" value="<?php echo esc_attr(wp_get_current_user()->display_name); ?>" class="form-control">
            </div>
            
            <div class="form-group">
                <label><?php _e('Email', 'smart-moving'); ?></label>
                <input type="email" name="user_email" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>" class="form-control">
            </div>
            
            <div class="form-group">
                <label><?php _e('Phone', 'smart-moving'); ?></label>
                <input type="tel" name="user_phone" value="<?php echo esc_attr(get_user_meta($user_id, 'phone', true)); ?>" class="form-control">
            </div>
            
            <button type="submit" class="btn-primary"><?php _e('Update Profile', 'smart-moving'); ?></button>
        </form>
        <?php
    }
    
    // AJAX: Send Message
    public function send_message() {
        check_ajax_referer('smart_moving_chat', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }
        
        $message = sanitize_textarea_field($_POST['message']);
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_messages';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => $user_id,
                'sender_type' => 'user',
                'message' => $message,
                'is_read' => 0
            ),
            array('%d', '%s', '%s', '%d')
        );
        
        if ($result) {
            wp_send_json_success(array('message' => 'Sent'));
        } else {
            wp_send_json_error(array('message' => 'Failed'));
        }
    }
    
    // AJAX: Get Messages
    public function get_messages() {
        check_ajax_referer('smart_moving_chat', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }
        
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_messages';
        
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d ORDER BY created_at ASC LIMIT 50",
            $user_id
        ));
        
        $formatted = array();
        foreach ($messages as $msg) {
            $formatted[] = array(
                'message' => $msg->message,
                'sender_type' => $msg->sender_type,
                'time' => human_time_diff(strtotime($msg->created_at), current_time('timestamp')) . ' ago'
            );
        }
        
        wp_send_json_success(array('messages' => $formatted));
    }
    
    // AJAX: Mark as Read
    public function mark_messages_read() {
        check_ajax_referer('smart_moving_chat', 'nonce');
        
        if (!is_user_logged_in()) {
            return;
        }
        
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_messages';
        
        $wpdb->update(
            $table_name,
            array('is_read' => 1),
            array('user_id' => $user_id, 'sender_type' => 'admin'),
            array('%d'),
            array('%d', '%s')
        );
    }
    
    private function get_unread_count($user_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_messages';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND sender_type = 'admin' AND is_read = 0",
            $user_id
        ));
    }
}

// Initialize
Smart_Moving_Profile_Dashboard::get_instance();