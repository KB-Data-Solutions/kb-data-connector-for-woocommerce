<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Setup;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Integration;
use MinoxWooCommerce\Security\CredentialCipher;
use MinoxWooCommerce\Setup\WizardPage;
use MinoxWooCommerce\Sync\ConnectionHealth;
use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class WizardSettingsPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $_GET = [];
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        Functions\when('esc_html')->alias($escape);
        Functions\when('esc_attr')->alias($escape);
        Functions\when('esc_html__')->alias($escape);
        Functions\when('esc_attr__')->alias($escape);
        Functions\when('esc_url')->alias($escape);
        Functions\when('admin_url')->alias(static fn (string $path): string => 'https://shop.example/wp-admin/'.$path);
        Functions\when('plugins_url')->alias(static fn (string $path): string => 'https://shop.example/plugin/'.$path);
        Functions\when('add_query_arg')->alias(static fn (array $args, string $url): string => $url.'?'.http_build_query($args));
        Functions\when('checked')->alias(static fn (mixed $value, mixed $expected): string => (string) $value === (string) $expected ? 'checked="checked"' : '');
        Functions\when('wp_date')->alias(static fn (string $format, int $time): string => gmdate($format, $time));
        Functions\when('wp_nonce_field')->alias(static function (string $action): void {
            echo '<input type="hidden" name="_wpnonce" value="test-'.htmlspecialchars($action, ENT_QUOTES, 'UTF-8').'">';
        });
        Functions\when('plugin_basename')->justReturn('connector/plugin.php');
        Functions\when('get_site_option')->justReturn([]);
        Functions\when('as_has_scheduled_action')->justReturn(true);
        Functions\when('wc_get_orders')->justReturn([]);
        Functions\expect('update_option')->never();
    }

    protected function tearDown(): void
    {
        $_GET = [];
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_status_comes_before_settings_and_credentials_remain_masked_inside_advanced(): void
    {
        $html = $this->render();

        self::assertLessThan(strpos($html, 'minox-wc-settings-title'), strpos($html, 'minox-wc-overview-title'));
        self::assertLessThan(strpos($html, 'minox-wc-advanced'), strpos($html, 'name="sync_trigger_status"'));
        self::assertMatchesRegularExpression('/<details id="minox-wc-advanced" class="minox-wc-disclosure">/', $html);
        self::assertStringNotContainsString('private-client-secret', $html);
        self::assertStringContainsString('name="client_secret_change"', $html);
        self::assertStringContainsString('name="action" value="minox_wc_settings_save"', $html);
        self::assertStringContainsString('test-minox_wc_settings', $html);
        self::assertStringContainsString('test-minox_wc_sync_payment_methods', $html);
        self::assertStringNotContainsString('payment received', $html);
        self::assertStringContainsString('Processing or completed', $html);
        self::assertStringContainsString('Completed only', $html);
        self::assertSame(substr_count($html, '<form '), substr_count($html, '</form>'));
        self::assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
    }

    public function test_connection_failure_opens_advanced_without_revealing_or_resetting_credentials(): void
    {
        $html = $this->render(['auth_error' => '<script>provider</script>', 'last_success_at' => 1735689600]);

        self::assertStringContainsString('class="minox-wc-disclosure" open>', $html);
        self::assertStringNotContainsString('<script>provider</script>', $html);
        self::assertStringContainsString('&lt;script&gt;provider&lt;/script&gt;', $html);
        self::assertStringNotContainsString('private-client-secret', $html);
    }

    public function test_manage_woocommerce_is_still_required(): void
    {
        Functions\when('current_user_can')->justReturn(false);
        ob_start();
        WizardPage::render();
        self::assertSame('', ob_get_clean());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_portal_link_does_not_expose_api_paths_query_parameters_or_fragments(): void
    {
        define('KBDATA_KOPPELING_BASE_URI', 'https://portal.example.test:8443/api?private=test-value#fragment');

        $html = $this->render();

        self::assertStringContainsString('href="https://portal.example.test:8443/"', $html);
        self::assertStringNotContainsString('private=test-value', $html);
        self::assertStringNotContainsString('#fragment', $html);
    }

    private function render(array $health = []): string
    {
        Functions\when('current_user_can')->justReturn(true);
        $options = [
            'woocommerce_minox_koppeling_settings' => [
                'client_id' => CredentialCipher::encrypt('private-client-id'),
                'client_secret' => CredentialCipher::encrypt('private-client-secret'),
            ],
            ConnectionHealth::OPTION => $health,
        ];
        Functions\when('get_option')->alias(static fn (string $key, mixed $default = false): mixed => $options[$key] ?? $default);
        $integration = new Integration();
        $registry = Mockery::mock();
        $registry->shouldReceive('get_integrations')->andReturn([$integration]);
        Functions\when('WC')->justReturn((object) ['integrations' => $registry]);

        ob_start();
        WizardPage::render();

        return (string) ob_get_clean();
    }
}
