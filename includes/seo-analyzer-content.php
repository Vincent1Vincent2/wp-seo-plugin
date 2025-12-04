<?php

/**
 * Content parsing and analysis functions
 * Extracts and analyzes content elements for SEO scoring
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Analyze content for SEO elements
 *
 * @param string $content Content to analyze
 * @param string $source Source identifier (for debugging)
 * @return array Analyzed content data
 */
function wp_analyze_content_for_seo($content, $source = 'unknown')
{

    $analysis = array(
        'source' => $source,
        'total_content' => $content,
        'word_count' => wp_count_words($content),
        'heading_structure' => wp_extract_headings($content),
        'images' => wp_extract_images($content),
        'links' => wp_extract_links($content),
        'paragraphs' => wp_extract_paragraphs($content),
        'sentences' => wp_extract_sentences($content),
        'content_metrics' => wp_calculate_content_metrics($content)
    );

    return $analysis;
}

/**
 * Extract headings from content
 *
 * @param string $content HTML content
 * @return array Array of heading data
 */
function wp_extract_headings($content)
{

    $headings = array();

    // Match all heading tags H1-H6
    preg_match_all('/<h([1-6])[^>]*>(.*?)<\/h[1-6]>/i', $content, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
        $level = intval($match[1]);
        $text = strip_tags($match[2]);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = trim($text);

        if (!empty($text)) {
            $headings[] = array(
                'level' => $level,
                'text' => $text,
                'word_count' => wp_count_words($text),
                'character_count' => mb_strlen($text),
                'tag' => strtolower($match[0])
            );
        }
    }

    return $headings;
}

/**
 * Extract and analyze images from content
 *
 * @param string $content HTML content
 * @return array Array of image data
 */
function wp_extract_images($content)
{

    $images = array();

    // Match all img tags
    preg_match_all('/<img[^>]*>/i', $content, $matches);

    foreach ($matches[0] as $img_tag) {
        $image_data = array(
            'tag' => $img_tag,
            'has_alt' => false,
            'alt_text' => '',
            'alt_length' => 0,
            'has_src' => false,
            'src' => '',
            'has_title' => false,
            'title' => '',
            'issues' => array()
        );

        // Extract src attribute
        if (preg_match('/src=(["\'])(.*?)\1/i', $img_tag, $src_match)) {
            $image_data['has_src'] = true;
            $image_data['src'] = $src_match[2];
        } else {
            $image_data['issues'][] = 'Missing src attribute';
        }

        // Extract alt attribute
        if (preg_match('/alt=(["\'])(.*?)\1/i', $img_tag, $alt_match)) {
            $image_data['has_alt'] = true;
            $image_data['alt_text'] = html_entity_decode($alt_match[2], ENT_QUOTES, 'UTF-8');
            $image_data['alt_length'] = mb_strlen($image_data['alt_text']);

            if (empty(trim($image_data['alt_text']))) {
                $image_data['issues'][] = 'Empty alt text';
            } elseif ($image_data['alt_length'] > 125) {
                $image_data['issues'][] = 'Alt text too long (' . $image_data['alt_length'] . ' characters)';
            } elseif ($image_data['alt_length'] < 5) {
                $image_data['issues'][] = 'Alt text too short (' . $image_data['alt_length'] . ' characters)';
            }
        } else {
            $image_data['issues'][] = 'Missing alt attribute';
        }

        // Extract title attribute
        if (preg_match('/title=(["\'])(.*?)\1/i', $img_tag, $title_match)) {
            $image_data['has_title'] = true;
            $image_data['title'] = html_entity_decode($title_match[2], ENT_QUOTES, 'UTF-8');
        }

        $images[] = $image_data;
    }

    return $images;
}

/**
 * Extract and analyze links from content
 *
 * @param string $content HTML content
 * @return array Array of link data
 */
function wp_extract_links($content)
{

    $links = array();

    // Match all anchor tags
    preg_match_all('/<a[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/i', $content, $matches, PREG_SET_ORDER);

    $site_url = home_url();
    $site_domain = parse_url($site_url, PHP_URL_HOST);

    foreach ($matches as $match) {
        $href = $match[2];
        $link_text = strip_tags($match[3]);
        $link_text = html_entity_decode($link_text, ENT_QUOTES, 'UTF-8');
        $link_text = trim($link_text);

        $link_data = array(
            'href' => $href,
            'text' => $link_text,
            'text_length' => mb_strlen($link_text),
            'word_count' => wp_count_words($link_text),
            'is_internal' => false,
            'is_external' => false,
            'is_email' => false,
            'is_phone' => false,
            'is_anchor' => false,
            'domain' => '',
            'issues' => array()
        );

        // Analyze link type
        if (empty($href)) {
            $link_data['issues'][] = 'Empty href attribute';
        } elseif (strpos($href, 'mailto:') === 0) {
            $link_data['is_email'] = true;
        } elseif (strpos($href, 'tel:') === 0) {
            $link_data['is_phone'] = true;
        } elseif (strpos($href, '#') === 0) {
            $link_data['is_anchor'] = true;
        } elseif (strpos($href, '://') !== false) {
            // Full URL
            $link_domain = parse_url($href, PHP_URL_HOST);
            $link_data['domain'] = $link_domain;

            if ($link_domain === $site_domain) {
                $link_data['is_internal'] = true;
            } else {
                $link_data['is_external'] = true;
            }
        } elseif (strpos($href, '/') === 0 || strpos($href, './') === 0 || strpos($href, '../') === 0) {
            // Relative URL - assume internal
            $link_data['is_internal'] = true;
            $link_data['domain'] = $site_domain;
        } else {
            // Relative path without leading slash - assume internal
            $link_data['is_internal'] = true;
            $link_data['domain'] = $site_domain;
        }

        // Check link text quality
        if (empty($link_text)) {
            $link_data['issues'][] = 'Empty link text';
        } elseif (mb_strlen($link_text) < 3) {
            $link_data['issues'][] = 'Very short link text';
        } elseif (in_array(strtolower($link_text), array('click here', 'read more', 'more', 'here', 'link'))) {
            $link_data['issues'][] = 'Generic link text - could be more descriptive';
        }

        $links[] = $link_data;
    }

    return $links;
}

/**
 * Extract paragraphs from content
 *
 * @param string $content HTML content
 * @return array Array of paragraph data
 */
function wp_extract_paragraphs($content)
{

    $paragraphs = array();

    // Remove HTML tags except paragraph markers
    $content = preg_replace('/<(?!\/?(p|br)\b)[^>]*>/', ' ', $content);

    // Split by paragraph tags or double line breaks
    $raw_paragraphs = preg_split('/<\/p>|<p[^>]*>|\n\s*\n/', $content);

    foreach ($raw_paragraphs as $paragraph) {
        $paragraph = strip_tags($paragraph);
        $paragraph = html_entity_decode($paragraph, ENT_QUOTES, 'UTF-8');
        $paragraph = trim($paragraph);

        if (!empty($paragraph) && mb_strlen($paragraph) > 10) {
            $word_count = wp_count_words($paragraph);
            $character_count = mb_strlen($paragraph);

            $paragraphs[] = array(
                'text' => $paragraph,
                'word_count' => $word_count,
                'character_count' => $character_count,
                'sentence_count' => count(preg_split('/[.!?]+/', $paragraph, -1, PREG_SPLIT_NO_EMPTY))
            );
        }
    }

    return $paragraphs;
}

/**
 * Extract sentences from content
 *
 * @param string $content HTML content
 * @return array Array of sentence data
 */
function wp_extract_sentences($content)
{

    $sentences = array();

    // Strip HTML tags
    $text = strip_tags($content);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

    // Split into sentences
    $raw_sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);

    foreach ($raw_sentences as $sentence) {
        $sentence = trim($sentence);

        if (!empty($sentence) && mb_strlen($sentence) > 5) {
            $word_count = wp_count_words($sentence);
            $character_count = mb_strlen($sentence);

            $sentences[] = array(
                'text' => $sentence,
                'word_count' => $word_count,
                'character_count' => $character_count
            );
        }
    }

    return $sentences;
}

/**
 * Calculate detailed content metrics
 *
 * @param string $content HTML content
 * @return array Content metrics
 */
function wp_calculate_content_metrics($content)
{

    $text = strip_tags($content);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

    $metrics = array(
        'character_count' => mb_strlen($text),
        'character_count_no_spaces' => mb_strlen(str_replace(' ', '', $text)),
        'word_count' => wp_count_words($text),
        'sentence_count' => 0,
        'paragraph_count' => 0,
        'avg_words_per_sentence' => 0,
        'avg_words_per_paragraph' => 0,
        'avg_characters_per_word' => 0,
        'reading_time_minutes' => 0,
        'keyword_density' => array(),
        'most_common_words' => array()
    );

    // Sentence analysis
    $sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $sentences = array_filter(array_map('trim', $sentences));
    $metrics['sentence_count'] = count($sentences);

    if ($metrics['sentence_count'] > 0) {
        $metrics['avg_words_per_sentence'] = round($metrics['word_count'] / $metrics['sentence_count'], 1);
    }

    // Paragraph analysis
    $paragraphs = preg_split('/\n\s*\n/', $text);
    $paragraphs = array_filter(array_map('trim', $paragraphs));
    $metrics['paragraph_count'] = count($paragraphs);

    if ($metrics['paragraph_count'] > 0) {
        $metrics['avg_words_per_paragraph'] = round($metrics['word_count'] / $metrics['paragraph_count'], 1);
    }

    // Character per word analysis
    if ($metrics['word_count'] > 0) {
        $metrics['avg_characters_per_word'] = round($metrics['character_count_no_spaces'] / $metrics['word_count'], 1);
    }

    // Reading time (average 200 words per minute)
    $metrics['reading_time_minutes'] = round($metrics['word_count'] / 200, 1);

    // Word frequency analysis
    if ($metrics['word_count'] > 0) {
        $metrics['most_common_words'] = wp_get_word_frequency($text);
    }

    return $metrics;
}

/**
 * Analyze heading structure for hierarchy issues
 *
 * @param array $headings Array of heading data
 * @return array Heading analysis results
 */
function wp_analyze_heading_structure($headings)
{

    $analysis = array(
        'total_headings' => count($headings),
        'h1_count' => 0,
        'h2_count' => 0,
        'h3_count' => 0,
        'h4_count' => 0,
        'h5_count' => 0,
        'h6_count' => 0,
        'has_h1' => false,
        'has_h2' => false,
        'has_h3' => false,
        'proper_hierarchy' => true,
        'hierarchy_issues' => array(),
        'heading_distribution' => array()
    );

    if (empty($headings)) {
        return $analysis;
    }

    $previous_level = 0;

    foreach ($headings as $heading) {
        $level = $heading['level'];

        // Count headings by level
        $analysis['h' . $level . '_count']++;
        $analysis['has_h' . $level] = true;

        // Check hierarchy
        if ($previous_level > 0 && $level > $previous_level + 1) {
            $analysis['proper_hierarchy'] = false;
            $analysis['hierarchy_issues'][] = array(
                'from' => $previous_level,
                'to' => $level,
                'heading' => $heading['text']
            );
        }

        $previous_level = $level;
    }

    // Calculate heading distribution
    for ($i = 1; $i <= 6; $i++) {
        $count = $analysis['h' . $i . '_count'];
        $percentage = $analysis['total_headings'] > 0 ? round(($count / $analysis['total_headings']) * 100, 1) : 0;

        $analysis['heading_distribution'][$i] = array(
            'count' => $count,
            'percentage' => $percentage
        );
    }

    return $analysis;
}

/**
 * Analyze images for SEO issues
 *
 * @param array $images Array of image data
 * @return array Image analysis results
 */
function wp_analyze_images_seo($images)
{

    $analysis = array(
        'total_images' => count($images),
        'images_with_alt' => 0,
        'images_without_alt' => 0,
        'images_with_empty_alt' => 0,
        'images_with_good_alt' => 0,
        'images_with_title' => 0,
        'avg_alt_length' => 0,
        'issues' => array()
    );

    if (empty($images)) {
        return $analysis;
    }

    $total_alt_length = 0;

    foreach ($images as $image) {
        // Alt text analysis
        if ($image['has_alt']) {
            $analysis['images_with_alt']++;

            if (empty(trim($image['alt_text']))) {
                $analysis['images_with_empty_alt']++;
                $analysis['issues'][] = array(
                    'type' => 'empty_alt',
                    'message' => 'Image has empty alt attribute: ' . substr($image['src'], -30)
                );
            } else {
                $total_alt_length += $image['alt_length'];

                if ($image['alt_length'] >= 5 && $image['alt_length'] <= 125) {
                    $analysis['images_with_good_alt']++;
                } else {
                    if ($image['alt_length'] < 5) {
                        $analysis['issues'][] = array(
                            'type' => 'short_alt',
                            'message' => 'Very short alt text (' . $image['alt_length'] . ' chars): "' . $image['alt_text'] . '"'
                        );
                    } else {
                        $analysis['issues'][] = array(
                            'type' => 'long_alt',
                            'message' => 'Alt text too long (' . $image['alt_length'] . ' chars): "' . substr($image['alt_text'], 0, 50) . '..."'
                        );
                    }
                }
            }
        } else {
            $analysis['images_without_alt']++;
            $analysis['issues'][] = array(
                'type' => 'missing_alt',
                'message' => 'Image missing alt attribute: ' . substr($image['src'], -30)
            );
        }

        // Title attribute
        if ($image['has_title']) {
            $analysis['images_with_title']++;
        }

        // Additional issues
        foreach ($image['issues'] as $issue) {
            $analysis['issues'][] = array(
                'type' => 'general',
                'message' => $issue . ' (' . substr($image['src'], -30) . ')'
            );
        }
    }

    // Calculate average alt length
    if ($analysis['images_with_alt'] > 0) {
        $analysis['avg_alt_length'] = round($total_alt_length / $analysis['images_with_alt'], 1);
    }

    return $analysis;
}

/**
 * Analyze links for SEO patterns
 *
 * @param array $links Array of link data
 * @return array Link analysis results
 */
function wp_analyze_links_seo($links)
{

    $analysis = array(
        'total_links' => count($links),
        'internal_links' => 0,
        'external_links' => 0,
        'email_links' => 0,
        'phone_links' => 0,
        'anchor_links' => 0,
        'broken_links' => 0,
        'avg_link_text_length' => 0,
        'external_domains' => array(),
        'issues' => array()
    );

    if (empty($links)) {
        return $analysis;
    }

    $total_text_length = 0;

    foreach ($links as $link) {
        $total_text_length += $link['text_length'];

        // Count link types
        if ($link['is_internal']) {
            $analysis['internal_links']++;
        } elseif ($link['is_external']) {
            $analysis['external_links']++;

            if (!empty($link['domain']) && !in_array($link['domain'], $analysis['external_domains'])) {
                $analysis['external_domains'][] = $link['domain'];
            }
        } elseif ($link['is_email']) {
            $analysis['email_links']++;
        } elseif ($link['is_phone']) {
            $analysis['phone_links']++;
        } elseif ($link['is_anchor']) {
            $analysis['anchor_links']++;
        }

        // Collect issues
        foreach ($link['issues'] as $issue) {
            $analysis['issues'][] = array(
                'type' => 'link_quality',
                'message' => $issue . ' (link: "' . substr($link['text'], 0, 30) . '")',
                'href' => $link['href']
            );
        }
    }

    // Calculate average link text length
    if ($analysis['total_links'] > 0) {
        $analysis['avg_link_text_length'] = round($total_text_length / $analysis['total_links'], 1);
    }

    return $analysis;
}

/**
 * Get word frequency analysis
 *
 * @param string $text Content text
 * @param int $limit Number of top words to return
 * @return array Word frequency data
 */
function wp_get_word_frequency($text, $limit = 10)
{

    // Convert to lowercase and remove punctuation
    $text = strtolower($text);
    $text = preg_replace('/[^\w\s]/', ' ', $text);

    // Split into words
    $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

    // Remove common stop words
    $stop_words = array(
        'the',
        'a',
        'an',
        'and',
        'or',
        'but',
        'in',
        'on',
        'at',
        'to',
        'for',
        'of',
        'with',
        'by',
        'from',
        'this',
        'that',
        'these',
        'those',
        'i',
        'you',
        'he',
        'she',
        'it',
        'we',
        'they',
        'me',
        'him',
        'her',
        'us',
        'them',
        'my',
        'your',
        'his',
        'her',
        'its',
        'our',
        'their',
        'is',
        'am',
        'are',
        'was',
        'were',
        'be',
        'been',
        'being',
        'have',
        'has',
        'had',
        'do',
        'does',
        'did',
        'will',
        'would',
        'could',
        'should',
        'may',
        'might',
        'must',
        'can',
        'not',
        'no',
        'yes',
        'all',
        'some',
        'any',
        'many',
        'much',
        'few',
        'more',
        'most',
        'very',
        'really',
        'just',
        'only',
        'also',
        'even',
        'still',
        'now',
        'then',
        'here',
        'there',
        'where',
        'when',
        'why',
        'how',
        'what',
        'who',
        'which',
        'as',
        'so',
        'if'
    );

    // Filter out stop words and short words
    $filtered_words = array();
    foreach ($words as $word) {
        if (mb_strlen($word) >= 3 && !in_array($word, $stop_words)) {
            $filtered_words[] = $word;
        }
    }

    // Count word frequency
    $word_counts = array_count_values($filtered_words);
    arsort($word_counts);

    // Return top words
    return array_slice($word_counts, 0, $limit, true);
}

/**
 * Count words in text (improved function)
 *
 * @param string $text Text to count
 * @return int Word count
 */
function wp_count_words($text)
{

    if (empty($text)) {
        return 0;
    }

    // Strip HTML tags
    $text = strip_tags($text);

    // Decode HTML entities
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

    // Remove extra whitespace
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);

    if (empty($text)) {
        return 0;
    }

    // Split by whitespace and count
    $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

    return count($words);
}
