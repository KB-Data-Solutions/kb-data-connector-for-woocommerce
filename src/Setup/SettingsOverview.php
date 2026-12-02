<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Setup;

final class SettingsOverview
{
    public static function render(
        int $waiting,
        int $failed,
        ?int $lastSuccess,
        ?string $authError,
        bool $paymentError,
        bool $paymentSynced,
    ): string {
        $needsAttention = $authError !== null || $failed > 0 || $paymentError;
        $connectionLabel = $authError !== null
            ? __('Connection needs attention', 'kb-data-connector-for-woocommerce')
            : ($lastSuccess !== null
                ? __('Last connection successful', 'kb-data-connector-for-woocommerce')
                : __('Not confirmed yet', 'kb-data-connector-for-woocommerce'));

        $html = '<section class="minox-wc-overview" aria-labelledby="minox-wc-overview-title">';
        $html .= '<div class="minox-wc-section-heading"><h2 id="minox-wc-overview-title">'
            .esc_html__('Your connection at a glance', 'kb-data-connector-for-woocommerce').'</h2>';
        if ($needsAttention) {
            $html .= '<span class="minox-wc-badge is-warning">'
                .esc_html__('Action needed', 'kb-data-connector-for-woocommerce').'</span>';
        }
        $html .= '</div>';

        $html .= '<dl class="minox-wc-status-grid"><div><dt>'.esc_html__('Connection with KB Data', 'kb-data-connector-for-woocommerce').'</dt>';
        $html .= '<dd><strong>'.esc_html($connectionLabel).'</strong>';
        if ($lastSuccess !== null) {
            $date = wp_date('d-m-Y H:i', $lastSuccess);
            $html .= '<span class="minox-wc-help">'.esc_html($authError !== null
                ? sprintf(__('Last success: %s', 'kb-data-connector-for-woocommerce'), $date)
                : $date).'</span>';
        }
        if ($authError !== null) {
            $html .= '<a href="#minox-wc-advanced">'.esc_html__('Check connection details', 'kb-data-connector-for-woocommerce').'</a>';
        }
        $html .= '</dd></div><div><dt>'.esc_html__('Order delivery', 'kb-data-connector-for-woocommerce').'</dt><dd>';
        $html .= '<strong>'.esc_html(sprintf(__('%d waiting to be sent', 'kb-data-connector-for-woocommerce'), $waiting)).'</strong>';
        $html .= '<span class="minox-wc-help">'.esc_html(sprintf(__('%d need attention', 'kb-data-connector-for-woocommerce'), $failed)).'</span>';
        if ($waiting + $failed > 0) {
            $html .= '<a href="#minox-wc-delivery">'.esc_html__('View delivery details', 'kb-data-connector-for-woocommerce').'</a>';
        }
        $html .= '</dd></div><div><dt>'.esc_html__('Payment methods', 'kb-data-connector-for-woocommerce').'</dt><dd><strong>';
        $html .= esc_html($paymentError
            ? __('Synchronisation needs attention', 'kb-data-connector-for-woocommerce')
            : ($paymentSynced
                ? __('Previously sent to KB Data', 'kb-data-connector-for-woocommerce')
                : __('No synchronisation recorded yet', 'kb-data-connector-for-woocommerce')));
        $html .= '</strong><a href="#minox-wc-payment-methods">'.esc_html($paymentError
            ? __('Review and try again', 'kb-data-connector-for-woocommerce')
            : __('Manage payment methods', 'kb-data-connector-for-woocommerce')).'</a></dd></div></dl>';
        $html .= '<p class="minox-wc-help">'.esc_html__('This is the delivery status known to this shop. Check the KB Data portal for the booking status in Minox.', 'kb-data-connector-for-woocommerce').'</p></section>';

        return $html;
    }
}
