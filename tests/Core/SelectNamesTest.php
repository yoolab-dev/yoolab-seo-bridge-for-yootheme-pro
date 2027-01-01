<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\TestCase;
use SeoBridge\Core\SelectNames;

final class SelectNamesTest extends TestCase
{
    public function testEverySelectOfTheSchemaElementGetsItsLabelInTheAdministratorsLanguage(): void
    {
        defined('_JEXEC') || define('_JEXEC', 1);
        $type = require dirname(__DIR__, 2) . '/yootheme/elements/seo_schema/element.php';
        self::assertIsArray($type);

        $fields = SelectNames::add($type, static fn(string $text): string => "<{$text}>")['fields'];
        self::assertIsArray($fields);
        $names = [];

        foreach ($fields as $name => $field) {
            if (is_array($field) && ($field['type'] ?? '') === 'select') {
                $names[$name] = is_array($field['attrs'] ?? null) ? ($field['attrs']['aria-label'] ?? null) : null;
            }
        }

        self::assertSame([
            'schema_type' => '<Type>',
            'event_status' => '<Status>',
            'event_attendance' => '<Attendance>',
            'event_offer_availability' => '<Availability>',
            'product_offer_availability' => '<Availability>',
            'product_offer_condition' => '<Item condition>',
            'business_type' => '<Business type>',
        ], $names);
    }

    public function testWhatElseAFieldHasStays(): void
    {
        $select = ['label' => 'Status', 'type' => 'select', 'attrs' => ['class' => 'wide']];
        $text = ['label' => 'Name', 'attrs' => ['rows' => 3]];
        $type = ['name' => 'seo_schema', 'title' => 'Schema', 'fields' => ['event_status' => $select, 'event_name' => $text, 'event_odd' => ['type' => 'select'], 'event_text' => 'x']];
        $named = $type;
        $named['fields']['event_status']['attrs'] = ['aria-label' => 'STATUS', 'class' => 'wide'];

        self::assertSame($named, SelectNames::add($type, strtoupper(...)));
        $type['fields']['event_status']['attrs'] = 'odd';
        $named['fields']['event_status']['attrs'] = ['aria-label' => 'STATUS'];
        self::assertSame($named, SelectNames::add($type, strtoupper(...)));
        self::assertSame(['name' => 'seo_bridge', 'fields' => ['seo_kind' => ['type' => 'select', 'label' => 'Kind', 'attrs' => ['aria-label' => 'KIND']]]], SelectNames::add(['name' => 'seo_bridge', 'fields' => ['seo_kind' => ['type' => 'select', 'label' => 'Kind']]], strtoupper(...)));
    }

    public function testOtherElementsAndYoothemesOwnFieldsStayAsTheyAre(): void
    {
        $select = ['label' => 'Status', 'type' => 'select'];

        foreach ([
            ['name' => 'headline', 'fields' => ['event_status' => $select]],
            ['fields' => ['event_status' => $select]],
            ['name' => 'seo_schema'],
            ['name' => 'seo_schema', 'fields' => 'odd'],
            ['name' => 'seo_schema', 'fields' => ['status' => $select, 'my_event_status' => $select, $select]],
        ] as $type) {
            self::assertSame($type, SelectNames::add($type, strtoupper(...)));
        }
    }
}
