<?php

/**
 * Individual SEO check functions
 * Each function returns a standardized check result array
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Run all SEO checks on analyzed content
 *
 * @param int $post_id Post ID
 * @param array $content_analysis Analyzed content data
 * @return array Array of check results
 */
function wp_run_seo_checks($post_id, $content_analysis)
{

    $checks = array();

    // Content & Structure Checks
    $checks['h1_check'] = wp_seo_check_h1_structure($content_analysis);
    $checks['heading_structure'] = wp_seo_check_heading_hierarchy($content_analysis);
    $checks['word_count'] = wp_seo_check_word_count($content_analysis);
    $checks['content_quality'] = wp_seo_check_content_quality($content_analysis);
    $checks['readability'] = wp_seo_check_readability($content_analysis);

    // Meta Data Checks
    $checks['meta_description'] = wp_seo_check_meta_description($post_id);
    $checks['title_tag'] = wp_seo_check_title_tag($post_id);

    // Media Checks
    $checks['images'] = wp_seo_check_images($content_analysis);

    // Link Checks
    $checks['internal_links'] = wp_seo_check_internal_links($content_analysis);
    $checks['external_links'] = wp_seo_check_external_links($content_analysis);

    return $checks;
}

/**
 * Check H1 structure
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_h1_structure($content_analysis)
{

    $check = array(
        'name' => 'H1 Structure',
        'description' => 'Page should have exactly one H1 tag',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    $heading_analysis = wp_analyze_heading_structure($content_analysis['heading_structure']);

    if (!$heading_analysis['has_h1']) {
        $check['message'] = 'No H1 tag found on the page';
        $check['details'][] = 'Add an H1 tag to clearly define the main topic';
    } elseif ($heading_analysis['h1_count'] > 1) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'Multiple H1 tags found (' . $heading_analysis['h1_count'] . ')';
        $check['details'][] = 'Consider using only one H1 tag per page';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'Perfect! One H1 tag found';

        // Get H1 text for additional analysis
        foreach ($content_analysis['heading_structure'] as $heading) {
            if ($heading['level'] === 1) {
                $h1_word_count = $heading['word_count'];
                if ($h1_word_count < 3) {
                    $check['details'][] = 'H1 is quite short (' . $h1_word_count . ' words). Consider making it more descriptive.';
                } elseif ($h1_word_count > 10) {
                    $check['details'][] = 'H1 is quite long (' . $h1_word_count . ' words). Consider making it more concise.';
                }
                break;
            }
        }
    }

    return $check;
}

/**
 * Check heading hierarchy structure
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_heading_hierarchy($content_analysis)
{

    $check = array(
        'name' => 'Heading Hierarchy',
        'description' => 'Headings should follow proper hierarchy (H1 > H2 > H3, etc.)',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    $heading_analysis = wp_analyze_heading_structure($content_analysis['heading_structure']);

    if (empty($content_analysis['heading_structure'])) {
        $check['message'] = 'No headings found';
        $check['details'][] = 'Add headings to structure your content better';
        return $check;
    }

    $score = 10;

    // Check for proper hierarchy
    if (!$heading_analysis['proper_hierarchy']) {
        $score -= 5;
        $check['status'] = 'warning';
        $check['message'] = 'Heading hierarchy has issues';

        foreach ($heading_analysis['hierarchy_issues'] as $issue) {
            $check['details'][] = 'Skipped from H' . $issue['from'] . ' to H' . $issue['to'] . ' in: "' . $issue['heading'] . '"';
        }
    }

    // Check if we have H2s after H1
    if ($heading_analysis['has_h1'] && !$heading_analysis['has_h2']) {
        $score -= 3;
        $check['details'][] = 'Consider adding H2 subheadings to break up content';
    }

    // Bonus points for good structure
    if ($heading_analysis['has_h1'] && $heading_analysis['has_h2']) {
        $check['details'][] = 'Good use of H1 and H2 headings';
    }

    $check['score'] = max(0, $score);

    if ($check['score'] >= 8) {
        $check['status'] = 'pass';
        $check['message'] = 'Good heading structure';
    } elseif ($check['score'] >= 5) {
        $check['status'] = 'warning';
        if (empty($check['message'])) {
            $check['message'] = 'Heading structure could be improved';
        }
    } else {
        $check['status'] = 'fail';
        if (empty($check['message'])) {
            $check['message'] = 'Poor heading structure';
        }
    }

    return $check;
}

/**
 * Check word count
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_word_count($content_analysis)
{

    $check = array(
        'name' => 'Word Count',
        'description' => 'Content should have adequate word count for SEO',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    $word_count = $content_analysis['word_count'];
    $min_words = get_option('wp_seo_min_word_count', 300);
    $max_words = get_option('wp_seo_max_word_count', 2500);

    $check['details'][] = 'Current word count: ' . $word_count;

    if ($word_count < $min_words) {
        $check['status'] = 'fail';
        $check['score'] = 0;
        $check['message'] = 'Content is too short (' . $word_count . ' words)';
        $check['details'][] = 'Recommended minimum: ' . $min_words . ' words';
    } elseif ($word_count > $max_words) {
        $check['status'] = 'warning';
        $check['score'] = 7;
        $check['message'] = 'Content is quite long (' . $word_count . ' words)';
        $check['details'][] = 'Consider breaking into multiple pages or sections';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'Good content length (' . $word_count . ' words)';

        if ($word_count >= $min_words && $word_count <= 600) {
            $check['details'][] = 'Good for basic pages and simple topics';
        } elseif ($word_count > 600 && $word_count <= 1200) {
            $check['details'][] = 'Excellent for most topics and SEO';
        } else {
            $check['details'][] = 'Great for in-depth, comprehensive content';
        }
    }

    return $check;
}

/**
 * Enhanced content quality check with detailed analysis
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_content_quality($content_analysis)
{

    $check = array(
        'name' => 'Content Quality',
        'description' => 'Content should be wewp-structured and engaging',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array(),
        'metrics' => array(),
        'improvements' => array()
    );

    $total_headings = count($content_analysis['heading_structure']);
    $word_count = $content_analysis['word_count'];
    $total_images = count($content_analysis['images']);
    $total_links = count($content_analysis['links']);

    if ($word_count === 0) {
        $check['message'] = 'No content found';
        return $check;
    }

    $score = 0;
    $max_points = 10;

    // 1. HEADING DISTRIBUTION ANALYSIS (2.5 points)
    $ideal_heading_ratio = 1.5; // 1.5 headings per 100 words is ideal
    $current_heading_ratio = $word_count > 0 ? ($total_headings / ($word_count / 100)) : 0;

    $check['metrics']['heading_ratio'] = round($current_heading_ratio, 2);
    $check['metrics']['ideal_heading_ratio'] = $ideal_heading_ratio;

    if ($current_heading_ratio >= 1.0 && $current_heading_ratio <= 2.5) {
        $score += 2.5;
        $check['details'][] = '✓ Excellent heading distribution (' . round($current_heading_ratio, 1) . ' headings per 100 words)';
    } elseif ($current_heading_ratio >= 0.5 && $current_heading_ratio < 1.0) {
        $score += 1.5;
        $check['details'][] = '⚠ Good heading distribution but could add more subheadings';
        $recommended_headings = ceil(($word_count / 100) * $ideal_heading_ratio) - $total_headings;
        $check['improvements'][] = "Add approximately {$recommended_headings} more headings to break up content better";
    } else if ($current_heading_ratio < 0.5) {
        $score += 0.5;
        $check['details'][] = '❌ Too few headings for content length';
        $recommended_headings = ceil(($word_count / 100) * $ideal_heading_ratio) - $total_headings;
        $check['improvements'][] = "Add {$recommended_headings} more headings to structure your content (aim for 1-2 headings per 100 words)";
    } else {
        $score += 1;
        $check['details'][] = '⚠ Too many headings relative to content';
        $excess_headings = $total_headings - ceil(($word_count / 100) * 2.5);
        $check['improvements'][] = "Consider removing {$excess_headings} headings or expanding content between headings";
    }

    // 2. MEDIA RICHNESS ANALYSIS (2.5 points)
    $ideal_image_ratio = 1; // 1 image per 300 words
    $current_image_ratio = $word_count > 0 ? ($total_images / ($word_count / 300)) : 0;

    $check['metrics']['image_count'] = $total_images;
    $check['metrics']['image_ratio'] = round($current_image_ratio, 2);

    if ($total_images > 0) {
        if ($current_image_ratio >= 0.8 && $current_image_ratio <= 1.5) {
            $score += 2.5;
            $check['details'][] = '✓ Perfect image distribution (' . $total_images . ' images for ' . $word_count . ' words)';
        } elseif ($current_image_ratio >= 0.3 && $current_image_ratio < 0.8) {
            $score += 1.5;
            $check['details'][] = '⚠ Content includes images but could use more';
            $recommended_images = ceil(($word_count / 300)) - $total_images;
            $check['improvements'][] = "Add {$recommended_images} more relevant images (aim for 1 image per 250-300 words)";
        } else if ($current_image_ratio > 1.5) {
            $score += 2;
            $check['details'][] = '⚠ Many images - ensure they all add value';
            $check['improvements'][] = 'Review if all images are necessary and add value to the content';
        } else {
            $score += 1;
            $check['details'][] = '⚠ Very few images for content length';
            $recommended_images = ceil(($word_count / 300)) - $total_images;
            $check['improvements'][] = "Add {$recommended_images} more relevant images to break up text and enhance understanding";
        }
    } else {
        $check['details'][] = '❌ No images found';
        $recommended_images = max(1, ceil($word_count / 300));
        $check['improvements'][] = "Add {$recommended_images} relevant images to enhance content and user engagement";
    }

    // 3. LINKING STRATEGY ANALYSIS (2.5 points)
    $internal_links = 0;
    $external_links = 0;

    if (!empty($content_analysis['links'])) {
        $link_analysis = wp_analyze_links_seo($content_analysis['links']);
        $internal_links = $link_analysis['internal_links'];
        $external_links = $link_analysis['external_links'];
    }

    $check['metrics']['internal_links'] = $internal_links;
    $check['metrics']['external_links'] = $external_links;
    $check['metrics']['total_links'] = $total_links;

    $link_score = 0;

    // Internal links analysis
    if ($internal_links >= 2 && $internal_links <= 8) {
        $link_score += 1.5;
        $check['details'][] = '✓ Good internal linking (' . $internal_links . ' internal links)';
    } elseif ($internal_links === 1) {
        $link_score += 0.8;
        $check['details'][] = '⚠ Only 1 internal link found';
        $check['improvements'][] = 'Add 1-3 more internal links to related content on your site';
    } elseif ($internal_links === 0) {
        $check['details'][] = '❌ No internal links found';
        $check['improvements'][] = 'Add 2-5 internal links to related pages/posts to improve SEO and user experience';
    } else {
        $link_score += 1;
        $check['details'][] = '⚠ Many internal links (' . $internal_links . ') - ensure they add value';
        $check['improvements'][] = 'Review internal links and keep only the most relevant ones (aim for 2-5)';
    }

    // External links analysis
    if ($external_links >= 1 && $external_links <= 3) {
        $link_score += 1;
        $check['details'][] = '✓ Good external linking (' . $external_links . ' external links)';
    } elseif ($external_links === 0) {
        $link_score += 0.5;
        $check['details'][] = '⚠ No external links found';
        $check['improvements'][] = 'Add 1-2 external links to authoritative sources to support your content';
    } else {
        $link_score += 0.8;
        $check['details'][] = '⚠ Many external links - ensure they add value';
        $check['improvements'][] = 'Review external links and keep only the most valuable ones';
    }

    $score += $link_score;

    // 4. READABILITY & STRUCTURE ANALYSIS (2.5 points)
    $content_text = strip_tags($content_analysis['total_content']);
    $sentences = preg_split('/[.!?]+/', $content_text, -1, PREG_SPLIT_NO_EMPTY);
    $sentence_count = count($sentences);

    $check['metrics']['sentence_count'] = $sentence_count;

    if ($sentence_count > 0 && $word_count > 0) {
        $avg_sentence_length = $word_count / $sentence_count;
        $check['metrics']['avg_sentence_length'] = round($avg_sentence_length, 1);

        if ($avg_sentence_length >= 15 && $avg_sentence_length <= 20) {
            $score += 2.5;
            $check['details'][] = '✓ Perfect sentence length for readability (' . round($avg_sentence_length, 1) . ' words/sentence)';
        } elseif ($avg_sentence_length >= 12 && $avg_sentence_length < 15) {
            $score += 2;
            $check['details'][] = '✓ Good sentence length (' . round($avg_sentence_length, 1) . ' words/sentence)';
        } elseif ($avg_sentence_length > 20 && $avg_sentence_length <= 25) {
            $score += 1.5;
            $check['details'][] = '⚠ Sentences are getting long (' . round($avg_sentence_length, 1) . ' words/sentence)';
            $check['improvements'][] = 'Break some longer sentences into shorter ones (aim for 15-20 words per sentence)';
        } elseif ($avg_sentence_length > 25) {
            $score += 0.5;
            $check['details'][] = '❌ Sentences are too long (' . round($avg_sentence_length, 1) . ' words/sentence)';
            $check['improvements'][] = 'Significantly shorten sentences for better readability (current: ' . round($avg_sentence_length, 1) . ' words, target: 15-20 words)';
        } else {
            $score += 1;
            $check['details'][] = '⚠ Sentences are quite short (' . round($avg_sentence_length, 1) . ' words/sentence)';
            $check['improvements'][] = 'Consider combining short sentences or adding more detail (aim for 15-20 words per sentence)';
        }

        // Paragraph analysis (estimate)
        $paragraphs = preg_split('/\n\s*\n/', $content_text);
        $paragraph_count = count(array_filter($paragraphs, 'trim'));
        $check['metrics']['paragraph_count'] = $paragraph_count;

        if ($paragraph_count > 0) {
            $avg_words_per_paragraph = $word_count / $paragraph_count;
            $check['metrics']['avg_words_per_paragraph'] = round($avg_words_per_paragraph, 1);

            if ($avg_words_per_paragraph > 150) {
                $check['improvements'][] = 'Break up long paragraphs - current average: ' . round($avg_words_per_paragraph, 1) . ' words (aim for 50-100 words per paragraph)';
            }
        }
    }

    $check['score'] = min($max_points, round($score, 1));

    // Set overall status and message
    if ($check['score'] >= 8.5) {
        $check['status'] = 'pass';
        $check['message'] = 'Excellent content structure and quality';
    } elseif ($check['score'] >= 6.5) {
        $check['status'] = 'warning';
        $check['message'] = 'Good content with room for improvement';
    } else {
        $check['status'] = 'fail';
        $check['message'] = 'Content structure needs significant improvement';
    }

    // Add summary of improvements needed
    if (!empty($check['improvements'])) {
        $check['details'][] = '--- SPECIFIC IMPROVEMENTS ---';
        foreach ($check['improvements'] as $improvement) {
            $check['details'][] = '• ' . $improvement;
        }
    }

    return $check;
}

/**
 * NEW: Check readability metrics
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_readability($content_analysis)
{

    $check = array(
        'name' => 'Readability Score',
        'description' => 'Content should be easy to read and understand',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array(),
        'metrics' => array()
    );

    $word_count = $content_analysis['word_count'];
    if ($word_count === 0) {
        $check['message'] = 'No content to analyze';
        return $check;
    }

    $content_text = strip_tags($content_analysis['total_content']);

    // Calculate Flesch Reading Ease Score (simplified)
    $sentences = preg_split('/[.!?]+/', $content_text, -1, PREG_SPLIT_NO_EMPTY);
    $sentence_count = count($sentences);

    // Count syllables (approximation)
    $syllable_count = wp_count_syllables($content_text);

    if ($sentence_count > 0) {
        $avg_sentence_length = $word_count / $sentence_count;
        $avg_syllables_per_word = $syllable_count / $word_count;

        // Simplified Flesch Reading Ease formula
        $flesch_score = 206.835 - (1.015 * $avg_sentence_length) - (84.6 * $avg_syllables_per_word);
        $flesch_score = max(0, min(100, $flesch_score));

        $check['metrics']['flesch_score'] = round($flesch_score, 1);
        $check['metrics']['avg_sentence_length'] = round($avg_sentence_length, 1);
        $check['metrics']['avg_syllables_per_word'] = round($avg_syllables_per_word, 2);

        // Score based on Flesch reading ease
        if ($flesch_score >= 70) {
            $check['status'] = 'pass';
            $check['score'] = 10;
            $check['message'] = 'Excellent readability (Flesch: ' . round($flesch_score, 1) . ')';
            $check['details'][] = 'Content is very easy to read';
        } elseif ($flesch_score >= 60) {
            $check['status'] = 'pass';
            $check['score'] = 8;
            $check['message'] = 'Good readability (Flesch: ' . round($flesch_score, 1) . ')';
            $check['details'][] = 'Content is fairly easy to read';
        } elseif ($flesch_score >= 50) {
            $check['status'] = 'warning';
            $check['score'] = 6;
            $check['message'] = 'Average readability (Flesch: ' . round($flesch_score, 1) . ')';
            $check['details'][] = 'Content requires some concentration to read';
        } else {
            $check['status'] = 'fail';
            $check['score'] = 3;
            $check['message'] = 'Difficult to read (Flesch: ' . round($flesch_score, 1) . ')';
            $check['details'][] = 'Content is difficult to read - consider simplifying';
        }

        // Additional readability insights
        if ($avg_sentence_length > 20) {
            $check['details'][] = 'Consider shorter sentences (current avg: ' . round($avg_sentence_length, 1) . ' words)';
        }

        if ($avg_syllables_per_word > 1.6) {
            $check['details'][] = 'Consider using simpler words (current avg: ' . round($avg_syllables_per_word, 2) . ' syllables/word)';
        }
    }

    return $check;
}

/**
 * Check meta description
 *
 * @param int $post_id Post ID
 * @return array Check result
 */
function wp_seo_check_meta_description($post_id)
{

    $check = array(
        'name' => 'Meta Description',
        'description' => 'Page should have an optimized meta description',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    // Check for WP WP Meta plugin fields first
    $meta_desc = '';
    if (function_exists('get_post_meta')) {
        $meta_desc = get_post_meta($post_id, 'wp_meta_seo_description', true);
    }

    // If not found, check for other common meta plugins
    if (empty($meta_desc)) {
        // Yoast
        $meta_desc = get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
    }

    if (empty($meta_desc)) {
        // RankMath
        $meta_desc = get_post_meta($post_id, 'rank_math_description', true);
    }

    if (empty($meta_desc)) {
        $check['message'] = 'No meta description found';
        $check['details'][] = 'Add a meta description to improve search result snippets';
        return $check;
    }

    $desc_length = mb_strlen($meta_desc);
    $check['details'][] = 'Meta description length: ' . $desc_length . ' characters';

    if ($desc_length < 120) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'Meta description is too short';
        $check['details'][] = 'Recommended: 150-160 characters for optimal display';
    } elseif ($desc_length > 160) {
        $check['status'] = 'warning';
        $check['score'] = 7;
        $check['message'] = 'Meta description might be too long';
        $check['details'][] = 'May be truncated in search results';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'Meta description length is optimal';
    }

    return $check;
}

/**
 * Check title tag
 *
 * @param int $post_id Post ID
 * @return array Check result
 */
function wp_seo_check_title_tag($post_id)
{

    $check = array(
        'name' => 'Title Tag',
        'description' => 'Page title should be optimized for SEO',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    $post = get_post($post_id);
    if (!$post) {
        return $check;
    }

    // Check for custom title first
    $title = '';
    if (function_exists('get_post_meta')) {
        $title = get_post_meta($post_id, 'wp_meta_seo_title', true);
    }

    // If not found, use post title
    if (empty($title)) {
        $title = $post->post_title;
    }

    if (empty($title)) {
        $check['message'] = 'No title found';
        return $check;
    }

    $title_length = mb_strlen($title);
    $check['details'][] = 'Title length: ' . $title_length . ' characters';

    if ($title_length < 30) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'Title is quite short';
        $check['details'][] = 'Consider making it more descriptive';
    } elseif ($title_length > 60) {
        $check['status'] = 'warning';
        $check['score'] = 7;
        $check['message'] = 'Title might be too long';
        $check['details'][] = 'May be truncated in search results';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'Title length is good';
    }

    return $check;
}

/**
 * Check images for SEO
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_images($content_analysis)
{

    $check = array(
        'name' => 'Image Optimization',
        'description' => 'Images should have proper alt text',
        'status' => 'pass',
        'score' => 10,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    if (empty($content_analysis['images'])) {
        $check['message'] = 'No images found';
        $check['details'][] = 'Consider adding relevant images to enhance content';
        return $check;
    }

    $image_analysis = wp_analyze_images_seo($content_analysis['images']);
    $total_images = $image_analysis['total_images'];
    $images_with_alt = $image_analysis['images_with_alt'];

    $check['details'][] = 'Total images: ' . $total_images;
    $check['details'][] = 'Images with alt text: ' . $images_with_alt;

    if ($image_analysis['images_without_alt'] > 0) {
        $check['status'] = 'fail';
        $check['score'] = 0;
        $check['message'] = $image_analysis['images_without_alt'] . ' images missing alt text';
        $check['details'][] = 'Add descriptive alt text to all images';
    } elseif ($image_analysis['images_with_empty_alt'] > 0) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = $image_analysis['images_with_empty_alt'] . ' images have empty alt text';
        $check['details'][] = 'Add meaningful alt text descriptions';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'All images have alt text';
    }

    // Add specific issues
    foreach ($image_analysis['issues'] as $issue) {
        $check['details'][] = $issue['message'];
    }

    return $check;
}

/**
 * Check internal links
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_internal_links($content_analysis)
{

    $check = array(
        'name' => 'Internal Links',
        'description' => 'Content should include internal links',
        'status' => 'fail',
        'score' => 0,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    if (empty($content_analysis['links'])) {
        $check['message'] = 'No links found';
        $check['details'][] = 'Add internal links to related content';
        return $check;
    }

    $link_analysis = wp_analyze_links_seo($content_analysis['links']);
    $internal_count = $link_analysis['internal_links'];

    $check['details'][] = 'Internal links found: ' . $internal_count;

    if ($internal_count === 0) {
        $check['status'] = 'fail';
        $check['score'] = 0;
        $check['message'] = 'No internal links found';
        $check['details'][] = 'Add 2-5 internal links to related pages';
    } elseif ($internal_count < 2) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'Few internal links found';
        $check['details'][] = 'Consider adding more internal links';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'Good internal linking';
    }

    return $check;
}

/**
 * Check external links
 *
 * @param array $content_analysis Analyzed content data
 * @return array Check result
 */
function wp_seo_check_external_links($content_analysis)
{

    $check = array(
        'name' => 'External Links',
        'description' => 'Content should include authoritative external links',
        'status' => 'warning',
        'score' => 8,
        'max_score' => 10,
        'message' => '',
        'details' => array()
    );

    if (empty($content_analysis['links'])) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'No links found';
        $check['details'][] = 'Consider adding external links to authoritative sources';
        return $check;
    }

    $link_analysis = wp_analyze_links_seo($content_analysis['links']);
    $external_count = $link_analysis['external_links'];

    $check['details'][] = 'External links found: ' . $external_count;

    if ($external_count === 0) {
        $check['status'] = 'warning';
        $check['score'] = 5;
        $check['message'] = 'No external links found';
        $check['details'][] = 'Consider adding 1-2 links to authoritative sources';
    } else {
        $check['status'] = 'pass';
        $check['score'] = 10;
        $check['message'] = 'External links present';
        $check['details'][] = 'Ensure external links go to authoritative, relevant sources';
    }

    return $check;
}

/**
 * Helper function to count syllables (approximation)
 *
 * @param string $text Text to analyze
 * @return int Syllable count
 */
function wp_count_syllables($text)
{
    $text = strtolower($text);
    $text = preg_replace('/[^a-z]/', ' ', $text);
    $words = array_filter(explode(' ', $text));

    $syllable_count = 0;

    foreach ($words as $word) {
        $word = trim($word);
        if (empty($word)) continue;

        // Count vowel groups
        $vowels = preg_match_all('/[aeiouy]+/', $word);

        // Adjust for silent e
        if (substr($word, -1) === 'e') {
            $vowels = max(1, $vowels - 1);
        }

        // Minimum of 1 syllable per word
        $syllable_count += max(1, $vowels);
    }

    return $syllable_count;
}
