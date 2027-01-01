<?php

declare(strict_types=1);

defined('_JEXEC') || defined('ABSPATH') || exit;

// The packages have no third-party code, so this replaces Composer's vendor/ folder. On Joomla the CMS loads the plugin's own
// namespace; the WordPress classes are in the plugin's src/ folder.
spl_autoload_register(static function (string $class): void {
    foreach (['SeoBridge\\Core\\' => __DIR__ . '/src/', 'SeoBridge\\WordPress\\' => dirname(__DIR__) . '/src/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

// All of it or nothing: an update that stopped halfway leaves files out or cuts them short, and a missing part must not be
// found out while a page is built. The entry files catch this and leave the site to YOOtheme and the SEO plugin.
(static function (): void {
    $classes = [
        'SeoBridge\\Core\\' => ['Collector', 'Guard', 'HeadLayout', 'JoomlaArticleTemplate', 'JoomlaHead', 'LayoutUsage', 'PageSeoData', 'SelectNames', 'Text', 'ThemeVersion', 'Translations',
            'Schema\\EventSchema', 'Schema\\Fields', 'Schema\\GraphEnricher', 'Schema\\HostSchema', 'Schema\\LocalBusinessSchema', 'Schema\\OpeningHours',
            'Schema\\PrimaryImage', 'Schema\\ProductSchema', 'Schema\\ThemeSchema', 'Schema\\TypedNodes', 'Schema\\VideoSchema'],
        ...(defined('_JEXEC')
            ? ['Joomla\\Plugin\\System\\SeoBridge\\Admin\\' => ['Db', 'HelpScreens']]
            : ['SeoBridge\\WordPress\\' => ['Admin', 'Hooks', 'Log', 'MissingTheme', 'Plugin', 'Hosts\\Aioseo', 'Hosts\\SeoPress', 'Hosts\\Tsf']]),
    ];

    foreach ($classes as $namespace => $names) {
        foreach ($names as $name) {
            class_exists($namespace . $name) || trait_exists($namespace . $name) || interface_exists($namespace . $name) || throw new RuntimeException("Missing file: {$name}.php");
        }
    }

    $module = dirname(__DIR__) . '/yootheme/';

    // YOOtheme loads these while it builds a page, where nothing of ours could catch a parse error. Their last line says they are whole.
    foreach (['seo_bridge', 'seo_schema'] as $element) {
        foreach (['element.php', 'templates/template.php', 'templates/content.php'] as $name) {
            $file = "{$module}elements/{$element}/{$name}";
            is_file($file) && str_ends_with(rtrim((string) file_get_contents($file)), '// end') || throw new RuntimeException("Missing file or part of it: {$element}/{$name}");
        }
    }

    // Requiring a missing file ends the request; no catch would see it.
    is_file($module . 'bootstrap.php') && is_array(require $module . 'bootstrap.php') || throw new RuntimeException('Missing file: yootheme/bootstrap.php');
})();
