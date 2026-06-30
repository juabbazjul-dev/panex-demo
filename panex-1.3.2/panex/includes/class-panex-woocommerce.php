<?php
defined('ABSPATH') || exit;

class Panex_WooCommerce {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_filter('woocommerce_account_menu_items', array($this, 'add_account_menu_items'), 40);
        add_action('woocommerce_account_panex-orders_endpoint', array($this, 'render_orders'));
        add_action('woocommerce_account_panex-downloads_endpoint', array($this, 'render_downloads'));
        add_action('woocommerce_account_panex-support_endpoint', array($this, 'render_support'));
        add_action('woocommerce_account_panex-profile_endpoint', array($this, 'render_profile'));
        add_filter('woocommerce_endpoint_panex-orders_title', array($this, 'endpoint_title'));
        add_filter('woocommerce_endpoint_panex-downloads_title', array($this, 'endpoint_title'));
        add_filter('woocommerce_endpoint_panex-support_title', array($this, 'endpoint_title'));
        add_filter('woocommerce_endpoint_panex-profile_title', array($this, 'endpoint_title'));
        add_action('wp', array($this, 'prepare_my_account_dashboard'), 99);
        add_action('template_redirect', array($this, 'auth_page_redirect'));

        add_shortcode('panex_orders', array($this, 'render_orders_shortcode'));
        add_shortcode('panex_downloads', array($this, 'render_downloads_shortcode'));
        add_action('wp_ajax_panex_wallet_deposit', array($this, 'handle_wallet_deposit'));
        add_action('woocommerce_order_status_completed', array($this, 'handle_wallet_order_completed'));
        add_action('woocommerce_order_status_processing', array($this, 'handle_wallet_order_completed'));
        add_action('woocommerce_order_status_cancelled', array($this, 'handle_wallet_refund'));
        add_action('woocommerce_order_status_refunded', array($this, 'handle_wallet_refund'));

        // Club points hooks
        add_action('woocommerce_order_status_completed', array($this, 'handle_club_purchase'));
        add_action('woocommerce_order_status_processing', array($this, 'handle_club_purchase'));
        add_action('woocommerce_order_status_completed', array($this, 'handle_club_coupon_used'));
        add_action('woocommerce_order_status_processing', array($this, 'handle_club_coupon_used'));

        // Prefill checkout from default address
        add_filter('woocommerce_checkout_get_value', array($this, 'prefill_checkout_from_default_address'), 10, 2);
    }

    public function auth_page_redirect() {
        if (is_user_logged_in() || !is_account_page()) return;
        $auth_url = Panex::get_auth_page_url();
        if ($auth_url) {
            wp_safe_redirect($auth_url);
            exit;
        }
    }

    public function prepare_my_account_dashboard() {
        if (!is_user_logged_in() || !is_account_page()) {
            return;
        }
        if (Panex::get_option('use_woocommerce_panel', '1') !== '1') {
            return;
        }

        global $wp;

        // Redirect panex-dashboard endpoint to main my-account
        if (isset($wp->query_vars['panex-dashboard'])) {
            wp_safe_redirect(wc_get_account_endpoint_url('dashboard'));
            exit;
        }

        // Check if we're on an endpoint sub-page
        $endpoint_vars = array(
            'orders', 'downloads', 'edit-account', 'edit-address',
            'payment-methods', 'add-payment-method', 'delete-payment-method',
            'set-default-payment-method', 'lost-password', 'customer-logout',
            'order-pay', 'order-received', 'view-order',
            'panex-orders', 'panex-downloads', 'panex-support', 'panex-profile',
        );
        foreach ($endpoint_vars as $var) {
            if (!empty($wp->query_vars[$var])) {
                return;
            }
        }

        // Override page title
        add_filter('document_title_parts', array($this, 'override_title'));
        add_filter('the_title', array($this, 'override_page_title'), 10, 2);
        add_filter('woocommerce_page_title', array($this, 'override_wc_title'));

        // Override content with Panex panel via the_content filter
        add_filter('the_content', array($this, 'panel_content'), 999);

        // Override template to use our custom template (has the_content())
        add_filter('template_include', array($this, 'panel_template'), 999);

        // Remove default WC actions so they don't interfere
        remove_all_actions('woocommerce_account_navigation');
        remove_all_actions('woocommerce_account_content');
    }

    public function override_title($parts) {
        $parts['title'] = 'پنل کاربری';
        return $parts;
    }

    public function override_page_title($title, $id = null) {
        if (is_account_page() && in_the_loop()) {
            return 'پنل کاربری';
        }
        return $title;
    }

    public function override_wc_title($title) {
        return 'پنل کاربری';
    }

    public function panel_content($content) {
        if (is_account_page() && is_main_query()) {
            $dashboard = Panex_Dashboard::get_instance();
            return '<style>.entry-header,.page-header,.page-title,.woocommerce-MyAccount-navigation,.woocommerce-MyAccount-content .woocommerce{display:none!important}.woocommerce-MyAccount-content{padding:0!important;max-width:100%!important}</style>' . $dashboard->render();
        }
        return $content;
    }

    public function panel_template($template) {
        if (is_account_page()) {
            return PANEX_PATH . 'templates/dashboard.php';
        }
        return $template;
    }

    public function add_account_menu_items($items) {
        // Rename the default dashboard to Panex dashboard
        if (isset($items['dashboard'])) {
            $items['dashboard'] = 'پیشخوان پنکس';
        }

        $panex_items = array(
            'panex-orders' => 'سفارشات (پنکس)',
            'panex-downloads' => 'دانلودی‌ها (پنکس)',
            'panex-support' => 'تیکت پشتیبانی',
            'panex-profile' => 'پروفایل (پنکس)',
        );

        // Insert after "dashboard"
        $pos = array_search('dashboard', array_keys($items));
        if ($pos === false) $pos = 0;
        $items = array_slice($items, 0, $pos + 1, true) + $panex_items + array_slice($items, $pos + 1, null, true);

        return $items;
    }

    public function endpoint_title($title) {
        $titles = array(
            'panex-dashboard' => 'پیشخوان پنکس',
            'panex-orders' => 'سفارشات',
            'panex-downloads' => 'دانلودی‌ها',
            'panex-support' => 'پشتیبانی',
            'panex-profile' => 'پروفایل',
        );
        $endpoint = str_replace('woocommerce_endpoint_', '', current_filter());
        $endpoint = str_replace('_title', '', $endpoint);
        return isset($titles[$endpoint]) ? $titles[$endpoint] : $title;
    }

    public function render_dashboard() {
        $dashboard = Panex_Dashboard::get_instance();
        echo '<div class="panex-wc-panel">';
        $dashboard->render_wc_dashboard();
        echo '</div>';
    }

    public function render_orders() {
        $dashboard = Panex_Dashboard::get_instance();
        echo '<div class="panex-wc-panel">';
        $dashboard->render_wc_orders();
        echo '</div>';
    }

    public function render_downloads() {
        $dashboard = Panex_Dashboard::get_instance();
        echo '<div class="panex-wc-panel">';
        $dashboard->render_wc_downloads();
        echo '</div>';
    }

    public function render_support() {
        if (!is_user_logged_in()) return;
        $tickets = Panex_Tickets::get_instance();
        echo '<div class="panex-wc-panel">';
        $tickets->render(wp_get_current_user());
        echo '</div>';
    }

    public function render_profile() {
        echo '<div class="panex-wc-panel">';
        echo do_shortcode('[panex_edit_profile embedded="yes"]');
        echo '</div>';
    }

    public function render_orders_shortcode() {
        ob_start();
        $this->render_orders();
        return ob_get_clean();
    }

    public function render_downloads_shortcode() {
        ob_start();
        $this->render_downloads();
        return ob_get_clean();
    }

    public function prefill_checkout_from_default_address($value, $input) {
        if ($value !== null) return $value;
        $user_id = get_current_user_id();
        if (!$user_id) return $value;

        $addresses = get_user_meta($user_id, 'panex_addresses', true) ?: array();
        if (!is_array($addresses)) return $value;

        $default = null;
        foreach ($addresses as $addr) {
            if (!empty($addr['is_default'])) { $default = $addr; break; }
        }
        if (!$default) return $value;

        $map = array(
            'billing_first_name' => 'first_name', 'billing_last_name' => 'last_name',
            'billing_state' => 'state', 'billing_city' => 'city',
            'billing_address_1' => 'address_1', 'billing_postcode' => 'postcode',
            'billing_phone' => 'phone',
            'shipping_first_name' => 'first_name', 'shipping_last_name' => 'last_name',
            'shipping_state' => 'state', 'shipping_city' => 'city',
            'shipping_address_1' => 'address_1', 'shipping_postcode' => 'postcode',
        );

        if (isset($map[$input], $default[$map[$input]])) {
            return $default[$map[$input]];
        }
        return $value;
    }

    public static function regenerate_all_coupons() {
        if (!Panex::is_woocommerce_active()) return 0;

        $main = Panex::get_instance();
        $coupon_type = Panex::get_option('coupon_type', 'individual');

        if ($coupon_type === 'general') {
            $main->ensure_user_coupon(0);
            $suffix_enabled = Panex::get_option('coupon_suffix_enable', '0') === '1';
            if ($suffix_enabled) {
                $general_code = Panex::get_option('coupon_general_code', '');
                $mode = Panex::get_option('coupon_eligibility_mode', 'role');
                $user_ids = $mode === 'individual'
                    ? array_filter(array_map('intval', explode(',', Panex::get_option('coupon_individual_users', ''))))
                    : get_users(array('fields' => 'ID'));
                $count = 0;
                foreach ($user_ids as $uid) {
                    $user = get_userdata($uid);
                    if (!$user) continue;
                    $code = strtoupper($general_code) . '-' . $uid;
                    try {
                        $existing = new WC_Coupon($code);
                        if (!$existing->get_id()) {
                            $main->create_wc_coupon($code, $user->display_name, $user->user_email, true);
                        }
                    } catch (Exception $e) {}
                    $count++;
                }
                return $count;
            }
            return 1;
        }

        $mode = Panex::get_option('coupon_eligibility_mode', 'role');
        $user_ids = $mode === 'individual'
            ? array_filter(array_map('intval', explode(',', Panex::get_option('coupon_individual_users', ''))))
            : get_users(array('fields' => 'ID'));

        $count = 0;
        foreach ($user_ids as $uid) {
            $main->ensure_user_coupon($uid);
            $count++;
        }

        return $count;
    }

    public function handle_wallet_deposit() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in() || !Panex::is_woocommerce_active()) {
            wp_send_json_error(array('message' => 'خطا در ارتباط با سرور.'));
        }

        $amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;
        if ($amount < 1000 || $amount > 10000000) {
            wp_send_json_error(array('message' => 'مبلغ وارد شده معتبر نیست.'));
        }

        $gateways = WC()->payment_gateways();
        if (!$gateways || empty($gateways->get_available_payment_gateways())) {
            wp_send_json_error(array('message' => 'هنوز روش پرداختی وجود ندارد.'));
        }

        $order = wc_create_order(array(
            'customer_id' => get_current_user_id(),
            'status' => 'pending',
        ));

        $fee = new WC_Order_Item_Fee();
        $fee->set_name('شارژ کیف پول');
        $fee->set_total($amount);
        $order->add_item($fee);

        $order->set_total($amount);
        $order->set_currency(get_woocommerce_currency());
        $order->update_meta_data('_panex_wallet_deposit', get_current_user_id());
        $order->set_payment_method_title('');
        $order->save();

        $pay_url = $order->get_checkout_payment_url();

        wp_send_json_success(array(
            'message' => 'سفارش با موفقیت ایجاد شد. در حال انتقال به درگاه پرداخت...',
            'pay_url' => $pay_url,
        ));
    }

    public function handle_wallet_order_completed($order_id) {
        $this->ensure_wallet_loaded();
        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_meta('_panex_wallet_deposit');
        if (!$user_id) return;

        if ($order->get_meta('_panex_wallet_credited')) return;

        $amount = $order->get_total();

        Panex_Wallet_Gateway::credit($user_id, $amount, 'شارژ کیف پول از طریق درگاه (سفارش #' . $order_id . ')');

        // Award club points for wallet recharge
        self::award_club_points($user_id, $amount, 'wallet', 'شارژ کیف پول (سفارش #' . $order_id . ')');

        $order->update_meta_data('_panex_wallet_credited', '1');
        $order->save();
        $order->add_order_note('کیف پول کاربر به مبلغ ' . number_format($amount) . ' تومان شارژ شد.');
    }

    private function ensure_wallet_loaded() {
        if (!class_exists('Panex_Wallet_Gateway')) {
            $file = PANEX_INCLUDES . 'class-panex-wallet-gateway.php';
            if (file_exists($file)) require $file;
        }
    }

    public function handle_wallet_refund($order_id) {
        $this->ensure_wallet_loaded();
        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_meta('_panex_wallet_paid');
        if (!$user_id) return;

        if ($order->get_meta('_panex_wallet_refunded')) return;

        $amount = $order->get_total();
        Panex_Wallet_Gateway::credit($user_id, $amount, 'عودت وجه سفارش #' . $order->get_order_number());

        $order->update_meta_data('_panex_wallet_refunded', '1');
        $order->save();
        $order->add_order_note('مبلغ ' . number_format($amount) . ' تومان به کیف پول کاربر بازگردانده شد.');
    }

    public function handle_club_purchase($order_id) {
        if (Panex::get_option('club_enable', '0') !== '1') return;
        if (!Panex::is_woocommerce_active()) return;

        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_customer_id();
        if (!$user_id) return;

        if ($order->get_meta('_panex_wallet_deposit')) return;
        if ($order->get_meta('_panex_club_credited')) return;

        $total = $order->get_total();
        self::award_club_points($user_id, $total, 'purchase', 'خرید از فروشگاه (سفارش #' . $order_id . ')');

        $order->update_meta_data('_panex_club_credited', '1');
        $order->save();
    }

    public static function award_club_points($user_id, $amount, $source = 'purchase', $description = '') {
        if (Panex::get_option('club_enable', '0') !== '1') return;

        if ($source === 'wallet') {
            if (Panex::get_option('club_wallet_enable', '') !== '1') return;
            $rate = (int) Panex::get_option('club_wallet_rate', 10000);
        } else {
            if (Panex::get_option('club_purchase_enable', '') !== '1') return;
            $rate = (int) Panex::get_option('club_purchase_rate', 10000);
        }

        $coins = (int) get_user_meta($user_id, 'panex_coins', true);
        $earned = 0;
        if ($rate > 0) {
            $earned = floor($amount / $rate);
        }
        if ($earned < 1) return;

        $coins += $earned;
        update_user_meta($user_id, 'panex_coins', $coins);

        $transactions = get_user_meta($user_id, 'panex_point_transactions', true) ?: array();
        $transactions[] = array(
            'desc' => $description ?: 'کسب امتیاز',
            'date' => current_time('mysql'),
            'amount' => $earned,
        );
        update_user_meta($user_id, 'panex_point_transactions', $transactions);

        // Check for tier reward
        $main = Panex::get_instance();
        $main->check_club_tier($user_id);
    }

    public function handle_club_coupon_used($order_id) {
        if (Panex::get_option('club_enable', '0') !== '1') return;

        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_customer_id();
        if (!$user_id) return;

        if ($order->get_meta('_panex_club_deducted')) return;

        $coupon_codes = $order->get_coupon_codes();
        $club_coupon_used = false;
        $tier_idx = -1;
        foreach ($coupon_codes as $code) {
            if (preg_match('/^club-' . $user_id . '-t(\d+)$/', $code, $m)) {
                $club_coupon_used = true;
                $tier_idx = (int) $m[1];
                break;
            }
        }

        if (!$club_coupon_used || $tier_idx < 0) return;

        $main = Panex::get_instance();
        $tiers = $main->parse_club_tiers();
        if (!isset($tiers[$tier_idx])) return;

        $deduct_amount = (int) $tiers[$tier_idx]['min'];
        $coins = (int) get_user_meta($user_id, 'panex_coins', true);
        if ($coins <= 0) return;

        $deduct = min($coins, $deduct_amount);
        $new_coins = $coins - $deduct;
        update_user_meta($user_id, 'panex_coins', $new_coins);

        $transactions = get_user_meta($user_id, 'panex_point_transactions', true) ?: array();
        $transactions[] = array(
            'desc' => 'مصرف کوپن سطح ' . ($tier_idx + 1) . ' (سفارش #' . $order_id . ')',
            'date' => current_time('mysql'),
            'amount' => -$deduct,
        );
        update_user_meta($user_id, 'panex_point_transactions', $transactions);

        // Recalculate tiers after deduction
        $main->check_club_tier($user_id);

        $order->update_meta_data('_panex_club_deducted', '1');
        $order->save();
    }
}

add_action('init', function () {
    if (Panex::is_woocommerce_active()) {
        Panex_WooCommerce::get_instance();
    }
});
