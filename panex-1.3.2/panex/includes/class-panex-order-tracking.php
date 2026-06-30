<?php
defined('ABSPATH') || exit;

class Panex_Order_Tracking {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    const STAGES = array(
        'received'  => 'سفارش دریافت شد',
        'packed'    => 'بسته بندی شد',
        'posted'    => 'تحویل پست شد',
        'delivered' => 'تحویل داده شد',
    );

    public function __construct() {
        add_shortcode('panex_order_tracking', array($this, 'render_shortcode'));
        add_action('wp_ajax_nopriv_panex_track_order', array($this, 'ajax_track_order'));
        add_action('wp_ajax_panex_track_order', array($this, 'ajax_track_order'));
        add_action('wp_ajax_nopriv_panex_track_cancel_order', array($this, 'ajax_cancel_order'));
        add_action('wp_ajax_panex_track_cancel_order', array($this, 'ajax_cancel_order'));
        add_action('wp_ajax_nopriv_panex_track_rate_order', array($this, 'ajax_rate_order'));
        add_action('wp_ajax_panex_track_rate_order', array($this, 'ajax_rate_order'));
        add_action('admin_menu', array($this, 'add_admin_menu'), 20);
        add_action('wp_ajax_panex_admin_get_order', array($this, 'ajax_admin_get_order'));
        add_action('wp_ajax_panex_admin_update_status', array($this, 'ajax_admin_update_status'));
        add_action('wp_ajax_panex_admin_advance_stage', array($this, 'ajax_admin_advance_stage'));
        add_action('wp_ajax_panex_admin_set_stage', array($this, 'ajax_admin_set_stage'));
        add_action('wp_ajax_panex_admin_send_sms', array($this, 'ajax_admin_send_sms'));
        add_action('wp_ajax_panex_admin_search_orders', array($this, 'ajax_admin_search_orders'));
        add_action('template_include', array($this, 'tracking_template'), 99);
        add_action('init', array($this, 'register_rewrite'));
        add_action('woocommerce_order_status_changed', array($this, 'auto_set_initial_stage'), 10, 4);
        add_action('wp_enqueue_scripts', array($this, 'strip_theme_assets'), 999);
    }

    public function strip_theme_assets() {
        if (get_query_var('panex_page') !== 'track-order') return;
        $this->enqueue_tracking_assets();
        global $wp_styles, $wp_scripts;
        $keep_styles = array('panex-fonts', 'panex-order-tracking', 'panex-orderqa', 'admin-bar', 'dashicons', 'wp-block-library', 'wp-block-library-theme');
        if ($wp_styles) {
            foreach ($wp_styles->queue as $handle) {
                if (!in_array($handle, $keep_styles)) {
                    wp_dequeue_style($handle);
                }
            }
        }
        if ($wp_scripts) {
            $keep_scripts = array('jquery', 'jquery-core', 'jquery-migrate', 'admin-bar');
            foreach ($wp_scripts->queue as $handle) {
                if (!in_array($handle, $keep_scripts) && strpos($handle, 'panex') === false) {
                    wp_dequeue_script($handle);
                }
            }
        }
    }

    private function is_tracking_shortcode() {
        global $post;
        return $post && strpos($post->post_content, '[panex_order_tracking]') !== false;
    }

    public function register_rewrite() {
        add_rewrite_rule('^track-order/?$', 'index.php?panex_page=track-order', 'top');
    }

    public function tracking_template($template) {
        if (get_query_var('panex_page') === 'track-order') {
            $tpl = PANEX_PATH . 'templates/orderqa-full.php';
            if (file_exists($tpl)) return $tpl;
            $tpl = PANEX_PATH . 'templates/order-tracking.php';
            if (file_exists($tpl)) return $tpl;
        }
        return $template;
    }

    /* ===== Workflow Stages ===== */

    public static function get_stages() {
        return self::STAGES;
    }

    public static function get_stage_keys() {
        return array_keys(self::STAGES);
    }

    public static function get_stage_label($key) {
        $stages = self::STAGES;
        return isset($stages[$key]) ? $stages[$key] : '';
    }

    public static function get_order_stage($order) {
        $stage = $order->get_meta('_panex_tracking_stage', true);
        if (in_array($stage, self::get_stage_keys())) return $stage;
        // Auto-map active WC statuses to "received" for existing orders
        $active_statuses = array('processing', 'on-hold', 'completed');
        if (in_array($order->get_status(), $active_statuses)) {
            return 'received';
        }
        return '';
    }

    public function auto_set_initial_stage($order_id, $old_status, $new_status, $order) {
        $active_statuses = array('processing', 'on-hold');
        if (!in_array($new_status, $active_statuses)) return;
        $stage = $order->get_meta('_panex_tracking_stage', true);
        if (in_array($stage, self::get_stage_keys())) return;
        $stages_data = self::get_order_stages_data($order);
        $stages_data['received'] = array(
            'time' => current_time('mysql'),
            'note' => 'ثبت خودکار از وضعیت ووکامرس: ' . wc_get_order_status_name($new_status),
        );
        $order->update_meta_data('_panex_tracking_stage', 'received');
        $order->update_meta_data('_panex_tracking_stages', $stages_data);
        $order->save();
    }

    public static function get_order_stages_data($order) {
        $data = $order->get_meta('_panex_tracking_stages', true);
        return is_array($data) ? $data : array();
    }

    public static function set_order_stage($order, $stage, $note = '') {
        if (!in_array($stage, self::get_stage_keys())) return false;
        $stages_data = self::get_order_stages_data($order);
        $stages_data[$stage] = array(
            'time' => current_time('mysql'),
            'note' => $note,
        );
        $order->update_meta_data('_panex_tracking_stage', $stage);
        $order->update_meta_data('_panex_tracking_stages', $stages_data);
        $order->save();

        // If delivered, also mark WooCommerce as completed
        if ($stage === 'delivered' && $order->get_status() !== 'completed') {
            $order->update_status('completed');
            $order->add_order_note('وضعیت سفارش به تکمیل شده تغییر یافت (تحویل نهایی توسط پنکس)');
            $order->save();
        }

        $order->add_order_note(sprintf('مرحله پیگیری: %s', self::get_stage_label($stage)));
        return true;
    }

    public static function get_next_stage($current_stage) {
        $keys = self::get_stage_keys();
        $idx = array_search($current_stage, $keys);
        if ($idx !== false && isset($keys[$idx + 1])) {
            return $keys[$idx + 1];
        }
        return '';
    }

    public static function get_stage_index($stage) {
        $keys = self::get_stage_keys();
        $idx = array_search($stage, $keys);
        return $idx !== false ? $idx : -1;
    }

    public static function can_advance_stage($order) {
        $current = self::get_order_stage($order);
        return !empty(self::get_next_stage($current));
    }

    /* ===== Shortcode & Front-end ===== */

    public function render_shortcode() {
        $this->enqueue_tracking_assets();
        $has_react = wp_style_is('panex-orderqa', 'enqueued');
        $html = '<div id="root"></div>';
        if ($has_react) {
            $html .= '<script>
            (function(){
                var root = document.getElementById("root");
                if (!root) return;
                var target = document.body;
                if (root.parentNode !== target) {
                    target.insertBefore(root, target.firstChild);
                }
                var els = target.children;
                for (var i = els.length - 1; i >= 0; i--) {
                    var el = els[i];
                    if (el.id === "root") continue;
                    if (el.tagName === "SCRIPT") continue;
                    if (el.id === "wpadminbar") continue;
                    el.style.display = "none";
                }
                target.style.margin = "0";
                target.style.padding = "0";
                document.documentElement.style.margin = "0";
                document.documentElement.style.padding = "0";
                document.documentElement.style.overflowX = "hidden";
                document.addEventListener("submit",function(ev){ev.preventDefault();ev.stopPropagation();},true);
            })();
            </script>';
        }
        return $html;
    }

    private function enqueue_tracking_assets() {
        $react_js = PANEX_PATH . 'assets/orderqa/orderqa.js';
        $react_css = PANEX_PATH . 'assets/orderqa/orderqa.css';
        if (file_exists($react_js)) {
            $js_ver = PANEX_VERSION;
            $css_ver = PANEX_VERSION;
            if (!wp_style_is('panex-orderqa', 'enqueued')) {
                wp_enqueue_style('panex-orderqa', PANEX_ASSETS . 'orderqa/orderqa.css', array(), $css_ver);
                wp_enqueue_script('panex-orderqa', PANEX_ASSETS . 'orderqa/orderqa.js', array(), $js_ver, true);
                wp_add_inline_script('panex-orderqa', 'window.panexRestUrl=' . wp_json_encode(untrailingslashit(rest_url('panex/v1'))) . ';', 'before');
            }
        } else {
            // Fallback to old assets if React build not available
            if (!wp_style_is('panex-order-tracking', 'enqueued')) {
                $css_ver = PANEX_VERSION;
                $js_ver = PANEX_VERSION;
                wp_enqueue_style('panex-order-tracking', PANEX_ASSETS . 'css/order-tracking.css', array(), $css_ver);
                wp_enqueue_script('panex-order-tracking', PANEX_ASSETS . 'js/order-tracking.js', array('jquery'), $js_ver, true);
            }
            if (!wp_style_is('panex-fonts', 'enqueued')) {
                $css_ver = PANEX_VERSION;
                wp_enqueue_style('panex-fonts', PANEX_ASSETS . 'css/fonts.css', array(), $css_ver);
            }
        }
    }

    public function ajax_track_order() {
        $method = sanitize_text_field($_POST['track_method']);
        $orders = array();

        if ($method === 'order_id') {
            $order_id = intval($_POST['order_id']);
            if ($order_id <= 0) wp_send_json_error(array('message' => 'شماره سفارش نامعتبر است.'));
            $order = wc_get_order($order_id);
            if (!$order) wp_send_json_error(array('message' => 'سفارشی با این شماره یافت نشد.'));
            $orders = array($this->format_order($order));
        } elseif ($method === 'phone') {
            $phone = preg_replace('/[^0-9]/', '', $_POST['phone']);
            $phone = ltrim($phone, '0');
            $phone = preg_replace('/^98/', '', $phone);
            $email = sanitize_email($_POST['email'] ?? '');

            if (empty($phone)) wp_send_json_error(array('message' => 'شماره موبایل را وارد کنید.'));

            $found = wc_get_orders(array(
                'limit' => 20,
                'orderby' => 'date',
                'order' => 'DESC',
            ));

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
                    $orders[] = $this->format_order($order);
                }
            }

            if (empty($orders)) {
                wp_send_json_error(array('message' => 'هیچ سفارشی با این مشخصات یافت نشد.'));
            }
        }

        $html = '';
        foreach ($orders as $o) {
            $html .= self::render_order_result($o);
        }
        wp_send_json_success(array('html' => $html, 'count' => count($orders)));
    }

    public function ajax_cancel_order() {
        $order_id = intval($_POST['order_id']);
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));
        $order->update_status('cancelled', 'لغو توسط مشتری از صفحه پیگیری');
        $order->add_order_note('سفارش توسط مشتری از صفحه پیگیری لغو شد.');
        // Store cancelled stage directly (bypass validation since cancelled is not in STAGES)
        $stages_data = self::get_order_stages_data($order);
        $stages_data['cancelled'] = array('time' => current_time('mysql'), 'note' => 'لغو توسط مشتری');
        $order->update_meta_data('_panex_tracking_stage', 'cancelled');
        $order->update_meta_data('_panex_tracking_stages', $stages_data);
        $order->save();
        wp_send_json_success(array('message' => 'سفارش با موفقیت لغو شد'));
    }

    public function ajax_rate_order() {
        $order_id = intval($_POST['order_id']);
        $rating = intval($_POST['rating']);
        $comment = sanitize_textarea_field($_POST['comment'] ?? '');
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));
        if ($rating < 1 || $rating > 5) wp_send_json_error(array('message' => 'امتیاز نامعتبر'));
        $order->update_meta_data('_panex_customer_rating', $rating);
        if ($comment) $order->update_meta_data('_panex_customer_review', $comment);
        $order->save();
        $order->add_order_note(sprintf('ثبت امتیاز %d از ۵ توسط مشتری. نظر: %s', $rating, $comment ?: 'بدون نظر'));
        wp_send_json_success(array('message' => 'بازخورد شما ثبت شد'));
    }

    private function format_order($order) {
        $status = $order->get_status();
        $status_name = wc_get_order_status_name($status);

        // Get workflow stage
        $stage = self::get_order_stage($order);
        $stages_data = self::get_order_stages_data($order);

        $timeline = $this->get_order_timeline($order);

        $items = array();
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $items[] = array(
                'name' => $item->get_name(),
                'qty' => $item->get_quantity(),
                'total' => wc_price($item->get_total(), array('currency' => $order->get_currency())),
                'thumb' => $product ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : wc_placeholder_img_src(),
                'url' => $product ? get_permalink($product->get_id()) : '#',
            );
        }

        return array(
            'id' => $order->get_id(),
            'number' => $order->get_order_number(),
            'status' => $status,
            'status_name' => $status_name,
            'stage' => $stage,
            'stages_data' => $stages_data,
            'date' => $order->get_date_created() ? Panex::format_date_persian($order->get_date_created()->getTimestamp()) : '',
            'total' => $order->get_formatted_order_total(),
            'subtotal' => wc_price($order->get_subtotal(), array('currency' => $order->get_currency())),
            'shipping_total' => wc_price($order->get_shipping_total(), array('currency' => $order->get_currency())),
            'payment_method' => $order->get_payment_method_title(),
            'currency' => $order->get_currency(),
            'customer_name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
            'billing' => array(
                'phone' => $order->get_billing_phone(),
                'email' => $order->get_billing_email(),
                'address' => $order->get_billing_address_1(),
                'city' => $order->get_billing_city(),
                'state' => $order->get_billing_state(),
            ),
            'shipping' => array(
                'method' => $order->get_shipping_method(),
                'address' => $order->get_shipping_address_1(),
                'city' => $order->get_shipping_city(),
                'state' => $order->get_shipping_state(),
            ),
            'items' => $items,
            'timeline' => $timeline,
            'customer_note' => $order->get_customer_note(),
            'coupons' => $order->get_coupon_codes(),
        );
    }

    private function get_order_timeline($order) {
        $timeline = array();

        $created = $order->get_date_created();
        if ($created) {
            $timeline[] = array(
                'date' => Panex::format_date_persian($created->getTimestamp()),
                'label' => 'ثبت سفارش',
                'status' => 'pending',
                'icon' => 'cart',
            );
        }

        $paid = $order->get_date_paid();
        if ($paid) {
            $timeline[] = array(
                'date' => Panex::format_date_persian($paid->getTimestamp()),
                'label' => 'پرداخت',
                'status' => 'paid',
                'icon' => 'check',
            );
        }

        // Add workflow stages to timeline
        $stages_data = self::get_order_stages_data($order);
        $stage_icons = array(
            'received'  => 'inbox',
            'packed'    => 'box',
            'posted'    => 'truck',
            'delivered' => 'package',
        );
        foreach (self::get_stage_keys() as $sk) {
            if (isset($stages_data[$sk])) {
                $timeline[] = array(
                    'date' => Panex::format_date_persian($stages_data[$sk]['time']),
                    'label' => self::get_stage_label($sk),
                    'status' => $sk,
                    'icon' => isset($stage_icons[$sk]) ? $stage_icons[$sk] : 'clock',
                );
            }
        }

        return $timeline;
    }

    public static function render_stages_progress($stage, $stages_data) {
        return Panex::render_template('stages-progress', array(
            'stage_keys'    => self::get_stage_keys(),
            'stage_labels'  => self::STAGES,
            'current_stage' => $stage,
            'stages_data'   => $stages_data,
        ));
    }

    public static function render_order_result($o) {
        return Panex::render_template('order-result', array(
            'o'            => $o,
            'stage_keys'   => self::get_stage_keys(),
            'stage_labels' => self::STAGES,
        ));
    }

    /* ===== Admin Panel ===== */

    public function add_admin_menu() {
        add_submenu_page(
            'panex',
            'پیگیری سفارشات',
            'پیگیری سفارشات',
            'manage_options',
            'panex-orders',
            array($this, 'render_admin_page')
        );
    }

    private function query_orders($params) {
        $per_page = 25;
        $paged = isset($params['paged']) ? max(1, intval($params['paged'])) : 1;
        $offset = ($paged - 1) * $per_page;
        $status_filter = isset($params['order_status']) ? sanitize_text_field($params['order_status']) : '';
        $stage_filter = isset($params['track_stage']) ? sanitize_text_field($params['track_stage']) : '';
        $search = isset($params['s']) ? sanitize_text_field($params['s']) : '';
        $df_y = isset($params['df_y']) ? intval($params['df_y']) : 0;
        $df_m = isset($params['df_m']) ? intval($params['df_m']) : 0;
        $df_d = isset($params['df_d']) ? intval($params['df_d']) : 0;
        $dt_y = isset($params['dt_y']) ? intval($params['dt_y']) : 0;
        $dt_m = isset($params['dt_m']) ? intval($params['dt_m']) : 0;
        $dt_d = isset($params['dt_d']) ? intval($params['dt_d']) : 0;
        $date_from = $date_to = '';

        if ($df_y && $df_m && $df_d) {
            $date_from = Panex::jalali_to_gregorian($df_y, $df_m, $df_d);
        }
        if ($dt_y && $dt_m && $dt_d) {
            $date_to = Panex::jalali_to_gregorian($dt_y, $dt_m, $dt_d);
        }

        $base_args = array(
            'limit' => -1,
            'return' => 'ids',
            'orderby' => 'date',
            'order' => 'DESC',
        );

        if (!empty($status_filter) && $status_filter !== 'all') {
            $base_args['status'] = array($status_filter);
        }

        if (!empty($date_from)) {
            $base_args['date_created'] = $date_from . '...' . ($date_to ?: current_time('mysql'));
        }

        $all = wc_get_orders($base_args);

        if (!empty($search)) {
            $search_raw = $search;
            $search_latin = str_replace(
                array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹', '٠','١','٢','٣','٤','٥','٦','٧','٨','٩'),
                array('0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'),
                $search
            );
            $search_lower = function_exists('mb_strtolower') ? mb_strtolower($search_latin) : strtolower($search_latin);

            $filtered = array();
            foreach ($all as $oid) {
                $o = wc_get_order($oid);
                if (!$o) continue;

                $match = false;
                $fname = function_exists('mb_strtolower') ? mb_strtolower($o->get_billing_first_name()) : strtolower($o->get_billing_first_name());
                $lname = function_exists('mb_strtolower') ? mb_strtolower($o->get_billing_last_name()) : strtolower($o->get_billing_last_name());
                $phone = $o->get_billing_phone();
                $email = function_exists('mb_strtolower') ? mb_strtolower($o->get_billing_email()) : strtolower($o->get_billing_email());

                if (strpos($fname, $search_lower) !== false) $match = true;
                elseif (strpos($lname, $search_lower) !== false) $match = true;
                elseif (strpos($phone, $search_latin) !== false) $match = true;
                elseif (strpos($email, $search_lower) !== false) $match = true;
                elseif (is_numeric($search_latin) && (int)$oid === (int)$search_latin) $match = true;

                if ($match) $filtered[] = $oid;
            }
            $all = $filtered;

            if (empty($all)) {
                return array(array(), 0, 0);
            }
        }

        $total = count($all);

        if (!empty($stage_filter) && $stage_filter !== 'all') {
            $filtered = array();
            foreach ($all as $oid) {
                $o = wc_get_order($oid);
                if ($o && self::get_order_stage($o) === $stage_filter) {
                    $filtered[] = $oid;
                }
            }
            $all = $filtered;
            $total = count($all);
        }

        $order_ids = array_slice($all, $offset, $per_page);

        return array($order_ids, $total, (int) ceil($total / $per_page));
    }

    private function render_table_rows($order_ids) {
        ob_start();
        if (empty($order_ids)): ?>
            <tr><td colspan="8" style="text-align:center;padding:40px;color:#94a3b8;">هیچ سفارشی یافت نشد</td></tr>
        <?php else:
            foreach ($order_ids as $oid):
                $order = wc_get_order($oid);
                if (!$order) continue;
                $status = $order->get_status();
                $customer = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
                $phone = $order->get_billing_phone();
                $email = $order->get_billing_email();
                $track_stage = self::get_order_stage($order);
            ?>
            <tr class="panex-order-row" data-order-id="<?php echo $oid; ?>">
                <td><strong>#<?php echo $order->get_order_number(); ?></strong></td>
                <td>
                    <div class="panex-order-customer">
                        <strong><?php echo esc_html($customer ?: 'مهمان'); ?></strong>
                        <?php if ($email): ?><span><?php echo esc_html($email); ?></span><?php endif; ?>
                    </div>
                </td>
                <td><span dir="ltr"><?php echo $phone ? esc_html($phone) : '—'; ?></span></td>
                <td><span class="panex-order-status status-<?php echo $status; ?>"><?php echo wc_get_order_status_name($status); ?></span></td>
                <td>
                    <?php if ($track_stage): ?>
                    <span class="panex-stage-badge stage-<?php echo $track_stage; ?>"><?php echo self::get_stage_label($track_stage); ?></span>
                    <?php else: ?>
                    <span style="color:#94a3b8;font-size:12px;font-weight:500;">—</span>
                    <?php endif; ?>
                </td>
                <td class="panex-order-total"><?php echo $order->get_formatted_order_total(); ?></td>
                <td class="panex-order-date"><?php echo $order->get_date_created() ? Panex::format_date_persian($order->get_date_created()->getTimestamp(), false) : ''; ?></td>
                <td>
                    <div class="panex-order-actions">
                        <button type="button" class="button button-small panex-order-view" data-id="<?php echo $oid; ?>">نمایش</button>
                        <?php if (self::can_advance_stage($order)): ?>
                        <button type="button" class="button button-small panex-order-advance" data-id="<?php echo $oid; ?>">انتقال</button>
                        <?php endif; ?>
                        <button type="button" class="button button-small panex-order-sms" data-id="<?php echo $oid; ?>" data-phone="<?php echo esc_attr($phone); ?>">پیامک</button>
                        <a href="<?php echo admin_url('post.php?post=' . $oid . '&action=edit'); ?>" class="button button-small" target="_blank">ویرایش</a>
                    </div>
                </td>
            </tr>
        <?php endforeach;
        endif;
        return ob_get_clean();
    }

    private function render_pagination($current, $total_pages) {
        if ($total_pages <= 1) return '';
        return '<div class="panex-orders-pagination">' .
            paginate_links(array(
                'base' => add_query_arg('paged', '%#%'),
                'format' => '',
                'prev_text' => '&rarr;',
                'next_text' => '&larr;',
                'total' => $total_pages,
                'current' => $current,
            )) . '</div>';
    }

    public function render_admin_page() {
        $status_filter = isset($_GET['order_status']) ? sanitize_text_field($_GET['order_status']) : '';
        $stage_filter = isset($_GET['track_stage']) ? sanitize_text_field($_GET['track_stage']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $df_y = isset($_GET['df_y']) ? intval($_GET['df_y']) : 0;
        $df_m = isset($_GET['df_m']) ? intval($_GET['df_m']) : 0;
        $df_d = isset($_GET['df_d']) ? intval($_GET['df_d']) : 0;
        $dt_y = isset($_GET['dt_y']) ? intval($_GET['dt_y']) : 0;
        $dt_m = isset($_GET['dt_m']) ? intval($_GET['dt_m']) : 0;
        $dt_d = isset($_GET['dt_d']) ? intval($_GET['dt_d']) : 0;

        list($order_ids, $total, $total_pages) = $this->query_orders(array(
            'paged' => isset($_GET['paged']) ? intval($_GET['paged']) : 1,
            'order_status' => $status_filter,
            'track_stage' => $stage_filter,
            's' => $search,
            'df_y' => $df_y,
            'df_m' => $df_m,
            'df_d' => $df_d,
            'dt_y' => $dt_y,
            'dt_m' => $dt_m,
            'dt_d' => $dt_d,
        ));

        $statuses = wc_get_order_statuses();
        $stages = self::get_stages();
        ?>
        <div class="wrap panex-admin-wrap" style="direction:rtl;font-family:Vazirmatn,sans-serif;">
            <div class="panex-admin-header">
                <div class="panex-admin-brand">
                    <img class="panex-admin-logo" src="<?php echo PANEX_URL . 'assets/images/Logo/Panex_Logo.webp'; ?>" alt="Panex" style="height:36px;width:auto;object-fit:contain;">
                    <div>
                        <div class="panex-admin-title">پیگیری سفارشات</div>
                        <div class="panex-admin-subtitle">مدیریت و پیگیری سفارشات ووکامرس</div>
                    </div>
                </div>
                <div class="panex-admin-stats">
                    <span class="panex-admin-stat" id="panex-order-count"><?php echo $total; ?> سفارش</span>
                </div>
            </div>

            <div class="panex-section-card">
                <form class="panex-orders-filter">
                    <input type="hidden" name="page" value="panex-orders">
                    <div class="panex-filter-row">
                        <select name="order_status" class="panex-filter-select">
                            <option value="all">همه وضعیت‌های ووکامرس</option>
                            <?php foreach ($statuses as $sk => $sl): ?>
                            <option value="<?php echo esc_attr(str_replace('wc-', '', $sk)); ?>" <?php selected($status_filter, str_replace('wc-', '', $sk)); ?>><?php echo esc_html($sl); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="track_stage" class="panex-filter-select">
                            <option value="all">همه مراحل پیگیری</option>
                            <?php foreach ($stages as $sk => $sl): ?>
                            <option value="<?php echo esc_attr($sk); ?>" <?php selected($stage_filter, $sk); ?>><?php echo esc_html($sl); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span style="display:inline-flex;align-items:center;gap:2px;">
                            <input type="number" name="df_y" value="<?php echo $df_y ?: ''; ?>" placeholder="سال" min="1300" max="1500" style="width:68px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                            <input type="number" name="df_m" value="<?php echo $df_m ?: ''; ?>" placeholder="ماه" min="1" max="12" style="width:50px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                            <input type="number" name="df_d" value="<?php echo $df_d ?: ''; ?>" placeholder="روز" min="1" max="31" style="width:50px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                            <span style="font-size:11px;color:#94a3b8;margin:0 4px;">تا</span>
                            <input type="number" name="dt_y" value="<?php echo $dt_y ?: ''; ?>" placeholder="سال" min="1300" max="1500" style="width:68px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                            <input type="number" name="dt_m" value="<?php echo $dt_m ?: ''; ?>" placeholder="ماه" min="1" max="12" style="width:50px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                            <input type="number" name="dt_d" value="<?php echo $dt_d ?: ''; ?>" placeholder="روز" min="1" max="31" style="width:50px;height:32px;padding:0 4px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;text-align:center;">
                        </span>
                        <input type="text" name="s" class="panex-filter-search" value="<?php echo esc_attr($search); ?>" placeholder="جستجوی سفارش، نام، موبایل...">
                        <button type="submit" class="button button-primary">فیلتر</button>
                        <a href="?page=panex-orders" class="button">پاک کردن</a>
                    </div>
                </form>
            </div>

            <div class="panex-section-card" style="padding:0;overflow:hidden;">
                <div class="panex-orders-table-wrap">
                    <table class="panex-orders-table">
                        <thead>
                            <tr>
                                <th>شماره سفارش</th>
                                <th>مشتری</th>
                                <th>موبایل</th>
                                <th>وضعیت</th>
                                <th>مرحله پیگیری</th>
                                <th>مبلغ</th>
                                <th>تاریخ</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>
                        <tbody id="panex-orders-tbody">
                            <?php echo $this->render_table_rows($order_ids); ?>
                        </tbody>
                    </table>
                </div>
                <div id="panex-orders-pagination">
                    <?php echo $this->render_pagination($paged = isset($_GET['paged']) ? intval($_GET['paged']) : 1, $total_pages); ?>
                </div>
            </div>
        </div>

        <!-- Order Detail Modal -->
        <div class="panex-modal-overlay" id="panex-order-modal" style="display:none;">
            <div class="panex-modal-box">
                <div class="panex-modal-header">
                    <h3>جزئیات سفارش <span id="panex-modal-order-number"></span></h3>
                    <button type="button" class="panex-modal-close" onclick="document.getElementById('panex-order-modal').style.display='none'">&times;</button>
                </div>
                <div class="panex-modal-body" id="panex-modal-body">
                    <div class="panex-loading">در حال بارگذاری...</div>
                </div>
            </div>
        </div>

        <!-- Advance Stage Modal -->
        <div class="panex-modal-overlay" id="panex-advance-modal" style="display:none;">
            <div class="panex-modal-box" style="max-width:440px;">
                <div class="panex-modal-header">
                    <h3>انتقال به مرحله بعد</h3>
                    <button type="button" class="panex-modal-close" onclick="document.getElementById('panex-advance-modal').style.display='none'">&times;</button>
                </div>
                <div class="panex-modal-body">
                    <p style="font-size:13px;color:#475569;margin:0 0 8px;">سفارش <strong id="panex-advance-order-label"></strong></p>
                    <p style="font-size:13px;color:#475569;margin:0 0 16px;">مرحله بعد: <strong id="panex-advance-next-label" style="color:#059669;"></strong></p>
                    <textarea id="panex-advance-note" rows="3" class="large-text" style="width:100%;border-radius:8px;border:1.5px solid #e2e8f0;padding:10px;font-size:13px;font-family:inherit;" placeholder="یادداشت برای این مرحله (اختیاری)..."></textarea>
                    <div style="display:flex;gap:8px;margin-top:12px;">
                        <button type="button" class="button button-primary" id="panex-advance-confirm">انتقال</button>
                        <button type="button" class="button" onclick="document.getElementById('panex-advance-modal').style.display='none'">انصراف</button>
                    </div>
                    <div class="panex-advance-status" style="margin-top:8px;font-size:12px;"></div>
                </div>
            </div>
        </div>

        <!-- SMS Modal -->
        <div class="panex-modal-overlay" id="panex-sms-modal" style="display:none;">
            <div class="panex-modal-box" style="max-width:420px;">
                <div class="panex-modal-header">
                    <h3>ارسال پیامک</h3>
                    <button type="button" class="panex-modal-close" onclick="document.getElementById('panex-sms-modal').style.display='none'">&times;</button>
                </div>
                <div class="panex-modal-body">
                    <p style="font-size:13px;color:#475569;margin:0 0 12px;">ارسال پیامک به مشتری سفارش <strong id="panex-sms-order-label"></strong></p>
                    <p style="font-size:12px;color:#94a3b8;margin:0 0 16px;">شماره: <span dir="ltr" id="panex-sms-phone-label"></span></p>
                    <textarea id="panex-sms-text" rows="4" class="large-text" style="width:100%;border-radius:8px;border:1.5px solid #e2e8f0;padding:10px;font-size:13px;font-family:inherit;" placeholder="متن پیامک..."></textarea>
                    <div style="display:flex;gap:8px;margin-top:12px;">
                        <button type="button" class="button button-primary" id="panex-sms-send-btn">ارسال</button>
                        <button type="button" class="button" onclick="document.getElementById('panex-sms-modal').style.display='none'">انصراف</button>
                    </div>
                    <div class="panex-sms-status" style="margin-top:8px;font-size:12px;"></div>
                </div>
            </div>
        </div>

        <script>
        jQuery(function($) {
            // View order details
            $(document).on('click', '.panex-order-view', function() {
                var oid = $(this).data('id');
                $('#panex-order-modal').show();
                $('#panex-modal-body').html('<div class="panex-loading">در حال بارگذاری...</div>');
                $.post(ajaxurl, {
                    action: 'panex_admin_get_order',
                    order_id: oid,
                    _wpnonce: '<?php echo wp_create_nonce('panex_admin_order'); ?>'
                }, function(r) {
                    if (r.success) {
                        $('#panex-modal-order-number').text('#' + r.data.number);
                        $('#panex-modal-body').html(r.data.html);
                    } else {
                        $('#panex-modal-body').html('<p style="color:#dc2626;padding:20px;text-align:center;">خطا در بارگذاری اطلاعات</p>');
                    }
                });
            });

            // Advance stage modal (table row)
            $(document).on('click', '.panex-order-advance', function() {
                var oid = $(this).data('id');
                var row = $(this).closest('tr');
                var stageLabel = row.find('.panex-stage-badge').text().trim();
                var nextLabel = '';
                if (stageLabel === '<?php echo self::get_stage_label('received'); ?>') nextLabel = '<?php echo self::get_stage_label('packed'); ?>';
                else if (stageLabel === '<?php echo self::get_stage_label('packed'); ?>') nextLabel = '<?php echo self::get_stage_label('posted'); ?>';
                else if (stageLabel === '<?php echo self::get_stage_label('posted'); ?>') nextLabel = '<?php echo self::get_stage_label('delivered'); ?>';
                else { alert('این سفارش در مرحله نهایی است'); return; }
                $('#panex-advance-order-label').text('#' + oid);
                $('#panex-advance-next-label').text(nextLabel);
                $('#panex-advance-confirm').data('id', oid);
                $('#panex-advance-note').val('');
                $('#panex-advance-modal').show();
                $('.panex-advance-status').empty();
            });

            // Advance stage inline (from detail modal)
            $(document).on('click', '.panex-admin-advance-inline', function() {
                var oid = $(this).data('id');
                var nextLabel = $(this).text().replace('انتقال به: ', '').trim();
                $('#panex-advance-order-label').text('#' + oid);
                $('#panex-advance-next-label').text(nextLabel);
                $('#panex-advance-confirm').data('id', oid).removeAttr('data-target-stage');
                $('#panex-advance-note').val('');
                $('#panex-advance-modal').show();
                $('.panex-advance-status').empty();
            });

            // Set specific stage (click on a pending stage)
            $(document).on('click', '[data-action="set-stage"]', function() {
                var oid = $(this).data('order');
                var stage = $(this).data('stage');
                var label = $(this).find('.panex-admin-stage-label').text().trim();
                $('#panex-advance-order-label').text('#' + oid);
                $('#panex-advance-next-label').text(label);
                $('#panex-advance-confirm').data('id', oid).data('target-stage', stage);
                $('#panex-advance-note').val('');
                $('#panex-advance-modal').show();
                $('.panex-advance-status').empty();
            });

            // Confirm advance / set stage
            $(document).on('click', '#panex-advance-confirm', function() {
                var oid = $(this).data('id');
                var targetStage = $(this).data('target-stage');
                var note = $('#panex-advance-note').val();
                var btn = $(this);
                var action = targetStage ? 'panex_admin_set_stage' : 'panex_admin_advance_stage';
                var data = { action: action, order_id: oid, note: note, _wpnonce: '<?php echo wp_create_nonce('panex_admin_order'); ?>' };
                if (targetStage) data.stage = targetStage;
                btn.prop('disabled', true).text('در حال انتقال...');
                $.post(ajaxurl, data, function(r) {
                    btn.prop('disabled', false).text('انتقال');
                    if (r.success) {
                        $('.panex-advance-status').html('<span style="color:#059669;">✅ ' + r.data.message + '</span>');
                        setTimeout(function() {
                            $('#panex-advance-modal').hide();
                            location.reload();
                        }, 1200);
                    } else {
                        $('.panex-advance-status').html('<span style="color:#dc2626;">❌ ' + r.data.message + '</span>');
                    }
                });
            });

            // SMS modal
            $(document).on('click', '.panex-order-sms', function() {
                var oid = $(this).data('id');
                var phone = $(this).data('phone');
                $('#panex-sms-order-label').text('#' + oid);
                $('#panex-sms-phone-label').text(phone);
                $('#panex-sms-send-btn').data('id', oid).data('phone', phone);
                $('#panex-sms-text').val('');
                $('#panex-sms-modal').show();
            });

            // Send SMS
            $(document).on('click', '#panex-sms-send-btn', function() {
                var oid = $(this).data('id');
                var phone = $(this).data('phone');
                var text = $('#panex-sms-text').val();
                var btn = $(this);
                if (!text) { $('.panex-sms-status').html('<span style="color:#dc2626;">متن پیامک را وارد کنید</span>'); return; }
                btn.prop('disabled', true).text('در حال ارسال...');
                $.post(ajaxurl, {
                    action: 'panex_admin_send_sms',
                    order_id: oid,
                    phone: phone,
                    text: text,
                    _wpnonce: '<?php echo wp_create_nonce('panex_admin_order'); ?>'
                }, function(r) {
                    btn.prop('disabled', false).text('ارسال');
                    if (r.success) {
                        $('.panex-sms-status').html('<span style="color:#059669;">✅ پیامک ارسال شد</span>');
                        setTimeout(function() { $('#panex-sms-modal').hide(); }, 1500);
                    } else {
                        $('.panex-sms-status').html('<span style="color:#dc2626;">❌ ' + r.data.message + '</span>');
                    }
                });
            });

            // Close modals on overlay click
            $(document).on('click', '.panex-modal-overlay', function(e) {
                if (e.target === this) $(this).hide();
            });

            // Close on Escape
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') $('.panex-modal-overlay').hide();
            });

            // AJAX filter
            function loadOrders(data) {
                data.action = 'panex_admin_search_orders';
                data._wpnonce = '<?php echo wp_create_nonce('panex_admin_order'); ?>';
                $('#panex-orders-tbody').html('<tr><td colspan="8" style="text-align:center;padding:40px;color:#94a3b8;"><span style="display:inline-block;width:20px;height:20px;border:2px solid #e2e8f0;border-top-color:#4f46e5;border-radius:50%;animation:spin 0.6s linear infinite;vertical-align:middle;margin-left:8px;"></span> در حال جستجو...</td></tr>');
                $.post(ajaxurl, data, function(r) {
                    if (r.success) {
                        $('#panex-orders-tbody').html(r.data.rows);
                        $('#panex-orders-pagination').html(r.data.pagination);
                        $('#panex-order-count').text(r.data.total);
                    } else {
                        $('#panex-orders-tbody').html('<tr><td colspan="8" style="text-align:center;padding:40px;color:#dc2626;">خطا در جستجو</td></tr>');
                    }
                });
            }
            $('.panex-orders-filter').on('submit', function(e) {
                e.preventDefault();
                var data = $(this).serializeArray();
                var obj = {};
                $.each(data, function() { obj[this.name] = this.value; });
                obj.paged = 1;
                loadOrders(obj);
            });
            $(document).on('click', '.panex-orders-pagination a', function(e) {
                e.preventDefault();
                var href = $(this).attr('href');
                var page = 1;
                if (href) { var m = href.match(/paged=(\d+)/); if (m) page = m[1]; }
                if ($(this).closest('.page-numbers').hasClass('current')) return;
                var formData = $('.panex-orders-filter').serializeArray();
                var obj = {};
                $.each(formData, function() { obj[this.name] = this.value; });
                obj.paged = page;
                loadOrders(obj);
            });

            // Save inline status
            $(document).on('click', '.panex-inline-status-save', function() {
                var btn = $(this);
                var oid = btn.data('id');
                var status = btn.closest('.panex-admin-order-status-section').find('.panex-inline-status').val();
                var msgEl = btn.closest('.panex-admin-order-status-section').find('.panex-inline-status-msg');
                btn.prop('disabled', true);
                $.post(ajaxurl, {
                    action: 'panex_admin_update_status',
                    order_id: oid,
                    status: status,
                    _wpnonce: '<?php echo wp_create_nonce('panex_admin_order'); ?>'
                }, function(r) {
                    btn.prop('disabled', false);
                    if (r.success) {
                        msgEl.text('✅ ' + r.data.message).css('color', '#059669').show();
                        setTimeout(function() { msgEl.fadeOut(); }, 3000);
                    } else {
                        msgEl.text('❌ ' + r.data.message).css('color', '#dc2626').show();
                    }
                });
            });
        });
        </script>
        <style>@keyframes spin{to{transform:rotate(360deg)}}</style>
        </script>
        <?php
    }

    public function ajax_admin_get_order() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        $order_id = intval($_POST['order_id']);
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));

        $stage = self::get_order_stage($order);
        $stages_data = self::get_order_stages_data($order);
        $next_stage = self::get_next_stage($stage);

        $statuses = wc_get_order_statuses();
        $status_options = '';
        $current_status = $order->get_status();
        foreach ($statuses as $sk => $sl) {
            $sk_clean = str_replace('wc-', '', $sk);
            $selected = $sk_clean === $current_status ? 'selected' : '';
            $status_options .= '<option value="' . esc_attr($sk_clean) . '" ' . $selected . '>' . esc_html($sl) . '</option>';
        }

        $items_html = '';
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $thumb = $product ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : wc_placeholder_img_src();
            $items_html .= '
            <div class="panex-admin-order-item">
                <img src="' . esc_url($thumb) . '" alt="">
                <div class="panex-admin-order-item-info">
                    <strong>' . esc_html($item->get_name()) . '</strong>
                    <span>' . wc_price($item->get_total(), array('currency' => $order->get_currency())) . ' × ' . $item->get_quantity() . '</span>
                </div>
            </div>';
        }

        $notes_html = '';
        $notes = wc_get_order_notes(array('order_id' => $order_id, 'limit' => 10));
        foreach ($notes as $note) {
            $is_system = $note->added_by === 'system' || $note->added_by === 'WooCommerce';
            $notes_html .= '<div class="panex-admin-note' . ($is_system ? ' system' : '') . '">
                <div class="panex-admin-note-text">' . wp_kses_post($note->content) . '</div>
                <div class="panex-admin-note-date">' . Panex::format_date_persian($note->date_created->getTimestamp()) . ' — ' . esc_html($note->added_by) . '</div>
            </div>';
        }

        ob_start();
        ?>
        <div class="panex-admin-order-detail">

            <!-- Workflow Progress -->
            <div class="panex-admin-stage-progress">
                <h4 style="margin:0 0 12px;font-size:13px;color:#334155;">مراحل پیگیری سفارش</h4>
                <div class="panex-admin-stage-steps">
                    <?php foreach (self::get_stage_keys() as $sk):
                        $is_done = isset($stages_data[$sk]);
                        $is_current = $sk === $stage;
                        $label = self::get_stage_label($sk);
                        $time = isset($stages_data[$sk]['time']) ? $stages_data[$sk]['time'] : '';
                        $ts = $time ? Panex::format_date_persian($time) : '';
                        $note_txt = isset($stages_data[$sk]['note']) ? $stages_data[$sk]['note'] : '';
                        $next_key = self::get_next_stage($sk);
                        $clickable = !$is_done && !$is_current;
                        $cls = $is_done ? 'done' : ($is_current ? 'current' : 'pending');
                        if ($clickable) $cls .= ' clickable';
                    ?>
                    <div class="panex-admin-stage-step <?php echo $cls; ?>" <?php echo $clickable ? 'data-action="set-stage" data-order="' . $order_id . '" data-stage="' . $sk . '"' : ''; ?>>
                        <div class="panex-admin-stage-dot">
                            <?php if ($is_done): ?>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <?php elseif ($is_current): ?>
                            <span class="panex-admin-stage-pulse"></span>
                            <?php endif; ?>
                        </div>
                        <div class="panex-admin-stage-info">
                            <span class="panex-admin-stage-label <?php echo $is_current ? 'current-label' : ''; ?>"><?php echo esc_html($label); ?></span>
                            <?php if ($ts): ?>
                            <span class="panex-admin-stage-time"><?php echo $ts; ?></span>
                            <?php endif; ?>
                            <?php if ($note_txt): ?>
                            <span class="panex-admin-stage-note"><?php echo esc_html($note_txt); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($next_key): ?>
                        <div class="panex-admin-stage-connector <?php echo $is_done ? 'done' : ''; ?>"></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($next_stage): ?>
                <button type="button" class="button button-primary panex-admin-advance-inline" data-id="<?php echo $order_id; ?>" style="margin-top:12px;font-size:12px;">
                    انتقال به: <?php echo self::get_stage_label($next_stage); ?>
                </button>
                <?php else: ?>
                <div style="margin-top:12px;padding:8px 12px;background:#f0fdf4;border-radius:6px;font-size:12px;color:#059669;font-weight:500;display:flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    تحویل نهایی شده
                </div>
                <?php endif; ?>
            </div>

            <div class="panex-admin-order-info-grid">
                <div><span>مشتری:</span><span><?php echo esc_html($order->get_billing_first_name() . ' ' . $order->get_billing_last_name()); ?></span></div>
                <div><span>موبایل:</span><span dir="ltr"><?php echo esc_html($order->get_billing_phone()); ?></span></div>
                <div><span>ایمیل:</span><span dir="ltr"><?php echo esc_html($order->get_billing_email()); ?></span></div>
                <div><span>تاریخ سفارش:</span><span><?php echo $order->get_date_created() ? Panex::format_date_persian($order->get_date_created()->getTimestamp()) : ''; ?></span></div>
                <div><span>روش پرداخت:</span><span><?php echo esc_html($order->get_payment_method_title()); ?></span></div>
                <div><span>مبلغ کل:</span><span><?php echo $order->get_formatted_order_total(); ?></span></div>
            </div>

            <div class="panex-admin-order-status-section">
                <label>تغییر وضعیت ووکامرس:</label>
                <select class="panex-inline-status" data-id="<?php echo $order_id; ?>"><?php echo $status_options; ?></select>
                <button type="button" class="button button-small panex-inline-status-save" data-id="<?php echo $order_id; ?>">ذخیره</button>
                <span class="panex-inline-status-msg" style="display:none;margin-right:8px;font-size:12px;"></span>
            </div>

            <div class="panex-admin-order-section">
                <h4>محصولات</h4>
                <?php echo $items_html; ?>
            </div>

            <div class="panex-admin-order-section">
                <h4>گزارشات سفارش</h4>
                <?php echo $notes_html ?: '<p style="color:#94a3b8;font-size:12px;">گزارشی ثبت نشده</p>'; ?>
            </div>
        </div>
        <?php
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html, 'number' => $order->get_order_number()));
    }

    public function ajax_admin_advance_stage() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        $order_id = intval($_POST['order_id']);
        $note = sanitize_textarea_field($_POST['note'] ?? '');
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));

        $current_stage = self::get_order_stage($order);
        $next_stage = self::get_next_stage($current_stage);
        if (empty($next_stage)) {
            wp_send_json_error(array('message' => 'این سفارش در مرحله نهایی است'));
        }

        self::set_order_stage($order, $next_stage, $note);
        $label = self::get_stage_label($next_stage);
        wp_send_json_success(array('message' => "مرحله به «{$label}» تغییر یافت", 'stage' => $next_stage));
    }

    public function ajax_admin_update_status() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        $order_id = intval($_POST['order_id']);
        $status = sanitize_text_field($_POST['status']);
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));
        $order->update_status($status);
        $order->add_order_note(sprintf('وضعیت سفارش به %s تغییر یافت (توسط پنکس)', wc_get_order_status_name($status)));
        $order->save();
        wp_send_json_success(array('message' => 'وضعیت به‌روز شد'));
    }

    public function ajax_admin_set_stage() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        $order_id = intval($_POST['order_id']);
        $target_stage = sanitize_text_field($_POST['stage']);
        $note = sanitize_textarea_field($_POST['note'] ?? '');
        $order = wc_get_order($order_id);
        if (!$order) wp_send_json_error(array('message' => 'سفارش یافت نشد'));
        if (!in_array($target_stage, self::get_stage_keys())) {
            wp_send_json_error(array('message' => 'مرحله نامعتبر است'));
        }
        self::set_order_stage($order, $target_stage, $note);
        $label = self::get_stage_label($target_stage);
        wp_send_json_success(array('message' => "مرحله به «{$label}» تغییر یافت", 'stage' => $target_stage));
    }

    public function ajax_admin_send_sms() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        $phone = preg_replace('/[^0-9]/', '', $_POST['phone']);
        $text = sanitize_text_field($_POST['text']);
        if (empty($phone) || empty($text)) {
            wp_send_json_error(array('message' => 'شماره یا متن پیامک وارد نشده'));
        }
        $sms_enabled = Panex::get_option('enable_sms', '0') === '1';
        if (!$sms_enabled) {
            wp_send_json_error(array('message' => 'سامانه پیامکی فعال نیست'));
        }
        $sent = Panex_SMS::get_instance()->send($phone, $text);
        if ($sent) {
            $order_id = intval($_POST['order_id']);
            if ($order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    $order->add_order_note('پیامک به مشتری ارسال شد: ' . $text);
                    $order->save();
                }
            }
            wp_send_json_success(array('message' => 'پیامک ارسال شد'));
        } else {
            wp_send_json_error(array('message' => 'خطا در ارسال پیامک'));
        }
    }

    public function ajax_admin_search_orders() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_admin_order')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز'));
        }
        list($order_ids, $total, $total_pages) = $this->query_orders($_POST);
        $rows = $this->render_table_rows($order_ids);
        $pagination = $this->render_pagination(isset($_POST['paged']) ? intval($_POST['paged']) : 1, $total_pages);
        wp_send_json_success(array(
            'rows' => $rows,
            'pagination' => $pagination,
            'total' => $total . ' سفارش',
        ));
    }
}

Panex_Order_Tracking::get_instance();
