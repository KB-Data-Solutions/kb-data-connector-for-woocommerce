<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use Brain\Monkey;
use Brain\Monkey\Functions;
use MinoxWooCommerce\Sync\OrderSyncQueue;
use MinoxWooCommerce\Sync\OrderSyncService;
use MinoxWooCommerce\Sync\RefundVatCorrection;
use Mockery;
use PHPUnit\Framework\TestCase;
use WC_Order;
use WC_Order_Refund;

final class RefundVatCorrectionTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    /** @var list<array{hook: string, args: array<int, mixed>}> */
    private array $scheduled = [];

    /** @var array<int, object> */
    private array $store = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        Functions\when('get_option')->alias(fn (string $key, mixed $default = false): mixed => $this->options[$key] ?? $default);
        Functions\when('update_option')->alias(function (string $key, mixed $value): bool {
            $this->options[$key] = $value;

            return true;
        });
        Functions\when('as_has_scheduled_action')->justReturn(false);
        Functions\when('as_get_scheduled_actions')->justReturn([]);
        Functions\when('as_schedule_single_action')->alias(function (int $timestamp, string $hook, array $args = []): int {
            $this->scheduled[] = ['hook' => $hook, 'args' => $args];

            return 1;
        });
        Functions\when('wc_get_order')->alias(fn (int $id): object|false => $this->store[$id] ?? false);
        Functions\when('wc_get_orders')->alias(fn (): array => array_keys(array_filter($this->store, static fn (object $object): bool => $object instanceof WC_Order_Refund)));
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function test_only_amount_refunds_of_taxed_orders_are_sent_again_once(): void
    {
        $taxedOrder = $this->order(10, '131.46', '22.82');
        $untaxedOrder = $this->order(11, '50.00', '0.00');
        $amountRefund = $this->refund(20, 10, '-131.46', '0.00', [], 'inv-20');
        $refundWithTax = $this->refund(21, 10, '-25.00', '-4.34', [], 'inv-21');
        $untaxedRefund = $this->refund(22, 11, '-50.00', '0.00', [], 'inv-22');
        $taxedOrder->expects('add_order_note')->once();
        $untaxedOrder->expects('add_order_note')->never();

        RefundVatCorrection::run();

        self::assertSame('inv-20', $amountRefund->meta[RefundVatCorrection::META_PREVIOUS_INVOICE_ID]);
        self::assertArrayNotHasKey(OrderSyncService::META_INVOICE_ID, $amountRefund->meta);
        self::assertSame(OrderSyncQueue::STATUS_PENDING, $amountRefund->meta[OrderSyncQueue::META_STATUS]);
        self::assertSame([['hook' => OrderSyncQueue::REFUND_HOOK, 'args' => [10, 20]]], $this->scheduled);
        self::assertSame('inv-21', $refundWithTax->meta[OrderSyncService::META_INVOICE_ID]);
        self::assertSame('inv-22', $untaxedRefund->meta[OrderSyncService::META_INVOICE_ID]);
        self::assertSame('yes', $this->options[RefundVatCorrection::DONE_OPTION]);
    }

    public function test_keeping_the_earlier_version_restores_its_invoice_id(): void
    {
        $order = $this->order(10, '131.46', '22.82');
        $order->expects('add_order_note')->once();
        $refund = $this->refund(20, 10, '-131.46', '0.00', [], '');
        $refund->meta[RefundVatCorrection::META_PREVIOUS_INVOICE_ID] = 'inv-20';

        self::assertTrue(RefundVatCorrection::keepEarlierVersion($order, $refund));
        self::assertSame('inv-20', $refund->meta[OrderSyncService::META_INVOICE_ID]);
        self::assertArrayNotHasKey(RefundVatCorrection::META_PREVIOUS_INVOICE_ID, $refund->meta);
        self::assertFalse(RefundVatCorrection::keepEarlierVersion($order, $refund));
    }

    private function order(int $id, string $total, string $tax): WC_Order&Mockery\MockInterface
    {
        $order = Mockery::mock(WC_Order::class);
        $order->allows('get_id')->andReturn($id);
        $order->allows('get_total')->andReturn($total);
        $order->allows('get_total_tax')->andReturn($tax);
        $this->store[$id] = $order;

        return $order;
    }

    /** @param list<object> $items */
    private function refund(int $id, int $parentId, string $total, string $tax, array $items, string $invoiceId): object
    {
        $refund = new class ($id, $parentId, $total, $tax, $items) extends WC_Order_Refund {
            /** @var array<string, mixed> */
            public array $meta = [];

            /** @param list<object> $items */
            public function __construct(private readonly int $id, private readonly int $parentId, private readonly string $total, private readonly string $tax, private readonly array $items)
            {
            }

            public function get_id(): int
            {
                return $this->id;
            }

            public function get_parent_id(): int
            {
                return $this->parentId;
            }

            public function get_total(): string
            {
                return $this->total;
            }

            public function get_total_tax(): string
            {
                return $this->tax;
            }

            /** @return array<int, object> */
            public function get_items(mixed $types = ''): array
            {
                return $this->items;
            }

            public function get_meta(string $key): string
            {
                return (string) ($this->meta[$key] ?? '');
            }

            public function update_meta_data(string $key, mixed $value): void
            {
                $this->meta[$key] = $value;
            }

            public function delete_meta_data(string $key): void
            {
                unset($this->meta[$key]);
            }
        };

        if ($invoiceId !== '') {
            $refund->meta[OrderSyncService::META_INVOICE_ID] = $invoiceId;
        }

        $this->store[$id] = $refund;

        return $refund;
    }
}
