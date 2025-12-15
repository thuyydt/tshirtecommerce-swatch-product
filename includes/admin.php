<?php
/**
 * Admin settings for TshirtEcommerce Swatch Product
 */

if (!defined('ABSPATH')) {
    exit;
}

class TshirtSwatch_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            'TshirtEcommerce Swatch Settings',
            'Tshirt Swatches',
            'manage_options',
            'tshirt-swatch-settings',
            array($this, 'admin_page')
        );
    }

    /**
     * Initialize admin settings
     */
    public function admin_init() {
        register_setting('tshirt_swatch_settings', 'tshirt_swatch_options');

        add_settings_section(
            'tshirt_swatch_display_section',
            'Display Settings',
            array($this, 'display_section_callback'),
            'tshirt_swatch_settings'
        );

        add_settings_field(
            'show_on_shop',
            'Show on Shop Page',
            array($this, 'show_on_shop_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'show_on_category',
            'Show on Category Pages',
            array($this, 'show_on_category_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'swatch_size',
            'Swatch Size',
            array($this, 'swatch_size_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'show_tooltip',
            'Show Color Tooltips',
            array($this, 'show_tooltip_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'max_visible_colors_desktop',
            'Maximum Visible Colors (Desktop)',
            array($this, 'max_visible_colors_desktop_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'max_visible_colors_mobile',
            'Maximum Visible Colors (Mobile)',
            array($this, 'max_visible_colors_mobile_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'hook_position',
            'Hook Position',
            array($this, 'hook_position_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'hook_priority',
            'Hook Priority',
            array($this, 'hook_priority_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'css_order',
            'CSS Order',
            array($this, 'css_order_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );

        add_settings_field(
            'replace_wc_images',
            'Replace WooCommerce Images',
            array($this, 'replace_wc_images_callback'),
            'tshirt_swatch_settings',
            'tshirt_swatch_display_section'
        );
    }

    /**
     * Admin page content
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>TshirtEcommerce Swatch Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('tshirt_swatch_settings');
                do_settings_sections('tshirt_swatch_settings');
                submit_button();
                ?>
            </form>
            
            <div class="tshirt-swatch-info">
                <h2>Plugin Information</h2>
                <ul>
                    <li><strong>Version:</strong> <?php echo TSHIRT_SWATCH_VERSION; ?></li>
                    <li><strong>WooCommerce:</strong> <?php echo $this->get_woocommerce_status(); ?></li>
                    <li><strong>TshirtEcommerce:</strong> <?php echo $this->get_tshirtecommerce_status(); ?></li>
                </ul>
            </div>
        </div>
        
        <style>
        .tshirt-swatch-info {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        </style>
        <?php
    }

    /**
     * Display section callback
     */
    public function display_section_callback() {
        echo '<p>Configure where and how color swatches are displayed on shop, category, and archive pages.</p>';
        
        echo '<div style="background: #e7f5e7; padding: 15px; border-left: 4px solid #46b450; margin: 15px 0;">';
        echo '<h4 style="margin-top: 0;">Dynamic Image Switching Feature:</h4>';
        echo '<ul style="margin: 0;">';
        echo '<li><strong>Default Display:</strong> WooCommerce product images are shown by default (not replaced)</li>';
        echo '<li><strong>Color Interaction:</strong> Clicking on color swatches dynamically shows the TshirtEcommerce image for that specific color</li>';
        echo '<li><strong>Restore Functionality:</strong> Clicking the selected swatch again restores the original WooCommerce image</li>';
        echo '<li><strong>Fallback Behavior:</strong> Products without TshirtEcommerce images continue to show WooCommerce images normally</li>';
        echo '</ul>';
        echo '</div>';
        
        echo '<div style="background: #f0f8ff; padding: 15px; border-left: 4px solid #0073aa; margin: 15px 0;">';
        echo '<h4 style="margin-top: 0;">Hook Position Guide:</h4>';
        echo '<ul style="margin: 0;">';
        echo '<li><strong>Before Shop Loop Item:</strong> At the very top of each product in the list</li>';
        echo '<li><strong>Before Product Title:</strong> Just above the product name (uses title hook with higher priority)</li>';
        echo '<li><strong>Replace Product Title:</strong> Replaces the product title with title + swatches</li>';
        echo '<li><strong>After Product Title:</strong> Just below the product name (Default)</li>';
        echo '<li><strong>After Shop Loop Item:</strong> At the very bottom of each product in the list</li>';
        echo '</ul>';
        echo '<p><strong>Note:</strong> The same hook position will be used for all product listings (shop, category, tag, search results).</p>';
        echo '</div>';
        
        echo '<div style="background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 15px 0;">';
        echo '<h4 style="margin-top: 0;">CSS Order Feature:</h4>';
        echo '<p style="margin: 0;"><strong>CSS Order</strong> setting allows you to control the visual position of swatches when themes use flexbox or grid layouts. ';
        echo 'Use negative values (like -1) to move swatches up, or positive values (like 1, 2, 3) to move them down relative to other elements.</p>';
        echo '</div>';
    }

    /**
     * Show on shop callback
     */
    public function show_on_shop_callback() {
        $options = get_option('tshirt_swatch_options');
        $checked = isset($options['show_on_shop']) ? $options['show_on_shop'] : 1;
        echo '<input type="checkbox" name="tshirt_swatch_options[show_on_shop]" value="1" ' . checked(1, $checked, false) . ' />';
        echo '<label>Display color swatches on shop/archive pages</label>';
    }

    /**
     * Show on category callback
     */
    public function show_on_category_callback() {
        $options = get_option('tshirt_swatch_options');
        $checked = isset($options['show_on_category']) ? $options['show_on_category'] : 1;
        echo '<input type="checkbox" name="tshirt_swatch_options[show_on_category]" value="1" ' . checked(1, $checked, false) . ' />';
        echo '<label>Display color swatches on category pages</label>';
    }

    /**
     * Swatch size callback
     */
    public function swatch_size_callback() {
        $options = get_option('tshirt_swatch_options');
        $size = isset($options['swatch_size']) ? $options['swatch_size'] : 'medium';
        
        echo '<select name="tshirt_swatch_options[swatch_size]">';
        echo '<option value="small" ' . selected('small', $size, false) . '>Small (20px)</option>';
        echo '<option value="medium" ' . selected('medium', $size, false) . '>Medium (24px)</option>';
        echo '<option value="large" ' . selected('large', $size, false) . '>Large (32px)</option>';
        echo '<option value="xlarge" ' . selected('xlarge', $size, false) . '>Extra Large (40px)</option>';
        echo '<option value="xxl" ' . selected('xxl', $size, false) . '>XXL (48px)</option>';
        echo '<option value="huge" ' . selected('huge', $size, false) . '>Huge (56px)</option>';
        echo '</select>';
    }

    /**
     * Show tooltip callback
     */
    public function show_tooltip_callback() {
        $options = get_option('tshirt_swatch_options');
        $checked = isset($options['show_tooltip']) ? $options['show_tooltip'] : 1;
        echo '<input type="checkbox" name="tshirt_swatch_options[show_tooltip]" value="1" ' . checked(1, $checked, false) . ' />';
        echo '<label>Show color name tooltips on hover</label>';
    }

    /**
     * Maximum visible colors desktop callback
     */
    public function max_visible_colors_desktop_callback() {
        $options = get_option('tshirt_swatch_options');
        
        // Check if we're migrating from the old single setting
        $max_visible = 7; // default
        if (isset($options['max_visible_colors_desktop'])) {
            $max_visible = $options['max_visible_colors_desktop'];
        } elseif (isset($options['max_visible_colors'])) {
            // Migrate from old single setting
            $max_visible = $options['max_visible_colors'];
        }
        
        echo '<input type="number" name="tshirt_swatch_options[max_visible_colors_desktop]" value="' . $max_visible . '" min="3" max="20" step="1" />';
        echo '<p class="description">Number of color swatches to show initially on desktop devices. If there are more colors, a "+X" button will appear to show the rest. Default: 7</p>';
    }

    /**
     * Maximum visible colors mobile callback
     */
    public function max_visible_colors_mobile_callback() {
        $options = get_option('tshirt_swatch_options');
        
        // Check if we're migrating from the old single setting
        $max_visible = 5; // default for mobile (fewer than desktop)
        if (isset($options['max_visible_colors_mobile'])) {
            $max_visible = $options['max_visible_colors_mobile'];
        } elseif (isset($options['max_visible_colors'])) {
            // Migrate from old single setting, but use a smaller default for mobile
            $max_visible = max(3, min(5, $options['max_visible_colors']));
        }
        
        echo '<input type="number" name="tshirt_swatch_options[max_visible_colors_mobile]" value="' . $max_visible . '" min="3" max="20" step="1" />';
        echo '<p class="description">Number of color swatches to show initially on mobile devices. If there are more colors, a "+X" button will appear to show the rest. Default: 5</p>';
    }

    /**
     * Hook position callback - unified for all pages
     */
    public function hook_position_callback() {
        $options = get_option('tshirt_swatch_options');
        
        // Check for existing values and migrate from old separate settings
        $hook = 'woocommerce_after_shop_loop_item_title'; // default
        
        if (isset($options['hook_position'])) {
            // New unified setting exists
            $hook = $options['hook_position'];
        } elseif (isset($options['shop_hook'])) {
            // Migrate from old shop_hook setting
            $hook = $options['shop_hook'];
        } elseif (isset($options['category_hook'])) {
            // Migrate from old category_hook setting
            $hook = $options['category_hook'];
        }
        
        $hooks = $this->get_available_hooks();
        
        echo '<select name="tshirt_swatch_options[hook_position]">';
        foreach ($hooks as $hook_name => $hook_label) {
            echo '<option value="' . $hook_name . '" ' . selected($hook_name, $hook, false) . '>' . $hook_label . '</option>';
        }
        echo '</select>';
        echo '<p class="description">Choose where to display swatches on shop, category, and archive pages</p>';
    }

    /**
     * Get available WooCommerce hooks for product loops
     */
    private function get_available_hooks() {
        return array(
            'woocommerce_before_shop_loop_item' => 'Before Shop Loop Item (Very Top)',
            'woocommerce_before_shop_loop_item_title' => 'Before Product Title',
            'woocommerce_shop_loop_item_title' => 'Replace Product Title',
            'woocommerce_after_shop_loop_item_title' => 'After Product Title (Default)',
            'woocommerce_after_shop_loop_item' => 'After Shop Loop Item (Very Bottom)'
        );
    }

    /**
     * Hook priority callback
     */
    public function hook_priority_callback() {
        $options = get_option('tshirt_swatch_options');
        $priority = isset($options['hook_priority']) ? $options['hook_priority'] : 15;
        
        echo '<input type="number" name="tshirt_swatch_options[hook_priority]" value="' . $priority . '" min="1" max="100" step="1" />';
        echo '<p class="description">Lower numbers run earlier (default: 15). Use 10 for title replacement.</p>';
    }

    /**
     * CSS Order callback
     */
    public function css_order_callback() {
        $options = get_option('tshirt_swatch_options');
        $css_order = isset($options['css_order']) ? $options['css_order'] : '';
        
        echo '<input type="number" name="tshirt_swatch_options[css_order]" value="' . $css_order . '" min="-999" max="999" step="1" placeholder="Auto" />';
        echo '<p class="description">Set CSS order property for flexbox/grid layouts. Leave empty for auto. Negative values move swatches up, positive values move them down.</p>';
    }

    /**
     * Replace WooCommerce Images callback
     */
    public function replace_wc_images_callback() {
        $options = get_option('tshirt_swatch_options');
        $checked = isset($options['replace_wc_images']) ? $options['replace_wc_images'] : 0;
        echo '<input type="checkbox" name="tshirt_swatch_options[replace_wc_images]" value="1" ' . checked(1, $checked, false) . ' />';
        echo '<label>Enable dynamic image switching when color swatches are clicked</label>';
        echo '<p class="description">When enabled, WooCommerce product images will remain as default, but clicking on color swatches will dynamically show the TshirtEcommerce image for that specific color. Clicking the same swatch again will restore the original WooCommerce image.</p>';
        echo '<p class="description"><strong>Behavior:</strong><br/>';
        echo '• WooCommerce images are shown by default (not replaced)<br/>';
        echo '• Clicking a color swatch shows the TshirtEcommerce image for that color<br/>';
        echo '• Clicking the selected swatch again restores the original WooCommerce image<br/>';
        echo '• Products without TshirtEcommerce images continue to show WooCommerce images normally</p>';
        echo '<p class="description"><strong>Requirements:</strong><br/>';
        echo '• Product must have a linked TshirtEcommerce product ID (via meta field <code>_tshirtecommerce_product_id</code> or matching SKU)<br/>';
        echo '• TshirtEcommerce product must have images in the <code>images_front</code> field</p>';
    }

    /**
     * Get WooCommerce status
     */
    private function get_woocommerce_status() {
        return class_exists('WooCommerce') ? 'Active ✓' : 'Not Active ✗';
    }

    /**
     * Get TshirtEcommerce status
     */
    private function get_tshirtecommerce_status() {
        return (defined('TSHIRTECOMMERCE_ROOT') || file_exists(ABSPATH . 'tshirtecommerce/')) ? 'Active ✓' : 'Not Active ✗';
    }
}

new TshirtSwatch_Admin();
