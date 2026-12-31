<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\TestCase;
use SeoBridge\Core\HeadLayout;
use SeoBridge\Core\LayoutUsage;

final class HeadLayoutTest extends TestCase
{
    private const SEO = ['type' => 'seo_bridge', 'props' => ['seo_title' => 'Title']];

    private const SCHEMA = ['type' => 'seo_schema', 'props' => ['event_name' => 'Event']];

    private const CONDITION = ['query' => ['name' => 'site'], 'props' => ['_condition' => ['name' => 'is_guest', 'filters' => ['condition' => '!']]]];

    /**
     * @param array<string, mixed> $section
     * @param array<string, mixed> $row
     * @param array<string, mixed> $column
     *
     * @return array<string, mixed>
     */
    private static function layout(array $section = [], array $row = [], array $column = []): array
    {
        return ['type' => 'layout', 'version' => '5.0.60', 'children' => [
            ['type' => 'section', 'children' => [['type' => 'row', 'children' => [['type' => 'column', 'children' => [['type' => 'text']]]]]]],
            ['type' => 'section', ...$section, 'children' => [['type' => 'row', ...$row, 'children' => [
                ['type' => 'column', 'children' => [['type' => 'image']]],
                ['type' => 'column', ...$column, 'children' => [['type' => 'text'], self::SEO, self::SCHEMA]],
            ]]]],
        ]];
    }

    public function testKeepsOnlyTheElementsAndWhatContainsThem(): void
    {
        self::assertSame(
            ['type' => 'layout', 'version' => '5.0.60', 'children' => [
                ['type' => 'layout', 'children' => [['type' => 'layout', 'children' => [['type' => 'layout', 'children' => [self::SEO, self::SCHEMA]]]]]],
            ]],
            HeadLayout::from(self::layout()),
        );
    }

    public function testNothingInsideADisabledSectionRowOrColumn(): void
    {
        $disabled = ['props' => ['status' => 'disabled']];

        self::assertNull(HeadLayout::from(self::layout(section: $disabled)));
        self::assertNull(HeadLayout::from(self::layout(row: $disabled)));
        self::assertNull(HeadLayout::from(self::layout(column: $disabled)));
    }

    public function testADisabledElementIsLeftOutAndItsNeighbourStays(): void
    {
        $layout = ['type' => 'layout', 'children' => [['type' => 'seo_bridge', 'props' => ['status' => 'disabled', 'seo_title' => 'Off']], self::SCHEMA]];

        self::assertSame([self::SCHEMA], HeadLayout::from($layout)['children'] ?? null);
    }

    public function testKeepsTheConditionsOfEveryContainer(): void
    {
        $head = HeadLayout::from(self::layout(['source' => self::CONDITION], ['source' => self::CONDITION], ['source' => self::CONDITION]));

        for ($i = 0; $i < 3; $i++) {
            $head = is_array($head) && is_array($head['children'] ?? null) ? $head['children'][0] ?? null : null;
            self::assertSame(self::CONDITION, is_array($head) ? $head['source'] ?? null : null);
        }
    }

    public function testTheAdminScreensStillListADisabledElement(): void
    {
        $usage = LayoutUsage::summarize(self::layout(['props' => ['status' => 'disabled']]));

        self::assertSame([1, 1], [$usage['seo_bridge'], $usage['seo_schema']]);
    }

    public function testToleratesMalformedStorage(): void
    {
        self::assertNull(HeadLayout::from([]));
        self::assertNull(HeadLayout::from(['type' => 'layout', 'children' => 'x']));
        self::assertNull(HeadLayout::from(['type' => 'layout', 'children' => ['x', ['children' => null]]]));
    }

    /** YOOtheme fails on this leftover when no real row is around the element. */
    public function testALeftoverDisplayOptionOfTheElementIsRemoved(): void
    {
        $element = ['type' => 'seo_bridge', 'props' => ['seo_title' => 'Title', 'container_padding_remove' => true]];

        self::assertSame(self::SEO, HeadLayout::from($element));
        self::assertSame(['type' => 'seo_schema'], HeadLayout::from(['type' => 'seo_schema']));
    }
}
