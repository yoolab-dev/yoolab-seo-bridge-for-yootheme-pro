<?php

// Clean-install fixture (dev/clean-install.sh, after setup-clean-wp.php): two password-protected
// entries. "seo-bridge-protected" is a page with its OWN builder layout; every value the bridge could
// print carries the word HIDDEN. "seo-bridge-protected-post" is a post the single-post template of
// setup-clean-wp.php would feed. Without the password neither may put a bridge value in the head.
// "seo-bridge-private" and "seo-bridge-draft" are unpublished copies of the page: their addresses
// answer 404 and may not print those values either. "seo-bridge-disabled" is published, with the same
// elements in a section that is switched off.
$elements = [
    ['type' => 'seo_bridge', 'props' => [
        'seo_title' => 'HIDDEN title',
        'seo_description' => 'HIDDEN description',
        'seo_image' => 'wp-content/uploads/HIDDEN-image.jpg',
    ]],
    ['type' => 'headline', 'props' => ['title_element' => 'h1', 'content' => 'HIDDEN body']],
    ['type' => 'seo_schema', 'props' => [
        'schema_type' => 'Product',
        'product_name' => 'HIDDEN product',
        'product_offer_price' => '39,90',
        'product_offer_currency' => 'BRL',
    ]],
];
$layout = ['type' => 'layout', 'version' => '5.0.60', 'children' => [[
    'type' => 'section', 'props' => new stdClass(), 'children' => [[
        'type' => 'row', 'children' => [['type' => 'column', 'props' => new stdClass(), 'children' => $elements]],
    ]],
]]];

$entries = [
    'page' => ['post_type' => 'page', 'post_name' => 'seo-bridge-protected', 'post_title' => 'Members page',
        'post_content' => "Intro.\n<!--more-->\n<!-- " . json_encode($layout, JSON_UNESCAPED_SLASHES) . ' -->'],
    'post' => ['post_type' => 'post', 'post_name' => 'seo-bridge-protected-post', 'post_title' => 'Members post',
        'post_excerpt' => 'HIDDEN excerpt', 'post_content' => '<p>HIDDEN body</p>'],
];

foreach (['private', 'draft'] as $status) {
    $entries[$status] = ['post_name' => "seo-bridge-{$status}", 'post_status' => $status, 'post_password' => ''] + $entries['page'];
}

$layout['children'][0]['props'] = ['status' => 'disabled'];
$entries['disabled'] = ['post_name' => 'seo-bridge-disabled', 'post_password' => '',
    'post_content' => '<!-- ' . json_encode($layout, JSON_UNESCAPED_SLASHES) . ' -->'] + $entries['page'];

foreach ($entries as $key => $entry) {
    $id = wp_insert_post(wp_slash($entry + ['post_status' => 'publish', 'post_password' => 'open-sesame']));
    // A draft has no pretty permalink yet; visitors would guess the address from its slug.
    echo "{$key}=" . home_url('/' . $entry['post_name'] . '/') . "\n";
}
