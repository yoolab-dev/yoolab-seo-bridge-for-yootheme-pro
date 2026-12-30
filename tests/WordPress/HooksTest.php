<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SeoBridge\WordPress\Hooks;

require_once __DIR__ . '/fake-hooks.php';

final class HooksTest extends TestCase
{
    protected function setUp(): void
    {
        FakeSite::reset();
        ini_set('error_log', '/dev/null');
    }

    public function testAFilterChangesTheValue(): void
    {
        Hooks::filter('title', static fn(mixed $value, mixed ...$more): mixed => [$value, ...$more], 10, 2);
        self::assertSame(['Title', 7], (FakeSite::$hooks['title'])('Title', 7));
    }

    public function testAFaultLeavesTheSeoPluginsValue(): void
    {
        Hooks::filter('title', static fn(mixed $value): mixed => throw new RuntimeException('broken'));
        self::assertSame('Title', (FakeSite::$hooks['title'])('Title'));
        self::assertNull((FakeSite::$hooks['title'])(null), 'some plugins hand over null');
    }

    public function testAFaultInAnActionStopsThere(): void
    {
        $seen = [];
        Hooks::action('head', static function (mixed ...$given) use (&$seen): void {
            $seen = $given;
            throw new RuntimeException('broken');
        }, 10, 2);
        (FakeSite::$hooks['head'])('a', 'b');
        self::assertSame(['a', 'b'], $seen);
    }
}
