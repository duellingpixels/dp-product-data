<?php
/**
 * Import/Export Integration Class
 *
 * Handles WooCommerce CSV import/export integration
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Import_Export {

    /**
     * Initialize the import/export integration
     */
    public static function init() {
        // Add fields to CSV export
        add_filter('woocommerce_product_export_meta_value', array(__CLASS__, 'export_meta_value'), 10, 4);
        
        // Add fields to CSV import
        add_filter('woocommerce_product_import_pre_insert_product_object', array(__CLASS__, 'import_pre_insert_product'), 10, 2);
        
        // Add custom columns to export
        add_filter('woocommerce_product_export_column_names', array(__CLASS__, 'add_export_columns'));
        
        // Add custom data to export
        add_filter('woocommerce_product_export_row_data', array(__CLASS__, 'add_export_data'), 10, 2);
        
        // Handle import mapping
        add_filter('woocommerce_csv_product_import_mapping_options', array(__CLASS__, 'add_import_mapping_options'));
        
        // Process imported data
        add_action('woocommerce_product_import_inserted_product_object', array(__CLASS__, 'process_imported_product'), 10, 2);
    }

    /**
     * Export meta value
     */
    public static function export_meta_value($value, $meta, $product, $row) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        if (!isset($field_schema[$meta->meta_key])) {
            return $value;
        }
        
        $field_config = $field_schema[$meta->meta_key];
        
        // Format the value based on field type
        switch ($field_config['type']) {
            case 'multiselect':
            case 'checkboxes':
                if (is_array($meta->meta_value)) {
                    return implode('|', $meta->meta_value);
                }
                return $meta->meta_value;
                
            case 'select':
                if (isset($field_config['options'][$meta->meta_value])) {
                    return $field_config['options'][$meta->meta_value];
                }
                return $meta->meta_value;
                
            default:
                return $meta->meta_value;
        }
    }

    /**
     * Add export columns
     */
    public static function add_export_columns($columns) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $columns[$field_key] = $field_config['label'];
        }
        
        return $columns;
    }

    /**
     * Add export data
     */
    public static function add_export_data($row_data, $product) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $value = get_post_meta($product->get_id(), $field_key, true);
            
            if (empty($value)) {
                $row_data[$field_key] = '';
                continue;
            }
            
            // Format the value based on field type
            switch ($field_config['type']) {
                case 'multiselect':
                case 'checkboxes':
                    if (is_array($value)) {
                        $row_data[$field_key] = implode('|', $value);
                    } else {
                        $row_data[$field_key] = $value;
                    }
                    break;
                    
                case 'select':
                    if (isset($field_config['options'][$value])) {
                        $row_data[$field_key] = $field_config['options'][$value];
                    } else {
                        $row_data[$field_key] = $value;
                    }
                    break;
                    
                default:
                    $row_data[$field_key] = $value;
                    break;
            }
        }
        
        return $row_data;
    }

    /**
     * Add import mapping options
     */
    public static function add_import_mapping_options($options) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $options[$field_key] = $field_config['label'];
        }
        
        return $options;
    }

    /**
     * Import pre-insert product
     */
    public static function import_pre_insert_product($product, $data) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (!isset($data[$field_key]) || empty($data[$field_key])) {
                continue;
            }
            
            $value = $data[$field_key];
            
            // Process the value based on field type
            switch ($field_config['type']) {
                case 'multiselect':
                case 'checkboxes':
                    if (strpos($value, '|') !== false) {
                        $value = explode('|', $value);
                    } else {
                        $value = array($value);
                    }
                    break;
                    
                case 'select':
                    // Find the key by value
                    $key = array_search($value, $field_config['options']);
                    if ($key !== false) {
                        $value = $key;
                    }
                    break;
            }
            
            // Sanitize the value
            $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
            
            // Store the value
            $product->add_meta_data($field_key, $sanitized_value, true);
        }

        return $product;
    }

    /**
     * Process imported product
     */
    public static function process_imported_product($product, $data) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (!isset($data[$field_key]) || empty($data[$field_key])) {
                continue;
            }
            
            $value = $data[$field_key];
            
            // Process the value based on field type
            switch ($field_config['type']) {
                case 'multiselect':
                case 'checkboxes':
                    if (strpos($value, '|') !== false) {
                        $value = explode('|', $value);
                    } else {
                        $value = array($value);
                    }
                    break;
                    
                case 'select':
                    // Find the key by value
                    $key = array_search($value, $field_config['options']);
                    if ($key !== false) {
                        $value = $key;
                    }
                    break;
            }
            
            // Sanitize the value
            $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
            
            // Update the meta
            update_post_meta($product->get_id(), $field_key, $sanitized_value);
            
            // Log the import
            DP_Product_Data_Logger::log_product_meta_save($product->get_id(), $field_key, '', $sanitized_value);
        }
    }

    /**
     * Get export template data
     */
    public static function get_export_template_data() {
        $template_data = array();
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $template_data[$field_key] = array(
                'label' => $field_config['label'],
                'description' => $field_config['description'],
                'type' => $field_config['type'],
                'options' => $field_config['type'] === 'select' || $field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes' ? $field_config['options'] : null,
                'example' => self::get_field_example($field_key, $field_config),
            );
        }
        
        return $template_data;
    }

    /**
     * Get field example value
     */
    private static function get_field_example($field_key, $field_config) {
        switch ($field_config['type']) {
            case 'select':
                $options = array_values($field_config['options']);
                return !empty($options) ? $options[1] : ''; // Skip empty option
                
            case 'multiselect':
            case 'checkboxes':
                $options = array_values($field_config['options']);
                return !empty($options) ? implode('|', array_slice($options, 0, 2)) : '';
                
            case 'text':
                return 'blue';
                
            default:
                return '';
        }
    }

    /**
     * Validate import data
     */
    public static function validate_import_data($data) {
        $errors = array();
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (!isset($data[$field_key]) || empty($data[$field_key])) {
                continue;
            }
            
            $value = $data[$field_key];
            
            // Validate based on field type
            switch ($field_config['type']) {
                case 'select':
                    if (!isset($field_config['options'][$value]) && !in_array($value, $field_config['options'])) {
                        $errors[] = sprintf(
                            __('Invalid value "%s" for field "%s". Valid options: %s', 'dp-product-data'),
                            $value,
                            $field_config['label'],
                            implode(', ', array_values($field_config['options']))
                        );
                    }
                    break;
                    
                case 'multiselect':
                case 'checkboxes':
                    $values = strpos($value, '|') !== false ? explode('|', $value) : array($value);
                    foreach ($values as $val) {
                        if (!isset($field_config['options'][$val]) && !in_array($val, $field_config['options'])) {
                            $errors[] = sprintf(
                                __('Invalid value "%s" for field "%s". Valid options: %s', 'dp-product-data'),
                                $val,
                                $field_config['label'],
                                implode(', ', array_values($field_config['options']))
                            );
                        }
                    }
                    break;
            }
        }
        
        return $errors;
    }

    /**
     * Get import help text
     */
    public static function get_import_help_text() {
        $help_text = '<h3>' . __('DP Product Data Fields', 'dp-product-data') . '</h3>';
        $help_text .= '<p>' . __('The following fields are available for import/export:', 'dp-product-data') . '</p>';
        
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        $help_text .= '<ul>';
        foreach ($field_schema as $field_key => $field_config) {
            $help_text .= '<li><strong>' . esc_html($field_config['label']) . '</strong> (' . esc_html($field_key) . ')';
            
            if ($field_config['type'] === 'multiselect' || $field_config['type'] === 'checkboxes') {
                $help_text .= ' - ' . __('Multiple values separated by |', 'dp-product-data');
            }
            
            if (isset($field_config['options']) && !empty($field_config['options'])) {
                $options = array_values($field_config['options']);
                $help_text .= ' - ' . __('Options: ', 'dp-product-data') . implode(', ', $options);
            }
            
            $help_text .= '</li>';
        }
        $help_text .= '</ul>';
        
        return $help_text;
    }
}
