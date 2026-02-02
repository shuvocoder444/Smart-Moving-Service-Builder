<?php
/**
 * Enhanced Shortcode with Section Control
 * 
 * Usage examples:
 * [smart_moving_service id="123"] - Show all sections
 * [smart_moving_service id="123" sections="moving_details,packing,items"] - Show only these sections
 * [smart_moving_service id="123" hide="packing,custom_items"] - Hide specific sections
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Shortcode {
    
    private static $instance = null;
    
    // Available sections
    private $available_sections = array(
        'customer_info'      => 'Customer Information',
        'moving_details'     => 'Moving Details',
        'moving_description' => 'Moving Description',
        'packing'            => 'Packing Options',
        'items'              => 'Select Items',
        'custom_items'       => 'Add Custom Items',
        'service_options'    => 'Service Options',
        'price_summary'      => 'Price Summary',
    );
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_shortcode('smart_moving_service', array($this, 'render_shortcode'));
    }
    
    /**
     * Render shortcode
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id'       => 0,
            'sections' => '', // Comma-separated list of sections to SHOW
            'hide'     => '', // Comma-separated list of sections to HIDE
        ), $atts);
        
        $service_id = intval($atts['id']);
        
        if (!$service_id || get_post_type($service_id) !== 'moving_service') {
            return '<p>' . __('Invalid service ID.', 'smart-moving') . '</p>';
        }
        
        $post = get_post($service_id);
        if (!$post || $post->post_status !== 'publish') {
            return '<p>' . __('Service not found.', 'smart-moving') . '</p>';
        }
        
        // Determine which sections to show
        $sections_to_show = $this->get_sections_to_show($atts['sections'], $atts['hide']);
        
        // Get data
        $inventory_tabs = get_post_meta($service_id, '_smart_moving_inventory_tabs', true);
        $single_items = get_post_meta($service_id, '_smart_moving_single_items', true);
        $settings = get_option('smart_moving_settings', array());
        
        $currency_symbol = isset($settings['currency_symbol']) ? $settings['currency_symbol'] : '$';
        $current_lang = Smart_Moving_Translations::get_current_lang();
        
        // Get floor pricing
        $floor_pricing = isset($settings['floor_pricing']) && is_array($settings['floor_pricing']) ? $settings['floor_pricing'] : array();
        
        // Elevator prices
        $elevator_from_price = isset($settings['elevator_from_price']) ? floatval($settings['elevator_from_price']) : 20.00;
        $elevator_to_price = isset($settings['elevator_to_price']) ? floatval($settings['elevator_to_price']) : 20.00;
        
        ob_start();
        ?>
        <div class="smart-moving-service-form" data-service-id="<?php echo esc_attr($service_id); ?>" data-sections="<?php echo esc_attr(json_encode($sections_to_show)); ?>">
            
            <!-- Language Switcher -->
            <div class="smart-moving-lang-switcher">
                <a href="?lang=en" class="lang-btn <?php echo $current_lang === 'en' ? 'active' : ''; ?>">EN</a>
                <span>|</span>
                <a href="?lang=es" class="lang-btn <?php echo $current_lang === 'es' ? 'active' : ''; ?>">ES</a>
            </div>
            
            <?php if (has_post_thumbnail($service_id)): ?>
                <div class="smart-moving-featured-image">
                    <?php echo get_the_post_thumbnail($service_id, 'large'); ?>
                </div>
            <?php endif; ?>
            
            <div class="smart-moving-service-details">
                <h2><?php echo esc_html($post->post_title); ?></h2>
                <div class="smart-moving-description">
                    <?php echo wpautop($post->post_content); ?>
                </div>
            </div>
            
            <form class="smart-moving-booking-form" id="smart-moving-form-<?php echo esc_attr($service_id); ?>" enctype="multipart/form-data">
                
                <!-- Address Section (Always Visible) -->
                <div class="smart-moving-section smart-moving-section-addresses">
                    <h3><?php _e('Moving Addresses', 'smart-moving'); ?></h3>
                    
                    <div class="smart-moving-row">
                        <!-- Moving From -->
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('moving_from')); ?> *</label>
                            <input type="text" name="pickup_address" id="pickup-address" class="google-places-autocomplete" placeholder="<?php _e('Enter pickup address', 'smart-moving'); ?>" required>
                        </div>
                        
                        <!-- Moving To -->
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('move_to')); ?> *</label>
                            <input type="text" name="delivery_address" id="delivery-address" class="google-places-autocomplete" placeholder="<?php _e('Enter delivery address', 'smart-moving'); ?>" required>
                        </div>
                    </div>
                </div>
                
                <!-- Map Preview (Always Visible) -->
                <div class="smart-moving-section smart-moving-section-map">
                    <h3><?php _e('Route Preview', 'smart-moving'); ?></h3>
                    <div class="smart-moving-map-container" id="map-container" style="width: 100%; height: 400px; border-radius: 8px; overflow: hidden;">
                        <div class="map-loading" style="display: flex; align-items: center; justify-content: center; height: 100%;">
                            <?php _e('Enter addresses to view route', 'smart-moving'); ?>
                        </div>
                    </div>
                    
                    <!-- Distance Display -->
                    <div class="smart-moving-distance-display" style="display: none; margin-top: 15px;">
                        <div class="distance-info-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <strong><?php echo esc_html(Smart_Moving_Translations::translate('distance')); ?>:</strong>
                                <span id="distance-value" style="font-size: 18px; font-weight: 700; color: #0073aa;">-</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <strong><?php echo esc_html(Smart_Moving_Translations::translate('distance_charge')); ?>:</strong>
                                <span id="distance-charge-display" style="font-size: 18px; font-weight: 700; color: #0073aa;"><?php echo esc_html($currency_symbol); ?>0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($this->should_show_section('customer_info', $sections_to_show)): ?>
                <!-- Customer Information -->
                <div class="smart-moving-section smart-moving-section-customer-info" data-section="customer_info">
                    <h3><?php echo esc_html(Smart_Moving_Translations::translate('your_information')); ?></h3>
                    <div class="smart-moving-row">
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('full_name')); ?> *</label>
                            <input type="text" name="customer_name" required>
                        </div>
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('email')); ?> *</label>
                            <input type="email" name="customer_email" required>
                        </div>
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('phone')); ?></label>
                            <input type="tel" name="customer_phone">
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('moving_details', $sections_to_show)): ?>
                <!-- Moving Details -->
                <div class="smart-moving-section smart-moving-section-moving-details" data-section="moving_details">
                    <h3><?php _e('Property Details', 'smart-moving'); ?></h3>
                    
                    <div class="smart-moving-row">
                        <!-- Moving From Column -->
                        <div class="smart-moving-location-column">
                            <h4><?php echo esc_html(Smart_Moving_Translations::translate('moving_from')); ?></h4>
                            
                            <!-- Property Type -->
                            <div class="smart-moving-field">
                                <label><?php _e('Property Type', 'smart-moving'); ?></label>
                                <select name="property_type_from" class="property-type-select">
                                    <option value=""><?php _e('Select Property Type', 'smart-moving'); ?></option>
                                    <option value="house"><?php _e('House', 'smart-moving'); ?></option>
                                    <option value="flat"><?php _e('Flat', 'smart-moving'); ?></option>
                                    <option value="studio"><?php _e('Studio', 'smart-moving'); ?></option>
                                    <option value="storage_unit"><?php _e('Storage Unit', 'smart-moving'); ?></option>
                                    <option value="flatshare"><?php _e('Flatshare', 'smart-moving'); ?></option>
                                </select>
                            </div>
                            
                            <!-- Floor Selection -->
                            <?php if (!empty($floor_pricing)): ?>
                            <div class="smart-moving-field">
                                <label><?php echo esc_html(Smart_Moving_Translations::translate('floor_from')); ?> *</label>
                                <select name="floor_from" class="floor-select" required>
                                    <option value=""><?php echo esc_html(Smart_Moving_Translations::translate('select_floor')); ?></option>
                                    <?php foreach ($floor_pricing as $floor): ?>
                                        <option value="<?php echo esc_attr($floor['floor']); ?>" data-price="<?php echo esc_attr($floor['price']); ?>">
                                            <?php echo esc_html(Smart_Moving_Translations::get_floor_label($floor)); ?> 
                                            (<?php echo esc_html($currency_symbol . number_format($floor['price'], 2)); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Elevator -->
                            <div class="smart-moving-field">
                                <label class="elevator-label">
                                    <input type="checkbox" name="elevator_from" value="1" data-price="<?php echo esc_attr($elevator_from_price); ?>">
                                    <?php echo esc_html(Smart_Moving_Translations::translate('elevator_from')); ?>
                                    (<?php echo esc_html($currency_symbol . number_format($elevator_from_price, 2)); ?>)
                                </label>
                            </div>
                        </div>
                        
                        <!-- Moving To Column -->
                        <div class="smart-moving-location-column">
                            <h4><?php echo esc_html(Smart_Moving_Translations::translate('move_to')); ?></h4>
                            
                            <!-- Property Type -->
                            <div class="smart-moving-field">
                                <label><?php _e('Property Type', 'smart-moving'); ?></label>
                                <select name="property_type_to" class="property-type-select">
                                    <option value=""><?php _e('Select Property Type', 'smart-moving'); ?></option>
                                    <option value="house"><?php _e('House', 'smart-moving'); ?></option>
                                    <option value="flat"><?php _e('Flat', 'smart-moving'); ?></option>
                                    <option value="studio"><?php _e('Studio', 'smart-moving'); ?></option>
                                    <option value="storage_unit"><?php _e('Storage Unit', 'smart-moving'); ?></option>
                                    <option value="flatshare"><?php _e('Flatshare', 'smart-moving'); ?></option>
                                </select>
                            </div>
                            
                            <!-- Floor Selection -->
                            <?php if (!empty($floor_pricing)): ?>
                            <div class="smart-moving-field">
                                <label><?php echo esc_html(Smart_Moving_Translations::translate('floor_to')); ?> *</label>
                                <select name="floor_to" class="floor-select" required>
                                    <option value=""><?php echo esc_html(Smart_Moving_Translations::translate('select_floor')); ?></option>
                                    <?php foreach ($floor_pricing as $floor): ?>
                                        <option value="<?php echo esc_attr($floor['floor']); ?>" data-price="<?php echo esc_attr($floor['price']); ?>">
                                            <?php echo esc_html(Smart_Moving_Translations::get_floor_label($floor)); ?> 
                                            (<?php echo esc_html($currency_symbol . number_format($floor['price'], 2)); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Elevator -->
                            <div class="smart-moving-field">
                                <label class="elevator-label">
                                    <input type="checkbox" name="elevator_to" value="1" data-price="<?php echo esc_attr($elevator_to_price); ?>">
                                    <?php echo esc_html(Smart_Moving_Translations::translate('elevator_to')); ?>
                                    (<?php echo esc_html($currency_symbol . number_format($elevator_to_price, 2)); ?>)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('moving_description', $sections_to_show)): ?>
                <!-- Moving Description -->
                <div class="smart-moving-section smart-moving-section-moving-description" data-section="moving_description">
                    <h3><?php _e('What are you moving?', 'smart-moving'); ?></h3>
                    <div class="smart-moving-field">
                        <label><?php _e('Briefly describe what you are moving', 'smart-moving'); ?> *</label>
                        <textarea name="moving_description" rows="4" placeholder="<?php _e('Example: 2 bedroom flat, sofa, dining table, boxes...', 'smart-moving'); ?>" required></textarea>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('packing', $sections_to_show)): ?>
                <!-- Packing Options -->
                <div class="smart-moving-section smart-moving-section-packing" data-section="packing">
                    <h3><?php _e('Do you require packing? Tick relevant options:', 'smart-moving'); ?></h3>
                    <div class="packing-options">
                        <?php
                        // Load packing options from settings; fallback to 3 defaults
                        $packing_options = isset($settings['packing_options']) && is_array($settings['packing_options']) ? $settings['packing_options'] : array(
                            array('value' => 'no_packing',      'label_en' => 'No packing required - I have packed everything myself',  'label_es' => 'Sin embalaje - Ya he empaquetado todo yo mismo',           'price' => 0),
                            array('value' => 'partial_packing', 'label_en' => 'Partial packing - I need help with some items',           'label_es' => 'Embalaje parcial - Necesito ayuda con algunos artículos',  'price' => 50),
                            array('value' => 'full_packing',    'label_en' => 'Full packing service - Pack everything for me',          'label_es' => 'Servicio de embalaje completo - Empaqueten todo por favor', 'price' => 150),
                        );
                        
                        foreach ($packing_options as $idx => $opt):
                            $opt_value = isset($opt['value']) && !empty($opt['value']) ? $opt['value'] : 'packing_' . $idx;
                            $opt_price = isset($opt['price']) ? floatval($opt['price']) : 0;
                            // Pick label based on current language
                            $opt_label = ($current_lang === 'es' && isset($opt['label_es']) && !empty($opt['label_es'])) 
                                ? $opt['label_es'] 
                                : (isset($opt['label_en']) ? $opt['label_en'] : 'Option ' . ($idx + 1));
                            $is_first = ($idx === 0);
                        ?>
                        <label class="packing-option-label">
                            <input type="radio" name="packing_option" value="<?php echo esc_attr($opt_value); ?>" data-price="<?php echo esc_attr($opt_price); ?>"<?php echo $is_first ? ' checked' : ''; ?>>
                            <span class="packing-text"><?php echo esc_html($opt_label); ?></span>
                            <span class="packing-price"><?php echo esc_html($currency_symbol . number_format($opt_price, 2)); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="smart-moving-divider"></div>
                
                <?php if ($this->should_show_section('items', $sections_to_show)): ?>
                <!-- Inventory Items -->
                <div class="smart-moving-section smart-moving-section-items" data-section="items">
                    <h3><?php echo esc_html(Smart_Moving_Translations::translate('select_items')); ?></h3>
                    
                    <?php if (!empty($inventory_tabs) && is_array($inventory_tabs)): ?>
                        <!-- Tabs Navigation -->
                        <div class="smart-moving-tabs">
                            <div class="smart-moving-tab-nav">
                                <?php 
                                $first_tab = true;
                                foreach ($inventory_tabs as $tab_index => $tab):
                                    if (!isset($tab['tab_enabled']) || !$tab['tab_enabled']) continue;
                                    $tab_name = isset($tab['tab_name']) ? $tab['tab_name'] : 'Tab ' . ($tab_index + 1);
                                ?>
                                    <button type="button" class="smart-moving-tab-button <?php echo $first_tab ? 'active' : ''; ?>" data-tab="tab-<?php echo esc_attr($tab_index); ?>">
                                        <?php echo esc_html($tab_name); ?>
                                    </button>
                                <?php 
                                    $first_tab = false;
                                endforeach; 
                                ?>
                            </div>
                            
                            <!-- Tabs Content -->
                            <?php 
                            $first_tab = true;
                            foreach ($inventory_tabs as $tab_index => $tab):
                                if (!isset($tab['tab_enabled']) || !$tab['tab_enabled']) continue;
                                $items = isset($tab['items']) && is_array($tab['items']) ? $tab['items'] : array();
                            ?>
                                <div class="smart-moving-tab-content <?php echo $first_tab ? 'active' : ''; ?>" id="tab-<?php echo esc_attr($tab_index); ?>">
                                    <div class="smart-moving-inventory-list">
                                        <?php 
                                        foreach ($items as $item_index => $item):
                                            if (!isset($item['enabled']) || !$item['enabled']) continue;
                                            $unique_id = 'tab_' . $tab_index . '_item_' . $item_index;
                                            $this->render_inventory_item($unique_id, $item, $currency_symbol);
                                        endforeach;
                                        ?>
                                    </div>
                                </div>
                            <?php 
                                $first_tab = false;
                            endforeach; 
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($single_items) && is_array($single_items)): ?>
                        <div class="smart-moving-single-items-list">
                            <?php 
                            foreach ($single_items as $item_index => $item):
                                if (!isset($item['enabled']) || !$item['enabled']) continue;
                                $unique_id = 'single_item_' . $item_index;
                                $this->render_single_inventory_item($unique_id, $item, $currency_symbol);
                            endforeach;
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('custom_items', $sections_to_show)): ?>
                <!-- Custom Items -->
                <div class="smart-moving-section smart-moving-section-custom-items" data-section="custom_items">
                    <h3><?php _e('Add Custom Items', 'smart-moving'); ?></h3>
                    <p><?php _e('Upload photos and add descriptions for items not in our list', 'smart-moving'); ?></p>
                    
                    <div id="custom-items-container"></div>
                    
                    <button type="button" class="button smart-moving-add-custom-item">
                        <span class="dashicons dashicons-plus"></span>
                        <?php _e('Add Custom Item', 'smart-moving'); ?>
                    </button>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('service_options', $sections_to_show)): ?>
                <!-- Service Options -->
                <div class="smart-moving-section smart-moving-section-service-options" data-section="service_options">
                    <h3><?php echo esc_html(Smart_Moving_Translations::translate('service_options')); ?></h3>
                    
                    <div class="smart-moving-row">
                        <div class="smart-moving-field">
                            <label><?php echo esc_html(Smart_Moving_Translations::translate('preferred_date')); ?></label>
                            <input type="date" name="preferred_date">
                        </div>
                    </div>
                    
                    <div class="smart-moving-field">
                        <label><?php echo esc_html(Smart_Moving_Translations::translate('special_instructions')); ?></label>
                        <textarea name="special_instructions" rows="4" placeholder="<?php _e('Any special requirements or instructions...', 'smart-moving'); ?>"></textarea>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($this->should_show_section('price_summary', $sections_to_show)): ?>
                <!-- Price Summary -->
                <div class="smart-moving-section smart-moving-section-price-summary" data-section="price_summary">
                    <div class="smart-moving-price-summary">
                        <div class="price-row">
                            <span><?php echo esc_html(Smart_Moving_Translations::translate('items_total')); ?>:</span>
                            <span id="items-total"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                        <div class="price-row">
                            <span><?php echo esc_html(Smart_Moving_Translations::translate('distance_charge')); ?>:</span>
                            <span id="distance-charge"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                        <div class="price-row">
                            <span><?php echo esc_html(Smart_Moving_Translations::translate('floor_charges')); ?>:</span>
                            <span id="floor-charges"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                        <div class="price-row">
                            <span><?php _e('Elevator Charge', 'smart-moving'); ?>:</span>
                            <span id="elevator-charge"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                        <div class="price-row">
                            <span><?php _e('Packing Charge', 'smart-moving'); ?>:</span>
                            <span id="packing-charge"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                        <div class="price-row total-price">
                            <span><?php echo esc_html(Smart_Moving_Translations::translate('total_price')); ?>:</span>
                            <span id="total-price"><?php echo esc_html($currency_symbol); ?>0.00</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Submit Button -->
                <div class="smart-moving-submit-section">
                    <?php
                    $enable_woo = isset($settings['enable_woocommerce']) && $settings['enable_woocommerce'] && class_exists('WooCommerce');
                    $button_text = $enable_woo ? Smart_Moving_Translations::translate('add_to_cart') : Smart_Moving_Translations::translate('submit_request');
                    ?>
                    <button type="submit" class="smart-moving-submit-btn">
                        <?php echo esc_html($button_text); ?>
                    </button>
                </div>
                
                <input type="hidden" name="service_id" value="<?php echo esc_attr($service_id); ?>">
                <input type="hidden" name="distance" id="hidden-distance">
                <input type="hidden" name="total_price" id="hidden-total-price">
            </form>
            
            <div class="smart-moving-message"></div>
        </div>
        
        <!-- Custom Item Template -->
        <script type="text/html" id="custom-item-template">
            <div class="custom-item-wrapper" data-item-id="{{ITEM_ID}}">
                <h4 style="display: flex; justify-content: space-between; align-items: center;">
                    <span><?php _e('Custom Item', 'smart-moving'); ?> #{{ITEM_NUMBER}}</span>
                    <button type="button" class="button remove-custom-item" data-item-id="{{ITEM_ID}}" style="background: #dc3545; color: white; border: none;">
                        <span class="dashicons dashicons-trash"></span> <?php _e('Remove', 'smart-moving'); ?>
                    </button>
                </h4>
                
                <div class="custom-item-photos" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 15px;">
                    <div class="photo-upload-box" data-photo-index="0" style="position: relative; aspect-ratio: 1; border: 2px dashed #ccc; border-radius: 8px; cursor: pointer; overflow: hidden;">
                        <input type="file" accept="image/*" class="photo-input" name="custom_items[{{ITEM_ID}}][photos][]" data-item-id="{{ITEM_ID}}" data-photo-index="0" style="position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 1;">
                        <div class="photo-preview" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 10px; text-align: center;">
                            <span class="dashicons dashicons-plus" style="font-size: 32px; color: #999;"></span>
                            <span style="font-size: 12px; color: #666;"><?php _e('Photo 1', 'smart-moving'); ?></span>
                        </div>
                    </div>
                    <div class="photo-upload-box" data-photo-index="1" style="position: relative; aspect-ratio: 1; border: 2px dashed #ccc; border-radius: 8px; cursor: pointer; overflow: hidden;">
                        <input type="file" accept="image/*" class="photo-input" name="custom_items[{{ITEM_ID}}][photos][]" data-item-id="{{ITEM_ID}}" data-photo-index="1" style="position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 1;">
                        <div class="photo-preview" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 10px; text-align: center;">
                            <span class="dashicons dashicons-plus" style="font-size: 32px; color: #999;"></span>
                            <span style="font-size: 12px; color: #666;"><?php _e('Photo 2', 'smart-moving'); ?></span>
                        </div>
                    </div>
                    <div class="photo-upload-box" data-photo-index="2" style="position: relative; aspect-ratio: 1; border: 2px dashed #ccc; border-radius: 8px; cursor: pointer; overflow: hidden;">
                        <input type="file" accept="image/*" class="photo-input" name="custom_items[{{ITEM_ID}}][photos][]" data-item-id="{{ITEM_ID}}" data-photo-index="2" style="position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 1;">
                        <div class="photo-preview" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 10px; text-align: center;">
                            <span class="dashicons dashicons-plus" style="font-size: 32px; color: #999;"></span>
                            <span style="font-size: 12px; color: #666;"><?php _e('Photo 3', 'smart-moving'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="custom-item-dimensions">
                    <label style="display: block; font-weight: 600; margin-bottom: 10px;"><?php _e('Item Description & Dimensions (optional)', 'smart-moving'); ?></label>
                    
                    <input type="text" name="custom_items[{{ITEM_ID}}][description]" placeholder="<?php _e('Enter item description here', 'smart-moving'); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px;">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 10px; margin-bottom: 10px;">
                        <input type="number" step="0.01" name="custom_items[{{ITEM_ID}}][broad]" placeholder="<?php _e('Width', 'smart-moving'); ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                        <input type="number" step="0.01" name="custom_items[{{ITEM_ID}}][depth]" placeholder="<?php _e('Depth', 'smart-moving'); ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                        <input type="number" step="0.01" name="custom_items[{{ITEM_ID}}][height]" placeholder="<?php _e('Height', 'smart-moving'); ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                        <select name="custom_items[{{ITEM_ID}}][dimension_unit]" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-width: 80px;">
                            <option value="cm">cm</option>
                            <option value="m">m</option>
                            <option value="in">in</option>
                            <option value="ft">ft</option>
                        </select>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 10px;">
                        <input type="number" step="0.01" name="custom_items[{{ITEM_ID}}][weight]" placeholder="<?php _e('Weight', 'smart-moving'); ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                        <select name="custom_items[{{ITEM_ID}}][weight_unit]" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-width: 80px;">
                            <option value="kg">Kg</option>
                            <option value="lb">lb</option>
                        </select>
                    </div>
                </div>
            </div>
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Determine which sections to show based on attributes
     */
    private function get_sections_to_show($sections_param, $hide_param) {
        // If 'sections' is specified, only show those sections
        if (!empty($sections_param)) {
            $sections = array_map('trim', explode(',', $sections_param));
            $result = array();
            foreach ($sections as $section) {
                if (array_key_exists($section, $this->available_sections)) {
                    $result[$section] = true;
                }
            }
            return $result;
        }
        
        // Start with all sections enabled
        $sections_to_show = array_fill_keys(array_keys($this->available_sections), true);
        
        // If 'hide' is specified, remove those sections
        if (!empty($hide_param)) {
            $hide = array_map('trim', explode(',', $hide_param));
            foreach ($hide as $section) {
                if (array_key_exists($section, $this->available_sections)) {
                    $sections_to_show[$section] = false;
                }
            }
        }
        
        return $sections_to_show;
    }
    
    /**
     * Check if a section should be shown
     */
    private function should_show_section($section, $sections_to_show) {
        return isset($sections_to_show[$section]) && $sections_to_show[$section];
    }
    
    /**
     * Render single inventory item
     */
    private function render_single_inventory_item($unique_id, $item, $currency_symbol) {
        $item_price = isset($item['price']) && !empty($item['price']) ? floatval($item['price']) : 0;
        $item_label = isset($item['label']) && !empty($item['label']) ? $item['label'] : 'Item';
        $item_description = isset($item['description']) && !empty($item['description']) ? $item['description'] : '';
        $item_image = isset($item['image']) && !empty($item['image']) ? intval($item['image']) : 0;
        $per_item = Smart_Moving_Translations::translate('per_item');
        ?>
        <div class="smart-moving-inventory-item-display" data-price="<?php echo esc_attr($item_price); ?>" data-item-id="<?php echo esc_attr($unique_id); ?>">
            <div class="inventory-item-header-display">
                <label>
                    <input type="checkbox" class="inventory-item-checkbox" name="inventory[<?php echo esc_attr($unique_id); ?>][selected]" value="1" data-item-id="<?php echo esc_attr($unique_id); ?>">
                    <?php if ($item_image): ?>
                        <img src="<?php echo esc_url(wp_get_attachment_url($item_image)); ?>" alt="<?php echo esc_attr($item_label); ?>" class="inventory-item-thumb">
                    <?php endif; ?>
                    <div class="inventory-item-info">
                        <span class="inventory-item-label"><?php echo esc_html($item_label); ?></span>
                        <?php if ($item_description): ?>
                            <span class="inventory-item-description"><?php echo esc_html($item_description); ?></span>
                        <?php endif; ?>
                    </div>
                </label>
                <div class="inventory-item-price-wrapper">
                    <span class="inventory-item-base-price">
                        <?php echo esc_html($currency_symbol . number_format($item_price, 2) . '/' . $per_item); ?>
                    </span>
                    <span class="inventory-item-price"><?php echo esc_html($currency_symbol . number_format($item_price, 2)); ?></span>
                </div>
            </div>
            <div class="inventory-item-quantity">
                <button type="button" class="qty-btn qty-minus" data-item-id="<?php echo esc_attr($unique_id); ?>">-</button>
                <input type="number" class="qty-input" name="inventory[<?php echo esc_attr($unique_id); ?>][quantity]" value="1" min="1" readonly data-item-id="<?php echo esc_attr($unique_id); ?>">
                <button type="button" class="qty-btn qty-plus" data-item-id="<?php echo esc_attr($unique_id); ?>">+</button>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render inventory item
     */
    private function render_inventory_item($unique_id, $item, $currency_symbol) {
        $item_price = isset($item['price']) && !empty($item['price']) ? floatval($item['price']) : 0;
        $item_label = isset($item['label']) && !empty($item['label']) ? $item['label'] : 'Item';
        $item_description = isset($item['description']) && !empty($item['description']) ? $item['description'] : '';
        $item_image = isset($item['image']) && !empty($item['image']) ? intval($item['image']) : 0;
        $per_item = Smart_Moving_Translations::translate('per_item');
        ?>
        <div class="smart-moving-inventory-item-display" data-price="<?php echo esc_attr($item_price); ?>" data-item-id="<?php echo esc_attr($unique_id); ?>">
            <div class="inventory-item-header-display">
                <label>
                    <input type="checkbox" class="inventory-item-checkbox" name="inventory[<?php echo esc_attr($unique_id); ?>][selected]" value="1" data-item-id="<?php echo esc_attr($unique_id); ?>">
                    <?php if ($item_image): ?>
                        <img src="<?php echo esc_url(wp_get_attachment_url($item_image)); ?>" alt="<?php echo esc_attr($item_label); ?>" class="inventory-item-thumb">
                    <?php endif; ?>
                    <div class="inventory-item-info">
                        <span class="inventory-item-label"><?php echo esc_html($item_label); ?></span>
                        <?php if ($item_description): ?>
                            <span class="inventory-item-description"><?php echo esc_html($item_description); ?></span>
                        <?php endif; ?>
                    </div>
                </label>
                <div class="inventory-item-price-wrapper">
                    <span class="inventory-item-base-price">
                        <?php echo esc_html($currency_symbol . number_format($item_price, 2) . '/' . $per_item); ?>
                    </span>
                    <span class="inventory-item-price"><?php echo esc_html($currency_symbol . number_format($item_price, 2)); ?></span>
                </div>
            </div>
            <div class="inventory-item-quantity">
                <button type="button" class="qty-btn qty-minus" data-item-id="<?php echo esc_attr($unique_id); ?>">-</button>
                <input type="number" class="qty-input" name="inventory[<?php echo esc_attr($unique_id); ?>][quantity]" value="1" min="1" readonly data-item-id="<?php echo esc_attr($unique_id); ?>">
                <button type="button" class="qty-btn qty-plus" data-item-id="<?php echo esc_attr($unique_id); ?>">+</button>
            </div>
        </div>
        <?php
    }
}