<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SeoBridge\Core\Collector;
use SeoBridge\WordPress\Plugin;
use WP_Post;
use WP_Term;

/**
 * What a page's elements hold may leave it only when the visitor gets the page: with a password on it, or as a private,
 * draft, pending or scheduled one, YOOtheme must not even be asked to load its layout.
 */
final class HeadOfARestrictedPageTest extends TestCase
{
    private const LAYOUT = '<!-- {"type":"layout","children":[{"type":"text","props":{"content":"SECRET text"}},{"type":"seo_bridge","props":{"seo_title":"SECRET title","seo_description":"SECRET \"description\"","seo_image":"secret.jpg"}},{"type":"seo_schema","props":{"schema_type":"Product","product_name":"SECRET product","product_offer_price":"5","product_offer_currency":"BRL"}}]} -->';

    private string $log = '';

    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/fake-query.php';
        require_once dirname(__DIR__) . '/Support/yootheme.php';
    }

    protected function setUp(): void
    {
        FakeQuery::reset();
        FakeHooks::reset();
        FakeTheme::reset();
        Collector::reset();
        $_SERVER['REQUEST_URI'] = '/blog/secret/?token=abc';
        $this->log = (string) tempnam(sys_get_temp_dir(), 'seobridge');
        ini_set('error_log', $this->log);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_URI']);
        unlink($this->log);
        Collector::reset();
    }

    public function testAVisitorOfAPublishedPageGetsItsValues(): void
    {
        FakeQuery::$object = self::page();
        FakeQuery::$singular = true;

        $head = self::head();
        self::assertStringContainsString('<meta name="description" content="SECRET &quot;description&quot;">', $head);
        self::assertStringContainsString('<meta property="og:title" content="SECRET title">', $head);
        self::assertStringContainsString('<meta property="og:image" content="https://example.test/secret.jpg">', $head);
        self::assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $head);
        self::assertSame(['title' => 'SECRET title', 'site' => 'Site'], FakeHooks::run('document_title_parts', ['title' => 'Page', 'site' => 'Site']));

        // Only the bridge's elements are loaded, and with the page's own post.
        [[$json, $params]] = FakeTheme::$loaded;
        self::assertStringNotContainsString('SECRET text', $json);
        self::assertSame(['prefix' => 'seo-bridge', 'post' => FakeQuery::$object, 'context' => 'render'], $params);
        self::assertCount(1, Collector::schema());
        self::assertSame('', $this->logged());
    }

    /** The structured data of the page is one block, and no typed value can end it early. */
    public function testTheStructuredDataIsPrintedInOneSafeBlock(): void
    {
        FakeQuery::$object = self::page(content: '<!-- {"type":"layout","children":[{"type":"seo_schema","props":{"schema_type":"Product","product_name":"Café & 1 < 2","product_image":"mug.jpg","product_offer_price":"5","product_offer_currency":"BRL"}}]} -->');
        FakeQuery::$singular = true;

        $head = self::head();
        self::assertSame(1, preg_match('~^<script type="application/ld\+json" class="seo-bridge-schema">(.*)</script>$~s', $head, $match), $head);
        self::assertStringContainsString('Café \u0026 1 \u003C 2', $match[1] ?? '');
        self::assertStringContainsString('"https://example.test/mug.jpg"', $match[1] ?? '');

        $graph = json_decode($match[1] ?? '', true);
        self::assertIsArray($graph);
        self::assertSame('https://schema.org', $graph['@context']);
        self::assertSame('https://example.test/page/#product', is_array($graph['@graph']) && is_array($graph['@graph'][0]) ? $graph['@graph'][0]['@id'] : null);
        self::assertNull(Collector::get());
        self::assertSame('', $this->logged(), 'nothing is logged on a site that did not ask for it');
    }

    /** Off a single page there is no permalink: the address is the request's, without its query. */
    public function testTheStructuredDataOfAnArchiveIsNamedAfterItsPath(): void
    {
        FakeTheme::$config['app.template'] = ['layout' => ['type' => 'layout', 'children' => [
            ['type' => 'seo_schema', 'props' => ['schema_type' => 'Product', 'product_name' => 'Mug', 'product_offer_price' => '5', 'product_offer_currency' => 'BRL']],
        ]]];

        $head = self::head();
        self::assertStringContainsString('"@id":"https://example.test/blog/secret/#product"', $head);
        self::assertStringNotContainsString('token', $head);
    }

    /** The switch "no structured data" of the page holds for the page's own Schema elements too. */
    public function testTheSwitchLeavesOutTheStructuredData(): void
    {
        FakeQuery::$object = self::page(content: str_replace('{"seo_title"', '{"seo_no_schema":true,"seo_title"', self::LAYOUT));
        FakeQuery::$singular = true;

        $head = self::head();
        self::assertStringContainsString('SECRET title', $head);
        self::assertStringNotContainsString('<script', $head);
    }

    public function testAPageWithAPasswordGivesNothingAwayBeforeItIsTyped(): void
    {
        FakeQuery::$object = self::page();
        FakeQuery::$object->post_password = 'open-sesame';
        FakeQuery::$singular = true;
        self::assertNothingLeft();

        FakeQuery::$passwordTyped = true;
        self::assertStringContainsString('SECRET title', self::head());
    }

    public function testThePostsPageWithAPasswordGivesNothingAway(): void
    {
        FakeQuery::$object = self::page();
        FakeQuery::$object->post_password = 'open-sesame';
        FakeQuery::$home = true;
        self::assertNothingLeft();
    }

    /** @param non-empty-string $status */
    #[DataProvider('hiddenStatuses')]
    public function testTheAddressOfAHiddenPageGivesNothingAway(string $status): void
    {
        FakeQuery::$object = self::page($status);
        self::assertNothingLeft();

        FakeQuery::$singular = true;
        self::assertNothingLeft();

        // Who may read it sees the page, so its head too.
        FakeQuery::$canRead = true;
        self::assertStringContainsString('SECRET title', self::head());
    }

    /** @return array<string, array{non-empty-string}> */
    public static function hiddenStatuses(): array
    {
        return ['private' => ['private'], 'draft' => ['draft'], 'pending' => ['pending'], 'scheduled' => ['future']];
    }

    public function testAnArchiveOrSearchHasNoPostToReadFrom(): void
    {
        self::assertNothingLeft();
        FakeQuery::$object = new WP_Term((object) ['term_id' => 7]);
        self::assertNothingLeft();
        FakeQuery::$object = self::page();
        self::assertNothingLeft();
    }

    public function testATemplateFeedsTheHeadWithoutThePostsOwnLayout(): void
    {
        FakeQuery::$object = self::page();
        FakeQuery::$singular = true;
        FakeTheme::$config['app.template'] = ['type' => 'single-post', 'params' => ['item' => 5, 'prefix' => 'own'], 'layout' => ['type' => 'layout', 'children' => [
            ['type' => 'seo_bridge', 'props' => ['seo_title' => 'Template title']],
        ]]];

        $head = self::head();
        self::assertStringContainsString('Template title', $head);
        self::assertStringNotContainsString('SECRET', $head);
        self::assertStringContainsString('<meta name="twitter:card" content="summary">', $head);
        self::assertStringNotContainsString('name="description"', $head);
        self::assertSame([['item' => 5, 'prefix' => 'own', 'template' => 'single-post', 'context' => 'render']], array_column(FakeTheme::$loaded, 1));
    }

    public function testATemplateWithoutParametersOrALayoutOfItsOwn(): void
    {
        FakeTheme::$config['app.template'] = ['layout' => ['type' => 'layout', 'children' => [['type' => 'seo_bridge', 'props' => ['seo_title' => 'Template title']]]]];
        self::assertStringContainsString('Template title', self::head());
        self::assertSame([['prefix' => 'seo-bridge', 'template' => null, 'context' => 'render']], array_column(FakeTheme::$loaded, 1));

        foreach ([['layout' => []], ['layout' => 'x'], 'x'] as $template) {
            FakeTheme::$config['app.template'] = $template;
            self::assertNothingLeft();
        }
    }

    public function testASwitchedOffElementLeavesNothing(): void
    {
        FakeQuery::$object = self::page(content: str_replace('{"seo_title"', '{"status":"disabled","seo_title"', str_replace('{"schema_type"', '{"status":"disabled","schema_type"', self::LAYOUT)));
        FakeQuery::$singular = true;
        self::assertNothingLeft();
    }

    public function testAFaultIsLoggedWithThePathAlone(): void
    {
        FakeQuery::$object = self::page(content: '<!-- {"type":"layout", SECRET} -->');
        FakeQuery::$singular = true;
        self::assertSame('template.php', Plugin::resolve('template.php'));
        self::assertStringContainsString('event=seo_bridge.resolve_failed path=/blog/secret/ error=Syntax error', $this->logged());

        FakeQuery::$object = self::page();
        FakeTheme::$fault = new RuntimeException('broken');
        self::assertNothingLeft();
        self::assertStringContainsString('path=/blog/secret/ error=broken', $this->logged());
        self::assertStringNotContainsString('token', $this->logged());
        self::assertStringNotContainsString('SECRET', $this->logged());
    }

    /** What the head of the page gets: the tags and the structured data. */
    private static function head(): string
    {
        Collector::reset();
        FakeHooks::reset();
        FakeTheme::$loaded = [];
        self::assertSame('template.php', Plugin::resolve('template.php'));

        ob_start();

        try {
            if (FakeHooks::has('wp_head')) {
                FakeHooks::runAll('wp_head');
            }
        } finally {
            $head = (string) ob_get_clean();
        }

        return $head;
    }

    private static function assertNothingLeft(): void
    {
        self::assertSame('', self::head());
        self::assertSame([], FakeTheme::$loaded, 'YOOtheme is not asked to load the layout');
        self::assertNull(Collector::get());
        self::assertSame([], Collector::schema());
        self::assertFalse(FakeHooks::has('document_title_parts'));
    }

    private function logged(): string
    {
        return (string) file_get_contents($this->log);
    }

    private static function page(string $status = 'publish', string $content = self::LAYOUT): WP_Post
    {
        return new WP_Post((object) ['ID' => 7, 'post_type' => 'page', 'post_status' => $status, 'post_content' => $content]);
    }
}
