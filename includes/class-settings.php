<?php
/**
 * Settings Page with Floor & Elevator Pricing
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Settings {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_settings_scripts'));
    }
    
    public function enqueue_settings_scripts($hook) {
        if (strpos($hook, 'smart-moving-settings') !== false) {
            wp_enqueue_script('smart-moving-settings-js', SMART_MOVING_PLUGIN_URL . 'assets/js/settings.js', array('jquery'), SMART_MOVING_VERSION, true);
        }
    }
    
    public function register_settings() {
        register_setting('smart_moving_settings_group', 'smart_moving_settings', array($this, 'sanitize_settings'));
        
        // General Section
        add_settings_section(
            'smart_moving_general_section',
            __('General Settings', 'smart-moving'),
            array($this, 'general_section_callback'),
            'smart-moving-settings'
        );
        
        add_settings_field('google_maps_api_key', __('Google Maps API Key', 'smart-moving'), array($this, 'google_maps_api_key_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        add_settings_field('price_per_km', __('Price per KM', 'smart-moving'), array($this, 'price_per_km_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        add_settings_field('currency_symbol', __('Currency Symbol', 'smart-moving'), array($this, 'currency_symbol_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        add_settings_field('minimum_price', __('Minimum Price', 'smart-moving'), array($this, 'minimum_price_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        add_settings_field('default_language', __('Default Language', 'smart-moving'), array($this, 'default_language_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        add_settings_field('enable_woocommerce', __('Enable WooCommerce Integration', 'smart-moving'), array($this, 'enable_woocommerce_callback'), 'smart-moving-settings', 'smart_moving_general_section');
        
        // Floor Pricing Section
        add_settings_section(
            'smart_moving_floor_section',
            __('Floor Pricing Manager', 'smart-moving'),
            array($this, 'floor_section_callback'),
            'smart-moving-settings'
        );
        
        add_settings_field('floor_pricing', __('Floor Pricing Table', 'smart-moving'), array($this, 'floor_pricing_callback'), 'smart-moving-settings', 'smart_moving_floor_section');
        
        // Elevator Pricing Section
        add_settings_section(
            'smart_moving_elevator_section',
            __('Elevator Pricing', 'smart-moving'),
            array($this, 'elevator_section_callback'),
            'smart-moving-settings'
        );
        
        add_settings_field('elevator_from_price', __('Elevator From Price', 'smart-moving'), array($this, 'elevator_from_price_callback'), 'smart-moving-settings', 'smart_moving_elevator_section');
        add_settings_field('elevator_to_price', __('Elevator To Price', 'smart-moving'), array($this, 'elevator_to_price_callback'), 'smart-moving-settings', 'smart_moving_elevator_section');
        
        // Packing Options Section
        add_settings_section(
            'smart_moving_packing_section',
            __('Packing Options Manager', 'smart-moving'),
            array($this, 'packing_section_callback'),
            'smart-moving-settings'
        );
        
        add_settings_field('packing_options', __('Packing Options', 'smart-moving'), array($this, 'packing_options_callback'), 'smart-moving-settings', 'smart_moving_packing_section');
    }
    
    public function general_section_callback() {
        echo '<p>' . __('Configure general plugin settings.', 'smart-moving') . '</p>';
    }
    
    public function floor_section_callback() {
        echo '<p>' . __('Define pricing for different floor levels. Customers will be charged based on floor from and floor to selections.', 'smart-moving') . '</p>';
    }
    
    public function elevator_section_callback() {
        echo '<p>' . __('Set prices for elevator usage at pickup and delivery locations.', 'smart-moving') . '</p>';
    }
    
    public function google_maps_api_key_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['google_maps_api_key']) ? $options['google_maps_api_key'] : '';
        echo '<input type="text" name="smart_moving_settings[google_maps_api_key]" value="' . esc_attr($value) . '" class="regular-text">';
        echo '<p class="description">' . __('Enter your Google Maps API Key. Required for address autocomplete, distance calculation, and map preview.', 'smart-moving') . '</p>';
    }
    
    public function price_per_km_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['price_per_km']) ? $options['price_per_km'] : '2.00';
        echo '<input type="number" step="0.01" name="smart_moving_settings[price_per_km]" value="' . esc_attr($value) . '" class="small-text">';
        echo '<p class="description">' . __('Price charged per kilometer.', 'smart-moving') . '</p>';
    }
    
    public function currency_symbol_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['currency_symbol']) ? $options['currency_symbol'] : '$';
        echo '<input type="text" name="smart_moving_settings[currency_symbol]" value="' . esc_attr($value) . '" class="small-text">';
        echo '<p class="description">' . __('Currency symbol to display (e.g., $, €, £).', 'smart-moving') . '</p>';
    }
    
    public function minimum_price_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['minimum_price']) ? $options['minimum_price'] : '50.00';
        echo '<input type="number" step="0.01" name="smart_moving_settings[minimum_price]" value="' . esc_attr($value) . '" class="small-text">';
        echo '<p class="description">' . __('Minimum booking price.', 'smart-moving') . '</p>';
    }
    
    public function default_language_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['default_language']) ? $options['default_language'] : 'en';
        ?>
        <select name="smart_moving_settings[default_language]">
            <option value="en" <?php selected($value, 'en'); ?>>English</option>
            <option value="es" <?php selected($value, 'es'); ?>>Español</option>
        </select>
        <p class="description"><?php _e('Default language for frontend forms.', 'smart-moving'); ?></p>
        <?php
    }
    
    public function enable_woocommerce_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['enable_woocommerce']) ? $options['enable_woocommerce'] : '';
        $disabled = !class_exists('WooCommerce') ? 'disabled' : '';
        echo '<label><input type="checkbox" name="smart_moving_settings[enable_woocommerce]" value="1" ' . checked($value, '1', false) . ' ' . $disabled . '> ' . __('Enable WooCommerce checkout', 'smart-moving') . '</label>';
        if (!class_exists('WooCommerce')) {
            echo '<p class="description" style="color: red;">' . __('WooCommerce plugin is not installed or activated.', 'smart-moving') . '</p>';
        }
    }
    
    public function floor_pricing_callback() {
        $options = get_option('smart_moving_settings');
        $floor_pricing = isset($options['floor_pricing']) && is_array($options['floor_pricing']) ? $options['floor_pricing'] : array();
        
        // Default floors if empty
        if (empty($floor_pricing)) {
            $floor_pricing = array(
                array('floor' => '0', 'label_en' => 'Ground Floor', 'label_es' => 'Planta Baja', 'price' => '0'),
                array('floor' => '1', 'label_en' => '1st Floor', 'label_es' => '1er Piso', 'price' => '10'),
                array('floor' => '2', 'label_en' => '2nd Floor', 'label_es' => '2do Piso', 'price' => '30'),
                array('floor' => '3', 'label_en' => '3rd Floor', 'label_es' => '3er Piso', 'price' => '50'),
            );
        }
        ?>
        <div class="smart-moving-floor-pricing-wrapper">
            <table class="widefat" id="floor-pricing-table">
                <thead>
                    <tr>
                        <th><?php _e('Floor #', 'smart-moving'); ?></th>
                        <th><?php _e('Label (English)', 'smart-moving'); ?></th>
                        <th><?php _e('Label (Español)', 'smart-moving'); ?></th>
                        <th><?php _e('Price', 'smart-moving'); ?></th>
                        <th><?php _e('Actions', 'smart-moving'); ?></th>
                    </tr>
                </thead>
                <tbody id="floor-pricing-rows">
                    <?php foreach ($floor_pricing as $index => $floor): ?>
                        <tr class="floor-pricing-row">
                            <td>
                                <input type="number" name="smart_moving_settings[floor_pricing][<?php echo $index; ?>][floor]" value="<?php echo esc_attr($floor['floor']); ?>" class="small-text" min="0">
                            </td>
                            <td>
                                <input type="text" name="smart_moving_settings[floor_pricing][<?php echo $index; ?>][label_en]" value="<?php echo esc_attr($floor['label_en']); ?>" class="regular-text">
                            </td>
                            <td>
                                <input type="text" name="smart_moving_settings[floor_pricing][<?php echo $index; ?>][label_es]" value="<?php echo esc_attr($floor['label_es']); ?>" class="regular-text">
                            </td>
                            <td>
                                <input type="number" step="0.01" name="smart_moving_settings[floor_pricing][<?php echo $index; ?>][price]" value="<?php echo esc_attr($floor['price']); ?>" class="small-text">
                            </td>
                            <td>
                                <button type="button" class="button remove-floor-row"><?php _e('Remove', 'smart-moving'); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="button" id="add-floor-row"><?php _e('Add Floor', 'smart-moving'); ?></button>
        </div>
        
        <script type="text/html" id="floor-pricing-row-template">
            <tr class="floor-pricing-row">
                <td><input type="number" name="smart_moving_settings[floor_pricing][{{INDEX}}][floor]" value="" class="small-text" min="0"></td>
                <td><input type="text" name="smart_moving_settings[floor_pricing][{{INDEX}}][label_en]" value="" class="regular-text"></td>
                <td><input type="text" name="smart_moving_settings[floor_pricing][{{INDEX}}][label_es]" value="" class="regular-text"></td>
                <td><input type="number" step="0.01" name="smart_moving_settings[floor_pricing][{{INDEX}}][price]" value="0" class="small-text"></td>
                <td><button type="button" class="button remove-floor-row"><?php _e('Remove', 'smart-moving'); ?></button></td>
            </tr>
        </script>
        <?php
    }
    
    public function elevator_from_price_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['elevator_from_price']) ? $options['elevator_from_price'] : '20.00';
        echo '<input type="number" step="0.01" name="smart_moving_settings[elevator_from_price]" value="' . esc_attr($value) . '" class="small-text">';
        echo '<p class="description">' . __('Price charged if elevator is available at pickup location.', 'smart-moving') . '</p>';
    }
    
    public function elevator_to_price_callback() {
        $options = get_option('smart_moving_settings');
        $value = isset($options['elevator_to_price']) ? $options['elevator_to_price'] : '20.00';
        echo '<input type="number" step="0.01" name="smart_moving_settings[elevator_to_price]" value="' . esc_attr($value) . '" class="small-text">';
        echo '<p class="description">' . __('Price charged if elevator is available at delivery location.', 'smart-moving') . '</p>';
    }
    
    public function packing_section_callback() {
        echo '<p>' . __('Add, remove, or edit packing options shown to customers. You can set any number of options with custom labels and prices.', 'smart-moving') . '</p>';
    }
    
    public function packing_options_callback() {
        $options = get_option('smart_moving_settings');
        $packing_options = isset($options['packing_options']) && is_array($options['packing_options']) ? $options['packing_options'] : array();
        
        // Default options if empty (first time)
        if (empty($packing_options)) {
            $packing_options = array(
                array('value' => 'no_packing',      'label_en' => 'No packing required - I have packed everything myself',  'label_es' => 'Sin embalaje - Ya he empaquetado todo yo mismo',           'price' => '0'),
                array('value' => 'partial_packing', 'label_en' => 'Partial packing - I need help with some items',           'label_es' => 'Embalaje parcial - Necesito ayuda con algunos artículos',  'price' => '50'),
                array('value' => 'full_packing',    'label_en' => 'Full packing service - Pack everything for me',          'label_es' => 'Servicio de embalaje completo - Empaqueten todo por favor', 'price' => '150'),
            );
        }
        ?>
        <div class="smart-moving-packing-options-wrapper">
            <table class="widefat" id="packing-options-table">
                <thead>
                    <tr>
                        <th style="width:30px;"><?php _e('#', 'smart-moving'); ?></th>
                        <th><?php _e('Label (English)', 'smart-moving'); ?></th>
                        <th><?php _e('Label (Español)', 'smart-moving'); ?></th>
                        <th style="width:90px;"><?php _e('Price', 'smart-moving'); ?></th>
                        <th style="width:70px;"><?php _e('Remove', 'smart-moving'); ?></th>
                    </tr>
                </thead>
                <tbody id="packing-options-rows">
                    <?php foreach ($packing_options as $index => $opt): ?>
                        <tr class="packing-option-row">
                            <td style="color:#888;"><?php echo $index + 1; ?></td>
                            <td>
                                <input type="text" name="smart_moving_settings[packing_options][<?php echo $index; ?>][label_en]" value="<?php echo esc_attr($opt['label_en']); ?>" class="regular-text" style="width:100%;">
                            </td>
                            <td>
                                <input type="text" name="smart_moving_settings[packing_options][<?php echo $index; ?>][label_es]" value="<?php echo esc_attr($opt['label_es']); ?>" class="regular-text" style="width:100%;">
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="smart_moving_settings[packing_options][<?php echo $index; ?>][price]" value="<?php echo esc_attr($opt['price']); ?>" class="small-text">
                            </td>
                            <td>
                                <button type="button" class="button remove-packing-row" style="color:#dc3232;border-color:#dc3232;"><?php _e('✕', 'smart-moving'); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="button" id="add-packing-row" style="margin-top:8px;">+ <?php _e('Add Option', 'smart-moving'); ?></button>
            <p class="description"><?php _e('First option with price 0 is recommended as the default "no packing" choice.', 'smart-moving'); ?></p>
        </div>
        
        <script>
        jQuery(function($) {
            var rowCount = $('#packing-options-rows tr').length;
            
            $('#add-packing-row').on('click', function() {
                var idx = rowCount;
                rowCount++;
                var html = '<tr class="packing-option-row">' +
                    '<td style="color:#888;">' + (idx + 1) + '</td>' +
                    '<td><input type="text" name="smart_moving_settings[packing_options][' + idx + '][label_en]" value="" class="regular-text" style="width:100%;"></td>' +
                    '<td><input type="text" name="smart_moving_settings[packing_options][' + idx + '][label_es]" value="" class="regular-text" style="width:100%;"></td>' +
                    '<td><input type="number" step="0.01" min="0" name="smart_moving_settings[packing_options][' + idx + '][price]" value="0" class="small-text"></td>' +
                    '<td><button type="button" class="button remove-packing-row" style="color:#dc3232;border-color:#dc3232;">✕</button></td>' +
                    '</tr>';
                $('#packing-options-rows').append(html);
            });
            
            $('#packing-options-rows').on('click', '.remove-packing-row', function() {
                $(this).closest('tr').remove();
                // Re-index names so PHP gets a clean 0,1,2... array
                $('#packing-options-rows tr').each(function(i) {
                    $(this).find('td').first().text(i + 1);
                    $(this).find('input[name*="label_en"]').attr('name', 'smart_moving_settings[packing_options][' + i + '][label_en]');
                    $(this).find('input[name*="label_es"]').attr('name', 'smart_moving_settings[packing_options][' + i + '][label_es]');
                    $(this).find('input[name*="price"]').attr('name', 'smart_moving_settings[packing_options][' + i + '][price]');
                });
            });
        });
        </script>
        <?php
    }
    
    public function sanitize_settings($input) {
        $sanitized = array();
        
        if (isset($input['google_maps_api_key'])) {
            $sanitized['google_maps_api_key'] = sanitize_text_field($input['google_maps_api_key']);
        }
        
        if (isset($input['price_per_km'])) {
            $sanitized['price_per_km'] = floatval($input['price_per_km']);
        }
        
        if (isset($input['currency_symbol'])) {
            $sanitized['currency_symbol'] = sanitize_text_field($input['currency_symbol']);
        }
        
        if (isset($input['minimum_price'])) {
            $sanitized['minimum_price'] = floatval($input['minimum_price']);
        }
        
        if (isset($input['default_language'])) {
            $sanitized['default_language'] = sanitize_text_field($input['default_language']);
        }
        
        if (isset($input['enable_woocommerce'])) {
            $sanitized['enable_woocommerce'] = '1';
        } else {
            $sanitized['enable_woocommerce'] = '';
        }
        
        if (isset($input['floor_pricing']) && is_array($input['floor_pricing'])) {
            $sanitized['floor_pricing'] = array();
            foreach ($input['floor_pricing'] as $floor) {
                $sanitized['floor_pricing'][] = array(
                    'floor' => intval($floor['floor']),
                    'label_en' => sanitize_text_field($floor['label_en']),
                    'label_es' => sanitize_text_field($floor['label_es']),
                    'price' => floatval($floor['price'])
                );
            }
        }
        
        if (isset($input['elevator_from_price'])) {
            $sanitized['elevator_from_price'] = floatval($input['elevator_from_price']);
        }
        
        if (isset($input['elevator_to_price'])) {
            $sanitized['elevator_to_price'] = floatval($input['elevator_to_price']);
        }
        
        // Packing options
        if (isset($input['packing_options']) && is_array($input['packing_options'])) {
            $sanitized['packing_options'] = array();
            foreach ($input['packing_options'] as $idx => $opt) {
                if (empty($opt['label_en']) && empty($opt['label_es'])) continue; // skip completely empty rows
                $sanitized['packing_options'][] = array(
                    'value'    => 'packing_' . $idx,
                    'label_en' => sanitize_text_field($opt['label_en']),
                    'label_es' => sanitize_text_field($opt['label_es']),
                    'price'    => floatval($opt['price'])
                );
            }
        }
        
        return $sanitized;
    }
    
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Smart Moving Settings', 'smart-moving'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('smart_moving_settings_group');
                do_settings_sections('smart-moving-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}