<?php
/**
 * Lightweight product query helper for feeds (phase 1)
 */

if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Feed_Product_Query {

	public static function get_products($args = array()) {
		$defaults = array(
			'limit' => -1,
			'status' => array('publish'),
			'type' => array('simple', 'variable', 'variation'),
			'paginate' => false,
		);
		$args = wp_parse_args($args, $defaults);
		return wc_get_products($args);
	}

	public static function args_from_feed($feed) {
		$args = array();
        if (!empty($feed['filters'])) {
			$f = $feed['filters'];
            if (!empty($f['categories'])) {
                $args['category'] = (array) $f['categories'];
			}
            if (!empty($f['tags'])) {
                $args['tag'] = (array) $f['tags'];
			}
			if (!empty($f['in_stock_only'])) {
				$args['stock_status'] = 'instock';
			}
			if (!empty($f['status'])) {
				$args['status'] = (array)$f['status'];
			}
		}
		return $args;
	}

	public static function get_product_data(WC_Product $product) {
		$id = $product->get_id();
		$data = array(
			'id' => (string) $id,
			'sku' => $product->get_sku(),
			'title' => $product->get_name(),
			'description' => wp_strip_all_tags($product->get_description() ?: $product->get_short_description()),
			'link' => get_permalink($id),
			'image' => self::get_main_image_url($product),
			'price' => wc_get_price_to_display($product),
			'currency' => get_woocommerce_currency(),
			'availability' => $product->is_in_stock() ? 'in stock' : 'out of stock',
		);

		// Custom fields mapped for Google (with per-field fallback)
		$gm = array();
		$keys = array('_dp_color' => 'color', '_dp_material' => 'material', '_dp_sex' => 'gender', '_dp_age_group' => 'age_group');
		foreach ($keys as $meta_key => $export_key) {
			$val = self::get_meta_with_fallback($product, $meta_key);
			if ($val !== '') { $gm[$export_key] = $val; }
		}
		// Size + size_system
		// Only consider variation-defined sizes; do not read parent fallback
		if ($product->is_type('variation')) {
			$size = DP_Product_Data_Shoe_Size_Data::get_google_merchant_size($id);
			if ($size) { $gm['size'] = $size; }
			$size_sys = DP_Product_Data_Shoe_Size_Data::get_google_merchant_size_system($id);
			if ($size_sys) { $gm['size_system'] = $size_sys; }
		}

		// Fallback to WooCommerce variation attributes when custom meta is not set
		if ($product->is_type('variation')) {
			// Color from attributes
            if (empty($gm['color'])) {
                $color = self::get_attr_any($product, array('pa_color', 'pa_colour', 'color', 'colour'));
				if ($color !== '') { $gm['color'] = $color; }
			}
			// Size from attributes if custom size empty (no guessing, use the exact attribute value only)
			if (empty($gm['size'])) {
				$attributes = $product->get_attributes();
				foreach ($attributes as $k => $v) {
					if (stripos((string)$k, 'size') !== false && $v !== '') {
                        $gm['size'] = self::display_value_for_attribute($product, (string)$k, (string)$v);
						break;
					}
				}
			}
		}
		$data = array_merge($data, $gm);

		// Identifier fields: brand/gtin/mpn + identifier_exists
		$data['brand'] = self::get_brand($product);
		$data['gtin'] = self::get_first_meta($product, array('_gtin','_wc_gpf_gtin','_global_unique_id'));
		$data['mpn']  = self::get_first_meta($product, array('_mpn','_wc_gpf_mpn'));
		$data['identifier_exists'] = (!empty($data['gtin']) || !empty($data['mpn']) || !empty($data['brand'])) ? 'yes' : 'no';

		// Google product category (supports numeric ID or full path)
		$data['google_product_category'] = self::get_google_product_category($product);

		// Additional images (gallery)
		$data['additional_images'] = self::get_additional_images($product);

		// Build structured title content using available attributes
		$data['structured_title_source'] = 'default';
		$data['structured_title_content'] = self::build_structured_title($product, $data);

		return $data;
	}

	private static function get_main_image_url(WC_Product $product) {
		$image_id = $product->get_image_id();
		if ($image_id) {
			$src = wp_get_attachment_image_src($image_id, 'full');
			if ($src && isset($src[0])) { return $src[0]; }
		}
		return '';
	}

	private static function get_meta_with_fallback(WC_Product $product, string $key) {
		$val = get_post_meta($product->get_id(), $key, true);
		if (($val === '' || $val === null) && $product->is_type('variation')) {
			$parent_id = $product->get_parent_id();
			if ($parent_id) { $val = get_post_meta($parent_id, $key, true); }
		}
		return ($val === '' || $val === null) ? '' : $val;
	}

private static function get_attr_any(WC_Product_Variation $variation, array $keys) {
		$attributes = $variation->get_attributes();
		foreach ($keys as $key) {
			if (isset($attributes[$key]) && $attributes[$key] !== '') {
            // Map taxonomy term slug to term name when applicable
            return self::display_value_for_attribute($variation, (string)$key, (string)$attributes[$key]);
			}
		}
		return '';
	}

/**
 * Convert a variation attribute raw value into a display value.
 * If the attribute is a taxonomy (e.g., pa_size-gulf), return the term name; otherwise return the raw value.
 */
private static function display_value_for_attribute(WC_Product_Variation $variation, string $attr_key, string $raw_val) {
    // Attribute keys may be stored as 'attribute_pa_size' in some contexts; normalize
    $taxonomy = $attr_key;
    if (strpos($taxonomy, 'attribute_') === 0) {
        $taxonomy = substr($taxonomy, 10);
    }
    if (taxonomy_exists($taxonomy)) {
        $term = get_term_by('slug', $raw_val, $taxonomy);
        if ($term && !is_wp_error($term) && isset($term->name)) {
            return (string)$term->name;
        }
    }
    return $raw_val;
}

private static function get_first_meta(WC_Product $product, array $keys) {
    foreach ($keys as $k) {
        $v = get_post_meta($product->get_id(), $k, true);
        if ($v !== '' && $v !== null) { return (string)$v; }
        if ($product->is_type('variation')) {
            $p = $product->get_parent_id();
            if ($p) {
                $pv = get_post_meta($p, $k, true);
                if ($pv !== '' && $pv !== null) { return (string)$pv; }
            }
        }
    }
    return '';
}

private static function get_brand(WC_Product $product) {
    // Try meta first
    $brand = self::get_first_meta($product, array('_brand','_wc_gpf_brand'));
    if ($brand !== '') { return $brand; }
    // Try common brand taxonomy
    $brand_taxonomies = array('product_brand','pa_brand','brand');
    foreach ($brand_taxonomies as $tax) {
        if (taxonomy_exists($tax)) {
            $terms = wp_get_post_terms($product->get_id(), $tax, array('fields' => 'names'));
            if (!is_wp_error($terms) && !empty($terms)) {
                return (string) $terms[0];
            }
            if ($product->is_type('variation')) {
                $p = $product->get_parent_id();
                if ($p) {
                    $terms = wp_get_post_terms($p, $tax, array('fields' => 'names'));
                    if (!is_wp_error($terms) && !empty($terms)) {
                        return (string) $terms[0];
                    }
                }
            }
        }
    }
    return '';
}

private static function get_google_product_category(WC_Product $product) {
    // Allow setting via meta on variation or parent
    $gpc = self::get_first_meta($product, array('_google_product_category','_wc_gpf_google_product_category'));
    if ($gpc !== '') { return $gpc; }
    // Or via attribute/taxonomy
    $tax = 'product_cat';
    $terms = wp_get_post_terms($product->get_id(), $tax, array('fields' => 'names'));
    if (!is_wp_error($terms) && !empty($terms)) {
        // Last category name as a fallback (not official GPC, but better than empty). You may map later.
        return (string) $terms[count($terms)-1];
    }
    if ($product->is_type('variation')) {
        $p = $product->get_parent_id();
        if ($p) {
            $terms = wp_get_post_terms($p, $tax, array('fields' => 'names'));
            if (!is_wp_error($terms) && !empty($terms)) {
                return (string) $terms[count($terms)-1];
            }
        }
    }
    return '';
}

private static function get_additional_images(WC_Product $product) {
    $ids = $product->get_gallery_image_ids();
    if (empty($ids) && $product->is_type('variation')) {
        $p = $product->get_parent_id();
        if ($p) {
            $parent = wc_get_product($p);
            if ($parent) { $ids = $parent->get_gallery_image_ids(); }
        }
    }
    $urls = array();
    foreach ($ids as $id) {
        $src = wp_get_attachment_image_src($id, 'full');
        if ($src && isset($src[0])) { $urls[] = $src[0]; }
    }
    return $urls;
}


	/**
	 * Compose a human-friendly structured title content including variant details.
	 */
	private static function build_structured_title(WC_Product $product, array $data) {
		$base = $product->get_name();
        $parts = array();

        // Helper to avoid duplicates when the base name already contains the value
        $contains = function($needle) use ($base) {
            $n = trim((string)$needle);
            if ($n === '') return true;
            return (stripos($base, $n) !== false);
        };

        // Order by importance per Google apparel guidance; append only if not already present in base
        if (!empty($data['gender']) && !$contains($data['gender'])) {
            $parts[] = ucfirst((string)$data['gender']);
        }
        if (!empty($data['color']) && !$contains($data['color'])) {
            $parts[] = (string)$data['color'];
        }
        if (!empty($data['size'])) {
            $size_text = (string)$data['size'];
            // Build full size text with system if present
            $size_full = 'Size ' . $size_text;
            if (!empty($data['size_system'])) {
                $size_full .= ' (' . (string)$data['size_system'] . ')';
            }
            if (!$contains($size_text) && !$contains($size_full) && !$contains('Size ' . $size_text)) {
                $parts[] = $size_full;
            }
        }
        if (!empty($data['material']) && !$contains($data['material'])) {
            $parts[] = (string)$data['material'];
        }
        // Allow external code to add or modify parts
        $parts = apply_filters('dp_product_data_structured_title_parts', $parts, $product, $data);
        if (empty($parts)) { return $base; }
        $content = $base . ', ' . implode(', ', $parts);
        // Final override filter
        return apply_filters('dp_product_data_structured_title', $content, $product, $data);
	}
}


