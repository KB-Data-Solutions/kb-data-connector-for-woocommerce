<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use KBDataSolutions\Sdk\Exception\AuthenticationException;
use KBDataSolutions\Sdk\Invoice\Request\CreateInvoiceRequest;
use MinoxWooCommerce\Integration;
use Throwable;
use WC_Order;
use WC_Order_Refund;

class OrderSyncService
{
    public const string META_INVOICE_ID = '_minox_invoice_id';
    public const string META_NOT_SENT = '_minox_not_sent_zero_amount';

    private const string META_DEBTOR_ID = '_minox_debtor_id';

    public static function register(): void
    {
        add_action('woocommerce_order_status_changed', [self::class, 'handleStatusChange'], 10, 3);
        add_action('woocommerce_order_refunded', [self::class, 'handleRefund'], 10, 2);
    }

    public static function handleStatusChange(int $orderId, string $from, string $to): void
    {
        $integration = Integration::instance();

        if (!$integration->isConfigured() || $to !== $integration->syncTriggerStatus()) {
            return;
        }

        $order = wc_get_order($orderId);

        if (!$order instanceof WC_Order) {
            return;
        }

        OrderSyncQueue::enqueueOrder($order);
    }

    public static function handleRefund(int $orderId, int $refundId): void
    {
        $integration = Integration::instance();

        if (!$integration->isConfigured() || !$integration->syncRefunds()) {
            return;
        }

        $refund = wc_get_order($refundId);

        if (!$refund instanceof WC_Order_Refund) {
            return;
        }

        OrderSyncQueue::enqueueRefund($orderId, $refund);
    }

    public function syncOrder(WC_Order $order, IntegrationSettings $integration, bool $noteFailure = true): SyncOutcome
    {
        if ($order->get_meta(self::META_INVOICE_ID) !== '') {
            PaymentSyncService::schedule($order->get_id());
            return SyncOutcome::alreadySynced();
        }

        if (!$integration->syncZeroOrders() && self::isZeroAmount($order)) {
            self::noteNotSent($order);

            return SyncOutcome::notSent();
        }

        $client = $integration->makeClient();

        if ($client === null) {
            return SyncOutcome::skipped();
        }

        try {
            $mapper = new OrderMapper(new VatNumberResolver($integration->vatNumberMetaKey()));
            $pdf = new InvoicePdfResolver();
            $document = $integration->attachPdfInvoice() ? $pdf->resolve($order) : null;
            $invoiceRequest = $mapper->toInvoiceRequest($order, $document, $pdf->invoiceNumber($order, $integration->attachPdfInvoice()));
            $idempotencyKey = self::idempotencyKey('wc-order-'.$order->get_id(), $invoiceRequest);

            $debtor = $client->debtors()->create($invoiceRequest->debtor, $idempotencyKey.'-debtor');
            $order->update_meta_data(self::META_DEBTOR_ID, $debtor->id);

            $invoice = $client->invoices()->create($invoiceRequest, $idempotencyKey.'-invoice');
            $order->update_meta_data(self::META_INVOICE_ID, $invoice->id);
            $order->delete_meta_data(PreviousInvoice::META);
            $order->delete_meta_data(self::META_NOT_SENT);
            $order->save_meta_data();
            ConnectionHealth::recordSuccess();
            PaymentSyncService::schedule($order->get_id());

            $order->add_order_note(sprintf(
                /* translators: %s: status returned by KB Data */
                __('Minox Connector: customer and invoice sent to Minox (status: %s).', 'kb-data-connector-for-woocommerce'),
                $invoice->rawStatus,
            ));

            return SyncOutcome::synced();
        } catch (Throwable $exception) {
            $outcome = self::classify($exception, sprintf('Order %d', $order->get_id()));

            if ($noteFailure) {
                $order->add_order_note(sprintf(
                    /* translators: %s: reason the order could not be sent */
                    __('Minox Connector: sending failed: %s', 'kb-data-connector-for-woocommerce'),
                    self::noteText($exception, $outcome),
                ));
            }

            return $outcome;
        }
    }

    public function syncOrderRefund(WC_Order $order, WC_Order_Refund $refund, IntegrationSettings $integration, bool $noteFailure = true): SyncOutcome
    {
        if ($order->get_meta(self::META_INVOICE_ID) === '') {
            return SyncOutcome::skipped();
        }

        if ($refund->get_meta(self::META_INVOICE_ID) !== '') {
            return SyncOutcome::alreadySynced();
        }

        $client = $integration->makeClient();

        if ($client === null) {
            return SyncOutcome::skipped();
        }

        try {
            $mapper = new OrderMapper(new VatNumberResolver($integration->vatNumberMetaKey()));
            $pdf = new InvoicePdfResolver();
            $document = $integration->attachPdfInvoice() ? $pdf->resolveCreditNote($order, $refund) : null;
            $invoiceRequest = $mapper->toRefundInvoiceRequest($order, $refund, $document, $pdf->creditNoteNumber($refund, $integration->attachPdfInvoice()));
            $idempotencyKey = self::idempotencyKey('wc-order-'.$order->get_id().'-refund-'.$refund->get_id(), $invoiceRequest);

            $debtor = $client->debtors()->create($invoiceRequest->debtor, $idempotencyKey.'-debtor');
            $refund->update_meta_data(self::META_DEBTOR_ID, $debtor->id);

            $invoice = $client->invoices()->create($invoiceRequest, $idempotencyKey.'-invoice');
            $refund->update_meta_data(self::META_INVOICE_ID, $invoice->id);
            $refund->delete_meta_data(PreviousInvoice::META);
            $refund->save_meta_data();
            ConnectionHealth::recordSuccess();

            $order->add_order_note(sprintf(
                /* translators: %s: status returned by KB Data */
                __('Minox Connector: credit note for refund sent to Minox (status: %s).', 'kb-data-connector-for-woocommerce'),
                $invoice->rawStatus,
            ));

            return SyncOutcome::synced();
        } catch (Throwable $exception) {
            $outcome = self::classify($exception, sprintf('Terugbetaling %d (order %d)', $refund->get_id(), $order->get_id()));

            if ($noteFailure) {
                $order->add_order_note(sprintf(
                    /* translators: %s: reason the refund could not be sent */
                    __('Minox Connector: sending the refund failed: %s', 'kb-data-connector-for-woocommerce'),
                    self::noteText($exception, $outcome),
                ));
            }

            return $outcome;
        }
    }

    private static function idempotencyKey(string $prefix, CreateInvoiceRequest $request): string
    {
        $payload = json_encode($request->toArray(), \JSON_THROW_ON_ERROR);
        $document = $request->document !== null ? hash('sha256', $request->document->contents) : '';

        return $prefix.'-'.substr(hash('sha256', $payload.'|'.$document), 0, 16);
    }

    public static function isZeroAmount(WC_Order $order): bool
    {
        return round((float) $order->get_total(), 2) === 0.0;
    }

    private static function noteNotSent(WC_Order $order): void
    {
        if ($order->get_meta(self::META_NOT_SENT) !== '') {
            return;
        }

        $order->update_meta_data(self::META_NOT_SENT, 'yes');
        $order->save_meta_data();
        $order->add_order_note(__('Minox Connector: not sent to Minox. The order total is 0 and the connector settings say not to send such orders.', 'kb-data-connector-for-woocommerce'));
    }

    private static function classify(Throwable $exception, string $subject): SyncOutcome
    {
        if ($exception instanceof AuthenticationException) {
            ConnectionHealth::recordAuthFailure($exception->getMessage());
        }

        return SyncOutcome::fromException($exception, $subject);
    }

    private static function noteText(Throwable $exception, SyncOutcome $outcome): string
    {
        return (RejectionReasons::explain($outcome->errorCode) ?? $exception->getMessage()).' '.($outcome->retryable
            ? __('The connector retries automatically.', 'kb-data-connector-for-woocommerce')
            : __('This is not retried automatically; fix the cause and choose "Send to Minox again" in the order actions.', 'kb-data-connector-for-woocommerce'));
    }
}
