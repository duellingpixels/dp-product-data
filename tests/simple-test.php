<?php
// Simple unit tests for DP Product Data plugin (run via CLI: php tests/simple-test.php)

echo "DP Product Data - Simple Test Suite\n";
echo "===================================\n\n";

// Mock WordPress functions for testing
if (!function_exists('__')) {
    function __($text, $domain = '') { return $text; }
}

if (!function_exists('esc_html')) {
    function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
}

// Test results
$passed = 0;
$failed = 0;

function test($name, $condition) {
    global $passed, $failed;
    echo "Testing: $name... ";
    if ($condition) {
        echo "[PASS]\n";
        $passed++;
    } else {
        echo "[FAIL]\n";
        $failed++;
    }
}

// Test 1: Check if main plugin file exists
test("Main plugin file exists", file_exists(__DIR__ . '/../dp-product-data.php'));

// Test 2: Check if includes directory exists
test("Includes directory exists", is_dir(__DIR__ . '/../includes'));

// Test 3: Check if key class files exist
$class_files = array(
    'class-field-schema.php',
    'class-shoe-size-data.php',
    'class-feed-product-query.php',
    'class-feed-renderer-google.php',
    'class-feed-renderer-bing.php',
    'class-feed-renderer-csv.php',
    'class-feed-router.php',
    'class-feed-cache.php',
    'class-admin-feeds.php',
    'class-logger.php'
);

foreach ($class_files as $file) {
    test("Class file exists: $file", file_exists(__DIR__ . '/../includes/' . $file));
}

// Test 4: Check if assets directory exists
test("Assets directory exists", is_dir(__DIR__ . '/../assets'));

// Test 5: Check if asset files exist
$asset_files = array('admin.js', 'admin.css');
foreach ($asset_files as $file) {
    test("Asset file exists: $file", file_exists(__DIR__ . '/../assets/' . $file));
}

// Test 6: Check if README exists
test("README file exists", file_exists(__DIR__ . '/../readme.txt'));

// Test 7: Check plugin header in main file
$main_file = file_get_contents(__DIR__ . '/../dp-product-data.php');
test("Plugin header present", strpos($main_file, 'Plugin Name: DP Product Data') !== false);

// Test 8: Check version constant
test("Version constant defined", strpos($main_file, "define('DP_PRODUCT_DATA_VERSION'") !== false);

echo "\n";
echo "Test Results Summary\n";
echo "===================\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "\n";

if ($failed > 0) {
    echo "❌ Some tests failed.\n";
    exit(1);
} else {
    echo "✅ All tests passed!\n";
    exit(0);
}
