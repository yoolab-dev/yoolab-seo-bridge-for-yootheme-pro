<?php

declare(strict_types=1);

// Stand-ins for the WordPress functions Hooks and Updates call, answering from FakeSite. Same trick as fake-query.php:
// PHP looks a function up in the caller's namespace first.

namespace SeoBridge\Tests\WordPress {
    use WP_Error;

    if (!class_exists(WP_Error::class, false)) {
        require_once dirname(__DIR__, 2) . '/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php';
    }

    final class FakeSite
    {
        /** @var array<string, callable> */
        public static array $hooks = [];

        /** @var list<array{string, array<string, mixed>}> */
        public static array $requests = [];

        /** @var array{code: int, body: string}|WP_Error */
        public static array|WP_Error $response = ['code' => 0, 'body' => ''];

        public static mixed $transient = false;

        public static string|WP_Error $download = '';

        public static mixed $agent = null;

        public static function reset(): void
        {
            self::$hooks = self::$requests = [];
            self::$response = ['code' => 0, 'body' => ''];
            self::$transient = false;
            self::$download = '';
            self::$agent = null;
        }
    }
}

namespace SeoBridge\WordPress {
    use SeoBridge\Tests\WordPress\FakeSite;
    use WP_Error;

    function add_filter(string $hook, callable $callback, int $priority = 10, int $arguments = 1): true
    {
        FakeSite::$hooks[$hook] = $callback;

        return true;
    }

    function add_action(string $hook, callable $callback, int $priority = 10, int $arguments = 1): true
    {
        return add_filter($hook, $callback, $priority, $arguments);
    }

    function remove_filter(string $hook, callable $callback, int $priority = 10): bool
    {
        unset(FakeSite::$hooks[$hook]);

        return true;
    }

    /**
     * @param array<string, mixed> $args
     * @return array{code: int, body: string}|WP_Error
     */
    function wp_safe_remote_get(string $url, array $args = []): array|WP_Error
    {
        FakeSite::$requests[] = [$url, $args];

        return FakeSite::$response;
    }

    /** @param array{code: int, body: string}|WP_Error $response */
    function wp_remote_retrieve_response_code(array|WP_Error $response): int|string
    {
        return is_array($response) ? $response['code'] : '';
    }

    /** @param array{code: int, body: string}|WP_Error $response */
    function wp_remote_retrieve_body(array|WP_Error $response): string
    {
        return is_array($response) ? $response['body'] : '';
    }

    function get_site_transient(string $name): mixed
    {
        return FakeSite::$transient;
    }

    function download_url(string $url, int $timeout = 300): string|WP_Error
    {
        FakeSite::$agent = isset(FakeSite::$hooks['http_headers_useragent']) ? (FakeSite::$hooks['http_headers_useragent'])() : 'default';

        return FakeSite::$download;
    }

    function wp_delete_file(string $file): bool
    {
        return unlink($file);
    }

    function esc_url(string $url): string
    {
        return htmlspecialchars($url, ENT_QUOTES);
    }
}
