<?php

// Clean-install fixture (dev/clean-install.sh, after setup-clean-wp.php): two password-protected
// entries. "seo-bridge-protected" is a page with its OWN builder layout; every value the bridge could
// print carries the word HIDDEN. "seo-bridge-protected-post" is a post the single-post template of
// setup-clean-wp.php would feed. Without the password neither may put a bridge value in the head.
// "seo-bridge-private", "-draft", "-pending" and "-scheduled" are unpublished copies of the page: their
// addresses answer 404 and may not print those values either. "seo-bridge-disabled" is published, with
// the same elements in a section that is switched off; in "-section", "-row" and "-column" a display
// condition that is not met hides them. In "-shown" the condition is met: every value is printed.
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

foreach (['private', 'draft', 'pending', 'scheduled'] as $status) {
    $entries[$status] = ['post_name' => "seo-bridge-{$status}", 'post_password' => '',
        'post_status' => $status === 'scheduled' ? 'future' : $status] + $entries['page'];
}
$entries['scheduled']['post_date'] = gmdate('Y-m-d H:i:s', time() + YEAR_IN_SECONDS);

// The elements, with a display condition on the title of the page around them.
$conditional = static function (string $container, string $title) use ($layout): array {
    $condition = ['query' => ['name' => 'pages.singlePage'], 'props' => ['_condition' => [
        'name' => 'title', 'filters' => ['condition' => '=', 'condition_value' => $title],
    ]]];
    $node = &$layout['children'][0];
    foreach (['section', 'row', 'column'] as $type) {
        if ($type === $container) {
            $node['source'] = $condition;
            break;
        }
        $node = &$node['children'][0];
    }

    return $layout;
};
foreach (['section', 'row', 'column', 'shown'] as $key) {
    $content = $conditional($key === 'shown' ? 'section' : $key, $key === 'shown' ? 'Members page' : 'Another title');
    $entries[$key] = ['post_name' => "seo-bridge-{$key}", 'post_password' => '',
        'post_content' => '<!-- ' . json_encode($content, JSON_UNESCAPED_SLASHES) . ' -->'] + $entries['page'];
}

$layout['children'][0]['props'] = ['status' => 'disabled'];
$entries['disabled'] = ['post_name' => 'seo-bridge-disabled', 'post_password' => '',
    'post_content' => '<!-- ' . json_encode($layout, JSON_UNESCAPED_SLASHES) . ' -->'] + $entries['page'];

// WordPress drops the slug of a pending page unless its author may publish.
wp_set_current_user(1);
foreach ($entries as $key => $entry) {
    $id = wp_insert_post(wp_slash($entry + ['post_status' => 'publish', 'post_password' => 'open-sesame']));
    // A draft has no pretty permalink yet; visitors would guess the address from its slug.
    echo "{$key}=" . home_url('/' . $entry['post_name'] . '/') . "\n";
}
