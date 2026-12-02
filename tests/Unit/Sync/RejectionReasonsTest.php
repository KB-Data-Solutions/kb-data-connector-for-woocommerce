<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Tests\Unit\Sync;

use MinoxWooCommerce\Sync\RejectionReasons;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RejectionReasonsTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function reasons(): array
    {
        return [
            'company name' => ['ICP_COMPANY_NAME_MISSING', 'Add the company name to the billing address'],
            'missing VAT number' => ['ICP_VAT_NUMBER_MISSING', 'the VAT field in the Minox Connector settings'],
            'invalid VAT number' => ['ICP_VAT_NUMBER_INVALID', 'Correct the VAT number in the order'],
            'no business details' => ['ZERO_VAT_WITHOUT_BUSINESS_DETAILS', 'a consumer always pays VAT'],
            'refund' => ['REFUND_WITHOUT_VAT', 'Check the VAT of the refund'],
        ];
    }

    #[DataProvider('reasons')]
    public function test_each_reason_says_what_to_correct(string $code, string $correction): void
    {
        self::assertStringContainsString($correction, (string) RejectionReasons::explain($code));
    }

    public function test_other_codes_keep_the_message_from_kb_data(): void
    {
        self::assertNull(RejectionReasons::explain('INVALID_INVOICE_TOTALS'));
        self::assertNull(RejectionReasons::explain(null));
    }
}
