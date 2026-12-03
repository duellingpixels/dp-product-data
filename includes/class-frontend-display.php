<?php
/**
 * Frontend Display Class
 *
 * Handles display of custom product fields on frontend
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Frontend_Display {

    /**
     * Initialize the frontend display
     */
    public static function init() {
        // Add fields to Additional Information tab
        add_filter('woocommerce_product_tabs', array(__CLASS__, 'add_additional_information_fields'));
        // Also inject into the default attributes renderer to work with custom themes/templates
        add_filter('woocommerce_display_product_attributes', array(__CLASS__, 'filter_product_attributes'), 10, 2);
        
        // Add fields to variation data for JavaScript
        add_filter('woocommerce_available_variation', array(__CLASS__, 'add_variation_data'), 10, 3);
        
        // Add fields to cart item data
        add_filter('woocommerce_get_item_data', array(__CLASS__, 'add_cart_item_data'), 10, 2);
        
        // Add fields to order item meta
        add_action('woocommerce_checkout_create_order_line_item', array(__CLASS__, 'add_order_item_meta'), 10, 4);
        
        // Display order item meta in admin
        add_action('woocommerce_after_order_itemmeta', array(__CLASS__, 'display_order_item_meta'), 10, 3);
    }

    /**
     * Append our custom fields into the attributes array used by wc_display_product_attributes
     */
    public static function filter_product_attributes($product_attributes, $product) {
        if (! $product instanceof WC_Product) {
            return $product_attributes;
        }

        $custom_fields = self::get_product_fields($product);
        if (empty($custom_fields)) {
            return $product_attributes;
        }

        foreach ($custom_fields as $field_key => $field_data) {
            if (empty($field_data['value'])) {
                continue;
            }
            $product_attributes[$field_key] = array(
                'label' => $field_data['label'],
                'value' => $field_data['value'],
            );
        }

        return $product_attributes;
    }

    /**
     * Add fields to Additional Information tab
     */
    public static function add_additional_information_fields($tabs) {
        global $product;
        
        if (!$product) {
            return $tabs;
        }
        
        // Get product data fields
        $product_fields = self::get_product_fields($product);
        
        if (empty($product_fields)) {
            return $tabs;
        }
        
        // Add to Additional Information tab if it exists
        if (isset($tabs['additional_information'])) {
            $tabs['additional_information']['callback'] = array(__CLASS__, 'additional_information_tab_content');
        } else {
            // Create new tab if Additional Information doesn't exist
            $tabs['product_data'] = array(
                'title' => __('Product Data', 'dp-product-data'),
                'priority' => 25,
                'callback' => array(__CLASS__, 'product_data_tab_content'),
            );
        }
        
        return $tabs;
    }

    /**
     * Additional Information tab content
     */
    public static function additional_information_tab_content() {
        global $product;
        
        // Start with WooCommerce attributes (normalize to label/value pairs)
        $all_fields = array();
        $attributes = $product->get_attributes();
        if (!empty($attributes)) {
            foreach ($attributes as $attr_key => $attr) {
                $label = wc_attribute_label(is_string($attr_key) ? $attr_key : $attr->get_name());
                $value = wc_implode_text_attributes(wc_get_product_terms($product->get_id(), is_string($attr_key) ? $attr_key : $attr->get_name(), array('fields' => 'names')));
                if (!empty($value)) {
                    $all_fields[$attr_key] = array('label' => $label, 'value' => $value);
                }
            }
        }

        // Merge our custom fields (only non-empty values)
        $custom_fields = self::get_product_fields($product);
        $all_fields = array_merge($all_fields, $custom_fields);
        
        if (empty($all_fields)) {
            return;
        }
        
        echo '<table class="woocommerce-product-attributes shop_attributes">';
        
        foreach ($all_fields as $field_key => $field_data) {
            if (!isset($field_data['value']) || '' === trim(wp_strip_all_tags((string) $field_data['value']))) {
                continue;
            }
            
            echo '<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--' . esc_attr($field_key) . '">';
            echo '<th class="woocommerce-product-attributes-item__label">' . esc_html($field_data['label']) . '</th>';
            echo '<td class="woocommerce-product-attributes-item__value">' . wp_kses_post($field_data['value']) . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
    }

    /**
     * Product Data tab content
     */
    public static function product_data_tab_content() {
        global $product;
        
        $custom_fields = self::get_product_fields($product);
        
        if (empty($custom_fields)) {
            echo '<p>' . __('No additional product data available.', 'dp-product-data') . '</p>';
            return;
        }
        
        echo '<table class="woocommerce-product-attributes shop_attributes">';
        
        foreach ($custom_fields as $field_key => $field_data) {
            if (empty($field_data['value'])) {
                continue;
            }
            
            echo '<tr class="woocommerce-product-attributes-item woocommerce-product-attributes-item--' . esc_attr($field_key) . '">';
            echo '<th class="woocommerce-product-attributes-item__label">' . esc_html($field_data['label']) . '</th>';
            echo '<td class="woocommerce-product-attributes-item__value">' . wp_kses_post($field_data['value']) . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
    }

    /**
     * Get product fields for display
     */
    private static function get_product_fields($product) {
        $fields = array();
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $value = self::get_meta_with_fallback($product, $field_key);
            // Decode JSON arrays stored by REST registration
            if (is_string($value) && (strpos($value, '[') === 0 || strpos($value, '{') === 0)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $value = $decoded;
                }
            }
            
            if (empty($value)) {
                continue;
            }
            
            $fields[$field_key] = array(
                'label' => $field_config['label'],
                'value' => self::format_field_value($field_key, $value, $field_config),
            );
        }
        
        return $fields;
    }

    /**
     * Read a meta value with per-field fallback: variation -> parent -> empty
     */
    private static function get_meta_with_fallback($product, $meta_key) {
        $val = get_post_meta($product->get_id(), $meta_key, true);
        $is_empty = ($val === '' || $val === null || (is_array($val) && empty($val)));
        if ($is_empty && $product->is_type('variation')) {
            $parent_id = $product->get_parent_id();
            // Do not fallback for shoe size fields (must be defined at variation level only)
            if ($parent_id && strpos($meta_key, '_dp_shoe_size_') !== 0) {
                $val = get_post_meta($parent_id, $meta_key, true);
            }
        }
        // If still empty, return empty to ensure no output
        if ($val === '' || $val === null || (is_array($val) && empty($val))) {
            return '';
        }
        return $val;
    }

    /**
     * Format field value for display
     */
    private static function format_field_value($field_key, $value, $field_config) {
        switch ($field_config['type']) {
            case 'multiselect':
                if (is_array($value)) {
                    $formatted_values = array();
                    foreach ($value as $val) {
                        if (isset($field_config['options'][$val])) {
                            $formatted_values[] = $field_config['options'][$val];
                        }
                    }
                    return implode(', ', $formatted_values);
                }
                return $value;
                
            case 'checkboxes':
                if (is_array($value)) {
                    $formatted_values = array();
                    foreach ($value as $val) {
                        if (isset($field_config['options'][$val])) {
                            $formatted_values[] = $field_config['options'][$val];
                        }
                    }
                    return implode(', ', $formatted_values);
                }
                return $value;
                
            case 'select':
                if (isset($field_config['options'][$value])) {
                    return $field_config['options'][$value];
                }
                return $value;
                
            case 'text':
            default:
                return esc_html($value);
        }
    }

    /**
     * Add variation data for JavaScript
     */
    public static function add_variation_data($variation_data, $product, $variation) {
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $value = get_post_meta($variation->get_id(), $field_key, true);
            
            if (!empty($value)) {
                $variation_data[$field_key] = $value;
            }
        }
        
        return $variation_data;
    }

    /**
     * Add cart item data
     */
    public static function add_cart_item_data($item_data, $cart_item) {
        if (!isset($cart_item['variation']) || empty($cart_item['variation'])) {
            return $item_data;
        }
        
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (isset($cart_item['variation'][$field_key]) && !empty($cart_item['variation'][$field_key])) {
                $value = $cart_item['variation'][$field_key];
                if (is_string($value)) {
                    $maybe = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $value = $maybe;
                    }
                }
                $formatted_value = self::format_field_value($field_key, $value, $field_config);
                
                $item_data[] = array(
                    'key' => $field_config['label'],
                    'value' => $formatted_value,
                );
            }
        }
        
        return $item_data;
    }

    /**
     * Add order item meta
     */
    public static function add_order_item_meta($item, $cart_item_key, $values, $order) {
        if (!isset($values['variation']) || empty($values['variation'])) {
            return;
        }
        
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            if (isset($values['variation'][$field_key]) && !empty($values['variation'][$field_key])) {
                $value = $values['variation'][$field_key];
                $formatted_value = self::format_field_value($field_key, $value, $field_config);
                
                $item->add_meta_data($field_config['label'], $formatted_value, true);
            }
        }
    }

    /**
     * Display order item meta in admin
     */
    public static function display_order_item_meta($item_id, $item, $product) {
        if (!$product || $product->get_type() !== 'variation') {
            return;
        }
        
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        $has_fields = false;
        
        foreach ($field_schema as $field_key => $field_config) {
            $value = get_post_meta($product->get_id(), $field_key, true);
            
            if (!empty($value)) {
                if (!$has_fields) {
                    echo '<div class="dp-order-item-meta">';
                    echo '<h4>' . __('Product Data', 'dp-product-data') . '</h4>';
                    $has_fields = true;
                }
                
                $formatted_value = self::format_field_value($field_key, $value, $field_config);
                echo '<p><strong>' . esc_html($field_config['label']) . ':</strong> ' . wp_kses_post($formatted_value) . '</p>';
            }
        }
        
        if ($has_fields) {
            echo '</div>';
        }
    }

    /**
     * Get field value for a product
     */
    public static function get_field_value($product_id, $field_key) {
        return get_post_meta($product_id, $field_key, true);
    }

    /**
     * Get all field values for a product
     */
    public static function get_all_field_values($product_id) {
        $fields = array();
        $field_schema = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($field_schema as $field_key => $field_config) {
            $value = get_post_meta($product_id, $field_key, true);
            
            if (!empty($value)) {
                $fields[$field_key] = array(
                    'value' => $value,
                    'formatted' => self::format_field_value($field_key, $value, $field_config),
                    'label' => $field_config['label'],
                    'type' => $field_config['type'],
                );
            }
        }
        
        return $fields;
    }

    /**
     * Get Google Merchant compliant field values
     */
    public static function get_google_merchant_fields($product_id) {
        $fields = array();
        
        // Age Group
        $age_group = get_post_meta($product_id, '_dp_age_group', true);
        if (!empty($age_group)) {
            $fields['age_group'] = $age_group;
        }
        
        // Gender/Sex
        $sex = get_post_meta($product_id, '_dp_sex', true);
        if (!empty($sex)) {
            $fields['gender'] = $sex;
        }
        
        // Color
        $color = get_post_meta($product_id, '_dp_color', true);
        if (!empty($color)) {
            $fields['color'] = $color;
        }
        
        // Material
        $material = get_post_meta($product_id, '_dp_material', true);
        if (!empty($material)) {
            $fields['material'] = $material;
        }
        
        // Size (for shoes)
        $shoe_size = DP_Product_Data_Shoe_Size_Data::get_google_merchant_size($product_id);
        if (!empty($shoe_size)) {
            $fields['size'] = $shoe_size;
            $fields['size_system'] = DP_Product_Data_Shoe_Size_Data::get_google_merchant_size_system($product_id);
        }
        
        return $fields;
    }
}
