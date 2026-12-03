<?php
/**
 * Admin Fields Class
 *
 * Handles rendering and saving of custom product fields in admin
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Admin_Fields {

    /**
     * Initialize the admin fields
     */
    public static function init() {
        // Add custom tab for all product types
        add_filter('woocommerce_product_data_tabs', array(__CLASS__, 'add_product_data_tab'));
        add_action('woocommerce_product_data_panels', array(__CLASS__, 'render_product_data_panel'));
        
        // Add fields to variations (render inside each variation panel)
        add_action('woocommerce_product_after_variable_attributes', array(__CLASS__, 'add_variation_fields'), 10, 3);
        
        // Save simple product fields
        add_action('woocommerce_process_product_meta', array(__CLASS__, 'save_simple_product_fields'));
        
        // Save variable product fields
        add_action('woocommerce_process_product_meta_variable', array(__CLASS__, 'save_variable_product_fields'));
        
        // Save variation fields
        add_action('woocommerce_save_product_variation', array(__CLASS__, 'save_variation_fields'), 10, 2);
        
        // Verify fields after WooCommerce finishes all its saves
        add_action('woocommerce_save_product_variation', array(__CLASS__, 'verify_variation_fields_after_save'), 999, 2);
        
        // Add custom CSS for admin
        add_action('admin_head', array(__CLASS__, 'admin_css'));
        
        // Add JavaScript for conditional fields
        add_action('admin_footer', array(__CLASS__, 'admin_javascript'));
    }

    /**
     * Add tab for Product Data in the Product Data metabox.
     */
    public static function add_product_data_tab($tabs) {
        $tabs['dp_product_data'] = array(
            'label'  => __('Product Data', 'dp-product-data'),
            'target' => 'dp_product_data_panel',
            'class'  => array('show_if_simple', 'show_if_variable'),
            'priority' => 80,
        );
        return $tabs;
    }

    /**
     * Render tab panel content.
     */
    public static function render_product_data_panel() {
        global $post;
        if (!$post) { return; }
        
        $product = wc_get_product($post->ID);
        if (!$product) { return; }
        
        echo '<div id="dp_product_data_panel" class="panel woocommerce_options_panel">';
        echo '<div class="dp-product-data-fields">';
        
        if ($product->is_type('variable')) {
            echo '<p class="description">' . esc_html__('Defaults applied to variations when not set on the variation. Shoe sizes are managed per variation only.', 'dp-product-data') . '</p>';
            self::render_fields($post->ID, 'variable_parent');
        } else {
            self::render_fields($post->ID, 'simple');
        }
        
        echo '</div>';
        echo '</div>';
    }


    /**
     * Add fields to variations
     */
    public static function add_variation_fields($loop, $variation_data, $variation) {
        echo '<div class="dp-product-data-variation-fields">';
        echo '<h4>' . __('Product Data Fields', 'dp-product-data') . '</h4>';
        // Hidden index field ensures we can map posted arrays back to this variation
        echo '<input type="hidden" name="dp_pd_variation_index[' . esc_attr($loop) . ']" value="' . esc_attr($variation->ID) . '" />';

        self::render_fields($variation->ID, 'variation', $loop);
        
        echo '</div>';
    }

    /**
     * Render fields based on type
     */
    private static function render_fields($product_id, $type = 'simple', $loop = null) {
        $fields = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($fields as $field_key => $field_config) {
            // In parent panel, hide shoe size fields (managed at variation level only)
            if ($type === 'variable_parent') {
                if (strpos($field_key, '_dp_shoe_size_') === 0) {
                    continue;
                }
            }
            $field_id = $type === 'variation' ? $field_key . '_' . $loop : $field_key;
            $field_name = $type === 'variation' ? $field_key . '[' . $loop . ']' : $field_key;
            $current_value = get_post_meta($product_id, $field_key, true);
            
            // Set default value if empty
            if (empty($current_value)) {
                $current_value = $field_config['default'];
            }
            
            self::render_field($field_id, $field_name, $field_config, $current_value, $type);
        }
    }

    /**
     * Render individual field
     */
    private static function render_field($field_id, $field_name, $field_config, $current_value, $type) {
        $field_type = $field_config['type'];
        $label = $field_config['label'];
        $description = $field_config['description'];
        $options = $field_config['options'];
        
        echo '<div class="dp-field dp-field-' . $field_type . '" data-field="' . esc_attr($field_id) . '">';
        
        switch ($field_type) {
            case 'select':
                self::render_select_field($field_id, $field_name, $label, $description, $options, $current_value, $field_config);
                break;
                
            case 'multiselect':
                self::render_multiselect_field($field_id, $field_name, $label, $description, $options, $current_value, $field_config);
                break;
                
            case 'checkboxes':
                // We no longer use checkboxes for shoe systems; render as plain text info
                self::render_text_field($field_id, $field_name, $label, $description, $current_value, $field_config);
                break;
                
            case 'text':
            default:
                self::render_text_field($field_id, $field_name, $label, $description, $current_value, $field_config);
                break;
        }
        
        echo '</div>';
    }

    /**
     * Render select field
     */
    private static function render_select_field($field_id, $field_name, $label, $description, $options, $current_value, $field_config) {
        // Handle shoe size options dynamically using field name (works for variations too)
        if (strpos($field_name, '_dp_shoe_size_') !== false) {
            $system = '';
            if (preg_match('/_dp_shoe_size_([^\[]+)/', $field_name, $m)) {
                $system = $m[1]; // uk | us_men | us_women | eur
            }
            if (!empty($system)) {
                $options = DP_Product_Data_Shoe_Size_Data::get_size_options($system);
            }
        }
        
        // Always render markup manually so the Clear button lives inside the same p.form-field
        $custom_attrs = isset($field_config['conditional']) ? array('data-conditional' => $field_config['conditional'], 'data-conditional-value' => $field_config['conditional_value']) : array();
        if (strpos($field_name, '_dp_shoe_size_') !== false && $current_value) {
            $custom_attrs['data-preset'] = $current_value;
        }

        // Build attributes string
        $attrs_str = '';
        foreach ($custom_attrs as $k => $v) {
            $attrs_str .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
        }

        echo '<p class="form-field ' . esc_attr($field_id) . '_field form-row form-row-full">';
        echo '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . '</label>';
        echo '<select id="' . esc_attr($field_id) . '" name="' . esc_attr($field_name) . '" class="select short"' . $attrs_str . '>';
        foreach ($options as $value => $option_label) {
            // Use loose comparison to handle string/int type differences
            $selected = ($value == $current_value) ? ' selected="selected"' : '';
            echo '<option value="' . esc_attr($value) . '"' . $selected . '>' . esc_html($option_label) . '</option>';
        }
        echo '</select>';
        // Clear button inside the same form row
        echo ' <button type="button" class="button dp-clear-field dp-clear-inside" data-target="#' . esc_attr($field_id) . '">' . esc_html__('Clear', 'dp-product-data') . '</button>';
        if ($description) {
            echo '<span class="description">' . esc_html($description) . '</span>';
        }
        echo '</p>';
    }

    /**
     * Render multiselect field
     */
    private static function render_multiselect_field($field_id, $field_name, $label, $description, $options, $current_value, $field_config) {
        if (!is_array($current_value)) {
            $current_value = array();
        }
        
        echo '<p class="form-field ' . esc_attr($field_id) . '_field">';
        echo '<strong><label for="' . esc_attr($field_id) . '">' . esc_html($label) . '</label></strong>';
        echo '<select id="' . esc_attr($field_id) . '" name="' . esc_attr($field_name) . '[]" multiple="multiple" class="select short dp-multiselect" style="width: 100%;">';
        
        foreach ($options as $value => $label) {
            $selected = in_array($value, $current_value) ? 'selected="selected"' : '';
            echo '<option value="' . esc_attr($value) . '" ' . $selected . '>' . esc_html($label) . '</option>';
        }
        
        echo '</select>';
        // Clear button
        echo ' <button type="button" class="button dp-clear-multiselect" data-target="#' . esc_attr($field_id) . '">' . esc_html__('Clear', 'dp-product-data') . '</button>';
        if ($description) {
            echo '<span class="description">' . esc_html($description) . '</span>';
        }
        echo '</p>';
    }

    /**
     * Render checkboxes field
     */
    private static function render_checkboxes_field($field_id, $field_name, $label, $description, $options, $current_value, $field_config) {
        if (!is_array($current_value)) {
            $current_value = array();
        }
        
        echo '<p class="form-field ' . esc_attr($field_id) . '_field">';
        echo '<label>' . esc_html($label) . '</label>';
        
        foreach ($options as $value => $option_label) {
            $checked = in_array($value, $current_value) ? 'checked="checked"' : '';
            echo '<strong><label class="checkbox-label">';
            echo '<input type="checkbox" name="' . esc_attr($field_name) . '[]" value="' . esc_attr($value) . '" ' . $checked . ' data-shoe-size-system="' . esc_attr($value) . '">';
            echo ' ' . esc_html($option_label);
            echo '</label></strong><br>';
        }
        
        if ($description) {
            echo '<span class="description">' . esc_html($description) . '</span>';
        }
        echo '</p>';
    }

    /**
     * Render text field
     */
    private static function render_text_field($field_id, $field_name, $label, $description, $current_value, $field_config) {
        // Back-compat: if current value is array, join to comma string (was multiselect previously)
        if (is_array($current_value)) {
            $current_value = implode(', ', array_map('sanitize_text_field', $current_value));
        }

        // Always render markup manually so the Clear button + suggestions live inside the same p.form-field
        echo '<p class="form-field ' . esc_attr($field_id) . '_field form-row form-row-full">';
        echo '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . '</label>';
        echo '<input type="text" id="' . esc_attr($field_id) . '" name="' . esc_attr($field_name) . '" value="' . esc_attr($current_value) . '" class="short" />';
        // Clear button inside the same form row
        echo ' <button type="button" class="button dp-clear-field dp-clear-inside" data-target="#' . esc_attr($field_id) . '">' . esc_html__('Clear', 'dp-product-data') . '</button>';
        if ($description) {
            echo '<span class="description">' . esc_html($description) . '</span>';
        }
        // Render suggestion chips if provided
        if (!empty($field_config['suggested']) && is_array($field_config['suggested'])) {
            echo '<div class="dp-suggestions" style="margin-top:6px;">';
            $mode = 'append';
            foreach ($field_config['suggested'] as $term) {
                echo '<button type="button" class="button button-secondary dp-suggest-btn" data-mode="' . esc_attr($mode) . '" data-target="#' . esc_attr($field_id) . '" data-value="' . esc_attr($term) . '">' . esc_html($term) . '</button> ';
            }
            echo '</div>';
        }
        echo '</p>';
    }

    /**
     * Save simple product fields
     */
    public static function save_simple_product_fields($product_id) {
        if (!current_user_can('edit_products')) {
            return;
        }
        
        $product = wc_get_product($product_id);
        if (!$product || $product->is_type('variable')) {
            return;
        }
        
        self::save_fields($product_id, 'simple');
    }

    /**
     * Save variable product fields
     */
    public static function save_variable_product_fields($product_id) {
        if (!current_user_can('edit_products')) {
            return;
        }
        
        $product = wc_get_product($product_id);
        if (!$product || !$product->is_type('variable')) {
            return;
        }
        
        self::save_fields($product_id, 'variable');
    }

    /**
     * Save variation fields
     */
    public static function save_variation_fields($variation_id, $i) {
        if (!current_user_can('edit_products')) {
            return;
        }
        
        self::save_fields($variation_id, 'variation', $i);
    }

    /**
     * Verify variation fields after WooCommerce finishes all its saves
     */
    public static function verify_variation_fields_after_save($variation_id, $i) {
        // Verification hook kept for future debugging if needed
    }

    /**
     * Save fields based on type
     */
    private static function save_fields($product_id, $type = 'simple', $loop = null) {
        $fields = DP_Product_Data_Field_Schema::get_fields();
        
        foreach ($fields as $field_key => $field_config) {
            // Fetch value differently for variations (map by variation ID to avoid index desync)
            if ($type === 'variation') {
                // Check if field exists in POST as an array
                if (!isset($_POST[$field_key]) || !is_array($_POST[$field_key])) {
                    continue;
                }
                
                // Try different index resolution strategies
                $index = null;
                $resolved_via = 'none';
                
                // Strategy 1: Use the loop index provided by WooCommerce
                if (array_key_exists($loop, $_POST[$field_key])) {
                    $index = $loop;
                    $resolved_via = 'loop';
                }
                
                // Strategy 2: If loop doesn't work, find index by variation ID in variable_post_id
                if ($index === null && isset($_POST['variable_post_id']) && is_array($_POST['variable_post_id'])) {
                    foreach ($_POST['variable_post_id'] as $idx => $vid) {
                        if ((string) $vid === (string) $product_id && array_key_exists($idx, $_POST[$field_key])) {
                            $index = $idx;
                            $resolved_via = 'wc_var_post_id';
                            break;
                        }
                    }
                }
                
                // Strategy 3: If we still don't have an index, try our hidden field
                if ($index === null && isset($_POST['dp_pd_variation_index']) && is_array($_POST['dp_pd_variation_index'])) {
                    foreach ($_POST['dp_pd_variation_index'] as $idx => $vid) {
                        if ((string) $vid === (string) $product_id && array_key_exists($idx, $_POST[$field_key])) {
                            $index = $idx;
                            $resolved_via = 'dp_index';
                            break;
                        }
                    }
                }
                
                // If we still don't have an index, skip this field
                if ($index === null) {
                    continue;
                }
                
                $value = isset($_POST[$field_key][$index]) ? wp_unslash($_POST[$field_key][$index]) : '';
            } else {
                if (!isset($_POST[$field_key])) {
                    continue;
                }
                $value = $_POST[$field_key];
            }
                
                // Sanitize the value
                $sanitized_value = DP_Product_Data_Field_Schema::sanitize_field($field_key, $value);
                
                // Get old value for logging
                $old_value = get_post_meta($product_id, $field_key, true);
                
            // Determine emptiness (so clearing a field removes meta and allows fallback)
            $is_empty = (is_array($sanitized_value) && empty($sanitized_value)) || $sanitized_value === '' || $sanitized_value === null;

            if ($is_empty) {
                delete_post_meta($product_id, $field_key);
            } else {
                // Update the meta
                update_post_meta($product_id, $field_key, $sanitized_value);
            }
                
                // Log the change
                DP_Product_Data_Logger::log_product_meta_save($product_id, $field_key, $old_value, $sanitized_value);
                
                // Trigger action for other plugins
                do_action('dp_product_data_save_meta', $product_id, $field_key, $sanitized_value, $old_value);
        }
    }

    /**
     * Add admin CSS - removed, now using enqueued admin.css file
     */
    public static function admin_css() {
        // CSS now loaded via wp_enqueue_style in main plugin file
        // This method kept for backward compatibility but does nothing
    }

    /**
     * Add admin JavaScript - removed, now using enqueued admin.js file
     */
    public static function admin_javascript() {
        // JS now loaded via wp_enqueue_script in main plugin file
        // This method kept for backward compatibility but does nothing
    }
}
