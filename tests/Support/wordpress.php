<?php

declare(strict_types=1);

// The little of WordPress that a unit test needs while it runs: two data classes and the two hook functions. Written by hand,
// no WordPress code. The hooks land in $GLOBALS['wp_test'], where the shared UpdatesTest.php keeps them too: its own functions
// answer first when both files run in one process, and a test must not notice which.

if (!class_exists('WP_Post', false)) {
    #[AllowDynamicProperties]
    final class WP_Post
    {
        public int $ID = 0;

        public string $post_type = 'post';

        public string $post_status = 'publish';

        public string $post_password = '';

        public string $post_content = '';

        public function __construct(object $values)
        {
            foreach (get_object_vars($values) as $name => $value) {
                $this->{$name} = $value;
            }
        }
    }

    final class WP_Term
    {
        public int $term_id = 0;

        public string $taxonomy = '';

        public function __construct(object $values)
        {
            foreach (get_object_vars($values) as $name => $value) {
                $this->{$name} = $value;
            }
        }
    }

    function add_filter(string $hook, callable $callback, int $priority = 10, int $arguments = 1): true
    {
        $GLOBALS['wp_test']['filters'][$hook] = $callback;

        return true;
    }

    function add_action(string $hook, callable $callback, int $priority = 10, int $arguments = 1): true
    {
        return add_filter($hook, $callback, $priority, $arguments);
    }
}
