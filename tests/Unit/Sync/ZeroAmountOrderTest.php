<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use Brain\Monkey;
use KBDataSolutions\Sdk\Client;
use MinoxWooCommerce\Sync\IntegrationSettings;
use MinoxWooCommerce\Sync\OrderSyncService;
use MinoxWooCommerce\Tests\Fakes\FakeOrder;
use PHPUnit\Framework\TestCase;

final class ZeroAmountOrderTest extends TestCase
{
    private int $clientsMade = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_an_order_of_zero_is_not_sent_when_the_settings_say_so_and_is_noted_once(): void
    {
        $order = new FakeOrder(10);
        $order->total = '0.00';
        $settings = $this->settings(sendZeroOrders: false);

        $first = (new OrderSyncService())->syncOrder($order, $settings);
        $second = (new OrderSyncService())->syncOrder($order, $settings);

        self::assertTrue($first->isNotSent());
        self::assertTrue($second->isNotSent());
        self::assertSame('yes', $order->meta[OrderSyncService::META_NOT_SENT]);
        self::assertCount(1, $order->notes);
        self::assertStringContainsString('order total is 0', $order->notes[0]);
        self::assertSame(0, $this->clientsMade);
    }

    public function test_an_order_with_an_amount_is_sent_whatever_the_setting(): void
    {
        $order = new FakeOrder(10);
        $order->total = '0.01';

        $outcome = (new OrderSyncService())->syncOrder($order, $this->settings(sendZeroOrders: false));

        self::assertFalse($outcome->isNotSent());
        self::assertSame(1, $this->clientsMade);
    }

    public function test_an_order_of_zero_is_sent_by_default(): void
    {
        $order = new FakeOrder(10);
        $order->total = '0.00';

        $outcome = (new OrderSyncService())->syncOrder($order, $this->settings(sendZeroOrders: true));

        self::assertFalse($outcome->isNotSent());
        self::assertSame(1, $this->clientsMade);
        self::assertArrayNotHasKey(OrderSyncService::META_NOT_SENT, $order->meta);
    }

    private function settings(bool $sendZeroOrders): IntegrationSettings
    {
        $test = $this;

        return new class ($sendZeroOrders, function () use ($test): void {
            $test->clientsMade++;
        }) implements IntegrationSettings {
            /** @param \Closure(): void $onClient */
            public function __construct(private readonly bool $sendZeroOrders, private readonly \Closure $onClient)
            {
            }
            public function isConfigured(): bool
            {
                return true;
            }
            public function syncTriggerStatus(): string
            {
                return 'processing';
            }
            public function attachPdfInvoice(): bool
            {
                return false;
            }
            public function syncRefunds(): bool
            {
                return true;
            }
            public function syncZeroOrders(): bool
            {
                return $this->sendZeroOrders;
            }
            public function vatNumberMetaKey(): ?string
            {
                return null;
            }
            public function makeClient(): ?Client
            {
                ($this->onClient)();

                return null;
            }
        };
    }
}
