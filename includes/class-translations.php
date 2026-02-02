<?php
/**
 * Translation Helper
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Moving_Translations {
    
    private static $instance = null;
    private static $current_lang = 'en';
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'set_current_language'));
    }
    
    public function set_current_language() {
        // Check for language in GET parameter
        if (isset($_GET['lang']) && in_array($_GET['lang'], array('en', 'es'))) {
            self::$current_lang = $_GET['lang'];
            setcookie('smart_moving_lang', $_GET['lang'], time() + (86400 * 30), '/');
        }
        // Check for language in cookie
        elseif (isset($_COOKIE['smart_moving_lang']) && in_array($_COOKIE['smart_moving_lang'], array('en', 'es'))) {
            self::$current_lang = $_COOKIE['smart_moving_lang'];
        }
        // Check WPML if available
        elseif (defined('ICL_LANGUAGE_CODE')) {
            self::$current_lang = ICL_LANGUAGE_CODE === 'es' ? 'es' : 'en';
        }
        // Use default from settings
        else {
            $settings = get_option('smart_moving_settings', array());
            self::$current_lang = isset($settings['default_language']) ? $settings['default_language'] : 'en';
        }
    }
    
    public static function get_current_lang() {
        return self::$current_lang;
    }
    
    public static function translate($key) {
        $lang = self::get_current_lang();
        
        $translations = array(
            'en' => array(
                // Location
                'moving_from' => 'Moving From',
                'move_to' => 'Move To',
                'pickup_address' => 'Pickup Address',
                'delivery_address' => 'Delivery Address',
                'distance' => 'Distance',
                
                // Floor
                'floor_from' => 'Floor From',
                'floor_to' => 'Floor To',
                'select_floor' => 'Select Floor',
                
                // Elevator
                'elevator_available' => 'Elevator Available',
                'elevator_from' => 'Elevator Available (From)',
                'elevator_to' => 'Elevator Available (To)',
                
                // Items
                'select_items' => 'Select Items',
                'items' => 'Items',
                'quantity' => 'Quantity',
                
                // Price
                'items_total' => 'Items Total',
                'distance_charge' => 'Distance Charge',
                'floor_charges' => 'Floor Charges',
                'elevator_discount' => 'Elevator Discount',
                'total_price' => 'Total Price',
                'per_item' => 'per item',
                
                // Form
                'your_information' => 'Your Information',
                'full_name' => 'Full Name',
                'email' => 'Email',
                'phone' => 'Phone',
                'service_options' => 'Service Options',
                'special_instructions' => 'Special Instructions',
                'preferred_date' => 'Preferred Date',
                
                // Buttons
                'submit_request' => 'Submit Request',
                'add_to_cart' => 'Add to Cart & Checkout',
                'processing' => 'Processing...',
                
                // Messages
                'required_field' => 'This field is required',
                'select_at_least_one' => 'Please select at least one item',
                'booking_success' => 'Booking submitted successfully! We will contact you soon.',
                'error_occurred' => 'An error occurred. Please try again.',
            ),
            'es' => array(
                // Location
                'moving_from' => 'Mudanza Desde',
                'move_to' => 'Mudanza Hacia',
                'pickup_address' => 'Dirección de Recogida',
                'delivery_address' => 'Dirección de Entrega',
                'distance' => 'Distancia',
                
                // Floor
                'floor_from' => 'Piso Desde',
                'floor_to' => 'Piso Hasta',
                'select_floor' => 'Seleccionar Piso',
                
                // Elevator
                'elevator_available' => 'Ascensor Disponible',
                'elevator_from' => 'Ascensor Disponible (Desde)',
                'elevator_to' => 'Ascensor Disponible (Hasta)',
                
                // Items
                'select_items' => 'Seleccionar Artículos',
                'items' => 'Artículos',
                'quantity' => 'Cantidad',
                
                // Price
                'items_total' => 'Total de Artículos',
                'distance_charge' => 'Cargo por Distancia',
                'floor_charges' => 'Cargos por Piso',
                'elevator_discount' => 'Descuento por Ascensor',
                'total_price' => 'Precio Total',
                'per_item' => 'por artículo',
                
                // Form
                'your_information' => 'Su Información',
                'full_name' => 'Nombre Completo',
                'email' => 'Correo Electrónico',
                'phone' => 'Teléfono',
                'service_options' => 'Opciones de Servicio',
                'special_instructions' => 'Instrucciones Especiales',
                'preferred_date' => 'Fecha Preferida',
                
                // Buttons
                'submit_request' => 'Enviar Solicitud',
                'add_to_cart' => 'Agregar al Carrito',
                'processing' => 'Procesando...',
                
                // Messages
                'required_field' => 'Este campo es obligatorio',
                'select_at_least_one' => 'Por favor seleccione al menos un artículo',
                'booking_success' => '¡Reserva enviada con éxito! Nos pondremos en contacto pronto.',
                'error_occurred' => 'Ocurrió un error. Por favor, inténtelo de nuevo.',
            )
        );
        
        if (isset($translations[$lang][$key])) {
            return $translations[$lang][$key];
        }
        
        return $key;
    }
    
    public static function get_floor_label($floor_data) {
        $lang = self::get_current_lang();
        $label_key = 'label_' . $lang;
        
        if (isset($floor_data[$label_key]) && !empty($floor_data[$label_key])) {
            return $floor_data[$label_key];
        }
        
        // Fallback to English
        if (isset($floor_data['label_en'])) {
            return $floor_data['label_en'];
        }
        
        return $floor_data['floor'] ?? '';
    }
}