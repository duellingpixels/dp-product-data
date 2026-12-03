<?php
/**
 * Bing Shopping XML feed renderer
 */

if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Feed_Renderer_Bing {
    
    public static function render($products, $opts = array()) {
        header('Content-Type: application/xml; charset=UTF-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0" xmlns:c="http://base.google.com/cns/1.0">';
        echo '<channel>';
        echo '<title>' . self::sanitize_xml_text(get_bloginfo('name')) . '</title>';
        echo '<link>' . esc_url(home_url('/')) . '</link>';
        echo '<description>' . self::sanitize_xml_text(get_bloginfo('description')) . '</description>';
        
        foreach ($products as $product) {
            $item = DP_Product_Data_Feed_Product_Query::get_product_data($product);
            $include = isset($opts['include']) && is_array($opts['include']) ? $opts['include'] : array();
            
            // Skip placeholder meta values that look like keys
            $skip = static function($val) {
                return empty($val) || (is_string($val) && strpos($val, '_dp_') === 0);
            };
            
            echo '<item>';
            
            // Required fields for Bing
            echo '<g:id>' . self::sanitize_xml_text($item['sku'] ?: $item['id']) . '</g:id>';
            echo '<title>' . self::sanitize_xml_text($item['title']) . '</title>';
            echo '<link>' . esc_url($item['link']) . '</link>';
            echo '<description>' . self::sanitize_xml_text(wp_strip_all_tags($item['description'] ?: $item['title'])) . '</description>';
            
            if (!empty($item['image'])) {
                echo '<g:image_link>' . esc_url($item['image']) . '</g:image_link>';
            }
            
            $price = number_format((float)$item['price'], 2, '.', '');
            echo '<g:price>' . self::sanitize_xml_text($price . ' ' . $item['currency']) . '</g:price>';
            echo '<g:availability>' . self::sanitize_xml_text($item['availability']) . '</g:availability>';
            
            // Optional fields based on include settings
            if (!empty($item['brand']) && (empty($include) || in_array('brand', $include, true))) {
                echo '<g:brand>' . self::sanitize_xml_text($item['brand']) . '</g:brand>';
            }
            
            if (!empty($item['gtin']) && (empty($include) || in_array('gtin', $include, true))) {
                echo '<g:gtin>' . self::sanitize_xml_text($item['gtin']) . '</g:gtin>';
            }
            
            if (!empty($item['mpn']) && (empty($include) || in_array('mpn', $include, true))) {
                echo '<g:mpn>' . self::sanitize_xml_text($item['mpn']) . '</g:mpn>';
            }
            
            if (!empty($item['google_product_category']) && (empty($include) || in_array('google_product_category', $include, true))) {
                echo '<g:google_product_category>' . self::sanitize_xml_text($item['google_product_category']) . '</g:google_product_category>';
            }
            
            // Product attributes
            if (!$skip($item['color']) && (empty($include) || in_array('color', $include, true))) {
                echo '<g:color>' . self::sanitize_xml_text($item['color']) . '</g:color>';
            }
            
            if (!$skip($item['material']) && (empty($include) || in_array('material', $include, true))) {
                echo '<g:material>' . self::sanitize_xml_text($item['material']) . '</g:material>';
            }
            
            if (!$skip($item['gender']) && (empty($include) || in_array('gender', $include, true))) {
                echo '<g:gender>' . self::sanitize_xml_text($item['gender']) . '</g:gender>';
            }
            
            if (!$skip($item['age_group']) && (empty($include) || in_array('age_group', $include, true))) {
                echo '<g:age_group>' . self::sanitize_xml_text($item['age_group']) . '</g:age_group>';
            }
            
            if (!$skip($item['size']) && (empty($include) || in_array('size', $include, true))) {
                echo '<g:size>' . self::sanitize_xml_text($item['size']) . '</g:size>';
            }
            
            if (!$skip($item['size_system']) && (empty($include) || in_array('size_system', $include, true))) {
                echo '<g:size_system>' . self::sanitize_xml_text($item['size_system']) . '</g:size_system>';
            }
            
            // Additional images
            if (!empty($item['additional_images']) && (empty($include) || in_array('additional_images', $include, true))) {
                $imgs = (array) $item['additional_images'];
                foreach ($imgs as $u) {
                    echo '<g:additional_image_link>' . esc_url($u) . '</g:additional_image_link>';
                }
            }
            
            // Item group ID for variations
            if ($product->is_type('variation')) {
                $parent_id = $product->get_parent_id();
                if ($parent_id) {
                    echo '<g:item_group_id>' . self::sanitize_xml_text($parent_id) . '</g:item_group_id>';
                }
            }
            
            // Debug information
            if (!empty($opts['debug'])) {
                echo '<!-- DEBUG ' . self::sanitize_xml_text(wp_json_encode($item)) . ' -->';
                $warnings = self::validate_item($item);
                if (!empty($warnings)) {
                    echo '<!-- WARN ' . self::sanitize_xml_text(implode(' | ', $warnings)) . ' -->';
                }
            }
            
            echo '</item>';
        }
        
        echo '</channel>';
        echo '</rss>';
        exit;
    }
    
    private static function sanitize_xml_text($text) {
        $text = (string) $text;
        // Replace HTML nbsp with a space and decode any HTML entities to unicode
        $text = str_replace(array('&nbsp;', '&#160;'), ' ', $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
        // Strip control chars not allowed in XML 1.0
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
        return esc_html($text);
    }
    
    private static function validate_item($item) {
        $warn = array();
        // Basic checks commonly required by Bing Shopping
        if (empty($item['title'])) { $warn[] = 'Missing title'; }
        if (empty($item['link'])) { $warn[] = 'Missing link'; }
        if (empty($item['image'])) { $warn[] = 'Missing image_link'; }
        if (empty($item['price']) || empty($item['currency'])) { $warn[] = 'Missing price or currency'; }
        // Identifier requirements
        if (empty($item['brand']) && empty($item['gtin']) && empty($item['mpn'])) {
            $warn[] = 'Missing identifiers: brand or gtin or mpn';
        }
        // Apparel hints
        if (!empty($item['size_system']) && empty($item['size'])) { $warn[] = 'Size system present but size empty'; }
        if (empty($item['gender'])) { $warn[] = 'Gender missing (recommended for apparel)'; }
        if (empty($item['age_group'])) { $warn[] = 'Age group missing (recommended for apparel)'; }
        return $warn;
    }
}
