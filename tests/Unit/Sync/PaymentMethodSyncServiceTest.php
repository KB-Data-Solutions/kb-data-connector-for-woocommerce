<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Sync\PaymentMethodSyncService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentMethodSyncServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    #[DataProvider('fingerprints')]
    public function test_only_a_recorded_fingerprint_counts_as_previous_synchronisation(mixed $stored, bool $expected): void
    {
        Functions\expect('get_option')->once()->with('minox_wc_payment_methods_fingerprint')->andReturn($stored);
        Functions\expect('update_option')->never();

        self::assertSame($expected, PaymentMethodSyncService::hasSynced());
    }

    public static function fingerprints(): array
    {
        return [
            'never sent' => [false, false],
            'empty record' => ['', false],
            'malformed record' => [['unexpected'], false],
            'previously sent' => ['stored-fingerprint', true],
        ];
    }
}
