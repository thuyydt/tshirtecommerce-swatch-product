<?php
/**
 * Uninstall TshirtEcommerce Swatch Product
 * 
 * This file is executed when the plugin is deleted through the WordPress admin.
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('tshirt_swatch_version');

// Clean up any transients if we were using them
delete_transient('tshirt_swatch_colors_cache');

// Remove any custom database tables if we had created them
// (This plugin doesn't create tables, but keeping this as an example)

// Clear any cached data
if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
}
