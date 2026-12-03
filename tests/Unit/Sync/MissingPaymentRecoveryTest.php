<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Sync\MissingPaymentRecovery;
use MinoxWooCommerce\Sync\PaymentSyncService;
use MinoxWooCommerce\Sync\SyncStatusReset;
use Mockery;
use PHPUnit\Framework\TestCase;
use WC_DateTime;
use WC_Order;

final class MissingPaymentRecoveryTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    /** @var list<array{hook: string, args: array<int, mixed>, delay: int}> */
    private array $scheduled = [];

    /** @var list<WC_Order> */
    private array $orders = [];

    /** @var list<array<string, mixed>> */
    private array $queries = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('get_option')->alias(fn (string $key, mixed $default = false): mixed => $this->options[$key] ?? $default);
        Functions\when('update_option')->alias(function (string $key, mixed $value): bool {
            $this->options[$key] = $value;

            return true;
        });
        Functions\when('delete_option')->alias(function (string $key): bool {
            unset($this->options[$key]);

            return true;
        });
        Functions\when('as_has_scheduled_action')->justReturn(false);
        Functions\when('as_schedule_single_action')->alias(function (int $timestamp, string $hook, array $args = []): int {
            $this->scheduled[] = ['hook' => $hook, 'args' => $args, 'delay' => $timestamp - time()];

            return 1;
        });
        Functions\when('wc_get_orders')->alias(function (array $query): array {
            $this->queries[] = $query;

            return array_slice($this->orders, ($query['paged'] - 1) * $query['limit'], $query['limit']);
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_only_paid_orders_with_a_sent_invoice_and_no_payment_are_planned_one_after_another(): void
    {
        $this->order(1);
        $this->order(2, ['_minox_invoice_id' => 'inv', '_minox_payment_id' => 'pay']);
        $this->order(3, []);
        $this->order(4, method: 'bacs');
        $this->order(5, paid: false);
        $this->order(6, transaction: '');
        $this->order(7, ['_minox_invoice_id' => 'inv', '_minox_cash_confirmed_at' => '2026-12-01T10:00:00+00:00'], method: 'cod', paid: false, transaction: '');
        $this->order(8);

        MissingPaymentRecovery::start();
        $this->scheduled = [];
        MissingPaymentRecovery::runBatch();

        self::assertSame([[1, 0], [7, 0], [8, 0]], array_column($this->scheduled, 'args'));
        self::assertSame([PaymentSyncService::HOOK], array_values(array_unique(array_column($this->scheduled, 'hook'))));
        $delays = array_column($this->scheduled, 'delay');
        self::assertSame($delays[0] + 1, $delays[1]);
        self::assertSame($delays[1] + 1, $delays[2]);
        self::assertSame(['checked' => 8, 'scheduled' => 3], array_intersect_key(MissingPaymentRecovery::lastResult() ?? [], ['checked' => 0, 'scheduled' => 0]));
        self::assertFalse(MissingPaymentRecovery::isRunning());
        self::assertArrayNotHasKey('meta_query', $this->queries[0]);
    }

    public function test_every_page_of_orders_is_checked(): void
    {
        for ($id = 1; $id <= 150; $id++) {
            $this->order($id);
        }

        MissingPaymentRecovery::start();
        MissingPaymentRecovery::runBatch();
        self::assertTrue(MissingPaymentRecovery::isRunning());
        MissingPaymentRecovery::runBatch();

        self::assertFalse(MissingPaymentRecovery::isRunning());
        self::assertSame(150, MissingPaymentRecovery::lastResult()['scheduled'] ?? null);
        self::assertSame([1, 2], array_column($this->queries, 'paged'));
    }

    public function test_nothing_happens_while_the_sync_status_is_being_cleared(): void
    {
        $this->options[SyncStatusReset::STATE_OPTION] = ['cleared' => 0];

        MissingPaymentRecovery::start();

        self::assertFalse(MissingPaymentRecovery::isRunning());
        self::assertSame([], $this->scheduled);
    }

    /** @param array<string, string> $meta */
    private function order(int $id, array $meta = ['_minox_invoice_id' => 'inv'], string $method = 'mollie_wc_gateway_ideal', bool $paid = true, string $transaction = 'tr'): void
    {
        $order = Mockery::mock(WC_Order::class);
        $order->shouldReceive('get_id')->andReturn($id);
        $order->shouldReceive('get_meta')->andReturnUsing(static fn (string $key): string => $meta[$key] ?? '');
        $order->shouldReceive('is_paid')->andReturn($paid);
        $order->shouldReceive('get_payment_method')->andReturn($method);
        $order->shouldReceive('get_date_paid')->andReturn($paid ? new WC_DateTime('2026-12-01T10:00:00+00:00') : null);
        $order->shouldReceive('get_transaction_id')->andReturn($transaction);
        $this->orders[] = $order;
    }
}
