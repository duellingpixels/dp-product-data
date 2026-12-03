<?php
// Minimal test bootstrap to run isolated unit-like checks without full WP test suite.
// Usage: php tests/run.php

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__, 5) . '/');
}

require_once ABSPATH . 'wp-load.php';


