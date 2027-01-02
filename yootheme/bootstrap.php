<?php

declare(strict_types=1);

defined('_JEXEC') || defined('ABSPATH') || exit;

/**
 * YOOtheme module: registers the invisible "SEO" and "Schema" builder elements, and lets the theme's own
 * breadcrumb schema step aside when the host already describes the breadcrumbs (or the page's
 * "no structured data" switch is on). Loaded by the WordPress and Joomla adapters through
 * YOOtheme\app()->load().
 */

use SeoBridge\Core\Guard;
use SeoBridge\Core\Schema\ThemeSchema;
use SeoBridge\Core\SelectNames;
use SeoBridge\Core\Translations;
use YOOtheme\Builder;
use YOOtheme\Event;
use YOOtheme\Metadata;
use YOOtheme\Translator;
use YOOtheme\View;

use function YOOtheme\app;

return [
    'events' => [
        // After YOOtheme loaded its own language file (0), before it sends the elements (-10) and its texts (-20) to the editor.
        'customizer.init' => [Translations::class => ['@handle', -5]],
    ],

    'extend' => [
        Builder::class => function (Builder $builder): void {
            $builder->addType('seo_bridge', __DIR__ . '/elements/seo_bridge/element.php');
            $builder->addType('seo_schema', __DIR__ . '/elements/seo_schema/element.php');

            // Only when the element types are sent to the editor, which is after YOOtheme loaded the administrator's language.
            Event::on('builder.type', static fn(array $type): array => Guard::run(
                'element types',
                static fn(): array => SelectNames::add($type, static fn(string $text): string => app(Translator::class)->trans($text)),
                $type,
            ));
        },

        View::class => function (View $view): void {
            // Theme breadcrumbs (site setting, WP widget, Joomla breadcrumbs module): the visible
            // trail stays; its JSON-LD, queued in Metadata and printed later, is dropped.
            $view->addLoader(static function (string $name, array $params, callable $next): mixed {
                $html = $next($name, $params);

                Guard::run('breadcrumbs', static function (): void {
                    if (ThemeSchema::suppressBreadcrumbs()) {
                        app(Metadata::class)->del('script:schemaorg-breadcrumb');
                    }
                });

                return $html;
            }, '~theme/templates/breadcrumbs');

            // Builder Breadcrumbs element: same trail, as RDFa attributes in its markup.
            $view->addLoader(static function (string $name, array $params, callable $next): mixed {
                $html = $next($name, $params);

                return Guard::run('breadcrumbs', static fn(): mixed => is_string($html) && ThemeSchema::suppressBreadcrumbs() ? ThemeSchema::stripRdfa($html) : $html, $html);
            }, '*/elements/breadcrumbs/templates/template*');
        },
    ],
];
