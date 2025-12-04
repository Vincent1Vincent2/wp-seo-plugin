<?php

/**
 * Edit Sitemap
 */

add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
    if ('users' === $name) {
        return false;
    }
    return $provider;
}, 10, 2);

add_filter('wp_sitemaps_posts_entry', function ($entry, $post) {
    $entry['lastmod'] = $post->post_modified_gmt;
    return $entry;
}, 10, 2);


function wp_meta_seo_register_settings()
{
    //register_setting( 'wp-meta-seo-settings-group', 'wp_meta_seo_title', 'string' ); 
    register_setting('wp-meta-seo-settings-group', 'wp_meta_seo_description', 'string');
    register_setting('wp-meta-seo-settings-group', 'wp_meta_seo_image', 'string');
    register_setting('wp-meta-seo-settings-group', 'wp_meta_seo_canonical_link', 'string');

    $args = array(
        'public'   => true,
        '_builtin' => false
    );
    $post_types = get_post_types($args, 'names', 'and');
    if (is_array($post_types) && !empty($post_types)) :
        foreach ($post_types as $post_type) :
            register_setting('wp-meta-seo-settings-group', 'wp_meta_seo_description_cpt_' . $post_type, 'string');
        endforeach;
    endif;
}
add_action('admin_init', 'wp_meta_seo_register_settings');


function wp_meta_seo_settings_page()
{ ?>

    <div class="wrap">

        <h1>Meta</h1>

        <?php settings_errors(); ?>

        <form method="post" action="options.php">
            <?php
            settings_fields('wp-meta-seo-settings-group');
            do_settings_sections('wp-meta-seo-settings-group');
            //$meta_title = esc_attr( get_option('wp_meta_seo_title') );
            $meta_desc = esc_attr(get_option('wp_meta_seo_description'));
            $meta_img = esc_attr(get_option('wp_meta_seo_image')); ?>
            <h2 class="title">Global</h2>
            <p>These are used on all pages where no other meta is specified. The OG Image is replaced by the Featured Image when available in Singular entries.</p>
            <table class="form-table">
                <?php /*
                <tr valign="top">
                    <th scope="row">Meta Title</th>
                    <td>
                        <input type="text" name="wp_meta_seo_title" class="large-text" value="<?= $meta_title; ?>" />
                    </td>  
                </tr>
                */ ?>
                <tr valign="top">
                    <th scope="row">Meta Description</th>
                    <td>
                        <textarea name="wp_meta_seo_description" rows="4" cols="50" class="large-text"><?= $meta_desc; ?></textarea>
                        <p class="description">Between 150-160 characters</p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Open Graph Image</th>
                    <td>
                        <?php if (!empty($meta_img)) : ?>
                            <p><img style="width:100%;max-width: 36rem;height:auto;" class="upload_preview" src="<?= $meta_img; ?>" /></p>
                            <input type="hidden" class="upload_field" name="wp_meta_seo_image" value="<?= $meta_img; ?>" />
                            <input type="button" class="button upload_clear" value="Remove" />
                        <?php else : ?>
                            <input type="text" class="upload_field" name="wp_meta_seo_image" value="" />
                            <input type="button" class="button upload_button button-black--outline" value="Add Image" />
                            <p class="description">Recommended resolution: 1200 pixels x 630 pixels (1.91:1 ratio)</p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <?php
            $args = array(
                'public'   => true,
                '_builtin' => false
            );
            $post_types = get_post_types($args, 'objects', 'and');
            $filtered_post_types = wp_filter_object_list($post_types, array('has_archive' => true));

            if (is_array($filtered_post_types) && !empty($filtered_post_types)) : ?>

                <h2 class="title">Public Post Type Archives</h2>
                <p>You can add meta descriptions for post type archives below. Singular entries in that post type will fallback to this description as well, when no specific description is available.<br />For taxonomies, please use the Description field for each term.</p>
                <table class="form-table">
                    <?php foreach ($filtered_post_types as $post_type) :
                        $cpt_desc = esc_attr(get_option('wp_meta_seo_description_cpt_' . $post_type->name)); ?>
                        <tr valign="top">
                            <th scope="row"><?= $post_type->label; ?> Meta Description</th>
                            <td>
                                <textarea name="wp_meta_seo_description_cpt_<?= $post_type->name; ?>" rows="4" cols="50" class="large-text"><?= $cpt_desc; ?></textarea>
                                <p class="description">Between 150-160 characters</p>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>

            <?php endif; ?>
            <?php $attributes = array('data-style' => 'button-black'); ?>
            <?php submit_button("Save Changes", '', '', true, $attributes);
            ?>

        </form>
        <style>
            .button-black--outline {
                background: transparent !important;
                color: black !important;
                border-color: black !important;
            }

            .button-black--outline:hover {
                background: rgb(0, 0, 0) !important;
                color: white !important;
                border-color: black !important;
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

<?php }

add_action('admin_footer', function () {

    if (empty($_GET['page']) || "wp-meta-seo" !== $_GET['page']) return; ?>

    <script>
        jQuery(document).ready(function($) {

            var custom_uploader,
                upload_button = jQuery('.upload_button'),
                upload_field = jQuery('.upload_field'),
                upload_preview = jQuery('.upload_preview'),
                upload_clear = jQuery('.upload_clear');

            upload_button.click(function(e) {
                e.preventDefault();
                //If the uploader object has already been created, reopen the dialog
                if (custom_uploader) {
                    custom_uploader.open();
                    return;
                }
                //Extend the wp.media object
                custom_uploader = wp.media.frames.file_frame = wp.media({
                    title: 'Choose Image',
                    button: {
                        text: 'Choose Image'
                    },
                    multiple: false
                });
                //When a file is selected, grab the URL and set it as the text field's value
                custom_uploader.on('select', function() {
                    attachment = custom_uploader.state().get('selection').first().toJSON();
                    upload_field.val(attachment.url);
                });
                //Open the uploader dialog
                custom_uploader.open();
            });

            upload_clear.click(function(e) {
                if (upload_preview) {
                    upload_preview.remove();
                }
                upload_field.val('');
            });
        });
    </script>

<?php
});

add_action('admin_enqueue_scripts', function () {
    if (empty($_GET['page']) || "wp-meta-seo" !== $_GET['page']) return;
    wp_enqueue_media();
});

/**
 * Add appropriate image size for Open Graph
 */
add_image_size('og-meta-image', 1200, 630, true);

/**
 * Register meta box(es).
 */
function wp_meta_seo_register_meta_boxes()
{
    $args = array(
        'public'   => true,
        '_builtin' => true
    );
    $post_types = get_post_types($args, 'names', 'or');
    add_meta_box('wp-meta-seo-meta-box', 'SEO', 'wp_meta_seo_meta_boxes', $post_types, 'side', 'core');
}
add_action('add_meta_boxes', 'wp_meta_seo_register_meta_boxes');

function wp_meta_seo_save_meta_boxes($post_id)
{

    if (! isset($_POST['wp_meta_seo_meta_box_nonce'])) {
        return $post_id;
    }

    $nonce = $_POST['wp_meta_seo_meta_box_nonce'];

    if (! wp_verify_nonce($nonce, 'wp_meta_seo_save_meta_boxes')) {
        return $post_id;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return $post_id;
    }

    if ('page' == $_POST['post_type']) {
        if (! current_user_can('edit_page', $post_id)) {
            return $post_id;
        }
    } else {
        if (! current_user_can('edit_post', $post_id)) {
            return $post_id;
        }
    }

    $title_data = sanitize_text_field($_POST['wp_meta_seo_title']);
    $desc_data = sanitize_text_field($_POST['wp_meta_seo_description']);
    $link_data = sanitize_text_field($_POST['wp_meta_seo_canonical_link']);

    update_post_meta($post_id, 'wp_meta_seo_title', $title_data);
    update_post_meta($post_id, 'wp_meta_seo_description', $desc_data);
    update_post_meta($post_id, 'wp_meta_seo_canonical_link', $link_data);
}
add_action('save_post', 'wp_meta_seo_save_meta_boxes');

/**
 * Meta box display callback.
 *
 * @param WP_Post $post Current post object.
 */
function wp_meta_seo_meta_boxes($post)
{

    wp_nonce_field('wp_meta_seo_save_meta_boxes', 'wp_meta_seo_meta_box_nonce');

    $title = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_title', true));
    $desc = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_description', true));
    $link = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_canonical_link', true));
?>
    <p><label for="seo_title">Meta Title</label>
        <input class="large-text" type="text" id="seo_title" name="wp_meta_seo_title" value="<?= $title; ?>" />
    </p>

    <p><label for="seo_description">Meta Description</label>
        <textarea name="wp_meta_seo_description" id="seo_description" rows="6" cols="50" class="large-text"><?= $desc; ?></textarea>
        <span class="howto">Between 150-160 characters</span>
    </p>

    <p><label for="canonical_link">Canonical Link</label>
        <input class="large-text" type="url" id="canonical_link" name="wp_meta_seo_canonical_link" value="<?= $link; ?>" />
    </p>
<?php
}

// function wp_meta_seo_title_separator() {
//     add_filter ('document_title_separator', function($sep) {
//         return '‹';
//     }, 10);
// }
// add_action( 'get_header', 'wp_meta_seo_title_separator' );

// function wp_meta_seo_title( $title ) {
//     $tagline = get_bloginfo('description');
//     $name = get_bloginfo('name');

//     if ( !$title && $name ) :
//         $title = $name;
//     elseif ( $name && strpos($title, $name) === false ) :
//         $title = $title . $name;
//     endif;

//     if ( $tagline != '' ) :
//         $title = $title . ' ‹ ' . $tagline;
//     endif;

//     return $title;
// }
// add_filter( 'wp_title', 'wp_meta_seo_title' );

function wp_meta_seo_header_metadata()
{

    global $wp;
    $current_url = home_url($wp->request);
    $link_canonical = $current_url;

    $meta_title = wp_title('‹', false, 'right');

    $tagline = get_bloginfo('description');
    $name = get_bloginfo('name');

    if (!$meta_title && $name) :
        $meta_title = $name;
    elseif ($name && strpos($title, $name) === false) :
        $meta_title = $meta_title . $name;
    endif;

    if ($tagline != '') :
        $meta_title = $meta_title . ' ‹ ' . $tagline;
    endif;

    $meta_desc = esc_attr(get_option('wp_meta_seo_description'));
    $meta_image = esc_attr(get_option('wp_meta_seo_image'));

    $queried_object = get_queried_object();

    $args = array(
        'public'   => true,
        '_builtin' => false
    );
    $post_types = get_post_types($args, 'names', 'and');

    if (is_singular()) :

        global $post;

        $title = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_title', true));
        if (isset($title) && $title != '') :
            $meta_title = $title;
        endif;

        $description = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_description', true));
        if ($description) :
            $meta_desc = $description;
        else :
            $description = esc_attr(get_option('wp_meta_seo_description_cpt_' . $post->post_type));
            if ($description) :
                $meta_desc = $description;
            endif;
        endif;

        $meta_canonical = esc_attr(get_post_meta($post->ID, 'wp_meta_seo_canonical_link', true));
        if ($meta_canonical != '') :
            $link_canonical = $meta_canonical;
        endif;

        $thumb_id = get_post_thumbnail_id($post->ID);
        if (!empty($thumb_id)) :
            $og_image = wp_get_attachment_image_src($thumb_id, 'og-meta-image');
            $meta_image = $og_image[0];
        endif;

    elseif (is_post_type_archive()) :

        $description = esc_attr(get_option('wp_meta_seo_description_cpt_' . $queried_object->name));
        if ($description) :
            $meta_desc = $description;
        endif;

    elseif (is_archive() && isset($queried_object->description) && $queried_object->description != '') :

        $meta_desc = $queried_object->description;

    endif; ?>

    <meta name="description" content="<?= $meta_desc; ?>" />

    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $current_url; ?>">
    <meta property="og:title" content="<?= $meta_title; ?>">
    <meta property="og:description" content="<?= $meta_desc; ?>">
    <meta property="og:image" content="<?= $meta_image; ?>">
    <meta property="og:site_name" content="<?= $name; ?>" />

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $meta_title; ?>">
    <meta name="twitter:description" content="<?= $meta_desc; ?>">
    <meta name="twitter:image" content="<?= $meta_image; ?>">
    <meta name="twitter:url" content="<?= $current_url; ?>">

    <?php if ($link_canonical != false) : ?>
        <link rel="canonical" href="<?= $link_canonical; ?>" />
    <?php endif; ?>

<?php }

add_action('wp_head', 'wp_meta_seo_header_metadata');
