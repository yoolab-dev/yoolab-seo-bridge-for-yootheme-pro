<?php

declare(strict_types=1);

namespace SeoBridge\Core;

/**
 * A layout reduced to the bridge's elements and the sections, rows and columns around them. The head
 * is built before the page renders; rendering this instead of the elements alone lets YOOtheme apply
 * the containers' conditions, so what the page hides stays out of the head too.
 */
final class HeadLayout
{
    /**
     * Containers become plain "layout" nodes: these only render their children, where a section would
     * also set the page's header options. Their props and source stay, because conditions live there.
     *
     * @param array<mixed> $node
     *
     * @return ?array<mixed> null when the layout has no enabled element of the bridge
     */
    public static function from(array $node): ?array
    {
        $props = is_array($node['props'] ?? null) ? $node['props'] : [];

        if (($props['status'] ?? '') === 'disabled') {
            return null;
        }

        if (in_array($node['type'] ?? null, LayoutUsage::TYPES, true)) {
            // Without a real row around it, YOOtheme fails on this display option (a leftover of an
            // element that was turned into ours).
            unset($props['container_padding_remove']);

            return isset($node['props']) ? array_replace($node, ['props' => $props]) : $node;
        }

        $children = [];

        foreach (is_array($node['children'] ?? null) ? $node['children'] : [] as $child) {
            $child = is_array($child) ? self::from($child) : null;

            if ($child !== null) {
                $children[] = $child;
            }
        }

        return $children === [] ? null : array_replace($node, ['type' => 'layout', 'children' => $children]);
    }
}
