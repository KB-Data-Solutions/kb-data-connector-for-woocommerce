<?php

declare(strict_types=1);

namespace MinoxWooCommerce\Setup;

final class SyncResetCard
{
    public const string ACTION = 'minox_wc_reset_sync_status';
    public const string NONCE_ACTION = 'minox_wc_reset_sync_status';

    public static function confirmationWord(): string
    {
        return __('RESET', 'kb-data-connector-for-woocommerce');
    }

    /**
     * @param array{cleared: int}|null $progress
     * @param array{cleared: int, finished_at: int, complete: bool}|null $result
     */
    public static function render(?array $progress, ?array $result, string $notice = ''): string
    {
        $word = self::confirmationWord();
        $html = '<section id="minox-wc-sync-reset" class="minox-wc-card minox-wc-danger-zone" aria-labelledby="minox-wc-sync-reset-title">';
        $html .= '<h2 id="minox-wc-sync-reset-title">'.esc_html__('Start over', 'kb-data-connector-for-woocommerce').'</h2>';

        if ($notice === 'wrong_confirmation') {
            $html .= '<div class="notice notice-error inline"><p>'.esc_html(sprintf(
                /* translators: %s: the word to type */
                __('Nothing was cleared: type %s exactly to confirm.', 'kb-data-connector-for-woocommerce'),
                $word,
            )).'</p></div>';
        }

        if ($progress !== null) {
            $html .= '<div class="notice notice-info inline"><p>'.esc_html(sprintf(
                /* translators: %d: number of orders and refunds cleared so far */
                _n('Clearing the sync status: %d order or refund done so far. Nothing is sent to Minox until it is finished.', 'Clearing the sync status: %d orders and refunds done so far. Nothing is sent to Minox until it is finished.', $progress['cleared'], 'kb-data-connector-for-woocommerce'),
                $progress['cleared'],
            )).'</p></div>';
        } elseif ($result !== null) {
            $html .= '<div class="notice '.($result['complete'] ? 'notice-success' : 'notice-warning').' inline"><p>'.esc_html(sprintf(
                /* translators: 1: number of orders and refunds, 2: date and time */
                _n('Sync status cleared for %1$d order or refund on %2$s.', 'Sync status cleared for %1$d orders and refunds on %2$s.', $result['cleared'], 'kb-data-connector-for-woocommerce'),
                $result['cleared'],
                wp_date('j F Y H:i', $result['finished_at']),
            )).($result['complete'] ? '' : ' '.esc_html__('Not every order could be cleared; clear the sync status again.', 'kb-data-connector-for-woocommerce')).'</p></div>';
        }

        $html .= '<p class="minox-wc-help">'.esc_html__('Removes from every order the record that it was sent to KB Data, so all orders can be sent again. Use this only when the bookkeeping in Minox is set up again from scratch.', 'kb-data-connector-for-woocommerce').'</p>';
        $html .= '<p><button type="button" class="button minox-wc-button-danger" data-minox-open="minox-wc-reset-dialog"'.($progress !== null ? ' disabled' : '').'>'
            .esc_html__('Clear sync status…', 'kb-data-connector-for-woocommerce').'</button></p>';

        $html .= '<dialog id="minox-wc-reset-dialog" class="minox-wc-dialog" aria-labelledby="minox-wc-reset-dialog-title">';
        $html .= '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        $html .= wp_nonce_field(self::NONCE_ACTION, '_wpnonce', true, false);
        $html .= '<input type="hidden" name="action" value="'.esc_attr(self::ACTION).'">';
        $html .= '<h2 id="minox-wc-reset-dialog-title">'.esc_html__('Clear the sync status of all orders?', 'kb-data-connector-for-woocommerce').'</h2>';
        $html .= '<p>'.esc_html__('Every order and refund forgets that it was sent to KB Data, including waiting and failed deliveries. The shop then treats every order as never sent.', 'kb-data-connector-for-woocommerce').'</p>';
        $html .= '<ul class="minox-wc-dialog-list">';
        $html .= '<li><strong>'.esc_html__('Remove the invoices from KB Data and Minox first.', 'kb-data-connector-for-woocommerce').'</strong> '
            .esc_html__('Otherwise KB Data recognises the orders and books nothing again.', 'kb-data-connector-for-woocommerce').'</li>';
        $html .= '<li>'.esc_html__('Nothing is removed in KB Data or Minox by this button.', 'kb-data-connector-for-woocommerce').'</li>';
        $html .= '<li>'.esc_html__('Recent orders (up to 90 days, since the connection was set up) are sent again automatically afterwards. For older orders, start a historical import in the KB Data portal.', 'kb-data-connector-for-woocommerce').'</li>';
        $html .= '<li>'.esc_html__('Confirmed cash payments are kept.', 'kb-data-connector-for-woocommerce').'</li>';
        $html .= '</ul>';
        $html .= '<label for="minox-wc-reset-confirm" class="minox-wc-dialog-label">'.esc_html(sprintf(
            /* translators: %s: the word to type */
            __('Type %s to confirm', 'kb-data-connector-for-woocommerce'),
            $word,
        )).'</label>';
        $html .= '<input id="minox-wc-reset-confirm" name="confirm" type="text" class="regular-text" autocomplete="off" required data-minox-confirm="'.esc_attr($word).'">';
        $html .= '<div class="minox-wc-dialog-actions">';
        $html .= '<button type="button" class="button" data-minox-close>'.esc_html__('Cancel', 'kb-data-connector-for-woocommerce').'</button>';
        $html .= '<button type="submit" class="button minox-wc-button-danger" data-minox-confirm-submit disabled>'.esc_html__('Clear sync status', 'kb-data-connector-for-woocommerce').'</button>';
        $html .= '</div></form></dialog></section>';

        return $html;
    }

    public static function isConfirmed(mixed $posted): bool
    {
        return is_string($posted) && trim($posted) === self::confirmationWord();
    }
}
