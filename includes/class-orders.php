<?php
/**
 * Orders Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Orders {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_post_smart_moving_update_order_status', array($this, 'update_order_status'));
        add_action('admin_post_smart_moving_export_orders', array($this, 'export_orders_csv'));
    }
    
    public function render_orders_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        
        // Handle status filter
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        
        $where = '';
        if (!empty($status_filter)) {
            $where = $wpdb->prepare(" WHERE status = %s", $status_filter);
        }
        
        $orders = $wpdb->get_results("SELECT * FROM $table_name $where ORDER BY created_at DESC");
        
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Orders / Requests', 'smart-moving'); ?></h1>
            <a href="<?php echo admin_url('admin-post.php?action=smart_moving_export_orders'); ?>" class="page-title-action"><?php _e('Export to CSV', 'smart-moving'); ?></a>
            <hr class="wp-header-end">
            
            <div class="smart-moving-filters">
                <form method="get">
                    <input type="hidden" name="page" value="smart-moving-orders">
                    <select name="status" onchange="this.form.submit()">
                        <option value=""><?php _e('All Statuses', 'smart-moving'); ?></option>
                        <option value="pending" <?php selected($status_filter, 'pending'); ?>><?php _e('Pending', 'smart-moving'); ?></option>
                        <option value="processing" <?php selected($status_filter, 'processing'); ?>><?php _e('Processing', 'smart-moving'); ?></option>
                        <option value="completed" <?php selected($status_filter, 'completed'); ?>><?php _e('Completed', 'smart-moving'); ?></option>
                        <option value="cancelled" <?php selected($status_filter, 'cancelled'); ?>><?php _e('Cancelled', 'smart-moving'); ?></option>
                    </select>
                </form>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'smart-moving'); ?></th>
                        <th><?php _e('Service', 'smart-moving'); ?></th>
                        <th><?php _e('Customer', 'smart-moving'); ?></th>
                        <th><?php _e('Email', 'smart-moving'); ?></th>
                        <th><?php _e('Phone', 'smart-moving'); ?></th>
                        <th><?php _e('Pickup', 'smart-moving'); ?></th>
                        <th><?php _e('Delivery', 'smart-moving'); ?></th>
                        <th><?php _e('Total', 'smart-moving'); ?></th>
                        <th><?php _e('Status', 'smart-moving'); ?></th>
                        <th><?php _e('Date', 'smart-moving'); ?></th>
                        <th><?php _e('Actions', 'smart-moving'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="11"><?php _e('No orders found.', 'smart-moving'); ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?php echo esc_html($order->id); ?></td>
                                <td><?php echo esc_html(get_the_title($order->service_id)); ?></td>
                                <td><?php echo esc_html($order->customer_name); ?></td>
                                <td><a href="mailto:<?php echo esc_attr($order->customer_email); ?>"><?php echo esc_html($order->customer_email); ?></a></td>
                                <td><?php echo esc_html($order->customer_phone); ?></td>
                                <td><?php echo esc_html(wp_trim_words($order->pickup_address, 5)); ?></td>
                                <td><?php echo esc_html(wp_trim_words($order->delivery_address, 5)); ?></td>
                                <td><?php echo esc_html(number_format($order->total_price, 2)); ?></td>
                                <td>
                                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display: inline;">
                                        <input type="hidden" name="action" value="smart_moving_update_order_status">
                                        <input type="hidden" name="order_id" value="<?php echo esc_attr($order->id); ?>">
                                        <?php wp_nonce_field('smart_moving_update_status', 'status_nonce'); ?>
                                        <select name="status" onchange="this.form.submit()">
                                            <option value="pending" <?php selected($order->status, 'pending'); ?>><?php _e('Pending', 'smart-moving'); ?></option>
                                            <option value="processing" <?php selected($order->status, 'processing'); ?>><?php _e('Processing', 'smart-moving'); ?></option>
                                            <option value="completed" <?php selected($order->status, 'completed'); ?>><?php _e('Completed', 'smart-moving'); ?></option>
                                            <option value="cancelled" <?php selected($order->status, 'cancelled'); ?>><?php _e('Cancelled', 'smart-moving'); ?></option>
                                        </select>
                                    </form>
                                </td>
                                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($order->created_at))); ?></td>
                                <td>
                                    <button type="button" class="button button-small smart-moving-view-details" data-order-id="<?php echo esc_attr($order->id); ?>"><?php _e('View Details', 'smart-moving'); ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Order Details Modal -->
        <div id="smart-moving-order-modal" class="smart-moving-modal" style="display: none;">
            <div class="smart-moving-modal-content">
                <span class="smart-moving-modal-close">&times;</span>
                <div id="smart-moving-order-details"></div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('.smart-moving-view-details').on('click', function() {
                var orderId = $(this).data('order-id');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'smart_moving_get_order_details',
                        order_id: orderId,
                        nonce: '<?php echo wp_create_nonce('smart_moving_admin_nonce'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#smart-moving-order-details').html(response.data.html);
                            $('#smart-moving-order-modal').show();
                        }
                    }
                });
            });
            
            $('.smart-moving-modal-close').on('click', function() {
                $('#smart-moving-order-modal').hide();
            });
            
            $(window).on('click', function(event) {
                if (event.target.id === 'smart-moving-order-modal') {
                    $('#smart-moving-order-modal').hide();
                }
            });
        });
        </script>
        <?php
    }
    
    public function update_order_status() {
        if (!isset($_POST['status_nonce']) || !wp_verify_nonce($_POST['status_nonce'], 'smart_moving_update_status')) {
            wp_die(__('Security check failed', 'smart-moving'));
        }
        
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if ($order_id && $status) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'smart_moving_orders';
            
            $wpdb->update(
                $table_name,
                array('status' => $status),
                array('id' => $order_id),
                array('%s'),
                array('%d')
            );
        }
        
        wp_redirect(admin_url('admin.php?page=smart-moving-orders'));
        exit;
    }
    
    public function export_orders_csv() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'smart_moving_orders';
        
        $orders = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC", ARRAY_A);
        
        if (empty($orders)) {
            wp_redirect(admin_url('admin.php?page=smart-moving-orders'));
            exit;
        }
        
        $filename = 'smart-moving-orders-' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Headers
        fputcsv($output, array('ID', 'Service', 'Customer Name', 'Email', 'Phone', 'Pickup Address', 'Delivery Address', 'Distance', 'Total Price', 'Status', 'Date'));
        
        // Data
        foreach ($orders as $order) {
            fputcsv($output, array(
                $order['id'],
                get_the_title($order['service_id']),
                $order['customer_name'],
                $order['customer_email'],
                $order['customer_phone'],
                $order['pickup_address'],
                $order['delivery_address'],
                $order['distance'],
                $order['total_price'],
                $order['status'],
                $order['created_at']
            ));
        }
        
        fclose($output);
        exit;
    }
}