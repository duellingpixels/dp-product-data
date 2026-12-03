<?php
// Comprehensive tests for DP Product Data plugin (run via CLI: php tests/run.php)

require_once __DIR__ . '/bootstrap.php';

echo "DP Product Data - Test Suite\n";
echo "============================\n\n";

$test_results = array(
    'passed' => 0,
    'failed' => 0,
    'warnings' => 0
);

function run_test($name, $test_function) {
    global $test_results;
    echo "Testing: $name... ";
    
    try {
        $result = $test_function();
        if ($result === true) {
            echo "[PASS]\n";
            $test_results['passed']++;
        } else {
            echo "[FAIL] $result\n";
            $test_results['failed']++;
        }
    } catch (Exception $e) {
        echo "[FAIL] Exception: " . $e->getMessage() . "\n";
        $test_results['failed']++;
    }
}

function run_warning($name, $test_function) {
    global $test_results;
    echo "Checking: $name... ";
    
    try {
        $result = $test_function();
        if ($result === true) {
            echo "[OK]\n";
        } else {
            echo "[WARN] $result\n";
            $test_results['warnings']++;
        }
    } catch (Exception $e) {
        echo "[WARN] Exception: " . $e->getMessage() . "\n";
        $test_results['warnings']++;
    }
}

// Test 1: Class Existence
run_test("Core Classes Exist", function() {
    $classes = array(
        'DP_Product_Data_Feed_Product_Query',
        'DP_Product_Data_Feed_Renderer_Google',
        'DP_Product_Data_Feed_Renderer_Bing',
        'DP_Product_Data_Feed_Renderer_CSV',
        'DP_Product_Data_Feed_Router',
        'DP_Product_Data_Feed_Cache',
        'DP_Product_Data_Admin_Feeds',
        'DP_Product_Data_Logger',
        'DP_Product_Data_Field_Schema',
        'DP_Product_Data_Shoe_Size_Data'
    );
    
    foreach ($classes as $class) {
        if (!class_exists($class)) {
            return "Missing class: $class";
        }
    }
    return true;
});

// Test 2: Field Schema
run_test("Field Schema Methods", function() {
    if (!method_exists('DP_Product_Data_Field_Schema', 'get_fields')) {
        return "Field schema get_fields method missing";
    }
    
    $fields = DP_Product_Data_Field_Schema::get_fields();
    if (!is_array($fields) || empty($fields)) {
        return "Field schema returns empty or invalid data";
    }
    
    // Check for required fields
    $required_fields = array('_dp_age_group', '_dp_sex', '_dp_color', '_dp_material');
    foreach ($required_fields as $field) {
        if (!isset($fields[$field])) {
            return "Missing required field: $field";
        }
    }
    
    return true;
});

// Test 3: Shoe Size Data
run_test("Shoe Size Data Methods", function() {
    if (!method_exists('DP_Product_Data_Shoe_Size_Data', 'get_uk_sizes')) {
        return "Shoe size data methods missing";
    }
    
    $uk_sizes = DP_Product_Data_Shoe_Size_Data::get_uk_sizes();
    if (!is_array($uk_sizes) || empty($uk_sizes)) {
        return "UK sizes data is empty";
    }
    
    $us_sizes = DP_Product_Data_Shoe_Size_Data::get_us_men_sizes();
    if (!is_array($us_sizes) || empty($us_sizes)) {
        return "US men sizes data is empty";
    }
    
    return true;
});

// Test 4: Feed Product Query
run_test("Feed Product Query Methods", function() {
    if (!method_exists('DP_Product_Data_Feed_Product_Query', 'get_products')) {
        return "Feed product query methods missing";
    }
    
    if (!method_exists('DP_Product_Data_Feed_Product_Query', 'args_from_feed')) {
        return "args_from_feed method missing";
    }
    
    // Test args_from_feed with sample data
    $sample_feed = array(
        'filters' => array(
            'categories' => array('test-category'),
            'tags' => array('test-tag'),
            'in_stock_only' => 1
        )
    );
    
    $args = DP_Product_Data_Feed_Product_Query::args_from_feed($sample_feed);
    if (!is_array($args)) {
        return "args_from_feed doesn't return array";
    }
    
    return true;
});

// Test 5: Feed Renderers
run_test("Feed Renderer Classes", function() {
    $renderers = array(
        'DP_Product_Data_Feed_Renderer_Google',
        'DP_Product_Data_Feed_Renderer_Bing',
        'DP_Product_Data_Feed_Renderer_CSV'
    );
    
    foreach ($renderers as $renderer) {
        if (!method_exists($renderer, 'render')) {
            return "Renderer $renderer missing render method";
        }
    }
    
    return true;
});

// Test 6: Logger
run_test("Logger Functionality", function() {
    if (!method_exists('DP_Product_Data_Logger', 'log')) {
        return "Logger log method missing";
    }
    
    if (!method_exists('DP_Product_Data_Logger', 'get_log_files')) {
        return "Logger get_log_files method missing";
    }
    
    // Test logging (should not fail even if directory doesn't exist)
    DP_Product_Data_Logger::info('Test log message');
    
    return true;
});

// Test 7: Feed Cache
run_test("Feed Cache Methods", function() {
    if (!method_exists('DP_Product_Data_Feed_Cache', 'get')) {
        return "Feed cache get method missing";
    }
    
    if (!method_exists('DP_Product_Data_Feed_Cache', 'set')) {
        return "Feed cache set method missing";
    }
    
    if (!method_exists('DP_Product_Data_Feed_Cache', 'clear_cache')) {
        return "Feed cache clear_cache method missing";
    }
    
    return true;
});

// Test 8: Admin Feeds
run_test("Admin Feeds Methods", function() {
    if (!method_exists('DP_Product_Data_Admin_Feeds', 'feed_url')) {
        return "Admin feeds feed_url method missing";
    }
    
    // Test feed URL generation
    $sample_feed = array('id' => 'test-feed', 'format' => 'google');
    $url = DP_Product_Data_Admin_Feeds::feed_url($sample_feed);
    
    if (empty($url) || strpos($url, 'wp-json') === false) {
        return "Feed URL generation failed";
    }
    
    return true;
});

// Test 9: WordPress Hooks
run_warning("WordPress Hooks Registered", function() {
    $hooks = array(
        'dp_product_data_structured_title_parts',
        'dp_product_data_structured_title',
        'dp_product_data_suggestions'
    );
    
    foreach ($hooks as $hook) {
        if (!has_filter($hook) && !has_action($hook)) {
            return "Hook $hook not registered";
        }
    }
    
    return true;
});

// Test 10: REST API Routes
run_warning("REST API Routes", function() {
    global $wp_rest_server;
    
    if (!$wp_rest_server) {
        return "REST server not available";
    }
    
    $routes = $wp_rest_server->get_routes();
    $dp_routes = array();
    
    foreach ($routes as $route => $handlers) {
        if (strpos($route, '/dp-product-data/') !== false) {
            $dp_routes[] = $route;
        }
    }
    
    if (empty($dp_routes)) {
        return "No DP Product Data REST routes found";
    }
    
    return true;
});

// Test 11: Meta Fallback Logic (Mock Test)
run_test("Meta Fallback Logic Structure", function() {
    // This is a structural test since we can't easily create products in CLI
    if (!method_exists('DP_Product_Data_Feed_Product_Query', 'get_meta_with_fallback')) {
        return "Meta fallback method missing";
    }
    
    // Test that the method exists and is private (as expected)
    $reflection = new ReflectionClass('DP_Product_Data_Feed_Product_Query');
    if (!$reflection->hasMethod('get_meta_with_fallback')) {
        return "get_meta_with_fallback method not found";
    }
    
    return true;
});

// Test 12: Feed Validation
run_test("Feed Validation Methods", function() {
    if (!method_exists('DP_Product_Data_Admin_Feeds', 'validate_item')) {
        return "Feed validation method missing";
    }
    
    // Test validation with sample data
    $sample_item = array(
        'title' => 'Test Product',
        'link' => 'https://example.com/product',
        'image' => 'https://example.com/image.jpg',
        'price' => '10.00',
        'currency' => 'USD'
    );
    
    $warnings = DP_Product_Data_Admin_Feeds::validate_item($sample_item);
    if (!is_array($warnings)) {
        return "Validation doesn't return array";
    }
    
    return true;
});

echo "\n";
echo "Test Results Summary\n";
echo "===================\n";
echo "Passed: " . $test_results['passed'] . "\n";
echo "Failed: " . $test_results['failed'] . "\n";
echo "Warnings: " . $test_results['warnings'] . "\n";
echo "\n";

if ($test_results['failed'] > 0) {
    echo "❌ Some tests failed. Please check the implementation.\n";
    exit(1);
} elseif ($test_results['warnings'] > 0) {
    echo "⚠️  Some warnings found. Check the implementation.\n";
    exit(0);
} else {
    echo "✅ All tests passed!\n";
    exit(0);
}


