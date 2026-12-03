<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Setup;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Setup\PaymentRecoveryCard;
use PHPUnit\Framework\TestCase;

final class PaymentRecoveryCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_html')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        Functions\when('esc_html__')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        Functions\when('esc_attr')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        Functions\when('esc_url')->returnArg();
        Functions\when('admin_url')->alias(static fn (string $path): string => 'https://shop.test/wp-admin/'.$path);
        Functions\when('wp_nonce_field')->justReturn('<input type="hidden" name="_wpnonce" value="nonce">');
        Functions\when('wp_date')->alias(static fn (string $format, int $time): string => gmdate($format, $time));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_the_button_posts_the_recovery_action(): void
    {
        $html = PaymentRecoveryCard::render(null, null, false);

        self::assertStringContainsString('name="action" value="minox_wc_recover_payments"', $html);
        self::assertStringContainsString('name="_wpnonce"', $html);
        self::assertStringContainsString('<button type="submit" class="button">', $html);
    }

    public function test_the_button_is_disabled_while_running_or_clearing_and_the_result_is_shown(): void
    {
        self::assertStringContainsString('class="button" disabled', PaymentRecoveryCard::render(['checked' => 200, 'scheduled' => 40], null, false));
        self::assertStringContainsString('class="button" disabled', PaymentRecoveryCard::render(null, null, true));
        self::assertStringContainsString('961 orders checked, 959 payments planned', PaymentRecoveryCard::render(null, ['checked' => 961, 'scheduled' => 959, 'finished_at' => 1764756000, 'complete' => true], false));
    }
}
