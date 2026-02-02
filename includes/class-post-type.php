<?php
/**
 * Custom Post Type Registration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Post_Type {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_filter('manage_moving_service_posts_columns', array($this, 'set_custom_columns'));
        add_action('manage_moving_service_posts_custom_column', array($this, 'custom_column_content'), 10, 2);
    }
    
    public function register_post_type() {
        $labels = array(
            'name'                  => __('Moving Services', 'smart-moving'),
            'singular_name'         => __('Moving Service', 'smart-moving'),
            'menu_name'             => __('Moving Services', 'smart-moving'),
            'name_admin_bar'        => __('Moving Service', 'smart-moving'),
            'add_new'               => __('Add New Service', 'smart-moving'),
            'add_new_item'          => __('Add New Service', 'smart-moving'),
            'new_item'              => __('New Service', 'smart-moving'),
            'edit_item'             => __('Edit Service', 'smart-moving'),
            'view_item'             => __('View Service', 'smart-moving'),
            'all_items'             => __('All Services', 'smart-moving'),
            'search_items'          => __('Search Services', 'smart-moving'),
            'parent_item_colon'     => __('Parent Services:', 'smart-moving'),
            'not_found'             => __('No services found.', 'smart-moving'),
            'not_found_in_trash'    => __('No services found in Trash.', 'smart-moving')
        );
        
        $args = array(
            'labels'                => $labels,
            'public'                => true,
            'publicly_queryable'    => true,
            'show_ui'               => true,
            'show_in_menu'          => false, // We'll add it manually
            'query_var'             => true,
            'rewrite'               => array('slug' => 'moving-service'),
            'capability_type'       => 'post',
            'has_archive'           => true,
            'hierarchical'          => false,
            'menu_position'         => 20,
            'menu_icon'             => 'dashicons-cart',
            'supports'              => array('title', 'editor', 'thumbnail'),
            'show_in_rest'          => true,
        );
        
        register_post_type('moving_service', $args);
    }
    
    public function set_custom_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = __('Service Name', 'smart-moving');
        $new_columns['shortcode'] = __('Shortcode', 'smart-moving');
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }
    
    public function custom_column_content($column, $post_id) {
        switch ($column) {
            case 'shortcode':
                $shortcode = '[smart_moving_service id="' . $post_id . '"]';
                echo '<div class="smart-moving-shortcode-wrapper">';
                echo '<input type="text" readonly value="' . esc_attr($shortcode) . '" class="smart-moving-shortcode-input" id="shortcode-' . $post_id . '">';
                echo '<button type="button" class="button button-small smart-moving-copy-btn" data-shortcode-id="shortcode-' . $post_id . '">' . __('Copy', 'smart-moving') . '</button>';
                echo '</div>';
                break;
        }
    }
}