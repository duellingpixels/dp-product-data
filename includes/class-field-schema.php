<?php
/**
 * Field Schema Class
 *
 * Centralized field definitions with types, sanitizers, and defaults
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Field_Schema {

    /**
     * Field definitions
     */
    private static $fields = array();

    /**
     * Initialize the schema
     */
    public static function init() {
        self::define_fields();
        add_action('init', array(__CLASS__, 'register_meta_fields'));
    }

    /**
     * Define all field schemas
     */
    private static function define_fields() {
        self::$fields = array(
            '_dp_age_group' => array(
                'type' => 'select',
                'label' => __('Age Group', 'dp-product-data'),
                'description' => __('Select the age group for this product.', 'dp-product-data'),
                'options' => array(
                    '' => __('Select Age Group', 'dp-product-data'),
                    'newborn' => __('Newborn (0–3 months old)', 'dp-product-data'),
                    'infant' => __('Infant (3–12 months old)', 'dp-product-data'),
                    'toddler' => __('Toddler (1–5 years old)', 'dp-product-data'),
                    'kids' => __('Kids (5–13 years old)', 'dp-product-data'),
                    'adult' => __('Adult (13+ years old)', 'dp-product-data'),
                ),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
            ),
            '_dp_sex' => array(
                'type' => 'select',
                'label' => __('Sex', 'dp-product-data'),
                'description' => __('Select the sex/gender for this product.', 'dp-product-data'),
                'options' => array(
                    '' => __('Select Sex', 'dp-product-data'),
                    'female' => __('Female', 'dp-product-data'),
                    'male' => __('Male', 'dp-product-data'),
                    'unisex' => __('Unisex', 'dp-product-data'),
                ),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
            ),
            '_dp_neckline' => array(
                'type' => 'select',
                'label' => __('Neckline', 'dp-product-data'),
                'description' => __('Select the neckline style.', 'dp-product-data'),
                'options' => array(
                    '' => __('Select Neckline', 'dp-product-data'),
                    'round_neck' => __('Round Neck', 'dp-product-data'),
                    'v_neck' => __('V-Neck', 'dp-product-data'),
                    'collared' => __('Collared', 'dp-product-data'),
                    'turtleneck' => __('Turtleneck', 'dp-product-data'),
                ),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
            ),
            '_dp_sleeve_style' => array(
                'type' => 'select',
                'label' => __('Sleeve Style', 'dp-product-data'),
                'description' => __('Select the sleeve style.', 'dp-product-data'),
                'options' => array(
                    '' => __('Select Sleeve Style', 'dp-product-data'),
                    'short_sleeve' => __('Short Sleeve', 'dp-product-data'),
                    'long_sleeve' => __('Long Sleeve', 'dp-product-data'),
                    'half_sleeve' => __('Half-Sleeve', 'dp-product-data'),
                ),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
            ),
            '_dp_material' => array(
                'type' => 'text',
                'label' => __('Material', 'dp-product-data'),
                'description' => __('Select the material composition.', 'dp-product-data'),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'suggested' => array('Cotton','Cotton Blend','Linen','Elastane','Jersey','Rayon','Fleece'),
            ),
            '_dp_features' => array(
                'type' => 'text',
                'label' => __('Features', 'dp-product-data'),
                'description' => __('Comma-separated features. Use suggestions below to append quickly.', 'dp-product-data'),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'suggested' => array('Graphic T-Shirts','Undershirt','Replica Shirt','With Autograph','High Visibility','Recycled Materials'),
            ),
            '_dp_color' => array(
                'type' => 'text',
                'label' => __('Color', 'dp-product-data'),
                'description' => __('Enter the primary color of the product.', 'dp-product-data'),
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'suggested' => array('Blue','Red','Black','White','Grey','Navy','Green','Yellow','Orange','Pink'),
            ),
            // Removed systems checkbox per request; always show size selects
            '_dp_shoe_size_uk' => array(
                'type' => 'select',
                'label' => __('UK Shoe Size', 'dp-product-data'),
                'description' => __('Select UK shoe size.', 'dp-product-data'),
                'options' => array(), // Will be populated dynamically
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'conditional' => '_dp_shoe_size_systems',
                'conditional_value' => 'uk',
            ),
            '_dp_shoe_size_us_men' => array(
                'type' => 'select',
                'label' => __('US Men Shoe Size', 'dp-product-data'),
                'description' => __('Select US men shoe size.', 'dp-product-data'),
                'options' => array(), // Will be populated dynamically
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'conditional' => '_dp_shoe_size_systems',
                'conditional_value' => 'us',
            ),
            '_dp_shoe_size_us_women' => array(
                'type' => 'select',
                'label' => __('US Women Shoe Size', 'dp-product-data'),
                'description' => __('Select US women shoe size.', 'dp-product-data'),
                'options' => array(), // Will be populated dynamically
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'conditional' => '_dp_shoe_size_systems',
                'conditional_value' => 'us',
            ),
            '_dp_shoe_size_eur' => array(
                'type' => 'select',
                'label' => __('EUR Shoe Size', 'dp-product-data'),
                'description' => __('Select EUR shoe size.', 'dp-product-data'),
                'options' => array(), // Will be populated dynamically
                'sanitize' => 'sanitize_text_field',
                'default' => '',
                'show_in_rest' => true,
                'conditional' => '_dp_shoe_size_systems',
                'conditional_value' => 'eur',
            ),
        );
    }

    /**
     * Get all field definitions
     */
    public static function get_fields() {
        // Allow suggestions to be filtered externally
        $fields = self::$fields;
        $fields = apply_filters('dp_product_data_suggestions', $fields);
        return $fields;
    }

    /**
     * Get a specific field definition
     */
    public static function get_field($field_key) {
        return isset(self::$fields[$field_key]) ? self::$fields[$field_key] : null;
    }

    /**
     * Get field options
     */
    public static function get_field_options($field_key) {
        $field = self::get_field($field_key);
        return $field ? $field['options'] : array();
    }

    /**
     * Get field label
     */
    public static function get_field_label($field_key) {
        $field = self::get_field($field_key);
        return $field ? $field['label'] : '';
    }

    /**
     * Get field description
     */
    public static function get_field_description($field_key) {
        $field = self::get_field($field_key);
        return $field ? $field['description'] : '';
    }

    /**
     * Get field type
     */
    public static function get_field_type($field_key) {
        $field = self::get_field($field_key);
        return $field ? $field['type'] : 'text';
    }

    /**
     * Get field default value
     */
    public static function get_field_default($field_key) {
        $field = self::get_field($field_key);
        return $field ? $field['default'] : '';
    }

    /**
     * Sanitize field value
     */
    public static function sanitize_field($field_key, $value) {
        $field = self::get_field($field_key);
        if (!$field) {
            return $value;
        }

        $sanitize_callback = $field['sanitize'];
        
        if (is_array($sanitize_callback)) {
            return call_user_func($sanitize_callback, $value);
        } else {
            return call_user_func($sanitize_callback, $value);
        }
    }

    /**
     * Sanitize array values
     */
    public static function sanitize_array($value) {
        if (!is_array($value)) {
            return array();
        }
        
        return array_map('sanitize_text_field', $value);
    }

    /**
     * Register meta fields with WordPress
     */
    public static function register_meta_fields() {
        foreach (self::$fields as $field_key => $field_config) {
            register_post_meta('product', $field_key, array(
                'type' => 'string',
                'description' => $field_config['description'],
                'single' => true,
                'show_in_rest' => $field_config['show_in_rest'],
                'default' => is_array($field_config['default']) ? wp_json_encode($field_config['default']) : $field_config['default'],
                'sanitize_callback' => function($value) use ($field_key) {
                    // Decode JSON arrays saved via REST
                    $maybe = json_decode((string) $value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($maybe)) {
                        $value = $maybe;
                    }
                    $san = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
                    return is_array($san) ? wp_json_encode($san) : $san;
                },
                'auth_callback' => function() { return current_user_can('edit_products'); }
            ));
        }
    }

    /**
     * Get fields grouped by category
     */
    public static function get_fields_by_category() {
        return array(
            'apparel' => array(
                '_dp_age_group',
                '_dp_sex',
                '_dp_neckline',
                '_dp_sleeve_style',
                '_dp_material',
                '_dp_features',
                '_dp_color',
            ),
            'shoes' => array(
                '_dp_shoe_size_systems',
                '_dp_shoe_size_uk',
                '_dp_shoe_size_us_men',
                '_dp_shoe_size_us_women',
                '_dp_shoe_size_eur',
            ),
        );
    }

    /**
     * Get fields for feed mapping
     */
    public static function get_feed_mappable_fields() {
        $mappable_fields = array();
        
        foreach (self::$fields as $field_key => $field_config) {
            // Skip conditional fields as they're handled separately
            if (isset($field_config['conditional'])) {
                continue;
            }
            
            $mappable_fields[$field_key] = array(
                'label' => $field_config['label'],
                'type' => $field_config['type'],
                'description' => $field_config['description'],
            );
        }
        
        return $mappable_fields;
    }
}
