<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Update;

use const MinoxWooCommerce\MINOX_WC_PLUGIN_FILE;

final class AutoUpdatePreference
{
    public const string WORDPRESS_OPTION = 'auto_update_plugins';
    public const string CHOSEN_OPTION = 'minox_wc_auto_update_chosen';
    public const string MIGRATED_OPTION = 'minox_wc_auto_update_migrated';
    private const string SETTINGS_OPTION = 'woocommerce_minox_koppeling_settings';

    public static function register(): void
    {
        add_action('init', [self::class, 'migrate']);
    }

    public static function isEnabled(): bool
    {
        return in_array(self::plugin(), self::plugins(), true);
    }

    public static function wasChosen(): bool
    {
        return get_option(self::CHOSEN_OPTION) === 'yes';
    }

    public static function choose(bool $enabled): void
    {
        $plugins = array_values(array_diff(self::plugins(), [self::plugin()]));

        if ($enabled) {
            $plugins[] = self::plugin();
        }

        update_site_option(self::WORDPRESS_OPTION, $plugins);
        update_option(self::CHOSEN_OPTION, 'yes', false);
    }

    public static function migrate(): void
    {
        if (get_option(self::MIGRATED_OPTION) === 'yes') {
            return;
        }

        $settings = get_option(self::SETTINGS_OPTION, []);
        $settings = is_array($settings) ? $settings : [];

        if (trim((string) ($settings['client_id'] ?? '')) !== '') {
            self::choose(($settings['auto_update'] ?? 'yes') !== 'no');
        }

        update_option(self::MIGRATED_OPTION, 'yes', false);
    }

    private static function plugin(): string
    {
        return plugin_basename(MINOX_WC_PLUGIN_FILE);
    }

    /** @return list<string> */
    private static function plugins(): array
    {
        $plugins = get_site_option(self::WORDPRESS_OPTION, []);

        return is_array($plugins) ? array_values(array_filter($plugins, 'is_string')) : [];
    }
}
