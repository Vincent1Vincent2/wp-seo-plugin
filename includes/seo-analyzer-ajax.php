<?php

/**
 * AJAX handlers for SEO analyzer
 * Updated to work with the new recursive ACF processing system
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX handler for analyzing a post
 */
function wp_seo_ajax_analyze_post()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    // Check permissions
    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    // Get post content if provided (for real-time analysis)
    $content = isset($_POST['content']) ? $_POST['content'] : null;

    try {
        // If content is provided, do real-time analysis
        if ($content !== null) {
            $analysis = wp_seo_analyze_content_realtime($post_id, $content);
        } else {
            // Full analysis from saved post using the new recursive system
            $analysis = wp_analyze_post_seo_recursive($post_id);

            // Cache the results
            if ($analysis && (!isset($analysis['success']) || $analysis['success'] !== false)) {
                update_post_meta($post_id, '_wp_seo_analysis', $analysis);
                update_post_meta($post_id, '_wp_seo_last_analyzed', current_time('mysql'));
            }
        }

        if (!$analysis || (isset($analysis['success']) && $analysis['success'] === false)) {
            wp_send_json_error(array('message' => 'Analysis failed'));
        }

        wp_send_json_success($analysis);
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'Analysis error: ' . $e->getMessage()));
    }
}

/**
 * AJAX handler for running individual checks
 */
function wp_seo_ajax_run_check()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    // Check permissions
    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    $check_type = sanitize_text_field($_POST['check_type']);
    $content = isset($_POST['content']) ? $_POST['content'] : '';

    try {
        $result = wp_seo_run_individual_check($post_id, $check_type, $content);
        wp_send_json_success($result);
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'Check failed: ' . $e->getMessage()));
    }
}

/**
 * Enhanced real-time content analysis for live updates
 * Updated to use the new recursive ACF processing system
 *
 * @param int $post_id Post ID
 * @param string $content Current content being edited
 * @return array Analysis results
 */
function wp_seo_analyze_content_realtime($post_id, $content)
{

    // Initialize results
    $analysis = array(
        'post_id' => $post_id,
        'realtime' => true,
        'content_analysis' => array(
            'total_content' => '',
            'word_count' => 0,
            'heading_structure' => array(),
            'images' => array(),
            'links' => array(),
            'paragraphs' => array(),
            'sentences' => array(),
            'content_metrics' => array()
        ),
        'checks' => array(),
        'recommendations' => array(),
        'performance_metrics' => array(
            'analysis_start_time' => microtime(true)
        ),
        'timestamp' => current_time('mysql')
    );

    // Analyze the provided content first
    $content_analysis = wp_analyze_content_for_seo($content, 'realtime_content');
    $analysis['content_analysis'] = $content_analysis;

    // Get ACF fields using the new recursive system if available
    if (function_exists('get_field_objects')) {
        $acf_content_sources = array();
        $acf_processing_result = wp_extract_awp_acf_content_recursive(
            $post_id,
            array(), // Empty field path to start
            $acf_content_sources
        );

        if ($acf_processing_result['success']) {
            // Merge ACF content into analysis
            $analysis['content_analysis']['total_content'] .= ' ' . $acf_processing_result['total_content'];

            // Merge structural elements from ACF
            if (!empty($acf_processing_result['headings'])) {
                $analysis['content_analysis']['heading_structure'] = array_merge(
                    $analysis['content_analysis']['heading_structure'],
                    $acf_processing_result['headings']
                );
            }

            if (!empty($acf_processing_result['images'])) {
                $analysis['content_analysis']['images'] = array_merge(
                    $analysis['content_analysis']['images'],
                    $acf_processing_result['images']
                );
            }

            if (!empty($acf_processing_result['links'])) {
                $analysis['content_analysis']['links'] = array_merge(
                    $analysis['content_analysis']['links'],
                    $acf_processing_result['links']
                );
            }

            if (!empty($acf_processing_result['paragraphs'])) {
                $analysis['content_analysis']['paragraphs'] = array_merge(
                    $analysis['content_analysis']['paragraphs'],
                    $acf_processing_result['paragraphs']
                );
            }

            if (!empty($acf_processing_result['sentences'])) {
                $analysis['content_analysis']['sentences'] = array_merge(
                    $analysis['content_analysis']['sentences'],
                    $acf_processing_result['sentences']
                );
            }

            // Track ACF processing details
            $analysis['acf_details'] = array(
                'fields_processed' => $acf_processing_result['fields_processed'],
                'content_sources' => $acf_content_sources,
                'field_details' => $acf_processing_result['field_details']
            );
        }
    }

    // Recalculate word count and metrics with all content (including ACF)
    $analysis['content_analysis']['word_count'] = wp_count_words($analysis['content_analysis']['total_content']);
    $analysis['content_analysis']['content_metrics'] = wp_calculate_content_metrics($analysis['content_analysis']['total_content']);

    // Run priority checks for real-time feedback
    $priority_checks = array('h1_check', 'word_count', 'meta_description', 'content_quality', 'readability');

    foreach ($priority_checks as $check_name) {
        switch ($check_name) {
            case 'h1_check':
                $analysis['checks'][$check_name] = wp_seo_check_h1_structure($analysis['content_analysis']);
                break;
            case 'word_count':
                $analysis['checks'][$check_name] = wp_seo_check_word_count($analysis['content_analysis']);
                break;
            case 'meta_description':
                $analysis['checks'][$check_name] = wp_seo_check_meta_description($post_id);
                break;
            case 'content_quality':
                $analysis['checks'][$check_name] = wp_seo_check_content_quality($analysis['content_analysis']);
                break;
            case 'readability':
                $analysis['checks'][$check_name] = wp_seo_check_readability($analysis['content_analysis']);
                break;
        }
    }

    // Calculate quick score
    $total_score = 0;
    $max_score = 0;
    foreach ($analysis['checks'] as $check) {
        if (isset($check['score'])) {
            $total_score += $check['score'];
        }
        if (isset($check['max_score'])) {
            $max_score += $check['max_score'];
        }
    }

    $analysis['total_score'] = $total_score;
    $analysis['max_score'] = $max_score;
    $analysis['percentage'] = $max_score > 0 ? round(($total_score / $max_score) * 100, 1) : 0;
    $analysis['grade'] = wp_calculate_seo_grade($analysis['percentage']);
    $analysis['status_class'] = wp_seo_get_score_class($analysis['percentage']);

    // Generate quick recommendations for failed/warning checks
    $analysis['recommendations'] = wp_generate_realtime_recommendations($analysis['checks']);

    // Performance metrics
    $analysis['performance_metrics']['analysis_end_time'] = microtime(true);
    $analysis['performance_metrics']['total_duration'] = round(
        $analysis['performance_metrics']['analysis_end_time'] - $analysis['performance_metrics']['analysis_start_time'],
        3
    );

    return $analysis;
}

/**
 * Generate quick recommendations for real-time analysis
 *
 * @param array $checks Check results
 * @return array Quick recommendations
 */
function wp_generate_realtime_recommendations($checks)
{

    $recommendations = array(
        'immediate_actions' => array(),
        'content_improvements' => array()
    );

    foreach ($checks as $check_name => $check) {
        if ($check['status'] === 'fail' || $check['status'] === 'warning') {
            $recommendation = array(
                'check' => $check_name,
                'title' => $check['name'],
                'message' => $check['message'],
                'priority' => $check['status'] === 'fail' ? 'high' : 'medium'
            );

            // Add specific improvements if available
            if (isset($check['improvements']) && !empty($check['improvements'])) {
                $recommendation['actions'] = $check['improvements'];
            }

            if ($check['status'] === 'fail') {
                $recommendations['immediate_actions'][] = $recommendation;
            } else {
                $recommendations['content_improvements'][] = $recommendation;
            }
        }
    }

    return $recommendations;
}

/**
 * Enhanced individual check runner with improved ACF content support
 *
 * @param int $post_id Post ID
 * @param string $check_type Type of check to run
 * @param string $content Current content (optional)
 * @return array Check result
 */
function wp_seo_run_individual_check($post_id, $check_type, $content = '')
{

    // For checks that need content analysis
    $content_checks = array('h1_check', 'word_count', 'content_quality', 'readability', 'images', 'internal_links');

    if (in_array($check_type, $content_checks)) {
        if (!empty($content)) {
            // Real-time analysis with provided content
            $content_analysis = wp_analyze_content_for_seo($content, 'realtime');

            // Also get ACF content for more complete analysis
            if (function_exists('get_field_objects')) {
                $acf_content_sources = array();
                $acf_processing_result = wp_extract_awp_acf_content_recursive(
                    $post_id,
                    array(),
                    $acf_content_sources
                );

                if ($acf_processing_result['success']) {
                    // Merge ACF content
                    $content_analysis['total_content'] .= ' ' . $acf_processing_result['total_content'];

                    // Merge structural elements
                    $content_analysis['heading_structure'] = array_merge(
                        $content_analysis['heading_structure'],
                        $acf_processing_result['headings']
                    );
                    $content_analysis['images'] = array_merge(
                        $content_analysis['images'],
                        $acf_processing_result['images']
                    );
                    $content_analysis['links'] = array_merge(
                        $content_analysis['links'],
                        $acf_processing_result['links']
                    );
                    $content_analysis['paragraphs'] = array_merge(
                        $content_analysis['paragraphs'],
                        $acf_processing_result['paragraphs']
                    );
                    $content_analysis['sentences'] = array_merge(
                        $content_analysis['sentences'],
                        $acf_processing_result['sentences']
                    );

                    // Recalculate metrics with all content
                    $content_analysis['word_count'] = wp_count_words($content_analysis['total_content']);
                    $content_analysis['content_metrics'] = wp_calculate_content_metrics($content_analysis['total_content']);
                }
            }
        } else {
            // Use cached analysis if available
            $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);
            if (!empty($analysis['content_analysis'])) {
                $content_analysis = $analysis['content_analysis'];
            } else {
                // Fall back to basic content analysis
                $post = get_post($post_id);
                $post_content = $post ? apply_filters('the_content', $post->post_content) : '';
                $content_analysis = wp_analyze_content_for_seo($post_content, 'fallback');
            }
        }

        // Run the specific check with the content analysis
        switch ($check_type) {
            case 'h1_check':
                return wp_seo_check_h1_structure($content_analysis);
            case 'word_count':
                return wp_seo_check_word_count($content_analysis);
            case 'content_quality':
                return wp_seo_check_content_quality($content_analysis);
            case 'readability':
                return wp_seo_check_readability($content_analysis);
            case 'images':
                return wp_seo_check_images($content_analysis);
            case 'internal_links':
                return wp_seo_check_internal_links($content_analysis);
        }
    }

    // For checks that don't need content analysis
    switch ($check_type) {
        case 'meta_description':
            return wp_seo_check_meta_description($post_id);
        case 'title_tag':
            return wp_seo_check_title_tag($post_id);
        default:
            throw new Exception('Unknown check type: ' . $check_type);
    }
}

/**
 * AJAX handler for getting detailed SEO insights
 */
add_action('wp_ajax_wp_seo_get_insights', 'wp_seo_ajax_get_insights');

function wp_seo_ajax_get_insights()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);

    if (empty($analysis)) {
        wp_send_json_error(array('message' => 'No analysis data found'));
    }

    $insights = array(
        'content_metrics' => array(),
        'acf_field_breakdown' => array(),
        'performance_indicators' => array(),
        'improvement_opportunities' => array(),
        'content_distribution' => array()
    );

    // Content metrics
    if (!empty($analysis['content_analysis']['content_metrics'])) {
        $metrics = $analysis['content_analysis']['content_metrics'];
        $insights['content_metrics'] = array(
            'readability' => array(
                'reading_time' => $metrics['reading_time_minutes'] . ' minutes',
                'avg_sentence_length' => $metrics['avg_words_per_sentence'] . ' words',
                'avg_paragraph_length' => $metrics['avg_words_per_paragraph'] . ' words'
            ),
            'structure' => array(
                'total_headings' => count($analysis['content_analysis']['heading_structure']),
                'total_images' => count($analysis['content_analysis']['images']),
                'total_links' => count($analysis['content_analysis']['links']),
                'paragraphs' => $metrics['paragraph_count']
            ),
            'engagement' => array(
                'word_density' => $metrics['word_count'] > 0 ? round(count($analysis['content_analysis']['images']) / ($metrics['word_count'] / 100), 2) . ' images per 100 words' : 'N/A'
            )
        );
    }

    // ACF field breakdown (new insight from recursive processing)
    if (!empty($analysis['field_details'])) {
        $acf_breakdown = array(
            'total_fields_processed' => count($analysis['field_details']),
            'field_types' => array(),
            'content_sources' => array()
        );

        foreach ($analysis['field_details'] as $field_detail) {
            $field_type = $field_detail['type'];
            if (!isset($acf_breakdown['field_types'][$field_type])) {
                $acf_breakdown['field_types'][$field_type] = 0;
            }
            $acf_breakdown['field_types'][$field_type]++;

            if ($field_detail['word_count'] > 0) {
                $acf_breakdown['content_sources'][] = array(
                    'path' => $field_detail['path'],
                    'type' => $field_detail['type'],
                    'word_count' => $field_detail['word_count']
                );
            }
        }

        $insights['acf_field_breakdown'] = $acf_breakdown;
    }

    // Performance indicators
    $score_categories = array(
        'excellent' => 0,
        'good' => 0,
        'warning' => 0,
        'poor' => 0
    );

    foreach ($analysis['checks'] as $check) {
        if (isset($check['status'])) {
            switch ($check['status']) {
                case 'pass':
                    $score_categories['excellent']++;
                    break;
                case 'warning':
                    $score_categories['warning']++;
                    break;
                case 'fail':
                    $score_categories['poor']++;
                    break;
            }
        }
    }

    $insights['performance_indicators'] = $score_categories;

    // Content distribution analysis
    $total_content_length = strlen($analysis['content_analysis']['total_content']);
    if ($total_content_length > 0) {
        $post = get_post($post_id);
        $post_content_length = strlen($post->post_content);
        $acf_content_percentage = round((($total_content_length - $post_content_length) / $total_content_length) * 100, 1);

        $insights['content_distribution'] = array(
            'post_content_percentage' => round(($post_content_length / $total_content_length) * 100, 1),
            'acf_content_percentage' => $acf_content_percentage,
            'total_content_words' => $analysis['content_analysis']['word_count'],
            'post_content_words' => wp_count_words($post->post_content),
            'acf_content_words' => $analysis['content_analysis']['word_count'] - wp_count_words($post->post_content)
        );
    }

    // Improvement opportunities
    if (!empty($analysis['recommendations'])) {
        $insights['improvement_opportunities'] = $analysis['recommendations'];
    }

    wp_send_json_success($insights);
}

/**
 * AJAX handler for getting SEO suggestions
 */
add_action('wp_ajax_wp_seo_get_suggestions', 'wp_seo_ajax_get_suggestions');

function wp_seo_ajax_get_suggestions()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);

    if (empty($analysis)) {
        wp_send_json_error(array('message' => 'No analysis data found'));
    }

    $suggestions = wp_seo_generate_suggestions($analysis);
    wp_send_json_success($suggestions);
}

/**
 * Enhanced suggestion generator with ACF-aware recommendations
 *
 * @param array $analysis SEO analysis data
 * @return array Suggestions
 */
function wp_seo_generate_suggestions($analysis)
{

    $suggestions = array(
        'critical_issues' => array(),
        'quick_wins' => array(),
        'content_improvements' => array(),
        'technical_optimizations' => array(),
        'acf_recommendations' => array() // New ACF-specific suggestions
    );

    if (empty($analysis['checks'])) {
        return $suggestions;
    }

    foreach ($analysis['checks'] as $check_name => $check) {
        if (!isset($check['status'])) continue;

        $suggestion = array(
            'check' => $check_name,
            'title' => $check['name'],
            'message' => $check['message'],
            'details' => isset($check['details']) ? $check['details'] : array(),
            'score' => isset($check['score']) ? $check['score'] : 0,
            'max_score' => isset($check['max_score']) ? $check['max_score'] : 0,
            'impact' => wp_get_impact_level($check_name, $check),
            'effort' => wp_estimate_effort($check_name)
        );

        // Add specific improvements if available
        if (isset($check['improvements']) && !empty($check['improvements'])) {
            $suggestion['action_items'] = $check['improvements'];
        }

        // Add metrics if available
        if (isset($check['metrics']) && !empty($check['metrics'])) {
            $suggestion['metrics'] = $check['metrics'];
        }

        // Categorize by status and impact
        switch ($check['status']) {
            case 'fail':
                if (in_array($check_name, array('h1_check', 'meta_description', 'title_tag'))) {
                    $suggestions['critical_issues'][] = $suggestion;
                } else {
                    $suggestions['content_improvements'][] = $suggestion;
                }
                break;
            case 'warning':
                if ($suggestion['effort'] === 'low') {
                    $suggestions['quick_wins'][] = $suggestion;
                } else {
                    $suggestions['content_improvements'][] = $suggestion;
                }
                break;
        }
    }

    // ACF-specific recommendations based on field analysis
    if (!empty($analysis['field_details'])) {
        $acf_recommendations = wp_generate_acf_specific_suggestions($analysis['field_details'], $analysis['content_analysis']);
        $suggestions['acf_recommendations'] = $acf_recommendations;
    }

    // Enhanced technical suggestions based on content analysis
    if (!empty($analysis['content_analysis']['content_metrics'])) {
        $metrics = $analysis['content_analysis']['content_metrics'];

        if ($metrics['reading_time_minutes'] > 15) {
            $suggestions['technical_optimizations'][] = array(
                'title' => 'Long Content Optimization',
                'message' => 'Content is very long (' . $metrics['reading_time_minutes'] . ' min read)',
                'action_items' => array(
                    'Add a table of contents at the beginning',
                    'Break content into multiple pages',
                    'Add jump links to sections',
                    'Include a summary section'
                ),
                'impact' => 'medium',
                'effort' => 'medium'
            );
        }

        if (count($analysis['content_analysis']['images']) > 15) {
            $suggestions['technical_optimizations'][] = array(
                'title' => 'Image Performance',
                'message' => 'Many images detected (' . count($analysis['content_analysis']['images']) . ')',
                'action_items' => array(
                    'Implement lazy loading for images',
                    'Compress images to reduce file size',
                    'Use WebP format where possible',
                    'Add responsive image sizes'
                ),
                'impact' => 'high',
                'effort' => 'high'
            );
        }
    }

    return $suggestions;
}

/**
 * NEW: Generate ACF-specific suggestions based on field analysis
 *
 * @param array $field_details Field processing details
 * @param array $content_analysis Content analysis data
 * @return array ACF-specific suggestions
 */
function wp_generate_acf_specific_suggestions($field_details, $content_analysis)
{
    $acf_suggestions = array();

    // Check for empty content fields
    $empty_content_fields = array();
    $underutilized_fields = array();

    foreach ($field_details as $field_detail) {
        if (in_array($field_detail['type'], array('text', 'textarea', 'wysiwyg'))) {
            if ($field_detail['word_count'] === 0) {
                $empty_content_fields[] = $field_detail['path'];
            } elseif ($field_detail['word_count'] < 10) {
                $underutilized_fields[] = array(
                    'path' => $field_detail['path'],
                    'word_count' => $field_detail['word_count']
                );
            }
        }
    }

    if (!empty($empty_content_fields)) {
        $acf_suggestions[] = array(
            'title' => 'Empty ACF Content Fields',
            'message' => 'Some ACF content fields are empty and not contributing to SEO',
            'action_items' => array(
                'Review empty fields: ' . implode(', ', $empty_content_fields),
                'Add relevant content to improve SEO scoring',
                'Consider removing unused fields from templates'
            ),
            'impact' => 'medium',
            'effort' => 'low'
        );
    }

    if (!empty($underutilized_fields)) {
        $field_list = array();
        foreach ($underutilized_fields as $field) {
            $field_list[] = $field['path'] . ' (' . $field['word_count'] . ' words)';
        }

        $acf_suggestions[] = array(
            'title' => 'Underutilized ACF Content Fields',
            'message' => 'Some ACF fields have very little content',
            'action_items' => array(
                'Expand content in: ' . implode(', ', $field_list),
                'Add more descriptive text to improve SEO value',
                'Consider combining related fields'
            ),
            'impact' => 'low',
            'effort' => 'low'
        );
    }

    // Check for image fields without alt text
    $images_without_alt = 0;
    foreach ($content_analysis['images'] as $image) {
        if (empty($image['alt_text']) || !$image['has_alt']) {
            $images_without_alt++;
        }
    }

    if ($images_without_alt > 0) {
        $acf_suggestions[] = array(
            'title' => 'ACF Images Missing Alt Text',
            'message' => $images_without_alt . ' images from ACF fields are missing alt text',
            'action_items' => array(
                'Add descriptive alt text to all ACF image fields',
                'Update ACF field settings to require alt text',
                'Review gallery and image field configurations'
            ),
            'impact' => 'high',
            'effort' => 'medium'
        );
    }

    return $acf_suggestions;
}

/**
 * Get impact level for a check
 *
 * @param string $check_name Check identifier
 * @param array $check Check data
 * @return string Impact level
 */
function wp_get_impact_level($check_name, $check)
{

    $high_impact = array('h1_check', 'meta_description', 'title_tag', 'content_quality');
    $low_impact = array('external_links', 'readability');

    if (in_array($check_name, $high_impact)) {
        return 'high';
    } elseif (in_array($check_name, $low_impact)) {
        return 'low';
    } else {
        return 'medium';
    }
}

/**
 * AJAX handler for refreshing analysis cache
 */
add_action('wp_ajax_wp_seo_refresh_analysis', 'wp_seo_ajax_refresh_analysis');

function wp_seo_ajax_refresh_analysis()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    try {
        // Clear existing cache
        delete_post_meta($post_id, '_wp_seo_analysis');
        delete_post_meta($post_id, '_wp_seo_last_analyzed');

        // Run fresh analysis using the new recursive system
        $analysis = wp_analyze_post_seo_recursive($post_id);

        if ($analysis && (!isset($analysis['success']) || $analysis['success'] !== false)) {
            update_post_meta($post_id, '_wp_seo_analysis', $analysis);
            update_post_meta($post_id, '_wp_seo_last_analyzed', current_time('mysql'));

            wp_send_json_success($analysis);
        } else {
            wp_send_json_error(array('message' => 'Analysis failed'));
        }
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'Refresh failed: ' . $e->getMessage()));
    }
}

/**
 * AJAX handler for updating SEO score display
 */
add_action('wp_ajax_wp_seo_update_score', 'wp_seo_ajax_update_score');

function wp_seo_ajax_update_score()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);

    if (empty($analysis)) {
        wp_send_json_error(array('message' => 'No analysis data found'));
    }

    $score_data = array(
        'total_score' => $analysis['total_score'] ?? 0,
        'max_score' => $analysis['max_score'] ?? 0,
        'percentage' => $analysis['percentage'] ?? 0,
        'grade' => $analysis['grade'] ?? 'F',
        'status_class' => $analysis['status_class'] ?? 'score-poor',
        'last_analyzed' => get_post_meta($post_id, '_wp_seo_last_analyzed', true),
        'performance_metrics' => $analysis['performance_metrics'] ?? array(),
        'acf_processing_info' => array(
            'fields_processed' => isset($analysis['performance_metrics']['fields_processed']) ? $analysis['performance_metrics']['fields_processed'] : 0,
            'content_sources_count' => isset($analysis['performance_metrics']['content_sources']) ? count($analysis['performance_metrics']['content_sources']) : 0
        )
    );

    wp_send_json_success($score_data);
}

/**
 * AJAX handler for getting content metrics with ACF breakdown
 */
add_action('wp_ajax_wp_seo_get_metrics', 'wp_seo_ajax_get_metrics');

function wp_seo_ajax_get_metrics()
{

    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'wp_seo_ajax_nonce')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
    }

    $post_id = intval($_POST['post_id']);
    if (!current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Insufficient permissions'));
    }

    $analysis = get_post_meta($post_id, '_wp_seo_analysis', true);

    if (empty($analysis) || empty($analysis['content_analysis']['content_metrics'])) {
        wp_send_json_error(array('message' => 'No metrics data found'));
    }

    $metrics_response = $analysis['content_analysis']['content_metrics'];

    // Add ACF-specific metrics if available
    if (!empty($analysis['field_details'])) {
        $metrics_response['acf_metrics'] = array(
            'total_acf_fields' => count($analysis['field_details']),
            'acf_word_contribution' => 0,
            'field_type_breakdown' => array()
        );

        // Calculate ACF word contribution
        foreach ($analysis['field_details'] as $field_detail) {
            $metrics_response['acf_metrics']['acf_word_contribution'] += $field_detail['word_count'];

            $field_type = $field_detail['type'];
            if (!isset($metrics_response['acf_metrics']['field_type_breakdown'][$field_type])) {
                $metrics_response['acf_metrics']['field_type_breakdown'][$field_type] = 0;
            }
            $metrics_response['acf_metrics']['field_type_breakdown'][$field_type]++;
        }
    }

    wp_send_json_success($metrics_response);
}
