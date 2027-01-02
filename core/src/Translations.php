<?php

declare(strict_types=1);

namespace SeoBridge\Core;

use RuntimeException;
use YOOtheme\Translator;

/**
 * The texts of our elements in the administrator's language: one JSON file per language in yootheme/languages/, keyed by the
 * English text, the format of YOOtheme's own files. YOOtheme's keys are global, so the files hold only texts YOOtheme does
 * not have itself. Without a file, or with a damaged one, the texts stay English.
 */
final class Translations
{
    public function __construct(private readonly Translator $translator) {}

    /** `customizer.init` */
    public function handle(): void
    {
        Guard::run('translations', fn() => self::add($this->translator));
    }

    /** The exact language, else another region of it (pt_PT uses pt_BR), else null: English. */
    public static function file(string $locale, ?string $folder = null): ?string
    {
        // The language code becomes part of a path.
        if (preg_match('/^([a-z]{2,3})(?:[_-][A-Za-z0-9]+)*$/D', $locale, $match) !== 1) {
            return null;
        }

        $folder ??= dirname(__DIR__, 2) . '/yootheme/languages';
        $exact = $folder . '/' . str_replace('-', '_', $locale) . '.json';

        return is_file($exact) ? $exact : (glob("{$folder}/{$match[1]}_*.json") ?: [null])[0];
    }

    /** @param ?string $folder another one than the plugin's own, for the tests */
    public static function add(Translator $translator, ?string $folder = null): void
    {
        $file = self::file($translator->getLocale(), $folder);

        if ($file === null) {
            return;
        }

        // YOOtheme merges what the file holds without a look: a damaged one would break the whole customizer.
        $texts = json_decode((string) file_get_contents($file), true);

        if (!is_array($texts) || !array_all($texts, static fn(mixed $text): bool => is_string($text))) {
            throw new RuntimeException('Damaged language file: ' . basename($file));
        }

        $translator->addResource($file);
    }
}
