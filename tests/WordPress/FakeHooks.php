<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use ArrayAccess;
use LogicException;

require_once dirname(__DIR__) . '/Support/wordpress.php';

/**
 * What was registered with WordPress, and a way to let WordPress call it. The doubles of add_filter() write into
 * $GLOBALS['wp_test']['filters'][$hook]; this object stands there and keeps every callback of a hook, not the last one only.
 *
 * @implements ArrayAccess<string, callable>
 */
final class FakeHooks implements ArrayAccess
{
    /** @var array<string, non-empty-list<callable>> in the order they were registered */
    private array $all = [];

    public static function reset(): void
    {
        $GLOBALS['wp_test'] = ['filters' => new self()];
    }

    /** The last callback of a filter. */
    public static function run(string $name, mixed ...$given): mixed
    {
        $callbacks = self::callbacks($name);

        return $callbacks === [] ? throw new LogicException("Nothing on {$name}") : $callbacks[array_key_last($callbacks)](...$given);
    }

    /** Every callback of an action. */
    public static function runAll(string $name): void
    {
        foreach (self::callbacks($name) as $callback) {
            $callback();
        }
    }

    public static function has(string $name): bool
    {
        return self::callbacks($name) !== [];
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->all[$offset]);
    }

    public function offsetGet(mixed $offset): ?callable
    {
        return isset($this->all[$offset]) ? $this->all[$offset][array_key_last($this->all[$offset])] : null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->all[$offset ?? throw new LogicException('A hook has a name')][] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->all[$offset]);
    }

    /** @return list<callable> */
    private static function callbacks(string $name): array
    {
        $test = $GLOBALS['wp_test'] ?? null;
        $hooks = is_array($test) ? $test['filters'] ?? null : null;

        return $hooks instanceof self ? $hooks->all[$name] ?? [] : throw new LogicException('Call reset() first');
    }
}
