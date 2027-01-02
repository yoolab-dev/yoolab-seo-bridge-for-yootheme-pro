<?php

/**
 * Plugin Name:       Yoolab SEO Bridge for YOOtheme Pro
 * Plugin URI:        https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro
 * Description:       Feeds your SEO plugin with values from YOOtheme Pro layouts and dynamic templates, and adds typed structured data (Event, Product, Local business, Video).
 * Version:           {{VERSION}}
 * Author:            Yoolab
 * Author URI:        https://yoolab.dev
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 * Text Domain:       yoolab-seo-bridge-for-yootheme-pro
 * Domain Path:       /languages
 * Update URI:        https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

// WordPress reads the .mo file of the exact language only: German (formal), Mexican Spanish and the like get ours.
add_filter('load_textdomain_mofile', static function ($file, $domain) {
    if ($domain !== 'yoolab-seo-bridge-for-yootheme-pro' || !is_string($file) || is_file($file) || preg_match('/-(de|es|pt)_\w+\.mo$/D', $file, $language) !== 1) {
        return $file;
    }

    return __DIR__ . '/languages/yoolab-seo-bridge-for-yootheme-pro-' . ['de' => 'de_DE', 'es' => 'es_ES', 'pt' => 'pt_BR'][$language[1]] . '.mo';
}, 10, 2);

// First and on its own, so a release that breaks can still be replaced from the dashboard. Not in a WordPress.org build.
if (is_file(__DIR__ . '/src/Updates.php')) {
    require_once __DIR__ . '/src/Updates.php';
    (new SeoBridge\WordPress\Updates(
        plugin_basename(__FILE__),
        'https://github.com/yoolab-dev/yoolab-seo-bridge-for-yootheme-pro',
        'yoolab-seo-bridge-for-yootheme-pro',
        'Yoolab SEO Bridge for YOOtheme Pro',
    ))->register();
}

// Priority 20: YOOtheme sets theme.version on after_setup_theme 10.
add_action('after_setup_theme', static function (): void {
    try {
        foreach (['src/OlderCopy.php', 'core/autoload.php'] as $file) {
            // Requiring a missing file ends the request; no catch would see it.
            is_file(__DIR__ . '/' . $file) || throw new RuntimeException("Missing file: {$file}");
        }

        // Up to 0.5.0 the plugin lived in another folder: WordPress sees that copy as a second plugin, and
        // both together would print every tag twice. This one waits until the older copy is deactivated,
        // and loads no class before: both copies use the same names.
        require_once __DIR__ . '/src/OlderCopy.php';

        if (SeoBridge\WordPress\OlderCopy::active()) {
            add_action('admin_notices', [SeoBridge\WordPress\OlderCopy::class, 'notice']);

            return;
        }

        require_once __DIR__ . '/core/autoload.php';
        SeoBridge\WordPress\Plugin::start(__DIR__);
    } catch (Throwable $e) {
        // A damaged installation, an interrupted update for example: the site goes on without the plugin. Uses none of its files.
        error_log('seobridge ' . json_encode(['event' => 'failed', 'level' => 'error', 'where' => 'boot', 'error' => $e::class, 'message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- structured ERROR line
        add_action('admin_notices', static function (): void {
            if (current_user_can('activate_plugins')) {
                printf(
                    '<div class="notice notice-error"><p>%s</p></div>',
                    esc_html__('Yoolab SEO Bridge could not start. Pages keep the title, description and image of your SEO plugin or of WordPress until it works again; the SEO and Schema elements are kept. The PHP error log has the reason; installing the plugin again usually repairs it.', 'yoolab-seo-bridge-for-yootheme-pro'),
                );
            }
        });
    }
}, 20);
