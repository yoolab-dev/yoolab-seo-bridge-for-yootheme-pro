<?php

declare(strict_types=1);

defined('_JEXEC') || defined('ABSPATH') || exit;

/** @var array<string, mixed> $props resolved element props (dynamic sources already applied) */

\SeoBridge\Core\Guard::run('seo_bridge', static fn() => \SeoBridge\Core\Collector::collect($props));

// Intentionally no output: the element only feeds the page head.

// end
