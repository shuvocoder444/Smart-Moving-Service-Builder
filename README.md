# Smart Moving Service Builder - WordPress Plugin

A comprehensive WordPress plugin for Moving & Delivery companies with dynamic service builder, inventory pricing, Google Maps integration, and WooCommerce checkout.

## Features

✅ **Custom Post Type** - Create unlimited moving services like WordPress posts
✅ **Dynamic Inventory System** - Add unlimited items with quantity selectors
✅ **Live Price Calculation** - JavaScript-powered real-time pricing
✅ **Google Maps Integration** - Address autocomplete & distance calculation
✅ **WooCommerce Integration** - Seamless checkout process
✅ **Order Management** - Complete admin dashboard for orders
✅ **CSV Export** - Export orders for reporting
✅ **Responsive Design** - Mobile-friendly frontend forms
✅ **Secure** - WordPress nonces and sanitization

## Installation

### 1. Plugin Structure

Create the following folder structure in `wp-content/plugins/smart-moving-service-builder/`:

```
smart-moving-service-builder/
├── smart-moving-service-builder.php (Main file)
├── includes/
│   ├── class-post-type.php
│   ├── class-meta-boxes.php
│   ├── class-settings.php
│   ├── class-shortcode.php
│   ├── class-ajax-handler.php
│   ├── class-woocommerce-integration.php
│   ├── class-orders.php
│   └── class-admin-menu.php
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── frontend.css
│   └── js/
│       ├── admin.js
│       └── frontend.js
└── README.md
```

### 2. File Contents

Copy each file from the artifacts provided:

1. **smart-moving-service-builder.php** - Main plugin file
2. **includes/class-post-type.php** - Custom post type registration
3. **includes/class-meta-boxes.php** - Admin meta boxes with repeater fields
4. **includes/class-settings.php** - Settings page
5. **includes/class-shortcode.php** - Frontend form rendering
6. **includes/class-ajax-handler.php** - AJAX request handling
7. **includes/class-woocommerce-integration.php** - WooCommerce integration
8. **includes/class-orders.php** - Orders management
9. **includes/class-admin-menu.php** - Admin menu structure
10. **assets/css/admin.css** - Admin styles
11. **assets/css/frontend.css** - Frontend styles
12. **assets/js/admin.js** - Admin JavaScript
13. **assets/js/frontend.js** - Frontend JavaScript

### 3. Activate the Plugin

1. Go to WordPress Admin → Plugins
2. Find "Smart Moving Service Builder"
3. Click "Activate"

## Configuration

### 1. Settings

Navigate to **Smart Moving → Settings** and configure:

- **Google Maps API Key** - Required for address autocomplete and distance calculation
  - Get your API key from [Google Cloud Console](https://console.cloud.google.com/)
  - Enable: Maps JavaScript API, Places API, Distance Matrix API
  
- **Price per KM** - Default: $2.00
- **Currency Symbol** - Default: $
- **Minimum Price** - Default: $50.00
- **WooCommerce Integration** - Enable/disable checkout

### 2. Get Google Maps API Key

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing
3. Enable these APIs:
   - Maps JavaScript API
   - Places API
   - Distance Matrix API
4. Create credentials → API Key
5. Copy the API key to plugin settings

## Usage

### Creating a Service

1. Go to **Smart Moving → Add Service**
2. Enter service title (e.g., "House Moving Service")
3. Add description in the editor
4. Set featured image
5. Add inventory items:
   - Click "Add Inventory Item"
   - Enable checkbox
   - Enter item label (e.g., "Sofa", "Bed", "TV")
   - Set price per item
   - Optional: Upload item image
   - Repeat for all items
6. Configure service options:
   - Floor selection
   - Elevator availability
   - Packing options
   - Number of operators
   - Date picker
   - Special instructions
7. Click "Publish"
8. Copy the generated shortcode

### Using the Shortcode

Add the shortcode to any page or post:

```
[smart_moving_service id="12"]
```

Replace `12` with your service ID.

### Frontend Form

The shortcode displays a complete booking form with:

- Customer information fields
- Address autocomplete (pickup & delivery)
- Dynamic inventory selection with quantity
- Real-time price calculation
- Distance calculation
- Service options
- Submit button (with WooCommerce checkout if enabled)

## How It Works

### Pricing Logic

```
Total Price = (Sum of Item Prices × Quantities) + (Distance × Price per KM)
```

Example:
- Sofa: $50 × 2 = $100
- Bed: $30 × 3 = $90
- Distance: 10 km × $2/km = $20
- **Total: $210**

If total is below minimum price, minimum price is applied.

### Order Flow

**Without WooCommerce:**
1. Customer fills form
2. Data saved to database
3. Email sent to admin & customer
4. Admin manages order in Orders page

**With WooCommerce:**
1. Customer fills form
2. Service added to WooCommerce cart
3. Redirects to checkout
4. Payment processed
5. Order linked to moving service request

## Admin Features

### Orders Management

**Smart Moving → Orders / Requests**

Features:
- View all booking requests
- Filter by status (Pending, Processing, Completed, Cancelled)
- Update order status
- View full order details
- Export to CSV

### All Services

**Smart Moving → All Services**

- List of all moving services
- Shortcode column with copy button
- Quick edit capabilities

## Database Structure

The plugin creates one custom table:

**wp_smart_moving_orders**

Columns:
- id (Primary Key)
- service_id
- customer_name
- customer_email
- customer_phone
- pickup_address
- delivery_address
- distance
- inventory_data (JSON)
- total_price
- service_data (JSON)
- status
- woo_order_id
- created_at
- updated_at

## Customization

### Styling

Modify CSS files in `assets/css/`:
- `admin.css` - Admin interface styles
- `frontend.css` - Frontend form styles

### Functionality

The plugin is built with OOP PHP and follows WordPress coding standards. Each class handles a specific feature:

- **Smart_Moving_Post_Type** - Custom post type
- **Smart_Moving_Meta_Boxes** - Admin fields
- **Smart_Moving_Shortcode** - Frontend rendering
- **Smart_Moving_Ajax_Handler** - AJAX requests
- **Smart_Moving_WooCommerce** - WooCommerce integration
- **Smart_Moving_Orders** - Order management
- **Smart_Moving_Settings** - Plugin settings

### Hooks & Filters

Available hooks for developers:

```php
// Modify settings
add_filter('smart_moving_settings', 'custom_settings');

// Before order save
do_action('smart_moving_before_save_order', $order_data);

// After order save
do_action('smart_moving_after_save_order', $order_id);
```

## Troubleshooting

### Google Maps not working

- Verify API key is correct
- Check API is enabled in Google Cloud Console
- Ensure billing is enabled
- Check browser console for errors

### Prices not calculating

- Check JavaScript console for errors
- Ensure jQuery is loaded
- Verify inventory items have prices set

### WooCommerce integration not working

- Ensure WooCommerce is installed and activated
- Enable WooCommerce integration in settings
- Clear WooCommerce cache

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher
- WooCommerce 3.0+ (optional, for checkout integration)

## Support

For support and feature requests:
- Email: support@example.com
- Documentation: https://example.com/docs

## Changelog

### Version 1.0.0
- Initial release
- Custom post type for services
- Dynamic inventory system
- Google Maps integration
- WooCommerce integration
- Order management
- CSV export

## License

GPL v2 or later

## Credits

Developed by [Your Company Name]

---

**Note:** This plugin requires a Google Maps API key with billing enabled. Distance calculation and geocoding may incur charges based on usage.#   S m a r t - M o v i n g - S e r v i c e - B u i l d e r  
 #   S m a r t - M o v i n g - S e r v i c e - B u i l d e r  
 #   S m a r t - M o v i n g - S e r v i c e - B u i l d e r  
 #   S m a r t - M o v i n g - S e r v i c e - B u i l d e r  
 