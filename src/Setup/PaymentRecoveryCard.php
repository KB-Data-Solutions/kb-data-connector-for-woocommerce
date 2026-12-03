<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Setup;

final class PaymentRecoveryCard
{
    public const string ACTION = 'minox_wc_recover_payments';
    public const string NONCE_ACTION = 'minox_wc_recover_payments';

    /**
     * @param array{checked: int, scheduled: int}|null $progress
     * @param array{checked: int, scheduled: int, finished_at: int, complete: bool}|null $result
     */
    public static function render(?array $progress, ?array $result, bool $blocked): string
    {
        $html = '<section id="minox-wc-payment-recovery" class="minox-wc-card" aria-labelledby="minox-wc-payment-recovery-title">';
        $html .= '<h2 id="minox-wc-payment-recovery-title">'.esc_html__('Missing payments', 'kb-data-connector-for-woocommerce').'</h2>';

        if ($progress !== null) {
            $html .= '<div class="notice notice-info inline"><p>'.esc_html(sprintf(
                /* translators: 1: orders checked, 2: payments planned */
                __('Checking orders: %1$d checked, %2$d payments planned so far.', 'kb-data-connector-for-woocommerce'),
                $progress['checked'],
                $progress['scheduled'],
            )).'</p></div>';
        } elseif ($result !== null) {
            $html .= '<div class="notice '.($result['complete'] ? 'notice-success' : 'notice-warning').' inline"><p>'.esc_html(sprintf(
                /* translators: 1: orders checked, 2: payments planned, 3: date and time */
                __('%1$d orders checked, %2$d payments planned on %3$s. They are sent in the background, about one per second.', 'kb-data-connector-for-woocommerce'),
                $result['checked'],
                $result['scheduled'],
                wp_date('j F Y H:i', $result['finished_at']),
            )).($result['complete'] ? '' : ' '.esc_html__('Not every order could be checked; start again.', 'kb-data-connector-for-woocommerce')).'</p></div>';
        }

        $html .= '<p class="minox-wc-help">'.esc_html__('Sends the payment confirmation of paid orders whose invoice was sent but whose payment never was. No order or invoice is sent again, and a payment KB Data already has is not booked twice.', 'kb-data-connector-for-woocommerce').'</p>';
        $html .= '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        $html .= wp_nonce_field(self::NONCE_ACTION, '_wpnonce', true, false);
        $html .= '<input type="hidden" name="action" value="'.esc_attr(self::ACTION).'">';
        $html .= '<p><button type="submit" class="button"'.($progress !== null || $blocked ? ' disabled' : '').'>'
            .esc_html__('Send missing payments', 'kb-data-connector-for-woocommerce').'</button></p>';
        $html .= '</form></section>';

        return $html;
    }
}
