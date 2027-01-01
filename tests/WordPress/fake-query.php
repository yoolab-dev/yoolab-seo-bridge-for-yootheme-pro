<?php

declare(strict_types=1);

// Stand-ins for the WordPress functions Plugin::post() asks. PHP looks a function up in the caller's
// namespace first, so these answer instead of WordPress; the WP_Post class is the one of tests/Support.

namespace SeoBridge\Tests\WordPress {
    use WP_Post;
    use WP_Post_Type;
    use WP_Term;
    use WP_User;

    require_once dirname(__DIR__) . '/Support/wordpress.php';

    final class FakeQuery
    {
        public static WP_Term|WP_Post_Type|WP_Post|WP_User|null $object = null;

        public static bool $singular = false;

        public static bool $home = false;

        public static bool $canRead = false;

        public static string $meta = '';

        /** The visitor typed the password of the page. */
        public static bool $passwordTyped = false;

        public static function reset(): void
        {
            self::$object = null;
            self::$singular = self::$home = self::$canRead = self::$passwordTyped = false;
            self::$meta = '';
        }
    }
}

namespace SeoBridge\WordPress {
    use SeoBridge\Tests\WordPress\FakeQuery;
    use WP_Post;
    use WP_Post_Type;
    use WP_Term;
    use WP_User;

    // Same signatures as WordPress: static analysis of the plugin reads these too.

    function get_queried_object(): WP_Term|WP_Post_Type|WP_Post|WP_User|null
    {
        return FakeQuery::$object;
    }

    function is_singular(): bool
    {
        return FakeQuery::$singular;
    }

    function is_home(): bool
    {
        return FakeQuery::$home;
    }

    function is_post_publicly_viewable(WP_Post $post): bool
    {
        return $post->post_status === 'publish';
    }

    function post_password_required(int|WP_Post|null $post = null): bool
    {
        // Without the post WordPress takes the global one, which is another one on the posts page.
        return !$post instanceof WP_Post || $post->post_password !== '' && !FakeQuery::$passwordTyped;
    }

    function is_ssl(): bool
    {
        return true;
    }

    function wp_unslash(string $value): string
    {
        return stripslashes($value);
    }

    function sanitize_url(string $url): string
    {
        return $url;
    }

    function wp_timezone(): \DateTimeZone
    {
        return new \DateTimeZone('America/Sao_Paulo');
    }

    function get_permalink(int|WP_Post $post = 0, bool $leavename = false): string|false
    {
        return FakeQuery::$object instanceof WP_Post ? 'https://example.test/page/' : false;
    }

    function home_url(string $path = ''): string
    {
        return 'https://example.test/blog' . $path;
    }

    /** @return array{scheme?: string, host?: string, port?: int} */
    function wp_parse_url(string $url): array
    {
        return parse_url($url) ?: [];
    }

    function esc_attr(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES);
    }

    /** @param array<string, string|bool> $attributes */
    function wp_print_inline_script_tag(string $data, array $attributes = []): void
    {
        echo '<script';

        foreach ($attributes as $name => $value) {
            echo ' ', $name, '="', is_string($value) ? $value : '', '"';
        }

        echo '>', $data, '</script>';
    }

    function current_user_can(string $capability, mixed ...$args): bool
    {
        return $capability === 'read_post' && FakeQuery::$object instanceof WP_Post && $args === [FakeQuery::$object->ID] && FakeQuery::$canRead;
    }

    function get_post_meta(int $id, string $key = '', bool $single = false): mixed
    {
        return $single && FakeQuery::$object instanceof WP_Post && $id === FakeQuery::$object->ID && $key !== '' ? FakeQuery::$meta : '';
    }

    function get_term_meta(int $id, string $key = '', bool $single = false): mixed
    {
        return $single && FakeQuery::$object instanceof WP_Term && $id === FakeQuery::$object->term_id && $key !== '' ? FakeQuery::$meta : '';
    }
}
