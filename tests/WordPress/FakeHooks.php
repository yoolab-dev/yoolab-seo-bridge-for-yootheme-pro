<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use LogicException;

require_once dirname(__DIR__) . '/Support/wordpress.php';

/** What was registered with WordPress, and a way to let WordPress call it. */
final class FakeHooks
{
    public static function reset(): void
    {
        $GLOBALS['wp_test'] = [];
    }

    public static function run(string $name, mixed ...$given): mixed
    {
        $all = $GLOBALS['wp_test'] ?? null;
        $hooks = is_array($all) ? $all['filters'] ?? null : null;
        $callback = is_array($hooks) ? $hooks[$name] ?? null : null;

        return is_callable($callback) ? $callback(...$given) : throw new LogicException("Nothing on {$name}");
    }

    public static function has(string $name): bool
    {
        $all = $GLOBALS['wp_test'] ?? null;

        return is_array($all) && is_array($all['filters'] ?? null) && isset($all['filters'][$name]);
    }
}
