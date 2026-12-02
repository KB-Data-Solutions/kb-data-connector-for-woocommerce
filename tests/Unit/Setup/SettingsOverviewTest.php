<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Setup;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Setup\SettingsOverview;
use Mockery;
use PHPUnit\Framework\TestCase;

final class SettingsOverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_html')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        Functions\when('esc_html__')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        Functions\when('wp_date')->alias(static fn (string $format, int $time): string => gmdate($format, $time));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_credentials_without_a_success_record_do_not_claim_an_active_connection(): void
    {
        $html = SettingsOverview::render(0, 0, null, null, false, false);

        self::assertStringContainsString('Not confirmed yet', $html);
        self::assertStringContainsString('No synchronisation recorded yet', $html);
        self::assertStringNotContainsString('is-warning', $html);
        self::assertStringNotContainsString('connection is active', $html);
    }

    public function test_payment_failure_remains_visible_despite_a_successful_connection(): void
    {
        $html = SettingsOverview::render(0, 0, 1735689600, null, true, true);

        self::assertStringContainsString('Last connection successful', $html);
        self::assertStringContainsString('Synchronisation needs attention', $html);
        self::assertStringContainsString('is-warning', $html);
        self::assertStringContainsString('href="#minox-wc-payment-methods"', $html);
        self::assertStringContainsString('booking status in Minox', $html);
    }

    public function test_auth_failure_overrides_historical_success_and_links_to_credentials(): void
    {
        $html = SettingsOverview::render(4, 2, 1735689600, 'private provider detail', false, true);

        self::assertStringContainsString('Connection needs attention', $html);
        self::assertStringNotContainsString('Last connection successful', $html);
        self::assertStringNotContainsString('private provider detail', $html);
        self::assertStringContainsString('4 waiting to be sent', $html);
        self::assertStringContainsString('2 need attention', $html);
        self::assertStringContainsString('href="#minox-wc-advanced"', $html);
        self::assertStringContainsString('href="#minox-wc-delivery"', $html);
        self::assertStringContainsString('Last success: 01-01-2025 00:00', $html);
    }

    public function test_successful_payment_sync_is_described_as_historical_not_a_live_booking_check(): void
    {
        $html = SettingsOverview::render(0, 0, 1735689600, null, false, true);

        self::assertStringContainsString('Previously sent to KB Data', $html);
        self::assertStringNotContainsString('All orders booked', $html);
        self::assertStringContainsString('01-01-2025 00:00', $html);
    }
}
