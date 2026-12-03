<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use WC_Order;

final class MissingPaymentRecovery
{
    public const string HOOK = 'minox_wc_recover_payments';
    public const string STATE_OPTION = 'minox_wc_payment_recovery';
    public const string RESULT_OPTION = 'minox_wc_payment_recovery_result';

    private const string GROUP = 'minox-commerce';
    private const int BATCH_SIZE = 100;
    private const int SECONDS_BETWEEN_PAYMENTS = 1;
    private const int MAX_ROUNDS = 5000;

    public static function register(): void
    {
        add_action(self::HOOK, [self::class, 'runBatch']);
    }

    public static function start(): void
    {
        if (self::isRunning() || SyncStatusReset::isRunning()) {
            return;
        }

        delete_option(self::RESULT_OPTION);
        update_option(self::STATE_OPTION, ['page' => 1, 'checked' => 0, 'scheduled' => 0, 'next_at' => time()], false);
        self::scheduleBatch();
    }

    public static function isRunning(): bool
    {
        return is_array(get_option(self::STATE_OPTION));
    }

    /** @return array{checked: int, scheduled: int}|null */
    public static function progress(): ?array
    {
        $state = get_option(self::STATE_OPTION);

        return is_array($state) ? ['checked' => (int) ($state['checked'] ?? 0), 'scheduled' => (int) ($state['scheduled'] ?? 0)] : null;
    }

    /** @return array{checked: int, scheduled: int, finished_at: int, complete: bool}|null */
    public static function lastResult(): ?array
    {
        $result = get_option(self::RESULT_OPTION);

        if (!is_array($result)) {
            return null;
        }

        return [
            'checked' => (int) ($result['checked'] ?? 0),
            'scheduled' => (int) ($result['scheduled'] ?? 0),
            'finished_at' => (int) ($result['finished_at'] ?? 0),
            'complete' => ($result['complete'] ?? true) === true,
        ];
    }

    public static function runBatch(): void
    {
        $state = get_option(self::STATE_OPTION);

        if (!is_array($state) || SyncStatusReset::isRunning()) {
            return;
        }

        $page = max(1, (int) ($state['page'] ?? 1));
        $checked = (int) ($state['checked'] ?? 0);
        $scheduled = (int) ($state['scheduled'] ?? 0);
        $nextAt = max(time(), (int) ($state['next_at'] ?? 0));
        $orders = self::page($page);

        foreach ($orders as $order) {
            $checked++;

            if (!PaymentSyncService::isOwed($order)) {
                continue;
            }

            $nextAt += self::SECONDS_BETWEEN_PAYMENTS;
            PaymentSyncService::schedule($order->get_id(), $nextAt - time());
            $scheduled++;
        }

        $full = count($orders) === self::BATCH_SIZE;

        if ($full && $page < self::MAX_ROUNDS) {
            update_option(self::STATE_OPTION, ['page' => $page + 1, 'checked' => $checked, 'scheduled' => $scheduled, 'next_at' => $nextAt], false);
            self::scheduleBatch();

            return;
        }

        delete_option(self::STATE_OPTION);
        update_option(self::RESULT_OPTION, ['checked' => $checked, 'scheduled' => $scheduled, 'finished_at' => time(), 'complete' => !$full], false);
    }

    /** @return list<WC_Order> */
    private static function page(int $page): array
    {
        $found = wc_get_orders([
            'type' => 'shop_order',
            'limit' => self::BATCH_SIZE,
            'paged' => $page,
            'orderby' => 'ID',
            'order' => 'ASC',
            'return' => 'objects',
        ]);

        if (!is_array($found)) {
            return [];
        }

        return array_values(array_filter($found, static fn (mixed $order): bool => $order instanceof WC_Order));
    }

    private static function scheduleBatch(): void
    {
        if (function_exists('as_schedule_single_action')) {
            as_schedule_single_action(time(), self::HOOK, [], self::GROUP);
        }
    }
}
