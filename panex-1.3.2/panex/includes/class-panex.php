<?php
defined('ABSPATH') || exit;

class Panex {

    private static $instance = null;

    private static $services = array();

    public function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
        $this->init_services();
        add_action('panex_user_registered', array($this, 'ensure_user_coupon'));
        add_action('panex_user_registered', array($this, 'send_welcome_email'));

        add_action('plugins_loaded', array($this, 'load_wallet_gateway'), 11);
        add_filter('woocommerce_payment_gateways', array($this, 'add_wallet_gateway'), 100);
    }

    public static function render_template($name, $data = array()) {
        $path = PANEX_PATH . 'templates/' . $name . '.php';
        if (!file_exists($path)) return '';
        ob_start();
        extract($data);
        include $path;
        return ob_get_clean();
    }

    private function init_services() {
        self::$services = array(
            'nonce' => new Panex_Nonce_Service(),
            'file'  => new Panex_File_Service(),
        );
    }

    public static function service($name) {
        return isset(self::$services[$name]) ? self::$services[$name] : null;
    }

    public function load_wallet_gateway() {
        $file = PANEX_INCLUDES . 'class-panex-wallet-gateway.php';
        if (file_exists($file)) {
            require $file;
        }
    }

    public function add_wallet_gateway($gateways) {
        if (self::get_option('wallet_enable', '') !== '1') return $gateways;
        if (class_exists('Panex_Wallet_Gateway')) {
            $gateways[] = 'Panex_Wallet_Gateway';
        }
        return $gateways;
    }

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function load_dependencies() {
        // Services layer (business logic, no rendering)
        $services_dir = PANEX_INCLUDES . 'services/';
        foreach (glob($services_dir . 'class-panex-*.php') as $svc) {
            require_once $svc;
        }

        require_once PANEX_INCLUDES . 'class-panex-assets.php';
        require_once PANEX_INCLUDES . 'class-panex-admin.php';
        require_once PANEX_INCLUDES . 'class-panex-login.php';
        require_once PANEX_INCLUDES . 'class-panex-dashboard.php';
        require_once PANEX_INCLUDES . 'class-panex-profile.php';
        require_once PANEX_INCLUDES . 'class-panex-ajax.php';

        require_once PANEX_INCLUDES . 'class-panex-woocommerce.php';

        if (did_action('elementor/loaded')) {
            require_once PANEX_INCLUDES . 'class-panex-elementor.php';
        }

        require_once PANEX_INCLUDES . 'class-panex-restrict.php';
        require_once PANEX_INCLUDES . 'class-panex-sms.php';
        require_once PANEX_INCLUDES . 'class-panex-notifications.php';
        require_once PANEX_INCLUDES . 'class-panex-tickets.php';
        require_once PANEX_INCLUDES . 'class-panex-gateways.php';
        require_once PANEX_INCLUDES . 'class-panex-order-tracking.php';
        require_once PANEX_INCLUDES . 'class-panex-orderqa-api.php';
    }

    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('wp_loaded', array($this, 'create_user_coupon'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('comment_post', array($this, 'handle_club_review'), 10, 3);
        add_action('comment_unapproved_to_approved', array($this, 'handle_club_review_approved'), 10, 2);
        add_action('woocommerce_review_after_comment_text', array($this, 'display_admin_reply_on_product'), 10, 1);
        add_action('woocommerce_new_order', array($this, 'send_new_order_sms'), 20, 1);
        add_filter('show_admin_bar', array($this, 'handle_admin_bar'));

        $email_from = self::get_option('email_from', '');
        if (!empty($email_from)) {
            add_filter('wp_mail_from', function() use ($email_from) { return $email_from; }, 999);
        }

        $email_footer = self::get_option('email_footer', '');
        if (!empty($email_footer)) {
            add_filter('wp_mail', function($args) use ($email_footer) {
                if (!empty($args['message'])) {
                    $args['message'] .= "\n\n" . $email_footer;
                }
                return $args;
            }, 999);
        }
    }

    public function handle_admin_bar($show) {
        if (is_user_logged_in() && !current_user_can('manage_options') && self::get_option('hide_admin_bar', '1') === '1') {
            return false;
        }
        return $show;
    }

    public function send_welcome_email($user_id) {
        if (self::get_option('email_welcome', '') !== '1') return;
        $user = get_userdata($user_id);
        if (!$user) return;
        $subject = sprintf('خوش آمدید به %s', get_bloginfo('name'));
        $message = sprintf('سلام %s،' . "\n\n" . 'به %s خوش آمدید. حساب کاربری شما با موفقیت ایجاد شد.' . "\n\n" . 'نام کاربری: %s', $user->display_name, get_bloginfo('name'), $user->user_login);
        $footer = self::get_option('email_footer', '');
        if (!empty($footer)) $message .= "\n\n" . $footer;
        wp_mail($user->user_email, $subject, $message);
    }

    public function create_user_coupon() {
        if (self::get_option('coupon_enable', '0') !== '1' || !self::is_woocommerce_active()) return;

        $coupon_type = self::get_option('coupon_type', 'individual');

        if ($coupon_type === 'general') {
            $this->ensure_user_coupon(0);
        } elseif (is_user_logged_in()) {
            $this->ensure_user_coupon(get_current_user_id());
        }
    }

    public function init() {
        // Keep panel rewrite rule for backward compatibility (fallback when WC is not active)
        // This does NOT break wp-login.php because we don't filter login_url anymore
        add_rewrite_rule('^panel/?$', 'index.php?panex_page=panel', 'top');

        add_filter('query_vars', function($vars) {
            $vars[] = 'panex_page';
            return $vars;
        });

        // WooCommerce my-account endpoints
        if ($this->is_woocommerce_active()) {
            add_rewrite_endpoint('panex-dashboard', EP_ROOT | EP_PAGES);
            add_rewrite_endpoint('panex-orders', EP_ROOT | EP_PAGES);
            add_rewrite_endpoint('panex-downloads', EP_ROOT | EP_PAGES);
            add_rewrite_endpoint('panex-support', EP_ROOT | EP_PAGES);
            add_rewrite_endpoint('panex-profile', EP_ROOT | EP_PAGES);
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain('panex', false, dirname(plugin_basename(PANEX_FILE)) . '/languages');
    }

    public static function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }

    private static $option_cache = array();

    public static function get_option($key, $default = '') {
        $opt = 'panex_' . $key;
        if (!isset(self::$option_cache[$opt])) {
            self::$option_cache[$opt] = get_option($opt, $default);
        }
        return self::$option_cache[$opt];
    }

    public static function flush_option_cache() {
        self::$option_cache = array();
    }

    public static function get_registration_fields($context = 'register') {
        $all = get_option('panex_registration_fields');
        if (!$all || !is_array($all)) return array();
        $context_key = $context === 'profile' ? 'show_profile' : 'show_register';
        return array_values(array_filter($all, function($f) use ($context_key) {
            return !empty($f['enabled']) && !empty($f[$context_key]);
        }));
    }

    public static function date_persian($gregorian_date) {
        if (!$gregorian_date) return '';
        $g = explode('-', substr($gregorian_date, 0, 10));
        if (count($g) !== 3) return $gregorian_date;
        $gy = (int)$g[0]; $gm = (int)$g[1]; $gd = (int)$g[2];
        $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int)(($gy + 3) / 4)) - ((int)(($gy + 99) / 100)) + ((int)(($gy + 399) / 400)) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * ((int)($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) { $jy += (int)(($days - 1) / 365); $days = ($days - 1) % 365; }
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    public static function format_date_persian($date_input, $show_time = true) {
        if (empty($date_input)) return '';
        if (is_numeric($date_input)) {
            $timestamp = (int) $date_input;
        } else {
            $dt = date_create($date_input, wp_timezone());
            if (!$dt) {
                $timestamp = strtotime($date_input);
                if (!$timestamp) return '';
            } else {
                $timestamp = $dt->getTimestamp();
            }
        }
        $date_part = wp_date('Y-m-d', $timestamp);
        $time_part = $show_time ? wp_date('H:i', $timestamp) : '';
        $jalali = self::date_persian($date_part);
        $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        $english = range(0, 9);
        $jalali = str_replace($english, $persian, $jalali);
        if ($show_time) {
            $time_part = str_replace($english, $persian, $time_part);
            return $jalali . ' - ' . $time_part;
        }
        return $jalali;
    }

    public static function jalali_to_gregorian($jy, $jm, $jd) {
        $jy = (int)$jy; $jm = (int)$jm; $jd = (int)$jd;
        $jy2 = $jy + 1595;
        $days = -355668 + (365 * $jy2) + ((int)($jy2 / 33)) * 8 + ((int)(($jy2 % 33) + 3) / 4) + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * ((int)($days / 146097));
        $days %= 146097;
        if ($days > 36524) { $gy += 100 * ((int)(--$days / 36524)); $days %= 36524; if ($days >= 365) $days++; }
        $gy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) { $gy += (int)(($days - 1) / 365); $days = ($days - 1) % 365; }
        $gd = $days + 1;
        $gm = ($gd < 32) ? 1 : (($gd < 60) ? 2 : (($gd < 91) ? 3 : (($gd < 121) ? 4 : (($gd < 152) ? 5 : (($gd < 182) ? 6 : (($gd < 213) ? 7 : (($gd < 244) ? 8 : (($gd < 274) ? 9 : (($gd < 305) ? 10 : (($gd < 335) ? 11 : 12))))))))));
        $g_days = array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31);
        if ($gy % 4 === 0 && ($gy % 100 !== 0 || $gy % 400 === 0)) $g_days[1] = 29;
        for ($i = 1; $i < $gm; $i++) $gd -= $g_days[$i - 1];
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    public function check_user_eligible($user_id) {
        $mode = self::get_option('coupon_eligibility_mode', 'role');

        if ($mode === 'individual') {
            $individual_users = self::get_option('coupon_individual_users', '');
            $user_ids = array_filter(array_map('intval', explode(',', $individual_users)));
            return in_array($user_id, $user_ids);
        }

        $user = get_userdata($user_id);
        if (!$user) return false;

        $allowed_roles = self::get_option('coupon_roles', '');
        if (!empty($allowed_roles)) {
            $allowed = array_map('trim', explode(',', $allowed_roles));
            return !empty(array_intersect($user->roles, $allowed));
        }

        return true;
    }

    public function get_coupon_code_for_user($user_id) {
        if (self::get_option('coupon_enable', '0') !== '1') return '';
        $coupon_type = self::get_option('coupon_type', 'individual');
        $user = get_userdata($user_id);
        if (!$user) return '';

        if ($coupon_type === 'general') {
            $general_code = self::get_option('coupon_general_code', '');
            if (empty($general_code)) return '';

            $general_code = strtoupper($general_code);
            $suffix_enabled = self::get_option('coupon_suffix_enable', '0') === '1';
            if ($suffix_enabled) {
                return $general_code . '-' . $user_id;
            }
            return $general_code;
        }

        $existing = get_user_meta($user_id, 'panex_coupon_code', true);
        return $existing ?: '';
    }

    public function ensure_user_coupon($user_id = 0) {
        if (!self::is_woocommerce_active()) return;
        if (self::get_option('coupon_enable', '0') !== '1') return;

        $coupon_type = self::get_option('coupon_type', 'individual');

        if ($coupon_type === 'general') {
            $this->ensure_general_coupon();
            return;
        }

        // Individual mode: per-user coupon
        if (!$user_id) return;
        if (!$this->check_user_eligible($user_id)) return;

        $user = get_userdata($user_id);
        if (!$user) return;

        $code = get_user_meta($user_id, 'panex_coupon_code', true);
        if (!$code) {
            $prefix = self::get_option('coupon_prefix', 'pnx');
            $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
            if ($prefix === '') $prefix = 'pnx';
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $code = strtolower($prefix) . '-' . bin2hex(random_bytes(4));
                try { $exists = new WC_Coupon($code); if (!$exists->get_id()) break; } catch (Exception $e) { break; }
            }
            update_user_meta($user_id, 'panex_coupon_code', $code);
        }

        try {
            $existing = new WC_Coupon($code);
            if ($existing->get_id()) return;
        } catch (Exception $e) {}

        $this->create_wc_coupon($code, $user->display_name, $user->user_email, true);
    }

    private function ensure_general_coupon() {
        $general_code = self::get_option('coupon_general_code', '');
        if (empty($general_code)) return;

        $code = strtoupper($general_code);

        try {
            $existing = new WC_Coupon($code);
            if ($existing->get_id()) return;
        } catch (Exception $e) {}

        $this->create_wc_coupon($code, 'همه کاربران', '', false);
    }

    public function create_wc_coupon($code, $display_name, $user_email, $per_user) {
        try {
            $discount_type = self::get_option('coupon_discount_type', 'percent');
            $discount_value = (float) self::get_option('coupon_discount_value', 10);
            $min_amount = (float) self::get_option('coupon_min_amount', 0);
            $expiry_days = (int) self::get_option('coupon_expiry_days', 365);
            $usage_limit = (int) self::get_option('coupon_usage_limit', 1);

            $coupon = new WC_Coupon();
            $coupon->set_code($code);
            $coupon->set_discount_type($discount_type);
            $coupon->set_amount($discount_value);
            $coupon->set_minimum_amount($min_amount);
            $coupon->set_individual_use(true);

            if ($user_email) {
                $coupon->set_email_restrictions(array($user_email));
            }

            if ($per_user) {
                $coupon->set_usage_limit($usage_limit);
                $coupon->set_usage_limit_per_user($usage_limit);
            } else {
                $coupon->set_usage_limit($usage_limit * 1000);
            }

            if ($expiry_days > 0) {
                $coupon->set_date_expires(date('Y-m-d', time() + $expiry_days * DAY_IN_SECONDS));
            }

            $coupon->set_description('کوپن پنل کاربری - ' . $display_name);
            $coupon->save();
        } catch (Exception $e) {}
    }

    public static function get_auth_page_url() {
        $page_id = self::get_option('auth_page_id', '');
        if ($page_id && get_post_status($page_id) === 'publish') {
            return get_permalink($page_id);
        }
        static $cached = null;
        if ($cached !== null) return $cached;
        $page = get_page_by_path('ورود-عضویت', OBJECT, 'page');
        if ($page) {
            $cached = get_permalink($page->ID);
            return $cached;
        }
        $page = get_page_by_path('auth', OBJECT, 'page');
        if ($page) {
            $cached = get_permalink($page->ID);
            return $cached;
        }
        $cached = wp_login_url();
        return $cached;
    }

    public function parse_club_tiers() {
        $data = get_option('panex_club_tiers', '');
        if (empty($data)) return array();
        $tiers = json_decode($data, true);
        if (!is_array($tiers)) {
            $lines = array_filter(explode("\n", str_replace("\r\n", "\n", $data)));
            $tiers = array();
            foreach ($lines as $line) {
                $parts = array_map('trim', explode('|', $line));
                if (count($parts) >= 3) {
                    $tiers[] = array('min' => intval($parts[0]), 'type' => $parts[1], 'value' => floatval($parts[2]));
                }
            }
        }
        usort($tiers, function($a, $b) { return $a['min'] - $b['min']; });
        return $tiers;
    }

    public function check_club_tier($user_id) {
        if (self::get_option('club_enable', '0') !== '1') return;
        if (!self::is_woocommerce_active()) return;

        $tiers = $this->parse_club_tiers();
        if (empty($tiers)) return;

        $coins = (int) get_user_meta($user_id, 'panex_coins', true);

        // Update best tier meta
        $best_tier = -1;
        foreach ($tiers as $i => $t) {
            if ($coins >= $t['min']) {
                $best_tier = $i;
            }
        }

        $has_meta = metadata_exists('user', $user_id, 'panex_club_tier');
        $current_tier = $has_meta ? (int) get_user_meta($user_id, 'panex_club_tier', true) : -1;

        if ($best_tier >= 0 && $best_tier > $current_tier) {
            update_user_meta($user_id, 'panex_club_tier', $best_tier);
        }

        // Ensure ALL unlocked tiers have a valid coupon
        foreach ($tiers as $i => $t) {
            if ($coins >= $t['min']) {
                $this->ensure_club_coupon($user_id, $t, $i);
            }
        }
    }

    public function ensure_club_coupon($user_id, $tier, $tier_idx = 0) {
        $user = get_userdata($user_id);
        $code = 'club-' . $user_id . '-t' . $tier_idx;

        try {
            $coupon = new WC_Coupon($code);
            if ($coupon->get_id()) {
                $remaining = $coupon->get_usage_limit_per_user() - $coupon->get_usage_count();
                if ($remaining > 0) {
                    $coupon->set_discount_type($tier['type']);
                    $coupon->set_amount($tier['value']);
                    $coupon->save();
                    return;
                }
                // Coupon consumed — delete and recreate
                $cid = $coupon->get_id();
                $coupon = null;
                wp_delete_post($cid, true);
            }
        } catch (Exception $e) {}

        try {
            $coupon = new WC_Coupon();
            $coupon->set_code($code);
            $coupon->set_discount_type($tier['type']);
            $coupon->set_amount($tier['value']);
            $coupon->set_individual_use(true);
            $coupon->set_usage_limit_per_user(1);
            $coupon->set_email_restrictions(array($user->user_email));
            $coupon->set_description('پاداش سطح ' . ($tier_idx + 1) . ' کلاب - ' . $user->display_name);
            $coupon->save();
        } catch (Exception $e) {}
    }

    public function handle_club_review($comment_id, $comment_approved, $commentdata) {
        if (self::get_option('club_enable', '0') !== '1') return;
        if ($comment_approved !== 1) return;

        $post_id = isset($commentdata['comment_post_ID']) ? intval($commentdata['comment_post_ID']) : 0;
        $user_id = isset($commentdata['user_id']) ? intval($commentdata['user_id']) : 0;
        if (!$post_id || !$user_id) return;

        $this->award_review_points($comment_id, $post_id, $user_id);
    }

    public function handle_club_review_approved($comment, $new_status) {
        if (self::get_option('club_enable', '0') !== '1') return;
        if (!$comment instanceof WP_Comment) return;

        $comment_id = $comment->comment_ID;
        $post_id = intval($comment->comment_post_ID);
        $user_id = intval($comment->user_id);
        if (!$post_id || !$user_id) return;

        $this->award_review_points($comment_id, $post_id, $user_id);
    }

    private function award_review_points($comment_id, $post_id, $user_id) {
        if (self::get_option('club_review_enable', '1') !== '1') return;
        if (get_post_type($post_id) !== 'product') return;
        if (!function_exists('wc_customer_bought_product')) return;
        if (!wc_customer_bought_product($user_id, $user_id, $post_id)) return;
        if (get_comment_meta($comment_id, 'panex_club_rewarded', true)) return;

        $review_coins = (int) self::get_option('club_review_coins', 10);
        if ($review_coins < 1) return;

        $coins = (int) get_user_meta($user_id, 'panex_coins', true);
        $transactions = get_user_meta($user_id, 'panex_point_transactions', true) ?: array();

        $coins += $review_coins;
        update_user_meta($user_id, 'panex_coins', $coins);

        $transactions[] = array(
            'desc' => 'ثبت نظر برای محصول',
            'date' => current_time('mysql'),
            'amount' => $review_coins,
        );
        update_user_meta($user_id, 'panex_point_transactions', $transactions);
        update_comment_meta($comment_id, 'panex_club_rewarded', 1);

        $this->check_club_tier($user_id);
    }

    public static function display_admin_reply_on_product($comment) {
        if ('review' !== $comment->comment_type) return;
        $replies = get_comment_meta($comment->comment_ID, 'panex_admin_replies', true);
        if (empty($replies)) return;
        foreach (array_reverse($replies) as $reply):
        ?>
        <div style="margin-top:12px;padding:12px;background:#f1f5f9;border-radius:8px;border-right:3px solid #4f46e5;font-size:13px;">
            <strong style="color:#4f46e5;">پاسخ مدیریت:</strong>
            <span style="color:#94a3b8;font-size:11px;"><?php echo esc_html($reply['date']); ?></span>
            <p style="margin:4px 0 0;color:#334155;"><?php echo esc_html($reply['content']); ?></p>
        </div>
        <?php
        endforeach;
    }

    public function send_new_order_sms($order_id) {
        if (!self::is_woocommerce_active()) return;
        if (self::get_option('enable_sms', '0') !== '1') return;

        $order = wc_get_order($order_id);
        if (!$order) return;

        $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        $total = $order->get_formatted_order_total();
        $status = wc_get_order_status_name($order->get_status());
        $customer_phone = $order->get_meta('panex_phone');
        if (empty($customer_phone)) {
            $customer_phone = $order->get_billing_phone();
        }
        $admin_phone = self::get_option('admin_phone', '');

        // Send to admin
        if (!empty($admin_phone)) {
            Panex_SMS::get_instance()->send_pattern($admin_phone, 'new_order_admin', array($order_id, $customer_name, $total, $customer_phone));
        }

        // Send to customer
        if (!empty($customer_phone)) {
            Panex_SMS::get_instance()->send_pattern($customer_phone, 'new_order_customer', array($order_id, $total, $status));
        }
    }

    public static function get_tracking_url() {
        $page_id = self::get_option('tracking_page_id', '');
        if ($page_id && get_post_status($page_id) === 'publish') {
            return get_permalink($page_id);
        }
        static $cached = null;
        if ($cached !== null) return $cached;
        $page = get_page_by_path('پیگیری-سفارش', OBJECT, 'page');
        if ($page) {
            $cached = get_permalink($page->ID);
            return $cached;
        }
        $page = get_page_by_path('track-order', OBJECT, 'page');
        if ($page) {
            $cached = get_permalink($page->ID);
            return $cached;
        }
        $cached = home_url('/track-order/');
        return $cached;
    }

    public static function get_panel_url() {
        if (self::is_woocommerce_active() && self::get_option('use_woocommerce_panel', '1') === '1') {
            return wc_get_account_endpoint_url('dashboard');
        }
        $page_id = self::get_option('panel_page_id', '');
        if ($page_id && get_post_status($page_id) === 'publish') {
            return get_permalink($page_id);
        }
        static $cached = null;
        if ($cached !== null) return $cached;
        $page = get_page_by_path('panel', OBJECT, 'page');
        if ($page) {
            $cached = get_permalink($page->ID);
            return $cached;
        }
        $cached = home_url();
        return $cached;
    }
}
