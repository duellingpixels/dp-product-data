<?php
/**
 * Logger Class
 *
 * Handles logging for debugging and error tracking
 *
 * @package DP_Product_Data
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class DP_Product_Data_Logger {

    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';

    /**
     * Log directory
     */
    private static $log_dir;

    /**
     * Initialize the logger
     */
    public static function init() {
        self::$log_dir = WP_CONTENT_DIR . '/uploads/dp-product-data-logs/';
        
        // Create log directory if it doesn't exist and we have permission
        if (!file_exists(self::$log_dir)) {
            if (wp_mkdir_p(self::$log_dir)) {
                self::protect_log_directory();
            } else {
                // If we can't create the directory, disable logging
                add_action('admin_notices', array(__CLASS__, 'log_directory_error_notice'));
                return;
            }
        }
    }

    /**
     * Protect log directory with .htaccess
     */
    private static function protect_log_directory() {
        $htaccess_file = self::$log_dir . '.htaccess';
        
        if (!file_exists($htaccess_file)) {
            $htaccess_content = "Order deny,allow\nDeny from all\n";
            file_put_contents($htaccess_file, $htaccess_content);
        }
    }

    /**
     * Log a message
     */
    public static function log($message, $level = self::LEVEL_INFO, $context = array()) {
        if (!self::should_log($level)) {
            return;
        }

        // Check if log directory exists
        if (!file_exists(self::$log_dir)) {
            return;
        }

        $timestamp = current_time('Y-m-d H:i:s');
        $context_str = !empty($context) ? ' ' . wp_json_encode($context) : '';
        $log_entry = sprintf('[%s] %s: %s%s' . PHP_EOL, $timestamp, strtoupper($level), $message, $context_str);

        // Write to file
        $log_file = self::$log_dir . 'dp-product-data-' . current_time('Y-m-d') . '.log';
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);

        // Also write to WordPress debug log if enabled
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log('[DP Product Data] ' . $log_entry);
        }
    }

    /**
     * Log debug message
     */
    public static function debug($message, $context = array()) {
        self::log($message, self::LEVEL_DEBUG, $context);
    }

    /**
     * Log info message
     */
    public static function info($message, $context = array()) {
        self::log($message, self::LEVEL_INFO, $context);
    }

    /**
     * Log warning message
     */
    public static function warning($message, $context = array()) {
        self::log($message, self::LEVEL_WARNING, $context);
    }

    /**
     * Log error message
     */
    public static function error($message, $context = array()) {
        self::log($message, self::LEVEL_ERROR, $context);
    }

    /**
     * Check if we should log at this level
     */
    private static function should_log($level) {
        $log_levels = array(
            self::LEVEL_DEBUG => 0,
            self::LEVEL_INFO => 1,
            self::LEVEL_WARNING => 2,
            self::LEVEL_ERROR => 3,
        );

        $current_level = get_option('dp_product_data_log_level', self::LEVEL_INFO);
        $current_level_value = isset($log_levels[$current_level]) ? $log_levels[$current_level] : 1;
        $message_level_value = isset($log_levels[$level]) ? $log_levels[$level] : 1;

        return $message_level_value >= $current_level_value;
    }

    /**
     * Get log files
     */
    public static function get_log_files() {
        if (!file_exists(self::$log_dir)) {
            return array();
        }

        $files = glob(self::$log_dir . 'dp-product-data-*.log');
        $log_files = array();

        foreach ($files as $file) {
            $filename = basename($file);
            $date = str_replace(array('dp-product-data-', '.log'), '', $filename);
            $log_files[] = array(
                'filename' => $filename,
                'date' => $date,
                'path' => $file,
                'size' => filesize($file),
                'modified' => filemtime($file),
            );
        }

        // Sort by date descending
        usort($log_files, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return $log_files;
    }

    /**
     * Get log content
     */
    public static function get_log_content($filename, $lines = 100) {
        $log_file = self::$log_dir . $filename;
        
        if (!file_exists($log_file)) {
            return '';
        }

        $content = file_get_contents($log_file);
        $log_lines = explode("\n", $content);
        
        // Get last N lines
        $log_lines = array_slice($log_lines, -$lines);
        
        return implode("\n", $log_lines);
    }

    /**
     * Clear old log files
     */
    public static function clear_old_logs($days = 30) {
        $log_files = self::get_log_files();
        $cutoff_time = time() - ($days * DAY_IN_SECONDS);
        
        foreach ($log_files as $log_file) {
            if ($log_file['modified'] < $cutoff_time) {
                unlink($log_file['path']);
                self::info('Cleared old log file: ' . $log_file['filename']);
            }
        }
    }

    /**
     * Log feed generation
     */
    public static function log_feed_generation($feed_id, $status, $message = '', $context = array()) {
        $context['feed_id'] = $feed_id;
        $context['status'] = $status;
        
        if ($status === 'success') {
            self::info('Feed generated successfully: ' . $message, $context);
        } elseif ($status === 'error') {
            self::error('Feed generation failed: ' . $message, $context);
        } else {
            self::info('Feed generation: ' . $message, $context);
        }
    }

    /**
     * Log product meta save
     */
    public static function log_product_meta_save($product_id, $meta_key, $old_value, $new_value) {
        self::debug('Product meta saved', array(
            'product_id' => $product_id,
            'meta_key' => $meta_key,
            'old_value' => $old_value,
            'new_value' => $new_value,
        ));
    }

    /**
     * Log field validation errors
     */
    public static function log_validation_error($field_key, $value, $error_message) {
        self::warning('Field validation error', array(
            'field_key' => $field_key,
            'value' => $value,
            'error' => $error_message,
        ));
    }

    /**
     * Get log level options for admin
     */
    public static function get_log_level_options() {
        return array(
            self::LEVEL_DEBUG => __('Debug (All messages)', 'dp-product-data'),
            self::LEVEL_INFO => __('Info (Info, Warning, Error)', 'dp-product-data'),
            self::LEVEL_WARNING => __('Warning (Warning, Error)', 'dp-product-data'),
            self::LEVEL_ERROR => __('Error (Error only)', 'dp-product-data'),
        );
    }

    /**
     * Set log level
     */
    public static function set_log_level($level) {
        $valid_levels = array_keys(self::get_log_level_options());
        
        if (in_array($level, $valid_levels)) {
            update_option('dp_product_data_log_level', $level);
            self::info('Log level changed to: ' . $level);
            return true;
        }
        
        return false;
    }

    /**
     * Get current log level
     */
    public static function get_log_level() {
        return get_option('dp_product_data_log_level', self::LEVEL_INFO);
    }

    /**
     * Log directory error notice
     */
    public static function log_directory_error_notice() {
        echo '<div class="notice notice-warning"><p>';
        echo __('DP Product Data: Unable to create log directory. Logging is disabled.', 'dp-product-data');
        echo '</p></div>';
    }
}
