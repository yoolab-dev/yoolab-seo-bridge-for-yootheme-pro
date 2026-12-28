<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SeoBridge\WordPress\Plugin;
use WP_Post;
use WP_Term;

/**
 * WordPress keeps the queried object of a private, draft, pending or scheduled page while it answers
 * 404 for its address, so having a queried post does not mean the visitor may see it.
 */
final class QueriedPostTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/fake-query.php';
    }

    protected function setUp(): void
    {
        FakeQuery::reset();
    }

    /** @return array<string, array{non-empty-string}> */
    public static function hiddenStatuses(): array
    {
        return ['private' => ['private'], 'draft' => ['draft'], 'pending' => ['pending'], 'scheduled' => ['future']];
    }

    /** @param non-empty-string $status */
    #[DataProvider('hiddenStatuses')]
    public function testThe404OfAHiddenPageHasNoPost(string $status): void
    {
        FakeQuery::$object = self::page($status);

        self::assertNull(Plugin::post());
        self::assertSame(0, Plugin::postId());
    }

    /** @param non-empty-string $status */
    #[DataProvider('hiddenStatuses')]
    public function testThe404OfAHiddenPageDoesNotReadItsMeta(string $status): void
    {
        FakeQuery::$object = self::page($status);
        FakeQuery::$meta = 'set by hand';

        self::assertFalse(Plugin::hasOwnMeta('rank_math_description'));
    }

    /** @param non-empty-string $status */
    #[DataProvider('hiddenStatuses')]
    public function testAHiddenPostsPageHasNoPost(string $status): void
    {
        FakeQuery::$object = self::page($status);
        FakeQuery::$home = true;

        self::assertNull(Plugin::post());
    }

    /** @param non-empty-string $status */
    #[DataProvider('hiddenStatuses')]
    public function testAnEditorPreviewingAHiddenPageGetsIt(string $status): void
    {
        FakeQuery::$object = self::page($status);
        FakeQuery::$singular = true;
        self::assertNull(Plugin::post(), 'without the right to read it');

        FakeQuery::$canRead = true;
        self::assertSame(7, Plugin::postId());
    }

    public function testAnEditorOnThe404OfAHiddenPageGetsNoPost(): void
    {
        FakeQuery::$object = self::page('trash');
        FakeQuery::$canRead = true;

        self::assertNull(Plugin::post(), 'YOOtheme does not render the layout there either');
    }

    public function testAPublishedPageAndThePostsPageKeepTheirPost(): void
    {
        FakeQuery::$object = self::page('publish');
        FakeQuery::$meta = 'set by hand';

        FakeQuery::$singular = true;
        self::assertSame(7, Plugin::postId());
        self::assertTrue(Plugin::hasOwnMeta('rank_math_description'));

        FakeQuery::$singular = false;
        FakeQuery::$home = true;
        self::assertSame(7, Plugin::postId());
    }

    public function testACategoryKeepsItsOwnMeta(): void
    {
        $term = new WP_Term((object) []);
        $term->term_id = 7;
        FakeQuery::$object = $term;
        FakeQuery::$meta = 'set by hand';

        self::assertSame(0, Plugin::postId());
        self::assertTrue(Plugin::hasOwnMeta('rank_math_description'));
    }

    /** @param non-empty-string $status */
    private static function page(string $status): WP_Post
    {
        $post = new WP_Post((object) []);
        $post->ID = 7;
        $post->post_type = 'page';
        $post->post_status = $status;

        return $post;
    }
}
