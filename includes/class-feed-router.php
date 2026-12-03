<?php
/**
 * Minimal REST endpoints for feeds (phase 1)
 */

if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Feed_Router {
	public static function init() {
		add_action('rest_api_init', array(__CLASS__, 'register_routes'));
	}

	public static function register_routes() {
        register_rest_route('dp-product-data/v1', '/feed/google', array(
			'methods' => 'GET',
			'permission_callback' => '__return_true',
			'callback' => array(__CLASS__, 'handle_google'),
		));
        register_rest_route('dp-product-data/v1', '/feed/bing', array(
			'methods' => 'GET',
			'permission_callback' => '__return_true',
			'callback' => array(__CLASS__, 'handle_bing'),
		));
        register_rest_route('dp-product-data/v1', '/feed/csv', array(
			'methods' => 'GET',
			'permission_callback' => '__return_true',
			'callback' => array(__CLASS__, 'handle_csv'),
		));
        register_rest_route('dp-product-data/v1', '/feed/tsv', array(
			'methods' => 'GET',
			'permission_callback' => '__return_true',
			'callback' => array(__CLASS__, 'handle_tsv'),
		));
	}

    public static function handle_google(WP_REST_Request $request) {
        // Fetch feed config if provided
        $feed_id = $request->get_param('feed_id');
        $args = array();
        $include = array();
        if (!empty($feed_id)) {
            $feeds = get_option('dp_product_data_feeds', array());
            foreach ($feeds as $f) { if ($f['id'] === $feed_id) { $args = DP_Product_Data_Feed_Product_Query::args_from_feed($f); $include = isset($f['mappings']['include']) ? (array)$f['mappings']['include'] : array(); break; } }
            // Cached response
            $cached = DP_Product_Data_Feed_Cache::get($feed_id, 'google');
            if ($cached && !$request->get_param('preview')) {
                header('Content-Type: application/xml; charset=UTF-8');
                echo $cached; exit;
            }
        }
        $products = DP_Product_Data_Feed_Product_Query::get_products($args);
        $opts = array(
            'preview' => (bool) $request->get_param('preview'),
            'debug' => (bool) $request->get_param('debug'),
            'include' => isset($include) ? $include : array(),
        );
        ob_start();
        DP_Product_Data_Feed_Renderer_Google::render($products, $opts);
        $xml = ob_get_clean();
        if (!empty($feed_id) && !$request->get_param('preview')) {
            DP_Product_Data_Feed_Cache::set($feed_id, 'google', $xml);
        }
        header('Content-Type: application/xml; charset=UTF-8');
        echo $xml; exit;
	}

    public static function handle_bing(WP_REST_Request $request) {
        // Fetch feed config if provided
        $feed_id = $request->get_param('feed_id');
        $args = array();
        $include = array();
        if (!empty($feed_id)) {
            $feeds = get_option('dp_product_data_feeds', array());
            foreach ($feeds as $f) { if ($f['id'] === $feed_id) { $args = DP_Product_Data_Feed_Product_Query::args_from_feed($f); $include = isset($f['mappings']['include']) ? (array)$f['mappings']['include'] : array(); break; } }
            // Cached response
            $cached = DP_Product_Data_Feed_Cache::get($feed_id, 'bing');
            if ($cached && !$request->get_param('preview')) {
                header('Content-Type: application/xml; charset=UTF-8');
                echo $cached; exit;
            }
        }
        $products = DP_Product_Data_Feed_Product_Query::get_products($args);
        $opts = array(
            'preview' => (bool) $request->get_param('preview'),
            'debug' => (bool) $request->get_param('debug'),
            'include' => isset($include) ? $include : array(),
        );
        ob_start();
        DP_Product_Data_Feed_Renderer_Bing::render($products, $opts);
        $xml = ob_get_clean();
        if (!empty($feed_id) && !$request->get_param('preview')) {
            DP_Product_Data_Feed_Cache::set($feed_id, 'bing', $xml);
        }
        header('Content-Type: application/xml; charset=UTF-8');
        echo $xml; exit;
	}

    public static function handle_csv(WP_REST_Request $request) {
        $feed_id = $request->get_param('feed_id');
        $args = array();
        if (!empty($feed_id)) {
            $feeds = get_option('dp_product_data_feeds', array());
            foreach ($feeds as $f) { if ($f['id'] === $feed_id) { $args = DP_Product_Data_Feed_Product_Query::args_from_feed($f); break; } }
        }
        $products = DP_Product_Data_Feed_Product_Query::get_products($args);
        $opts = array('delimiter' => ',');
		return DP_Product_Data_Feed_Renderer_CSV::render($products, $opts);
	}

    public static function handle_tsv(WP_REST_Request $request) {
        $feed_id = $request->get_param('feed_id');
        $args = array();
        if (!empty($feed_id)) {
            $feeds = get_option('dp_product_data_feeds', array());
            foreach ($feeds as $f) { if ($f['id'] === $feed_id) { $args = DP_Product_Data_Feed_Product_Query::args_from_feed($f); break; } }
        }
        $products = DP_Product_Data_Feed_Product_Query::get_products($args);
        $opts = array('delimiter' => "\t");
		return DP_Product_Data_Feed_Renderer_CSV::render($products, $opts);
	}
}


