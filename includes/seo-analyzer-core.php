<?php

/**
 * Main SEO analysis function that recursively checks content and ACF fields
 * Handles all ACF field types and nested structures
 *
 * @param int $post_id The post ID to analyze
 * @param array $field_path Current field path for nested fields (internal use)
 * @return array SEO analysis results with scoring
 */
function wp_analyze_post_seo_recursive(
    $post_id,
    $field_path = array()
) {

    // Initialize SEO analysis results
    $seo_results = array(
        'post_id' => $post_id,
        'total_score' => 0,
        'max_score' => 0,
        'checks' => array(),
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
        'field_details' => array(),
        'performance_metrics' => array(
            'analysis_start_time' => microtime(true),
            'fields_processed' => 0,
            'content_sources' => array()
        ),
        'recommendations' => array(),
        'timestamp' => current_time('mysql')
    );

    // Get post object
    $post = get_post($post_id);
    if (!$post) {
        return array(
            'success' => false,
            'message' => 'Post not found'
        );
    }

    // Get post content
    $post_content = apply_filters('the_content', $post->post_content);
    $seo_results['content_analysis']['total_content'] = $post_content;
    $seo_results['performance_metrics']['content_sources'][] = 'post_content';

    // Analyze main post content
    $content_analysis = wp_analyze_content_for_seo($post_content, 'post_content');
    $seo_results['content_analysis'] = array_merge($seo_results['content_analysis'], $content_analysis);

    // Process all ACF fields recursively if ACF is active
    if (function_exists('get_field_objects')) {
        $acf_processing_result = wp_extract_awp_acf_content_recursive(
            $post_id,
            array(), // Empty field path to start
            $seo_results['performance_metrics']['content_sources']
        );

        if ($acf_processing_result['success']) {
            // Merge all ACF content into our analysis
            $seo_results['content_analysis']['total_content'] .= ' ' . $acf_processing_result['total_content'];
            $seo_results['field_details'] = $acf_processing_result['field_details'];
            $seo_results['performance_metrics']['fields_processed'] = $acf_processing_result['fields_processed'];

            // Merge structural elements
            if (!empty($acf_processing_result['headings'])) {
                $seo_results['content_analysis']['heading_structure'] = array_merge(
                    $seo_results['content_analysis']['heading_structure'],
                    $acf_processing_result['headings']
                );
            }

            if (!empty($acf_processing_result['images'])) {
                $seo_results['content_analysis']['images'] = array_merge(
                    $seo_results['content_analysis']['images'],
                    $acf_processing_result['images']
                );
            }

            if (!empty($acf_processing_result['links'])) {
                $seo_results['content_analysis']['links'] = array_merge(
                    $seo_results['content_analysis']['links'],
                    $acf_processing_result['links']
                );
            }

            if (!empty($acf_processing_result['paragraphs'])) {
                $seo_results['content_analysis']['paragraphs'] = array_merge(
                    $seo_results['content_analysis']['paragraphs'],
                    $acf_processing_result['paragraphs']
                );
            }

            if (!empty($acf_processing_result['sentences'])) {
                $seo_results['content_analysis']['sentences'] = array_merge(
                    $seo_results['content_analysis']['sentences'],
                    $acf_processing_result['sentences']
                );
            }
        }
    }

    // Recalculate comprehensive content metrics with all content
    $seo_results['content_analysis']['word_count'] = wp_count_words($seo_results['content_analysis']['total_content']);
    $seo_results['content_analysis']['content_metrics'] = wp_calculate_content_metrics($seo_results['content_analysis']['total_content']);

    // Run enhanced SEO checks
    $seo_results['checks'] = wp_run_seo_checks($post_id, $seo_results['content_analysis']);

    // Calculate total score and categorize checks
    $total_score = 0;
    $max_score = 0;
    $categorized_checks = array(
        'critical' => array(),
        'important' => array(),
        'minor' => array()
    );

    foreach ($seo_results['checks'] as $check_name => $check) {
        if (isset($check['score'])) {
            $total_score += $check['score'];
        }
        if (isset($check['max_score'])) {
            $max_score += $check['max_score'];
        }

        // Categorize checks by importance
        $category = wp_get_check_category($check_name, $check);
        $categorized_checks[$category][] = array(
            'name' => $check_name,
            'data' => $check
        );
    }

    $seo_results['total_score'] = $total_score;
    $seo_results['max_score'] = $max_score;
    $seo_results['percentage'] = $max_score > 0 ? round(($total_score / $max_score) * 100, 1) : 0;
    $seo_results['categorized_checks'] = $categorized_checks;

    // Generate comprehensive recommendations
    $seo_results['recommendations'] = wp_generate_comprehensive_recommendations($seo_results);

    // Calculate performance metrics
    $seo_results['performance_metrics']['analysis_end_time'] = microtime(true);
    $seo_results['performance_metrics']['total_duration'] = round(
        $seo_results['performance_metrics']['analysis_end_time'] - $seo_results['performance_metrics']['analysis_start_time'],
        3
    );

    // Add grade and status
    $seo_results['grade'] = wp_calculate_seo_grade($seo_results['percentage']);
    $seo_results['status_class'] = wp_seo_get_score_class($seo_results['percentage']);

    return $seo_results;
}

/**
 * NEW: Main function to extract all content from ACF fields recursively
 * Based on the translation plugin's recursive pattern but for SEO content extraction
 *
 * @param int $post_id Post ID to extract ACF content from
 * @param array $field_path Current field path for nested fields
 * @param array $content_sources Array to track content sources (passed by reference)
 * @return array Extracted content and analysis
 */
function wp_extract_awp_acf_content_recursive(
    $post_id,
    $field_path = array(),
    &$content_sources = array()
) {

    // Initialize extraction results
    $extraction_results = array(
        'success' => true,
        'total_content' => '',
        'headings' => array(),
        'images' => array(),
        'links' => array(),
        'paragraphs' => array(),
        'sentences' => array(),
        'fields_processed' => 0,
        'field_details' => array()
    );

    // Get all ACF field objects for the post
    $field_objects = get_field_objects($post_id);

    // If no fields found, return early
    if (empty($field_objects)) {
        return $extraction_results;
    }

    // Process each field
    foreach ($field_objects as $field_key => $field_object) {
        if (!$field_object) {
            continue;
        }

        $field_name = $field_object['name'];
        $field_type = $field_object['type'];
        $field_value = $field_object['value'];

        // Build the current field path for debugging
        $current_path = empty($field_path) ? $field_name : implode(' > ', $field_path) . ' > ' . $field_name;

        // Track this field in our processing
        $extraction_results['fields_processed']++;
        $content_sources[] = $current_path;

        // Process field based on type using the recursive pattern
        $field_extraction = wp_process_acf_field_for_seo_content(
            $post_id,
            $field_name,
            $field_type,
            $field_value,
            $current_path,
            array_merge($field_path, array($field_name))
        );

        if ($field_extraction && $field_extraction['success']) {
            // Merge content from this field
            if (!empty($field_extraction['content'])) {
                $extraction_results['total_content'] .= ' ' . $field_extraction['content'];
            }

            // Merge structural elements
            if (!empty($field_extraction['headings'])) {
                $extraction_results['headings'] = array_merge(
                    $extraction_results['headings'],
                    $field_extraction['headings']
                );
            }

            if (!empty($field_extraction['images'])) {
                $extraction_results['images'] = array_merge(
                    $extraction_results['images'],
                    $field_extraction['images']
                );
            }

            if (!empty($field_extraction['links'])) {
                $extraction_results['links'] = array_merge(
                    $extraction_results['links'],
                    $field_extraction['links']
                );
            }

            if (!empty($field_extraction['paragraphs'])) {
                $extraction_results['paragraphs'] = array_merge(
                    $extraction_results['paragraphs'],
                    $field_extraction['paragraphs']
                );
            }

            if (!empty($field_extraction['sentences'])) {
                $extraction_results['sentences'] = array_merge(
                    $extraction_results['sentences'],
                    $field_extraction['sentences']
                );
            }

            // Track field details
            $extraction_results['field_details'][] = array(
                'name' => $field_name,
                'type' => $field_type,
                'path' => $current_path,
                'word_count' => isset($field_extraction['word_count']) ? $field_extraction['word_count'] : 0,
                'processing_notes' => isset($field_extraction['processing_notes']) ? $field_extraction['processing_notes'] : array()
            );
        }
    }

    return $extraction_results;
}

/**
 * NEW: Process individual ACF field for SEO content extraction
 * Uses recursive pattern for complex field types
 *
 * @param int $post_id Post ID
 * @param string $field_name Field name
 * @param string $field_type Field type
 * @param mixed $field_value Field value
 * @param string $field_path Field path for debugging
 * @param array $nested_path Nested field path array
 * @return array Field extraction results
 */
function wp_process_acf_field_for_seo_content(
    $post_id,
    $field_name,
    $field_type,
    $field_value,
    $field_path,
    $nested_path = array()
) {

    $field_extraction = array(
        'success' => false,
        'content' => '',
        'headings' => array(),
        'images' => array(),
        'links' => array(),
        'paragraphs' => array(),
        'sentences' => array(),
        'word_count' => 0,
        'processing_notes' => array()
    );

    switch ($field_type) {
        // Text fields that contain content to analyze
        case 'text':
        case 'textarea':
        case 'wysiwyg':
            if (!empty($field_value) && is_string($field_value)) {
                $field_extraction['content'] = $field_value;
                $field_extraction['word_count'] = wp_count_words($field_value);

                // Analyze this content for SEO elements
                $content_analysis = wp_analyze_content_for_seo($field_value, $field_path);
                $field_extraction['headings'] = $content_analysis['heading_structure'];
                $field_extraction['images'] = $content_analysis['images'];
                $field_extraction['links'] = $content_analysis['links'];
                $field_extraction['paragraphs'] = $content_analysis['paragraphs'];
                $field_extraction['sentences'] = $content_analysis['sentences'];

                $field_extraction['success'] = true;
                $field_extraction['processing_notes'][] = 'Processed ' . $field_type . ' field with ' . $field_extraction['word_count'] . ' words';
            }
            break;

        // URL field - check for link content
        case 'url':
            if (!empty($field_value) && is_string($field_value)) {
                // Create a synthetic link for analysis
                $synthetic_link = '<a href="' . esc_url($field_value) . '">' . $field_value . '</a>';
                $content_analysis = wp_analyze_content_for_seo($synthetic_link, $field_path);
                $field_extraction['links'] = $content_analysis['links'];
                $field_extraction['success'] = true;
                $field_extraction['processing_notes'][] = 'Processed URL field as link';
            }
            break;

        // Page Link field - ACF page link field
        case 'page_link':
            if (!empty($field_value)) {
                $link_url = '';
                $link_title = '';

                if (is_numeric($field_value)) {
                    // Page link field returns post ID
                    $link_url = get_permalink($field_value);
                    $link_title = get_the_title($field_value);
                } elseif (is_string($field_value)) {
                    // Could be URL string
                    $link_url = $field_value;
                    $link_title = $field_value;
                }

                if (!empty($link_url)) {
                    $synthetic_link = '<a href="' . esc_url($link_url) . '">' . esc_html($link_title) . '</a>';
                    $content_analysis = wp_analyze_content_for_seo($synthetic_link, $field_path);
                    $field_extraction['links'] = $content_analysis['links'];
                    $field_extraction['content'] = $link_title; // Include title as content for analysis
                    $field_extraction['word_count'] = wp_count_words($link_title);
                    $field_extraction['success'] = true;
                    $field_extraction['processing_notes'][] = 'Processed page_link field (ID: ' . $field_value . ')';
                }
            }
            break;

        // Link field - ACF link field (array with url, title, target)
        case 'link':
            if (!empty($field_value) && is_array($field_value)) {
                $link_url = isset($field_value['url']) ? $field_value['url'] : '';
                $link_title = isset($field_value['title']) ? $field_value['title'] : $link_url;
                $link_target = isset($field_value['target']) ? $field_value['target'] : '_self';

                if (!empty($link_url)) {
                    $target_attr = ($link_target === '_blank') ? ' target="_blank"' : '';
                    $synthetic_link = '<a href="' . esc_url($link_url) . '"' . $target_attr . '>' . esc_html($link_title) . '</a>';
                    $content_analysis = wp_analyze_content_for_seo($synthetic_link, $field_path);
                    $field_extraction['links'] = $content_analysis['links'];
                    $field_extraction['content'] = $link_title; // Include title as content for analysis
                    $field_extraction['word_count'] = wp_count_words($link_title);
                    $field_extraction['success'] = true;
                    $field_extraction['processing_notes'][] = 'Processed link field with title: ' . $link_title;
                }
            }
            break;

        // Post Object field - could contain links to other posts
        case 'post_object':
            if (!empty($field_value)) {
                $post_ids = is_array($field_value) ? $field_value : array($field_value);
                $links_html = '';

                foreach ($post_ids as $post_id_ref) {
                    if (is_numeric($post_id_ref)) {
                        $link_url = get_permalink($post_id_ref);
                        $link_title = get_the_title($post_id_ref);
                        if (!empty($link_url) && !empty($link_title)) {
                            $links_html .= '<a href="' . esc_url($link_url) . '">' . esc_html($link_title) . '</a> ';
                            $field_extraction['content'] .= $link_title . ' ';
                        }
                    } elseif (is_object($post_id_ref) && isset($post_id_ref->ID)) {
                        $link_url = get_permalink($post_id_ref->ID);
                        $link_title = $post_id_ref->post_title;
                        if (!empty($link_url) && !empty($link_title)) {
                            $links_html .= '<a href="' . esc_url($link_url) . '">' . esc_html($link_title) . '</a> ';
                            $field_extraction['content'] .= $link_title . ' ';
                        }
                    }
                }

                if (!empty($links_html)) {
                    $content_analysis = wp_analyze_content_for_seo($links_html, $field_path);
                    $field_extraction['links'] = $content_analysis['links'];
                    $field_extraction['word_count'] = wp_count_words($field_extraction['content']);
                    $field_extraction['success'] = true;
                    $field_extraction['processing_notes'][] = 'Processed post_object field with ' . count($post_ids) . ' references';
                }
            }
            break;

        // Relationship field - similar to post object but typically multiple
        case 'relationship':
            if (!empty($field_value) && is_array($field_value)) {
                $links_html = '';

                foreach ($field_value as $related_post) {
                    if (is_numeric($related_post)) {
                        $link_url = get_permalink($related_post);
                        $link_title = get_the_title($related_post);
                    } elseif (is_object($related_post) && isset($related_post->ID)) {
                        $link_url = get_permalink($related_post->ID);
                        $link_title = $related_post->post_title;
                    } else {
                        continue;
                    }

                    if (!empty($link_url) && !empty($link_title)) {
                        $links_html .= '<a href="' . esc_url($link_url) . '">' . esc_html($link_title) . '</a> ';
                        $field_extraction['content'] .= $link_title . ' ';
                    }
                }

                if (!empty($links_html)) {
                    $content_analysis = wp_analyze_content_for_seo($links_html, $field_path);
                    $field_extraction['links'] = $content_analysis['links'];
                    $field_extraction['word_count'] = wp_count_words($field_extraction['content']);
                    $field_extraction['success'] = true;
                    $field_extraction['processing_notes'][] = 'Processed relationship field with ' . count($field_value) . ' related posts';
                }
            }
            break;

        // Image field - extract image data
        case 'image':
            if (!empty($field_value)) {
                $synthetic_img = '';

                if (is_array($field_value) && isset($field_value['url'])) {
                    // ACF image array
                    $alt_text = isset($field_value['alt']) ? $field_value['alt'] : '';
                    $synthetic_img = '<img src="' . esc_url($field_value['url']) . '" alt="' . esc_attr($alt_text) . '">';
                    $field_extraction['processing_notes'][] = 'Processed ACF image array';
                } elseif (is_numeric($field_value)) {
                    // Image ID
                    $image_url = wp_get_attachment_image_url($field_value, 'full');
                    $alt_text = get_post_meta($field_value, '_wp_attachment_image_alt', true);
                    if ($image_url) {
                        $synthetic_img = '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt_text) . '">';
                        $field_extraction['processing_notes'][] = 'Processed image ID field';
                    }
                }

                if (!empty($synthetic_img)) {
                    $content_analysis = wp_analyze_content_for_seo($synthetic_img, $field_path);
                    $field_extraction['images'] = $content_analysis['images'];
                    $field_extraction['success'] = true;
                }
            }
            break;

        // Gallery field - multiple images
        case 'gallery':
            if (!empty($field_value) && is_array($field_value)) {
                $gallery_html = '';
                foreach ($field_value as $image) {
                    if (is_array($image) && isset($image['url'])) {
                        $alt_text = isset($image['alt']) ? $image['alt'] : '';
                        $gallery_html .= '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($alt_text) . '">';
                    } elseif (is_numeric($image)) {
                        $image_url = wp_get_attachment_image_url($image, 'full');
                        $alt_text = get_post_meta($image, '_wp_attachment_image_alt', true);
                        if ($image_url) {
                            $gallery_html .= '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($alt_text) . '">';
                        }
                    }
                }

                if (!empty($gallery_html)) {
                    $content_analysis = wp_analyze_content_for_seo($gallery_html, $field_path);
                    $field_extraction['images'] = $content_analysis['images'];
                    $field_extraction['success'] = true;
                    $field_extraction['processing_notes'][] = 'Processed gallery with ' . count($field_value) . ' images';
                }
            }
            break;

        // Repeater fields - process recursively
        case 'repeater':
            if (!empty($field_value) && is_array($field_value)) {
                $repeater_extraction = wp_process_acf_repeater_for_seo(
                    $post_id,
                    $field_name,
                    $field_value,
                    $field_path,
                    $nested_path
                );

                if ($repeater_extraction['success']) {
                    $field_extraction = array_merge($field_extraction, $repeater_extraction);
                    $field_extraction['processing_notes'][] = 'Processed repeater with ' . count($field_value) . ' rows';
                }
            }
            break;

        // Flexible content - process recursively
        case 'flexible_content':
            if (!empty($field_value) && is_array($field_value)) {
                $flexible_extraction = wp_process_acf_flexible_content_for_seo(
                    $post_id,
                    $field_name,
                    $field_value,
                    $field_path,
                    $nested_path
                );

                if ($flexible_extraction['success']) {
                    $field_extraction = array_merge($field_extraction, $flexible_extraction);
                    $field_extraction['processing_notes'][] = 'Processed flexible content with ' . count($field_value) . ' layouts';
                }
            }
            break;

        // Group fields - process recursively
        case 'group':
            if (!empty($field_value) && is_array($field_value)) {
                $group_extraction = wp_process_acf_group_for_seo(
                    $post_id,
                    $field_name,
                    $field_value,
                    $field_path,
                    $nested_path
                );

                if ($group_extraction['success']) {
                    $field_extraction = array_merge($field_extraction, $group_extraction);
                    $field_extraction['processing_notes'][] = 'Processed group with ' . count($field_value) . ' subfields';
                }
            }
            break;

        default:
            // Non-content fields, skip but log
            $field_extraction['processing_notes'][] = 'Skipped field type: ' . $field_type;
            return array('success' => false);
    }

    return $field_extraction;
}

/**
 * NEW: Process ACF repeater field for SEO content extraction
 *
 * @param int $post_id Post ID
 * @param string $field_name Field name
 * @param array $field_value Field value array
 * @param string $field_path Field path
 * @param array $nested_path Nested path array
 * @return array Extraction results
 */
function wp_process_acf_repeater_for_seo(
    $post_id,
    $field_name,
    $field_value,
    $field_path,
    $nested_path = array()
) {

    $repeater_extraction = array(
        'success' => true,
        'content' => '',
        'headings' => array(),
        'images' => array(),
        'links' => array(),
        'paragraphs' => array(),
        'sentences' => array(),
        'word_count' => 0,
        'processing_notes' => array()
    );

    // Get the field object to understand the subfields
    $field_object = get_field_object($field_name, $post_id);

    if (!$field_object || !isset($field_object['sub_fields']) || empty($field_object['sub_fields'])) {
        $repeater_extraction['processing_notes'][] = 'No subfield definitions found for repeater';
        return $repeater_extraction;
    }

    // Create a map of subfield keys to their types
    $subfield_types = array();
    foreach ($field_object['sub_fields'] as $subfield) {
        $subfield_types[$subfield['name']] = $subfield['type'];
    }

    // Process each row in the repeater
    foreach ($field_value as $row_index => $row) {
        if (!is_array($row)) continue;

        $row_path = $field_path . " > row_{$row_index}";

        // Process each subfield in this row
        foreach ($row as $subfield_key => $subfield_value) {
            if (!isset($subfield_types[$subfield_key])) continue;

            $subfield_type = $subfield_types[$subfield_key];
            $subfield_path = $row_path . ' > ' . $subfield_key;

            // Recursively process this subfield
            $subfield_extraction = wp_process_acf_field_for_seo_content(
                $post_id,
                $subfield_key,
                $subfield_type,
                $subfield_value,
                $subfield_path,
                array_merge($nested_path, array("row_{$row_index}", $subfield_key))
            );

            if ($subfield_extraction && $subfield_extraction['success']) {
                // Merge content from this subfield
                if (!empty($subfield_extraction['content'])) {
                    $repeater_extraction['content'] .= ' ' . $subfield_extraction['content'];
                }

                // Merge structural elements
                $repeater_extraction['headings'] = array_merge($repeater_extraction['headings'], $subfield_extraction['headings']);
                $repeater_extraction['images'] = array_merge($repeater_extraction['images'], $subfield_extraction['images']);
                $repeater_extraction['links'] = array_merge($repeater_extraction['links'], $subfield_extraction['links']);
                $repeater_extraction['paragraphs'] = array_merge($repeater_extraction['paragraphs'], $subfield_extraction['paragraphs']);
                $repeater_extraction['sentences'] = array_merge($repeater_extraction['sentences'], $subfield_extraction['sentences']);
            }
        }
    }

    $repeater_extraction['word_count'] = wp_count_words($repeater_extraction['content']);
    return $repeater_extraction;
}

/**
 * NEW: Process ACF flexible content field for SEO content extraction
 *
 * @param int $post_id Post ID
 * @param string $field_name Field name
 * @param array $field_value Field value array
 * @param string $field_path Field path
 * @param array $nested_path Nested path array
 * @return array Extraction results
 */
function wp_process_acf_flexible_content_for_seo(
    $post_id,
    $field_name,
    $field_value,
    $field_path,
    $nested_path = array()
) {

    $flexible_extraction = array(
        'success' => true,
        'content' => '',
        'headings' => array(),
        'images' => array(),
        'links' => array(),
        'paragraphs' => array(),
        'sentences' => array(),
        'word_count' => 0,
        'processing_notes' => array()
    );

    // Get the field object to understand the layouts
    $field_object = get_field_object($field_name, $post_id);

    if (!$field_object || !isset($field_object['layouts']) || empty($field_object['layouts'])) {
        $flexible_extraction['processing_notes'][] = 'No layout definitions found for flexible content';
        return $flexible_extraction;
    }

    // Create a map of layout names to their fields
    $layouts_map = array();
    foreach ($field_object['layouts'] as $layout) {
        $layout_name = $layout['name'];
        $layouts_map[$layout_name] = array();

        if (isset($layout['sub_fields']) && !empty($layout['sub_fields'])) {
            foreach ($layout['sub_fields'] as $sub_field) {
                $layouts_map[$layout_name][$sub_field['name']] = $sub_field['type'];
            }
        }
    }

    // Process each layout in the flexible content
    foreach ($field_value as $layout_index => $layout) {
        if (!is_array($layout) || !isset($layout['acf_fc_layout'])) continue;

        $layout_type = $layout['acf_fc_layout'];
        $layout_path = $field_path . " > layout_{$layout_index}_{$layout_type}";

        // Check if this layout type exists in our map
        if (!isset($layouts_map[$layout_type])) {
            continue;
        }

        // Process each field in this layout
        foreach ($layout as $layout_field_key => $layout_field_value) {
            if ($layout_field_key === 'acf_fc_layout') continue;

            if (!isset($layouts_map[$layout_type][$layout_field_key])) continue;

            $layout_field_type = $layouts_map[$layout_type][$layout_field_key];
            $layout_field_path = $layout_path . ' > ' . $layout_field_key;

            // Recursively process this layout field
            $layout_field_extraction = wp_process_acf_field_for_seo_content(
                $post_id,
                $layout_field_key,
                $layout_field_type,
                $layout_field_value,
                $layout_field_path,
                array_merge($nested_path, array("layout_{$layout_index}_{$layout_type}", $layout_field_key))
            );

            if ($layout_field_extraction && $layout_field_extraction['success']) {
                // Merge content from this layout field
                if (!empty($layout_field_extraction['content'])) {
                    $flexible_extraction['content'] .= ' ' . $layout_field_extraction['content'];
                }

                // Merge structural elements
                $flexible_extraction['headings'] = array_merge($flexible_extraction['headings'], $layout_field_extraction['headings']);
                $flexible_extraction['images'] = array_merge($flexible_extraction['images'], $layout_field_extraction['images']);
                $flexible_extraction['links'] = array_merge($flexible_extraction['links'], $layout_field_extraction['links']);
                $flexible_extraction['paragraphs'] = array_merge($flexible_extraction['paragraphs'], $layout_field_extraction['paragraphs']);
                $flexible_extraction['sentences'] = array_merge($flexible_extraction['sentences'], $layout_field_extraction['sentences']);
            }
        }
    }

    $flexible_extraction['word_count'] = wp_count_words($flexible_extraction['content']);
    return $flexible_extraction;
}

/**
 * NEW: Process ACF group field for SEO content extraction
 *
 * @param int $post_id Post ID
 * @param string $field_name Field name
 * @param array $field_value Field value array
 * @param string $field_path Field path
 * @param array $nested_path Nested path array
 * @return array Extraction results
 */
function wp_process_acf_group_for_seo(
    $post_id,
    $field_name,
    $field_value,
    $field_path,
    $nested_path = array()
) {

    $group_extraction = array(
        'success' => true,
        'content' => '',
        'headings' => array(),
        'images' => array(),
        'links' => array(),
        'paragraphs' => array(),
        'sentences' => array(),
        'word_count' => 0,
        'processing_notes' => array()
    );

    // Get the field object to understand the subfields
    $field_object = get_field_object($field_name, $post_id);

    if (!$field_object || !isset($field_object['sub_fields']) || empty($field_object['sub_fields'])) {
        $group_extraction['processing_notes'][] = 'No subfield definitions found for group';
        return $group_extraction;
    }

    // Create a map of subfield keys to their types
    $subfield_types = array();
    foreach ($field_object['sub_fields'] as $subfield) {
        $subfield_types[$subfield['name']] = $subfield['type'];
    }

    // Process each subfield in the group
    foreach ($field_value as $subfield_key => $subfield_value) {
        if (!isset($subfield_types[$subfield_key])) continue;

        $subfield_type = $subfield_types[$subfield_key];
        $subfield_path = $field_path . ' > ' . $subfield_key;

        // Recursively process this subfield
        $subfield_extraction = wp_process_acf_field_for_seo_content(
            $post_id,
            $subfield_key,
            $subfield_type,
            $subfield_value,
            $subfield_path,
            array_merge($nested_path, array($subfield_key))
        );

        if ($subfield_extraction && $subfield_extraction['success']) {
            // Merge content from this subfield
            if (!empty($subfield_extraction['content'])) {
                $group_extraction['content'] .= ' ' . $subfield_extraction['content'];
            }

            // Merge structural elements
            $group_extraction['headings'] = array_merge($group_extraction['headings'], $subfield_extraction['headings']);
            $group_extraction['images'] = array_merge($group_extraction['images'], $subfield_extraction['images']);
            $group_extraction['links'] = array_merge($group_extraction['links'], $subfield_extraction['links']);
            $group_extraction['paragraphs'] = array_merge($group_extraction['paragraphs'], $subfield_extraction['paragraphs']);
            $group_extraction['sentences'] = array_merge($group_extraction['sentences'], $subfield_extraction['sentences']);
        }
    }

    $group_extraction['word_count'] = wp_count_words($group_extraction['content']);
    return $group_extraction;
}

/**
 * Categorize checks by importance level
 *
 * @param string $check_name Check identifier
 * @param array $check Check data
 * @return string Category (critical, important, minor)
 */
function wp_get_check_category($check_name, $check)
{

    $critical_checks = array('h1_check', 'meta_description', 'title_tag');
    $important_checks = array('word_count', 'content_quality', 'images', 'internal_links');

    if (in_array($check_name, $critical_checks)) {
        return 'critical';
    } elseif (in_array($check_name, $important_checks)) {
        return 'important';
    } else {
        return 'minor';
    }
}

/**
 * Generate comprehensive recommendations based on analysis
 *
 * @param array $analysis Complete SEO analysis
 * @return array Structured recommendations
 */
function wp_generate_comprehensive_recommendations($analysis)
{

    $recommendations = array(
        'priority_actions' => array(),
        'quick_wins' => array(),
        'long_term_improvements' => array(),
        'technical_optimizations' => array()
    );

    foreach ($analysis['checks'] as $check_name => $check) {
        if ($check['status'] === 'fail') {
            $recommendations['priority_actions'][] = array(
                'check' => $check_name,
                'title' => $check['name'],
                'message' => $check['message'],
                'impact' => 'high',
                'effort' => wp_estimate_effort($check_name),
                'specific_actions' => isset($check['improvements']) ? $check['improvements'] : array()
            );
        } elseif ($check['status'] === 'warning') {
            $category = ($check['score'] / $check['max_score']) > 0.7 ? 'quick_wins' : 'long_term_improvements';
            $recommendations[$category][] = array(
                'check' => $check_name,
                'title' => $check['name'],
                'message' => $check['message'],
                'impact' => 'medium',
                'effort' => wp_estimate_effort($check_name),
                'specific_actions' => isset($check['improvements']) ? $check['improvements'] : array()
            );
        }
    }

    // Add technical optimizations based on content analysis
    if (!empty($analysis['content_analysis']['content_metrics'])) {
        $metrics = $analysis['content_analysis']['content_metrics'];

        if ($metrics['reading_time_minutes'] > 10) {
            $recommendations['technical_optimizations'][] = array(
                'title' => 'Content Length Optimization',
                'message' => 'Consider adding a table of contents or breaking content into sections',
                'impact' => 'medium',
                'effort' => 'medium'
            );
        }

        if (count($analysis['content_analysis']['images']) > 10) {
            $recommendations['technical_optimizations'][] = array(
                'title' => 'Image Optimization',
                'message' => 'Consider image compression and lazy loading for better performance',
                'impact' => 'medium',
                'effort' => 'high'
            );
        }
    }

    return $recommendations;
}

/**
 * Estimate effort required for implementing a check improvement
 *
 * @param string $check_name Check identifier
 * @return string Effort level (low, medium, high)
 */
function wp_estimate_effort($check_name)
{

    $low_effort = array('meta_description', 'title_tag', 'h1_check');
    $high_effort = array('content_quality', 'readability', 'word_count');

    if (in_array($check_name, $low_effort)) {
        return 'low';
    } elseif (in_array($check_name, $high_effort)) {
        return 'high';
    } else {
        return 'medium';
    }
}

/**
 * Calculate SEO grade based on percentage score
 *
 * @param float $percentage Score percentage
 * @return string Letter grade
 */
function wp_calculate_seo_grade($percentage)
{

    if ($percentage >= 90) {
        return 'A+';
    } elseif ($percentage >= 85) {
        return 'A';
    } elseif ($percentage >= 80) {
        return 'A-';
    } elseif ($percentage >= 75) {
        return 'B+';
    } elseif ($percentage >= 70) {
        return 'B';
    } elseif ($percentage >= 65) {
        return 'B-';
    } elseif ($percentage >= 60) {
        return 'C+';
    } elseif ($percentage >= 55) {
        return 'C';
    } elseif ($percentage >= 50) {
        return 'C-';
    } elseif ($percentage >= 40) {
        return 'D';
    } else {
        return 'F';
    }
}

/**
 * Get CSS class for score display
 *
 * @param float $percentage Score percentage
 * @return string CSS class
 */
function wp_seo_get_score_class($percentage)
{

    if ($percentage >= 80) {
        return 'score-excellent';
    } elseif ($percentage >= 60) {
        return 'score-good';
    } elseif ($percentage >= 40) {
        return 'score-warning';
    } else {
        return 'score-poor';
    }
}
