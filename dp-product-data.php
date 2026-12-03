<?php
/**
 * Plugin Name: DP Product Data
 * Plugin URI: https://duellingpixels.com/
 * Description: Adds custom product fields for Google Merchant feeds and other e-commerce platforms. Supports apparel, shoes, and general product data with multi-format feed generation.
 * Version: 1.0.4
 * Author: Duelling Pixels
 * Author URI: https://duellingpixels.com/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: dp-product-data
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DP_PRODUCT_DATA_VERSION', '1.0.4');
define('DP_PRODUCT_DATA_PLUGIN_FILE', __FILE__);
define('DP_PRODUCT_DATA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DP_PRODUCT_DATA_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DP_PRODUCT_DATA_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class DP_Product_Data {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'init'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Load field schema first as other classes depend on it
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-field-schema.php';
        
        // Load core classes
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-shoe-size-data.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-logger.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-admin-fields.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-frontend-display.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-import-export.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-rest-api.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-admin-feeds.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-cache.php';
        // Lightweight feed system (phase 1)
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-product-query.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-google.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-bing.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-csv.php';
        require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-router.php';
        
        // Load feed classes (commented out for now - will be implemented in future)
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-config.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-abstract.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-google.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-bing.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-csv.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-renderer-tsv.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-product-filter.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-field-mapper.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-generator.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-feed-manager.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-admin-settings.php';
        // require_once DP_PRODUCT_DATA_PLUGIN_DIR . 'includes/class-rewrite-rules.php';
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }

        // Check if WooCommerce functions are available
        if (!function_exists('wc_get_product')) {
            add_action('admin_notices', array($this, 'woocommerce_functions_missing_notice'));
            return;
        }

        // Load text domain
        load_plugin_textdomain('dp-product-data', false, dirname(DP_PRODUCT_DATA_PLUGIN_BASENAME) . '/languages');

        // Initialize classes
        DP_Product_Data_Field_Schema::init();
        DP_Product_Data_Shoe_Size_Data::init();
        DP_Product_Data_Logger::init();
        DP_Product_Data_Admin_Fields::init();
        DP_Product_Data_Frontend_Display::init();
        DP_Product_Data_Import_Export::init();
        DP_Product_Data_REST_API::init();
        DP_Product_Data_Admin_Feeds::init();
        DP_Product_Data_Feed_Cache::init();
        // Enable lightweight feed endpoints
        DP_Product_Data_Feed_Router::init();
        
        // Initialize feed system (commented out for now - will be implemented in future)
        // DP_Product_Data_Feed_Config::init();
        // DP_Product_Data_Feed_Generator::init();
        // DP_Product_Data_Feed_Manager::init();
        // DP_Product_Data_Admin_Settings::init();
        // DP_Product_Data_Rewrite_Rules::init();

        // Initialize structured title whitelist filter
        add_filter('dp_product_data_structured_title_parts', array($this, 'add_whitelisted_attributes_to_structured_title'), 10, 3);
        // Frontend styles are not needed per latest request
        // add_action('wp_enqueue_scripts', array($this, 'frontend_scripts'));
    }

    /**
     * Add whitelisted attributes to structured title parts
     */
    public function add_whitelisted_attributes_to_structured_title($parts, $product, $data) {
        $settings = get_option('dp_product_data_structured_title_settings', array());
        $whitelist_attrs = isset($settings['whitelist_attributes']) ? (array)$settings['whitelist_attributes'] : array();

        if (empty($whitelist_attrs) || !$product->is_type('variation')) {
            return $parts;
        }

        $base = $product->get_name();
        $contains = function($needle) use ($base) {
            $n = trim((string)$needle);
            if ($n === '') return true;
            return (stripos($base, $n) !== false);
        };

        // Get variation attributes (keys may be like 'attribute_pa_size' or 'pa_size')
        $variation_attributes = $product->get_attributes();

        foreach ($whitelist_attrs as $attr_name) {
            // Try both raw taxonomy key and 'attribute_' prefixed key
            $raw_key = $attr_name;
            $prefixed_key = 'attribute_' . $attr_name;
            $has_key = isset($variation_attributes[$raw_key]) || isset($variation_attributes[$prefixed_key]);
            if (!$has_key) {
                continue;
            }

            $attr_value = isset($variation_attributes[$raw_key]) ? $variation_attributes[$raw_key] : $variation_attributes[$prefixed_key];

            // Map slug to human-readable term name if this is a taxonomy attribute
            if (taxonomy_exists($attr_name)) {
                $term = get_term_by('slug', (string)$attr_value, $attr_name);
                if ($term && !is_wp_error($term) && isset($term->name)) {
                    $attr_value = (string)$term->name;
                }
            }

            $attr_value = is_scalar($attr_value) ? (string)$attr_value : '';
            if ($attr_value !== '' && !$contains($attr_value)) {
                $parts[] = $attr_value;
            }
        }

        return $parts;
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function admin_scripts($hook) {
        // Only load on product editor screens
        if (!in_array($hook, array('post.php', 'post-new.php'))) {
            return;
        }

        $js_path  = DP_PRODUCT_DATA_PLUGIN_DIR . 'assets/admin.js';
        $css_path = DP_PRODUCT_DATA_PLUGIN_DIR . 'assets/admin.css';
        $js_ver   = file_exists($js_path) ? filemtime($js_path) : DP_PRODUCT_DATA_VERSION;
        $css_ver  = file_exists($css_path) ? filemtime($css_path) : DP_PRODUCT_DATA_VERSION;

        wp_enqueue_script(
            'dp-product-data-admin',
            DP_PRODUCT_DATA_PLUGIN_URL . 'assets/admin.js',
            array('jquery'),
            $js_ver,
            true
        );

        wp_enqueue_style(
            'dp-product-data-admin',
            DP_PRODUCT_DATA_PLUGIN_URL . 'assets/admin.css',
            array(),
            $css_ver
        );

        // Localize script for translations
        wp_localize_script('dp-product-data-admin', 'dpProductData', array(
            'selectShoeSizeSystem' => __('Select shoe size system', 'dp-product-data'),
            'selectSize' => __('Select size', 'dp-product-data'),
            'selectAgeGroup' => __('Select age group', 'dp-product-data'),
            'selectSex' => __('Select sex', 'dp-product-data'),
            'selectNeckline' => __('Select neckline', 'dp-product-data'),
            'selectSleeveStyle' => __('Select sleeve style', 'dp-product-data'),
            'selectMaterial' => __('Select material', 'dp-product-data'),
            'selectFeatures' => __('Select features', 'dp-product-data'),
            'enterColor' => __('Enter color', 'dp-product-data'),
            'nonce' => wp_create_nonce('dp_product_data_nonce'),
        ));
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function frontend_scripts() {}

    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables if needed (commented out for now - will be implemented in future)
        // $this->create_tables();
        
        // Flush rewrite rules (commented out for now - will be implemented in future)
        // DP_Product_Data_Rewrite_Rules::init();
        flush_rewrite_rules();
        
        // Log activation
        DP_Product_Data_Logger::log('Plugin activated', 'info');
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Log deactivation
        DP_Product_Data_Logger::log('Plugin deactivated', 'info');
    }

    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Feed configurations table
        $table_name = $wpdb->prefix . 'dp_product_data_feeds';
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            feed_type varchar(50) NOT NULL,
            config longtext NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('DP Product Data requires WooCommerce. Please install and activate WooCommerce.', 'dp-product-data');
        echo '</p></div>';
    }

    /**
     * WooCommerce functions missing notice
     */
    public function woocommerce_functions_missing_notice() {
        echo '<div class="notice notice-error"><p>';
        echo __('DP Product Data requires WooCommerce functions to be available. Please ensure WooCommerce is properly installed.', 'dp-product-data');
        echo '</p></div>';
    }
}

/**
 * Initialize the plugin
 */
function dp_product_data() {
    return DP_Product_Data::get_instance();
}

// Start the plugin
dp_product_data();
