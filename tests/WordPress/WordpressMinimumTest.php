<?php

declare(strict_types=1);

// The WordPress package asks for the latest stable WordPress of the day of its release: look it up at every release
// (https://api.wordpress.org/core/version-check/1.7/), never copy it from the last one. WordPress reads the minimum from the
// plugin's header and refuses the package on an older site; tests/e2e/upgrade.sh proves that on a real site one patch below.

function wordpressHeader(string $name): string
{
    $entry = (string) file_get_contents(dirname(__DIR__, 2) . '/wordpress/yoolab-seo-bridge-for-yootheme-pro.php');

    return preg_match('/^ \* ' . preg_quote($name, '/') . ': *(.+)$/m', $entry, $found) === 1 ? trim($found[1]) : '';
}

it('asks for WordPress 7.2 and PHP 8.4 in the header that WordPress reads', function () {
    expect(wordpressHeader('Requires at least'))->toBe('7.2')
        ->and(wordpressHeader('Requires PHP'))->toBe('8.4');
});

it('names the same minimum in readme.txt, which WordPress.org reads', function () {
    expect((string) file_get_contents(dirname(__DIR__, 2) . '/wordpress/readme.txt'))
        ->toContain("\nRequires at least: " . wordpressHeader('Requires at least') . "\n");
});

it('names the same minimum in the README', function () {
    expect((string) file_get_contents(dirname(__DIR__, 2) . '/README.md'))
        ->toContain('| WordPress | ' . wordpressHeader('Requires at least') . ' |');
});

it('gives the update file the minimum of the header, never a number of its own', function () {
    $build = (string) file_get_contents(dirname(__DIR__, 2) . '/bin/build.sh');

    expect($build)->toContain('--arg requires "$(header \'Requires at least\')"')
        ->and(preg_match_all('/Requires at least/', $build))->toBe(1);
});

it('says it was tested up to a WordPress that is not below the minimum', function () {
    $build = (string) file_get_contents(dirname(__DIR__, 2) . '/bin/build.sh');

    expect(preg_match('/^wp_tested="(\d+\.\d+)"/m', $build, $found))->toBe(1)
        ->and(version_compare($found[1], wordpressHeader('Requires at least'), '>='))->toBeTrue();
});
