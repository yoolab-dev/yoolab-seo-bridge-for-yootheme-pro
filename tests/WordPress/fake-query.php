<?php

declare(strict_types=1);

// Stand-ins for the WordPress functions Plugin::post() asks. PHP looks a function up in the caller's
// namespace first, so these answer instead of WordPress; the WP_Post class comes from the stubs package.

namespace SeoBridge\Tests\WordPress {
    use WP_Post;
    use WP_Post_Type;
    use WP_Term;
    use WP_User;

    if (!class_exists(WP_Post::class, false)) {
        require_once dirname(__DIR__, 2) . '/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php';
    }

    final class FakeQuery
    {
        public static WP_Term|WP_Post_Type|WP_Post|WP_User|null $object = null;

        public static bool $singular = false;

        public static bool $home = false;

        public static bool $canRead = false;

        public static string $meta = '';

        public static function reset(): void
        {
            self::$object = null;
            self::$singular = self::$home = self::$canRead = false;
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
