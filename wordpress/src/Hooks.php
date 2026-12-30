<?php

declare(strict_types=1);

namespace SeoBridge\WordPress;

use SeoBridge\Core\Guard;

/**
 * WordPress hooks that survive a fault of ours: the filter then returns the value as it came, so the page
 * keeps what the SEO plugin made; the action does nothing.
 */
final class Hooks
{
    /** @param callable(mixed, mixed...): mixed $change */
    public static function filter(string $name, callable $change, int $priority = 10, int $arguments = 1): void
    {
        add_filter($name, static fn(mixed $value = null, mixed ...$more): mixed => Guard::run($name, static fn(): mixed => $change($value, ...$more), $value), $priority, $arguments);
    }

    public static function action(string $name, callable $run, int $priority = 10, int $arguments = 1): void
    {
        add_action($name, static function (mixed ...$given) use ($name, $run): void {
            Guard::run($name, static fn(): mixed => $run(...$given));
        }, $priority, $arguments);
    }
}
