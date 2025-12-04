<?php

/**
 * Plugin Name: WP SEO
 * Description: Advanced SEO analysis plugin with real-time content scoring and ACF support
 * Version: 1.0.0
 * Author: WP
 * Text Domain: wp-seo
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_SEO_VERSION', '1.0.0');
define('WP_SEO_PLUGIN_FILE', __FILE__);
define('WP_SEO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_SEO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_SEO_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main WP SEO Plugin Class
 */
class WP_SEO_Plugin
{

    /**
     * Plugin instance
     *
     * @var WP_SEO_Plugin
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return WP_SEO_Plugin
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct()
    {
        $this->init();
    }

    /**
     * Initialize the plugin
     */
    private function init()
    {
        // Check WordPress version compatibility
        if (!$this->is_compatible()) {
            add_action('admin_notices', array($this, 'compatibility_notice'));
            return;
        }

        // Load plugin files
        $this->load_dependencies();

        // Initialize hooks
        $this->init_hooks();

        // Initialize admin interface
        if (is_admin()) {
            $this->init_admin();
        }
    }

    /**
     * Check WordPress compatibility
     *
     * @return bool
     */
    private function is_compatible()
    {
        global $wp_version;
        return version_compare($wp_version, '5.0', '>=') && version_compare(PHP_VERSION, '7.4', '>=');
    }

    /**
     * Show compatibility notice
     */
    public function compatibility_notice()
    {
        $message = sprintf(
            /* translators: 1: Plugin name, 2: Required WordPress version, 3: Required PHP version */
            __('%1$s requires WordPress %2$s or higher and PHP %3$s or higher.', 'wp-seo'),
            '<strong>WP SEO</strong>',
            '5.0',
            '7.4'
        );

        printf('<div class="notice notice-error"><p>%s</p></div>', $message);
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies()
    {
        require_once WP_SEO_PLUGIN_DIR . 'includes/seo-meta.php';



        // Core analysis functions
        require_once WP_SEO_PLUGIN_DIR . 'includes/seo-analyzer-core.php';
        require_once WP_SEO_PLUGIN_DIR . 'includes/seo-analyzer-content.php';
        require_once WP_SEO_PLUGIN_DIR . 'includes/seo-analyzer-checks.php';

        // Admin interface
        if (is_admin()) {
            require_once WP_SEO_PLUGIN_DIR . 'includes/seo-analyzer-admin.php';
        }

        // AJAX handlers
        require_once WP_SEO_PLUGIN_DIR . 'includes/seo-analyzer-ajax.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Activation and deactivation hooks
        register_activation_hook(WP_SEO_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(WP_SEO_PLUGIN_FILE, array($this, 'deactivate'));

        // WordPress hooks
        add_action('init', array($this, 'init_plugin'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

        // AJAX hooks
        add_action('wp_ajax_wp_seo_analyze_post', 'wp_seo_ajax_analyze_post');
        add_action('wp_ajax_wp_seo_run_check', 'wp_seo_ajax_run_check');

        // Meta box hooks
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_post_analysis'), 10, 2);

        // Admin menu hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Settings hooks
        add_action('admin_init', array($this, 'register_settings'));

        // Plugin links
        add_filter('plugin_action_links_' . WP_SEO_PLUGIN_BASENAME, array($this, 'plugin_action_links'));

        // Load text domain for translations
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }

    /**
     * Initialize admin interface
     */
    private function init_admin()
    {
        // Admin-specific initialization
        if (class_exists('WP_SEO_Admin')) {
            new WP_SEO_Admin();
        }
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Create database tables if needed
        $this->create_database_tables();

        // Set default options
        $this->set_default_options();

        // Clear any caches
        wp_cache_flush();

        // Set activation flag for admin notice
        set_transient('wp_seo_activated', true, 30);
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        // Clear scheduled hooks
        wp_clear_scheduled_hook('wp_seo_cleanup_cache');

        // Clear caches
        wp_cache_flush();

        // Clean up transients
        delete_transient('wp_seo_activated');
    }

    /**
     * Initialize plugin
     */
    public function init_plugin()
    {
        // Register post types or taxonomies if needed
        // Currently not needed for this plugin

        // Schedule cleanup task
        if (!wp_next_scheduled('wp_seo_cleanup_cache')) {
            wp_schedule_event(time(), 'daily', 'wp_seo_cleanup_cache');
        }
    }

    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts()
    {
        // Currently no frontend scripts needed
        // This hook is here for future expansion
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook)
    {
        // Only load on post edit screens and our admin pages
        $allowed_hooks = array(
            'post.php',
            'post-new.php',
            'toplevel_page_wp-seo-dashboard',
            'seo_page_wp-seo-settings'
        );

        if (!in_array($hook, $allowed_hooks)) {
            return;
        }

        // Enqueue CSS
        wp_enqueue_style(
            'wp-seo-admin',
            WP_SEO_PLUGIN_URL . 'assets/css/seo-analyzer.css',
            array(),
            WP_SEO_VERSION
        );

        // Enqueue JavaScript
        wp_enqueue_script(
            'wp-seo-admin',
            WP_SEO_PLUGIN_URL . 'assets/js/seo-analyzer.js',
            array('jquery'),
            WP_SEO_VERSION,
            true
        );

        // Localize script
        wp_localize_script('wp-seo-admin', 'wp_seo_ajax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wp_seo_ajax_nonce'),
            'strings' => array(
                'analyzing' => __('Analyzing content...', 'wp-seo'),
                'analysis_complete' => __('Analysis complete', 'wp-seo'),
                'analysis_failed' => __('Analysis failed', 'wp-seo'),
                'refresh_analysis' => __('Refresh Analysis', 'wp-seo'),
                'view_insights' => __('View Insights', 'wp-seo'),
            )
        ));
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes()
    {
        $post_types = get_option('wp_seo_post_types', array('post', 'page'));

        foreach ($post_types as $post_type) {
            add_meta_box(
                'wp-seo-analyzer',
                __('SEO Analysis', 'wp-seo'),
                array($this, 'render_seo_metabox'),
                $post_type,
                'normal',
                'default'
            );
        }
    }

    /**
     * Render SEO metabox
     */
    public function render_seo_metabox($post)
    {
        // Include the metabox template
        include WP_SEO_PLUGIN_DIR . 'templates/seo-checklist-metabox.php';
    }

    /**
     * Save post analysis
     */
    public function save_post_analysis($post_id, $post)
    {
        // Skip if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Skip if user doesn't have permission
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Skip for revisions
        if (wp_is_post_revision($post_id)) {
            return;
        }

        // Check if this post type is enabled for SEO analysis
        $post_types = get_option('wp_seo_post_types', array('post', 'page'));
        if (!in_array($post->post_type, $post_types)) {
            return;
        }

        // Schedule analysis for after save
        wp_schedule_single_event(time() + 5, 'wp_seo_analyze_post_delayed', array($post_id));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        // Main menu page
        add_menu_page(
            __('SEO Dashboard', 'wp-seo'),
            __('SEO & Meta', 'wp-seo'),
            'manage_options',
            'wp-seo-dashboard',
            array($this, 'render_dashboard_page'),
            'dashicons-search',
            58
        );

        // Settings submenu
        add_submenu_page(
            'wp-seo-dashboard',
            __('SEO Settings', 'wp-seo'),
            __('Settings', 'wp-seo'),
            'manage_options',
            'wp-seo-settings',
            array($this, 'render_settings_page')
        );

        // Bulk analysis submenu
        add_submenu_page(
            'wp-seo-dashboard',
            __('Bulk Analysis', 'wp-seo'),
            __('Bulk Analysis', 'wp-seo'),
            'manage_options',
            'wp-seo-bulk',
            array($this, 'render_bulk_page')
        );

        // Meta settings
        add_submenu_page(
            'wp-seo-dashboard',
            __('Meta', 'wp-seo'),
            __('Meta', 'wp-seo'),
            'manage_options',
            'wp-meta-seo',
            'wp_meta_seo_settings_page',
        );
    }

    public function render_dashboard_page()
    {
        wp_seo_render_dashboard_page();
    }

    public function render_settings_page()
    {
        wp_seo_render_settings_page();
    }

    public function render_bulk_page()
    {
        wp_seo_render_bulk_page();
    }
    /**
     * Register settings
     */
    public function register_settings()
    {
        // General settings
        register_setting('wp_seo_settings', 'wp_seo_post_types');
        register_setting('wp_seo_settings', 'wp_seo_min_word_count');
        register_setting('wp_seo_settings', 'wp_seo_max_word_count');
        register_setting('wp_seo_settings', 'wp_seo_auto_analyze');
        register_setting('wp_seo_settings', 'wp_seo_cache_duration');

        // Analysis settings
        register_setting('wp_seo_analysis', 'wp_seo_check_h1');
        register_setting('wp_seo_analysis', 'wp_seo_check_headings');
        register_setting('wp_seo_analysis', 'wp_seo_check_images');
        register_setting('wp_seo_analysis', 'wp_seo_check_links');
        register_setting('wp_seo_analysis', 'wp_seo_check_readability');

        // Advanced settings
        register_setting('wp_seo_advanced', 'wp_seo_enable_debug');
        register_setting('wp_seo_advanced', 'wp_seo_api_timeout');
        register_setting('wp_seo_advanced', 'wp_seo_max_analysis_time');
    }

    /**
     * Add plugin action links
     */
    public function plugin_action_links($links)
    {
        $action_links = array(
            'settings' => '<a href="' . admin_url('admin.php?page=wp-seo-settings') . '">' . __('Settings', 'wp-seo') . '</a>',
            'dashboard' => '<a href="' . admin_url('admin.php?page=wp-seo-dashboard') . '">' . __('Dashboard', 'wp-seo') . '</a>',
        );

        return array_merge($action_links, $links);
    }

    /**
     * Load text domain for translations
     */
    public function load_textdomain()
    {
        load_plugin_textdomain(
            'wp-seo',
            false,
            dirname(WP_SEO_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Create database tables
     */
    private function create_database_tables()
    {
        global $wpdb;

        // Currently using post meta for storage
        // This method is here for future expansion if custom tables are needed

        $charset_collate = $wpdb->get_charset_collate();

        // Example table for future use
        /*
        $table_name = $wpdb->prefix . 'wp_seo_analysis_cache';

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            analysis_data longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        */
    }

    /**
     * Set default options
     */
    private function set_default_options()
    {
        // Default post types
        if (false === get_option('wp_seo_post_types')) {
            update_option('wp_seo_post_types', array('post', 'page'));
        }

        // Default word count limits
        if (false === get_option('wp_seo_min_word_count')) {
            update_option('wp_seo_min_word_count', 300);
        }

        if (false === get_option('wp_seo_max_word_count')) {
            update_option('wp_seo_max_word_count', 2500);
        }

        // Default auto-analyze setting
        if (false === get_option('wp_seo_auto_analyze')) {
            update_option('wp_seo_auto_analyze', true);
        }

        // Default cache duration (in minutes)
        if (false === get_option('wp_seo_cache_duration')) {
            update_option('wp_seo_cache_duration', 60);
        }

        // Default check settings (all enabled)
        $checks = array('h1', 'headings', 'images', 'links', 'readability');
        foreach ($checks as $check) {
            if (false === get_option('wp_seo_check_' . $check)) {
                update_option('wp_seo_check_' . $check, true);
            }
        }

        // Advanced settings
        if (false === get_option('wp_seo_enable_debug')) {
            update_option('wp_seo_enable_debug', false);
        }

        if (false === get_option('wp_seo_api_timeout')) {
            update_option('wp_seo_api_timeout', 30);
        }

        if (false === get_option('wp_seo_max_analysis_time')) {
            update_option('wp_seo_max_analysis_time', 60);
        }
    }
}

/**
 * Initialize the plugin
 */
function wp_seo_init()
{
    return WP_SEO_Plugin::get_instance();
}

// Start the plugin
wp_seo_init();

/**
 * Delayed post analysis function
 */
add_action('wp_seo_analyze_post_delayed', 'wp_seo_analyze_post_delayed_callback');

function wp_seo_analyze_post_delayed_callback($post_id)
{
    // Check if auto-analyze is enabled
    if (!get_option('wp_seo_auto_analyze', true)) {
        return;
    }

    // Run the analysis
    $analysis = wp_analyze_post_seo_recursive($post_id);

    if ($analysis && (!isset($analysis['success']) || $analysis['success'] !== false)) {
        // Cache the results
        update_post_meta($post_id, '_wp_seo_analysis', $analysis);
        update_post_meta($post_id, '_wp_seo_last_analyzed', current_time('mysql'));
    }
}

/**
 * Cache cleanup function
 */
add_action('wp_seo_cleanup_cache', 'wp_seo_cleanup_cache_callback');

function wp_seo_cleanup_cache_callback()
{
    global $wpdb;

    $cache_duration = get_option('wp_seo_cache_duration', 60); // minutes
    $cutoff_time = date('Y-m-d H:i:s', time() - ($cache_duration * 60));

    // Clean up old analysis cache
    $wpdb->query($wpdb->prepare("
        DELETE FROM {$wpdb->postmeta} 
        WHERE meta_key = '_wp_seo_analysis' 
        AND meta_value LIKE '%timestamp%' 
        AND meta_value < %s
    ", $cutoff_time));

    // Clean up orphaned analysis data
    $wpdb->query("
        DELETE pm FROM {$wpdb->postmeta} pm
        LEFT JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        WHERE p.ID IS NULL 
        AND pm.meta_key IN ('_wp_seo_analysis', '_wp_seo_last_analyzed')
    ");
}

/**
 * Get plugin version
 */
function wp_seo_get_version()
{
    return WP_SEO_VERSION;
}

/**
 * Check if plugin is pro version
 */
function wp_seo_is_pro()
{
    return apply_filters('wp_seo_is_pro', false);
}

/**
 * Get plugin option with default
 */
function wp_seo_get_option($option_name, $default = false)
{
    return get_option('wp_seo_' . $option_name, $default);
}

/**
 * Update plugin option
 */
function wp_seo_update_option($option_name, $value)
{
    return update_option('wp_seo_' . $option_name, $value);
}

/**
 * Debug logging function
 */
function wp_seo_log($message, $level = 'info')
{
    if (!get_option('wp_seo_enable_debug', false)) {
        return;
    }

    if (function_exists('error_log')) {
        $formatted_message = sprintf(
            '[WP SEO] [%s] %s',
            strtoupper($level),
            is_array($message) || is_object($message) ? print_r($message, true) : $message
        );
        error_log($formatted_message);
    }
}

/**
 * Get supported post types
 */
function wp_seo_get_supported_post_types()
{
    $post_types = get_post_types(array('public' => true), 'objects');
    $supported = array();

    foreach ($post_types as $post_type) {
        if (!in_array($post_type->name, array('attachment'))) {
            $supported[$post_type->name] = $post_type->label;
        }
    }

    return apply_filters('wp_seo_supported_post_types', $supported);
}

/**
 * Check if post type is enabled for SEO analysis
 */
function wp_seo_is_post_type_enabled($post_type)
{
    $enabled_types = get_option('wp_seo_post_types', array('post', 'page'));
    return in_array($post_type, $enabled_types);
}

/**
 * Get analysis for a post
 */
function wp_seo_get_post_analysis($post_id)
{
    $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);

    if (empty($analysis)) {
        return false;
    }

    // Check if analysis is stale
    $cache_duration = get_option('wp_seo_cache_duration', 60) * 60; // Convert to seconds
    $last_analyzed = get_post_meta($post_id, '_wp_seo_last_analyzed', true);

    if ($last_analyzed && (time() - strtotime($last_analyzed)) > $cache_duration) {
        return false; // Analysis is stale
    }

    return $analysis;
}

/**
 * Force refresh analysis for a post
 */
function wp_seo_refresh_post_analysis($post_id)
{
    // Clear existing cache
    delete_post_meta($post_id, '_wp_seo_analysis');
    delete_post_meta($post_id, '_wp_seo_last_analyzed');

    // Run fresh analysis
    $analysis = wp_analyze_post_seo_recursive($post_id);

    if ($analysis && (!isset($analysis['success']) || $analysis['success'] !== false)) {
        update_post_meta($post_id, '_wp_seo_analysis', $analysis);
        update_post_meta($post_id, '_wp_seo_last_analyzed', current_time('mysql'));
        return $analysis;
    }

    return false;
}

/**
 * Plugin compatibility check
 */
function wp_seo_check_compatibility()
{
    $issues = array();

    // Check WordPress version
    if (version_compare(get_bloginfo('version'), '5.0', '<')) {
        $issues[] = __('WordPress 5.0 or higher is required.', 'wp-seo');
    }

    // Check PHP version
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        $issues[] = __('PHP 7.4 or higher is required.', 'wp-seo');
    }

    // Check for conflicting plugins
    $conflicting_plugins = array(
        'wordpress-seo/wp-seo.php' => 'Yoast SEO',
        'seo-by-rank-math/rank-math.php' => 'Rank Math',
        'awp-in-one-seo-pack/awp_in_one_seo_pack.php' => 'All in One SEO'
    );

    foreach ($conflicting_plugins as $plugin_file => $plugin_name) {
        if (is_plugin_active($plugin_file)) {
            $issues[] = sprintf(
                /* translators: %s: Plugin name */
                __('Potential conflict detected with %s. Consider disabling one of the SEO plugins.', 'wp-seo'),
                $plugin_name
            );
        }
    }

    return $issues;
}

/**
 * Add admin notice for activation
 */
add_action('admin_notices', function () {
    if (get_transient('wp_seo_activated')) {
        delete_transient('wp_seo_activated');

        $message = sprintf(
            /* translators: 1: Plugin name, 2: Settings link, 3: Dashboard link */
            __('%1$s has been activated! Visit the %2$s to configure the plugin or go to the %3$s to start analyzing your content.', 'wp-seo'),
            '<strong>WP SEO</strong>',
            '<a href="' . admin_url('admin.php?page=wp-seo-settings') . '">' . __('Settings page', 'wp-seo') . '</a>',
            '<a href="' . admin_url('admin.php?page=wp-seo-dashboard') . '">' . __('SEO Dashboard', 'wp-seo') . '</a>'
        );

        printf('<div class="notice notice-success is-dismissible"><p>%s</p></div>', $message);
    }
});
