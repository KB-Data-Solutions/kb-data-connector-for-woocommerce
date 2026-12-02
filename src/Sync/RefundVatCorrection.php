<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use MinoxWooCommerce\Integration;
use WC_Order;
use WC_Order_Refund;

final class RefundVatCorrection
{
    public const string HOOK = 'minox_wc_correct_refund_vat';
    public const string DONE_OPTION = 'minox_wc_refund_vat_corrected';
    public const string META_PREVIOUS_INVOICE_ID = '_minox_corrected_from';

    private const string GROUP = 'minox-commerce';

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'ensureScheduled'], 45);
        add_action(self::HOOK, [self::class, 'run']);
    }

    public static function ensureScheduled(): void
    {
        if (get_option(self::DONE_OPTION) === 'yes' || !Integration::instance()->isConfigured()) {
            return;
        }

        if (!function_exists('as_schedule_single_action') || !function_exists('as_has_scheduled_action')) {
            return;
        }

        if (!as_has_scheduled_action(self::HOOK, [], self::GROUP)) {
            as_schedule_single_action(time() + 60, self::HOOK, [], self::GROUP);
        }
    }

    public static function run(): void
    {
        $ids = wc_get_orders([
            'type' => 'shop_order_refund',
            'limit' => -1,
            'return' => 'ids',
            'meta_query' => [['key' => OrderSyncService::META_INVOICE_ID, 'compare' => 'EXISTS']],
        ]);

        foreach (self::ids($ids) as $id) {
            $refund = wc_get_order($id);

            if (!$refund instanceof WC_Order_Refund || $refund->get_meta(self::META_PREVIOUS_INVOICE_ID) !== '') {
                continue;
            }

            $order = wc_get_order($refund->get_parent_id());

            if (!$order instanceof WC_Order || !OrderMapper::takesVatFromOrder($order, $refund)) {
                continue;
            }

            $refund->update_meta_data(self::META_PREVIOUS_INVOICE_ID, $refund->get_meta(OrderSyncService::META_INVOICE_ID));
            $refund->delete_meta_data(OrderSyncService::META_INVOICE_ID);
            $refund->save_meta_data();
            OrderSyncQueue::enqueueRefund($order->get_id(), $refund);
            $order->add_order_note(sprintf(
                /* translators: %d: refund ID */
                __('Minox Connector: the credit note for refund %d is sent again, now with the VAT of the order.', 'kb-data-connector-for-woocommerce'),
                $refund->get_id(),
            ));
        }

        update_option(self::DONE_OPTION, 'yes', false);
    }

    /** @return list<int> */
    private static function ids(mixed $result): array
    {
        return is_array($result) ? array_values(array_map('intval', array_filter($result, 'is_numeric'))) : [];
    }

    public static function keepEarlierVersion(WC_Order $order, WC_Order_Refund $refund): bool
    {
        $previous = $refund->get_meta(self::META_PREVIOUS_INVOICE_ID);

        if ($previous === '') {
            return false;
        }

        $refund->update_meta_data(OrderSyncService::META_INVOICE_ID, $previous);
        $refund->delete_meta_data(self::META_PREVIOUS_INVOICE_ID);
        $refund->save_meta_data();
        $order->add_order_note(sprintf(
            /* translators: %d: refund ID */
            __('Minox Connector: the credit note for refund %d is already booked or resolved in KB Data, so it was left unchanged.', 'kb-data-connector-for-woocommerce'),
            $refund->get_id(),
        ));

        return true;
    }
}
