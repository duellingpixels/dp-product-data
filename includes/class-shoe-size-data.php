<?php
/**
 * Shoe Size Data Class
 *
 * Contains shoe size conversion data and utility methods
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Shoe_Size_Data {

    /**
     * Shoe size conversion data
     * Based on the provided conversion table
     */
    private static $size_data = array();

    /**
     * Initialize the shoe size data
     */
    public static function init() {
        self::load_size_data();
        add_action('wp_ajax_dp_get_shoe_sizes', array(__CLASS__, 'ajax_get_shoe_sizes'));
        // Also allow non-logged requests (data is non-sensitive) to avoid 404s when previewing
        add_action('wp_ajax_nopriv_dp_get_shoe_sizes', array(__CLASS__, 'ajax_get_shoe_sizes'));
    }

    /**
     * Load shoe size conversion data
     */
    private static function load_size_data() {
        self::$size_data = array(
            'uk' => array(
                'label' => __('UK', 'dp-product-data'),
                'sizes' => array(
                    '2', '2.5', '3', '3.5', '4', '4.5', '5', '5.5', '6', '6.5',
                    '7', '7.5', '8', '8.5', '9', '9.5', '10', '10.5', '11', '11.5',
                    '12', '12.5', '13', '13.5', '14', '14.5', '15'
                ),
                'conversion' => array(
                    '2' => array('mondo' => '210', 'eur' => '34', 'us_men' => '3', 'us_women' => '4'),
                    '2.5' => array('mondo' => '215', 'eur' => '34.5', 'us_men' => '3.5', 'us_women' => '4.5'),
                    '3' => array('mondo' => '220', 'eur' => '35', 'us_men' => '4', 'us_women' => '5'),
                    '3.5' => array('mondo' => '225', 'eur' => '35.5', 'us_men' => '4.5', 'us_women' => '5.5'),
                    '4' => array('mondo' => '230', 'eur' => '36', 'us_men' => '5', 'us_women' => '6'),
                    '4.5' => array('mondo' => '235', 'eur' => '37', 'us_men' => '5.5', 'us_women' => '6.5'),
                    '5' => array('mondo' => '240', 'eur' => '37.5', 'us_men' => '6', 'us_women' => '7'),
                    '5.5' => array('mondo' => '245', 'eur' => '38', 'us_men' => '6.5', 'us_women' => '7.5'),
                    '6' => array('mondo' => '250', 'eur' => '38.5', 'us_men' => '7', 'us_women' => '8'),
                    '6.5' => array('mondo' => '255', 'eur' => '39', 'us_men' => '7.5', 'us_women' => '8.5'),
                    '7' => array('mondo' => '260', 'eur' => '40', 'us_men' => '8', 'us_women' => '9'),
                    '7.5' => array('mondo' => '265', 'eur' => '40.5', 'us_men' => '8.5', 'us_women' => '9.5'),
                    '8' => array('mondo' => '270', 'eur' => '41', 'us_men' => '9', 'us_women' => '10'),
                    '8.5' => array('mondo' => '275', 'eur' => '41.5', 'us_men' => '9.5', 'us_women' => '10.5'),
                    '9' => array('mondo' => '280', 'eur' => '42', 'us_men' => '10', 'us_women' => '11'),
                    '9.5' => array('mondo' => '285', 'eur' => '42.5', 'us_men' => '10.5', 'us_women' => '11.5'),
                    '10' => array('mondo' => '290', 'eur' => '43', 'us_men' => '11', 'us_women' => '12'),
                    '10.5' => array('mondo' => '295', 'eur' => '43.5', 'us_men' => '11.5', 'us_women' => '12.5'),
                    '11' => array('mondo' => '300', 'eur' => '44', 'us_men' => '12', 'us_women' => '13'),
                    '11.5' => array('mondo' => '305', 'eur' => '44.5', 'us_men' => '12.5', 'us_women' => '13.5'),
                    '12' => array('mondo' => '310', 'eur' => '45', 'us_men' => '13', 'us_women' => '14'),
                    '12.5' => array('mondo' => '315', 'eur' => '45.5', 'us_men' => '13.5', 'us_women' => '14.5'),
                    '13' => array('mondo' => '320', 'eur' => '46', 'us_men' => '14', 'us_women' => '15'),
                    '13.5' => array('mondo' => '325', 'eur' => '46.5', 'us_men' => '14.5', 'us_women' => '15.5'),
                    '14' => array('mondo' => '330', 'eur' => '47', 'us_men' => '15', 'us_women' => '16'),
                    '14.5' => array('mondo' => '335', 'eur' => '47.5', 'us_men' => '15.5', 'us_women' => '16.5'),
                    '15' => array('mondo' => '340', 'eur' => '48', 'us_men' => '16', 'us_women' => '17'),
                )
            ),
            'us_men' => array(
                'label' => __('US Men', 'dp-product-data'),
                'sizes' => array(
                    '3', '3.5', '4', '4.5', '5', '5.5', '6', '6.5', '7', '7.5',
                    '8', '8.5', '9', '9.5', '10', '10.5', '11', '11.5', '12', '12.5',
                    '13', '13.5', '14', '14.5', '15', '15.5', '16', '16.5', '17'
                ),
                'conversion' => array()
            ),
            'us_women' => array(
                'label' => __('US Women', 'dp-product-data'),
                'sizes' => array(
                    '4', '4.5', '5', '5.5', '6', '6.5', '7', '7.5', '8', '8.5',
                    '9', '9.5', '10', '10.5', '11', '11.5', '12', '12.5', '13', '13.5',
                    '14', '14.5', '15', '15.5', '16', '16.5', '17'
                ),
                'conversion' => array()
            ),
            'eur' => array(
                'label' => __('EUR', 'dp-product-data'),
                'sizes' => array(
                    '34', '34.5', '35', '35.5', '36', '36.5', '37', '37.5', '38', '38.5',
                    '39', '39.5', '40', '40.5', '41', '41.5', '42', '42.5', '43', '43.5',
                    '44', '44.5', '45', '45.5', '46', '46.5', '47', '47.5', '48', '48.5',
                    '49', '49.5', '50'
                ),
                'conversion' => array()
            ),
        );

        // Build reverse conversions for US and EUR
        self::build_reverse_conversions();
    }

    /**
     * Build reverse conversions for US and EUR sizes
     */
    private static function build_reverse_conversions() {
        foreach (self::$size_data['uk']['conversion'] as $uk_size => $conversions) {
            // US Men conversion
            if (isset($conversions['us_men'])) {
                $us_men_size = $conversions['us_men'];
                if (!isset(self::$size_data['us_men']['conversion'][$us_men_size])) {
                    self::$size_data['us_men']['conversion'][$us_men_size] = array();
                }
                self::$size_data['us_men']['conversion'][$us_men_size] = array(
                    'mondo' => $conversions['mondo'],
                    'uk' => $uk_size,
                    'eur' => $conversions['eur'],
                    'us_women' => $conversions['us_women']
                );
            }

            // US Women conversion
            if (isset($conversions['us_women'])) {
                $us_women_size = $conversions['us_women'];
                if (!isset(self::$size_data['us_women']['conversion'][$us_women_size])) {
                    self::$size_data['us_women']['conversion'][$us_women_size] = array();
                }
                self::$size_data['us_women']['conversion'][$us_women_size] = array(
                    'mondo' => $conversions['mondo'],
                    'uk' => $uk_size,
                    'eur' => $conversions['eur'],
                    'us_men' => $conversions['us_men']
                );
            }

            // EUR conversion
            if (isset($conversions['eur'])) {
                $eur_size = $conversions['eur'];
                if (!isset(self::$size_data['eur']['conversion'][$eur_size])) {
                    self::$size_data['eur']['conversion'][$eur_size] = array();
                }
                self::$size_data['eur']['conversion'][$eur_size] = array(
                    'mondo' => $conversions['mondo'],
                    'uk' => $uk_size,
                    'us_men' => $conversions['us_men'],
                    'us_women' => $conversions['us_women']
                );
            }
        }
    }

    /**
     * Get all size systems
     */
    public static function get_size_systems() {
        return array_keys(self::$size_data);
    }

    /**
     * Get sizes for a specific system
     */
    public static function get_sizes_for_system($system) {
        if (!isset(self::$size_data[$system])) {
            return array();
        }
        
        return self::$size_data[$system]['sizes'];
    }

    /**
     * Get label for a size system
     */
    public static function get_system_label($system) {
        if (!isset(self::$size_data[$system])) {
            return $system;
        }
        
        return self::$size_data[$system]['label'];
    }

    /**
     * Convert size from one system to another
     */
    public static function convert_size($size, $from_system, $to_system) {
        if ($from_system === $to_system) {
            return $size;
        }

        if (!isset(self::$size_data[$from_system]['conversion'][$size])) {
            return null;
        }

        $conversions = self::$size_data[$from_system]['conversion'][$size];
        
        if (isset($conversions[$to_system])) {
            return $conversions[$to_system];
        }

        return null;
    }

    /**
     * Get all conversions for a size in a specific system
     */
    public static function get_all_conversions($size, $system) {
        if (!isset(self::$size_data[$system]['conversion'][$size])) {
            return array();
        }

        return self::$size_data[$system]['conversion'][$size];
    }

    /**
     * Format size for display
     */
    public static function format_size_display($sizes, $system) {
        if (empty($sizes)) {
            return '';
        }

        $system_label = self::get_system_label($system);
        
        if (is_array($sizes)) {
            return $system_label . ': ' . implode(', ', $sizes);
        } else {
            return $system_label . ': ' . $sizes;
        }
    }

    /**
     * Get size options for select fields
     */
    public static function get_size_options($system) {
        // Normalize synonyms (admin checkbox uses 'us' but internal map has us_men/us_women)
        if ($system === 'us') {
            // For admin UI, we expose two selects: us_men and us_women
            $system = 'us_men';
        }

        $sizes = self::get_sizes_for_system($system);
        $label = self::get_system_label($system === 'us_men' ? 'us' : $system);
        $options = array('' => sprintf(__('Select %s Size', 'dp-product-data'), $label));
        
        foreach ($sizes as $size) {
            $options[$size] = $size;
        }
        
        return $options;
    }

    /**
     * AJAX handler to get shoe sizes
     */
    public static function ajax_get_shoe_sizes() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        $valid = $nonce && wp_verify_nonce($nonce, 'dp_product_data_nonce');
        // For non-sensitive data, respond with error payload but keep 200 to avoid browser-level failures
        if (!$valid) {
            wp_send_json_success(array('error' => 'invalid_nonce'), 200);
        }

        $system = isset($_POST['system']) ? sanitize_text_field($_POST['system']) : '';
        $sizes = self::get_size_options($system);
        wp_send_json_success($sizes, 200);
    }

    /**
     * Get Google Merchant compliant size format
     */
    public static function get_google_merchant_size($product_id) {
        // We no longer store a systems checkbox; read directly from all known size meta keys
        $map = array(
            'uk' => '_dp_shoe_size_uk',
            'us_men' => '_dp_shoe_size_us_men',
            'us_women' => '_dp_shoe_size_us_women',
            'eur' => '_dp_shoe_size_eur',
        );
        $sizes = array();
        foreach ($map as $meta_key) {
            $val = get_post_meta($product_id, $meta_key, true);
            if (!empty($val)) { $sizes[] = $val; }
        }
        if (empty($sizes)) { return ''; }
        return implode('/', $sizes);
    }

    /**
     * Get size system for Google Merchant
     */
    public static function get_google_merchant_size_system($product_id) {
        $systems = array();
        if (get_post_meta($product_id, '_dp_shoe_size_uk', true) !== '') { $systems[] = 'UK'; }
        // Either US Men or US Women implies US system
        if (get_post_meta($product_id, '_dp_shoe_size_us_men', true) !== '' || get_post_meta($product_id, '_dp_shoe_size_us_women', true) !== '') {
            $systems[] = 'US';
        }
        if (get_post_meta($product_id, '_dp_shoe_size_eur', true) !== '') { $systems[] = 'EU'; }
        $systems = array_unique($systems);
        return implode(',', $systems);
    }
}
