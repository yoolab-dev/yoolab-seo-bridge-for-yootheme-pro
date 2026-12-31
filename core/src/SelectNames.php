<?php

declare(strict_types=1);

namespace SeoBridge\Core;

use Closure;

/**
 * YOOtheme's editor prints a text field with its label as its name, and a select without any: a screen reader says
 * "combo box" and not which one. Each select of our elements gets the label that is printed above it.
 */
final class SelectNames
{
    /**
     * @param array<mixed> $type an element type on its way to the editor; others than ours come back untouched
     * @param Closure(string): string $translate YOOtheme translates a label in the browser, the name of a select it takes as it is
     *
     * @return array<mixed>
     */
    public static function add(array $type, Closure $translate): array
    {
        if (!in_array($type['name'] ?? null, ['seo_bridge', 'seo_schema'], true) || !is_array($type['fields'] ?? null)) {
            return $type;
        }

        foreach ($type['fields'] as $name => $field) {
            // The rest comes from YOOtheme (name, source, status).
            if (is_string($name) && preg_match('/^(schema|event|product|business|video|seo)_/', $name) === 1
                && is_array($field) && ($field['type'] ?? null) === 'select' && is_string($field['label'] ?? null)) {
                $field['attrs'] = ['aria-label' => $translate($field['label'])] + (is_array($field['attrs'] ?? null) ? $field['attrs'] : []);
                $type['fields'][$name] = $field;
            }
        }

        return $type;
    }
}
