<?php
if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Feed_Cache {

	public static function init() {
		add_action('init', array(__CLASS__, 'register_events'));
	}

	public static function register_events() {
		// Cron hook for scheduled regeneration
		if (!wp_next_scheduled('dp_product_data_regenerate_feeds')) {
			wp_schedule_event(time() + 3600, 'hourly', 'dp_product_data_regenerate_feeds');
		}
		add_action('dp_product_data_regenerate_feeds', array(__CLASS__, 'regenerate_all'));
	}

	public static function key($feed_id, $format = 'google') {
		return 'dp_feed_cache_' . md5($feed_id . '|' . $format);
	}

	public static function set($feed_id, $format, $xml) {
		set_transient(self::key($feed_id,$format), $xml, HOUR_IN_SECONDS);
	}

	public static function get($feed_id, $format) {
		return get_transient(self::key($feed_id,$format));
	}

	public static function purge($feed_id = null) {
		if ($feed_id) {
			delete_transient(self::key($feed_id,'google'));
			delete_transient(self::key($feed_id,'csv'));
			return;
		}
		$feeds = get_option('dp_product_data_feeds', array());
		foreach ($feeds as $f) { self::purge($f['id']); }
	}

	public static function regenerate_all() {
		self::purge();
	}
}


