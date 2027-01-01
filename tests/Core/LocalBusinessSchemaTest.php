<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SeoBridge\Core\Schema\LocalBusinessSchema;

final class LocalBusinessSchemaTest extends TestCase
{
    private const PAGE = 'https://example.test/contact/';

    /**
     * @param array<string, mixed> $props
     *
     * @return ?array<string, mixed>
     */
    private static function node(array $props): ?array
    {
        return LocalBusinessSchema::fromProps($props, self::PAGE, 1, static fn(string $p): string => 'https://example.test/' . ltrim($p, '/'));
    }

    /** @return array<string, mixed> */
    private static function minimal(): array
    {
        return ['business_name' => 'Corner Bakery', 'business_locality' => 'Curitiba'];
    }

    public function testMinimalBusiness(): void
    {
        self::assertSame([
            '@type' => 'LocalBusiness',
            '@id' => self::PAGE . '#localbusiness',
            'name' => 'Corner Bakery',
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Curitiba'],
            'url' => self::PAGE,
        ], self::node(self::minimal()));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function incomplete(): iterable
    {
        yield 'no name' => [['business_name' => '']];
        yield 'no street nor city' => [['business_locality' => '', 'business_country' => 'BR']];
    }

    /** @param array<string, mixed> $override */
    #[DataProvider('incomplete')]
    public function testRequiredFieldsMissingGiveNoNode(array $override): void
    {
        self::assertNull(self::node($override + self::minimal()));
    }

    public function testOptionalFields(): void
    {
        $node = self::node([
            'business_type' => 'Bakery',
            'business_street' => 'Rua XV, 100',
            'business_postal_code' => '80000-000',
            'business_country' => 'BR',
            'business_description' => '<p>Fresh <b>bread</b>.</p>',
            'business_image' => 'images/shop.jpg',
            'business_url' => 'https://example.test/bakery',
            'business_telephone' => '+55 41 3333-4444',
            'business_price_range' => '$$',
            'business_latitude' => '-25,428954',
            'business_longitude' => '-49.273251',
            'business_hours' => "Mo-Fr 07:00-19:00\nSu closed",
            'business_menu' => '/menu',
            'business_cuisine' => 'Brazilian',
        ] + self::minimal());

        self::assertSame('Bakery', $node['@type'] ?? null);
        self::assertSame('Fresh bread.', $node['description'] ?? null);
        self::assertSame(['https://example.test/images/shop.jpg'], $node['image'] ?? null);
        self::assertSame('https://example.test/bakery', $node['url'] ?? null);
        self::assertSame('+55 41 3333-4444', $node['telephone'] ?? null);
        self::assertSame('$$', $node['priceRange'] ?? null);
        self::assertSame(['@type' => 'GeoCoordinates', 'latitude' => -25.428954, 'longitude' => -49.273251], $node['geo'] ?? null);
        self::assertCount(2, is_array($node['openingHoursSpecification'] ?? null) ? $node['openingHoursSpecification'] : []);
        self::assertSame('https://example.test/menu', $node['menu'] ?? null);
        self::assertSame('Brazilian', $node['servesCuisine'] ?? null);
    }

    public function testBadOptionalValuesAreDropped(): void
    {
        $node = self::node([
            'business_type' => 'Spaceport',
            'business_telephone' => 'call us',
            'business_price_range' => str_repeat('$', 100),
            'business_latitude' => '-25.4289',
            'business_longitude' => '-49.273251',
            'business_hours' => 'whenever',
        ] + self::minimal());

        self::assertNotNull($node);
        self::assertSame('LocalBusiness', $node['@type']);
        self::assertSame(['@type', '@id', 'name', 'address', 'url'], array_keys($node));
    }

    public function testOutOfRangeCoordinatesAreDropped(): void
    {
        $node = self::node(['business_latitude' => '91.00000', 'business_longitude' => '10.00000'] + self::minimal());

        self::assertArrayNotHasKey('geo', $node ?? []);
    }

    public function testTheFirstBusinessHasNoNumberAndTheSecondHas(): void
    {
        self::assertSame(self::PAGE . '#localbusiness', LocalBusinessSchema::fromProps(self::minimal(), self::PAGE)['@id'] ?? null);
        self::assertSame(self::PAGE . '#localbusiness-2', LocalBusinessSchema::fromProps(self::minimal(), self::PAGE, 2)['@id'] ?? null);
    }

    public function testTheWholeAddressIsKept(): void
    {
        $address = self::node([
            'business_name' => 'Corner Bakery',
            'business_street' => '1 Main Street',
            'business_postal_code' => '80000-000',
            'business_region' => 'PR',
            'business_country' => 'BR',
        ])['address'] ?? null;

        self::assertSame(['@type' => 'PostalAddress', 'streetAddress' => '1 Main Street', 'postalCode' => '80000-000', 'addressRegion' => 'PR', 'addressCountry' => 'BR'], $address);
    }

    public function testNoNameOrOnlyACountryGivesNoNode(): void
    {
        self::assertNull(self::node(['business_locality' => 'Curitiba']));
        self::assertNull(self::node(['business_name' => 'Corner Bakery', 'business_country' => 'BR']));
        self::assertArrayNotHasKey('telephone', self::node(self::minimal()) ?? []);
    }

    public function testLimitsOfTheTexts(): void
    {
        foreach ([5000, 5001] as $typed) {
            $description = self::node(['business_description' => str_repeat('a', $typed)] + self::minimal())['description'] ?? null;
            self::assertIsString($description);
            self::assertSame(5000, mb_strlen($description));
        }

        // Google ignores a price range of 100 characters or more.
        self::assertSame(str_repeat('$', 99), self::node(['business_price_range' => str_repeat('$', 99)] + self::minimal())['priceRange'] ?? null);
        self::assertArrayNotHasKey('priceRange', self::node(['business_price_range' => str_repeat('$', 100)] + self::minimal()) ?? []);
    }

    public function testCoordinatesUpToThePolesAndTheDateLine(): void
    {
        $geo = static fn(mixed $lat, mixed $lng): mixed => self::node(['business_latitude' => $lat, 'business_longitude' => $lng] + self::minimal())['geo'] ?? null;

        self::assertSame(['@type' => 'GeoCoordinates', 'latitude' => 90.0, 'longitude' => -180.0], $geo('90.00000', ' -180,00000 '));
        self::assertSame(['@type' => 'GeoCoordinates', 'latitude' => -25.42951, 'longitude' => -49.27125], $geo(-25.42951, -49.27125));
        self::assertNull($geo('90.00001', '10.00000'));
        self::assertNull($geo('10.00000', '180.00001'));
        self::assertNull($geo('10.00000', null));
    }
}
