<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Update;

use Closure;
use MinoxWooCommerce\Integration;
use WP_Upgrader;

use const MinoxWooCommerce\MINOX_WC_PLUGIN_FILE;

final class GitHubUpdater
{
    public const string REPOSITORY = 'KB-Data-Solutions/kb-data-connector-for-woocommerce';
    public const string CACHE_KEY = 'minox_wc_latest_release';
    private const int CACHE_SECONDS = 43200;
    private const int FAILURE_CACHE_SECONDS = 3600;

    /** @param Closure(): bool $autoUpdateEnabled */
    public function __construct(
        private readonly string $pluginFile,
        private readonly Closure $autoUpdateEnabled,
    ) {
    }

    public static function register(): void
    {
        $updater = new self(plugin_basename(MINOX_WC_PLUGIN_FILE), static fn (): bool => Integration::instance()->autoUpdate());

        add_filter('update_plugins_github.com', [$updater, 'checkForUpdate'], 10, 3);
        add_filter('auto_update_plugin', [$updater, 'autoUpdate'], 10, 2);
        add_filter('upgrader_source_selection', [$updater, 'keepPluginDirectory'], 10, 4);
    }

    /**
     * @param array<string, mixed>|false $update
     * @param array<string, mixed> $pluginData
     * @return array<string, mixed>|false
     */
    public function checkForUpdate(array|false $update, array $pluginData, string $pluginFile): array|false
    {
        if ($pluginFile !== $this->pluginFile) {
            return $update;
        }

        $release = $this->latestRelease();

        if ($release === null) {
            return $update;
        }

        return [
            'id' => 'https://github.com/'.self::REPOSITORY,
            'slug' => dirname($this->pluginFile),
            'plugin' => $this->pluginFile,
            'version' => $release['version'],
            'url' => $release['url'],
            'package' => $release['package'],
            'requires_php' => '8.3',
        ];
    }

    public function autoUpdate(?bool $update, object $item): ?bool
    {
        if (($item->plugin ?? null) !== $this->pluginFile) {
            return $update;
        }

        return ($this->autoUpdateEnabled)() ? true : $update;
    }

    /** @param array<string, mixed> $hookExtra */
    public function keepPluginDirectory(string $source, string $remoteSource, WP_Upgrader $upgrader, array $hookExtra = []): string
    {
        if (($hookExtra['plugin'] ?? null) !== $this->pluginFile) {
            return $source;
        }

        $directory = dirname($this->pluginFile);
        $target = trailingslashit($remoteSource).$directory;

        if (untrailingslashit($source) === $target) {
            return $source;
        }

        global $wp_filesystem;

        if (!is_object($wp_filesystem) || !$wp_filesystem->move(untrailingslashit($source), $target, true)) {
            return $source;
        }

        return trailingslashit($target);
    }

    /** @return array{version: string, url: string, package: string}|null */
    private function latestRelease(): ?array
    {
        $cached = get_site_transient(self::CACHE_KEY);

        if (is_array($cached)) {
            return isset($cached['version'], $cached['url'], $cached['package']) ? $cached : null;
        }

        $release = $this->fetchLatestRelease();
        set_site_transient(self::CACHE_KEY, $release ?? ['failed' => true], $release === null ? self::FAILURE_CACHE_SECONDS : self::CACHE_SECONDS);

        return $release;
    }

    /** @return array{version: string, url: string, package: string}|null */
    private function fetchLatestRelease(): ?array
    {
        $response = wp_remote_get('https://api.github.com/repos/'.self::REPOSITORY.'/releases/latest', [
            'timeout' => 10,
            'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'kb-data-connector-for-woocommerce'],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($body) || !is_string($body['tag_name'] ?? null) || !is_array($body['assets'] ?? null)) {
            return null;
        }

        $version = ltrim($body['tag_name'], 'v');

        if (preg_match('/\A\d+\.\d+\.\d+\z/', $version) !== 1) {
            return null;
        }

        $expectedAsset = 'kb-data-connector-for-woocommerce-'.$version.'.zip';
        $downloadPrefix = 'https://github.com/'.self::REPOSITORY.'/releases/download/';

        foreach ($body['assets'] as $asset) {
            if (!is_array($asset) || ($asset['name'] ?? null) !== $expectedAsset) {
                continue;
            }

            $package = $asset['browser_download_url'] ?? null;

            if (!is_string($package) || !str_starts_with($package, $downloadPrefix)) {
                return null;
            }

            $url = is_string($body['html_url'] ?? null) ? $body['html_url'] : 'https://github.com/'.self::REPOSITORY.'/releases';

            return ['version' => $version, 'url' => $url, 'package' => $package];
        }

        return null;
    }
}
