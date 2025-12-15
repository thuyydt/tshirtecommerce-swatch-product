<?php
/**
 * Plugin Name: TshirtEcommerce Swatch Product
 * Plugin URI: https://github.com/thuyydt/tshirtecommerce-swatch-product
 * Description: Shows tshirtecommerce color swatches for each product on WooCommerce product lists with ability to pass color hex to designer tool. Supports configurable hook positions for flexible placement. Now with full Elementor compatibility, CSS order control, dynamic image switching feature, extended swatch sizes, and device-specific maximum visible colors (separate settings for desktop and mobile).
 * Version: 1.5.7
 * Author: phinq1910
 * Author URI: https://github.com/thuydt
 * License: GPL2
 * Requires Plugins: woocommerce, tshirtecommerce
 * WC requires at least: 3.3
 * WC tested up to: 8.0
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TSHIRT_SWATCH_VERSION', '1.5.7');
define('TSHIRT_SWATCH_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TSHIRT_SWATCH_PLUGIN_URL', plugin_dir_url(__FILE__));

class TshirtEcommerce_Swatch_Product {

    /**
     * Track added hooks to prevent duplicates
     */
    private $added_hooks = array();
    
    /**
     * Track rendered products for this page load to prevent duplicates
     */
    private static $rendered_products = array();

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'check_dependencies'));
        add_action('before_woocommerce_init', array($this, 'declare_hpos_compatibility'));
    }

    /**
     * Declare HPOS compatibility
     */
    public function declare_hpos_compatibility() {
        if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Load admin functionality
        if (is_admin()) {
            $admin_file = TSHIRT_SWATCH_PLUGIN_DIR . 'includes/admin.php';
            if (file_exists($admin_file)) {
                require_once $admin_file;
            } else {
                // Log error for debugging
                error_log('TshirtSwatch Error: Admin file not found at: ' . $admin_file);
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>';
                    echo 'TshirtEcommerce Swatch Product: Admin file is missing. Please reinstall the plugin.';
                    echo '</p></div>';
                });
            }
        }
        
        // Migrate old settings to new unified setting
        $this->migrate_old_settings();
        
        // Hook into WooCommerce product list actions
        $options = get_option('tshirt_swatch_options');
        
        // Get the unified hook setting
        $hook = isset($options['hook_position']) ? $options['hook_position'] : 'woocommerce_after_shop_loop_item_title';
        
        // Add the hook only once for all contexts (shop, category, archive)
        if ((!isset($options['show_on_shop']) || $options['show_on_shop']) || 
            (!isset($options['show_on_category']) || $options['show_on_category'])) {
            $this->add_swatch_hook($hook, 'unified');
        }
        
        // Add Elementor compatibility
        $this->init_elementor_compatibility();
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Ajax handler for color selection
        add_action('wp_ajax_tshirt_swatch_select_color', array($this, 'ajax_select_color'));
        add_action('wp_ajax_nopriv_tshirt_swatch_select_color', array($this, 'ajax_select_color'));
        
        // Ajax handler for getting images (without redirect)
        add_action('wp_ajax_tshirt_swatch_get_images', array($this, 'ajax_get_images'));
        add_action('wp_ajax_nopriv_tshirt_swatch_get_images', array($this, 'ajax_get_images'));
        
        // Ajax handler for getting images without redirect
        add_action('wp_ajax_tshirt_swatch_get_images', array($this, 'ajax_get_images'));
        add_action('wp_ajax_nopriv_tshirt_swatch_get_images', array($this, 'ajax_get_images'));
        
        // Initialize image replacement if enabled
        $this->init_image_replacement();
    }

    /**
     * Migrate old separate hook settings to the new unified setting
     */
    private function migrate_old_settings() {
        $options = get_option('tshirt_swatch_options');
        
        // Only migrate if the new setting doesn't exist but old ones do
        if (!isset($options['hook_position']) && (isset($options['shop_hook']) || isset($options['category_hook']))) {
            // Priority: shop_hook first, then category_hook as fallback
            $unified_hook = 'woocommerce_after_shop_loop_item_title'; // default
            
            if (isset($options['shop_hook'])) {
                $unified_hook = $options['shop_hook'];
            } elseif (isset($options['category_hook'])) {
                $unified_hook = $options['category_hook'];
            }
            
            // Set the new unified setting
            $options['hook_position'] = $unified_hook;
            
            // Remove old settings
            unset($options['shop_hook']);
            unset($options['category_hook']);
            
            // Save the updated options
            update_option('tshirt_swatch_options', $options);
        }
    }

    /**
     * Initialize Elementor compatibility
     */
    private function init_elementor_compatibility() {
        // Check if Elementor is active
        if (!did_action('elementor/loaded')) {
            return;
        }

        // Add Elementor-specific hooks
        add_action('elementor/frontend/after_enqueue_scripts', array($this, 'enqueue_elementor_scripts'));
        
        // Hook into Elementor widget rendering
        add_action('elementor/widget/before_render_content', array($this, 'elementor_widget_before_render'));
        add_action('elementor/widget/after_render_content', array($this, 'elementor_widget_after_render'));
        
        // Hook into Elementor AJAX requests
        add_action('wp_ajax_elementor_render_widget', array($this, 'elementor_ajax_render_widget'));
        add_action('wp_ajax_nopriv_elementor_render_widget', array($this, 'elementor_ajax_render_widget'));

        // Support for Elementor Pro's dynamic content
        if (class_exists('\ElementorPro\Modules\QueryControl\Module')) {
            add_action('elementor/query/query_results', array($this, 'elementor_query_results'), 10, 2);
        }

        // Add scripts to footer on Elementor pages
        add_action('wp_footer', array($this, 'elementor_footer_scripts'), 999);
    }

    /**
     * Check if required dependencies are active
     */
    public function check_dependencies() {
        $missing_plugins = array();

        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            $missing_plugins[] = 'WooCommerce';
        }

        // Check if TshirtEcommerce is active
        if (!defined('TSHIRTECOMMERCE_ROOT') && !file_exists(ABSPATH . 'tshirtecommerce/')) {
            $missing_plugins[] = 'TshirtEcommerce';
        }

        if (!empty($missing_plugins)) {
            add_action('admin_notices', function() use ($missing_plugins) {
                echo '<div class="notice notice-error"><p>';
                echo 'TshirtEcommerce Swatch Product requires the following plugins to be active: ';
                echo implode(', ', $missing_plugins);
                echo '</p></div>';
            });
            return;
        }
    }

    /**
     * Initialize image replacement functionality
     */
    private function init_image_replacement() {
        $options = get_option('tshirt_swatch_options');
        
        // Only initialize if image replacement is enabled
        if (isset($options['replace_wc_images']) && $options['replace_wc_images']) {
            // Add CSS and JavaScript for dynamic image replacement
            add_action('wp_head', array($this, 'add_image_replacement_css'));
            
            // Store original WooCommerce images for restoration
            add_action('wp_footer', array($this, 'store_original_wc_images'));
        }
    }

    /**
     * Add swatch hook based on the selected hook type
     */
    private function add_swatch_hook($hook, $type) {
        // Check if this exact hook has already been added
        if (in_array($hook, $this->added_hooks)) {
            return;
        }
        
        $options = get_option('tshirt_swatch_options');
        $priority = isset($options['hook_priority']) ? intval($options['hook_priority']) : 15;
        
        // Handle the "Before Product Title" case differently
        if ($hook === 'woocommerce_before_shop_loop_item_title') {
            // Instead of creating a custom hook, use the existing title hook with higher priority
            // This ensures it runs before the title (which is usually priority 10)
            add_action('woocommerce_shop_loop_item_title', array($this, 'display_color_swatches'), 5);
        } elseif ($hook === 'woocommerce_shop_loop_item_title') {
            // For title replacement, we need to remove the original title and add our content
            remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
            add_action($hook, array($this, 'display_title_with_swatches'), 10);
        } else {
            // For other hooks, just add the swatches
            add_action($hook, array($this, 'display_color_swatches'), $priority);
        }
        
        // Track that we've added this hook
        $this->added_hooks[] = $hook;
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        // Check if we should enqueue based on context
        $should_enqueue = false;
        
        // Standard WooCommerce pages
        if (is_shop() || is_product_category() || is_product_tag()) {
            $should_enqueue = true;
        }
        
        // Elementor context
        if (did_action('elementor/loaded')) {
            // Always enqueue on Elementor pages that might contain products
            if (is_page() || is_single() || is_front_page() || is_home()) {
                $should_enqueue = true;
            }
            
            // Check if current page is built with Elementor
            if (class_exists('\Elementor\Plugin')) {
                $elementor_instance = \Elementor\Plugin::instance();
                if ($elementor_instance && $elementor_instance->documents && $elementor_instance->documents->get_current()) {
                    $should_enqueue = true;
                }
            }
        }
        
        if ($should_enqueue) {
            wp_enqueue_style('tshirt-swatch-style', TSHIRT_SWATCH_PLUGIN_URL . 'assets/css/swatch-style.css', array(), TSHIRT_SWATCH_VERSION);
            wp_enqueue_script('tshirt-swatch-script', TSHIRT_SWATCH_PLUGIN_URL . 'assets/js/swatch-script.js', array('jquery'), TSHIRT_SWATCH_VERSION, true);
            
            // Get current options for JavaScript
            $options = get_option('tshirt_swatch_options');
            
            wp_localize_script('tshirt-swatch-script', 'tshirt_swatch_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tshirt_swatch_nonce'),
                'designer_url' => $this->get_designer_url(),
                'image_replacement_enabled' => isset($options['replace_wc_images']) && $options['replace_wc_images']
            ));
        }
    }

    /**
     * Enqueue scripts specifically for Elementor
     */
    public function enqueue_elementor_scripts() {
        wp_enqueue_style('tshirt-swatch-style', TSHIRT_SWATCH_PLUGIN_URL . 'assets/css/swatch-style.css', array(), TSHIRT_SWATCH_VERSION);
        wp_enqueue_script('tshirt-swatch-script', TSHIRT_SWATCH_PLUGIN_URL . 'assets/js/swatch-script.js', array('jquery'), TSHIRT_SWATCH_VERSION, true);
        
        wp_localize_script('tshirt-swatch-script', 'tshirt_swatch_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tshirt_swatch_nonce'),
            'designer_url' => $this->get_designer_url()
        ));
    }

    /**
     * Get the designer tool URL
     */
    private function get_designer_url() {
        $opt_val = get_option('online_designer');
        $designer_url = home_url('/tshirtecommerce/design.php');
        
        if (!empty($opt_val['url'])) {
            $designer_url = $opt_val['url'];
        }
        
        return $designer_url;
    }

    /**
     * Get colors from tshirtecommerce product data
     */
    private function get_tshirt_colors($wc_product_id) {
        // Get tshirtecommerce product ID from WooCommerce product
        $tshirt_product_id = $this->get_tshirt_product_id($wc_product_id);
        
        if (!$tshirt_product_id) {
            return array();
        }

        // Load products data
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return array();
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return array();
        }

        // Find the specific product by ID
        $product_data = null;
        foreach ($products_data['products'] as $product) {
            if (isset($product['id']) && $product['id'] == $tshirt_product_id) {
                $product_data = $product;
                break;
            }
        }

        if (!$product_data || !isset($product_data['design'])) {
            return array();
        }

        $design = $product_data['design'];
        $colors = array();

        // Extract colors from design data
        if (isset($design['color_hex']) && isset($design['color_title'])) {
            $color_hexs = $design['color_hex'];
            $color_titles = $design['color_title'];

            // Make sure both arrays have the same length
            $count = min(count($color_hexs), count($color_titles));

            for ($i = 0; $i < $count; $i++) {
                $hex = $color_hexs[$i];
                $title = $color_titles[$i];

                // Skip empty colors
                if (empty($hex) || empty($title)) {
                    continue;
                }

                $colors[] = array(
                    'hex' => $hex,
                    'title' => $title
                );
            }
        }

        return $colors;
    }

    /**
     * Get tshirtecommerce product ID from WooCommerce product
     */
    private function get_tshirt_product_id($wc_product_id) {
        // Try to get from product meta first
        $tshirt_id = get_post_meta($wc_product_id, '_tshirtecommerce_product_id', true);
        
        if ($tshirt_id) {
            return $tshirt_id;
        }

        $wc_productdata_options = get_post_meta($wc_product_id, 'wc_productdata_options', true);
        if (!empty($wc_productdata_options['_product_id'])) {
            $tshirt_id = $wc_productdata_options['_product_id'];
            return $tshirt_id;
        }

        // Fallback: try to match by SKU
        $wc_product = wc_get_product($wc_product_id);
        if (!$wc_product) {
            return null;
        }

        $sku = $wc_product->get_sku();
        if (!$sku) {
            return null;
        }

        // Load products data and find by SKU
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return null;
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return null;
        }

        foreach ($products_data['products'] as $product) {
            if (isset($product['sku']) && $product['sku'] == $sku) {
                $found_id = isset($product['id']) ? $product['id'] : null;
                return $found_id;
            }
        }

        return null;
    }

    /**
     * Display color swatches on product lists
     */
    public function display_color_swatches() {
        global $product;

        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }

        $product_id = $product->get_id();
        $current_hook = current_action();
        
        // Check if we're in an Elementor context
        global $tshirt_swatch_in_elementor_widget;
        $is_elementor_context = $tshirt_swatch_in_elementor_widget || 
                               (function_exists('did_action') && did_action('elementor/loaded'));
        
        // Additional check if Elementor frontend is available
        if (!$is_elementor_context && class_exists('\Elementor\Plugin')) {
            try {
                $elementor_instance = \Elementor\Plugin::instance();
                if ($elementor_instance && isset($elementor_instance->frontend)) {
                    $is_elementor_context = method_exists($elementor_instance->frontend, 'is_builder_mode') && 
                                          $elementor_instance->frontend->is_builder_mode();
                }
            } catch (Exception $e) {
                // Ignore errors, fall back to false
                $is_elementor_context = false;
            }
        }
        
        // Adjust render key to include Elementor context
        $render_key = $product_id . '_' . $current_hook . ($is_elementor_context ? '_elementor' : '');

        // Prevent duplicate rendering for the same product on the same hook
        if (isset(self::$rendered_products[$render_key])) {
            return;
        }

        // Check if product has tshirtecommerce design capability
        if (!$this->is_tshirt_product($product)) {
            return;
        }

        $colors = $this->get_tshirt_colors($product_id);
        
        if (empty($colors)) {
            return;
        }

        // Mark as rendered to prevent duplicates
        self::$rendered_products[$render_key] = true;

        $this->render_color_swatches($colors, $product_id);
    }

    /**
     * Display product title with color swatches (for title replacement hook)
     */
    public function display_title_with_swatches() {
        global $product;

        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }

        // Display the product title first
        echo '<h2 class="woocommerce-loop-product__title">';
        echo '<a href="' . esc_url(get_permalink($product->get_id())) . '">';
        echo get_the_title($product->get_id());
        echo '</a>';
        echo '</h2>';

        // Then display swatches if available
        $this->display_color_swatches();
    }

    /**
     * Check if product is eligible for tshirt design
     */
    private function is_tshirt_product($product) {
        // First check if product has tshirtecommerce product ID
        $tshirt_product_id = $this->get_tshirt_product_id($product->get_id());
        
        if (!$tshirt_product_id) {
            return false;
        }

        // Check if product has custom design capability
        $has_design = get_post_meta($product->get_id(), '_tshirtecommerce_enable', true);
        
        // If no specific meta, assume products with tshirt ID can be designed
        return $has_design !== 'no';
    }

    /**
     * Auto-link WooCommerce products to TshirtEcommerce products by SKU
     */
    public function auto_link_products() {
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return false;
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return false;
        }

        $linked_count = 0;

        // Get all WooCommerce products
        $wc_products = wc_get_products(array(
            'limit' => -1,
            'status' => 'publish'
        ));

        foreach ($wc_products as $wc_product) {
            // Skip if already linked
            if (get_post_meta($wc_product->get_id(), '_tshirtecommerce_product_id', true)) {
                continue;
            }

            $sku = $wc_product->get_sku();
            if (!$sku) {
                continue;
            }

            // Find matching TshirtEcommerce product by SKU
            foreach ($products_data['products'] as $tshirt_product) {
                if (isset($tshirt_product['sku']) && $tshirt_product['sku'] == $sku && isset($tshirt_product['id'])) {
                    // Link the products
                    update_post_meta($wc_product->get_id(), '_tshirtecommerce_product_id', $tshirt_product['id']);
                    $linked_count++;
                    break;
                }
            }
        }

        return $linked_count;
    }

    /**
     * Render color swatches HTML
     */
    private function render_color_swatches($colors, $product_id, $is_single = false) {
        $options = get_option('tshirt_swatch_options');
        $swatch_class = $is_single ? 'tshirt-color-swatches-single' : 'tshirt-color-swatches';
        $size_class = isset($options['swatch_size']) ? 'swatch-size-' . $options['swatch_size'] : 'swatch-size-medium';
        $show_tooltip = !isset($options['show_tooltip']) || $options['show_tooltip'];
        $replace_images = isset($options['replace_wc_images']) && $options['replace_wc_images'];
        
        // Check if we're in Elementor context
        global $tshirt_swatch_in_elementor_widget;
        $elementor_class = '';
        if ($tshirt_swatch_in_elementor_widget || (function_exists('did_action') && did_action('elementor/loaded'))) {
            $elementor_class = 'elementor-compatible';
        }
        
        // Add image replacement class if enabled
        if ($replace_images) {
            $swatch_class .= ' image-replacement-enabled';
        }
        
        // Add hook-specific classes for better positioning
        $hook_class = '';
        if (!$is_single) {
            $current_hook = current_action();
            switch ($current_hook) {
                case 'woocommerce_before_shop_loop_item':
                    $hook_class = 'hook-before-item';
                    break;
                case 'woocommerce_before_shop_loop_item_title':
                    $hook_class = 'hook-before-title';
                    break;
                case 'woocommerce_shop_loop_item_title':
                    $hook_class = 'hook-title-replacement';
                    break;
                case 'woocommerce_after_shop_loop_item_title':
                    $hook_class = 'hook-after-title';
                    break;
                case 'woocommerce_after_shop_loop_item':
                    $hook_class = 'hook-after-item';
                    break;
            }
        }
        
        $classes = trim($swatch_class . ' ' . $size_class . ' ' . $hook_class . ' ' . $elementor_class);
        
        // Get CSS order setting
        $css_order = isset($options['css_order']) && $options['css_order'] !== '' ? intval($options['css_order']) : null;
        $inline_style = '';
        if ($css_order !== null) {
            $inline_style = ' style="order: ' . $css_order . ';"';
        }
        
        // Get all color images for this product if image replacement is enabled
        $color_images_attr = '';
        if ($replace_images) {
            $all_color_images = $this->get_all_color_images($product_id);
            if (!empty($all_color_images)) {
                $color_images_attr = ' data-color-images="' . esc_attr(json_encode($all_color_images)) . '"';
            }
        }
        
        // Split colors into visible and hidden groups
        $total_colors = count($colors);
        
        // Get device-specific maximum visible colors
        $is_mobile = $this->is_mobile_device();
        if ($is_mobile) {
            // Check for mobile setting, fallback to old setting, then default
            $max_visible = isset($options['max_visible_colors_mobile']) 
                ? intval($options['max_visible_colors_mobile']) 
                : (isset($options['max_visible_colors']) 
                    ? max(3, min(5, intval($options['max_visible_colors']))) 
                    : 5);
        } else {
            // Check for desktop setting, fallback to old setting, then default
            $max_visible = isset($options['max_visible_colors_desktop']) 
                ? intval($options['max_visible_colors_desktop']) 
                : (isset($options['max_visible_colors']) 
                    ? intval($options['max_visible_colors']) 
                    : 7);
        }
        
        $visible_colors = array_slice($colors, 0, $max_visible);
        $hidden_colors = array_slice($colors, $max_visible);
        $remaining_count = $total_colors - $max_visible;
        
        echo '<div class="' . $classes . '" data-product-id="' . $product_id . '"' . $inline_style . $color_images_attr . '>';
        
        // Render visible colors
        foreach ($visible_colors as $color) {
            $hex = '#' . ltrim($color['hex'], '#');
            $title = esc_attr($color['title']);

            // Check if hex contains multiple colors (separated by semicolon)
            $color_parts = array_filter(array_map('trim', explode(';', $color['hex'])));
            $has_multiple_colors = count($color_parts) > 1;
            
            if ($has_multiple_colors) {
                // Multiple colors - use flex layout with proportional segments
                echo '<div class="tshirt-color-swatch tshirt-multi-color" 
                        data-color="' . esc_attr($color['hex']) . '" 
                        data-color-name="' . $title . '"';
                
                if ($show_tooltip) {
                    echo ' title="' . $title . '"';
                }
                
                echo '>';
                
                // Render each color segment
                foreach ($color_parts as $single_color) {
                    $clean_hex = '#' . ltrim($single_color, '#');
                    echo '<span class="color-segment" style="background-color: ' . esc_attr($clean_hex) . ';"></span>';
                }
                
                echo '</div>';
            } else {
                // Single color - use solid background
                echo '<div class="tshirt-color-swatch" 
                        data-color="' . esc_attr($color['hex']) . '" 
                        data-color-name="' . $title . '"
                        style="background-color: ' . $hex . ';"';
                
                if ($show_tooltip) {
                    echo ' title="' . $title . '"';
                }
                
                echo '>
                    </div>';
            }
        }
        
        // Render hidden colors (initially hidden)
        if (!empty($hidden_colors)) {
            foreach ($hidden_colors as $color) {
                $hex = '#' . ltrim($color['hex'], '#');
                $title = esc_attr($color['title']);
                
                // Check if hex contains multiple colors (separated by semicolon)
                $color_parts = array_filter(array_map('trim', explode(';', $color['hex'])));
                $has_multiple_colors = count($color_parts) > 1;
                
                if ($has_multiple_colors) {
                    // Multiple colors - use flex layout with proportional segments
                    echo '<div class="tshirt-color-swatch tshirt-multi-color tshirt-swatch-hidden" 
                            data-color="' . esc_attr($color['hex']) . '" 
                            data-color-name="' . $title . '"
                            style="display: none;"';
                    
                    if ($show_tooltip) {
                        echo ' title="' . $title . '"';
                    }
                    
                    echo '>';
                    
                    // Render each color segment
                    foreach ($color_parts as $single_color) {
                        $clean_hex = '#' . ltrim($single_color, '#');
                        echo '<span class="color-segment" style="background-color: ' . esc_attr($clean_hex) . ';"></span>';
                    }
                    
                    echo '</div>';
                } else {
                    // Single color - use solid background
                    echo '<div class="tshirt-color-swatch tshirt-swatch-hidden" 
                              data-color="' . esc_attr($color['hex']) . '" 
                              data-color-name="' . $title . '"
                              style="background-color: ' . $hex . '; display: none;"';
                    
                    if ($show_tooltip) {
                        echo ' title="' . $title . '"';
                    }
                    
                    echo '>
                          </div>';
                }
            }
            
            // Add the "+X" indicator
            echo '<div class="tshirt-color-more" title="Show ' . $remaining_count . ' more colors">+' . $remaining_count . '</div>';
        }
        
        echo '</div>';
    }

    /**
     * Ajax handler for color selection
     */
    public function ajax_select_color() {
        check_ajax_referer('tshirt_swatch_nonce', 'nonce');

        $product_id = intval($_POST['product_id']);
        $color_hex = sanitize_text_field($_POST['color_hex']);
        $color_name = sanitize_text_field($_POST['color_name']);

        if (!$product_id || !$color_hex) {
            wp_die('Invalid parameters');
        }

        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_die('Product not found');
        }

        // Build designer URL with color parameter in the correct format
        $design_url = home_url('design-your-own/?product_id=' . $product_id . '&color=' . $color_hex);

        // Get images for this color (if image replacement is enabled)
        $options = get_option('tshirt_swatch_options');
        $response_data = array(
            'redirect_url' => $design_url,
            'color_name' => $color_name,
            'product_name' => $product->get_name()
        );

        if (isset($options['replace_wc_images']) && $options['replace_wc_images']) {
            $color_images = $this->get_color_specific_images($product_id, $color_hex);
            if (!empty($color_images)) {
                $response_data['images'] = $color_images;
                if (!empty($color_images['front'])) {
                    $response_data['main_image'] = $color_images['front'][0];
                }
                if (!empty($color_images['back'])) {
                    $response_data['hover_image'] = $color_images['back'][0];
                }
            }
        }

        wp_send_json_success($response_data);
    }

    /**
     * Ajax handler for getting images (without redirect)
     */
    public function ajax_get_images() {
        check_ajax_referer('tshirt_swatch_nonce', 'nonce');

        $product_id = intval($_POST['product_id']);
        $color_hex = sanitize_text_field($_POST['color_hex']);
        $color_name = sanitize_text_field($_POST['color_name']);

        if (!$product_id || !$color_hex) {
            wp_send_json_error('Invalid parameters');
        }

        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error('Product not found');
        }

        // Get images for this color
        $color_images = $this->get_color_specific_images($product_id, $color_hex);
        
        $response_data = array(
            'color_name' => $color_name,
            'product_name' => $product->get_name()
        );

        if (!empty($color_images)) {
            $response_data['images'] = $color_images;
            if (!empty($color_images['front'])) {
                $response_data['main_image'] = $color_images['front'][0];
            }
            if (!empty($color_images['back'])) {
                $response_data['hover_image'] = $color_images['back'][0];
            }
        }

        wp_send_json_success($response_data);
    }

    /**
     * Handle Elementor widget before render
     */
    public function elementor_widget_before_render($widget) {
        if (!$widget) {
            return;
        }
        
        // Check if this is a WooCommerce product widget
        $widget_name = $widget->get_name();
        $product_widgets = array(
            'woocommerce-products',
            'wc-products',
            'products',
            'product-grid',
            'woocommerce-product-grid',
            'archive-products'
        );
        
        if (in_array($widget_name, $product_widgets) || strpos($widget_name, 'product') !== false) {
            // Temporarily store that we're in an Elementor widget context
            global $tshirt_swatch_in_elementor_widget;
            $tshirt_swatch_in_elementor_widget = true;
        }
    }

    /**
     * Handle Elementor widget after render
     */
    public function elementor_widget_after_render($widget) {
        if (!$widget) {
            return;
        }
        
        // Clear the Elementor widget context
        global $tshirt_swatch_in_elementor_widget;
        $tshirt_swatch_in_elementor_widget = false;
        
        // Add script to reinitialize swatches for dynamically loaded content
        echo '<script>
        jQuery(document).ready(function($) {
            if (typeof initializeSwatches === "function") {
                initializeSwatches();
            }
        });
        </script>';
    }

    /**
     * Handle Elementor AJAX requests
     */
    public function elementor_ajax_render_widget() {
        // Re-initialize swatches after AJAX content load
        add_action('wp_footer', function() {
            echo '<script>
            jQuery(document).ready(function($) {
                // Re-initialize swatches with a delay to ensure DOM is ready
                setTimeout(function() {
                    if (typeof initializeSwatches === "function") {
                        initializeSwatches();
                    }
                    // Re-bind swatch click events
                    $(document).trigger("tshirt-swatch-reinit");
                }, 100);
            });
            </script>';
        });
    }

    /**
     * Handle Elementor Pro query results
     */
    public function elementor_query_results($query_results, $query_args) {
        // Ensure swatches are displayed for products loaded via Elementor Pro
        if (isset($query_args['post_type']) && $query_args['post_type'] === 'product') {
            add_action('wp_footer', function() {
                echo '<script>
                jQuery(document).ready(function($) {
                    setTimeout(function() {
                        if (typeof initializeSwatches === "function") {
                            initializeSwatches();
                        }
                    }, 200);
                });
                </script>';
            }, 999);
        }
    }

    /**
     * Add footer scripts for Elementor compatibility
     */
    public function elementor_footer_scripts() {
        // Only add on pages that might have Elementor content
        if (!did_action('elementor/loaded')) {
            return;
        }

        // Check if current page is built with Elementor or has Elementor widgets
        $is_elementor_page = false;
        if (class_exists('\Elementor\Plugin')) {
            try {
                $elementor_instance = \Elementor\Plugin::instance();
                if ($elementor_instance && isset($elementor_instance->documents)) {
                    $current_doc = $elementor_instance->documents->get_current();
                    $is_elementor_page = $current_doc && $current_doc->is_built_with_elementor();
                }
            } catch (Exception $e) {
                // Fallback check
                $is_elementor_page = get_post_meta(get_the_ID(), '_elementor_edit_mode', true) === 'builder';
            }
        }

        if ($is_elementor_page || is_page() || is_front_page()) {
            echo '<script>
            jQuery(document).ready(function($) {
                // Enhanced initialization for Elementor pages
                function initElementorSwatches() {
                    if (typeof initializeSwatches === "function") {
                        initializeSwatches();
                    }
                    
                    // Trigger custom event for additional integrations
                    $(document).trigger("tshirt-swatch-elementor-init");
                }

                // Initial load
                setTimeout(initElementorSwatches, 500);

                // Re-initialize on Elementor events
                if (typeof elementorFrontend !== "undefined") {
                    $(document).on("elementor/popup/show", initElementorSwatches);
                    $(document).on("elementor/popup/hide", initElementorSwatches);
                }

                // Handle dynamic content loading
                $(document).ajaxComplete(function(event, xhr, settings) {
                    if (settings.url && settings.url.indexOf("elementor") !== -1) {
                        setTimeout(initElementorSwatches, 300);
                    }
                });
            });
            </script>';
        }
    }

    /**
     * Get tshirtecommerce product back images only
     */
    private function get_tshirt_back_images($wc_product_id) {
        $tshirt_product_id = $this->get_tshirt_product_id($wc_product_id);
        
        if (!$tshirt_product_id) {
            return array();
        }

        // Load products data
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return array();
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return array();
        }

        // Find the specific product by ID
        $product_data = null;
        foreach ($products_data['products'] as $product) {
            if (isset($product['id']) && $product['id'] == $tshirt_product_id) {
                $product_data = $product;
                break;
            }
        }

        if (!$product_data || !isset($product_data['design'])) {
            return array();
        }

        $back_images = array();
        if (!empty($product_data['design']['images_back'])) {
            $images_back_raw = $product_data['design']['images_back'];
            if (is_string($images_back_raw)) {
                // Handle JSON-encoded array format: "['url1','url2']"
                if (strpos($images_back_raw, "['") === 0) {
                    // Remove the outer brackets and quotes, then split
                    $cleaned = trim($images_back_raw, "[]'\"");
                    $cleaned = str_replace("','", "|||", $cleaned); // Use a delimiter
                    $back_images = explode("|||", $cleaned);
                    $back_images = array_map('trim', $back_images);
                    $back_images = array_map(function($url) { return trim($url, "'\""); }, $back_images);
                } else {
                    $back_images = [substr($images_back_raw, 2, -2)];
                }
            } else {
                $back_images = $product_data['design']['images_back'];
            }
        }

        // Remove duplicates and empty values
        $back_images = array_unique($back_images);
        return array_filter($back_images);
    }

    /**
     * Get tshirtecommerce product front images only (for display mode determination)
     */
    private function get_tshirt_front_images($wc_product_id) {
        $tshirt_product_id = $this->get_tshirt_product_id($wc_product_id);
        
        if (!$tshirt_product_id) {
            return array();
        }

        // Load products data
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return array();
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return array();
        }

        // Find the specific product by ID
        $product_data = null;
        foreach ($products_data['products'] as $product) {
            if (isset($product['id']) && $product['id'] == $tshirt_product_id) {
                $product_data = $product;
                break;
            }
        }

        if (!$product_data || !isset($product_data['design'])) {
            return array();
        }

        $front_images = array();
        if (!empty($product_data['design']['images_front'])) {
            $images_front_raw = $product_data['design']['images_front'];
            if (is_string($images_front_raw)) {
                // Handle JSON-encoded array format: "['url1','url2']"
                if (strpos($images_front_raw, "['") === 0) {
                    // Remove the outer brackets and quotes, then split
                    $cleaned = trim($images_front_raw, "[]'\"");
                    $cleaned = str_replace("','", "|||", $cleaned); // Use a delimiter
                    $front_images = explode("|||", $cleaned);
                    $front_images = array_map('trim', $front_images);
                    $front_images = array_map(function($url) { return trim($url, "'\""); }, $front_images);
                } else {
                    $front_images = [substr($images_front_raw, 2, -2)];
                }
            } else {
                $front_images = $product_data['design']['images_front'];
            }
        }

        // Remove duplicates and empty values
        $front_images = array_unique($front_images);
        return array_filter($front_images);
    }

    /**
     * Prepare product for dynamic image replacement (don't replace by default)
     */
    public function maybe_replace_loop_product_thumbnail() {
        global $product;
        
        if (!$product) {
            return;
        }

        $tshirt_product_id = $this->get_tshirt_product_id($product->get_id());
        if (!$tshirt_product_id) {
            // No TshirtEcommerce product found, do nothing
            return;
        }

        $front_images = $this->get_tshirt_front_images($product->get_id());
        
        if (empty($front_images)) {
            // No TshirtEcommerce images found, do nothing
            return;
        }

        // Get all color-specific images for JavaScript (for dynamic switching)
        $all_color_images = $this->get_all_color_images($product->get_id());
        
        // Add data attributes to the product for dynamic image switching
        echo '<script type="text/javascript">
            jQuery(document).ready(function($) {
                var $product = $(".product[data-product-id=\'' . esc_js($product->get_id()) . '\'], .type-product:has(.tshirt-color-swatches[data-product-id=\'' . esc_js($product->get_id()) . '\'])");
                if (!$product.length) {
                    $product = $(".tshirt-color-swatches[data-product-id=\'' . esc_js($product->get_id()) . '\']").closest(".product, .type-product, .woocommerce-product");
                }
                
                var $img = $product.find("img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img").first();
                if ($img.length && !$img.attr("data-tshirt-images")) {
                    $img.attr("data-tshirt-images", \'' . esc_js(json_encode($all_color_images)) . '\');
                    $img.attr("data-product-id", \'' . esc_js($product->get_id()) . '\');
                }
            });
        </script>';
    }

    /**
     * Prepare single product page for dynamic image replacement (don't replace by default)
     */
    public function replace_product_thumbnail($html, $post_thumbnail_id) {
        global $product;
        
        if (!$product) {
            return $html;
        }

        $tshirt_product_id = $this->get_tshirt_product_id($product->get_id());
        if (!$tshirt_product_id) {
            // No TshirtEcommerce product found, return original HTML
            return $html;
        }

        $images = $this->get_tshirt_front_images($product->get_id());
        if (empty($images)) {
            // No TshirtEcommerce images found, return original HTML
            return $html;
        }

        // Add data attributes to enable dynamic image switching on single product page
        $all_color_images = $this->get_all_color_images($product->get_id());
        
        // Modify the HTML to include tshirt data attributes
        if (strpos($html, 'data-tshirt-images') === false) {
            $html = str_replace('<img ', '<img data-tshirt-images="' . esc_attr(json_encode($all_color_images)) . '" data-product-id="' . esc_attr($product->get_id()) . '" ', $html);
        }
        
        return $html;
    }

    /**
     * Override WooCommerce product thumbnails template
     */
    public function override_product_thumbnails_template($template, $template_name, $args, $template_path, $default_path) {
        // We'll handle this if needed for more complex template overrides
        return $template;
    }

    /**
     * Add CSS for image replacement functionality
     */
    public function add_image_replacement_css() {
        ?>
        <style type="text/css">
        /* Image replacement styles - dynamic color switching without replacing default images */
        .tshirt-color-swatches.image-replacement-enabled + * img.attachment-woocommerce_thumbnail,
        .image-replacement-enabled img.attachment-woocommerce_thumbnail,
        .image-replacement-enabled .woocommerce-loop-product__link img {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .tshirt-color-swatches.image-replacement-enabled + * img.attachment-woocommerce_thumbnail.loading,
        .image-replacement-enabled img.attachment-woocommerce_thumbnail.loading,
        .image-replacement-enabled .woocommerce-loop-product__link img.loading {
            opacity: 0.7;
            transform: scale(0.98);
        }

        /* Ensure proper styling for shop loop */
        .woocommerce ul.products li.product .tshirt-product-image {
            margin-bottom: 0.5em;
        }

        /* Single product page adjustments */
        .woocommerce div.product div.images .tshirt-replacement-image {
            max-width: 100%;
            height: auto;
        }
        
        /* Dynamic image replacement indicator */
        .tshirt-image-replaced {
            position: relative;
            transition: opacity 0.2s ease-in-out !important;
            cursor: pointer;
        }
        
        .tshirt-image-replaced:hover {
            opacity: 1 !important;
        }
        
        .tshirt-image-replaced::after {
            content: "";
            position: absolute;
            top: 5px;
            right: 5px;
            width: 8px;
            height: 8px;
            background: #46b450;
            border-radius: 50%;
            opacity: 0.8;
            z-index: 1;
            box-shadow: 0 0 3px rgba(0,0,0,0.3);
        }
        
        .tshirt-image-container {
            position: relative;
            display: inline-block;
        }
        
        /* Smooth image transitions */
        .has-tshirt-replacement {
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
        }
        
        /* Color swatch selection feedback */
        .tshirt-color-swatch.selected {
            transform: scale(1.1);
            box-shadow: 0 0 0 2px #fff, 0 0 0 4px #0073aa;
        }
        </style>
        <?php
    }

    /**
     * Store original WooCommerce images in JavaScript for restoration
     */
    public function store_original_wc_images() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Store original WooCommerce images for each product
            $('.tshirt-color-swatches.image-replacement-enabled').each(function() {
                var $swatches = $(this);
                var productId = $swatches.data('product-id');
                var $productContainer = $swatches.closest('.product, .woocommerce-product, .product-item, .type-product');
                
                // Find product image
                var $productImage = $productContainer.find('img.attachment-woocommerce_thumbnail, .woocommerce-loop-product__link img').first();
                
                if ($productImage.length) {
                    // Store original WooCommerce image data
                    var originalSrc = $productImage.attr('src');
                    var originalAlt = $productImage.attr('alt');
                    var originalSrcset = $productImage.attr('srcset');
                    var originalSizes = $productImage.attr('sizes');
                    
                    $productImage.attr('data-original-src', originalSrc);
                    $productImage.attr('data-original-alt', originalAlt);
                    
                    // Store srcset and sizes if they exist
                    if (originalSrcset) {
                        $productImage.attr('data-original-srcset', originalSrcset);
                    }
                    if (originalSizes) {
                        $productImage.attr('data-original-sizes', originalSizes);
                    }
                    
                    $productImage.addClass('has-tshirt-replacement');
                    
                    // console.log('Stored original image for product', productId, ':', originalSrc);
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Get color-specific images for TshirtEcommerce product
     */
    private function get_color_specific_images($product_id, $color_hex) {
        $tshirt_product_id = $this->get_tshirt_product_id($product_id);
        
        if (!$tshirt_product_id) {
            return array();
        }

        // Load products data
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return array();
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return array();
        }

        // Find the specific product by ID
        $product_data = null;
        foreach ($products_data['products'] as $product) {
            if (isset($product['id']) && $product['id'] == $tshirt_product_id) {
                $product_data = $product;
                break;
            }
        }

        if (!$product_data || !isset($product_data['design'])) {
            return array();
        }

        // Get all color images and return the specific color
        $all_color_images = $this->get_all_color_images($product_id);
        
        return isset($all_color_images[$color_hex]) ? $all_color_images[$color_hex] : array();
    }

    /**
     * Get all images organized by color for a product
     */
    private function get_all_color_images($product_id) {
        $tshirt_product_id = $this->get_tshirt_product_id($product_id);
        
        if (!$tshirt_product_id) {
            return array();
        }

        // Load products data
        $products_file = ABSPATH . 'tshirtecommerce/data/products.json';
        
        if (!file_exists($products_file)) {
            return array();
        }

        $products_data = json_decode(file_get_contents($products_file), true);
        
        if (!$products_data || !isset($products_data['products'])) {
            return array();
        }

        // Find the specific product by ID
        $product_data = null;
        foreach ($products_data['products'] as $product) {
            if (isset($product['id']) && $product['id'] == $tshirt_product_id) {
                $product_data = $product;
                break;
            }
        }

        if (!$product_data || !isset($product_data['design'])) {
            return array();
        }

        $front_images = $this->get_tshirt_front_images($product_id);
        $back_images = $this->get_tshirt_back_images($product_id);
        $colors = $this->get_tshirt_colors($product_id);
        
        $color_images = array();
        
        // Default images (used for first color and fallbacks)
        $default_front = isset($front_images[0]) ? $front_images[0] : '';
        $default_front_hover = isset($front_images[1]) ? $front_images[1] : $default_front;
        
        foreach ($colors as $index => $color) {
            // For each color, determine which images to use
            if ($index == 0) {
                // First color: front[0] for main, front[1] for hover
                $color_images[$color['hex']] = array(
                    'front' => $default_front,
                    'back' => isset($back_images[$index]) ? $back_images[$index] : (isset($back_images[0]) ? $back_images[0] : ''),
                    'front_hover' => $default_front_hover,
                    'back_hover' => isset($back_images[$index]) ? $back_images[$index] : (isset($back_images[0]) ? $back_images[0] : '')
                );
            } else {
                // Other colors: use their corresponding front image, with back image for hover
                $color_images[$color['hex']] = array(
                    'front' => isset($front_images[$index]) ? $front_images[$index] : $default_front,
                    'back' => isset($back_images[$index]) ? $back_images[$index] : (isset($back_images[0]) ? $back_images[0] : ''),
                    'front_hover' => isset($front_images[$index]) ? $front_images[$index] : $default_front,
                    'back_hover' => isset($back_images[$index]) ? $back_images[$index] : (isset($back_images[0]) ? $back_images[0] : '')
                );
            }
        }
        
        return $color_images;
    }

    /**
     * Check if the current request is from a mobile device
     * 
     * @return bool True if mobile device, false otherwise
     */
    private function is_mobile_device() {
        // Check if wp_is_mobile() function exists (WordPress 3.4+)
        if (function_exists('wp_is_mobile')) {
            return wp_is_mobile();
        }
        
        // Fallback method using user agent detection
        if (!isset($_SERVER['HTTP_USER_AGENT'])) {
            return false;
        }
        
        $mobile_agents = array(
            'android', 'blackberry', 'blazer', 'compal', 'elaine', 'fennec',
            'hiptop', 'iemobile', 'iphone', 'ipod', 'ipad', 'iris', 'kindle',
            'lge', 'maemo', 'midp', 'mmp', 'mobile', 'o2', 'opera',
            'palm', 'phone', 'pocket', 'psp', 'series60', 'smartphone',
            'symbian', 'treo', 'up.browser', 'up.link', 'vodafone', 'wap',
            'webos', 'windows ce'
        );
        
        $user_agent = strtolower($_SERVER['HTTP_USER_AGENT']);
        
        foreach ($mobile_agents as $device) {
            if (strpos($user_agent, $device) !== false) {
                return true;
            }
        }
        
        return false;
    }
}

// Initialize the plugin
$tshirt_swatch_instance = new TshirtEcommerce_Swatch_Product();

// Make instance globally available
$GLOBALS['tshirt_swatch_instance'] = $tshirt_swatch_instance;

// Activation hook
register_activation_hook(__FILE__, function() {
    // Create necessary database tables or options if needed
    if (!get_option('tshirt_swatch_version')) {
        add_option('tshirt_swatch_version', TSHIRT_SWATCH_VERSION);
    }
});

// Deactivation hook
register_deactivation_hook(__FILE__, function() {
    // Clean up if necessary
});
