<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use Throwable;

/** What the YOOtheme of a test knows and was asked: tests/Support/yootheme.php answers from here. */
final class FakeTheme
{
    /** @var array<string, mixed> YOOtheme's configuration */
    public static array $config = [];

    /** @var list<array{string, array<mixed>}> what the builder was asked to load, with its parameters */
    public static array $loaded = [];

    public static ?Throwable $fault = null;

    public static function reset(): void
    {
        self::$config = self::$loaded = [];
        self::$fault = null;
    }
}
