<?php
/**
 * REST API Integration Class
 *
 * Handles WooCommerce REST API integration for custom fields
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_REST_API {

    /**
     * Initialize the REST API integration
     */
    public static function init() {
        // Register meta fields for REST API
        add_action('rest_api_init', array(__CLASS__, 'register_rest_fields'));
        
        // Add fields to product schema
        add_filter('woocommerce_rest_product_schema', array(__CLASS__, 'add_product_schema'));
        
        // Add fields to variation schema
        add_filter('woocommerce_rest_product_variation_schema', array(__CLASS__, 'add_variation_schema'));
        
        // Handle field updates via REST API
        add_action('woocommerce_rest_insert_product_object', array(__CLASS__, 'handle_product_update'), 10, 3);
        add_action('woocommerce_rest_insert_product_variation_object', array(__CLASS__, 'handle_variation_update'), 10, 3);
    }

    /**
     * Register REST fields
     */
    public static function register_rest_fields() {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            // Register for products
            register_rest_field('product', $field_key, array(
                'get_callback' => array(__CLASS__, 'get_field_value'),
                'update_callback' => array(__CLASS__, 'update_field_value'),
                'schema' => array(
                    'description' => $field_config['description'],
                    'type' => $field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes' ? 'array' : 'string',
                    'context' => array('view', 'edit'),
                ),
            ));
            
            // Register for product variations
            register_rest_field('product_variation', $field_key, array(
                'get_callback' => array(__CLASS__, 'get_field_value'),
                'update_callback' => array(__CLASS__, 'update_field_value'),
                'schema' => array(
                    'description' => $field_config['description'],
                    'type' => $field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes' ? 'array' : 'string',
                    'context' => array('view', 'edit'),
                ),
            ));
        }
    }

    /**
     * Get field value for REST API
     */
    public static function get_field_value($object, $field_name, $request) {
        $value = get_post_meta($object['id'], $field_name, true);
        
        if (empty($value)) {
            $field_config = DP_Product_Data_Field_Schema::get_field($field_name);
            return $field_config ? $field_config['default'] : '';
        }
        
        return $value;
    }

    /**
     * Update field value via REST API
     */
    public static function update_field_value($value, $object, $field_name) {
        if (!current_user_can('edit_products')) {
            return new WP_Error('rest_cannot_edit', __('Sorry, you are not allowed to edit products.', 'dp-product-data'), array('status' => 403));
        }
        
        $field_config = DP_Product_Data_Field_Schema::get_field($field_name);
        if (!$field_config) {
            return new WP_Error('rest_invalid_field', __('Invalid field name.', 'dp-product-data'), array('status' => 400));
        }
        
        // Sanitize the value
        $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_name, $value);
        
        // Get old value for logging
        $old_value = get_post_meta($object->get_id(), $field_name, true);
        
        // Update the meta
        update_post_meta($object->get_id(), $field_name, $sanitized_value);
        
        // Log the change
        DP_Product_Data_Logger::log_product_meta_save($object->get_id(), $field_name, $old_value, $sanitized_value);
        
        // Trigger action for other plugins
        do_action('dp_product_data_save_meta', $object->get_id(), $field_name, $sanitized_value, $old_value);
        
        return true;
    }

    /**
     * Add fields to product schema
     */
    public static function add_product_schema($schema) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $schema['properties'][$field_key] = array(
                'description' => $field_config['description'],
                'type' => $field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes' ? 'array' : 'string',
                'context' => array('view', 'edit'),
                'readonly' => false,
            );
            
            // Add enum for select fields
            if ($field_config['type'] === 'select' && isset($field_config['options'])) {
                $schema['properties'][$field_key]['enum'] = array_keys($field_config['options']);
            }
        }
        
        return $schema;
    }

    /**
     * Add fields to variation schema
     */
    public static function add_variation_schema($schema) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $schema['properties'][$field_key] = array(
                'description' => $field_config['description'],
                'type' => $field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes' ? 'array' : 'string',
                'context' => array('view', 'edit'),
                'readonly' => false,
            );
            
            // Add enum for select fields
            if ($field_config['type'] === 'select' && isset($field_config['options'])) {
                $schema['properties'][$field_key]['enum'] = array_keys($field_config['options']);
            }
        }
        
        return $schema;
    }

    /**
     * Handle product update via REST API
     */
    public static function handle_product_update($product, $request, $creating) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (isset($request[$field_key])) {
                $value = $request[$field_key];
                $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
                
                update_post_meta($product->get_id(), $field_key, $sanitized_value);
                
                DP_Product_Data_Logger::log_product_meta_save($product->get_id(), $field_key, '', $sanitized_value);
            }
        }
    }

    /**
     * Handle variation update via REST API
     */
    public static function handle_variation_update($variation, $request, $creating) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (isset($request[$field_key])) {
                $value = $request[$field_key];
                $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
                
                update_post_meta($variation->get_id(), $field_key, $sanitized_value);
                
                DP_Product_Data_Logger::log_product_meta_save($variation->get_id(), $field_key, '', $sanitized_value);
            }
        }
    }

    /**
     * Get field options for REST API
     */
    public static function get_field_options($field_key) {
        $field_config = DP_Product_Data_Field_Schema::get_field($field_key);
        
        if (!$field_config || !isset($field_config['options'])) {
            return array();
        }
        
        return $field_config['options'];
    }

    /**
     * Get all field schemas for REST API
     */
    public static function get_field_schemas() {
        $schemas = array();
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $schemas[$field_key] = array(
                'label' => $field_config['label'],
                'description' => $field_config['description'],
                'type' => $field_config['type'],
                'options' => isset($field_config['options']) ? $field_config['options'] : null,
                'default' => $field_config['default'],
                'required' => false,
            );
        }
        
        return $schemas;
    }

    /**
     * Validate field value for REST API
     */
    public static function validate_field_value($field_key, $value) {
        $field_config = DP_Product_Data_Field_Schema::get_field($field_key);
        
        if (!$field_config) {
            return new WP_Error('invalid_field', __('Invalid field name.', 'dp-product-data'), array('status' => 400));
        }
        
        // Validate based on field type
        switch ($field_config['type']) {
            case 'select':
                if (!empty($value) && !isset($field_config['options'][$value])) {
                    return new WP_Error('invalid_value', sprintf(__('Invalid value for field %s.', 'dp-product-data'), $field_config['label']), array('status' => 400));
                }
                break;
                
            case 'multiselect':
            case 'checkboxes':
                if (is_array($value)) {
                    foreach ($value as $val) {
                        if (!isset($field_config['options'][$val])) {
                            return new WP_Error('invalid_value', sprintf(__('Invalid value "%s" for field %s.', 'dp-product-data'), $val, $field_config['label']), array('status' => 400));
                        }
                    }
                }
                break;
        }
        
        return true;
    }

    /**
     * Get Google Merchant fields for REST API
     */
    public static function get_google_merchant_fields($product_id) {
        return DP_Product_Data_Frontend_Display::get_google_merchant_fields($product_id);
    }

    /**
     * Add custom endpoint for field schemas
     */
    public static function register_custom_endpoints() {
        register_rest_route('dp-product-data/v1', '/field-schemas', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_field_schemas_endpoint'),
            'permission_callback' => array(__CLASS__, 'check_permissions'),
        ));
        
        register_rest_route('dp-product-data/v1', '/shoe-sizes/(?P<system>[a-zA-Z_]+)', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_shoe_sizes_endpoint'),
            'permission_callback' => array(__CLASS__, 'check_permissions'),
        ));
    }

    /**
     * Get field schemas endpoint
     */
    public static function get_field_schemas_endpoint($request) {
        return rest_ensure_response(self::get_field_schemas());
    }

    /**
     * Get shoe sizes endpoint
     */
    public static function get_shoe_sizes_endpoint($request) {
        $system = $request['system'];
        $sizes = DP_Product_Data_Shoe_Size_Data::get_size_options($system);
        
        return rest_ensure_response($sizes);
    }

    /**
     * Check permissions for custom endpoints
     */
    public static function check_permissions($request) {
        return current_user_can('edit_products');
    }
}
