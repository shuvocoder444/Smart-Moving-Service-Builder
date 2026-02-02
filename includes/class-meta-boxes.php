<?php
/**
 * Meta Boxes for Moving Service with Tab Support
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Meta_Boxes {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'smart_moving_inventory_tabs',
            __('Inventory Builder (Tabs)', 'smart-moving'),
            array($this, 'render_inventory_tabs_meta_box'),
            'moving_service',
            'normal',
            'high'
        );
        
        add_meta_box(
            'smart_moving_single_items',
            __('Single Inventory Items (No Tabs)', 'smart-moving'),
            array($this, 'render_single_items_meta_box'),
            'moving_service',
            'normal',
            'default'
        );
        
        add_meta_box(
            'smart_moving_options',
            __('Service Options', 'smart-moving'),
            array($this, 'render_options_meta_box'),
            'moving_service',
            'normal',
            'default'
        );
        
        add_meta_box(
            'smart_moving_shortcode',
            __('Shortcode', 'smart-moving'),
            array($this, 'render_shortcode_meta_box'),
            'moving_service',
            'side',
            'high'
        );
    }
    
    public function render_inventory_tabs_meta_box($post) {
        wp_nonce_field('smart_moving_inventory_tabs_nonce', 'smart_moving_inventory_tabs_nonce');
        
        $inventory_tabs = get_post_meta($post->ID, '_smart_moving_inventory_tabs', true);
        if (!is_array($inventory_tabs)) {
            $inventory_tabs = array();
        }
        
        ?>
        <div class="smart-moving-tabs-wrapper">
            <p class="description"><?php _e('Create inventory sections using tabs. Customers can select items from different categories.', 'smart-moving'); ?></p>
            
            <div class="smart-moving-tabs-container" id="smart-moving-tabs-container">
                <?php
                if (!empty($inventory_tabs)) {
                    foreach ($inventory_tabs as $tab_index => $tab) {
                        $this->render_inventory_tab($tab_index, $tab);
                    }
                }
                ?>
            </div>
            
            <button type="button" class="button button-primary" id="smart-moving-add-tab">
                <span class="dashicons dashicons-plus-alt"></span> <?php _e('Add Inventory Tab', 'smart-moving'); ?>
            </button>
        </div>
        
        <script type="text/html" id="smart-moving-tab-template">
            <?php $this->render_inventory_tab('{{TAB_INDEX}}', array()); ?>
        </script>
        
        <script type="text/html" id="smart-moving-tab-item-template">
            <?php $this->render_tab_item('{{TAB_INDEX}}', '{{ITEM_INDEX}}', array()); ?>
        </script>
        <?php
    }
    
    private function render_inventory_tab($tab_index, $tab = array()) {
        $tab_name = isset($tab['tab_name']) ? $tab['tab_name'] : '';
        $tab_enabled = isset($tab['tab_enabled']) ? $tab['tab_enabled'] : '1';
        $items = isset($tab['items']) && is_array($tab['items']) ? $tab['items'] : array();
        ?>
        <div class="smart-moving-tab-wrapper" data-tab-index="<?php echo esc_attr($tab_index); ?>">
            <div class="tab-header">
                <span class="dashicons dashicons-menu tab-drag-handle"></span>
                <input type="checkbox" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][tab_enabled]" value="1" <?php checked($tab_enabled, '1'); ?> class="tab-enable-checkbox">
                <input type="text" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][tab_name]" value="<?php echo esc_attr($tab_name); ?>" placeholder="<?php _e('Tab Name (e.g., Living Room)', 'smart-moving'); ?>" class="widefat tab-name-input">
                <div class="tab-actions">
                    <button type="button" class="button button-small smart-moving-duplicate-tab" title="<?php _e('Duplicate Tab', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-admin-page"></span>
                    </button>
                    <button type="button" class="button button-small smart-moving-toggle-tab" title="<?php _e('Toggle Items', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                    </button>
                    <button type="button" class="button button-small smart-moving-remove-tab" title="<?php _e('Remove Tab', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            
            <div class="tab-content">
                <div class="tab-items-container" data-tab-index="<?php echo esc_attr($tab_index); ?>">
                    <?php
                    if (!empty($items)) {
                        foreach ($items as $item_index => $item) {
                            $this->render_tab_item($tab_index, $item_index, $item);
                        }
                    }
                    ?>
                </div>
                <button type="button" class="button smart-moving-add-tab-item" data-tab-index="<?php echo esc_attr($tab_index); ?>">
                    <span class="dashicons dashicons-plus"></span> <?php _e('Add Item', 'smart-moving'); ?>
                </button>
            </div>
        </div>
        <?php
    }
    
    private function render_tab_item($tab_index, $item_index, $item = array()) {
        $enabled = isset($item['enabled']) ? $item['enabled'] : '1';
        $label = isset($item['label']) ? $item['label'] : '';
        $price = isset($item['price']) ? $item['price'] : '';
        $description = isset($item['description']) ? $item['description'] : '';
        $image = isset($item['image']) ? $item['image'] : '';
        ?>
        <div class="smart-moving-tab-item" data-item-index="<?php echo esc_attr($item_index); ?>">
            <div class="item-header">
                <span class="dashicons dashicons-menu item-drag-handle"></span>
                <input type="checkbox" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][items][<?php echo esc_attr($item_index); ?>][enabled]" value="1" <?php checked($enabled, '1'); ?>>
                <input type="text" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][items][<?php echo esc_attr($item_index); ?>][label]" value="<?php echo esc_attr($label); ?>" placeholder="<?php _e('Item Name', 'smart-moving'); ?>" class="item-label-input">
                <input type="number" step="0.01" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][items][<?php echo esc_attr($item_index); ?>][price]" value="<?php echo esc_attr($price); ?>" placeholder="0.00" class="item-price-input">
                <div class="item-actions">
                    <button type="button" class="button button-small smart-moving-duplicate-item" title="<?php _e('Duplicate', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-admin-page"></span>
                    </button>
                    <button type="button" class="button button-small smart-moving-toggle-item" title="<?php _e('Toggle Details', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                    </button>
                    <button type="button" class="button button-small smart-moving-remove-item" title="<?php _e('Remove', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            
            <div class="item-details">
                <div class="item-field">
                    <label><?php _e('Description (Optional)', 'smart-moving'); ?></label>
                    <textarea name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][items][<?php echo esc_attr($item_index); ?>][description]" rows="2" class="widefat"><?php echo esc_textarea($description); ?></textarea>
                </div>
                <div class="item-field">
                    <label><?php _e('Item Image (Optional)', 'smart-moving'); ?></label>
                    <div class="item-image-wrapper">
                        <input type="hidden" name="smart_moving_tabs[<?php echo esc_attr($tab_index); ?>][items][<?php echo esc_attr($item_index); ?>][image]" value="<?php echo esc_attr($image); ?>" class="item-image-id">
                        <div class="item-image-preview">
                            <?php if ($image): ?>
                                <img src="<?php echo esc_url(wp_get_attachment_url($image)); ?>" alt="">
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button smart-moving-upload-image"><?php _e('Upload', 'smart-moving'); ?></button>
                        <button type="button" class="button smart-moving-remove-image" <?php echo $image ? '' : 'style="display:none;"'; ?>><?php _e('Remove', 'smart-moving'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function render_single_items_meta_box($post) {
        wp_nonce_field('smart_moving_single_items_nonce', 'smart_moving_single_items_nonce');
        
        $single_items = get_post_meta($post->ID, '_smart_moving_single_items', true);
        if (!is_array($single_items)) {
            $single_items = array();
        }
        
        ?>
        <div class="smart-moving-single-items-wrapper">
            <p class="description"><?php _e('Add individual items without tabs. These will appear at the top of the inventory list.', 'smart-moving'); ?></p>
            
            <div class="smart-moving-single-items-container" id="smart-moving-single-items-container">
                <?php
                if (!empty($single_items)) {
                    foreach ($single_items as $index => $item) {
                        $this->render_single_item($index, $item);
                    }
                }
                ?>
            </div>
            
            <button type="button" class="button" id="smart-moving-add-single-item">
                <span class="dashicons dashicons-plus"></span> <?php _e('Add Single Item', 'smart-moving'); ?>
            </button>
        </div>
        
        <script type="text/html" id="smart-moving-single-item-template">
            <?php $this->render_single_item('{{INDEX}}', array()); ?>
        </script>
        <?php
    }
    
    private function render_single_item($index, $item = array()) {
        $enabled = isset($item['enabled']) ? $item['enabled'] : '1';
        $label = isset($item['label']) ? $item['label'] : '';
        $price = isset($item['price']) ? $item['price'] : '';
        $description = isset($item['description']) ? $item['description'] : '';
        $image = isset($item['image']) ? $item['image'] : '';
        ?>
        <div class="smart-moving-single-item" data-index="<?php echo esc_attr($index); ?>">
            <div class="item-header">
                <span class="dashicons dashicons-menu item-drag-handle"></span>
                <input type="checkbox" name="smart_moving_single_items[<?php echo esc_attr($index); ?>][enabled]" value="1" <?php checked($enabled, '1'); ?>>
                <input type="text" name="smart_moving_single_items[<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($label); ?>" placeholder="<?php _e('Item Name', 'smart-moving'); ?>" class="item-label-input">
                <input type="number" step="0.01" name="smart_moving_single_items[<?php echo esc_attr($index); ?>][price]" value="<?php echo esc_attr($price); ?>" placeholder="0.00" class="item-price-input">
                <div class="item-actions">
                    <button type="button" class="button button-small smart-moving-toggle-item" title="<?php _e('Toggle Details', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                    </button>
                    <button type="button" class="button button-small smart-moving-remove-single-item" title="<?php _e('Remove', 'smart-moving'); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            
            <div class="item-details">
                <div class="item-field">
                    <label><?php _e('Description (Optional)', 'smart-moving'); ?></label>
                    <textarea name="smart_moving_single_items[<?php echo esc_attr($index); ?>][description]" rows="2" class="widefat"><?php echo esc_textarea($description); ?></textarea>
                </div>
                <div class="item-field">
                    <label><?php _e('Item Image (Optional)', 'smart-moving'); ?></label>
                    <div class="item-image-wrapper">
                        <input type="hidden" name="smart_moving_single_items[<?php echo esc_attr($index); ?>][image]" value="<?php echo esc_attr($image); ?>" class="item-image-id">
                        <div class="item-image-preview">
                            <?php if ($image): ?>
                                <img src="<?php echo esc_url(wp_get_attachment_url($image)); ?>" alt="">
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button smart-moving-upload-image"><?php _e('Upload', 'smart-moving'); ?></button>
                        <button type="button" class="button smart-moving-remove-image" <?php echo $image ? '' : 'style="display:none;"'; ?>><?php _e('Remove', 'smart-moving'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function render_options_meta_box($post) {
        wp_nonce_field('smart_moving_options_nonce', 'smart_moving_options_nonce');
        
        $show_floor_options = get_post_meta($post->ID, '_smart_moving_show_floor_options', true);
        $show_elevator = get_post_meta($post->ID, '_smart_moving_show_elevator', true);
        $show_packing = get_post_meta($post->ID, '_smart_moving_show_packing', true);
        $show_operators = get_post_meta($post->ID, '_smart_moving_show_operators', true);
        $show_date = get_post_meta($post->ID, '_smart_moving_show_date', true);
        $show_instructions = get_post_meta($post->ID, '_smart_moving_show_instructions', true);
        ?>
        <div class="smart-moving-options-wrapper">
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_floor_options" value="1" <?php checked($show_floor_options, '1'); ?>>
                    <?php _e('Enable Floor Selection (From/To)', 'smart-moving'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_elevator" value="1" <?php checked($show_elevator, '1'); ?>>
                    <?php _e('Enable Elevator Availability', 'smart-moving'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_packing" value="1" <?php checked($show_packing, '1'); ?>>
                    <?php _e('Enable Packing Options', 'smart-moving'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_operators" value="1" <?php checked($show_operators, '1'); ?>>
                    <?php _e('Enable Number of Operators Required', 'smart-moving'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_date" value="1" <?php checked($show_date, '1'); ?>>
                    <?php _e('Enable Date Picker', 'smart-moving'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="smart_moving_show_instructions" value="1" <?php checked($show_instructions, '1'); ?>>
                    <?php _e('Enable Special Instructions Field', 'smart-moving'); ?>
                </label>
            </p>
        </div>
        <?php
    }
    
    public function render_shortcode_meta_box($post) {
        if ($post->post_status === 'publish') {
            $shortcode = '[smart_moving_service id="' . $post->ID . '"]';
            ?>
            <div class="smart-moving-shortcode-box">
                <p><strong><?php _e('Use this shortcode:', 'smart-moving'); ?></strong></p>
                <input type="text" readonly value="<?php echo esc_attr($shortcode); ?>" class="widefat" onclick="this.select();">
                <p class="description"><?php _e('Copy and paste this shortcode into any post or page.', 'smart-moving'); ?></p>
            </div>
            <?php
        } else {
            echo '<p>' . __('Publish this service to generate a shortcode.', 'smart-moving') . '</p>';
        }
    }
    
    public function save_meta_boxes($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save inventory tabs
        if (isset($_POST['smart_moving_inventory_tabs_nonce']) && wp_verify_nonce($_POST['smart_moving_inventory_tabs_nonce'], 'smart_moving_inventory_tabs_nonce')) {
            $inventory_tabs = isset($_POST['smart_moving_tabs']) ? $_POST['smart_moving_tabs'] : array();
            update_post_meta($post_id, '_smart_moving_inventory_tabs', $inventory_tabs);
        }
        
        // Save single items
        if (isset($_POST['smart_moving_single_items_nonce']) && wp_verify_nonce($_POST['smart_moving_single_items_nonce'], 'smart_moving_single_items_nonce')) {
            $single_items = isset($_POST['smart_moving_single_items']) ? $_POST['smart_moving_single_items'] : array();
            update_post_meta($post_id, '_smart_moving_single_items', $single_items);
        }
        
        // Save options
        if (isset($_POST['smart_moving_options_nonce']) && wp_verify_nonce($_POST['smart_moving_options_nonce'], 'smart_moving_options_nonce')) {
            $options = array(
                '_smart_moving_show_floor_options',
                '_smart_moving_show_elevator',
                '_smart_moving_show_packing',
                '_smart_moving_show_operators',
                '_smart_moving_show_date',
                '_smart_moving_show_instructions'
            );
            
            foreach ($options as $option) {
                $field_name = str_replace('_smart_moving_', 'smart_moving_', $option);
                $value = isset($_POST[$field_name]) ? '1' : '';
                update_post_meta($post_id, $option, $value);
            }
        }
    }
}