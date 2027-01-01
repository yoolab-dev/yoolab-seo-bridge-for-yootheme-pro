<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\TestCase;
use SeoBridge\Core\Schema\OpeningHours;

final class OpeningHoursTest extends TestCase
{
    /**
     * @return list<array{list<string>, string, string}>
     */
    private static function flat(string $text): array
    {
        return array_map(static fn(array $s): array => [$s['dayOfWeek'], $s['opens'], $s['closes']], OpeningHours::parse($text));
    }

    public function testWeekRangeAndSingleDay(): void
    {
        self::assertSame([
            [['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], '09:00', '18:00'],
            [['Saturday'], '09:00', '12:00'],
            [['Saturday'], '14:00', '17:00'],
        ], self::flat("Mo-Fr 09:00-18:00\nSa 09:00-12:00, 14:00-17:00"));
    }

    public function testListsWrapAndCase(): void
    {
        self::assertSame([
            [['Monday', 'Wednesday', 'Friday'], '08:00', '12:00'],
            [['Monday', 'Saturday', 'Sunday'], '10:00', '16:00'],
        ], self::flat("mo,WE,fr 08:00-12:00\nSa-Mo 10:00-16:00"));
    }

    public function testClosedAllDayAndOvernight(): void
    {
        self::assertSame([
            [['Sunday'], '00:00', '00:00'],
            [['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], '00:00', '23:59'],
            [['Saturday'], '22:00', '03:00'],
        ], self::flat("Su closed; Mo-Su 24h; Sa 22:00-03:00"));
    }

    public function testSpacedRangesAndOneDigitHours(): void
    {
        self::assertSame([[['Monday', 'Tuesday', 'Wednesday'], '09:00', '18:00']], self::flat('Mo - We 9:00-18:00'));
    }

    public function testBadLinesAreDroppedOthersKept(): void
    {
        self::assertSame([[['Friday'], '09:00', '17:00']], self::flat("Xx 09:00-10:00\nMo 25:00-26:00\nTu 9-5\nWe 10:00-10:00\nMo-Tu-We 09:00-10:00\nFr 09:00-17:00"));
        self::assertSame([], OpeningHours::parse(null));
        self::assertSame('OpeningHoursSpecification', OpeningHours::parse('Mo 09:00-10:00')[0]['@type']);
    }

    public function testCapitalsAndSpacesInsideALine(): void
    {
        $week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        self::assertSame([[['Sunday'], '00:00', '00:00'], [$week, '00:00', '23:59']], self::flat("  SU CLOSED  \n mo-SU 24H "));
        self::assertSame([[['Monday', 'Friday'], '09:00', '18:00']], self::flat('MO,fR 09:00 - 18:00'));
    }

    /** From a day back to itself the long way round: the week has seven days, not eight. */
    public function testARangeThatWrapsTheWholeWeek(): void
    {
        self::assertSame([[['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], '09:00', '10:00']], self::flat('We-Tu 09:00-10:00'));
        self::assertSame([[['Sunday'], '09:00', '10:00']], self::flat('Su-Su 09:00-10:00'));
    }

    public function testAnUnknownDayOnEitherSideDropsTheLine(): void
    {
        self::assertSame([], self::flat("Mo-Xx 09:00-10:00\nXx-Mo 09:00-10:00\nMo,Xx 09:00-10:00"));
    }

    public function testANumberIsNoOpeningHours(): void
    {
        self::assertSame([], OpeningHours::parse(24));
    }
}
