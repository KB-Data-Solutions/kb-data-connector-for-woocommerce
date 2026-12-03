<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Sync\ImportJobService;
use MinoxWooCommerce\Sync\MissingPaymentRecovery;
use MinoxWooCommerce\Sync\OrderSyncQueue;
use MinoxWooCommerce\Sync\OrderSyncService;
use MinoxWooCommerce\Sync\PaymentSyncService;
use MinoxWooCommerce\Sync\SyncStatusReset;
use Mockery;
use PHPUnit\Framework\TestCase;
use WC_Order;
use WC_Order_Refund;

final class SyncStatusResetTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    /** @var list<string> */
    private array $scheduled = [];

    /** @var list<string> */
    private array $unscheduled = [];

    /** @var list<object> */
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
        Functions\when('as_unschedule_all_actions')->alias(function (string $hook): void {
            $this->unscheduled[] = $hook;
        });
        Functions\when('as_schedule_single_action')->alias(function (int $timestamp, string $hook): int {
            $this->scheduled[] = $hook;

            return 1;
        });
        Functions\when('wc_get_orders')->alias(function (array $query): array {
            $this->queries[] = $query;
            $ofType = array_values(array_filter($this->orders, static fn (object $order): bool => $order->type === $query['type']));

            return array_slice($ofType, ((int) $query['paged'] - 1) * (int) $query['limit'], (int) $query['limit']);
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_starting_cancels_pending_deliveries_and_clears_in_the_background(): void
    {
        $this->options[ImportJobService::STATE_OPTION] = ['job_id' => 'job-1'];

        SyncStatusReset::start();

        self::assertTrue(SyncStatusReset::isRunning());
        self::assertSame(['cleared' => 0], SyncStatusReset::progress());
        self::assertArrayNotHasKey(ImportJobService::STATE_OPTION, $this->options);
        self::assertSame([OrderSyncQueue::ORDER_HOOK, OrderSyncQueue::REFUND_HOOK, PaymentSyncService::HOOK, ImportJobService::BATCH_HOOK, MissingPaymentRecovery::HOOK], $this->unscheduled);
        self::assertSame([SyncStatusReset::HOOK], $this->scheduled);
    }

    public function test_every_sync_marker_is_removed_but_a_confirmed_cash_payment_is_kept(): void
    {
        $order = $this->order([
            OrderSyncService::META_INVOICE_ID => 'inv-1',
            OrderSyncService::META_DEBTOR_ID => 'deb-1',
            OrderSyncQueue::META_STATUS => 'failed',
            OrderSyncQueue::META_ERROR => 'refused',
            OrderSyncQueue::META_ATTEMPTS => '3',
            PaymentSyncService::META_PAYMENT_ID => 'pay-1',
            PaymentSyncService::META_SNAPSHOT => '{}',
            '_minox_corrected_from' => 'inv-0',
            '_minox_cash_confirmed_at' => '2026-12-01T10:00:00+00:00',
        ]);
        $refund = $this->refund([OrderSyncService::META_INVOICE_ID => 'inv-2']);
        $zero = $this->order([OrderSyncService::META_NOT_SENT => 'yes']);
        SyncStatusReset::start();

        SyncStatusReset::runBatch();
        SyncStatusReset::runBatch();

        self::assertSame(['_minox_cash_confirmed_at' => '2026-12-01T10:00:00+00:00'], $order->meta);
        self::assertSame([], $refund->meta);
        self::assertSame([], $zero->meta);
        self::assertSame(3, $order->saved + $refund->saved + $zero->saved);
        self::assertFalse(SyncStatusReset::isRunning());
        self::assertSame(3, SyncStatusReset::lastResult()['cleared'] ?? null);
        self::assertTrue(SyncStatusReset::lastResult()['complete'] ?? false);
    }

    public function test_all_orders_and_then_all_refunds_are_paged_through_by_id_without_relying_on_a_meta_filter(): void
    {
        for ($i = 0; $i < 150; $i++) {
            $this->order($i % 3 === 0 ? [] : [OrderSyncService::META_INVOICE_ID => 'inv-'.$i]);
        }
        $this->refund([OrderSyncService::META_INVOICE_ID => 'inv-r']);
        SyncStatusReset::start();

        SyncStatusReset::runBatch();
        self::assertTrue(SyncStatusReset::isRunning());
        SyncStatusReset::runBatch();
        self::assertTrue(SyncStatusReset::isRunning());
        SyncStatusReset::runBatch();

        self::assertFalse(SyncStatusReset::isRunning());
        self::assertSame(101, SyncStatusReset::lastResult()['cleared'] ?? null);
        self::assertSame([], array_merge(...array_map(static fn (object $order): array => $order->meta, $this->orders)));
        self::assertSame(
            [['shop_order', 1], ['shop_order', 2], ['shop_order_refund', 1]],
            array_map(static fn (array $query): array => [$query['type'], $query['paged']], $this->queries),
        );
        foreach ($this->queries as $query) {
            self::assertArrayNotHasKey('meta_query', $query);
            self::assertSame('ID', $query['orderby']);
            self::assertSame('ASC', $query['order']);
        }
    }

    public function test_an_order_without_markers_is_not_saved(): void
    {
        $untouched = $this->order(['_minox_cash_confirmed_at' => '2026-12-01T10:00:00+00:00']);
        SyncStatusReset::start();

        SyncStatusReset::runBatch();
        SyncStatusReset::runBatch();

        self::assertSame(0, $untouched->saved);
        self::assertSame(0, SyncStatusReset::lastResult()['cleared'] ?? null);
    }

    public function test_a_batch_without_a_started_reset_does_nothing(): void
    {
        $order = $this->order([OrderSyncService::META_INVOICE_ID => 'inv-1']);

        SyncStatusReset::runBatch();

        self::assertSame([OrderSyncService::META_INVOICE_ID => 'inv-1'], $order->meta);
    }

    public function test_orders_are_not_sent_while_the_reset_runs(): void
    {
        SyncStatusReset::start();
        Functions\expect('wc_get_order')->never();

        OrderSyncQueue::handleOrder(10);
        OrderSyncQueue::handleRefund(10, 20);
        OrderSyncQueue::handleReconcile();
        ImportJobService::handlePoll();
        ImportJobService::handleBatch('job-1');

        self::assertTrue(SyncStatusReset::isRunning());
    }

    /** @param array<string, string> $meta */
    private function order(array $meta): object
    {
        $order = new class extends WC_Order {
            /** @var array<string, string> */
            public array $meta = [];

            public string $type = 'shop_order';

            public function meta_exists(string $key): bool
            {
                return array_key_exists($key, $this->meta);
            }

            public int $saved = 0;

            public function get_meta(string $key): mixed
            {
                return $this->meta[$key] ?? '';
            }

            public function delete_meta_data(string $key): void
            {
                unset($this->meta[$key]);
            }

            public function save_meta_data(): void
            {
                $this->saved++;
            }
        };
        $order->meta = $meta;
        $this->orders[] = $order;

        return $order;
    }

    /** @param array<string, string> $meta */
    private function refund(array $meta): object
    {
        $refund = new class extends WC_Order_Refund {
            /** @var array<string, string> */
            public array $meta = [];

            public string $type = 'shop_order_refund';

            public function meta_exists(string $key): bool
            {
                return array_key_exists($key, $this->meta);
            }

            public int $saved = 0;

            public function get_meta(string $key): string
            {
                return $this->meta[$key] ?? '';
            }

            public function delete_meta_data(string $key): void
            {
                unset($this->meta[$key]);
            }

            public function save_meta_data(): void
            {
                $this->saved++;
            }
        };
        $refund->meta = $meta;
        $this->orders[] = $refund;

        return $refund;
    }
}
