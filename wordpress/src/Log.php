<?php

declare(strict_types=1);

namespace SeoBridge\WordPress;

/** One structured line (event=… key=value) per failure, in the site's PHP error log. */
final class Log
{
    public static function write(string $line): void
    {
        // Operational log of failures, not debug output.
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log($line);
    }
}
