<?php

// The lab's content, with the ids and names the other fixtures and matrix-wordpress.sh expect: post 540, its featured image 526,
// a second image 525 and a page without a builder layout. Safe to run again. Run by lab/setup.sh.
require_once ABSPATH . 'wp-admin/includes/image.php';

$folder = WP_CONTENT_DIR . '/uploads/2026/12';
wp_mkdir_p($folder);

foreach ([525 => 'test-image-5', 526 => 'test-image-6'] as $id => $name) {
    if (get_post($id)) {
        continue;
    }
    $image = imagecreatetruecolor(1200, 630);
    imagefill($image, 0, 0, imagecolorallocate($image, $id % 256, 90, 160));
    imagejpeg($image, "{$folder}/{$name}.jpg", 80);
    wp_insert_attachment(['import_id' => $id, 'post_title' => $name, 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit', 'guid' => content_url("uploads/2026/12/{$name}.jpg")], "{$folder}/{$name}.jpg");
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, "{$folder}/{$name}.jpg"));
}

if (!get_post(540)) {
    wp_insert_post(['import_id' => 540, 'post_title' => 'Static test post 14', 'post_name' => 'static-test-post-14', 'post_status' => 'publish', 'post_content' => '<p>Body of the test post.</p>']);
}
if (!get_page_by_path('sample-page')) {
    wp_insert_post(['post_type' => 'page', 'post_title' => 'Sample Page', 'post_name' => 'sample-page', 'post_status' => 'publish', 'post_content' => '<p>No builder layout.</p>']);
}
echo 'lab: post ' . get_permalink(540) . ', image ' . wp_get_attachment_url(526) . "\n";

// Rank Math prints nothing before its setup assistant was finished or skipped.
foreach (['rank_math_is_configured', 'rank_math_registration_skip', 'rank_math_wizard_completed'] as $name) {
    update_option($name, true);
}

// The same separator as the other SEO plugins use by default.
update_option('seopress_titles_option_name', ['seopress_titles_sep' => '-'] + (array) get_option('seopress_titles_option_name', []));
