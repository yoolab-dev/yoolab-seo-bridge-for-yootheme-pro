<?php

declare(strict_types=1);

namespace SeoBridge\Tests\Core;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SeoBridge\Core\Translations;
use YOOtheme\Translator;

/** Every text has its three translations: a new one without them fails here. */
final class TranslationsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../';

    private const LANGUAGES = ['pt_BR', 'es_ES', 'de_DE'];

    /** YOOtheme has these words in its own language files, and its keys are global: it translates them, or leaves them English. */
    private const YOOTHEME_WORDS = ['Title', 'Description', 'Content', 'Type', 'Video', 'Image', 'Status', 'Country', 'URL', 'Telephone', 'Thumbnail'];

    private const INI = self::ROOT . 'joomla/plg_system_seobridge/language/';

    private const PO = self::ROOT . 'wordpress/languages/yoolab-seo-bridge-for-yootheme-pro-';

    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__) . '/Support/translator.php';
        defined('_JEXEC') || define('_JEXEC', 1);
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function locales(): iterable
    {
        foreach ([
            'pt_BR' => 'pt_BR', 'pt-BR' => 'pt_BR', 'pt_PT' => 'pt_BR', 'pt' => 'pt_BR', 'pt_PT_ao90' => 'pt_BR',
            'es_ES' => 'es_ES', 'es_MX' => 'es_ES', 'es-419' => 'es_ES',
            'de_DE' => 'de_DE', 'de_AT' => 'de_DE', 'de_DE_formal' => 'de_DE', 'de_CH_informal' => 'de_DE',
            'en_US' => null, 'nl_NL' => null, '' => null, 'PT' => null, '*' => null,
            '../pt' => null, 'pt/../../pt_BR' => null, "pt_BR\n" => null, "pt_BR\0" => null,
        ] as $locale => $file) {
            yield (string) json_encode($locale) => [$locale, $file];
        }
    }

    #[DataProvider('locales')]
    public function testTheLanguageFileIsTheExactOneOrAnotherRegionOfTheLanguage(string $locale, ?string $expected): void
    {
        $file = Translations::file($locale);

        self::assertSame($expected, $file === null ? null : basename($file, '.json'));
    }

    public function testTheEditorGetsOurTextsInItsLanguageAndNothingInAnotherOne(): void
    {
        $translator = self::translator('es_MX');
        (new Translations($translator))->handle();
        self::assertSame('Evento', $translator->trans('Event'));
        self::assertSame('Something else', $translator->trans('Something else'));

        $translator = self::translator('en_GB');
        (new Translations($translator))->handle();
        self::assertSame('Event', $translator->trans('Event'));
    }

    public function testAMissingOrDamagedFileNeverReachesYootheme(): void
    {
        $folder = sys_get_temp_dir() . '/seobridge-' . bin2hex(random_bytes(6));
        $translator = self::translator('pt_BR');
        Translations::add($translator, $folder);
        self::assertSame('Event', $translator->trans('Event'));

        mkdir($folder);

        try {
            foreach (['', '{"Event": "Eve', '"Evento"', 'null', '{"Event": ["Evento"]}'] as $damaged) {
                file_put_contents($folder . '/pt_BR.json', $damaged);

                try {
                    Translations::add($translator, $folder);
                    self::fail("Accepted: {$damaged}");
                } catch (RuntimeException $e) { // Guard writes it to the log
                    self::assertSame('Damaged language file: pt_BR.json', $e->getMessage());
                }

                self::assertSame('Event', $translator->trans('Event'));
            }
        } finally {
            unlink($folder . '/pt_BR.json');
            rmdir($folder);
        }
    }

    public function testTheElementsHaveEveryTextInEveryLanguage(): void
    {
        $own = [];

        foreach (['seo_bridge', 'seo_schema'] as $name) {
            $type = require self::ROOT . "yootheme/elements/{$name}/element.php";
            self::assertIsArray($type);
            array_push($own, ...self::texts($type['fields'] ?? null), ...self::texts(['tabs' => $type['fieldset'] ?? null]));
        }

        $own = array_values(array_diff(array_unique($own), self::YOOTHEME_WORDS));
        self::assertGreaterThan(100, count($own));

        foreach (self::LANGUAGES as $language) {
            $texts = json_decode((string) file_get_contents(self::ROOT . "yootheme/languages/{$language}.json"), true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($texts);
            self::assertSameTexts($own, $texts, $language);
        }
    }

    public function testWordpressHasEveryTextInEveryLanguageInTheFileItReads(): void
    {
        $entry = (string) file_get_contents(self::ROOT . 'wordpress/yoolab-seo-bridge-for-yootheme-pro.php');
        self::assertStringContainsString("* Domain Path:       /languages\n", $entry);
        self::assertSame(1, preg_match('/^ \* Description: +(.+)$/m', $entry, $description));
        $own = [$description[1] ?? ''];

        foreach ([...(glob(self::ROOT . 'wordpress/*.php') ?: []), ...(glob(self::ROOT . 'wordpress/src/{,*/}*.php', GLOB_BRACE) ?: [])] as $file) {
            preg_match_all("/\\b(?:esc_html|esc_attr)?_(?:_|e)\\(\\s*'((?:[^'\\\\]|\\\\.)*+)'/", (string) file_get_contents($file), $match);
            array_push($own, ...array_map(stripslashes(...), $match[1]));
        }

        $own = array_values(array_unique($own));
        self::assertGreaterThan(40, count($own));

        foreach (self::LANGUAGES as $language) {
            $texts = self::mo(self::PO . $language . '.mo');
            unset($texts['']);
            self::assertSameTexts($own, $texts, $language);

            $source = self::po(self::PO . $language . '.po');
            ksort($source);
            ksort($texts);
            self::assertSame($source, $texts, "{$language}: the .mo is not built from the .po");
        }
    }

    public function testJoomlaHasEveryTextInEveryLanguage(): void
    {
        foreach (['plg_system_seobridge.ini', 'plg_system_seobridge.sys.ini'] as $name) {
            $english = self::ini(self::INI . 'en-GB/' . $name);

            foreach (self::LANGUAGES as $language) {
                $texts = self::ini(self::INI . str_replace('_', '-', $language) . '/' . $name);
                self::assertSame(array_keys($english), array_keys($texts), "{$language}: {$name}");

                foreach ($texts as $key => $text) {
                    self::assertTranslated($english[$key], $text, "{$language}: {$key}");
                }
            }
        }
    }

    public function testJoomlaKnowsEveryKeyTheCodeNames(): void
    {
        $plugin = self::ini(self::INI . 'en-GB/plg_system_seobridge.ini');
        $code = '';

        foreach (glob(self::ROOT . 'joomla/plg_system_seobridge/src/*/*.php') ?: [] as $file) {
            $code .= file_get_contents($file);
        }

        preg_match_all("/'(PLG_SYSTEM_SEOBRIDGE_[A-Z0-9_]+)'/", $code, $match);
        self::assertNotSame([], $match[1]);
        self::assertSame([], array_values(array_diff($match[1], array_keys($plugin))));

        // The installer script has the English text too, for when Joomla does not find the file.
        $installer = self::ini(self::INI . 'en-GB/plg_system_seobridge.sys.ini');
        preg_match_all("/text\\('(\\w+)', '([^']+)'/", (string) file_get_contents(self::ROOT . 'joomla/plg_system_seobridge/script.php'), $match, PREG_SET_ORDER);
        self::assertCount(4, $match);

        foreach ($match as [, $key, $text]) {
            self::assertSame($text, $installer[$key] ?? null);
        }
    }

    /**
     * What the editor prints of fields and tabs: labels, descriptions, the text next to a checkbox, choices, tab titles.
     *
     * @return list<string>
     */
    private static function texts(mixed $part): array
    {
        $texts = [];

        foreach (is_array($part) ? $part : [] as $key => $value) {
            if (in_array($key, ['label', 'description', 'text', 'title'], true) && is_string($value)) {
                $texts[] = $value;
            } elseif ($key === 'options' && is_array($value)) {
                array_push($texts, ...array_map(strval(...), array_keys($value)));
            } else {
                array_push($texts, ...self::texts($value));
            }
        }

        return array_values(array_filter($texts, static fn(string $text): bool => $text !== ''));
    }

    /**
     * @param list<string> $english
     * @param array<mixed> $texts
     */
    private static function assertSameTexts(array $english, array $texts, string $language): void
    {
        self::assertSame([], array_values(array_diff($english, array_keys($texts))), "{$language}: without a translation");
        self::assertSame([], array_values(array_diff(array_keys($texts), $english)), "{$language}: no longer in the code");

        foreach ($texts as $key => $text) {
            self::assertTranslated((string) $key, $text, "{$language}: {$key}");
        }
    }

    private static function assertTranslated(string $english, mixed $text, string $where): void
    {
        self::assertIsString($text, $where);
        self::assertNotSame('', trim($text), $where);
        $placeholders = static function (string $text): array {
            preg_match_all('/%(?:\d+\$)?[a-z]/', $text, $match);
            sort($match[0]);

            return $match[0];
        };
        self::assertSame($placeholders($english), $placeholders($text), $where);
    }

    /** @return array<string, string> */
    private static function ini(string $file): array
    {
        $texts = [];

        foreach (parse_ini_file($file, false, INI_SCANNER_RAW) ?: [] as $key => $text) {
            self::assertIsString($text);
            $texts[(string) $key] = $text;
        }

        self::assertNotSame([], $texts, $file);

        return $texts;
    }

    /** @return array<string, string> */
    private static function po(string $file): array
    {
        preg_match_all('/^msgid (".+")\nmsgstr (".*")$/m', (string) file_get_contents($file), $match, PREG_SET_ORDER);
        $texts = [];

        foreach ($match as [, $english, $text]) {
            $texts[self::decoded($english)] = self::decoded($text);
        }

        unset($texts['']);

        return $texts;
    }

    private static function decoded(string $quoted): string
    {
        $text = json_decode($quoted, true, 2, JSON_THROW_ON_ERROR);
        self::assertIsString($text);

        return $text;
    }

    /**
     * A .mo file: a table of lengths and offsets for the English texts, one for the translations.
     *
     * @return array<string, string>
     */
    private static function mo(string $file): array
    {
        $mo = (string) file_get_contents($file);
        $number = static function (int $at) use ($mo): int {
            $value = unpack('V', $mo, $at);
            $value = $value === false ? null : $value[1] ?? null;
            self::assertIsInt($value);

            return $value;
        };
        $text = static fn(int $table, int $i): string => substr($mo, $number($table + 8 * $i + 4), $number($table + 8 * $i));
        $texts = [];

        for ($i = 0, $count = $number(8); $i < $count; $i++) {
            $texts[$text($number(12), $i)] = $text($number(16), $i);
        }

        return $texts;
    }

    private static function translator(string $locale): Translator
    {
        return new class ($locale) implements Translator {
            /** @var array<mixed> */
            private array $texts = [];

            public function __construct(private readonly string $locale) {}

            public function trans(string $id, array $parameters = [], ?string $locale = null): string
            {
                return is_string($this->texts[$id] ?? null) ? $this->texts[$id] : $id;
            }

            public function getLocale(): string
            {
                return $this->locale;
            }

            public function addResource(mixed $resource, ?string $locale = null): self
            {
                $texts = is_string($resource) ? json_decode((string) file_get_contents($resource), true) : null;
                $this->texts = is_array($texts) ? $texts : [];

                return $this;
            }
        };
    }
}
