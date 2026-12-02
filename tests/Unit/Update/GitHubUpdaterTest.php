<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Update;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Update\GitHubUpdater;
use Mockery;
use PHPUnit\Framework\TestCase;
use WP_Upgrader;

final class GitHubUpdaterTest extends TestCase
{
    private const string PLUGIN = 'kb-data-koppeling-voor-woocommerce/kb-data-connector-for-woocommerce.php';

    /** @var array<string, mixed> */
    private array $transients = [];

    private int $requests = 0;

    /** @var array{0: int, 1: string} */
    private array $response = [200, ''];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('get_site_transient')->alias(fn (string $key): mixed => $this->transients[$key] ?? false);
        Functions\when('set_site_transient')->alias(function (string $key, mixed $value): bool {
            $this->transients[$key] = $value;

            return true;
        });
        Functions\when('wp_remote_get')->alias(function (): array {
            $this->requests++;

            return ['code' => $this->response[0], 'body' => $this->response[1]];
        });
        Functions\when('is_wp_error')->justReturn(false);
        Functions\when('wp_remote_retrieve_response_code')->alias(static fn (array $response): int => $response['code']);
        Functions\when('wp_remote_retrieve_body')->alias(static fn (array $response): string => $response['body']);
        Functions\when('trailingslashit')->alias(static fn (string $path): string => rtrim($path, '/').'/');
        Functions\when('untrailingslashit')->alias(static fn (string $path): string => rtrim($path, '/'));
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['wp_filesystem']);
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_offers_the_latest_release_with_its_zip_as_the_update(): void
    {
        $this->response = [200, $this->release('v0.12.2')];

        $update = $this->updater()->checkForUpdate(false, [], self::PLUGIN);

        self::assertIsArray($update);
        self::assertSame('0.12.2', $update['version']);
        self::assertSame('https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/releases/download/v0.12.2/kb-data-connector-for-woocommerce-0.12.2.zip', $update['package']);
        self::assertSame('kb-data-koppeling-voor-woocommerce', $update['slug']);
        self::assertSame(self::PLUGIN, $update['plugin']);
    }

    public function test_leaves_other_plugins_alone(): void
    {
        self::assertFalse($this->updater()->checkForUpdate(false, [], 'other/other.php'));
        self::assertSame(0, $this->requests);
    }

    public function test_asks_github_at_most_once_per_cache_period(): void
    {
        $this->response = [200, $this->release('v0.12.2')];
        $updater = $this->updater();

        $updater->checkForUpdate(false, [], self::PLUGIN);
        $updater->checkForUpdate(false, [], self::PLUGIN);

        self::assertSame(1, $this->requests);
    }

    public function test_check_again_in_wordpress_finds_a_new_release_right_away(): void
    {
        Functions\when('delete_site_transient')->alias(function (string $key): bool {
            unset($this->transients[$key]);

            return true;
        });
        $this->response = [200, $this->release('v0.12.2')];
        $updater = $this->updater();
        $updater->checkForUpdate(false, [], self::PLUGIN);

        $this->response = [200, $this->release('v0.12.3')];
        GitHubUpdater::forgetLatestRelease();
        $update = $updater->checkForUpdate(false, [], self::PLUGIN);

        self::assertSame(2, $this->requests);
        self::assertIsArray($update);
        self::assertSame('0.12.3', $update['version']);
    }

    public function test_a_failed_check_offers_nothing_and_is_not_retried_immediately(): void
    {
        $this->response = [500, ''];
        $updater = $this->updater();

        self::assertFalse($updater->checkForUpdate(false, [], self::PLUGIN));
        self::assertFalse($updater->checkForUpdate(false, [], self::PLUGIN));
        self::assertSame(1, $this->requests);
    }

    public function test_a_package_from_anywhere_else_than_this_repository_is_refused(): void
    {
        $this->response = [200, $this->release('v0.12.2', 'https://example.com/kb-data-connector-for-woocommerce-0.12.2.zip')];

        self::assertFalse($this->updater()->checkForUpdate(false, [], self::PLUGIN));
    }

    public function test_a_release_without_its_zip_or_with_an_odd_tag_is_not_offered(): void
    {
        $this->response = [200, $this->release('v0.12.2-beta')];
        self::assertFalse($this->updater()->checkForUpdate(false, [], self::PLUGIN));

        $this->transients = [];
        $this->response = [200, json_encode(['tag_name' => 'v0.12.2', 'html_url' => 'https://github.com/x', 'assets' => []], JSON_THROW_ON_ERROR)];
        self::assertFalse($this->updater()->checkForUpdate(false, [], self::PLUGIN));
    }

    public function test_an_update_lands_in_the_directory_the_plugin_is_installed_in(): void
    {
        $filesystem = Mockery::mock();
        $filesystem->shouldReceive('move')->once()->with('/tmp/upgrade/kb-data-connector-for-woocommerce', '/tmp/upgrade/kb-data-koppeling-voor-woocommerce', true)->andReturn(true);
        $GLOBALS['wp_filesystem'] = $filesystem;

        $source = $this->updater()->keepPluginDirectory('/tmp/upgrade/kb-data-connector-for-woocommerce/', '/tmp/upgrade', Mockery::mock(WP_Upgrader::class), ['plugin' => self::PLUGIN]);

        self::assertSame('/tmp/upgrade/kb-data-koppeling-voor-woocommerce/', $source);
    }

    public function test_the_directory_is_left_alone_when_it_already_matches_or_for_other_plugins(): void
    {
        $GLOBALS['wp_filesystem'] = Mockery::mock();
        $upgrader = Mockery::mock(WP_Upgrader::class);

        self::assertSame('/tmp/upgrade/kb-data-koppeling-voor-woocommerce/', $this->updater()->keepPluginDirectory('/tmp/upgrade/kb-data-koppeling-voor-woocommerce/', '/tmp/upgrade', $upgrader, ['plugin' => self::PLUGIN]));
        self::assertSame('/tmp/upgrade/other/', $this->updater()->keepPluginDirectory('/tmp/upgrade/other/', '/tmp/upgrade', $upgrader, ['plugin' => 'other/other.php']));
    }

    private function updater(): GitHubUpdater
    {
        return new GitHubUpdater(self::PLUGIN);
    }

    private function release(string $tag, ?string $package = null): string
    {
        $version = ltrim($tag, 'v');

        return json_encode([
            'tag_name' => $tag,
            'html_url' => 'https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/releases/tag/'.$tag,
            'assets' => [[
                'name' => 'kb-data-connector-for-woocommerce-'.$version.'.zip',
                'browser_download_url' => $package ?? 'https://github.com/KB-Data-Solutions/kb-data-connector-for-woocommerce/releases/download/'.$tag.'/kb-data-connector-for-woocommerce-'.$version.'.zip',
            ]],
        ], JSON_THROW_ON_ERROR);
    }
}
