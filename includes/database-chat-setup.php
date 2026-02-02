<?php
/**
 * Database Setup for Live Chat
 */

function smart_moving_create_chat_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Messages table
    $table_name = $wpdb->prefix . 'smart_moving_messages';
    
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        order_id bigint(20) DEFAULT NULL,
        sender_type varchar(20) NOT NULL DEFAULT 'user',
        message longtext NOT NULL,
        is_read tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY order_id (order_id),
        KEY is_read (is_read)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Register activation hook
register_activation_hook(SMART_MOVING_PLUGIN_FILE, 'smart_moving_create_chat_tables');