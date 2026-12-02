<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use WC_Order;

final class OrderResend
{
    public static function resend(WC_Order $order): void
    {
        if ($order->get_meta(OrderSyncService::META_INVOICE_ID) !== '') {
            PreviousInvoice::setAside($order);
            $order->add_order_note(__('Minox Connector: the order is sent to Minox again with its current details. KB Data only replaces an invoice whose booking failed; a booked invoice stays as it is.', 'kb-data-connector-for-woocommerce'));
        }

        OrderSyncQueue::retryOrder($order);
    }

    public static function keepEarlierVersion(WC_Order $order, SyncOutcome $outcome): bool
    {
        if (!PreviousInvoice::restore($order)) {
            return false;
        }

        if ($outcome->isAlreadySubmitted()) {
            $order->add_order_note(__('Minox Connector: the invoice is already booked, still being processed or resolved by hand in KB Data, so it was left unchanged.', 'kb-data-connector-for-woocommerce'));

            return true;
        }

        $order->add_order_note(sprintf(
            /* translators: %s: why KB Data did not accept the corrected order */
            __('Minox Connector: the corrected order was not accepted, so the earlier version stays in KB Data. %s Fix the cause and send the order again.', 'kb-data-connector-for-woocommerce'),
            RejectionReasons::explain($outcome->errorCode) ?? (string) $outcome->message,
        ));

        return true;
    }
}
