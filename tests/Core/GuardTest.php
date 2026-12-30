<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use Closure;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SeoBridge\Core\Guard;
use TypeError;

final class GuardTest extends TestCase
{
    private string $log = '';

    protected function setUp(): void
    {
        $this->log = (string) tempnam(sys_get_temp_dir(), 'seobridge');
        ini_set('error_log', $this->log);
    }

    protected function tearDown(): void
    {
        unlink($this->log);
    }

    public function testReturnsTheResultAndLogsNothing(): void
    {
        self::assertSame('new', Guard::run('head', static fn(): string => 'new', 'old'));
        self::assertSame('', file_get_contents($this->log));
    }

    /** @param class-string $class */
    #[DataProvider('faults')]
    public function testReturnsTheFallbackAndLogsOneLine(Closure $fault, string $class): void
    {
        self::assertSame('old', Guard::run('head', $fault, 'old'));

        $line = (string) file_get_contents($this->log);
        self::assertSame(1, substr_count($line, "\n"));
        $fields = json_decode(substr($line, (int) strpos($line, '{')), true);
        self::assertIsArray($fields);
        self::assertSame(['failed', 'error', 'head', $class], [$fields['event'], $fields['level'], $fields['where'], $fields['error']]);
        self::assertIsString($fields['at']);
        self::assertStringStartsWith('GuardTest.php:', $fields['at']);
    }

    /** @return iterable<string, array{Closure, class-string}> */
    public static function faults(): iterable
    {
        yield 'an exception' => [static fn() => throw new RuntimeException('database is gone'), RuntimeException::class];
        yield 'a type error' => [static fn() => (static fn(int $n): int => $n)('x'), TypeError::class]; // @phpstan-ignore argument.type
        yield 'a long message that is not UTF-8' => [static fn() => throw new LogicException(str_repeat("\xff\n", 400)), LogicException::class];
    }
}
