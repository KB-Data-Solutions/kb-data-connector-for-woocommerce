<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Setup;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Setup\SyncResetCard;
use Mockery;
use PHPUnit\Framework\TestCase;

final class SyncResetCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('_n')->alias(static fn (string $single, string $plural, int $count): string => $count === 1 ? $single : $plural);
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
        Mockery::close();
        parent::tearDown();
    }

    public function test_the_red_button_opens_a_dialog_that_needs_the_confirmation_word(): void
    {
        $html = SyncResetCard::render(null, null);

        self::assertStringContainsString('class="button minox-wc-button-danger" data-minox-open="minox-wc-reset-dialog">', $html);
        self::assertStringContainsString('<dialog id="minox-wc-reset-dialog"', $html);
        self::assertStringContainsString('name="action" value="minox_wc_reset_sync_status"', $html);
        self::assertStringContainsString('data-minox-confirm="RESET"', $html);
        self::assertStringContainsString('data-minox-confirm-submit disabled', $html);
        self::assertStringContainsString('Remove the invoices from KB Data and Minox first.', $html);
        self::assertStringContainsString('Confirmed cash payments are kept.', $html);
        self::assertStringContainsString('name="_wpnonce"', $html);
    }

    public function test_the_button_is_disabled_while_clearing_and_shows_the_progress(): void
    {
        $html = SyncResetCard::render(['cleared' => 200], null);

        self::assertStringContainsString('data-minox-open="minox-wc-reset-dialog" disabled', $html);
        self::assertStringContainsString('200 orders and refunds done so far', $html);
    }

    public function test_the_result_and_a_wrong_confirmation_are_reported(): void
    {
        self::assertStringContainsString('Sync status cleared for 1043 orders and refunds', SyncResetCard::render(null, ['cleared' => 1043, 'finished_at' => 1764756000, 'complete' => true]));
        self::assertStringContainsString('clear the sync status again', SyncResetCard::render(null, ['cleared' => 5, 'finished_at' => 1764756000, 'complete' => false]));
        self::assertStringContainsString('type RESET exactly', SyncResetCard::render(null, null, 'wrong_confirmation'));
    }

    public function test_only_the_exact_confirmation_word_confirms(): void
    {
        self::assertTrue(SyncResetCard::isConfirmed(' RESET '));
        self::assertFalse(SyncResetCard::isConfirmed('reset'));
        self::assertFalse(SyncResetCard::isConfirmed(''));
        self::assertFalse(SyncResetCard::isConfirmed(null));
        self::assertFalse(SyncResetCard::isConfirmed(['RESET']));
    }
}
