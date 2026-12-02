<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Sync;

final class RejectionReasons
{
    public static function explain(?string $errorCode): ?string
    {
        return match ($errorCode) {
            'ICP_COMPANY_NAME_MISSING' => __('The order has 0% VAT for a buyer in another EU country with a VAT number, but without a company name in the billing address. Without a company name this is not an intra-Community supply (reverse charge). Add the company name to the billing address.', 'kb-data-connector-for-woocommerce'),
            'ICP_VAT_NUMBER_MISSING' => __('The order has 0% VAT for a business in another EU country, but no VAT number was sent. Check that the order holds the VAT number and that the VAT field in the Minox Connector settings is the right one.', 'kb-data-connector-for-woocommerce'),
            'ICP_VAT_NUMBER_INVALID' => __('The order has 0% VAT for a business in another EU country, but its VAT number is not formatted as a VAT number of that country (country code plus the right number of digits). Correct the VAT number in the order.', 'kb-data-connector-for-woocommerce'),
            'ZERO_VAT_WITHOUT_BUSINESS_DETAILS' => __('The order has 0% VAT for a buyer in another EU country without a company name or VAT number. For a business, add the company name to the billing address and the VAT number; a consumer always pays VAT.', 'kb-data-connector-for-woocommerce'),
            'REFUND_WITHOUT_VAT' => __('The credit note has no VAT for a consumer in another EU country. Check the VAT of the refund and of the order.', 'kb-data-connector-for-woocommerce'),
            default => null,
        };
    }
}
