<?php

declare(strict_types=1);

defined('_JEXEC') || defined('ABSPATH') || exit;

/** @var array<string, mixed> $props resolved element props (dynamic sources already applied) */

\SeoBridge\Core\Guard::run('seo_schema', static fn() => \SeoBridge\Core\Collector::collectSchema($props));

// Intentionally no output: the element only feeds the page's structured data.

// end
