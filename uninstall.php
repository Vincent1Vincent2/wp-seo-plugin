<?php

/**
 * WP SEO Uninstall Script
 * Handles complete cleanup when plugin is deleted
 * 
 * This file is executed when the plugin is deleted from WordPress.
 * It removes all plugin data, options, and metadata.
 */

// Prevent direct access
if (!defined('WP_UNINSTAWPPLUGIN')) {
    exit;
}

// Security check - make sure this is a legitimate uninstall
if (!current_user_can('activate_plugins')) {
    exit;
}

// Double check that we're uninstalling the right plugin
if (plugin_basename(__FILE__) !== plugin_basename(dirname(__FILE__) . '/wp-seo.php')) {
    exit;
}

/**
 * WP SEO Uninstaller Class
 */
class WP_SEO_Uninstaller
{

    /**
     * Run the uninstall process
     */
    public static function uninstall()
    {
        // Remove plugin options
        self::remove_options();

        // Remove post metadata
        self::remove_post_metadata();

        // Remove user metadata
        self::remove_user_metadata();

        // Remove scheduled events
        self::remove_scheduled_events();

        // Remove transients
        self::remove_transients();

        // Remove custom database tables (if any)
        self::remove_custom_tables();

        // Clear caches
        self::clear_caches();

        // Log uninstall (if debug is enabled)
        self::log_uninstall();
    }

    /**
     * Remove all plugin options
     */
    private static function remove_options()
    {
        global $wpdb;

        // List of all plugin options
        $options = array(
            // General settings
            'wp_seo_post_types',
            'wp_seo_min_word_count',
            'wp_seo_max_word_count',
            'wp_seo_auto_analyze',
            'wp_seo_cache_duration',

            // Analysis settings
            'wp_seo_check_h1',
            'wp_seo_check_headings',
            'wp_seo_check_images',
            'wp_seo_check_links',
            'wp_seo_check_readability',

            // Advanced settings
            'wp_seo_enable_debug',
            'wp_seo_api_timeout',
            'wp_seo_max_analysis_time',

            // Internal settings
            'wp_seo_version',
            'wp_seo_db_version',
            'wp_seo_activation_time',
            'wp_seo_last_cleanup',

            // Feature flags
            'wp_seo_beta_features',
            'wp_seo_experimental_checks',

            // Statistics
            'wp_seo_total_analyses',
            'wp_seo_last_stats_update',

            // Cache settings
            'wp_seo_cache_enabled',
            'wp_seo_cache_compression',

            // Performance settings
            'wp_seo_batch_size',
            'wp_seo_memory_limit',

            // Notification settings
            'wp_seo_admin_notices',
            'wp_seo_email_reports',

            // Integration settings
            'wp_seo_yoast_integration',
            'wp_seo_rankmath_integration',
            'wp_seo_acf_integration'
        );

        // Remove each option
        foreach ($options as $option) {
            delete_option($option);
            delete_site_option($option); // Also remove from network options if multisite
        }

        // Remove any options that start with our prefix using direct database query
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                'wp_seo_%'
            )
        );

        // For multisite, also clean network options
        if (is_multisite()) {
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
                    'wp_seo_%'
                )
            );
        }
    }

    /**
     * Remove all post metadata created by the plugin
     */
    private static function remove_post_metadata()
    {
        global $wpdb;

        // List of meta keys used by the plugin
        $meta_keys = array(
            '_wp_seo_analysis',
            '_wp_seo_last_analyzed',
            '_wp_seo_score',
            '_wp_seo_grade',
            '_wp_seo_checks',
            '_wp_seo_recommendations',
            '_wp_seo_content_hash',
            '_wp_seo_analysis_version',
            '_wp_seo_skip_analysis',
            '_wp_seo_manual_override',
            '_wp_seo_cached_data',
            '_wp_seo_performance_metrics',
            '_wp_seo_field_analysis',
            '_wp_seo_content_metrics',
            '_wp_seo_readability_score',
            '_wp_seo_keyword_density',
            '_wp_seo_internal_links',
            '_wp_seo_external_links',
            '_wp_seo_image_analysis',
            '_wp_seo_heading_analysis',
            '_wp_seo_word_count_cache',
            '_wp_seo_last_modified',
            '_wp_seo_analysis_errors',
            '_wp_seo_processing_time',
            '_wp_seo_acf_cache'
        );

        // Remove each meta key
        foreach ($meta_keys as $meta_key) {
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s",
                    $meta_key
                )
            );
        }

        // Remove any meta keys that start with our prefix
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
                '_wp_seo_%'
            )
        );

        // Clean up orphaned post meta (where post no longer exists)
        $wpdb->query("
            DELETE pm FROM {$wpdb->postmeta} pm
            LEFT JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE p.ID IS NULL
            AND pm.meta_key LIKE '_wp_seo_%'
        ");
    }

    /**
     * Remove user metadata created by the plugin
     */
    private static function remove_user_metadata()
    {
        global $wpdb;

        // List of user meta keys used by the plugin
        $user_meta_keys = array(
            'wp_seo_dashboard_layout',
            'wp_seo_user_preferences',
            'wp_seo_hide_notices',
            'wp_seo_tutorial_completed',
            'wp_seo_last_seen_version',
            'wp_seo_custom_settings',
            'wp_seo_notification_preferences',
            'wp_seo_beta_tester',
            'wp_seo_usage_stats',
            'wp_seo_dashboard_widgets'
        );

        // Remove each user meta key
        foreach ($user_meta_keys as $meta_key) {
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
                    $meta_key
                )
            );
        }

        // Remove any user meta keys that start with our prefix
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                'wp_seo_%'
            )
        );
    }

    /**
     * Remove scheduled events
     */
    private static function remove_scheduled_events()
    {
        // List of scheduled events used by the plugin
        $scheduled_events = array(
            'wp_seo_cleanup_cache',
            'wp_seo_daily_analysis',
            'wp_seo_weekly_report',
            'wp_seo_monthly_stats',
            'wp_seo_cache_warmup',
            'wp_seo_performance_check',
            'wp_seo_analyze_post_delayed',
            'wp_seo_bulk_analysis',
            'wp_seo_backup_settings',
            'wp_seo_update_check'
        );

        // Clear each scheduled event
        foreach ($scheduled_events as $event) {
            wp_clear_scheduled_hook($event);

            // Also clear any events with arguments
            $timestamps = wp_next_scheduled($event);
            while ($timestamps) {
                wp_unschedule_event($timestamps, $event);
                $timestamps = wp_next_scheduled($event);
            }
        }

        // Clear any cron events that might have arguments
        $cron_jobs = get_option('cron');
        if (is_array($cron_jobs)) {
            foreach ($cron_jobs as $timestamp => $jobs) {
                if (is_array($jobs)) {
                    foreach ($jobs as $hook => $job_details) {
                        if (strpos($hook, 'wp_seo_') === 0) {
                            wp_unschedule_event($timestamp, $hook);
                        }
                    }
                }
            }
        }
    }

    /**
     * Remove transients
     */
    private static function remove_transients()
    {
        global $wpdb;

        // List of transients used by the plugin
        $transients = array(
            'wp_seo_activated',
            'wp_seo_analysis_cache',
            'wp_seo_bulk_progress',
            'wp_seo_stats_cache',
            'wp_seo_system_info',
            'wp_seo_compatibility_check',
            'wp_seo_update_notice',
            'wp_seo_performance_data',
            'wp_seo_api_response_cache',
            'wp_seo_dashboard_data',
            'wp_seo_recent_posts',
            'wp_seo_popular_content',
            'wp_seo_error_log',
            'wp_seo_debug_info'
        );

        // Remove each transient
        foreach ($transients as $transient) {
            delete_transient($transient);
            delete_site_transient($transient);
        }

        // Remove any transients that start with our prefix using direct database query
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_wp_seo_%',
                '_transient_timeout_wp_seo_%'
            )
        );

        // For multisite
        if (is_multisite()) {
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
                    '_site_transient_wp_seo_%',
                    '_site_transient_timeout_wp_seo_%'
                )
            );
        }
    }

    /**
     * Remove custom database tables
     */
    private static function remove_custom_tables()
    {
        global $wpdb;

        // List of custom tables that might be created by the plugin
        $tables = array(
            $wpdb->prefix . 'wp_seo_analysis_cache',
            $wpdb->prefix . 'wp_seo_performance_logs',
            $wpdb->prefix . 'wp_seo_bulk_queue',
            $wpdb->prefix . 'wp_seo_statistics',
            $wpdb->prefix . 'wp_seo_keywords',
            $wpdb->prefix . 'wp_seo_recommendations',
            $wpdb->prefix . 'wp_seo_history',
            $wpdb->prefix . 'wp_seo_reports',
            $wpdb->prefix . 'wp_seo_settings_backup'
        );

        // Drop each table if it exists
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table}");
        }

        // Remove any tables that start with our prefix
        $plugin_tables = $wpdb->get_results(
            $wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $wpdb->prefix . 'wp_seo_%'
            ),
            ARRAY_N
        );

        foreach ($plugin_tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table[0]}");
        }
    }

    /**
     * Clear various caches
     */
    private static function clear_caches()
    {
        // WordPress object cache
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }

        // Opcode cache
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        /*    // Clear any third-party caches
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
        }

        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache();
        }

        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
        }
 */
        // Clear rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Log the uninstall process
     */
    private static function log_uninstall()
    {
        // Only log if debug was enabled
        $debug_enabled = get_option('wp_seo_enable_debug', false);

        if ($debug_enabled && function_exists('error_log')) {
            $message = sprintf(
                '[WP SEO] Plugin uninstalled at %s by user %s (ID: %d)',
                date('Y-m-d H:i:s'),
                wp_get_current_user()->user_login,
                get_current_user_id()
            );
            error_log($message);
        }

        // Create a temporary file to log uninstall (for debugging purposes)
        $upload_dir = wp_upload_dir();
        $log_file = $upload_dir['basedir'] . '/wp-seo-uninstall.log';

        $log_data = array(
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'user_login' => wp_get_current_user()->user_login,
            'site_url' => site_url(),
            'wp_version' => get_bloginfo('version'),
            'php_version' => PHP_VERSION,
            'plugin_version' => '1.0.0'
        );

        file_put_contents($log_file, json_encode($log_data) . "\n", FILE_APPEND | LOCK_EX);

        // Schedule cleanup of the log file
        wp_schedule_single_event(time() + 86400, 'wp_seo_cleanup_uninstawp_log');
    }

    /**
     * Get statistics before uninstall (for analytics)
     */
    private static function get_uninstawp_stats()
    {
        global $wpdb;

        $stats = array();

        // Count analyzed posts
        $stats['analyzed_posts'] = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_wp_seo_analysis'"
        );

        // Get average score
        $analyses = $wpdb->get_results(
            "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_seo_analysis'"
        );

        $total_score = 0;
        $count = 0;

        foreach ($analyses as $analysis) {
            $data = maybe_unserialize($analysis->meta_value);
            if (isset($data['percentage'])) {
                $total_score += $data['percentage'];
                $count++;
            }
        }

        $stats['average_score'] = $count > 0 ? round($total_score / $count, 1) : 0;

        // Count enabled post types
        $enabled_post_types = get_option('wp_seo_post_types', array());
        $stats['enabled_post_types'] = count($enabled_post_types);

        // Check which features were enabled
        $features = array('h1', 'headings', 'images', 'links', 'readability');
        $enabled_features = 0;

        foreach ($features as $feature) {
            if (get_option('wp_seo_check_' . $feature, true)) {
                $enabled_features++;
            }
        }

        $stats['enabled_features'] = $enabled_features;
        $stats['total_features'] = count($features);

        return $stats;
    }

    /**
     * Cleanup function for the uninstall log
     */
    public static function cleanup_uninstawp_log()
    {
        $upload_dir = wp_upload_dir();
        $log_file = $upload_dir['basedir'] . '/wp-seo-uninstall.log';

        if (file_exists($log_file)) {
            unlink($log_file);
        }
    }

    /**
     * Verify uninstall integrity
     */
    private static function verify_uninstall()
    {
        global $wpdb;

        $verification = array(
            'options_removed' => true,
            'postmeta_removed' => true,
            'usermeta_removed' => true,
            'transients_removed' => true,
            'scheduled_events_removed' => true
        );

        // Check if any options remain
        $remaining_options = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                'wp_seo_%'
            )
        );

        if ($remaining_options > 0) {
            $verification['options_removed'] = false;
        }

        // Check if any post meta remains
        $remaining_postmeta = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
                '_wp_seo_%'
            )
        );

        if ($remaining_postmeta > 0) {
            $verification['postmeta_removed'] = false;
        }

        // Check if any user meta remains
        $remaining_usermeta = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                'wp_seo_%'
            )
        );

        if ($remaining_usermeta > 0) {
            $verification['usermeta_removed'] = false;
        }

        // Check if any transients remain
        $remaining_transients = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_wp_seo_%'
            )
        );

        if ($remaining_transients > 0) {
            $verification['transients_removed'] = false;
        }

        return $verification;
    }
}

// Run the uninstall process
WP_SEO_Uninstaller::uninstall();

// Schedule cleanup of uninstall log
add_action('wp_seo_cleanup_uninstawp_log', array('WP_SEO_Uninstaller', 'cleanup_uninstawp_log'));

/* // Final verification (optional, for debugging)
$verification = WP_SEO_Uninstaller::verify_uninstall();

// If verification fails, log it
if (in_array(false, $verification, true)) {
    if (function_exists('error_log')) {
        error_log('[WP SEO] Uninstall verification failed: ' . json_encode($verification));
    }
} */

// Success message (will only be seen in debug logs)
if (function_exists('error_log')) {
    error_log('[WP SEO] Plugin uninstall completed successfully');
}
