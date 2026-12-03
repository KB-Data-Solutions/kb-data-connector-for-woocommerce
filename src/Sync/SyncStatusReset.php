<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use WC_Abstract_Order;

final class SyncStatusReset
{
    public const string HOOK = 'minox_wc_reset_sync_status';
    public const string STATE_OPTION = 'minox_wc_sync_reset';
    public const string RESULT_OPTION = 'minox_wc_sync_reset_result';

    public const array META_KEYS = [
        OrderSyncService::META_INVOICE_ID,
        OrderSyncService::META_DEBTOR_ID,
        OrderSyncService::META_NOT_SENT,
        OrderSyncQueue::META_STATUS,
        OrderSyncQueue::META_ATTEMPTS,
        OrderSyncQueue::META_ERROR,
        PreviousInvoice::META,
        PaymentSyncService::META_PAYMENT_ID,
        PaymentSyncService::META_SNAPSHOT,
    ];

    private const array PENDING_HOOKS = [
        OrderSyncQueue::ORDER_HOOK,
        OrderSyncQueue::REFUND_HOOK,
        PaymentSyncService::HOOK,
        ImportJobService::BATCH_HOOK,
        MissingPaymentRecovery::HOOK,
    ];

    private const array TYPES = ['shop_order', 'shop_order_refund'];

    private const string GROUP = 'minox-commerce';
    private const int BATCH_SIZE = 100;
    private const int MAX_ROUNDS = 5000;

    public static function register(): void
    {
        add_action(self::HOOK, [self::class, 'runBatch']);
    }

    public static function start(): void
    {
        if (function_exists('as_unschedule_all_actions')) {
            foreach (self::PENDING_HOOKS as $hook) {
                as_unschedule_all_actions($hook);
            }
        }

        delete_option(ImportJobService::STATE_OPTION);
        delete_option(self::RESULT_OPTION);
        delete_option(MissingPaymentRecovery::STATE_OPTION);
        delete_option(MissingPaymentRecovery::RESULT_OPTION);
        update_option(self::STATE_OPTION, ['started_at' => time(), 'type' => self::TYPES[0], 'page' => 1, 'cleared' => 0, 'rounds' => 0], false);
        self::scheduleBatch();
    }

    public static function isRunning(): bool
    {
        return is_array(get_option(self::STATE_OPTION));
    }

    /** @return array{cleared: int}|null */
    public static function progress(): ?array
    {
        $state = get_option(self::STATE_OPTION);

        return is_array($state) ? ['cleared' => (int) ($state['cleared'] ?? 0)] : null;
    }

    /** @return array{cleared: int, finished_at: int, complete: bool}|null */
    public static function lastResult(): ?array
    {
        $result = get_option(self::RESULT_OPTION);

        if (!is_array($result)) {
            return null;
        }

        return [
            'cleared' => (int) ($result['cleared'] ?? 0),
            'finished_at' => (int) ($result['finished_at'] ?? 0),
            'complete' => ($result['complete'] ?? true) === true,
        ];
    }

    public static function runBatch(): void
    {
        $state = get_option(self::STATE_OPTION);

        if (!is_array($state)) {
            return;
        }

        $type = in_array($state['type'] ?? null, self::TYPES, true) ? (string) $state['type'] : self::TYPES[0];
        $page = max(1, (int) ($state['page'] ?? 1));
        $batch = self::page($type, $page);
        $cleared = 0;

        foreach ($batch as $object) {
            if (self::clear($object)) {
                $cleared++;
            }
        }

        $state['cleared'] = (int) ($state['cleared'] ?? 0) + $cleared;
        $state['rounds'] = (int) ($state['rounds'] ?? 0) + 1;

        if (count($batch) === self::BATCH_SIZE) {
            $state['type'] = $type;
            $state['page'] = $page + 1;
        } elseif ($type !== self::TYPES[count(self::TYPES) - 1]) {
            $state['type'] = self::TYPES[(int) array_search($type, self::TYPES, true) + 1];
            $state['page'] = 1;
        } else {
            self::finish((int) $state['cleared'], true);

            return;
        }

        if ($state['rounds'] >= self::MAX_ROUNDS) {
            self::finish((int) $state['cleared'], false);

            return;
        }

        update_option(self::STATE_OPTION, $state, false);
        self::scheduleBatch();
    }

    private static function clear(WC_Abstract_Order $object): bool
    {
        $changed = false;

        foreach (self::META_KEYS as $key) {
            if ($object->meta_exists($key)) {
                $object->delete_meta_data($key);
                $changed = true;
            }
        }

        if ($changed) {
            $object->save_meta_data();
        }

        return $changed;
    }

    /** @return list<WC_Abstract_Order> */
    private static function page(string $type, int $page): array
    {
        $found = wc_get_orders([
            'type' => $type,
            'limit' => self::BATCH_SIZE,
            'paged' => $page,
            'orderby' => 'ID',
            'order' => 'ASC',
            'return' => 'objects',
        ]);

        if (!is_array($found)) {
            return [];
        }

        return array_values(array_filter($found, static fn (mixed $object): bool => $object instanceof WC_Abstract_Order));
    }

    private static function finish(int $cleared, bool $complete): void
    {
        delete_option(self::STATE_OPTION);
        update_option(self::RESULT_OPTION, ['cleared' => $cleared, 'finished_at' => time(), 'complete' => $complete], false);
    }

    private static function scheduleBatch(): void
    {
        if (function_exists('as_schedule_single_action')) {
            as_schedule_single_action(time(), self::HOOK, [], self::GROUP);
        }
    }
}
