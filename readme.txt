=== DP Product Data ===
Contributors: duellingpixels
Tags: woocommerce, product data, google merchant, feed, apparel, shoes
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPL-2.0+
License URI: http://www.gnu.org/licenses/gpl-2.0.txt

Adds custom product fields for Google Merchant feeds and other e-commerce platforms. Supports apparel, shoes, and general product data with multi-format feed generation.

== Description ==

DP Product Data is a comprehensive WordPress plugin that extends WooCommerce with custom product fields specifically designed for Google Merchant Center compliance and other e-commerce platforms.

### Recent Updates

**Version 1.0.0 Features:**
- **Multi-Feed System**: Create unlimited feeds with different configurations
- **Bing Shopping Support**: Native Bing XML feed generation
- **TSV Export**: Tab-separated values for specialized applications
- **Field Mapping**: Choose which fields to include in each feed
- **Structured Title Whitelist**: Automatically include product attributes in titles
- **Diagnostics Panel**: Comprehensive logging and troubleshooting tools
- **Feed Validation**: Built-in validation with detailed reporting
- **Cache Management**: Advanced caching with manual regeneration options

### Product Fields

**Apparel Fields:**
* Age Group (Newborn, Infant, Toddler, Kids, Adult)
* Sex/Gender (Female, Male, Unisex)
* Neckline (Round Neck, V-Neck, Collared, Turtleneck)
* Sleeve Style (Short Sleeve, Long Sleeve, Half-Sleeve)
* Material (Cotton, Cotton Blend, Linen, Elastane, Jersey, Rayon, Fleece)
* Features (Graphic T-Shirts, Undershirt, Replica Shirt, With Autograph, High Visibility, Recycled Materials)
* Color (Free text input)

**Shoe Fields:**
* Shoe sizes (UK, US Men, US Women, EUR), set on each variation
* UK Shoe Sizes (2, 2.5, 3, 3.5, ... 15)
* US Men Shoe Sizes (3, 3.5, 4, 4.5, ... 17)
* US Women Shoe Sizes (4, 4.5, 5, 5.5, ... 17)
* EUR Shoe Sizes (34, 34.5, 35, 35.5, ... 50)

### Feed Generation

The plugin generates compliant feeds for:

* **Google Merchant Center**: Full compliance with Google's product data specifications
* **Bing Shopping**: XML format for Bing Shopping campaigns
* **CSV Export**: Comma-separated values for general use
* **TSV Export**: Tab-separated values for specialized applications

### Google Merchant Compliance

All fields are mapped according to Google Merchant Center requirements:

* `age_group` - Product age group
* `gender` - Product gender/sex
* `color` - Product color
* `material` - Product material
* `size` - Product size (with proper formatting)
* `size_system` - Size system (UK, US, EU)

### Technical Features

* **Schema-Driven Architecture**: Centralized field definitions with types, sanitizers, and defaults
* **Conditional Field Display**: Shoe size fields appear based on selected size systems
* **Data Validation**: Comprehensive validation for all field types
* **Performance Optimized**: Efficient database queries and caching
* **Security**: Proper sanitization, nonce verification, and capability checks
* **Internationalization**: Full translation support with text domain
* **Extensible**: Hooks and filters for third-party extensions

### Requirements

* WordPress 5.0 or higher
* WooCommerce 5.0 or higher
* PHP 7.4 or higher

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/dp-product-data` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Ensure WooCommerce is installed and activated
4. Go to WooCommerce > Products and edit any product to see the new fields
5. Manage feeds in Products > Data Feeds. Copy feed URLs from the table

== Usage ==

### Quick Start Guide

1. **Install and Activate**: Upload and activate the plugin through WordPress admin
2. **Configure Fields**: Go to WooCommerce > Products and edit any product to see the new fields
3. **Create Feeds**: Navigate to Products > Data Feeds to create your first product feed
4. **Test Feeds**: Use the Preview + Debug feature to verify your feed output

### Detailed Usage

#### 1) Product Field Management

**Simple Products:**
- Edit any simple product in WooCommerce
- Scroll to the "Product Data" section
- Fill in the custom fields as needed
- Fields appear in the "Additional Information" tab on the frontend

**Variable Products:**
- **Parent Product**: Set default values in the "Product Data" tab
- **Variations**: Each variation can override parent defaults
- **Shoe Sizes**: Only available on variations (not parent products)
- **Frontend Display**: Shows variation-specific values, falls back to parent defaults

#### 2) Feed Generation

**Available Feed Formats:**
- **Google XML**: `/wp-json/dp-product-data/v1/feed/google?feed_id=YOUR_FEED_ID`
- **Bing XML**: `/wp-json/dp-product-data/v1/feed/bing?feed_id=YOUR_FEED_ID`
- **CSV**: `/wp-json/dp-product-data/v1/feed/csv?feed_id=YOUR_FEED_ID`
- **TSV**: `/wp-json/dp-product-data/v1/feed/tsv?feed_id=YOUR_FEED_ID`

**Feed Parameters:**
- `feed_id`: Required for configured feeds
- `preview=1`: Bypass cache for testing
- `debug=1`: Add validation comments and debug information

#### 3) Multi-Feed Management

**Creating Feeds:**
1. Go to Products > Data Feeds in WordPress admin
2. Click "Add New Feed"
3. Configure:
   - **Name**: Descriptive name for your feed
   - **Format**: Choose XML, CSV, or TSV
   - **Filters**: Select categories and tags, and choose whether to include in-stock products only
   - **Fields**: Choose which fields to include

**Feed Actions:**
- **Edit**: Modify feed configuration
- **Regenerate Cache**: Force refresh of cached feed
- **Validate**: Check feed for compliance issues
- **Preview + Debug**: View feed with debug information
- **Delete**: Remove feed permanently

#### 4) Advanced Features

**Structured Titles:**
- Automatically generated from product name + variant details
- Includes gender, color, size, and material when available
- Deduplication prevents repetition of information already in the title
- Customizable via WordPress filters

**Caching System:**
- Feeds are cached for 1 hour by default
- Cached Google and Bing feeds expire after one hour
- Manual cache regeneration available per feed or globally

**Logging & Diagnostics:**
- Comprehensive logging system for troubleshooting
- View logs in Products > Data Feeds > Diagnostics & Logs
- Download log files for external analysis
- Configurable log levels (Debug, Info, Warning, Error)

== Developer Notes ==

Hooks
- dp_product_data_structured_title_parts: filter parts before join
- dp_product_data_structured_title: override final structured title string

Validation
- Debug adds WARN comments for common Google requirements (title/link/image/price/identifiers; apparel hints)

Field Sources (priority)
- Custom variation meta from this plugin, else variation attributes (taxonomy term names)
- No parent fallback for shoe sizes; size_system only when explicitly set

== Field Mapping Examples ==

Google attributes and their sources by default:

- color → `_dp_color` (variation) → else variation attribute (pa_color/pa_colour/color/colour)
- material → `_dp_material` (variation → parent fallback)
- gender → `_dp_sex` (variation → parent fallback)
- age_group → `_dp_age_group` (variation → parent fallback)
- size → shoe size meta on the variation (`_dp_shoe_size_uk`, `_dp_shoe_size_us_men`, `_dp_shoe_size_us_women`, `_dp_shoe_size_eur`); if empty, exact variation size attribute value (for apparel)
- size_system → built only when shoe size meta set (UK/US/EU); not inferred from attributes
- brand → `_brand` / `_wc_gpf_brand` / product_brand/pa_brand/brand taxonomies (variation, then parent)
- gtin → `_gtin` / `_wc_gpf_gtin` (variation, then parent)
- mpn → `_mpn` / `_wc_gpf_mpn` (variation, then parent)
- google_product_category → `_google_product_category` / `_wc_gpf_google_product_category` (if set)
- additional_image_link → variation gallery, else parent gallery

Per‑feed include/exclude
- Products → Feeds → Add/Edit → Fields: check the attributes you want included for that feed.

Structured titles
- Built as: `<product name>, [Gender], [Color], [Size (UK,US,EU)], [Material]` with de‑duplication if already present in the base title.
- Filters to customize:
  - `dp_product_data_structured_title_parts` (array of parts before join)
  - `dp_product_data_structured_title` (final string)

Example: add “Fit” attribute to structured title if present (minimal plugin snippet):

```
add_filter('dp_product_data_structured_title_parts', function($parts, $product, $data){
    if ($product->is_type('variation')) {
        $attrs = $product->get_attributes();
        if (!empty($attrs['pa_fit'])) {
            $fit = is_string($attrs['pa_fit']) ? $attrs['pa_fit'] : '';
            if ($fit && stripos($data['title'], $fit) === false) {
                $parts[] = $fit;
            }
        }
    }
    return $parts;
}, 10, 3);
```

== Screenshots ==

== Frequently Asked Questions ==

= Do I need WooCommerce? =

Yes, this plugin requires WooCommerce to be installed and activated.

= Can I use this with existing products? =

Yes, you can add the custom fields to existing products. The fields will be empty by default and you can fill them in as needed.

= Does this work with product variations? =

Yes, the plugin supports both simple products and product variations. You can set default values on the parent variable product and override them on individual variations.

= Can I export my product data? =

Yes, the plugin integrates with WooCommerce's CSV import/export functionality. All custom fields are included in exports and can be imported.

= Is this compatible with other plugins? =

The plugin is designed to be compatible with most WooCommerce extensions. It uses standard WordPress and WooCommerce hooks and follows best practices.

= Can I customize the fields? =

The plugin provides hooks and filters for developers to extend functionality. Field definitions are centralized and can be modified programmatically.

= How do I troubleshoot feed issues? =

1. **Check Logs**: Go to Products > Data Feeds > Diagnostics & Logs to view recent log entries
2. **Use Debug Mode**: Add `&debug=1` to your feed URL to see validation warnings
3. **Validate Feed**: Use the Validate button in the feed management interface
4. **Check Permissions**: Ensure the log directory is writable
5. **Test with Preview**: Use `&preview=1` to bypass cache and see real-time data

= Why aren't my shoe sizes showing in the feed? =

Shoe sizes are only available on product variations, not parent products. Make sure you're setting shoe sizes on individual variations, not the parent variable product.

= How do I add custom attributes to structured titles? =

Use the Structured Title Settings in Products > Data Feeds to whitelist product attributes that should be automatically included in structured titles.

= Can I use this with other feed plugins? =

Yes, but you may need to disable conflicting plugins to avoid duplicate feed URLs or field conflicts. This plugin generates its own feed endpoints.

= How do I migrate from another plugin? =

1. Export your existing product data
2. Install and activate DP Product Data
3. Use WooCommerce's CSV import to map your existing fields to the new field structure
4. Test your feeds before going live

== Screenshots ==

1. Product edit page showing custom fields
2. Variation fields in admin
3. Frontend product page with Additional Information tab
4. Feed management interface (Products → Feeds)
5. Google Merchant feed output
6. Feed validation summary in admin

== Changelog ==

= 1.0.0 =
* Initial release
* Custom product fields for apparel and shoes
* Google Merchant Center compliance
* Multi-format feed generation
* Admin interface integration
* Frontend display
* Import/export support
* REST API integration
* Comprehensive logging system

== Upgrade Notice ==

= 1.0.0 =
Initial release of DP Product Data plugin.

== Support ==

For support, please visit [Duelling Pixels](https://duellingpixels.com/) or create an issue in the plugin repository.

== Privacy Policy ==

This plugin does not collect, store, or transmit any personal data. All product data remains on your WordPress installation.
