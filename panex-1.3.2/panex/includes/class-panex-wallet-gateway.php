<?php
defined('ABSPATH') || exit;

if (!class_exists('WC_Payment_Gateway')) return;
if (class_exists('Panex_Wallet_Gateway')) return;

class Panex_Wallet_Gateway extends WC_Payment_Gateway {

    public function __construct() {
        $this->id = 'panex_wallet';
        $this->icon = '';
        $this->has_fields = false;
        $this->method_title = 'کیف پول';
        $this->method_description = 'پرداخت با استفاده از اعتبار کیف پول';
        $this->supports = array('products');
        $this->enabled = 'yes';
        $this->title = 'کیف پول';
        $this->description = 'پرداخت با اعتبار کیف پول شما';
    }

    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => 'فعال/غیرفعال',
                'type' => 'checkbox',
                'label' => 'فعال کردن پرداخت از طریق کیف پول',
                'default' => 'yes',
            ),
            'title' => array(
                'title' => 'عنوان',
                'type' => 'text',
                'default' => 'کیف پول',
            ),
            'description' => array(
                'title' => 'توضیحات',
                'type' => 'textarea',
                'default' => 'پرداخت با اعتبار کیف پول شما',
            ),
        );
    }

    public function is_available() {
        if ('yes' !== $this->enabled) return false;
        if (!is_user_logged_in()) return false;

        global $wp;
        if (!empty($wp->query_vars['order-pay'])) {
            $order_id = absint($wp->query_vars['order-pay']);
            $order = wc_get_order($order_id);
            if ($order && $order->get_meta('_panex_wallet_deposit')) return false;
        }

        return true;
    }

    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            wc_add_notice('سفارش پیدا نشد.', 'error');
            return array('result' => 'failure');
        }

        $user_id = $order->get_customer_id();
        $total = $order->get_total();
        $balance = self::get_balance($user_id);

        if ($balance < $total) {
            wc_add_notice('اعتبار کیف پول شما کافی نیست. موجودی: ' . number_format($balance) . ' تومان', 'error');
            return array('result' => 'failure');
        }

        self::debit($user_id, $total, 'پرداخت سفارش #' . $order->get_order_number());

        $order->payment_complete();
        $order->add_order_note('پرداخت از طریق کیف پول. مبلغ: ' . number_format($total) . ' تومان');
        $order->update_meta_data('_panex_wallet_paid', $user_id);
        $order->save();

        WC()->cart->empty_cart();

        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order),
        );
    }

    public static function get_balance($user_id) {
        return (float) get_user_meta($user_id, 'panex_wallet', true);
    }

    public static function credit($user_id, $amount, $description = '') {
        $balance = self::get_balance($user_id);
        $balance += $amount;
        update_user_meta($user_id, 'panex_wallet', $balance);
        self::add_transaction($user_id, $amount, $description);
        if (class_exists('Panex_Login')) {
            Panex_Login::log_activity($user_id, 'wallet_credit', $description ?: 'شارژ کیف پول');
        }
        return $balance;
    }

    public static function debit($user_id, $amount, $description = '') {
        $balance = self::get_balance($user_id);
        if ($balance < $amount) return false;
        $balance -= $amount;
        update_user_meta($user_id, 'panex_wallet', $balance);
        self::add_transaction($user_id, -$amount, $description);
        if (class_exists('Panex_Login')) {
            Panex_Login::log_activity($user_id, 'wallet_debit', $description ?: 'برداشت از کیف پول');
        }
        return $balance;
    }

    private static function add_transaction($user_id, $amount, $description) {
        $transactions = get_user_meta($user_id, 'panex_transactions', true) ?: array();
        $transactions[] = array(
            'desc' => $description ?: (($amount > 0 ? 'شارژ کیف پول' : 'برداشت از کیف پول')),
            'date' => current_time('mysql'),
            'amount' => $amount,
        );
        update_user_meta($user_id, 'panex_transactions', $transactions);
    }
}
