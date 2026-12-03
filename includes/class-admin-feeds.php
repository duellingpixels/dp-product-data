<?php
if (!defined('ABSPATH')) { exit; }

class DP_Product_Data_Admin_Feeds {

	public static function init() {
		add_action('admin_menu', array(__CLASS__, 'add_menu')); 
	}

	public static function add_menu() {
		// Add under Products → Feeds
		add_submenu_page(
			'edit.php?post_type=product',
			__('Product Data Feeds', 'dp-product-data'),
			__('Data Feeds', 'dp-product-data'),
			'manage_woocommerce',
			'dp-product-data-feeds',
			array(__CLASS__, 'render_page')
		);
	}

	public static function render_page() {
		if (!current_user_can('manage_woocommerce')) {
			wp_die(__('You do not have permission to access this page.', 'dp-product-data'));
		}
        self::maybe_handle_actions();

        $feeds = get_option('dp_product_data_feeds', array());

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Product Feeds', 'dp-product-data') . '</h1>';

        // Toolbar
        $regen_all_url = wp_nonce_url(add_query_arg(array('page'=>'dp-product-data-feeds','post_type'=>'product','dp_regen_all'=>1), admin_url('edit.php')), 'dp_regen_all');
        echo '<p><a class="button" href="' . esc_url($regen_all_url) . '">' . esc_html__('Regenerate All Caches', 'dp-product-data') . '</a></p>';

        // Add or Edit feed form
        $editing = false;
        $edit_feed = null;
        if (!empty($_GET['dp_edit_feed'])) {
            $editing = true;
            $feeds = get_option('dp_product_data_feeds', array());
            foreach ($feeds as $f) { if ($f['id'] === sanitize_text_field($_GET['dp_edit_feed'])) { $edit_feed = $f; break; } }
        }

        echo '<h2>' . ($editing ? esc_html__('Edit Feed', 'dp-product-data') : esc_html__('Add New Feed', 'dp-product-data')) . '</h2>';
        echo '<form method="post">';
        if ($editing) {
            echo '<input type="hidden" name="dp_feed_id" value="' . esc_attr($edit_feed['id']) . '" />';
            wp_nonce_field('dp_save_feed_' . $edit_feed['id'], 'dp_save_feed_nonce');
        } else {
            wp_nonce_field('dp_add_feed', 'dp_add_feed_nonce');
        }
        echo '<table class="form-table">';
        $name_val = $editing ? $edit_feed['name'] : '';
        echo '<tr><th><label for="dp_feed_name">' . esc_html__('Name', 'dp-product-data') . '</label></th><td><input type="text" name="dp_feed_name" id="dp_feed_name" class="regular-text" required value="' . esc_attr($name_val) . '" /></td></tr>';
        $fmt = $editing ? $edit_feed['format'] : 'google';
        echo '<tr><th><label for="dp_feed_format">' . esc_html__('Format', 'dp-product-data') . '</label></th><td><select name="dp_feed_format" id="dp_feed_format"><option value="google"' . selected($fmt,'google',false) . '>Google XML</option><option value="bing"' . selected($fmt,'bing',false) . '>Bing XML</option><option value="csv"' . selected($fmt,'csv',false) . '>CSV</option><option value="tsv"' . selected($fmt,'tsv',false) . '>TSV</option></select></td></tr>';
        // Prefill choices from product categories and tags
        $cats = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
        $tags = get_terms(array('taxonomy' => 'product_tag', 'hide_empty' => false));
        echo '<tr><th>' . esc_html__('Filters', 'dp-product-data') . '</th><td>';
        echo '<label>' . esc_html__('Categories', 'dp-product-data') . '<br/>';
        echo '<select name="dp_feed_filter_categories[]" multiple size="8" style="min-width:300px;">';
        if (!is_wp_error($cats)) {
            foreach ($cats as $t) {
                $sel = $editing && !empty($edit_feed['filters']['categories']) && in_array($t->slug,(array)$edit_feed['filters']['categories'],true) ? ' selected' : '';
                echo '<option value="' . esc_attr($t->slug) . '"' . $sel . '>' . esc_html($t->name) . '</option>';
            }
        }
        echo '</select></label><br/>';
        echo '<label>' . esc_html__('Tags', 'dp-product-data') . '<br/>';
        echo '<select name="dp_feed_filter_tags[]" multiple size="8" style="min-width:300px;">';
        if (!is_wp_error($tags)) {
            foreach ($tags as $t) {
                $sel = $editing && !empty($edit_feed['filters']['tags']) && in_array($t->slug,(array)$edit_feed['filters']['tags'],true) ? ' selected' : '';
                echo '<option value="' . esc_attr($t->slug) . '"' . $sel . '>' . esc_html($t->name) . '</option>';
            }
        }
        echo '</select></label><br/>';
        $in_stock_checked = $editing && !empty($edit_feed['filters']['in_stock_only']) ? ' checked' : '';
        echo '<label><input type="checkbox" name="dp_feed_filter_in_stock" value="1"' . $in_stock_checked . ' /> ' . esc_html__('Only include in-stock items', 'dp-product-data') . '</label>';
        echo '</td></tr>';
        // Mappings (include/exclude)
        $include = $editing && !empty($edit_feed['mappings']['include']) ? (array)$edit_feed['mappings']['include'] : array('color','material','gender','age_group','size','size_system','brand','gtin','mpn','google_product_category','additional_images');
        $fields = array(
            'color' => __('Color','dp-product-data'),
            'material' => __('Material','dp-product-data'),
            'gender' => __('Gender','dp-product-data'),
            'age_group' => __('Age Group','dp-product-data'),
            'size' => __('Size','dp-product-data'),
            'size_system' => __('Size System','dp-product-data'),
            'brand' => __('Brand','dp-product-data'),
            'gtin' => __('GTIN','dp-product-data'),
            'mpn' => __('MPN','dp-product-data'),
            'google_product_category' => __('Google Product Category','dp-product-data'),
            'additional_images' => __('Additional Images','dp-product-data'),
        );
        echo '<tr><th>' . esc_html__('Fields', 'dp-product-data') . '</th><td>';
        foreach ($fields as $key => $label) {
            $checked = in_array($key, $include, true) ? ' checked' : '';
            echo '<label style="display:inline-block;margin:0 12px 6px 0;"><input type="checkbox" name="dp_feed_include[]" value="' . esc_attr($key) . '"' . $checked . ' /> ' . esc_html($label) . '</label>';
        }
        echo '</td></tr>';

        echo '</table>'; 
        if ($editing) {
            echo '<button type="submit" name="dp_save_feed" class="button button-primary">' . esc_html__('Save Feed', 'dp-product-data') . '</button> ';
            echo '<a class="button" href="' . esc_url(admin_url('edit.php?post_type=product&page=dp-product-data-feeds')) . '">' . esc_html__('Cancel', 'dp-product-data') . '</a>';
        } else {
            echo '<button type="submit" name="dp_add_feed" class="button button-primary">' . esc_html__('Add Feed', 'dp-product-data') . '</button>';
        }
        echo '</p>';
        echo '</form>';

        echo '<hr />';
        echo '<h2>' . esc_html__('Feeds', 'dp-product-data') . '</h2>';
        echo '<table class="widefat fixed striped">';
        echo '<thead><tr><th>' . esc_html__('Name', 'dp-product-data') . '</th><th>' . esc_html__('Format', 'dp-product-data') . '</th><th>' . esc_html__('URL', 'dp-product-data') . '</th><th>' . esc_html__('Actions', 'dp-product-data') . '</th></tr></thead>';
        echo '<tbody>';
        if (empty($feeds)) {
            echo '<tr><td colspan="4">' . esc_html__('No feeds yet. Add one above.', 'dp-product-data') . '</td></tr>';
        } else {
            foreach ($feeds as $feed) {
                $url = self::feed_url($feed);
                $edit_url = add_query_arg(array('page' => 'dp-product-data-feeds', 'post_type' => 'product', 'dp_edit_feed' => $feed['id']), admin_url('edit.php'));
                $delete_url = wp_nonce_url(add_query_arg(array('page' => 'dp-product-data-feeds', 'post_type' => 'product', 'dp_delete_feed' => $feed['id']), admin_url('edit.php')), 'dp_delete_feed_' . $feed['id']);
                $regen_url = wp_nonce_url(add_query_arg(array('page' => 'dp-product-data-feeds', 'post_type' => 'product', 'dp_regen_feed' => $feed['id']), admin_url('edit.php')), 'dp_regen_feed_' . $feed['id']);
                $preview_url = add_query_arg(array('feed_id' => $feed['id'], 'preview' => 1, 'debug' => 1), home_url('/wp-json/dp-product-data/v1/feed/' . ($feed['format']==='csv' ? 'csv' : ($feed['format']==='tsv' ? 'tsv' : ($feed['format']==='bing' ? 'bing' : 'google')))));
                $validate_url = wp_nonce_url(add_query_arg(array('page'=>'dp-product-data-feeds','post_type'=>'product','dp_validate_feed'=>$feed['id']), admin_url('edit.php')), 'dp_validate_feed_' . $feed['id']);
                echo '<tr>';
                echo '<td>' . esc_html($feed['name']) . '</td>';
                echo '<td>' . esc_html(strtoupper($feed['format'])) . '</td>';
                echo '<td><a href="' . esc_url($url) . '" target="_blank">' . esc_html($url) . '</a></td>';
                echo '<td><a class="button" href="' . esc_url($edit_url) . '">' . esc_html__('Edit', 'dp-product-data') . '</a> ';
                echo '<a class="button" href="' . esc_url($regen_url) . '">' . esc_html__('Regenerate Cache', 'dp-product-data') . '</a> ';
                echo '<a class="button" href="' . esc_url($validate_url) . '">' . esc_html__('Validate', 'dp-product-data') . '</a> ';
                echo '<a class="button" href="' . esc_url($preview_url) . '" target="_blank">' . esc_html__('Preview + Debug', 'dp-product-data') . '</a> ';
                echo '<a class="button button-link-delete" href="' . esc_url($delete_url) . '" onclick="return confirm(\'' . esc_js(__('Delete this feed?', 'dp-product-data')) . '\')">' . esc_html__('Delete', 'dp-product-data') . '</a></td>';
                echo '</tr>';
            }
        }
        echo '</tbody>';
        echo '</table>';

        // Structured Title Settings Section
        echo '<hr />';
        echo '<h2>' . esc_html__('Structured Title Settings', 'dp-product-data') . '</h2>';
        echo '<form method="post">';
        wp_nonce_field('dp_save_structured_title_settings', 'dp_structured_title_settings_nonce');
        
        $structured_title_settings = get_option('dp_product_data_structured_title_settings', array());
        $whitelist_attrs = isset($structured_title_settings['whitelist_attributes']) ? (array)$structured_title_settings['whitelist_attributes'] : array();
        
        // Get all product attributes
        $attributes = wc_get_attribute_taxonomies();
        echo '<p>' . esc_html__('Include these product attributes in structured titles:', 'dp-product-data') . '</p>';
        echo '<div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">';
        if (!empty($attributes)) {
            foreach ($attributes as $attribute) {
                $attr_name = 'pa_' . $attribute->attribute_name;
                $checked = in_array($attr_name, $whitelist_attrs) ? ' checked' : '';
                echo '<label style="display: block; margin: 5px 0;"><input type="checkbox" name="dp_structured_title_whitelist[]" value="' . esc_attr($attr_name) . '"' . $checked . ' /> ' . esc_html($attribute->attribute_label) . ' (' . esc_html($attr_name) . ')</label>';
            }
        } else {
            echo '<p>' . esc_html__('No product attributes found. Create some attributes in WooCommerce → Products → Attributes first.', 'dp-product-data') . '</p>';
        }
        echo '</div>';
        echo '<p class="description">' . esc_html__('Selected attributes will be automatically included in structured titles if they have values and are not already present in the product name.', 'dp-product-data') . '</p>';
        echo '<p><button type="submit" name="dp_save_structured_title_settings" class="button button-primary">' . esc_html__('Save Structured Title Settings', 'dp-product-data') . '</button></p>';
        echo '</form>';

        // Diagnostics Panel
        echo '<hr />';
        echo '<h2>' . esc_html__('Diagnostics & Logs', 'dp-product-data') . '</h2>';
        
        // Handle diagnostics actions
        if (isset($_POST['dp_clear_logs']) && check_admin_referer('dp_diagnostics_action', 'dp_diagnostics_nonce')) {
            DP_Product_Data_Logger::clear_old_logs(0); // Clear all logs
            add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('All log files cleared.', 'dp-product-data') . '</p></div>'; });
        }
        
        if (isset($_POST['dp_set_log_level']) && check_admin_referer('dp_diagnostics_action', 'dp_diagnostics_nonce')) {
            $level = sanitize_text_field($_POST['dp_log_level']);
            if (DP_Product_Data_Logger::set_log_level($level)) {
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Log level updated.', 'dp-product-data') . '</p></div>'; });
            }
        }
        
        // Log level settings
        echo '<h3>' . esc_html__('Log Settings', 'dp-product-data') . '</h3>';
        echo '<form method="post" style="display: inline-block; margin-right: 20px;">';
        wp_nonce_field('dp_diagnostics_action', 'dp_diagnostics_nonce');
        $current_level = DP_Product_Data_Logger::get_log_level();
        $log_levels = DP_Product_Data_Logger::get_log_level_options();
        echo '<label for="dp_log_level">' . esc_html__('Log Level:', 'dp-product-data') . ' </label>';
        echo '<select name="dp_log_level" id="dp_log_level">';
        foreach ($log_levels as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current_level, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select> ';
        echo '<button type="submit" name="dp_set_log_level" class="button">' . esc_html__('Update Log Level', 'dp-product-data') . '</button>';
        echo '</form>';
        
        echo '<form method="post" style="display: inline-block;">';
        wp_nonce_field('dp_diagnostics_action', 'dp_diagnostics_nonce');
        echo '<button type="submit" name="dp_clear_logs" class="button" onclick="return confirm(\'' . esc_js(__('Clear all log files? This cannot be undone.', 'dp-product-data')) . '\')">' . esc_html__('Clear All Logs', 'dp-product-data') . '</button>';
        echo '</form>';
        
        // System information
        echo '<h3>' . esc_html__('System Information', 'dp-product-data') . '</h3>';
        echo '<table class="widefat fixed striped">';
        echo '<tr><th style="width: 200px;">' . esc_html__('Plugin Version', 'dp-product-data') . '</th><td>' . esc_html(DP_PRODUCT_DATA_VERSION) . '</td></tr>';
        echo '<tr><th>' . esc_html__('WordPress Version', 'dp-product-data') . '</th><td>' . esc_html(get_bloginfo('version')) . '</td></tr>';
        echo '<tr><th>' . esc_html__('WooCommerce Version', 'dp-product-data') . '</th><td>' . esc_html(defined('WC_VERSION') ? WC_VERSION : __('Not detected', 'dp-product-data')) . '</td></tr>';
        echo '<tr><th>' . esc_html__('PHP Version', 'dp-product-data') . '</th><td>' . esc_html(PHP_VERSION) . '</td></tr>';
        echo '<tr><th>' . esc_html__('Log Directory', 'dp-product-data') . '</th><td>' . esc_html(WP_CONTENT_DIR . '/uploads/dp-product-data-logs/') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Log Directory Writable', 'dp-product-data') . '</th><td>' . (is_writable(WP_CONTENT_DIR . '/uploads/dp-product-data-logs/') ? '<span style="color: green;">✓ ' . esc_html__('Yes', 'dp-product-data') . '</span>' : '<span style="color: red;">✗ ' . esc_html__('No', 'dp-product-data') . '</span>') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Current Log Level', 'dp-product-data') . '</th><td>' . esc_html(ucfirst($current_level)) . '</td></tr>';
        echo '</table>';
        
        // Log files
        echo '<h3>' . esc_html__('Log Files', 'dp-product-data') . '</h3>';
        $log_files = DP_Product_Data_Logger::get_log_files();
        
        if (empty($log_files)) {
            echo '<p>' . esc_html__('No log files found.', 'dp-product-data') . '</p>';
        } else {
            echo '<table class="widefat fixed striped">';
            echo '<thead><tr><th>' . esc_html__('Date', 'dp-product-data') . '</th><th>' . esc_html__('File', 'dp-product-data') . '</th><th>' . esc_html__('Size', 'dp-product-data') . '</th><th>' . esc_html__('Modified', 'dp-product-data') . '</th><th>' . esc_html__('Actions', 'dp-product-data') . '</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($log_files as $log_file) {
                $size = size_format($log_file['size']);
                $modified = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $log_file['modified']);
                $view_url = add_query_arg(array('page' => 'dp-product-data-feeds', 'post_type' => 'product', 'dp_view_log' => $log_file['filename']), admin_url('edit.php'));
                $download_url = add_query_arg(array('page' => 'dp-product-data-feeds', 'post_type' => 'product', 'dp_download_log' => $log_file['filename']), admin_url('edit.php'));
                
                echo '<tr>';
                echo '<td>' . esc_html($log_file['date']) . '</td>';
                echo '<td>' . esc_html($log_file['filename']) . '</td>';
                echo '<td>' . esc_html($size) . '</td>';
                echo '<td>' . esc_html($modified) . '</td>';
                echo '<td>';
                echo '<a href="' . esc_url($view_url) . '" class="button button-small">' . esc_html__('View', 'dp-product-data') . '</a> ';
                echo '<a href="' . esc_url($download_url) . '" class="button button-small">' . esc_html__('Download', 'dp-product-data') . '</a>';
                echo '</td>';
                echo '</tr>';
            }
            
            echo '</tbody>';
            echo '</table>';
        }
        
        // Handle log viewing/downloading
        if (isset($_GET['dp_view_log'])) {
            $filename = sanitize_text_field($_GET['dp_view_log']);
            $content = DP_Product_Data_Logger::get_log_content($filename, 200);
            echo '<h3>' . esc_html__('Log Content:', 'dp-product-data') . ' ' . esc_html($filename) . '</h3>';
            echo '<textarea readonly style="width: 100%; height: 400px; font-family: monospace; font-size: 12px;">' . esc_textarea($content) . '</textarea>';
        }
        
        if (isset($_GET['dp_download_log'])) {
            $filename = sanitize_text_field($_GET['dp_download_log']);
            $log_file = WP_CONTENT_DIR . '/uploads/dp-product-data-logs/' . $filename;
            
            if (file_exists($log_file)) {
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . filesize($log_file));
                readfile($log_file);
                exit;
            }
        }

        // Validation results section
        if (!empty($_GET['dp_validation_result'])) {
            $fid = sanitize_text_field($_GET['dp_validation_result']);
            $result = get_transient('dp_feed_validation_result_' . $fid);
            if ($result) {
                echo '<h2>' . esc_html__('Validation Report', 'dp-product-data') . '</h2>';
                echo '<p><strong>' . esc_html__('Feed:', 'dp-product-data') . '</strong> ' . esc_html($result['feed_name']) . '</p>';
                echo '<p><strong>' . esc_html__('Items checked:', 'dp-product-data') . '</strong> ' . intval($result['count']) . '</p>';
                if (!empty($result['warnings'])) {
                    echo '<table class="widefat fixed striped"><thead><tr><th>' . esc_html__('Warning', 'dp-product-data') . '</th><th>' . esc_html__('Count', 'dp-product-data') . '</th></tr></thead><tbody>';
                    foreach ($result['warnings'] as $w => $c) {
                        echo '<tr><td>' . esc_html($w) . '</td><td>' . intval($c) . '</td></tr>';
                    }
                    echo '</tbody></table>';
                } else {
                    echo '<p>' . esc_html__('No warnings detected.', 'dp-product-data') . '</p>';
                }
            }
        }
        echo '</div>';
	}

    private static function maybe_handle_actions() {
        // Add feed
        if (isset($_POST['dp_add_feed']) && check_admin_referer('dp_add_feed', 'dp_add_feed_nonce')) {
            $name = sanitize_text_field($_POST['dp_feed_name'] ?? '');
            $format = sanitize_text_field($_POST['dp_feed_format'] ?? 'google');
            if ($name !== '' && in_array($format, array('google','bing','csv','tsv'), true)) {
                $feeds = get_option('dp_product_data_feeds', array());
                // Sanitize multiselects
                $sel_cats = isset($_POST['dp_feed_filter_categories']) && is_array($_POST['dp_feed_filter_categories']) ? array_map('sanitize_text_field', $_POST['dp_feed_filter_categories']) : array();
                $sel_tags = isset($_POST['dp_feed_filter_tags']) && is_array($_POST['dp_feed_filter_tags']) ? array_map('sanitize_text_field', $_POST['dp_feed_filter_tags']) : array();

                $feeds[] = array(
                    'id' => uniqid('feed_', true),
                    'name' => $name,
                    'format' => $format,
                    'filters' => array(
                        'categories' => $sel_cats,
                        'tags' => $sel_tags,
                        'in_stock_only' => !empty($_POST['dp_feed_filter_in_stock']) ? 1 : 0,
                    ),
                    'mappings' => array(
                        'include' => isset($_POST['dp_feed_include']) && is_array($_POST['dp_feed_include']) ? array_map('sanitize_text_field', $_POST['dp_feed_include']) : array(),
                    ),
                );
                update_option('dp_product_data_feeds', $feeds, false);
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Feed added.', 'dp-product-data') . '</p></div>'; });
            }
        }
        // Save feed
        if (isset($_POST['dp_save_feed']) && !empty($_POST['dp_feed_id'])) {
            $fid = sanitize_text_field($_POST['dp_feed_id']);
            if (check_admin_referer('dp_save_feed_' . $fid, 'dp_save_feed_nonce')) {
                $feeds = get_option('dp_product_data_feeds', array());
                foreach ($feeds as &$f) {
                    if ($f['id'] === $fid) {
                        $f['name'] = sanitize_text_field($_POST['dp_feed_name'] ?? $f['name']);
                        $f['format'] = sanitize_text_field($_POST['dp_feed_format'] ?? $f['format']);
                        $f['filters']['categories'] = isset($_POST['dp_feed_filter_categories']) && is_array($_POST['dp_feed_filter_categories']) ? array_map('sanitize_text_field', $_POST['dp_feed_filter_categories']) : array();
                        $f['filters']['tags'] = isset($_POST['dp_feed_filter_tags']) && is_array($_POST['dp_feed_filter_tags']) ? array_map('sanitize_text_field', $_POST['dp_feed_filter_tags']) : array();
                        $f['filters']['in_stock_only'] = !empty($_POST['dp_feed_filter_in_stock']) ? 1 : 0;
                        $f['mappings']['include'] = isset($_POST['dp_feed_include']) && is_array($_POST['dp_feed_include']) ? array_map('sanitize_text_field', $_POST['dp_feed_include']) : array();
                        break;
                    }
                }
                update_option('dp_product_data_feeds', $feeds, false);
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Feed saved.', 'dp-product-data') . '</p></div>'; });
            }
        }
        // Delete feed
        if (isset($_GET['dp_delete_feed'])) {
            $feed_id = sanitize_text_field($_GET['dp_delete_feed']);
            if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dp_delete_feed_' . $feed_id)) {
                $feeds = get_option('dp_product_data_feeds', array());
                $feeds = array_values(array_filter($feeds, function($f) use ($feed_id){ return $f['id'] !== $feed_id; }));
                update_option('dp_product_data_feeds', $feeds, false);
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Feed deleted.', 'dp-product-data') . '</p></div>'; });
            }
        }
        // Regenerate cache
        if (isset($_GET['dp_regen_feed'])) {
            $feed_id = sanitize_text_field($_GET['dp_regen_feed']);
            if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dp_regen_feed_' . $feed_id)) {
                if (class_exists('DP_Product_Data_Feed_Cache')) {
                    DP_Product_Data_Feed_Cache::purge($feed_id);
                }
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Feed cache cleared.', 'dp-product-data') . '</p></div>'; });
            }
        }
        // Regenerate all caches
        if (isset($_GET['dp_regen_all'])) {
            if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dp_regen_all')) {
                if (class_exists('DP_Product_Data_Feed_Cache')) { DP_Product_Data_Feed_Cache::purge(); }
                add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('All feed caches cleared.', 'dp-product-data') . '</p></div>'; });
            }
        }
        // Save structured title settings
        if (isset($_POST['dp_save_structured_title_settings']) && check_admin_referer('dp_save_structured_title_settings', 'dp_structured_title_settings_nonce')) {
            $whitelist_attrs = isset($_POST['dp_structured_title_whitelist']) && is_array($_POST['dp_structured_title_whitelist']) ? array_map('sanitize_text_field', $_POST['dp_structured_title_whitelist']) : array();
            update_option('dp_product_data_structured_title_settings', array('whitelist_attributes' => $whitelist_attrs), false);
            add_action('admin_notices', function(){ echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Structured title settings saved.', 'dp-product-data') . '</p></div>'; });
        }
        if (isset($_GET['dp_validate_feed'])) {
            $fid = sanitize_text_field($_GET['dp_validate_feed']);
            if (wp_verify_nonce($_GET['_wpnonce'] ?? '', 'dp_validate_feed_' . $fid)) {
                $feeds = get_option('dp_product_data_feeds', array());
                $feed = null; foreach ($feeds as $f) { if ($f['id'] === $fid) { $feed = $f; break; } }
                if ($feed) {
                    $args = DP_Product_Data_Feed_Product_Query::args_from_feed($feed);
                    $products = DP_Product_Data_Feed_Product_Query::get_products($args);
                    $warnings = array(); $count = 0;
                    foreach ($products as $product) {
                        $item = DP_Product_Data_Feed_Product_Query::get_product_data($product);
                        $count++;
                        foreach (self::validate_item($item) as $w) { isset($warnings[$w]) ? $warnings[$w]++ : $warnings[$w]=1; }
                        if ($count >= 200) break; // limit runtime
                    }
                    set_transient('dp_feed_validation_result_' . $fid, array('feed_name'=>$feed['name'],'count'=>$count,'warnings'=>$warnings), 10 * MINUTE_IN_SECONDS);
                    wp_safe_redirect(add_query_arg(array('page'=>'dp-product-data-feeds','post_type'=>'product','dp_validation_result'=>$fid), admin_url('edit.php')));
                    exit;
                }
            }
        }
    }

    public static function feed_url($feed) {
        $base = home_url('/wp-json/dp-product-data/v1/feed/');
        $path = $feed['format'] === 'csv' ? 'csv' : ($feed['format'] === 'tsv' ? 'tsv' : ($feed['format'] === 'bing' ? 'bing' : 'google'));
        return add_query_arg('feed_id', rawurlencode($feed['id']), trailingslashit($base) . $path);
    }

    private static function validate_item($item) {
        $warn = array();
        if (empty($item['title'])) { $warn[] = 'Missing title'; }
        if (empty($item['link'])) { $warn[] = 'Missing link'; }
        if (empty($item['image'])) { $warn[] = 'Missing image_link'; }
        if (empty($item['price']) || empty($item['currency'])) { $warn[] = 'Missing price or currency'; }
        if (empty($item['brand']) && empty($item['gtin']) && empty($item['mpn'])) { $warn[] = 'Missing identifiers: brand or gtin or mpn'; }
        if (!empty($item['size_system']) && empty($item['size'])) { $warn[] = 'Size system present but size empty'; }
        if (empty($item['gender'])) { $warn[] = 'Gender missing (recommended for apparel)'; }
        if (empty($item['age_group'])) { $warn[] = 'Age group missing (recommended for apparel)'; }
        return $warn;
    }
}


