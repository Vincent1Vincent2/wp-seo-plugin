<?php

/**
 * Admin interface and settings management
 * Enhanced to support the new ACF recursive processing system
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * WP SEO Admin Class - Enhanced for ACF Integration
 */
class WP_SEO_Admin
{

    /**
     * Constructor
     */
    public function __construct()
    {
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_notices', array($this, 'admin_notices'));
        add_action('wp_dashboard_setup', array($this, 'add_dashboard_widget'));

        // AJAX handlers for enhanced admin functionality
        add_action('wp_ajax_get_bulk_analysis_posts', array($this, 'ajax_get_bulk_analysis_posts'));
        add_action('wp_ajax_analyze_post_bulk', array($this, 'ajax_analyze_post_bulk'));
    }

    /**
     * Initialize admin
     */
    public function admin_init()
    {
        // Check compatibility
        $this->check_compatibility();

        // Register settings sections
        $this->register_settings_sections();
    }

    /**
     * Admin notices with ACF integration status
     */
    public function admin_notices()
    {
        // Show compatibility warnings
        $issues = wp_seo_check_compatibility();
        if (!empty($issues)) {
            foreach ($issues as $issue) {
                echo '<div class="notice notice-warning"><p><strong>WP SEO:</strong> ' . esc_html($issue) . '</p></div>';
            }
        }
    }

    /**
     * Check compatibility and show warnings
     */
    private function check_compatibility()
    {
        // This is handled by the main plugin class
    }

    /**
     * Register settings sections with new ACF options
     */
    private function register_settings_sections()
    {
        // General Settings Section
        add_settings_section(
            'wp_seo_general_section',
            __('General Settings', 'wp-seo'),
            array($this, 'general_section_callback'),
            'wp_seo_settings'
        );

        // Analysis Settings Section
        add_settings_section(
            'wp_seo_analysis_section',
            __('Analysis Settings', 'wp-seo'),
            array($this, 'analysis_section_callback'),
            'wp_seo_analysis'
        );

        // ACF Integration Section
        add_settings_section(
            'wp_seo_acf_section',
            __('ACF Integration Settings', 'wp-seo'),
            array($this, 'acf_section_callback'),
            'wp_seo_acf'
        );

        // Advanced Settings Section
        add_settings_section(
            'wp_seo_advanced_section',
            __('Advanced Settings', 'wp-seo'),
            array($this, 'advanced_section_callback'),
            'wp_seo_advanced'
        );

        // Add settings fields
        $this->add_settings_fields();
    }

    /**
     * Add settings fields with new ACF options
     */
    private function add_settings_fields()
    {
        // General settings fields
        add_settings_field(
            'wp_seo_post_types',
            __('Enable for Post Types', 'wp-seo'),
            array($this, 'post_types_field_callback'),
            'wp_seo_settings',
            'wp_seo_general_section'
        );

        add_settings_field(
            'wp_seo_min_word_count',
            __('Minimum Word Count', 'wp-seo'),
            array($this, 'min_word_count_field_callback'),
            'wp_seo_settings',
            'wp_seo_general_section'
        );

        add_settings_field(
            'wp_seo_max_word_count',
            __('Maximum Word Count', 'wp-seo'),
            array($this, 'max_word_count_field_callback'),
            'wp_seo_settings',
            'wp_seo_general_section'
        );

        add_settings_field(
            'wp_seo_auto_analyze',
            __('Auto-Analyze on Save', 'wp-seo'),
            array($this, 'auto_analyze_field_callback'),
            'wp_seo_settings',
            'wp_seo_general_section'
        );

        add_settings_field(
            'wp_seo_cache_duration',
            __('Cache Duration (minutes)', 'wp-seo'),
            array($this, 'cache_duration_field_callback'),
            'wp_seo_settings',
            'wp_seo_general_section'
        );

        // Analysis settings fields
        $checks = array(
            'h1' => __('H1 Structure Check', 'wp-seo'),
            'headings' => __('Heading Hierarchy Check', 'wp-seo'),
            'images' => __('Image Optimization Check', 'wp-seo'),
            'links' => __('Link Analysis Check', 'wp-seo'),
            'readability' => __('Readability Analysis', 'wp-seo')
        );

        foreach ($checks as $check => $label) {
            add_settings_field(
                'wp_seo_check_' . $check,
                $label,
                array($this, 'check_field_callback'),
                'wp_seo_analysis',
                'wp_seo_analysis_section',
                array('check' => $check)
            );
        }

        // ACF Integration settings fields
        if (function_exists('get_field_objects')) {
            add_settings_field(
                'wp_seo_acf_enabled',
                __('Enable ACF Integration', 'wp-seo'),
                array($this, 'acf_enabled_field_callback'),
                'wp_seo_acf',
                'wp_seo_acf_section'
            );

            add_settings_field(
                'wp_seo_acf_field_types',
                __('Analyze Field Types', 'wp-seo'),
                array($this, 'acf_field_types_callback'),
                'wp_seo_acf',
                'wp_seo_acf_section'
            );

            add_settings_field(
                'wp_seo_acf_max_depth',
                __('Maximum Nesting Depth', 'wp-seo'),
                array($this, 'acf_max_depth_callback'),
                'wp_seo_acf',
                'wp_seo_acf_section'
            );

            add_settings_field(
                'wp_seo_acf_show_field_paths',
                __('Show Field Paths in Analysis', 'wp-seo'),
                array($this, 'acf_show_paths_callback'),
                'wp_seo_acf',
                'wp_seo_acf_section'
            );
        }

        // Advanced settings fields
        add_settings_field(
            'wp_seo_enable_debug',
            __('Enable Debug Logging', 'wp-seo'),
            array($this, 'debug_field_callback'),
            'wp_seo_advanced',
            'wp_seo_advanced_section'
        );

        add_settings_field(
            'wp_seo_api_timeout',
            __('API Timeout (seconds)', 'wp-seo'),
            array($this, 'api_timeout_field_callback'),
            'wp_seo_advanced',
            'wp_seo_advanced_section'
        );

        add_settings_field(
            'wp_seo_max_analysis_time',
            __('Max Analysis Time (seconds)', 'wp-seo'),
            array($this, 'max_analysis_time_field_callback'),
            'wp_seo_advanced',
            'wp_seo_advanced_section'
        );
    }

    /**
     * Section callbacks
     */
    public function general_section_callback()
    {
        echo '<p>' . __('Configure general SEO analysis settings.', 'wp-seo') . '</p>';
    }

    public function analysis_section_callback()
    {
        echo '<p>' . __('Enable or disable specific SEO checks.', 'wp-seo') . '</p>';
    }

    public function acf_section_callback()
    {
        if (function_exists('get_field_objects')) {
            echo '<p>' . __('Configure how ACF fields are analyzed for SEO content. The plugin will recursively analyze repeaters, flexible content, and groups.', 'wp-seo') . '</p>';
            echo '<div class="notice notice-info inline"><p><strong>' . __('ACF Plugin Detected:', 'wp-seo') . '</strong> ' . __('Advanced Custom Fields integration is available.', 'wp-seo') . '</p></div>';
        } else {
            echo '<div class="notice notice-warning inline"><p><strong>' . __('ACF Plugin Not Found:', 'wp-seo') . '</strong> ' . __('Install and activate Advanced Custom Fields to unlock enhanced SEO analysis.', 'wp-seo') . '</p></div>';
        }
    }

    public function advanced_section_callback()
    {
        echo '<p>' . __('Advanced settings for developers and power users.', 'wp-seo') . '</p>';
    }

    /**
     * Field callbacks
     */
    public function post_types_field_callback()
    {
        $enabled_types = get_option('wp_seo_post_types', array('post', 'page'));
        $post_types = wp_seo_get_supported_post_types();

        echo '<fieldset>';
        foreach ($post_types as $post_type => $label) {
            $checked = in_array($post_type, $enabled_types) ? 'checked' : '';
            echo '<label>';
            echo '<input style="filter: grayscale(1);" type="checkbox" name="wp_seo_post_types[]" value="' . esc_attr($post_type) . '" ' . $checked . '>';
            echo ' ' . esc_html($label);
            echo '</label><br>';
        }
        echo '</fieldset>';
        echo '<p class="description">' . __('Select which post types should have SEO analysis enabled.', 'wp-seo') . '</p>';
    }

    public function min_word_count_field_callback()
    {
        $value = get_option('wp_seo_min_word_count', 300);
        echo '<input type="number" name="wp_seo_min_word_count" value="' . esc_attr($value) . '" min="0" max="10000" />';
        echo '<p class="description">' . __('Minimum word count for good SEO content. Includes words from post content and ACF fields.', 'wp-seo') . '</p>';
    }

    public function max_word_count_field_callback()
    {
        $value = get_option('wp_seo_max_word_count', 2500);
        echo '<input type="number" name="wp_seo_max_word_count" value="' . esc_attr($value) . '" min="100" max="50000" />';
        echo '<p class="description">' . __('Maximum recommended word count before suggesting content splitting.', 'wp-seo') . '</p>';
    }

    public function auto_analyze_field_callback()
    {
        $value = get_option('wp_seo_auto_analyze', true);
        echo '<label>';
        echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_auto_analyze" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . __('Automatically analyze posts when saved', 'wp-seo');
        echo '</label>';
        echo '<p class="description">' . __('Disable this to manually trigger analysis only. ACF fields will be included in automatic analysis.', 'wp-seo') . '</p>';
    }

    public function cache_duration_field_callback()
    {
        $value = get_option('wp_seo_cache_duration', 60);
        echo '<input type="number" name="wp_seo_cache_duration" value="' . esc_attr($value) . '" min="5" max="1440" />';
        echo '<p class="description">' . __('How long to cache analysis results (5-1440 minutes). ACF processing results are included in cache.', 'wp-seo') . '</p>';
    }

    public function check_field_callback($args)
    {
        $check = $args['check'];
        $value = get_option('wp_seo_check_' . $check, true);
        echo '<label>';
        echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_check_' . $check . '" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . __('Enable this check', 'wp-seo');
        echo '</label>';

        // Add ACF-specific descriptions
        if ($check === 'images' && function_exists('get_field_objects')) {
            echo '<p class="description">' . __('Includes images from ACF image and gallery fields.', 'wp-seo') . '</p>';
        } elseif ($check === 'links' && function_exists('get_field_objects')) {
            echo '<p class="description">' . __('Includes links from ACF URL fields and WYSIWYG content.', 'wp-seo') . '</p>';
        }
    }

    // New ACF-specific field callbacks
    public function acf_enabled_field_callback()
    {
        $value = get_option('wp_seo_acf_enabled', true);
        echo '<label>';
        echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_acf_enabled" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . __('Include ACF fields in SEO analysis', 'wp-seo');
        echo '</label>';
        echo '<p class="description">' . __('When enabled, the plugin will recursively analyze all ACF field content including repeaters, flexible content, and groups.', 'wp-seo') . '</p>';
    }

    public function acf_field_types_callback()
    {
        $enabled_types = get_option('wp_seo_acf_field_types', array('text', 'textarea', 'wysiwyg', 'url', 'image', 'gallery'));

        $field_types = array(
            'text' => __('Text Fields', 'wp-seo'),
            'textarea' => __('Textarea Fields', 'wp-seo'),
            'wysiwyg' => __('WYSIWYG Editor Fields', 'wp-seo'),
            'url' => __('URL Fields', 'wp-seo'),
            'email' => __('Email Fields', 'wp-seo'),
            'image' => __('Image Fields', 'wp-seo'),
            'gallery' => __('Gallery Fields', 'wp-seo'),
            'repeater' => __('Repeater Fields', 'wp-seo'),
            'flexible_content' => __('Flexible Content Fields', 'wp-seo'),
            'group' => __('Group Fields', 'wp-seo')
        );

        echo '<fieldset>';
        foreach ($field_types as $type => $label) {
            $checked = in_array($type, $enabled_types) ? 'checked' : '';
            echo '<label>';
            echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_acf_field_types[]" value="' . esc_attr($type) . '" ' . $checked . '>';
            echo ' ' . esc_html($label);
            echo '</label><br>';
        }
        echo '</fieldset>';
        echo '<p class="description">' . __('Select which ACF field types should be analyzed for SEO content.', 'wp-seo') . '</p>';
    }

    public function acf_max_depth_callback()
    {
        $value = get_option('wp_seo_acf_max_depth', 10);
        echo '<input type="number" name="wp_seo_acf_max_depth" value="' . esc_attr($value) . '" min="1" max="20" />';
        echo '<p class="description">' . __('Maximum nesting depth for recursive ACF field processing. Higher values allow deeper nesting but may impact performance.', 'wp-seo') . '</p>';
    }

    public function acf_show_paths_callback()
    {
        $value = get_option('wp_seo_acf_show_field_paths', true);
        echo '<label>';
        echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_acf_show_field_paths" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . __('Show field paths in analysis details', 'wp-seo');
        echo '</label>';
        echo '<p class="description">' . __('Display the full field path (e.g., "content_blocks > row_0 > text_content") in analysis details for debugging.', 'wp-seo') . '</p>';
    }

    public function debug_field_callback()
    {
        $value = get_option('wp_seo_enable_debug', false);
        echo '<label>';
        echo '<input style="filter: grayscale(1);"  type="checkbox" name="wp_seo_enable_debug" value="1" ' . checked($value, true, false) . '>';
        echo ' ' . __('Enable debug logging', 'wp-seo');
        echo '</label>';
        echo '<p class="description">' . __('Logs will be written to the WordPress debug log. Includes ACF processing details.', 'wp-seo') . '</p>';
    }

    public function api_timeout_field_callback()
    {
        $value = get_option('wp_seo_api_timeout', 30);
        echo '<input type="number" name="wp_seo_api_timeout" value="' . esc_attr($value) . '" min="5" max="300" />';
        echo '<p class="description">' . __('Timeout for external API calls.', 'wp-seo') . '</p>';
    }

    public function max_analysis_time_field_callback()
    {
        $value = get_option('wp_seo_max_analysis_time', 60);
        echo '<input type="number" name="wp_seo_max_analysis_time" value="' . esc_attr($value) . '" min="10" max="300" />';
        echo '<p class="description">' . __('Maximum time allowed for content analysis including ACF processing.', 'wp-seo') . '</p>';
    }

    /**
     * Add dashboard widget with ACF insights
     */
    public function add_dashboard_widget()
    {
        wp_add_dashboard_widget(
            'wp_seo_dashboard_widget',
            __('SEO Overview', 'wp-seo'),
            array($this, 'render_dashboard_widget')
        );
    }

    /**
     * Render enhanced dashboard widget
     */
    public function render_dashboard_widget()
    {
        // Get recent analysis data
        $recent_posts = $this->get_recent_analyzed_posts(5);
        $stats = $this->get_seo_stats();
        $acf_stats = $this->get_acf_integration_stats();

        echo '<div class="wp-seo-dashboard-widget">';

        // Stats overview
        echo '<div class="seo-stats">';
        echo '<h4>' . __('SEO Statistics', 'wp-seo') . '</h4>';
        echo '<div class="stats-grid">';
        echo '<div class="stat-item">';
        echo '<span class="stat-number">' . esc_html($stats['total_analyzed']) . '</span>';
        echo '<span class="stat-label">' . __('Posts Analyzed', 'wp-seo') . '</span>';
        echo '</div>';
        echo '<div class="stat-item">';
        echo '<span class="stat-number">' . esc_html($stats['avg_score']) . '%</span>';
        echo '<span class="stat-label">' . __('Average Score', 'wp-seo') . '</span>';
        echo '</div>';
        echo '<div class="stat-item">';
        echo '<span class="stat-number">' . esc_html($stats['needs_improvement']) . '</span>';
        echo '<span class="stat-label">' . __('Need Improvement', 'wp-seo') . '</span>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        // ACF Integration Status
        if (function_exists('get_field_objects')) {
            echo '<div class="acf-integration-stats">';
            echo '<h4>' . __('ACF Integration', 'wp-seo') . '</h4>';
            echo '<div class="acf-stats-grid">';
            echo '<div class="acf-stat-item">';
            echo '<span class="acf-stat-number">' . esc_html($acf_stats['posts_with_acf']) . '</span>';
            echo '<span class="acf-stat-label">' . __('Posts with ACF', 'wp-seo') . '</span>';
            echo '</div>';
            echo '<div class="acf-stat-item">';
            echo '<span class="acf-stat-number">' . esc_html($acf_stats['avg_fields_per_post']) . '</span>';
            echo '<span class="acf-stat-label">' . __('Avg Fields/Post', 'wp-seo') . '</span>';
            echo '</div>';
            echo '<div class="acf-stat-item">';
            echo '<span class="acf-stat-number">' . esc_html($acf_stats['total_acf_words']) . '</span>';
            echo '<span class="acf-stat-label">' . __('ACF Words', 'wp-seo') . '</span>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }

        // Recent posts
        if (!empty($recent_posts)) {
            echo '<div class="recent-posts">';
            echo '<h4>' . __('Recently Analyzed', 'wp-seo') . '</h4>';
            echo '<ul>';
            foreach ($recent_posts as $post) {
                $score_class = wp_seo_get_score_class($post['percentage']);
                echo '<li>';
                echo '<a href="' . esc_url(get_edit_post_link($post['ID'])) . '">';
                echo esc_html($post['title']);
                echo '</a>';
                echo ' <span class="score-badge ' . esc_attr($score_class) . '">' . esc_html($post['percentage']) . '%</span>';
                if (!empty($post['acf_fields'])) {
                    echo ' <span class="acf-indicator" title="' . esc_attr(sprintf(__('%d ACF fields processed', 'wp-seo'), $post['acf_fields'])) . '">🔗</span>';
                }
                echo '</li>';
            }
            echo '</ul>';
            echo '</div>';
        }

        // Quick actions
        echo '<div class="quick-actions">';
        echo '<p>';
        echo '<a href="' . esc_url(admin_url('admin.php?page=wp-seo-dashboard')) . '" class="button button-primary button-black">';
        echo __('View Full Dashboard', 'wp-seo');
        echo '</a> ';
        echo '<a href="' . esc_url(admin_url('admin.php?page=wp-seo-bulk')) . '" class="button button-black--outline">';
        echo __('Bulk Analysis', 'wp-seo');
        echo '</a>';
        echo '</p>';
        echo '</div>';

        echo '</div>';

        // Add enhanced widget styles
        echo '<style>
        .wp-seo-dashboard-widget .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        .wp-seo-dashboard-widget .stat-item {
            text-align: center;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .wp-seo-dashboard-widget .stat-number {
            display: block;
            font-size: 18px;
            font-weight: bold;
            color: #23282d;
        }
        .wp-seo-dashboard-widget .stat-label {
            font-size: 12px;
            color: #666;
        }
        .wp-seo-dashboard-widget .acf-integration-stats {
            margin: 15px 0;
            padding: 10px;
            background: #e8f5e8;
            border-radius: 4px;
        }
        .wp-seo-dashboard-widget .acf-stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 8px;
        }
        .wp-seo-dashboard-widget .acf-stat-item {
            text-align: center;
            padding: 6px;
            background: white;
            border-radius: 3px;
            font-size: 11px;
        }
        .wp-seo-dashboard-widget .acf-stat-number {
            display: block;
            font-weight: bold;
            color: #155724;
        }
        .wp-seo-dashboard-widget .recent-posts ul {
            margin: 0;
        }
        .wp-seo-dashboard-widget .recent-posts li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }
        .wp-seo-dashboard-widget .score-badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            color: white;
        }
        .wp-seo-dashboard-widget .score-badge.score-excellent { background: #4CAF50; }
        .wp-seo-dashboard-widget .score-badge.score-good { background: #8BC34A; }
        .wp-seo-dashboard-widget .score-badge.score-warning { background: #FF9800; }
        .wp-seo-dashboard-widget .score-badge.score-poor { background: #f44336; }
        .wp-seo-dashboard-widget .acf-indicator {
            font-size: 12px;
            opacity: 0.7;
        }
        </style>';
    }

    /**
     * Get recent analyzed posts with ACF information
     */
    private function get_recent_analyzed_posts($limit = 5)
    {
        global $wpdb;

        $results = $wpdb->get_results($wpdb->prepare("
            SELECT p.ID, p.post_title as title, pm.meta_value as analysis
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_wp_seo_analysis'
            AND p.post_status = 'publish'
            ORDER BY p.post_modified DESC
            LIMIT %d
        ", $limit));

        $posts = array();
        foreach ($results as $result) {
            $analysis = maybe_unserialize($result->analysis);
            if (is_array($analysis) && isset($analysis['percentage'])) {
                $post_data = array(
                    'ID' => $result->ID,
                    'title' => $result->title,
                    'percentage' => $analysis['percentage'],
                    'acf_fields' => 0
                );

                // Add ACF field count if available
                if (!empty($analysis['field_details'])) {
                    $post_data['acf_fields'] = count($analysis['field_details']);
                }

                $posts[] = $post_data;
            }
        }

        return $posts;
    }

    /**
     * Get enhanced SEO statistics
     */
    public function get_seo_stats()
    {
        global $wpdb;

        $results = $wpdb->get_results("
            SELECT pm.meta_value as analysis
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_wp_seo_analysis'
            AND p.post_status = 'publish'
        ");

        $total_analyzed = 0;
        $total_score = 0;
        $needs_improvement = 0;

        foreach ($results as $result) {
            $analysis = maybe_unserialize($result->analysis);
            if (is_array($analysis) && isset($analysis['percentage'])) {
                $total_analyzed++;
                $total_score += $analysis['percentage'];

                if ($analysis['percentage'] < 70) {
                    $needs_improvement++;
                }
            }
        }

        return array(
            'total_analyzed' => $total_analyzed,
            'avg_score' => $total_analyzed > 0 ? round($total_score / $total_analyzed) : 0,
            'needs_improvement' => $needs_improvement
        );
    }

    /**
     * Get ACF integration statistics
     */
    public function get_acf_integration_stats()
    {
        global $wpdb;

        $stats = array(
            'posts_with_acf' => 0,
            'total_acf_fields' => 0,
            'avg_fields_per_post' => 0,
            'total_acf_words' => 0
        );

        if (!function_exists('get_field_objects')) {
            return $stats;
        }

        $results = $wpdb->get_results("
            SELECT pm.meta_value as analysis
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE pm.meta_key = '_wp_seo_analysis'
            AND p.post_status = 'publish'
        ");

        $posts_with_acf = 0;
        $total_fields = 0;
        $total_words = 0;

        foreach ($results as $result) {
            $analysis = maybe_unserialize($result->analysis);
            if (is_array($analysis) && !empty($analysis['field_details'])) {
                $posts_with_acf++;
                $field_count = count($analysis['field_details']);
                $total_fields += $field_count;

                // Count words from ACF fields
                foreach ($analysis['field_details'] as $field_detail) {
                    $total_words += $field_detail['word_count'] ?? 0;
                }
            }
        }

        $stats['posts_with_acf'] = $posts_with_acf;
        $stats['total_acf_fields'] = $total_fields;
        $stats['avg_fields_per_post'] = $posts_with_acf > 0 ? round($total_fields / $posts_with_acf, 1) : 0;
        $stats['total_acf_words'] = $total_words;

        return $stats;
    }

    /**
     * AJAX handler for getting bulk analysis posts
     */
    public function ajax_get_bulk_analysis_posts()
    {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_bulk_nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }

        $post_type = sanitize_text_field($_POST['post_type']);
        $post_status = sanitize_text_field($_POST['post_status']);
        $analysis_mode = sanitize_text_field($_POST['analysis_mode']);

        // Build query args
        $args = array(
            'post_type' => $post_type,
            'post_status' => $post_status === 'any' ? array('publish', 'draft', 'private') : $post_status,
            'posts_per_page' => -1,
            'fields' => array('ID', 'post_title')
        );

        // Filter based on analysis mode
        if ($analysis_mode === 'missing') {
            $args['meta_query'] = array(
                array(
                    'key' => '_wp_seo_analysis',
                    'compare' => 'NOT EXISTS'
                )
            );
        } elseif ($analysis_mode === 'stale') {
            $cache_duration = get_option('wp_seo_cache_duration', 60) * 60;
            $cutoff_time = date('Y-m-d H:i:s', time() - $cache_duration);

            $args['meta_query'] = array(
                'relation' => 'AND',
                array(
                    'key' => '_wp_seo_analysis',
                    'compare' => 'EXISTS'
                ),
                array(
                    'key' => '_wp_seo_last_analyzed',
                    'value' => $cutoff_time,
                    'compare' => '<',
                    'type' => 'DATETIME'
                )
            );
        }

        $posts = get_posts($args);

        $post_data = array();
        foreach ($posts as $post) {
            $post_data[] = array(
                'ID' => $post->ID,
                'title' => $post->post_title
            );
        }

        wp_send_json_success($post_data);
    }

    /**
     * AJAX handler for bulk post analysis
     */
    public function ajax_analyze_post_bulk()
    {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_bulk_nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }

        $post_id = intval($_POST['post_id']);

        try {
            // Run analysis using the new recursive system
            $analysis = wp_analyze_post_seo_recursive($post_id);

            if ($analysis && (!isset($analysis['success']) || $analysis['success'] !== false)) {
                // Cache the results
                update_post_meta($post_id, '_wp_seo_analysis', $analysis);
                update_post_meta($post_id, '_wp_seo_last_analyzed', current_time('mysql'));

                $response_data = array(
                    'percentage' => $analysis['percentage'] ?? 0,
                    'total_score' => $analysis['total_score'] ?? 0,
                    'max_score' => $analysis['max_score'] ?? 0,
                    'grade' => $analysis['grade'] ?? 'F'
                );

                // Add ACF processing info
                if (!empty($analysis['field_details'])) {
                    $response_data['acf_fields_processed'] = count($analysis['field_details']);

                    $acf_word_count = 0;
                    foreach ($analysis['field_details'] as $field_detail) {
                        $acf_word_count += $field_detail['word_count'] ?? 0;
                    }
                    $response_data['acf_words'] = $acf_word_count;
                }

                wp_send_json_success($response_data);
            } else {
                wp_send_json_error(array('message' => 'Analysis failed'));
            }
        } catch (Exception $e) {
            wp_send_json_error(array('message' => 'Analysis error: ' . $e->getMessage()));
        }
    }
}

/**
 * Enhanced dashboard page rendering
 */
function wp_seo_render_dashboard_page()
{
?>
    <div class="wrap">
        <h1><?php _e('SEO Dashboard', 'wp-seo'); ?></h1>

        <?php
        // Get statistics
        $admin = new WP_SEO_Admin();
        $stats = $admin->get_seo_stats();
        $acf_stats = $admin->get_acf_integration_stats();
        ?>

        <div class="wp-seo-dashboard">
            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <h3><?php echo esc_html($stats['total_analyzed']); ?></h3>
                    <p><?php _e('Posts Analyzed', 'wp-seo'); ?></p>
                </div>
                <div class="stat-card">
                    <h3><?php echo esc_html($stats['avg_score']); ?>%</h3>
                    <p><?php _e('Average Score', 'wp-seo'); ?></p>
                </div>
                <div class="stat-card">
                    <h3><?php echo esc_html($stats['needs_improvement']); ?></h3>
                    <p><?php _e('Need Improvement', 'wp-seo'); ?></p>
                </div>
                <?php if (function_exists('get_field_objects')): ?>
                    <div class="stat-card acf-stat-card">
                        <h3><?php echo esc_html($acf_stats['posts_with_acf']); ?></h3>
                        <p><?php _e('Posts with ACF Fields', 'wp-seo'); ?></p>
                        <small><?php echo esc_html($acf_stats['total_acf_words']); ?> <?php _e('words from ACF', 'wp-seo'); ?></small>
                    </div>
                <?php endif; ?>
            </div>



            <!-- Recent Analysis Table -->
            <div class="recent-analysis">
                <h2><?php _e('Recent Analysis', 'wp-seo'); ?></h2>
                <?php wp_seo_render_analysis_table(); ?>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2><?php _e('Quick Actions', 'wp-seo'); ?></h2>
                <p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-seo-bulk')); ?>" class="button button-primary button-black">
                        <?php _e('Run Bulk Analysis', 'wp-seo'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wp-seo-settings')); ?>" class="button button-black--outline">
                        <?php _e('Settings', 'wp-seo'); ?>
                    </a>
                    <?php if (function_exists('get_field_objects')): ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wp-seo-settings&tab=acf')); ?>" class="button button-black--outline">
                            <?php _e('ACF Settings', 'wp-seo'); ?>
                        </a>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <style>
            .wp-seo-dashboard .stats-cards {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }

            .wp-seo-dashboard .stat-card {
                background: white;
                padding: 20px;
                border: 1px solid #e1e4e7;
                border-radius: 8px;
                text-align: center;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
            }

            .wp-seo-dashboard .stat-card.acf-stat-card {
                background: linear-gradient(135deg, #e8f5e8, #d4ede4);
                border-color: #4CAF50;
            }

            .wp-seo-dashboard .stat-card h3 {
                font-size: 2em;
                margin: 0 0 10px 0;
                color: #2c3e50;
            }

            .wp-seo-dashboard .stat-card p {
                margin: 0;
                color: #6c757d;
            }

            .wp-seo-dashboard .stat-card small {
                display: block;
                margin-top: 5px;
                font-size: 0.8em;
                color: #4CAF50;
                font-weight: bold;
            }

            .wp-seo-dashboard .acf-integration-panel {
                background: white;
                padding: 20px;
                border: 1px solid #e1e4e7;
                border-radius: 8px;
                margin-bottom: 20px;
            }

            .wp-seo-dashboard .acf-status-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 15px;
                margin-top: 15px;
            }

            .wp-seo-dashboard .acf-status-item {
                display: flex;
                align-items: flex-start;
                gap: 12px;
                padding: 15px;
                background: #f8f9fa;
                border-radius: 6px;
                border-left: 4px solid #4CAF50;
            }

            .wp-seo-dashboard .acf-status-icon {
                font-size: 20px;
            }

            .wp-seo-dashboard .acf-status-content strong {
                display: block;
                margin-bottom: 5px;
                color: #2c3e50;
            }

            .wp-seo-dashboard .acf-status-content p {
                margin: 0;
                font-size: 13px;
                color: #6c757d;
            }

            .wp-seo-dashboard .recent-analysis,
            .wp-seo-dashboard .quick-actions {
                background: white;
                padding: 20px;
                border: 1px solid #e1e4e7;
                border-radius: 8px;
                margin-bottom: 20px;
            }
        </style>
    </div>
<?php
}

/**
 * Settings page rendering with ACF options and URL parameter support
 */
function wp_seo_render_settings_page()
{
?>
    <div class="wrap">
        <h1><?php _e('SEO Settings', 'wp-seo'); ?></h1>

        <?php settings_errors(); ?>

        <h2 class="nav-tab-wrapper">
            <a href="#general" class="nav-tab nav-tab-active" data-tab="general"><?php _e('General', 'wp-seo'); ?></a>
            <a href="#analysis" class="nav-tab" data-tab="analysis"><?php _e('Analysis', 'wp-seo'); ?></a>
            <?php if (function_exists('get_field_objects')): ?>
                <a href="#acf" class="nav-tab" data-tab="acf"><?php _e('ACF Integration', 'wp-seo'); ?></a>
            <?php endif; ?>
            <a href="#advanced" class="nav-tab" data-tab="advanced"><?php _e('Advanced', 'wp-seo'); ?></a>
        </h2>

        <div id="general" class="tab-content">
            <form method="post" action="options.php">
                <?php
                settings_fields('wp_seo_settings');
                do_settings_sections('wp_seo_settings');
                $attributes = array('data-style' => 'button-black');
                submit_button("Save Changes", '', '', true, $attributes);
                ?>
            </form>

        </div>

        <div id="analysis" class="tab-content" style="display:none;">
            <form method="post" action="options.php">
                <?php
                settings_fields('wp_seo_analysis');
                do_settings_sections('wp_seo_analysis');
                submit_button("Save Changes", '', '', true, $attributes);
                ?>
            </form>
        </div>

        <?php if (function_exists('get_field_objects')): ?>
            <div id="acf" class="tab-content" style="display:none;">
                <form method="post" action="options.php">
                    <?php
                    settings_fields('wp_seo_acf');
                    do_settings_sections('wp_seo_acf');
                    submit_button("Save Changes", '', '', true, $attributes);
                    ?>
                </form>
            </div>
        <?php endif; ?>

        <div id="advanced" class="tab-content" style="display:none;">
            <form method="post" action="options.php">
                <?php
                settings_fields('wp_seo_advanced');
                do_settings_sections('wp_seo_advanced');
                submit_button("Save Changes", '', '', true, $attributes);
                ?>
            </form>
        </div>

        <script>
            jQuery(document).ready(function($) {
                // Function to switch tabs
                function switchTab(tabId) {
                    // Update tabs
                    $('.nav-tab').removeClass('nav-tab-active');
                    $('[data-tab="' + tabId + '"]').addClass('nav-tab-active');

                    // Update content
                    $('.tab-content').hide();
                    $('#' + tabId).show();
                }

                // Check URL parameter on page load
                const urlParams = new URLSearchParams(window.location.search);
                const activeTab = urlParams.get('tab');
                const validTabs = ['general', 'analysis', 'acf', 'advanced'];

                if (activeTab && validTabs.includes(activeTab)) {
                    switchTab(activeTab);
                }

                // Handle tab clicks
                $('.nav-tab').on('click', function(e) {
                    e.preventDefault();

                    const tabId = $(this).data('tab');
                    switchTab(tabId);

                    // Update URL without page reload
                    const newUrl = new URL(window.location);
                    newUrl.searchParams.set('tab', tabId);
                    window.history.pushState({}, '', newUrl);
                });

                // Handle browser back/forward buttons
                window.addEventListener('popstate', function() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const activeTab = urlParams.get('tab') || 'general';
                    switchTab(activeTab);
                });
            });
        </script>

        <style>
            .tab-content {
                padding: 20px 0;
            }

            input[type=checkbox]:checked::before {
                filter: grayscale(1) brightness(0) !important;
            }

            [data-style="button-black"] {
                background: black !important;
                color: white !important;
                border-color: white !important;
            }

            [data-style="button-black"]:hover {
                background: white !important;
                color: black !important;
                border-color: black !important;
            }

            a:focus {
                box-shadow: 0 0 0 2px #000000 !important;
            }

            .notice-info {
                border-left-color: rgb(0, 0, 0);
            }

            input[type=checkbox]:focus,
            input[type=color]:focus,
            input[type=date]:focus,
            input[type=datetime-local]:focus,
            input[type=datetime]:focus,
            input[type=email]:focus,
            input[type=month]:focus,
            input[type=number]:focus,
            input[type=password]:focus,
            input[type=radio]:focus,
            input[type=search]:focus,
            input[type=tel]:focus,
            input[type=text]:focus,
            input[type=time]:focus,
            input[type=url]:focus,
            input[type=week]:focus,
            select:focus,
            textarea:focus {
                border-color: rgb(0, 0, 0);
                box-shadow: 0 0 0 1px rgb(0, 0, 0);
            }
        </style>
    </div>
<?php
}

/**
 * Enhanced bulk analysis page with ACF processing information
 */
function wp_seo_render_bulk_page()
{
?>
    <div class="wrap">
        <h1><?php _e('Bulk SEO Analysis', 'wp-seo'); ?></h1>



        <div class="wp-seo-bulk-analysis">
            <div class="bulk-controls">
                <h2><?php _e('Select Posts to Analyze', 'wp-seo'); ?></h2>

                <form id="bulk-analysis-form">
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Post Type', 'wp-seo'); ?></th>
                            <td>
                                <select name="post_type" id="post_type">
                                    <?php
                                    $post_types = wp_seo_get_supported_post_types();
                                    foreach ($post_types as $post_type => $label) {
                                        echo '<option value="' . esc_attr($post_type) . '">' . esc_html($label) . '</option>';
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Post Status', 'wp-seo'); ?></th>
                            <td>
                                <select name="post_status" id="post_status">
                                    <option value="publish"><?php _e('Published', 'wp-seo'); ?></option>
                                    <option value="draft"><?php _e('Draft', 'wp-seo'); ?></option>
                                    <option value="any"><?php _e('Any Status', 'wp-seo'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Analysis Mode', 'wp-seo'); ?></th>
                            <td>
                                <label>
                                    <input type="radio" name="analysis_mode" value="missing" checked>
                                    <?php _e('Only posts without analysis', 'wp-seo'); ?>
                                </label><br>
                                <label>
                                    <input type="radio" name="analysis_mode" value="stale">
                                    <?php _e('Only posts with stale analysis', 'wp-seo'); ?>
                                </label><br>
                                <label>
                                    <input type="radio" name="analysis_mode" value="all">
                                    <?php _e('All posts (force refresh)', 'wp-seo'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="button" id="start-bulk-analysis" class="button button-primary button-black">
                            <?php _e('Start Bulk Analysis', 'wp-seo'); ?>
                        </button>
                        <button type="button" id="stop-bulk-analysis" class="button" style="display:none;">
                            <?php _e('Stop Analysis', 'wp-seo'); ?>
                        </button>
                    </p>
                </form>
            </div>

            <div class="bulk-progress" id="bulk-progress" style="display:none;">
                <h3><?php _e('Analysis Progress', 'wp-seo'); ?></h3>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%"></div>
                </div>
                <p class="progress-text">0 / 0 posts analyzed</p>
                <div class="progress-stats" style="display:none;">
                    <span class="stat" id="acf-fields-processed">0 ACF fields processed</span>
                    <span class="stat" id="acf-words-analyzed">0 ACF words analyzed</span>
                </div>
                <div class="progress-log" style="max-height: 300px; overflow-y: auto; background: #f9f9f9; padding: 10px; border: 1px solid #ddd;"></div>
            </div>

            <div class="bulk-results" id="bulk-results" style="display:none;">
                <h3><?php _e('Analysis Complete', 'wp-seo'); ?></h3>
                <div class="results-summary"></div>
            </div>
        </div>

        <script>
            jQuery(document).ready(function($) {
                let bulkAnalysis = {
                    running: false,
                    posts: [],
                    current: 0,
                    totalAcfFields: 0,
                    totalAcfWords: 0,

                    start: function() {
                        if (this.running) return;

                        this.running = true;
                        this.totalAcfFields = 0;
                        this.totalAcfWords = 0;
                        $('#start-bulk-analysis').hide();
                        $('#stop-bulk-analysis').show();
                        $('#bulk-progress').show();
                        $('.progress-stats').show();

                        // Get posts to analyze
                        this.getPosts();
                    },

                    stop: function() {
                        this.running = false;
                        $('#start-bulk-analysis').show();
                        $('#stop-bulk-analysis').hide();
                    },

                    getPosts: function() {
                        const data = {
                            action: 'get_bulk_analysis_posts',
                            post_type: $('#post_type').val(),
                            post_status: $('#post_status').val(),
                            analysis_mode: $('input[name="analysis_mode"]:checked').val(),
                            nonce: '<?php echo wp_create_nonce('wp_seo_bulk_nonce'); ?>'
                        };

                        $.post(ajaxurl, data, (response) => {
                            if (response.success) {
                                this.posts = response.data;
                                this.current = 0;
                                this.updateProgress();
                                this.analyzeNext();
                            }
                        });
                    },

                    analyzeNext: function() {
                        if (!this.running || this.current >= this.posts.length) {
                            this.complete();
                            return;
                        }

                        const post = this.posts[this.current];
                        this.logMessage('Analyzing: ' + post.title);

                        const data = {
                            action: 'analyze_post_bulk',
                            post_id: post.ID,
                            nonce: '<?php echo wp_create_nonce('wp_seo_bulk_nonce'); ?>'
                        };

                        $.post(ajaxurl, data, (response) => {
                            this.current++;
                            this.updateProgress();

                            if (response.success) {
                                let message = '✓ Completed: ' + post.title + ' (Score: ' + response.data.percentage + '%)';

                                // Add ACF information if available
                                if (response.data.acf_fields_processed) {
                                    this.totalAcfFields += response.data.acf_fields_processed;
                                    message += ' [' + response.data.acf_fields_processed + ' ACF fields]';
                                }

                                if (response.data.acf_words) {
                                    this.totalAcfWords += response.data.acf_words;
                                }

                                this.logMessage(message);
                                this.updateAcfStats();
                            } else {
                                this.logMessage('✗ Failed: ' + post.title + ' - ' + response.data.message);
                            }

                            setTimeout(() => this.analyzeNext(), 100);
                        });
                    },

                    updateProgress: function() {
                        const percentage = this.posts.length > 0 ? (this.current / this.posts.length) * 100 : 0;
                        $('.progress-fill').css('width', percentage + '%');
                        $('.progress-text').text(this.current + ' / ' + this.posts.length + ' posts analyzed');
                    },

                    updateAcfStats: function() {
                        $('#acf-fields-processed').text(this.totalAcfFields + ' ACF fields processed');
                        $('#acf-words-analyzed').text(this.totalAcfWords + ' ACF words analyzed');
                    },

                    logMessage: function(message) {
                        const timestamp = new Date().toLocaleTimeString();
                        $('.progress-log').append('<div>[' + timestamp + '] ' + message + '</div>');
                        $('.progress-log').scrollTop($('.progress-log')[0].scrollHeight);
                    },

                    complete: function() {
                        this.running = false;
                        $('#start-bulk-analysis').show();
                        $('#stop-bulk-analysis').hide();
                        $('#bulk-results').show();

                        let summaryHtml = '<p><strong>Analysis completed!</strong></p>' +
                            '<p>' + this.current + ' posts were analyzed.</p>';

                        if (this.totalAcfFields > 0) {
                            summaryHtml += '<p><strong>ACF Integration Results:</strong></p>' +
                                '<ul>' +
                                '<li>' + this.totalAcfFields + ' ACF fields processed</li>' +
                                '<li>' + this.totalAcfWords + ' words analyzed from ACF fields</li>' +
                                '</ul>';
                        }

                        summaryHtml += '<p><a href="<?php echo admin_url('admin.php?page=wp-seo-dashboard'); ?>">View Dashboard</a></p>';

                        $('.results-summary').html(summaryHtml);
                    }
                };

                $('#start-bulk-analysis').click(() => bulkAnalysis.start());
                $('#stop-bulk-analysis').click(() => bulkAnalysis.stop());
            });
        </script>

        <style>
            .wp-seo-bulk-analysis .bulk-controls {
                background: white;
                padding: 20px;
                border: 1px solid #e1e4e7;
                border-radius: 8px;
                margin-bottom: 20px;
            }

            .wp-seo-bulk-analysis .bulk-progress,
            .wp-seo-bulk-analysis .bulk-results {
                background: white;
                padding: 20px;
                border: 1px solid #e1e4e7;
                border-radius: 8px;
                margin-bottom: 20px;
            }

            .wp-seo-bulk-analysis .progress-bar {
                width: 100%;
                height: 20px;
                background: #e1e4e7;
                border-radius: 10px;
                overflow: hidden;
                margin: 10px 0;
            }

            .wp-seo-bulk-analysis .progress-fill {
                height: 100%;
                background: linear-gradient(90deg, #000000, #764ba2);
                transition: width 0.3s ease;
            }

            .wp-seo-bulk-analysis .progress-stats {
                display: flex;
                gap: 20px;
                margin: 10px 0;
                font-size: 13px;
                color: #6c757d;
            }

            .wp-seo-bulk-analysis .progress-stats .stat {
                background: #f8f9fa;
                padding: 5px 10px;
                border-radius: 4px;
                border: 1px solid #e1e4e7;
            }


            .button-black {
                background: black !important;
                color: white !important;
                border-color: white !important;
            }

            .button-black:hover {
                background: white !important;
                color: black !important;
                border-color: black !important;
            }


            input[type=checkbox]:checked::before,
            input[type=radio]:checked:before {
                filter: grayscale(1) brightness(0) !important;
            }

            [data-style="button-black"] {
                background: black !important;
                color: white !important;
                border-color: white !important;
            }

            [data-style="button-black"]:hover {
                background: white !important;
                color: black !important;
                border-color: black !important;
            }

            a:focus {
                box-shadow: 0 0 0 2px #000000 !important;
            }

            .notice-info {
                border-left-color: rgb(0, 0, 0);
            }

            input[type=checkbox]:focus,
            input[type=color]:focus,
            input[type=date]:focus,
            input[type=datetime-local]:focus,
            input[type=datetime]:focus,
            input[type=email]:focus,
            input[type=month]:focus,
            input[type=number]:focus,
            input[type=password]:focus,
            input[type=radio]:focus,
            input[type=search]:focus,
            input[type=tel]:focus,
            input[type=text]:focus,
            input[type=time]:focus,
            input[type=url]:focus,
            input[type=week]:focus,
            select:focus,
            textarea:focus {
                border-color: rgb(0, 0, 0);
                box-shadow: 0 0 0 1px rgb(0, 0, 0);
            }
        </style>
    </div>
<?php
}

/**
 * Enhanced analysis table with ACF information
 */
function wp_seo_render_analysis_table($limit = 20)
{
    global $wpdb;

    $results = $wpdb->get_results($wpdb->prepare("
        SELECT p.ID, p.post_title, p.post_type, p.post_status, pm.meta_value as analysis, pm2.meta_value as last_analyzed
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
        LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_wp_seo_last_analyzed'
        WHERE pm.meta_key = '_wp_seo_analysis'
        ORDER BY p.post_modified DESC
        LIMIT %d
    ", $limit));

    if (empty($results)) {
        echo '<p>' . __('No analyzed posts found.', 'wp-seo') . '</p>';
        return;
    }

    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>' . __('Post', 'wp-seo') . '</th>';
    echo '<th>' . __('Type', 'wp-seo') . '</th>';
    echo '<th>' . __('Score', 'wp-seo') . '</th>';
    echo '<th>' . __('Grade', 'wp-seo') . '</th>';
    if (function_exists('get_field_objects')) {
        echo '<th>' . __('ACF Fields', 'wp-seo') . '</th>';
    }
    echo '<th>' . __('Last Analyzed', 'wp-seo') . '</th>';
    echo '<th>' . __('Actions', 'wp-seo') . '</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($results as $result) {
        $analysis = maybe_unserialize($result->analysis);
        if (!is_array($analysis)) continue;

        $percentage = $analysis['percentage'] ?? 0;
        $grade = $analysis['grade'] ?? 'F';
        $score_class = wp_seo_get_score_class($percentage);
        $last_analyzed = $result->last_analyzed ? human_time_diff(strtotime($result->last_analyzed)) . ' ago' : 'Unknown';

        // ACF field information
        $acf_field_count = 0;
        $acf_word_count = 0;
        if (!empty($analysis['field_details'])) {
            $acf_field_count = count($analysis['field_details']);
            foreach ($analysis['field_details'] as $field_detail) {
                $acf_word_count += $field_detail['word_count'] ?? 0;
            }
        }

        echo '<tr>';
        echo '<td><strong><a href="' . esc_url(get_edit_post_link($result->ID)) . '">' . esc_html($result->post_title) . '</a></strong></td>';
        echo '<td>' . esc_html(get_post_type_object($result->post_type)->label) . '</td>';
        echo '<td><span class="score-badge ' . esc_attr($score_class) . '">' . esc_html($percentage) . '%</span></td>';
        echo '<td><strong>' . esc_html($grade) . '</strong></td>';

        if (function_exists('get_field_objects')) {
            echo '<td>';
            if ($acf_field_count > 0) {
                echo '<span class="acf-info" title="' . esc_attr(sprintf(__('%d words from ACF fields', 'wp-seo'), $acf_word_count)) . '">';
                echo esc_html($acf_field_count) . ' 🔗';
                echo '</span>';
            } else {
                echo '—';
            }
            echo '</td>';
        }

        echo '<td>' . esc_html($last_analyzed) . '</td>';
        echo '<td>';
        echo '<a href="' . esc_url(get_edit_post_link($result->ID)) . '" class="button button-small button-black">' . __('Edit', 'wp-seo') . '</a> ';
        echo '<a href="' . esc_url(get_permalink($result->ID)) . '" class="button button-small button-black--outline" target="_blank">' . __('View', 'wp-seo') . '</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';

    echo '<style>
    .acf-info {
        color: #4CAF50;
        font-weight: 600;
        cursor: help;

            input[type=checkbox]:checked::before {
                filter: grayscale(1) brightness(0) !important;
            }

            [data-style="button-black"] {
                background: black !important;
                color: white !important;
                border-color: white !important;
            }

            [data-style="button-black"]:hover {
                background: white !important;
                color: black !important;
                border-color: black !important;
            }

            a:focus {
                box-shadow: 0 0 0 2px #000000 !important;
            }

            .notice-info {
                border-left-color: rgb(0, 0, 0);
            }

            input[type=checkbox]:focus,
            input[type=color]:focus,
            input[type=date]:focus,
            input[type=datetime-local]:focus,
            input[type=datetime]:focus,
            input[type=email]:focus,
            input[type=month]:focus,
            input[type=number]:focus,
            input[type=password]:focus,
            input[type=radio]:focus,
            input[type=search]:focus,
            input[type=tel]:focus,
            input[type=text]:focus,
            input[type=time]:focus,
            input[type=url]:focus,
            input[type=week]:focus,
            select:focus,
            textarea:focus {
                border-color: rgb(0, 0, 0);
                box-shadow: 0 0 0 1px rgb(0, 0, 0);
            }
        
    }
    </style>';
}
