<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SeoBridge\WordPress\Hooks;

final class HooksTest extends TestCase
{
    protected function setUp(): void
    {
        FakeHooks::reset();
        ini_set('error_log', '/dev/null');
    }

    public function testAFilterChangesTheValue(): void
    {
        Hooks::filter('title', static fn(mixed $value, mixed ...$more): mixed => [$value, ...$more], 10, 2);
        self::assertSame(['Title', 7], FakeHooks::run('title', 'Title', 7));
    }

    public function testAFaultLeavesTheSeoPluginsValue(): void
    {
        Hooks::filter('title', static fn(mixed $value): mixed => throw new RuntimeException('broken'));
        self::assertSame('Title', FakeHooks::run('title', 'Title'));
        self::assertNull(FakeHooks::run('title', null), 'some plugins hand over null');
    }

    public function testAFaultInAnActionStopsThere(): void
    {
        $seen = [];
        Hooks::action('head', static function (mixed ...$given) use (&$seen): void {
            $seen = $given;
            throw new RuntimeException('broken');
        }, 10, 2);
        FakeHooks::run('head', 'a', 'b');
        self::assertSame(['a', 'b'], $seen);
    }
}
