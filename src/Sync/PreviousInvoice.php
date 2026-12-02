<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

use WC_Order;
use WC_Order_Refund;

final class PreviousInvoice
{
    public const string META = '_minox_corrected_from';

    public static function setAside(WC_Order|WC_Order_Refund $object): void
    {
        $object->update_meta_data(self::META, $object->get_meta(OrderSyncService::META_INVOICE_ID));
        $object->delete_meta_data(OrderSyncService::META_INVOICE_ID);
        $object->save_meta_data();
    }

    public static function isSetAside(WC_Order|WC_Order_Refund $object): bool
    {
        return $object->get_meta(self::META) !== '';
    }

    public static function restore(WC_Order|WC_Order_Refund $object): bool
    {
        $previous = $object->get_meta(self::META);

        if ($previous === '') {
            return false;
        }

        $object->update_meta_data(OrderSyncService::META_INVOICE_ID, $previous);
        $object->delete_meta_data(self::META);
        $object->save_meta_data();

        return true;
    }
}
