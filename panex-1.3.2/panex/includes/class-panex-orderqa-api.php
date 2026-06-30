<?php
defined('ABSPATH') || exit;

class Panex_Orderqa_API {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        register_rest_route('panex/v1', '/tracking-settings', array(
            'methods' => 'GET',
            'callback' => array($this, 'api_tracking_settings'),
            'permission_callback' => '__return_true',
        ));


        register_rest_route('panex/v1', '/track', array(
            'methods' => 'GET',
            'callback' => array($this, 'api_track_order'),
            'permission_callback' => '__return_true',
            'args' => array(
                'method' => array(
                    'required' => true,
                    'enum' => array('order_id', 'phone'),
                ),
                'order_id' => array(
                    'validate_callback' => function($v) { return is_numeric($v); },
                ),
                'phone' => array(
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'email' => array(
                    'sanitize_callback' => 'sanitize_email',
                ),
            ),
        ));

        register_rest_route('panex/v1', '/cancel', array(
            'methods' => 'POST',
            'callback' => array($this, 'api_cancel_order'),
            'permission_callback' => '__return_true',
            'args' => array(
                'order_id' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return is_numeric($v); },
                ),
                '_nonce' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return wp_verify_nonce(sanitize_text_field($v), 'panex_cancel_order'); },
                ),
            ),
        ));

        register_rest_route('panex/v1', '/rate', array(
            'methods' => 'POST',
            'callback' => array($this, 'api_rate_order'),
            'permission_callback' => '__return_true',
            'args' => array(
                'order_id' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return is_numeric($v); },
                ),
                'rating' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return is_numeric($v) && $v >= 1 && $v <= 5; },
                ),
                'comment' => array(
                    'sanitize_callback' => 'sanitize_textarea_field',
                ),
                '_nonce' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return wp_verify_nonce(sanitize_text_field($v), 'panex_rate_order'); },
                ),
            ),
        ));

        register_rest_route('panex/v1', '/tracking-user', array(
            'methods' => 'GET',
            'callback' => array($this, 'api_tracking_user'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('panex/v1', '/create-support-ticket', array(
            'methods' => 'POST',
            'callback' => array($this, 'api_create_support_ticket'),
            'permission_callback' => 'is_user_logged_in',
            'args' => array(
                'order_id' => array(
                    'required' => true,
                    'validate_callback' => function($v) { return is_numeric($v); },
                ),
                'subject' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'message' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_textarea_field',
                ),
            ),
        ));
    }

    public function api_tracking_settings() {
        $prefix = 'panex_tracking_';
        $option_names = array(
            'primary_color', 'primary_hover', 'primary_text', 'header_bg', 'header_text', 'accent_color',
            'logo_image', 'logo_text', 'header_subtitle', 'show_date',
            'show_form', 'show_support', 'show_faq', 'show_cancel', 'show_badges',
            'form_title', 'form_desc', 'form_placeholder',
            'support_title', 'support_desc', 'support_phone',
            'faq_title', 'faq_subtitle',
            'faq_1_q', 'faq_1_a', 'faq_2_q', 'faq_2_a', 'faq_3_q', 'faq_3_a', 'faq_4_q', 'faq_4_a',
            'empty_title', 'empty_desc',
        );
        $settings = array();
        foreach ($option_names as $key) {
            $value = get_option($prefix . $key, '');
            if ($key === 'logo_image') {
                $settings[$key] = $value ? wp_get_attachment_image_url((int) $value, 'full') : PANEX_URL . 'assets/images/Logo/Panex_Logo.webp';
            } else {
                $settings[$key] = $value;
            }
        }
        return rest_ensure_response($settings);
    }

    public function api_tracking_user() {
        $user = wp_get_current_user();
        if (!$user->exists()) {
            return rest_ensure_response(array(
                'logged_in' => false,
                'login_url' => wp_login_url(get_permalink()),
            ));
        }
        return rest_ensure_response(array(
            'logged_in' => true,
            'user' => array(
                'display_name' => $user->display_name,
                'email' => $user->user_email,
            ),
        ));
    }

    public function api_create_support_ticket($request) {
        $order_id = (int) $request->get_param('order_id');
        $subject = sanitize_text_field($request->get_param('subject'));
        $message = sanitize_textarea_field($request->get_param('message'));
        $user_id = get_current_user_id();

        if (!$user_id) {
            return new WP_Error('not_logged_in', 'لطفا ابتدا وارد سایت شوید.', array('status' => 401));
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            return new WP_Error('not_found', 'سفارش یافت نشد.', array('status' => 404));
        }

        global $wpdb;
        $table_tickets = $wpdb->prefix . 'panex_tickets';
        $table_replies = $wpdb->prefix . 'panex_ticket_replies';

        $wpdb->insert($table_tickets, array(
            'user_id' => $user_id,
            'title' => $subject,
            'department' => 'support',
            'priority' => 'normal',
            'status' => 'open',
            'last_reply_at' => current_time('mysql'),
        ));
        $ticket_id = $wpdb->insert_id;

        $full_message = sprintf(
            "سفارش شماره: %d\n\n%s",
            $order_id,
            $message
        );

        $wpdb->insert($table_replies, array(
            'ticket_id' => $ticket_id,
            'user_id' => $user_id,
            'message' => $full_message,
        ));

        $order->add_order_note(sprintf('تیکت پشتیبانی #%d برای این سفارش ثبت شد.', $ticket_id));

        $admin_email = get_option('admin_email');
        $user = get_userdata($user_id);
        if ($admin_email && $user) {
            wp_mail($admin_email, 'تیکت جدید از صفحه پیگیری: ' . $subject,
                "کاربر: {$user->display_name}\nسفارش: #{$order_id}\n\n{$message}\n\n" .
                admin_url("admin.php?page=panex-tickets&ticket_action=view&id={$ticket_id}")
            );
        }

        return rest_ensure_response(array(
            'success' => true,
            'message' => 'تیکت پشتیبانی شما ثبت شد. کارشناسان ما به زودی پاسخ خواهند داد.',
            'ticket_id' => (string) $ticket_id,
        ));
    }

    public function api_track_order($request) {
        $method = $request->get_param('method');

        try {
            if ($method === 'order_id') {
                $order_id = (int) $request->get_param('order_id');
                if ($order_id <= 0) {
                    return new WP_Error('invalid_id', 'شماره سفارش نامعتبر است.', array('status' => 400));
                }
                $order = wc_get_order($order_id);
                if (!$order) {
                    return new WP_Error('not_found', 'سفارشی با این شماره یافت نشد.', array('status' => 404));
                }
                return rest_ensure_response($this->format_for_react($order));
            }

            if ($method === 'phone') {
                $phone = preg_replace('/[^0-9]/', '', $request->get_param('phone'));
                $phone = ltrim($phone, '0');
                $phone = preg_replace('/^98/', '', $phone);
                $email = $request->get_param('email') ? sanitize_email($request->get_param('email')) : '';

                if (empty($phone)) {
                    return new WP_Error('invalid_phone', 'شماره موبایل را وارد کنید.', array('status' => 400));
                }

                $found = wc_get_orders(array(
                    'limit' => 20,
                    'orderby' => 'date',
                    'order' => 'DESC',
                    'type' => 'shop_order',
                ));

                $orders = array();
                foreach ($found as $order) {
                    $billing_phone = preg_replace('/[^0-9]/', '', $order->get_billing_phone());
                    $billing_phone = ltrim($billing_phone, '0');
                    $billing_phone = preg_replace('/^98/', '', $billing_phone);
                    $meta_phone = preg_replace('/[^0-9]/', '', $order->get_meta('panex_phone'));
                    $meta_phone = ltrim($meta_phone, '0');
                    $meta_phone = preg_replace('/^98/', '', $meta_phone);

                    $phone_match = ($billing_phone === $phone || $meta_phone === $phone);
                    $email_match = empty($email) || strcasecmp($order->get_billing_email(), $email) === 0;

                    if ($phone_match && $email_match) {
                        $orders[] = $this->format_for_react($order);
                    }
                }

                if (empty($orders)) {
                    return new WP_Error('not_found', 'هیچ سفارشی با این مشخصات یافت نشد.', array('status' => 404));
                }

                return rest_ensure_response($orders);
            }

            return new WP_Error('invalid_method', 'روش جستجو نامعتبر است.', array('status' => 400));
        } catch (Exception $e) {
            return new WP_Error('server_error', 'خطای سرور: ' . $e->getMessage(), array('status' => 500));
        }
    }

    public function api_cancel_order($request) {
        $order_id = (int) $request->get_param('order_id');
        $order = wc_get_order($order_id);
        if (!$order) {
            return new WP_Error('not_found', 'سفارش یافت نشد', array('status' => 404));
        }
        $user_id = get_current_user_id();
        if ($user_id && (int) $order->get_user_id() !== $user_id) {
            return new WP_Error('forbidden', 'شما مالک این سفارش نیستید.', array('status' => 403));
        }

        $order->update_status('cancelled', 'لغو توسط مشتری از صفحه پیگیری');
        $order->add_order_note('سفارش توسط مشتری از صفحه پیگیری لغو شد.');

        $stages_data = Panex_Order_Tracking::get_order_stages_data($order);
        $stages_data['cancelled'] = array(
            'time' => current_time('mysql'),
            'note' => 'لغو توسط مشتری',
        );
        $order->update_meta_data('_panex_tracking_stage', 'cancelled');
        $order->update_meta_data('_panex_tracking_stages', $stages_data);
        $order->save();

        return rest_ensure_response(array(
            'success' => true,
            'message' => 'سفارش با موفقیت لغو شد',
            'order' => $this->format_for_react($order),
        ));
    }

    public function api_rate_order($request) {
        $order_id = (int) $request->get_param('order_id');
        $rating = (int) $request->get_param('rating');
        $comment = sanitize_textarea_field($request->get_param('comment') ?? '');

        $order = wc_get_order($order_id);
        if (!$order) {
            return new WP_Error('not_found', 'سفارش یافت نشد', array('status' => 404));
        }
        $user_id = get_current_user_id();
        if ($user_id && (int) $order->get_user_id() !== $user_id) {
            return new WP_Error('forbidden', 'شما مالک این سفارش نیستید.', array('status' => 403));
        }

        $order->update_meta_data('_panex_customer_rating', $rating);
        if ($comment) {
            $order->update_meta_data('_panex_customer_review', $comment);
        }
        $order->save();
        $order->add_order_note(sprintf('ثبت امتیاز %d از ۵ توسط مشتری. نظر: %s', $rating, $comment ?: 'بدون نظر'));

        return rest_ensure_response(array(
            'success' => true,
            'message' => 'بازخورد شما ثبت شد',
        ));
    }

    private function format_for_react($order) {
        $order_id = $order->get_id();
        $status = $order->get_status();

        $status_map = array(
            'pending'    => 'processing',
            'processing' => 'processing',
            'on-hold'    => 'processing',
            'completed'  => 'delivered',
            'cancelled'  => 'cancelled',
            'refunded'   => 'cancelled',
            'failed'     => 'cancelled',
        );

        $react_status = isset($status_map[$status]) ? $status_map[$status] : 'processing';

        $items = array();
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $price = $product ? (int) $product->get_price() : 0;
            $items[] = array(
                'id' => (string) $item->get_id(),
                'name' => $item->get_name(),
                'price' => (int) $item->get_total(),
                'quantity' => $item->get_quantity(),
                'imageUrl' => $product ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : wc_placeholder_img_src(),
            );
        }

        $stage = Panex_Order_Tracking::get_order_stage($order);
        $stages_data = Panex_Order_Tracking::get_order_stages_data($order);
        $is_cancelled = ($status === 'cancelled' || $stage === 'cancelled');

        $steps = array();
        foreach (Panex_Order_Tracking::get_stage_keys() as $key) {
            $label = Panex_Order_Tracking::get_stage_label($key);

            if ($key === $stage && !$is_cancelled) {
                $step_status = 'current';
            } elseif (isset($stages_data[$key])) {
                $step_status = 'completed';
            } else {
                $step_status = 'pending';
            }

            $step = array(
                'title' => $label,
                'description' => $this->get_step_description($key, $step_status),
                'status' => $step_status,
            );

            if (isset($stages_data[$key]['time'])) {
                $step['date'] = $this->format_date($stages_data[$key]['time']);
            }

            $steps[] = $step;
        }

        if ($is_cancelled) {
            foreach ($steps as &$s) {
                if ($s['status'] === 'current') {
                    $s['status'] = 'completed';
                }
            }
            unset($s);
            $steps[] = array(
                'title' => 'سفارش لغو شد',
                'description' => 'این سفارش بنا به درخواست کاربر لغو شده است.',
                'status' => 'failed',
                'date' => isset($stages_data['cancelled']['time']) ? $this->format_date($stages_data['cancelled']['time']) : '',
            );
        }

        $meta = array(
            'paymentMethod' => $order->get_payment_method_title() ?: 'پرداخت آنلاین',
            'customerName' => trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()) ?: 'کاربر',
            'email' => $order->get_billing_email() ?: '',
            'phone' => $order->get_billing_phone() ?: '',
            'address' => $order->get_billing_address_1(),
            'shippingCost' => (int) $order->get_shipping_total(),
            'discountAmount' => (int) $order->get_discount_total(),
            'discountCode' => '',
        );

        $coupons = $order->get_coupon_codes();
        if (!empty($coupons)) {
            $meta['discountCode'] = $coupons[0];
        }
        if ($meta['discountAmount'] <= 0) {
            unset($meta['discountCode']);
        }

        return array(
            'id' => (string) $order_id,
            'status' => $react_status,
            'statusLabel' => wc_get_order_status_name($status),
            'date' => $order->get_date_created() ? $this->format_date($order->get_date_created()->date_i18n('Y-m-d H:i:s')) : '',
            'items' => $items,
            'meta' => $meta,
            'steps' => $steps,
            'totalPrice' => (int) $order->get_total(),
        );
    }

    private function get_step_description($key, $status) {
        if ($status === 'completed' || $status === 'current') {
            $descriptions = array(
                'received'  => 'سفارش شما با موفقیت در سیستم ثبت شد.',
                'packed'    => 'مرسوله شما بسته‌بندی و آماده ارسال شد.',
                'posted'    => 'مرسوله به پست تحویل داده شد. کد رهگیری به زودی پیامک می‌شود.',
                'delivered' => 'مرسوله با موفقیت تحویل گیرنده شد.',
            );
            return isset($descriptions[$key]) ? $descriptions[$key] : '';
        }
        return '';
    }

    private function format_date($mysql_date) {
        if (empty($mysql_date)) return '';
        $timestamp = is_numeric($mysql_date) ? (int) $mysql_date : strtotime($mysql_date);
        if (!$timestamp) return '';

        if (class_exists('IntlDateFormatter')) {
            $tz = wp_timezone_string();
            $fmt = new IntlDateFormatter(
                'fa_IR@calendar=persian',
                IntlDateFormatter::NONE,
                IntlDateFormatter::NONE,
                $tz,
                IntlDateFormatter::TRADITIONAL,
                'd LLL yyyy - HH:mm'
            );
            $result = $fmt->format($timestamp);
            if ($result !== false) return $result;
        }

        return Panex::format_date_persian($mysql_date);
    }
}

Panex_Orderqa_API::get_instance();

Panex_Orderqa_API::get_instance();
