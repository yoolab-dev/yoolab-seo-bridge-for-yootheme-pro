<?php

declare(strict_types=1);

// The little of YOOtheme Pro that Plugin asks, for a unit test: what it knows about the page, and a builder that writes down what
// it is given and hands the elements to the collector, as their templates do. Written by hand, no YOOtheme code.

namespace YOOtheme {
    use SeoBridge\Tests\WordPress\FakeTheme;

    interface Config {}

    final class Builder
    {
        /** @param array<mixed> $params */
        public function load(string $data, array $params = []): ?object
        {
            if (FakeTheme::$fault !== null) {
                throw FakeTheme::$fault;
            }

            FakeTheme::$loaded[] = [$data, $params];

            return json_decode($data);
        }

        /** @param array<mixed> $params */
        public function render(mixed $node, array $params = []): string
        {
            foreach (is_array($node) ? $node : [$node] as $one) {
                match ($one->type ?? '') {
                    'seo_bridge' => \SeoBridge\Core\Collector::collect((array) $one->props),
                    'seo_schema' => \SeoBridge\Core\Collector::collectSchema((array) $one->props),
                    default => $this->render($one->children ?? [], $params),
                };
            }

            return '';
        }
    }

    final class Url
    {
        /** @param array<string, mixed> $parameters */
        public static function to(string $path, array $parameters = [], ?bool $secure = null): string
        {
            return ($secure === true ? 'https' : 'http') . "://example.test/{$path}";
        }
    }

    function app(?string $id = null): object
    {
        return $id === Builder::class ? new Builder() : new class implements Config {
            public function get(string $name): mixed
            {
                return FakeTheme::$config[$name] ?? null;
            }
        };
    }
}

namespace YOOtheme\Builder\Wordpress {
    final class PostHelper
    {
        /** The layout YOOtheme keeps in an HTML comment of the post. */
        public static function matchContent(string $content): ?string
        {
            return preg_match('/<!--\s?(\{.*\})\s?-->/s', $content, $found) === 1 ? $found[1] : null;
        }
    }
}
