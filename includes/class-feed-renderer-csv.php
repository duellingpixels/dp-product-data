<?php
/**
 * Minimal CSV feed renderer (phase 1)
 */

if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Feed_Renderer_CSV {
	public static function render($products, $opts = array()) {
		$delimiter = isset($opts['delimiter']) ? $opts['delimiter'] : ',';
		$is_tsv = ($delimiter === "\t");
		
		if ($is_tsv) {
			header('Content-Type: text/tab-separated-values; charset=UTF-8');
			header('Content-Disposition: attachment; filename="dp-product-data.tsv"');
		} else {
			header('Content-Type: text/csv; charset=UTF-8');
			header('Content-Disposition: attachment; filename="dp-product-data.csv"');
		}
		
		$fh = fopen('php://output', 'w');
		$headers = array('id','sku','title','link','image','price','currency','availability','color','material','gender','age_group','size','size_system','brand','gtin','mpn','google_product_category');
		fputcsv($fh, $headers, $delimiter);
		
		foreach ($products as $product) {
			$item = DP_Product_Data_Feed_Product_Query::get_product_data($product);
			$row = array();
			foreach ($headers as $key) { 
				$value = isset($item[$key]) ? $item[$key] : '';
				// Handle arrays (like additional_images) by converting to comma-separated string
				if (is_array($value)) {
					$value = implode(',', $value);
				}
				$row[] = $value;
			}
			fputcsv($fh, $row, $delimiter);
		}
		fclose($fh);
		exit;
	}
}


