<?php

/**
 * SEO Checklist Metabox Template
 * Enhanced display with detailed metrics and actionable insights
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

global $post;
$post_id = $post->ID;

// Get analysis data
$analysis = get_post_meta($post_id, '_wp_seo_analysis', true);
$last_analyzed = get_post_meta($post_id, '_wp_seo_last_analyzed', true);

// Default values if no analysis exists
if (empty($analysis)) {
    $analysis = array(
        'total_score' => 0,
        'max_score' => 0,
        'percentage' => 0,
        'grade' => 'F',
        'checks' => array(),
        'recommendations' => array()
    );
}

// Add this near where you get the analysis data
$acf_info = array();
if (!empty($analysis['field_details'])) {
    $acf_info['fields_processed'] = count($analysis['field_details']);
    $acf_info['field_types'] = array();
    $acf_info['total_acf_words'] = 0;

    foreach ($analysis['field_details'] as $field_detail) {
        $field_type = $field_detail['type'];
        if (!isset($acf_info['field_types'][$field_type])) {
            $acf_info['field_types'][$field_type] = 0;
        }
        $acf_info['field_types'][$field_type]++;
        $acf_info['total_acf_words'] += $field_detail['word_count'];
    }
}

$percentage = $analysis['percentage'] ?? 0;
$grade = $analysis['grade'] ?? 'F';
$status_class = wp_seo_get_score_class($percentage);
?>

<div id="wp-seo-analyzer" class="wp-seo-wrapper">
    <!-- SEO Score Header -->
    <div class="wp-seo-header">
        <div class="wp-seo-score-display">
            <div class="score-circle <?php echo esc_attr($status_class); ?>">
                <div class="score-number"><?php echo esc_html($percentage); ?>%</div>
                <div class="score-grade"><?php echo esc_html($grade); ?></div>
            </div>
            <div class="score-details">
                <h3>SEO Analysis Score</h3>
                <p class="score-description">
                    <?php
                    if ($percentage >= 80) {
                        echo 'Excellent! Your content is wewp-optimized for SEO.';
                    } elseif ($percentage >= 60) {
                        echo 'Good work! Some improvements can boost your SEO.';
                    } elseif ($percentage >= 40) {
                        echo 'Getting there! Several areas need attention.';
                    } else {
                        echo 'Needs work! Focus on the critical issues below.';
                    }
                    ?>
                </p>
                <?php if ($last_analyzed): ?>
                    <p class="last-analyzed">Last analyzed: <?php echo esc_html(human_time_diff(strtotime($last_analyzed), current_time('timestamp')) . ' ago'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="wp-seo-actions">
            <button type="button" class="button button-primary" id="wp-seo-refresh">
                <span class="dashicons dashicons-update"></span> Refresh Analysis
            </button>
            <button type="button" class="button button-black" id="wp-seo-insights">
                <span class="dashicons dashicons-chart-area"></span> View Insights
            </button>
        </div>
    </div>
    <?php if (function_exists('get_field_objects')): ?>
        <div class="wp-seo-acf-status">
            <div class="acf-status-header">
                <?php if (!empty($acf_info['fields_processed'])): ?>
                    <span class="acf-badge"><?php echo esc_html($acf_info['fields_processed']); ?> fields processed</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($acf_info)): ?>
                <div class="acf-details">
                    <div class="acf-metrics">
                        <span class="acf-metric">
                            <strong><?php echo esc_html($acf_info['total_acf_words']); ?></strong>
                            words from ACF
                        </span>
                        <?php if (!empty($acf_info['field_types'])): ?>
                            <span class="acf-field-types">
                                Field types:
                                <?php
                                $type_list = array();
                                foreach ($acf_info['field_types'] as $type => $count) {
                                    $type_list[] = $type . ' (' . $count . ')';
                                }
                                echo esc_html(implode(', ', $type_list));
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="wp-seo-acf-status acf-inactive">
            <span class="dashicons dashicons-editor-unlink"></span>
            <span>ACF not detected - analyzing post content only</span>
        </div>
    <?php endif; ?>
    <!-- Quick Metrics Dashboard -->
    <?php if (!empty($analysis['content_analysis']['content_metrics'])): ?>
        <div class="wp-seo-metrics-dashboard">
            <h4><span class="dashicons dashicons-analytics"></span> Content Metrics</h4>
            <div class="metrics-grid">
                <div class="metric-item">
                    <span class="metric-label">Word Count</span>
                    <span class="metric-value"><?php echo esc_html($analysis['content_analysis']['word_count'] ?? 0); ?></span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Reading Time</span>
                    <span class="metric-value"><?php echo esc_html($analysis['content_analysis']['content_metrics']['reading_time_minutes'] ?? 0); ?>m</span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Headings</span>
                    <span class="metric-value"><?php echo esc_html(count($analysis['content_analysis']['heading_structure'] ?? array())); ?></span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Images</span>
                    <span class="metric-value"><?php echo esc_html(count($analysis['content_analysis']['images'] ?? array())); ?></span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Links</span>
                    <span class="metric-value"><?php echo esc_html(count($analysis['content_analysis']['links'] ?? array())); ?></span>
                </div>
                <?php if (!empty($analysis['content_analysis']['content_metrics']['avg_words_per_sentence'])): ?>
                    <div class="metric-item">
                        <span class="metric-label">Avg Sentence</span>
                        <span class="metric-value"><?php echo esc_html($analysis['content_analysis']['content_metrics']['avg_words_per_sentence']); ?>w</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Priority Issues Alert -->
    <?php

    $critical_checks = array();
    $important_checks = array();
    $minor_checks = array();


    foreach ($analysis['checks'] as $check_name => $check) {
        $category = wp_get_check_category($check_name, $check);
        switch ($category) {
            case 'critical':
                $critical_checks[$check_name] = $check;
                break;
            case 'important':
                $important_checks[$check_name] = $check;
                break;
            default:
                $minor_checks[$check_name] = $check;
                break;
        }
    }

    $critical_issues = array();
    $quick_wins = array();
    if (!empty($analysis['checks'])) {
        foreach ($analysis['checks'] as $check_name => $check) {
            if ($check['status'] === 'fail' && in_array($check_name, array('h1_check', 'meta_description', 'title_tag'))) {
                $critical_issues[] = $check;
            } elseif ($check['status'] === 'warning' && isset($check['score']) && isset($check['max_score']) && ($check['score'] / $check['max_score']) > 0.7) {
                $quick_wins[] = $check;
            }
        }
    }

    ?>

    <?php if (!empty($critical_issues)): ?>
        <div class="wp-seo-alert critical-alert">
            <h4><span class="dashicons dashicons-warning"></span> Critical Issues Detected</h4>
            <p>These issues significantly impact your SEO and should be fixed immediately:</p>
            <ul>
                <?php foreach ($critical_issues as $issue): ?>
                    <li><strong><?php echo esc_html($issue['name']); ?>:</strong> <?php echo esc_html($issue['message']); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($quick_wins)): ?>
        <div class="wp-seo-alert quick-wins-alert">
            <h4><span class="dashicons dashicons-lightbulb"></span> Quick Wins Available</h4>
            <p>Small improvements that can boost your score:</p>
            <ul>
                <?php foreach ($quick_wins as $win): ?>
                    <li><strong><?php echo esc_html($win['name']); ?>:</strong> <?php echo esc_html($win['message']); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- SEO Checks Sections -->
    <div class="wp-seo-checks">

        <!-- Critical SEO Elements -->
        <div class="check-category critical-category">
            <h3 class="category-header">
                <span class="dashicons dashicons-shield-alt"></span>
                Critical SEO Elements
                <span class="category-toggle">−</span>
            </h3>
            <div class="category-content">
                <?php
                $critical_checks = array('h1_check', 'meta_description', 'title_tag');
                wp_render_check_group($analysis['checks'] ?? array(), $critical_checks, 'These elements are essential for SEO success.');
                ?>
            </div>
        </div>

        <!-- Content Quality -->
        <div class="check-category content-category">
            <h3 class="category-header">
                <span class="dashicons dashicons-edit"></span>
                Content Quality & Structure
                <span class="category-toggle">−</span>
            </h3>
            <div class="category-content">
                <?php
                $content_checks = array('word_count', 'content_quality', 'readability', 'heading_structure');
                wp_render_check_group($analysis['checks'] ?? array(), $content_checks, 'Content quality affects user engagement and SEO rankings.');
                ?>
            </div>
        </div>

        <!-- Media & Links -->
        <div class="check-category media-category">
            <h3 class="category-header">
                <span class="dashicons dashicons-images-alt2"></span>
                Media & Links
                <span class="category-toggle">−</span>
            </h3>
            <div class="category-content">
                <?php
                $media_checks = array('images', 'internal_links', 'external_links');
                wp_render_check_group($analysis['checks'] ?? array(), $media_checks, 'Images and links enhance content value and SEO.');
                ?>
            </div>
        </div>

    </div>

    <!-- Recommendations Panel -->
    <?php if (!empty($analysis['recommendations']) || !empty($critical_issues) || !empty($quick_wins)): ?>
        <div class="wp-seo-recommendations">
            <h3><span class="dashicons dashicons-admin-tools"></span> Improvement Recommendations</h3>

            <div class="recommendations-tabs">
                <button class="rec-tab active" data-tab="priority">Priority Actions</button>
                <button class="rec-tab" data-tab="quick">Quick Wins</button>
                <button class="rec-tab" data-tab="content">Content Improvements</button>
            </div>

            <div class="recommendations-content">
                <!-- Priority Actions Tab -->
                <div class="rec-panel active" id="priority-panel">
                    <?php if (!empty($critical_issues)): ?>
                        <?php foreach ($critical_issues as $issue): ?>
                            <div class="recommendation-item priority-item">
                                <h4><?php echo esc_html($issue['name']); ?></h4>
                                <p class="rec-message"><?php echo esc_html($issue['message']); ?></p>
                                <?php if (!empty($issue['improvements'])): ?>
                                    <div class="action-items">
                                        <strong>Action Items:</strong>
                                        <ul>
                                            <?php foreach ($issue['improvements'] as $improvement): ?>
                                                <li><?php echo esc_html($improvement); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-issues">No critical issues found! Your essential SEO elements are in good shape.</p>
                    <?php endif; ?>
                </div>

                <!-- Quick Wins Tab -->
                <div class="rec-panel" id="quick-panel">
                    <?php if (!empty($quick_wins)): ?>
                        <?php foreach ($quick_wins as $win): ?>
                            <div class="recommendation-item quick-win-item">
                                <h4><?php echo esc_html($win['name']); ?></h4>
                                <p class="rec-message"><?php echo esc_html($win['message']); ?></p>
                                <?php if (!empty($win['improvements'])): ?>
                                    <div class="action-items">
                                        <strong>Quick Actions:</strong>
                                        <ul>
                                            <?php foreach ($win['improvements'] as $improvement): ?>
                                                <li><?php echo esc_html($improvement); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-issues">No quick wins available. Focus on the priority actions or content improvements.</p>
                    <?php endif; ?>
                </div>

                <!-- Content Improvements Tab -->
                <div class="rec-panel" id="content-panel">
                    <?php
                    $content_improvements = array();
                    if (!empty($analysis['checks'])) {
                        foreach ($analysis['checks'] as $check_name => $check) {
                            if (
                                in_array($check_name, array('content_quality', 'readability', 'word_count')) &&
                                ($check['status'] === 'warning' || $check['status'] === 'fail')
                            ) {
                                $content_improvements[] = $check;
                            }
                        }
                    }
                    ?>

                    <?php if (!empty($content_improvements)): ?>
                        <?php foreach ($content_improvements as $improvement): ?>
                            <div class="recommendation-item content-item">
                                <h4><?php echo esc_html($improvement['name']); ?></h4>
                                <p class="rec-message"><?php echo esc_html($improvement['message']); ?></p>

                                <?php if (!empty($improvement['metrics'])): ?>
                                    <div class="improvement-metrics">
                                        <strong>Current Metrics:</strong>
                                        <ul>
                                            <?php foreach ($improvement['metrics'] as $metric_key => $metric_value): ?>
                                                <li><?php echo esc_html(ucwords(str_replace('_', ' ', $metric_key))); ?>: <?php echo esc_html($metric_value); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($improvement['improvements'])): ?>
                                    <div class="action-items">
                                        <strong>Specific Improvements:</strong>
                                        <ul>
                                            <?php foreach ($improvement['improvements'] as $action): ?>
                                                <li><?php echo esc_html($action); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="no-issues">Your content quality is looking good! Keep up the excellent work.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Performance Metrics (if available) -->
    <?php if (!empty($analysis['performance_metrics'])): ?>
        <div class="wp-seo-performance-info">
            <details>
                <summary>Analysis Performance</summary>
                <div class="performance-details">
                    <p><strong>Analysis Duration:</strong> <?php echo esc_html($analysis['performance_metrics']['total_duration'] ?? 'N/A'); ?>s</p>
                    <p><strong>Fields Processed:</strong> <?php echo esc_html($analysis['performance_metrics']['fields_processed'] ?? 0); ?></p>
                    <?php if (!empty($analysis['performance_metrics']['content_sources'])): ?>
                        <p><strong>Content Sources:</strong> <?php echo esc_html(implode(', ', $analysis['performance_metrics']['content_sources'])); ?></p>
                    <?php endif; ?>
                </div>
            </details>
        </div>
        <?php if (!empty($analysis['field_details'])): ?>
            <div class="wp-seo-field-breakdown">
                <details>
                    <summary>ACF Field Analysis Details</summary>
                    <div class="field-details-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Field Path</th>
                                    <th>Type</th>
                                    <th>Words</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analysis['field_details'] as $field_detail): ?>
                                    <tr>
                                        <td class="field-path" title="<?php echo esc_attr($field_detail['path']); ?>">
                                            <?php echo esc_html($field_detail['name']); ?>
                                        </td>
                                        <td class="field-type">
                                            <span class="type-badge type-<?php echo esc_attr($field_detail['type']); ?>">
                                                <?php echo esc_html($field_detail['type']); ?>
                                            </span>
                                        </td>
                                        <td class="field-words">
                                            <?php echo esc_html($field_detail['word_count']); ?>
                                        </td>
                                        <td class="field-status">
                                            <?php if ($field_detail['word_count'] > 0): ?>
                                                <span class="status-good">✓ Contributing</span>
                                            <?php else: ?>
                                                <span class="status-empty">– Empty</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Hidden elements for AJAX -->
    <input type="hidden" id="wp-seo-post-id" value="<?php echo esc_attr($post_id); ?>">
    <input type="hidden" id="wp-seo-nonce" value="<?php echo esc_attr(wp_create_nonce('wp_seo_ajax_nonce')); ?>">

    <!-- Loading overlay -->
    <div id="wp-seo-loading" class="wp-seo-loading" style="display: none;">
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <p>Analyzing content...</p>
        </div>
    </div>
</div>

<?php
/**
 * Render a group of checks
 *
 * @param array $checks All checks
 * @param array $check_names Names of checks to include
 * @param string $description Group description
 */
function wp_render_check_group($checks, $check_names, $description)
{
    echo '<p class="category-description">' . esc_html($description) . '</p>';

    foreach ($check_names as $check_name) {
        if (!isset($checks[$check_name])) {
            continue;
        }

        $check = $checks[$check_name];
        $status_class = 'check-' . ($check['status'] ?? 'unknown');
        $score_percentage = isset($check['score'], $check['max_score']) && $check['max_score'] > 0
            ? round(($check['score'] / $check['max_score']) * 100)
            : 0;

        echo '<div class="seo-check-item ' . esc_attr($status_class) . '" data-check="' . esc_attr($check_name) . '">';
        echo '<div class="check-header">';
        echo '<div class="check-info">';
        echo '<h4 class="check-title">' . esc_html($check['name'] ?? $check_name) . '</h4>';
        echo '<p class="check-message">' . esc_html($check['message'] ?? '') . '</p>';
        echo '</div>';
        echo '<div class="check-score-container">';
        echo '<div class="check-score">';
        echo '<span class="score-text">' . esc_html($check['score'] ?? 0) . '/' . esc_html($check['max_score'] ?? 0) . '</span>';
        echo '<div class="score-bar"><div class="score-fill" style="width: ' . esc_attr($score_percentage) . '%"></div></div>';
        echo '</div>';
        echo '<span class="toggle-icon">▼</span>';
        echo '</div>';
        echo '</div>';

        if (!empty($check['details']) || !empty($check['improvements']) || !empty($check['metrics'])) {
            echo '<div class="check-details" style="display: none;">';

            if (!empty($check['details'])) {
                echo '<div class="detail-section">';
                echo '<h5>Details:</h5>';
                echo '<ul>';
                foreach ($check['details'] as $detail) {
                    echo '<li>' . esc_html($detail) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }

            if (!empty($check['improvements'])) {
                echo '<div class="improvement-section">';
                echo '<h5>Specific Improvements:</h5>';
                echo '<ul class="improvement-list">';
                foreach ($check['improvements'] as $improvement) {
                    echo '<li>' . esc_html($improvement) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }

            if (!empty($check['metrics'])) {
                echo '<div class="metrics-section">';
                echo '<h5>Current Metrics:</h5>';
                echo '<div class="metrics-display">';
                foreach ($check['metrics'] as $metric_key => $metric_value) {
                    echo '<div class="metric-display-item">';
                    echo '<span class="metric-label">' . esc_html(ucwords(str_replace('_', ' ', $metric_key))) . ':</span>';
                    echo '<span class="metric-value">' . esc_html($metric_value) . '</span>';
                    echo '</div>';
                }
                echo '</div>';
                echo '</div>';
            }

            echo '</div>';
        }

        echo '</div>';
    }
}
?>
<script>
    jQuery(document).ready(function($) {
        const $metabox = $('#wp-seo-analyzer');
        const postId = $metabox.data('post-id');
        let isAnalyzing = false;

        // Analyze button click
        $('#wp-seo-analyze-btn').on('click', function() {
            if (isAnalyzing) return;
            runAnalysis();
        });

        // Refresh button click
        $('#wp-seo-refresh-btn').on('click', function() {
            if (isAnalyzing) return;
            refreshAnalysis();
        });

        // Toggle buttons for insights and metrics
        $(document).on('click', '.metrics-toggle, .insights-toggle', function() {
            const $button = $(this);
            const $content = $button.nextAll('.metrics-content, .insights-content').first();
            const isExpanded = $button.attr('data-toggle') === 'expanded';

            if (isExpanded) {
                $content.slideUp();
                $button.attr('data-toggle', 'collapsed');
            } else {
                $content.slideDown();
                $button.attr('data-toggle', 'expanded');
            }
        });

        // Run analysis function
        function runAnalysis() {
            isAnalyzing = true;
            showLoading();

            // Get current content if available
            let content = '';
            if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
                content = tinymce.get('content').getContent();
            } else if ($('#content').length) {
                content = $('#content').val();
            }

            $.ajax({
                url: wp_seo_ajax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wp_seo_analyze_post',
                    post_id: postId,
                    content: content,
                    nonce: wp_seo_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        updateAnalysisDisplay(response.data);
                    } else {
                        showError(response.data.message || 'Analysis failed');
                    }
                },
                error: function() {
                    showError('Network error occurred');
                },
                complete: function() {
                    isAnalyzing = false;
                    hideLoading();
                }
            });
        }

        // Refresh analysis function
        function refreshAnalysis() {
            isAnalyzing = true;
            showLoading();

            $.ajax({
                url: wp_seo_ajax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wp_seo_refresh_analysis',
                    post_id: postId,
                    nonce: wp_seo_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload(); // Reload to show fresh analysis
                    } else {
                        showError(response.data.message || 'Refresh failed');
                    }
                },
                error: function() {
                    showError('Network error occurred');
                },
                complete: function() {
                    isAnalyzing = false;
                    hideLoading();
                }
            });
        }

        // Update analysis display
        function updateAnalysisDisplay(analysis) {
            // Update score circle
            const $scoreCircle = $('.score-circle');
            const $percentage = $('.score-percentage');
            const $grade = $('.score-grade');

            $percentage.text(analysis.percentage + '%');
            $grade.text(analysis.grade);
            $scoreCircle.removeClass('score-excellent score-good score-warning score-poor')
                .addClass(analysis.status_class);

            // Update score details
            $('.score-fraction').text(analysis.total_score + ' / ' + analysis.max_score + ' points');

            // If this was a real-time analysis, show note
            if (analysis.realtime) {
                $('.last-analyzed').html('<em>Real-time analysis - save post for complete analysis</em>');
            }

            // Enable action buttons
            $('#wp-seo-insights-btn, #wp-seo-suggestions-btn').show();
        }

        // Show loading state
        function showLoading() {
            $('#wp-seo-loading').show();
            $('#wp-seo-analyze-btn .analyze-text').hide();
            $('#wp-seo-analyze-btn .analyzing-text').show();
            $('#wp-seo-analyze-btn').prop('disabled', true);
        }

        // Hide loading state
        function hideLoading() {
            $('#wp-seo-loading').hide();
            $('#wp-seo-analyze-btn .analyze-text').show();
            $('#wp-seo-analyze-btn .analyzing-text').hide();
            $('#wp-seo-analyze-btn').prop('disabled', false);
        }

        // Show error message
        function showError(message) {
            const $results = $('#wp-seo-results');
            $results.html('<div class="seo-error"><p><strong>Error:</strong> ' + message + '</p></div>');
        }

        // Auto-analyze when content changes (debounced)
        let autoAnalyzeTimeout;

        function scheduleAutoAnalyze() {
            clearTimeout(autoAnalyzeTimeout);
            autoAnalyzeTimeout = setTimeout(() => {
                if (!isAnalyzing) {
                    runAnalysis();
                }
            }, 3000); // 3 second delay
        }

        // Listen for content changes
        if (typeof tinymce !== 'undefined') {
            $(document).on('tinymce-editor-init', function(event, editor) {
                if (editor.id === 'content') {
                    editor.on('input keyup', scheduleAutoAnalyze);
                }
            });
        }

        // Listen for title changes
        $('#title').on('input keyup', scheduleAutoAnalyze);
    });
</script>