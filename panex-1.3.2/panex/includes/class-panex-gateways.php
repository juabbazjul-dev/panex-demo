<?php
defined('ABSPATH') || exit;

class Panex_Gateways {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('wp_ajax_panex_wallet_deposit_ir', array($this, 'handle_deposit'));
        add_action('template_redirect', array($this, 'template_redirect'));
        add_filter('query_vars', function($vars) { $vars[] = 'panex_gateway_verify'; return $vars; });
    }

    public function template_redirect() {
        $action = get_query_var('panex_gateway_verify');
        if (!$action && isset($_GET['panex_gateway_verify'])) {
            $action = sanitize_key($_GET['panex_gateway_verify']);
        }
        if (!$action && isset($_GET['panex_deposit'])) {
            $action = isset($_GET['Authority']) ? 'zarinpal' : '';
        }
        if (!$action) return;
        if ($action === 'zarinpal') $this->verify_zarinpal();
        elseif ($action === 'mellat') $this->verify_mellat();
        else wp_die('خطا: درگاه نامعتبر.');
    }

    public function handle_deposit() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'لطفا وارد حساب خود شوید.'));

        $amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;
        $gateway = isset($_POST['gateway']) ? sanitize_key($_POST['gateway']) : 'zarinpal';

        if ($amount < 1000 || $amount > 10000000) {
            wp_send_json_error(array('message' => 'مبلغ باید بین ۱,۰۰۰ و ۱۰,۰۰۰,۰۰۰ تومان باشد.'));
        }

        $user_id = get_current_user_id();
        $token = wp_generate_password(32, false);
        set_transient('panex_deposit_' . $token, array(
            'user_id' => $user_id,
            'amount' => $amount,
            'gateway' => $gateway,
            'time' => time(),
        ), 3600);

        if ($gateway === 'zarinpal') {
            $merchant = Panex::get_option('zarinpal_merchant', '');
            if (empty($merchant)) wp_send_json_error(array('message' => 'کد درگاه زرین‌پال تنظیم نشده است.'));

            $sandbox = Panex::get_option('zarinpal_sandbox', '1') === '1';
            $api_url = $sandbox ? 'https://sandbox.zarinpal.com/pg/v4/payment/request.json' : 'https://api.zarinpal.com/pg/v4/payment/request.json';
            $callback = add_query_arg(array('panex_gateway_verify' => 'zarinpal', 'panex_deposit' => $token), home_url('/'));
            $description = 'شارژ کیف پول به مبلغ ' . number_format($amount) . ' تومان';

            $response = wp_remote_post($api_url, array(
                'body' => json_encode(array(
                    'merchant_id' => $merchant,
                    'amount' => $amount * 10,
                    'callback_url' => $callback,
                    'description' => $description,
                    'metadata' => array('user_id' => $user_id, 'mobile' => get_user_meta($user_id, 'panex_phone', true)),
                )),
                'headers' => array('Content-Type' => 'application/json', 'Accept' => 'application/json'),
                'timeout' => 30,
            ));

            if (is_wp_error($response)) {
                wp_send_json_error(array('message' => 'خطا در ارتباط با درگاه زرین‌پال.'));
            }

            $result = json_decode(wp_remote_retrieve_body($response), true);
            if (!empty($result['data']['authority'])) {
                $authority = $result['data']['authority'];
                set_transient('panex_deposit_' . $token, array(
                    'user_id' => $user_id,
                    'amount' => $amount,
                    'gateway' => $gateway,
                    'authority' => $authority,
                    'time' => time(),
                ), 3600);
                $start_url = $sandbox ? 'https://sandbox.zarinpal.com/pg/StartPay/' . $authority : 'https://www.zarinpal.com/pg/StartPay/' . $authority;
                wp_send_json_success(array('redirect' => $start_url));
            } else {
                $error = isset($result['errors']['message']) ? $result['errors']['message'] : 'خطا در اتصال به زرین‌پال';
                wp_send_json_error(array('message' => $error));
            }
        } elseif ($gateway === 'mellat') {
            $terminal = Panex::get_option('mellat_terminal', '');
            $username = Panex::get_option('mellat_username', '');
            $password = Panex::get_option('mellat_password', '');
            if (empty($terminal) || empty($username) || empty($password)) {
                wp_send_json_error(array('message' => 'اطلاعات درگاه ملت تنظیم نشده است.'));
            }

            try {
                $client = new SoapClient('https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl', array('encoding' => 'UTF-8', 'cache_wsdl' => WSDL_CACHE_NONE));
                $response = $client->bpPayRequest(array(
                    'terminalId' => $terminal,
                    'userName' => $username,
                    'userPassword' => $password,
                    'orderId' => $token,
                    'amount' => $amount * 10,
                    'localDate' => date('Ymd'),
                    'localTime' => date('His'),
                    'additionalData' => 'شارژ کیف پول',
                    'callBackUrl' => add_query_arg(array('panex_gateway_verify' => 'mellat', 'panex_deposit' => $token), home_url('/')),
                    'payerId' => $user_id,
                ));

                $res = explode(',', $response->return);
                if ($res[0] === '0') {
                    $ref_id = $res[1];
                    set_transient('panex_deposit_' . $token, array(
                        'user_id' => $user_id,
                        'amount' => $amount,
                        'gateway' => $gateway,
                        'ref_id' => $ref_id,
                        'time' => time(),
                    ), 3600);
                    wp_send_json_success(array('redirect' => 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat?RefId=' . $ref_id));
                } else {
                    wp_send_json_error(array('message' => 'خطا در اتصال به درگاه ملت. کد: ' . $res[0]));
                }
            } catch (Exception $e) {
                wp_send_json_error(array('message' => 'خطا در ارتباط با درگاه ملت: ' . $e->getMessage()));
            }
        } else {
            wp_send_json_error(array('message' => 'درگاه نامعتبر.'));
        }
    }

    private function verify_zarinpal() {
        $token = isset($_GET['panex_deposit']) ? sanitize_key($_GET['panex_deposit']) : '';
        $data = get_transient('panex_deposit_' . $token);
        if (!$data) {
            $this->redirect_with_message('مهلت پرداخت به پایان رسیده یا لینک نامعتبر است.');
            return;
        }
        delete_transient('panex_deposit_' . $token);

        $status = isset($_GET['Status']) ? sanitize_text_field($_GET['Status']) : '';
        $authority = isset($_GET['Authority']) ? sanitize_text_field($_GET['Authority']) : '';

        if ($status !== 'OK') {
            $this->redirect_with_message('پرداخت توسط کاربر لغو شد.');
            return;
        }

        $merchant = Panex::get_option('zarinpal_merchant', '');
        $sandbox = Panex::get_option('zarinpal_sandbox', '1') === '1';
        $verify_url = $sandbox ? 'https://sandbox.zarinpal.com/pg/v4/payment/verify.json' : 'https://api.zarinpal.com/pg/v4/payment/verify.json';

        $response = wp_remote_post($verify_url, array(
            'body' => json_encode(array(
                'merchant_id' => $merchant,
                'amount' => $data['amount'] * 10,
                'authority' => $authority,
            )),
            'headers' => array('Content-Type' => 'application/json', 'Accept' => 'application/json'),
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            $this->redirect_with_message('خطا در تایید پرداخت.');
            return;
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        if (!empty($result['data']['ref_id'])) {
            $ref_id = $result['data']['ref_id'];
            Panex_Wallet_Gateway::credit($data['user_id'], $data['amount'], 'شارژ کیف پول از طریق زرین‌پال (کد رهگیری: ' . $ref_id . ')');
            if (class_exists('Panex_WooCommerce')) Panex_WooCommerce::award_club_points($data['user_id'], $data['amount'], 'wallet', 'شارژ کیف پول از طریق زرین‌پال');
            $this->redirect_with_message('کیف پول شما به مبلغ ' . number_format($data['amount']) . ' تومان شارژ شد.', true);
        } else {
            $error = isset($result['errors']['message']) ? $result['errors']['message'] : 'خطا در تایید پرداخت';
            $this->redirect_with_message($error);
        }
    }

    private function verify_mellat() {
        $token = isset($_GET['panex_deposit']) ? sanitize_key($_GET['panex_deposit']) : '';
        $data = get_transient('panex_deposit_' . $token);
        if (!$data) {
            $this->redirect_with_message('مهلت پرداخت به پایان رسیده یا لینک نامعتبر است.');
            return;
        }
        delete_transient('panex_deposit_' . $token);

        $terminal = Panex::get_option('mellat_terminal', '');
        $username = Panex::get_option('mellat_username', '');
        $password = Panex::get_option('mellat_password', '');
        $ref_id = isset($_POST['RefId']) ? sanitize_text_field($_POST['RefId']) : (isset($_GET['RefId']) ? sanitize_text_field($_GET['RefId']) : '');
        $sale_ref_id = isset($_POST['saleReferenceId']) ? sanitize_text_field($_POST['saleReferenceId']) : '';

        if (empty($sale_ref_id)) {
            $this->redirect_with_message('پرداخت توسط کاربر لغو شد.');
            return;
        }

        try {
            $client = new SoapClient('https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl', array('encoding' => 'UTF-8', 'cache_wsdl' => WSDL_CACHE_NONE));
            $response = $client->bpVerifyRequest(array(
                'terminalId' => $terminal,
                'userName' => $username,
                'userPassword' => $password,
                'orderId' => $token,
                'saleOrderId' => $token,
                'saleReferenceId' => $sale_ref_id,
            ));

            if ($response->return === '0' || $response->return === '43') {
                $settle = $client->bpSettleRequest(array(
                    'terminalId' => $terminal,
                    'userName' => $username,
                    'userPassword' => $password,
                    'orderId' => $token,
                    'saleOrderId' => $token,
                    'saleReferenceId' => $sale_ref_id,
                ));

                if ($settle->return === '0' || $settle->return === '45') {
                    Panex_Wallet_Gateway::credit($data['user_id'], $data['amount'], 'شارژ کیف پول از طریق ملت (کد پیگیری: ' . $sale_ref_id . ')');
                    if (class_exists('Panex_WooCommerce')) Panex_WooCommerce::award_club_points($data['user_id'], $data['amount'], 'wallet', 'شارژ کیف پول از طریق ملت');
                    $this->redirect_with_message('کیف پول شما به مبلغ ' . number_format($data['amount']) . ' تومان شارژ شد.', true);
                } else {
                    $client->bpInquiryRequest(array(
                        'terminalId' => $terminal, 'userName' => $username, 'userPassword' => $password,
                        'orderId' => $token, 'saleOrderId' => $token, 'saleReferenceId' => $sale_ref_id,
                    ));
                    $client->bpReversalRequest(array(
                        'terminalId' => $terminal, 'userName' => $username, 'userPassword' => $password,
                        'orderId' => $token, 'saleOrderId' => $token, 'saleReferenceId' => $sale_ref_id,
                    ));
                    $this->redirect_with_message('خطا در تسویه حساب.');
                }
            } else {
                $this->redirect_with_message('پرداخت تایید نشد. کد: ' . $response->return);
            }
        } catch (Exception $e) {
            $this->redirect_with_message('خطا: ' . $e->getMessage());
        }
    }

    private function redirect_with_message($message, $success = false) {
        $key = $success ? 'payment_success' : 'payment_error';
        set_transient('panex_payment_notice_' . $key, $message, 60);
        wp_redirect(Panex::get_panel_url() . '?tab=wallet&' . $key . '=1');
        exit;
    }

    public function handle_verify() {
        $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
        if ($action === 'panex_gateway_verify') {
            $token = isset($_GET['panex_deposit']) ? sanitize_key($_GET['panex_deposit']) : '';
            $data = get_transient('panex_deposit_' . $token);
            if (!$data) {
                wp_send_json_error(array('message' => 'مهلت پرداخت به پایان رسیده.'));
                return;
            }
            if ($data['gateway'] === 'zarinpal') {
                $this->verify_zarinpal();
            } elseif ($data['gateway'] === 'mellat') {
                $this->verify_mellat();
            }
        }
    }
}

Panex_Gateways::get_instance();
