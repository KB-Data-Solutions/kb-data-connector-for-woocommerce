<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Update;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Update\AutoUpdatePreference;
use PHPUnit\Framework\TestCase;

final class AutoUpdatePreferenceTest extends TestCase
{
    private const string PLUGIN = 'kb-data-connector-for-woocommerce/kb-data-connector-for-woocommerce.php';

    /** @var array<string, mixed> */
    private array $options = [];

    /** @var array<string, mixed> */
    private array $siteOptions = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('plugin_basename')->justReturn(self::PLUGIN);
        Functions\when('get_option')->alias(fn (string $key, mixed $default = false): mixed => $this->options[$key] ?? $default);
        Functions\when('update_option')->alias(function (string $key, mixed $value): bool {
            $this->options[$key] = $value;

            return true;
        });
        Functions\when('get_site_option')->alias(fn (string $key, mixed $default = false): mixed => $this->siteOptions[$key] ?? $default);
        Functions\when('update_site_option')->alias(function (string $key, mixed $value): bool {
            $this->siteOptions[$key] = $value;

            return true;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_the_choice_is_the_wordpress_setting_and_leaves_other_plugins_alone(): void
    {
        $this->siteOptions[AutoUpdatePreference::WORDPRESS_OPTION] = ['akismet/akismet.php'];

        AutoUpdatePreference::choose(true);
        self::assertSame(['akismet/akismet.php', self::PLUGIN], $this->siteOptions[AutoUpdatePreference::WORDPRESS_OPTION]);
        self::assertTrue(AutoUpdatePreference::isEnabled());
        self::assertTrue(AutoUpdatePreference::wasChosen());

        AutoUpdatePreference::choose(false);
        self::assertSame(['akismet/akismet.php'], $this->siteOptions[AutoUpdatePreference::WORDPRESS_OPTION]);
        self::assertFalse(AutoUpdatePreference::isEnabled());
    }

    public function test_a_connected_shop_keeps_automatic_updates_when_it_had_them(): void
    {
        $this->options['woocommerce_minox_koppeling_settings'] = ['client_id' => 'sodium:v1:abc'];

        AutoUpdatePreference::migrate();

        self::assertTrue(AutoUpdatePreference::isEnabled());
        self::assertSame('yes', $this->options[AutoUpdatePreference::MIGRATED_OPTION]);
    }

    public function test_a_connected_shop_that_had_switched_them_off_keeps_them_off(): void
    {
        $this->options['woocommerce_minox_koppeling_settings'] = ['client_id' => 'sodium:v1:abc', 'auto_update' => 'no'];

        AutoUpdatePreference::migrate();

        self::assertFalse(AutoUpdatePreference::isEnabled());
        self::assertTrue(AutoUpdatePreference::wasChosen());
    }

    public function test_a_shop_that_is_not_connected_yet_chooses_in_the_wizard(): void
    {
        AutoUpdatePreference::migrate();

        self::assertFalse(AutoUpdatePreference::isEnabled());
        self::assertFalse(AutoUpdatePreference::wasChosen());
        self::assertSame('yes', $this->options[AutoUpdatePreference::MIGRATED_OPTION]);
    }

    public function test_the_migration_runs_once_so_a_later_choice_in_wordpress_stands(): void
    {
        $this->options['woocommerce_minox_koppeling_settings'] = ['client_id' => 'sodium:v1:abc'];
        AutoUpdatePreference::migrate();
        $this->siteOptions[AutoUpdatePreference::WORDPRESS_OPTION] = [];

        AutoUpdatePreference::migrate();

        self::assertFalse(AutoUpdatePreference::isEnabled());
    }
}
