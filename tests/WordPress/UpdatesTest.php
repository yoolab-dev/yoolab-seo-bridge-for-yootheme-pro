<?php

declare(strict_types=1);

namespace SeoBridge\Tests\WordPress;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SeoBridge\WordPress\Updates;
use WP_Error;

require_once __DIR__ . '/fake-hooks.php';

final class UpdatesTest extends TestCase
{
    private const SLUG = 'yoolab-seo-bridge-for-yootheme-pro';

    private const REPO = 'https://github.com/yoolab-dev/' . self::SLUG;

    private const PLUGIN = self::SLUG . '/' . self::SLUG . '.php';

    private const ZIP = self::REPO . '/releases/download/v9.8.7/' . self::SLUG . '-wordpress-9.8.7.zip';

    private Updates $updates;

    private string $file = '';

    protected function setUp(): void
    {
        FakeSite::reset();
        ini_set('error_log', '/dev/null');
        FakeSite::$response = ['code' => 200, 'body' => self::feed()];
        $this->updates = new Updates(self::PLUGIN, self::REPO, self::SLUG, 'Yoolab SEO Bridge for YOOtheme Pro');
        $this->file = (string) tempnam(sys_get_temp_dir(), 'seobridge');
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    /** @param array<string, mixed> $changes */
    private static function feed(array $changes = []): string
    {
        return (string) json_encode($changes + ['version' => '9.8.7', 'sha256' => hash('sha256', 'zip'), 'requires' => '6.7', 'requires_php' => '8.4', 'tested' => '7.2']);
    }

    private function offered(): mixed
    {
        return $this->updates->check(false, ['UpdateURI' => self::REPO], self::PLUGIN);
    }

    private function download(?string $sha256): mixed
    {
        FakeSite::$download = $this->file;
        FakeSite::$transient = (object) ['response' => [self::PLUGIN => (object) ['new_version' => '9.8.7', 'package' => self::ZIP, 'sha256' => $sha256]]];

        return $this->updates->download(false, self::ZIP);
    }

    public function testOffersTheReleaseNamedInTheUpdateFile(): void
    {
        $update = $this->offered();
        self::assertIsArray($update);
        self::assertSame(['9.8.7', self::ZIP, '8.4'], [$update['version'], $update['package'], $update['requires_php']]);
        [$url, $args] = FakeSite::$requests[0];
        self::assertSame(self::REPO . '/releases/latest/download/' . self::SLUG . '-wordpress-update.json', $url);
        self::assertSame('Yoolab-Updates', $args['user-agent'], 'no site address');
    }

    public function testNeverTakesTheDownloadAddressFromTheUpdateFile(): void
    {
        FakeSite::$response = ['code' => 200, 'body' => self::feed(['package' => 'https://evil.example/x.zip', 'url' => 'https://evil.example/'])];
        $update = $this->offered();
        self::assertIsArray($update);
        self::assertSame(self::ZIP, $update['package']);
        self::assertStringNotContainsString('evil', (string) json_encode($update));
    }

    /** @param array{code: int, body: string}|WP_Error $response */
    #[DataProvider('untrusted')]
    public function testSaysNothingWhenTheUpdateFileCannotBeTrusted(array|WP_Error $response): void
    {
        FakeSite::$response = $response;
        self::assertFalse($this->offered());
    }

    /** @return iterable<string, array{array{code: int, body: string}|WP_Error}> */
    public static function untrusted(): iterable
    {
        yield 'network error' => [new WP_Error('http')];
        yield 'not found' => [['code' => 404, 'body' => self::feed()]];
        yield 'not JSON' => [['code' => 200, 'body' => '<html>']];
        yield 'a path in the version' => [['code' => 200, 'body' => self::feed(['version' => '1.0.0/../../x'])]];
        yield 'a line break after the version' => [['code' => 200, 'body' => self::feed(['version' => "1.0.0\n"])]];
        yield 'no checksum' => [['code' => 200, 'body' => self::feed(['sha256' => ''])]];
        yield 'no PHP requirement' => [['code' => 200, 'body' => self::feed(['requires_php' => null])]];
    }

    public function testLeavesOtherPluginsOnTheSameHostAlone(): void
    {
        self::assertSame(['version' => '1'], $this->updates->check(['version' => '1'], ['UpdateURI' => 'https://github.com/other/plugin'], 'other/other.php'));
        self::assertSame([], FakeSite::$requests);
    }

    public function testHandsOverAZipThatMatchesItsChecksum(): void
    {
        file_put_contents($this->file, 'zip');
        self::assertSame($this->file, $this->download(hash('sha256', 'zip')));
        self::assertSame('Yoolab-Updates', FakeSite::$agent);
        self::assertArrayNotHasKey('http_headers_useragent', FakeSite::$hooks);
    }

    #[DataProvider('checksums')]
    public function testRefusesAndDeletesAnyOtherZip(?string $sha256): void
    {
        file_put_contents($this->file, 'changed');
        self::assertInstanceOf(WP_Error::class, $this->download($sha256));
        self::assertFileDoesNotExist($this->file);
    }

    /** @return iterable<string, array{?string}> */
    public static function checksums(): iterable
    {
        yield 'wrong' => [hash('sha256', 'zip')];
        yield 'empty' => [''];
        yield 'none' => [null];
    }

    public function testLeavesOtherPackagesAndAnEarlierAnswerAlone(): void
    {
        self::assertFalse($this->updates->download(false, 'https://downloads.wordpress.org/plugin/x.zip'));
        self::assertSame('/tmp/other.zip', $this->updates->download('/tmp/other.zip', self::ZIP));
    }

    public function testAnswersTheDetailsWindowOnlyForItsOwnName(): void
    {
        self::assertIsObject($this->updates->details(false, 'plugin_information', (object) ['slug' => self::SLUG]));
        self::assertFalse($this->updates->details(false, 'plugin_information', (object) ['slug' => 'other']));
        self::assertFalse($this->updates->details(false, 'query_plugins', (object) ['slug' => self::SLUG]));
    }
}
