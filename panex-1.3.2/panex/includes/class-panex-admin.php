<?php
defined('ABSPATH') || exit;

class Panex_Admin {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_filter('plugin_action_links_' . plugin_basename(PANEX_FILE), array($this, 'add_action_links'));
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
        // add_action('admin_footer_text', array($this, 'admin_footer_text'));
        add_action('wp_ajax_panex_search_users', array($this, 'ajax_search_users'));
        add_action('wp_ajax_panex_approve_review', array($this, 'ajax_approve_review'));
        add_action('wp_ajax_panex_reply_review', array($this, 'ajax_reply_review'));
        add_action('wp_ajax_panex_load_tab', array($this, 'ajax_load_tab'));
        add_action('wp_ajax_panex_load_menus_tab', array($this, 'ajax_load_menus_tab'));
        add_action('wp_ajax_panex_load_notifications_tab', array($this, 'ajax_load_notifications_tab'));
        add_action('load-toplevel_page_panex', array($this, 'handle_import_export'));
        add_action('admin_post_panex_regenerate_coupons', array($this, 'handle_admin_post'));
        add_action('wp_ajax_panex_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_panex_reset_appearance', array($this, 'ajax_reset_appearance'));
        add_action('admin_post_panex_reset_appearance', array($this, 'handle_admin_post'));
        add_action('admin_post_panex_export_csv', array($this, 'handle_export_csv'));
        add_action('admin_post_panex_test_email', array($this, 'handle_test_email'));
        add_action('admin_post_panex_test_sms', array($this, 'handle_test_sms'));
        add_action('updated_option', array($this, 'auto_sync_coupons'), 10, 1);
        add_action('added_option', array($this, 'auto_sync_coupons'), 10, 1);
    }

    public function auto_sync_coupons($option) {
        static $done = false;
        if ($done) return;
        if (strpos($option, 'panex_coupon_') === 0 && Panex::is_woocommerce_active()) {
            $done = true;
            Panex_WooCommerce::regenerate_all_coupons();
        }
    }

    public function handle_admin_post() {
        if (!current_user_can('manage_options')) {
            wp_die('دسترسی غیرمجاز.');
        }
        $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

        if ($action === 'panex_regenerate_coupons') {
            check_admin_referer('panex_regenerate_action');
            if (Panex::is_woocommerce_active()) {
                Panex_WooCommerce::regenerate_all_coupons();
            }
            wp_redirect(admin_url('admin.php?page=panex&tab=coupon&updated=1'));
            exit;
        }

        if ($action === 'panex_reset_appearance') {
            check_admin_referer('panex_reset_action');
            $appearance_options = array(
                'panex_login_theme', 'panex_panel_theme', 'panex_primary_color', 'panex_secondary_color',
                'panex_custom_logo', 'panex_custom_bg', 'panex_login_bg_color', 'panex_login_bg_gradient', 'panex_login_container_bg',
                'panex_login_container_radius', 'panex_login_btn_color', 'panex_login_btn_text_color',
                'panex_login_btn_radius', 'panex_login_field_bg', 'panex_login_field_text_color',
                'panex_login_field_border_color', 'panex_login_field_radius', 'panex_login_field_focus_color',
                'panex_panel_logo', 'panex_panel_logo_text', 'panex_panel_title', 'panex_panel_subtitle',
                'panex_dark_mode', 'panex_disable_fonts', 'panex_login_brand', 'panex_login_desc',
                'panex_login_loggedin_title_color', 'panex_login_loggedin_desc_color', 'panex_login_loggedin_icon_color',
                'panex_login_backlink_bg', 'panex_login_backlink_text_color',
                'panex_login_dark_loggedin_title_color', 'panex_login_dark_loggedin_desc_color', 'panex_login_dark_loggedin_icon_color',
                'panex_login_dark_backlink_bg', 'panex_login_dark_backlink_text_color',
                'panex_login_dark_bg_color', 'panex_login_dark_bg_gradient', 'panex_login_dark_container_bg',
                'panex_login_dark_btn_color', 'panex_login_dark_btn_text_color',
                'panex_login_dark_field_bg', 'panex_login_dark_field_text_color',
                'panex_login_dark_field_border_color', 'panex_login_dark_field_focus_color',
                'panex_panel_bg', 'panex_panel_card_bg', 'panex_panel_header_bg',
                'panex_panel_text_color', 'panex_panel_text_muted', 'panex_panel_border_color',
                'panex_panel_dark_bg', 'panex_panel_dark_card_bg', 'panex_panel_dark_header_bg',
                'panex_panel_dark_text_color', 'panex_panel_dark_text_muted', 'panex_panel_dark_border_color',
                'panex_panel_hero_bg', 'panex_panel_dark_hero_bg',
                'panex_panel_btn_primary', 'panex_panel_dark_btn_primary',
                'panex_panel_btn_outline', 'panex_panel_dark_btn_outline',
            );
            foreach ($appearance_options as $opt) {
                delete_option($opt);
            }
            delete_transient('panex_auth_inline_css');
            delete_transient('panex_panel_inline_css');
            wp_redirect(admin_url('admin.php?page=panex&tab=appearance&updated=1'));
            exit;
        }

        wp_redirect(admin_url('admin.php?page=panex'));
        exit;
    }

    public function ajax_save_settings() {
        if (!current_user_can('manage_options')) wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'));

        $option_page = sanitize_key($_POST['option_page'] ?? '');
        if (empty($option_page)) wp_send_json_error(array('message' => 'گروه تنظیمات مشخص نشده.'));

        // Verify the nonce from settings_fields (action: {option_page}-options)
        if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', $option_page . '-options')) {
            wp_send_json_error(array('message' => 'خطای امنیتی. لطفاً صفحه را رفرش کنید.'));
        }

        global $new_whitelist_options;
        $registered = $new_whitelist_options[$option_page] ?? array();

        foreach ($registered as $option_name) {
            if (isset($_POST[$option_name])) {
                update_option($option_name, wp_unslash($_POST[$option_name]));
            } else {
                // Handle unchecked checkboxes
                $current = get_option($option_name);
                if ($current !== false) {
                    $current_val = get_option($option_name, '');
                    if (is_string($current_val) || is_numeric($current_val)) {
                        update_option($option_name, '');
                    }
                }
            }
        }

        delete_transient('panex_auth_inline_css');
        delete_transient('panex_panel_inline_css');
        wp_send_json_success(array('message' => 'تنظیمات ذخیره شد.'));
    }

    public function ajax_reset_appearance() {
        check_ajax_referer('panex_reset_action');
        if (!current_user_can('manage_options')) wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'));

        $appearance_options = array(
            'panex_login_theme', 'panex_panel_theme', 'panex_primary_color', 'panex_secondary_color',
            'panex_custom_logo', 'panex_custom_bg', 'panex_login_bg_color', 'panex_login_bg_gradient', 'panex_login_container_bg',
            'panex_login_container_radius', 'panex_login_btn_color', 'panex_login_btn_text_color',
            'panex_login_btn_radius', 'panex_login_field_bg', 'panex_login_field_text_color',
            'panex_login_field_border_color', 'panex_login_field_radius', 'panex_login_field_focus_color',
            'panex_panel_logo', 'panex_panel_logo_text', 'panex_panel_title', 'panex_panel_subtitle',
            'panex_dark_mode', 'panex_disable_fonts', 'panex_login_brand', 'panex_login_desc',
            'panex_login_loggedin_title_color', 'panex_login_loggedin_desc_color', 'panex_login_loggedin_icon_color',
            'panex_login_backlink_bg', 'panex_login_backlink_text_color',
            'panex_login_dark_loggedin_title_color', 'panex_login_dark_loggedin_desc_color', 'panex_login_dark_loggedin_icon_color',
            'panex_login_dark_backlink_bg', 'panex_login_dark_backlink_text_color',
            'panex_login_dark_bg_color', 'panex_login_dark_bg_gradient', 'panex_login_dark_container_bg',
            'panex_login_dark_btn_color', 'panex_login_dark_btn_text_color',
            'panex_login_dark_field_bg', 'panex_login_dark_field_text_color',
            'panex_login_dark_field_border_color', 'panex_login_dark_field_focus_color',
            'panex_custom_logo', 'panex_custom_bg',
            'panex_panel_bg', 'panex_panel_card_bg', 'panex_panel_header_bg',
            'panex_panel_text_color', 'panex_panel_text_muted', 'panex_panel_border_color',
            'panex_panel_dark_bg', 'panex_panel_dark_card_bg', 'panex_panel_dark_header_bg',
            'panex_panel_dark_text_color', 'panex_panel_dark_text_muted', 'panex_panel_dark_border_color',
            'panex_panel_hero_bg', 'panex_panel_dark_hero_bg',
            'panex_panel_btn_primary', 'panex_panel_dark_btn_primary',
            'panex_panel_btn_outline', 'panex_panel_dark_btn_outline',
        );
        foreach ($appearance_options as $opt) {
            delete_option($opt);
        }

        delete_transient('panex_auth_inline_css');
        delete_transient('panex_panel_inline_css');
        wp_send_json_success(array('message' => 'تنظیمات ظاهری به حالت پیشفرض بازگشت.'));
    }

    public function handle_import_export() {
        if (isset($_POST['panex_do_import']) && !empty($_POST['panex_import_json'])) {
            if (!current_user_can('manage_options')) {
                wp_die('دسترسی غیرمجاز.');
            }
            check_admin_referer('panex_import_action');
            $import = json_decode(stripslashes($_POST['panex_import_json']), true);
            if (is_array($import)) {
                foreach ($import as $key => $value) {
                    update_option($key, $value);
                }
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-success"><p>تنظیمات با موفقیت وارد شدند.</p></div>';
                });
            } else {
                add_action('admin_notices', function() {
                    echo '<div class="notice notice-error"><p>فرمت JSON نامعتبر است.</p></div>';
                });
            }
        }
    }

    public function admin_assets($hook) {
        if (strpos($hook, 'panex') === false) return;
        wp_enqueue_media();
        wp_enqueue_style('panex-admin', PANEX_URL . 'assets/css/admin.css', array(), PANEX_VERSION);
        wp_enqueue_script('panex-admin', PANEX_URL . 'assets/js/admin.js', array('jquery', 'media-upload'), PANEX_VERSION, true);
        wp_localize_script('panex-admin', 'panexAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'searchNonce' => wp_create_nonce('panex_user_search'),
            'nonce' => wp_create_nonce('panex_nonce'),
        ));
    }

    public function ajax_search_users() {
        check_ajax_referer('panex_user_search', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'));
        }
        $search = isset($_GET['q']) ? sanitize_text_field($_GET['q']) : '';
        $exclude = isset($_GET['exclude']) ? array_map('intval', explode(',', $_GET['exclude'])) : array();

        $args = array(
            'search' => '*' . $search . '*',
            'search_columns' => array('user_login', 'user_email', 'display_name'),
            'exclude' => $exclude,
            'number' => 20,
            'orderby' => 'display_name',
            'order' => 'ASC',
        );

        $users = get_users($args);
        $results = array();

        foreach ($users as $u) {
            $results[] = array(
                'id' => $u->ID,
                'text' => $u->display_name . ' (' . $u->user_email . ')',
            );
        }

        wp_send_json($results);
    }

    public function sanitize_role_tab_access($input) {
        if (!is_array($input)) return array();
        $cleaned = array();
        foreach ($input as $tab => $roles) {
            $roles = array_map('sanitize_key', (array) $roles);
            $cleaned[sanitize_key($tab)] = array_unique($roles);
        }
        return $cleaned;
    }

    public function handle_export_csv() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'panex_export_csv')) {
            wp_die('دسترسی غیرمجاز.');
        }
        $type = isset($_GET['type']) ? sanitize_key($_GET['type']) : 'users';
        $filename = 'panex-' . $type . '-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        if ($type === 'users') {
            fputcsv($output, array('ID', 'نام کاربری', 'ایمیل', 'نام', 'نام خانوادگی', 'نقش', 'تاریخ ثبت نام', 'آخرین ورود', 'کیف پول', 'وضعیت'));
            $users = get_users(array('number' => -1, 'fields' => array('ID', 'user_login', 'user_email', 'display_name', 'user_registered')));
            foreach ($users as $u) {
                $roles = implode(', ', get_userdata($u->ID)->roles);
                $last_login = get_user_meta($u->ID, 'panex_login_history', true);
                $last_time = !empty($last_login) ? end($last_login)['time'] : '';
                $wallet = get_user_meta($u->ID, 'panex_wallet', true) ?: 0;
                $status = get_user_meta($u->ID, 'panex_verified', true) === '1' ? 'تایید' : 'عدم تایید';
                fputcsv($output, array($u->ID, $u->user_login, $u->user_email, get_user_meta($u->ID, 'first_name', true), get_user_meta($u->ID, 'last_name', true), $roles, $u->user_registered, $last_time, $wallet, $status));
            }
        } elseif ($type === 'tickets') {
            global $wpdb;
            fputcsv($output, array('ID', 'کاربر', 'موضوع', 'متن آخرین پیام', 'بخش', 'اولویت', 'وضعیت', 'تاریخ ایجاد', 'بروزرسانی'));
            $tickets = $wpdb->get_results("SELECT t.*, u.display_name, (SELECT r.message FROM {$wpdb->prefix}panex_ticket_replies r WHERE r.ticket_id = t.id ORDER BY r.created_at DESC LIMIT 1) as last_message FROM {$wpdb->prefix}panex_tickets t LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID ORDER BY t.id DESC");
            foreach ($tickets as $t) {
                fputcsv($output, array($t->id, wp_strip_all_tags($t->display_name), wp_strip_all_tags($t->title), wp_strip_all_tags($t->last_message), $t->department, $t->priority, $t->status, $t->created_at, $t->updated_at));
            }
        } elseif ($type === 'transactions') {
            fputcsv($output, array('ID کاربر', 'نام کاربر', 'تراکنش‌ها'));
            $users = get_users(array('number' => -1));
            foreach ($users as $u) {
                $txs = get_user_meta($u->ID, 'panex_transactions', true) ?: array();
                $wallet = get_user_meta($u->ID, 'panex_wallet', true) ?: 0;
                $count = count($txs);
                $total = array_sum(array_column($txs, 'amount'));
                fputcsv($output, array($u->ID, $u->display_name, $wallet, $count . ' تراکنش', number_format($total) . ' تومان'));
            }
        }
        fclose($output);
        exit;
    }

    public function handle_test_email() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_test_email_action')) {
            wp_die('دسترسی غیرمجاز.');
        }
        $to = sanitize_email($_POST['test_email_to']);
        if (!$to) {
            wp_redirect(admin_url('admin.php?page=panex&tab=email&test_email=fail'));
            exit;
        }
        $subject = 'ایمیل تست - پنل کاربری پنکس';
        $message = "این یک ایمیل تست از سایت شماست.\n\n";
        $message .= "اگر این ایمیل را مشاهده می‌کنید، تنظیمات ایمیل سایت شما به درستی کار می‌کند.\n\n";
        $message .= "— پنکس";
        $sent = wp_mail($to, $subject, $message);
        $redirect = admin_url('admin.php?page=panex&tab=email&test_email=' . ($sent ? 'sent' : 'fail'));
        wp_redirect($redirect);
        exit;
    }

    public function handle_test_sms() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'panex_test_sms_action')) {
            wp_die('دسترسی غیرمجاز.');
        }
        $phone = preg_replace('/[^0-9]/', '', $_POST['test_sms_to']);
        $phone = ltrim($phone, '0');
        $phone = preg_replace('/^98/', '', $phone);
        if (empty($phone)) {
            wp_redirect(admin_url('admin.php?page=panex&tab=sms&test_sms=fail'));
            exit;
        }
        $message = 'این یک پیامک تست از سایت ' . get_bloginfo('name') . ' می‌باشد.';
        if (Panex::get_option('enable_sms', '0') === '1') {
            $sent = Panex_SMS::get_instance()->send($phone, $message);
        } else {
            $sent = false;
        }
        $redirect = admin_url('admin.php?page=panex&tab=sms&test_sms=' . ($sent ? 'sent' : 'fail'));
        wp_redirect($redirect);
        exit;
    }

    public function add_admin_menu() {
        add_menu_page(
            'پَنِکس',
            'پَنِکس',
            'manage_options',
            'panex',
            array($this, 'render_main_page'),
            'dashicons-admin-users',
            30
        );

        add_submenu_page('panex', 'تنظیمات', 'تنظیمات', 'manage_options', 'panex', array($this, 'render_main_page'));
        add_submenu_page('panex', 'منوهای پنل', 'منوهای پنل', 'manage_options', 'panex-menus', array($this, 'render_menus_page'));
        add_submenu_page('panex', 'اطلاعیه‌ها', 'اطلاعیه‌ها', 'manage_options', 'panex-notifications', array($this, 'render_notifications_page'));
        add_submenu_page('panex', 'فیلدهای سفارشی', 'فیلدهای سفارشی', 'manage_options', 'panex-fields', array($this, 'render_fields_page'));
        add_submenu_page('panex', 'تیکت‌ها', 'تیکت‌ها', 'manage_options', 'panex-tickets', array($this, 'render_tickets_page'));
        add_submenu_page('panex', 'نظرات', 'نظرات', 'manage_options', 'panex-reviews', array($this, 'render_reviews_page'));
        add_submenu_page('panex', 'کوپن‌ها', 'کوپن‌ها', 'manage_options', 'panex-coupons', array($this, 'render_coupons_page'));
        add_submenu_page('panex', 'کیف پول', 'کیف پول', 'manage_options', 'panex-wallet', array($this, 'render_wallet_page'));
        add_submenu_page('panex', 'وضعیت', 'وضعیت', 'manage_options', 'panex-status', array($this, 'render_status_page'));
    }

    public function register_settings() {
        global $wpdb;
        $column_exists = get_transient('panex_menu_location_column');
        if ($column_exists === false) {
            $row = $wpdb->get_results("SHOW COLUMNS FROM {$wpdb->prefix}panex_menu_items LIKE 'menu_location'");
            $column_exists = !empty($row);
            set_transient('panex_menu_location_column', $column_exists ? '1' : '0', DAY_IN_SECONDS);
        }
        if (!$column_exists) {
            $wpdb->query("ALTER TABLE {$wpdb->prefix}panex_menu_items ADD COLUMN menu_location varchar(20) DEFAULT 'sidebar' AFTER menu_target");
        }

        register_setting('panex_fields', 'panex_custom_fields');
        register_setting('panex_access', 'panex_tab_role_access', array($this, 'sanitize_role_tab_access'));

        $sections = $this->get_settings_sections();
        foreach ($sections as $option_group => $data) {
            if (!empty($data['subsections'])) {
                foreach ($data['subsections'] as $sub) {
                    add_settings_section($sub['id'], $sub['title'], null, $option_group);
                    foreach ($sub['fields'] as $field_name => $field) {
                        if ($field_name !== 'panex_tab_role_access' && $field['type'] !== 'heading') {
                            register_setting($option_group, $field_name);
                        }
                        add_settings_field($field_name, $field['title'] ?? '', array($this, 'render_field'), $option_group, $sub['id'], array(
                            'name' => $field_name,
                            'type' => $field['type'],
                            'options' => isset($field['options']) ? $field['options'] : array(),
                            'label' => isset($field['label']) ? $field['label'] : '',
                            'default' => isset($field['default']) ? $field['default'] : '',
                            'placeholder' => isset($field['placeholder']) ? $field['placeholder'] : '',
                            'description' => isset($field['description']) ? $field['description'] : '',
                            'class' => isset($field['class']) ? $field['class'] : '',
                            'link' => isset($field['link']) ? $field['link'] : '',
                        ));
                    }
                }
            } else {
                add_settings_section($data['section'], $data['title'], null, $option_group);
                foreach ($data['fields'] as $field_name => $field) {
                    if ($field_name !== 'panex_tab_role_access') {
                        register_setting($option_group, $field_name);
                    }
                    add_settings_field($field_name, $field['title'], array($this, 'render_field'), $option_group, $data['section'], array(
                        'name' => $field_name,
                        'type' => $field['type'],
                        'options' => isset($field['options']) ? $field['options'] : array(),
                        'label' => isset($field['label']) ? $field['label'] : '',
                        'default' => isset($field['default']) ? $field['default'] : '',
                        'placeholder' => isset($field['placeholder']) ? $field['placeholder'] : '',
                        'description' => isset($field['description']) ? $field['description'] : '',
                        'class' => isset($field['class']) ? $field['class'] : '',
                        'link' => isset($field['link']) ? $field['link'] : '',
                    ));
                }
            }
        }
    }

    private function get_settings_sections() {
        return array(
            'panex_general' => array(
                'title' => 'تنظیمات عمومی',
                'section' => 'panex_general_section',
                'fields' => array(
                    'panex_allow_registration' => array('title' => 'ثبت نام کاربران', 'type' => 'checkbox', 'label' => 'فعال کردن ثبت نام در سایت', 'description' => 'کاربران جدید می‌توانند در سایت ثبت نام کنند'),
                    'panex_auto_verify_users' => array('title' => 'تایید خودکار', 'type' => 'checkbox', 'label' => 'کاربران پس از ثبت نام به صورت خودکار تایید شوند', 'description' => 'حساب کاربری بدون نیاز به تایید ادمین فعال شود'),
                    'panex_default_role' => array('title' => 'نقش پیشفرض', 'type' => 'select', 'options' => $this->get_roles(), 'description' => 'نقش کاربری که پس از ثبت نام دریافت می‌کنند'),
                    'panex_hide_admin_bar' => array('title' => 'مخفی کردن نوار ادمین', 'type' => 'checkbox', 'label' => 'نوار ادمین وردپرس برای کاربران معمولی مخفی شود'),
                    'panex_redirect_after_login' => array('title' => 'انتقال پس از ورود', 'type' => 'select', 'options' => array('dashboard' => 'پنل کاربری', 'home' => 'صفحه اصلی', 'custom' => 'لینک دلخواه')),
                    'panex_login_redirect_custom' => array('title' => 'لینک انتقال دلخواه', 'type' => 'text', 'placeholder' => 'https://'),
                    'panex_use_woocommerce_panel' => array('title' => 'پنل ووکامرس', 'type' => 'checkbox', 'label' => 'استفاده از حساب کاربری ووکامرس به جای صفحه مجزا', 'description' => 'اگر ووکامرس فعال باشد پنل در my-account نمایش داده می‌شود'),
                ),
            ),
            'panex_appearance' => array(
                'title' => 'تنظیمات ظاهری',
                'subsections' => array(
                    array(
                        'id' => 'panex_appearance_login_section',
                        'title' => ' صفحه ورود و ثبت‌نام',
                        'fields' => array(
                            'panex_login_theme' => array('title' => 'تم فرم ورود', 'type' => 'select', 'options' => array('light' => 'روشن', 'dark' => 'تیره')),
                            'panex_custom_logo' => array('title' => 'لوگوی اختصاصی', 'type' => 'image', 'description' => 'لوگوی بالای فرم ورود و عضویت'),
                            'panex_login_brand' => array('title' => 'برند/نام سایت', 'type' => 'text', 'default' => 'پَنِکس', 'description' => 'نام برند در بالای فرم ورود'),
                            'panex_login_desc' => array('title' => 'توضیحات فرم ورود', 'type' => 'text', 'default' => 'پنل کاربری حرفه‌ای | تیم ریزمون', 'description' => 'متن زیر نام برند در فرم ورود'),
                            'panex_custom_bg' => array('title' => 'تصویر پس زمینه', 'type' => 'image', 'description' => 'تصویر پس‌زمینه فرم ورود'),
                            'panex_login_bg_color' => array('title' => 'رنگ پس‌زمینه صفحه', 'type' => 'color', 'default' => '#f1f5f9', 'description' => 'رنگ پس‌زمینه صفحه ورود و عضویت'),
                            'panex_login_bg_gradient' => array('title' => 'گرادینت پس‌زمینه صفحه', 'type' => 'textarea', 'placeholder' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)', 'link' => 'https://rizemon.ir/tools/gradient-generator', 'description' => 'کد CSS گرادینت — اگر پر شود جای رنگ پس‌زمینه را می‌گیرد.'),
                            'panex_login_container_bg' => array('title' => 'رنگ پس‌زمینه کادر', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ پس‌زمینه کادر فرم'),
                            'panex_login_container_radius' => array('title' => 'گردی گوشه کادر', 'type' => 'number', 'default' => 24, 'description' => 'مقدار border-radius کادر (پیکسل)'),
                            'panex_login_btn_color' => array('title' => 'رنگ دکمه‌ها', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ پس‌زمینه دکمه‌های اصلی'),
                            'panex_login_btn_text_color' => array('title' => 'رنگ متن دکمه‌ها', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ متن دکمه‌ها'),
                            'panex_login_btn_radius' => array('title' => 'گردی گوشه دکمه‌ها', 'type' => 'number', 'default' => 9999, 'description' => 'مقدار border-radius دکمه‌ها (پیکسل)'),
                            'panex_login_field_bg' => array('title' => 'رنگ پس‌زمینه فیلدها', 'type' => 'color', 'default' => '#F1F5F9', 'description' => 'رنگ پس‌زمینه فیلدهای ورودی'),
                            'panex_login_field_text_color' => array('title' => 'رنگ متن فیلدها', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ متن داخل فیلدها'),
                            'panex_login_field_border_color' => array('title' => 'رنگ حاشیه فیلدها', 'type' => 'color', 'default' => '#E5E5E5', 'description' => 'رنگ border فیلدها'),
                            'panex_login_field_radius' => array('title' => 'گردی گوشه فیلدها', 'type' => 'number', 'default' => 12, 'description' => 'مقدار border-radius فیلدها (پیکسل)'),
                            'panex_login_field_focus_color' => array('title' => 'رنگ فوکس فیلدها', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ حاشیه فیلدها هنگام فوکس'),
                            'panex_login_loggedin_title_color' => array('title' => 'رنگ عنوان ورود شده', 'type' => 'color', 'default' => '#1e293b', 'description' => 'رنگ عنوان "شما وارد شده‌اید"'),
                            'panex_login_loggedin_desc_color' => array('title' => 'رنگ توضیحات ورود شده', 'type' => 'color', 'default' => '#64748b', 'description' => 'رنگ متن توضیحات پایین عنوان'),
                            'panex_login_loggedin_icon_color' => array('title' => 'رنگ آیکون ورود شده', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ آیکون تیک در صفحه ورود شده'),
                            'panex_login_backlink_bg' => array('title' => 'رنگ پس‌زمینه لینک بازگشت', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ پس‌زمینه دکمه بازگشت به سایت'),
                            'panex_login_backlink_text_color' => array('title' => 'رنگ متن لینک بازگشت', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ متن و آیکون دکمه بازگشت به سایت'),
                            'panex_primary_color' => array('title' => 'رنگ اصلی', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ اصلی دکمه‌ها، لینک‌ها و المان‌های برجسته'),
                            'panex_secondary_color' => array('title' => 'رنگ ثانویه', 'type' => 'color', 'default' => '#a29bfe', 'description' => 'رنگ ثانویه برای المان‌های مکمل'),
                        ),
                    ),
                    array(
                        'id' => 'panex_appearance_login_dark_section',
                        'title' => ' تنظیمات حالت تاریک (دارک مود)',
                        'fields' => array(
                            'panex_login_dark_bg_color' => array('title' => 'رنگ پس‌زمینه صفحه', 'type' => 'color', 'default' => '#0c1620', 'description' => 'فقط در حالت تاریک اعمال می‌شود'),
                            'panex_login_dark_bg_gradient' => array('title' => 'گرادینت پس‌زمینه', 'type' => 'textarea', 'placeholder' => 'linear-gradient(135deg, #1e293b 0%, #0f172a 100%)', 'description' => 'جایگزین رنگ پس‌زمینه در حالت تاریک'),
                            'panex_login_dark_container_bg' => array('title' => 'رنگ پس‌زمینه کادر', 'type' => 'color', 'default' => '#1e293b', 'description' => 'رنگ پس‌زمینه کادر فرم در حالت تاریک'),
                            'panex_login_dark_btn_color' => array('title' => 'رنگ دکمه‌ها', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ دکمه‌ها در حالت تاریک'),
                            'panex_login_dark_btn_text_color' => array('title' => 'رنگ متن دکمه‌ها', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ متن دکمه‌ها در حالت تاریک'),
                            'panex_login_dark_field_bg' => array('title' => 'رنگ پس‌زمینه فیلدها', 'type' => 'color', 'default' => '#26344c', 'description' => 'رنگ پس‌زمینه فیلدها در حالت تاریک'),
                            'panex_login_dark_field_text_color' => array('title' => 'رنگ متن فیلدها', 'type' => 'color', 'default' => '#f1f5f9', 'description' => 'رنگ متن فیلدها در حالت تاریک'),
                            'panex_login_dark_field_border_color' => array('title' => 'رنگ حاشیه فیلدها', 'type' => 'color', 'default' => '#46546a', 'description' => 'رنگ border فیلدها در حالت تاریک'),
                            'panex_login_dark_field_focus_color' => array('title' => 'رنگ فوکس فیلدها', 'type' => 'color', 'default' => '#818cf8', 'description' => 'رنگ حاشیه فیلدها هنگام فوکس در حالت تاریک'),
                            'panex_login_dark_loggedin_title_color' => array('title' => 'رنگ عنوان ورود شده', 'type' => 'color', 'default' => '#f1f5f9', 'description' => 'رنگ عنوان "شما وارد شده‌اید" در حالت تاریک'),
                            'panex_login_dark_loggedin_desc_color' => array('title' => 'رنگ توضیحات ورود شده', 'type' => 'color', 'default' => '#94a3b8', 'description' => 'رنگ متن توضیحات در حالت تاریک'),
                            'panex_login_dark_loggedin_icon_color' => array('title' => 'رنگ آیکون ورود شده', 'type' => 'color', 'default' => '#818cf8', 'description' => 'رنگ آیکون تیک در حالت تاریک'),
                            'panex_login_dark_backlink_bg' => array('title' => 'رنگ پس‌زمینه لینک بازگشت', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ دکمه بازگشت به سایت در حالت تاریک'),
                            'panex_login_dark_backlink_text_color' => array('title' => 'رنگ متن لینک بازگشت', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ متن و آیکون بازگشت در حالت تاریک'),
                        ),
                    ),
                    array(
                        'id' => 'panex_appearance_panel_section',
                        'title' => ' پنل کاربری (داشبورد)',
                        'fields' => array(
                            '_panel_heading_general' => array('type' => 'heading', 'heading' => 'تنظیمات عمومی'),
                            'panex_panel_theme' => array('title' => 'تم پنل کاربری', 'type' => 'select', 'options' => array('theme1' => 'کلاسیک', 'theme2' => 'مدرن', 'theme3' => 'مینیمال')),
                            'panex_panel_logo' => array('title' => 'لوگوی پنل کاربری', 'type' => 'image', 'description' => 'لوگوی هدر پنل کاربری (جایگزین نوشته PNX)'),
                            'panex_panel_logo_text' => array('title' => 'متن لوگوی پنل', 'type' => 'text', 'default' => 'PNX', 'description' => 'در صورت نداشتن لوگو، این متن نمایش داده می‌شود'),
                            'panex_panel_title' => array('title' => 'عنوان پنل', 'type' => 'text', 'default' => 'پنل کاربری پَنِکس', 'description' => 'متن عنوان در هدر پنل کاربری'),
                            'panex_panel_subtitle' => array('title' => 'زیرنویس پنل', 'type' => 'text', 'default' => 'طراحی شده توسط تیم ریزمون', 'description' => 'متن زیرعنوان در هدر پنل کاربری'),
                            'panex_dark_mode' => array('title' => 'حالت تاریک', 'type' => 'select', 'options' => array('light' => 'روشن (پیش‌فرض)', 'dark' => 'تاریک', 'auto' => 'همراه با سیستم'), 'description' => 'انتخاب حالت نمایش پیش‌فرض پنل کاربری'),
                            'panex_disable_fonts' => array('title' => 'غیرفعالسازی فونت', 'type' => 'checkbox', 'label' => 'فونت پیشفرض پنکس (وزیرمتن) بارگذاری نشود'),
                            '_panel_heading_colors' => array('type' => 'heading', 'heading' => 'المان‌های کلی (متن، حاشیه، پس‌زمینه)'),
                            'panex_panel_bg' => array('title' => 'رنگ پس‌زمینه صفحه (لایت)', 'type' => 'color', 'default' => '#f1f5f9', 'description' => 'رنگ پس‌زمینه کل پنل کاربری'),
                            'panex_panel_dark_bg' => array('title' => 'رنگ پس‌زمینه صفحه (دارک)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ پس‌زمینه پنل در حالت تاریک'),
                            'panex_panel_card_bg' => array('title' => 'رنگ پس‌زمینه کارت‌ها (لایت)', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ پس‌زمینه کارت‌ها، باکس‌ها و منوها'),
                            'panex_panel_dark_card_bg' => array('title' => 'رنگ پس‌زمینه کارت‌ها (دارک)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ پس‌زمینه کارت‌ها در حالت تاریک'),
                            'panex_panel_text_color' => array('title' => 'رنگ متن‌ها (لایت)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ متن اصلی در پنل کاربری'),
                            'panex_panel_dark_text_color' => array('title' => 'رنگ متن‌ها (دارک)', 'type' => 'color', 'default' => '#f1f5f9', 'description' => 'رنگ متن اصلی در حالت تاریک'),
                            'panex_panel_text_muted' => array('title' => 'رنگ متن‌های کم‌رنگ (لایت)', 'type' => 'color', 'default' => '#9ca3af', 'description' => 'رنگ توضیحات و متن‌های فرعی'),
                            'panex_panel_dark_text_muted' => array('title' => 'رنگ متن‌های کم‌رنگ (دارک)', 'type' => 'color', 'default' => '#6b7280', 'description' => 'رنگ توضیحات و متن‌های فرعی در حالت تاریک'),
                            'panex_panel_border_color' => array('title' => 'رنگ حاشیه کارت‌ها (لایت)', 'type' => 'color', 'default' => '#e5e5e5', 'description' => 'رنگ border کارت‌ها و المان‌ها'),
                            'panex_panel_dark_border_color' => array('title' => 'رنگ حاشیه کارت‌ها (دارک)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ border کارت‌ها در حالت تاریک'),
                            '_panel_heading_header' => array('type' => 'heading', 'heading' => 'بخش هدر (پروفایل سایدبار)'),
                            'panex_panel_header_bg' => array('title' => 'رنگ پس‌زمینه هدر (لایت)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ پس‌زمینه کارت پروفایل در سایدبار'),
                            'panex_panel_dark_header_bg' => array('title' => 'رنگ پس‌زمینه هدر (دارک)', 'type' => 'color', 'default' => '#222222', 'description' => 'رنگ پس‌زمینه کارت پروفایل در حالت تاریک'),
                            '_panel_heading_dashboard' => array('type' => 'heading', 'heading' => 'بخش پیشخوان (هیرو و کارت‌های آمار)'),
                            'panex_panel_hero_bg' => array('title' => 'رنگ پیشخوان (لایت)', 'type' => 'color', 'default' => '#0f172a', 'description' => 'رنگ پس‌زمینه بخش بالایی پیشخوان (هیرو)'),
                            'panex_panel_dark_hero_bg' => array('title' => 'رنگ پیشخوان (دارک)', 'type' => 'color', 'default' => '#0a0a1a', 'description' => 'رنگ پس‌زمینه هیرو در حالت تاریک'),
                            '_panel_heading_buttons' => array('type' => 'heading', 'heading' => 'رنگ دکمه‌ها'),
                            'panex_panel_btn_primary' => array('title' => 'رنگ دکمه اصلی (لایت)', 'type' => 'color', 'default' => '#4f46e5', 'description' => 'رنگ دکمه‌های اصلی مانند "پرداخت و افزایش اعتبار"'),
                            'panex_panel_dark_btn_primary' => array('title' => 'رنگ دکمه اصلی (دارک)', 'type' => 'color', 'default' => '#635df0', 'description' => 'رنگ دکمه اصلی در حالت تاریک'),
                            'panex_panel_btn_outline' => array('title' => 'رنگ دکمه خطی (لایت)', 'type' => 'color', 'default' => '#4f46e5', 'description' => 'رنگ دکمه‌های خطی مانند "جزئیات"'),
                            'panex_panel_dark_btn_outline' => array('title' => 'رنگ دکمه خطی (دارک)', 'type' => 'color', 'default' => '#635df0', 'description' => 'رنگ دکمه خطی در حالت تاریک'),
                        ),
                    ),
                ),
            ),
            'panex_sms' => array(
                'title' => 'تنظیمات پیامکی',
                'subsections' => array(
                    array(
                        'id' => 'panex_sms_gateway',
                        'title' => ' اتصال سامانه پیامکی',
                        'fields' => array(
                            'panex_enable_sms' => array('title' => 'فعالسازی پیامک', 'type' => 'checkbox', 'label' => 'فعالسازی سامانه پیامکی برای ارسال کد تایید', 'description' => 'در غیر این صورت کد 1234 برای تست استفاده می‌شود'),
                            'panex_enable_otp' => array('title' => 'ورود با کد تایید', 'type' => 'checkbox', 'label' => 'فعالسازی ورود با کد تایید پیامکی (OTP)', 'description' => 'در حالت تست کد 1234 معتبر است'),
                            'panex_sms_provider' => array('title' => 'سامانه پیامکی', 'type' => 'select', 'options' => array('mellipayamak' => 'ملی پیامک', 'kavehnegar' => 'کاوه نگار', 'sabanovin' => 'صبا نوین', 'smsir' => 'sms.ir', 'ippanel' => 'آی پی پنل', 'farazsms' => 'فراز اس ام اس')),
                            'panex_sms_username' => array('title' => 'نام کاربری', 'type' => 'text', 'placeholder' => 'نام کاربری سامانه پیامکی'),
                            'panex_sms_password' => array('title' => 'API یا رمز عبور', 'type' => 'text', 'placeholder' => 'رمز عبور یا API Key'),
                            'panex_sms_sender' => array('title' => 'شماره فرستنده', 'type' => 'text', 'placeholder' => '50002710030075', 'description' => 'شماره خط سامانه پیامکی (معمولا نیازی نیست)'),
                            'panex_admin_phone' => array('title' => 'شماره موبایل ادمین', 'type' => 'text', 'placeholder' => '9123456789', 'description' => 'شماره‌ای که اعلان‌های سفارش جدید به آن ارسال می‌شود'),
                        ),
                    ),
                    array(
                        'id' => 'panex_sms_patterns',
                        'title' => ' کد پترن‌ها',
                        'fields' => array(
                            'panex_sms_pattern_otp' => array('title' => 'کد تایید (OTP)', 'type' => 'text', 'placeholder' => '321725', 'description' => 'متغیر دریافتی: <code>{code}</code> — کد تایید ورود'),
                            'panex_sms_pattern_password_reset' => array('title' => 'بازیابی رمز عبور', 'type' => 'text', 'placeholder' => '549210', 'description' => 'متغیر دریافتی: <code>{code}</code> — کد تایید بازیابی رمز'),
                            'panex_sms_pattern_new_order_admin' => array('title' => 'سفارش جدید (ادمین)', 'type' => 'text', 'placeholder' => '671432', 'description' => 'متغیرهای دریافتی: <code>{order_id}</code> <code>{customer}</code> <code>{total}</code> <code>{phone}</code>'),
                            'panex_sms_pattern_new_order_customer' => array('title' => 'سفارش جدید (مشتری)', 'type' => 'text', 'placeholder' => '783509', 'description' => 'متغیرهای دریافتی: <code>{order_id}</code> <code>{total}</code> <code>{status}</code>'),
                        ),
                    ),
                ),
            ),
            'panex_security' => array(
                'title' => 'تنظیمات امنیتی',
                'section' => 'panex_security_section',
                'fields' => array(
                    'panex_enable_captcha' => array('title' => 'کپچا', 'type' => 'checkbox', 'label' => 'فعالسازی کپچا در فرم ورود و ثبت نام', 'description' => 'امنیت فرم‌ها در برابر ربات‌ها'),
                    'panex_captcha_type' => array('title' => 'نوع کپچا', 'type' => 'select', 'options' => array('math' => 'معادله ریاضی', 'text' => 'متن تصادفی')),
                    'panex_max_login_attempts' => array('title' => 'حداکثر تلاش ورود', 'type' => 'number', 'default' => 5, 'description' => 'تعداد تلاش مجاز قبل از قفل موقت'),
                ),
            ),
            'panex_email' => array(
                'title' => 'تنظیمات ایمیل',
                'section' => 'panex_email_section',
                'fields' => array(
                    'panex_email_welcome' => array('title' => 'ایمیل خوش آمدگویی', 'type' => 'checkbox', 'label' => 'ارسال ایمیل خوش آمدگویی پس از ثبت نام'),
                    'panex_email_otp' => array('title' => 'ایمیل کد تایید', 'type' => 'checkbox', 'label' => 'ارسال کد تایید از طریق ایمیل (در صورت عدم فعال بودن پیامک)'),
                    'panex_email_from' => array('title' => 'فرستنده ایمیل', 'type' => 'text', 'placeholder' => get_option('admin_email'), 'description' => 'آدرس ایمیلی که به عنوان فرستنده نمایش داده می‌شود'),
                    'panex_email_footer' => array('title' => 'فوتر ایمیل', 'type' => 'textarea', 'placeholder' => 'متن پایانی ایمیل‌ها', 'description' => 'متنی که در انتهای تمام ایمیل‌ها قرار می‌گیرد'),
                ),
            ),
        'panex_coupon' => array(
            'title' => 'تنظیمات کوپن تخفیف',
            'section' => 'panex_coupon_section',
            'fields' => array(
                'panex_coupon_enable' => array('title' => 'فعالسازی', 'type' => 'checkbox', 'label' => 'فعالسازی سیستم کوپن تخفیف', 'description' => 'با فعالسازی، کاربران واجد شرایط کد تخفیف دریافت می‌کنند'),

                'panex_coupon_type' => array('title' => 'نوع کوپن', 'type' => 'select', 'options' => array('general' => 'عمومی — یک کد مشترک برای همه', 'individual' => 'اختصاصی — هر کاربر کد مجزا'), 'description' => 'عمومی: یک کد تخفیف ثابت که همه استفاده می‌کنند. اختصاصی: برای هر کاربر کد منحصربه‌فرد ساخته می‌شود.'),

                /* --- general mode --- */
                'panex_coupon_general_code' => array('title' => 'کد عمومی', 'type' => 'text', 'placeholder' => 'مثلاً PANEX10', 'description' => 'کد تخفیفی که همه کاربران می‌توانند استفاده کنند (حروف بزرگ مجاز)', 'class' => 'coupon-type-general'),
                'panex_coupon_suffix_enable' => array('title' => 'پسوند اختصاصی', 'type' => 'checkbox', 'label' => 'به انتهای کد عمومی، شناسه کاربر اضافه شود (مثلاً PANEX10-123)', 'description' => 'هر کاربر یک کد شخصی‌سازی‌شده با شناسه خود می‌گیرد', 'class' => 'coupon-type-general'),

                /* --- individual mode --- */
                'panex_coupon_prefix' => array('title' => 'پیشوند کد', 'type' => 'text', 'default' => 'pnx', 'placeholder' => 'pnx', 'description' => 'حروف ابتدای کد. نتیجه: [پیشوند]-[8حرف تصادفی] مانند pnx-1a2b3c4d', 'class' => 'coupon-type-individual'),

                /* --- eligibility (individual mode only) --- */
                'panex_coupon_eligibility_mode' => array('title' => 'شرط تخصیص', 'type' => 'select', 'options' => array('role' => 'بر اساس نقش کاربری', 'individual' => 'انتخاب کاربر مشخص'), 'description' => 'تعیین کنید کدام کاربران شامل کوپن می‌شوند', 'class' => 'coupon-type-individual'),
                'panex_coupon_roles' => array('title' => 'نقش‌های کاربری', 'type' => 'text', 'placeholder' => 'مثال: subscriber, customer', 'description' => 'فقط این نقش‌ها کوپن می‌گیرند (جدا با کاما، خالی = همه)', 'class' => 'coupon-type-individual eligibility-mode-role'),
                'panex_coupon_individual_users' => array('title' => 'کاربران مشخص', 'type' => 'user_select', 'description' => 'فقط این کاربران کوپن می‌گیرند', 'class' => 'coupon-type-individual eligibility-mode-individual'),

                /* --- discount config --- */
                'panex_coupon_discount_type' => array('title' => 'نوع تخفیف', 'type' => 'select', 'options' => array('percent' => 'درصدی', 'fixed_cart' => 'مبلغ ثابت'), 'description' => 'نوع تخفیف: درصدی یا مبلغ ثابت روی کل سبد خرید'),
                'panex_coupon_discount_value' => array('title' => 'مقدار تخفیف', 'type' => 'number', 'default' => 10, 'description' => 'مقدار — مثلاً ۱۰ به‌معنای ۱۰٪ یا ۵۰۰۰۰ به‌معنای ۵۰ هزار تومان'),
                'panex_coupon_min_amount' => array('title' => 'حداقل خرید', 'type' => 'number', 'default' => 0, 'description' => 'حداقل مبلغ سبد خرید برای استفاده از کوپن (۰ = بدون محدودیت)'),
                'panex_coupon_expiry_days' => array('title' => 'اعتبار (روز)', 'type' => 'number', 'default' => 365, 'description' => 'چند روز پس از ایجاد منقضی شود'),
                'panex_coupon_usage_limit' => array('title' => 'محدودیت استفاده', 'type' => 'number', 'default' => 1, 'description' => 'هر کاربر چند بار می‌تواند استفاده کند'),

                /* --- actions --- */
                'panex_coupon_regenerate' => array('title' => 'ثبت و ایجاد', 'type' => 'regenerate', 'description' => 'کوپن ووکامرس را بر اساس تنظیمات بالا ایجاد یا بروزرسانی می‌کند'),
            ),
        ),
        'panex_wallet' => array(
            'title' => 'تنظیمات کیف پول',
            'section' => 'panex_wallet_section',
            'fields' => array(
                'panex_wallet_enable' => array('title' => 'کیف پول', 'type' => 'checkbox', 'label' => 'فعالسازی کیف پول کاربران', 'description' => 'کیف پول به عنوان روش پرداخت در صفحه تسویه حساب و همچنین داشبورد کاربر نمایش داده می‌شود'),
                'panex_wallet_gateway' => array('title' => 'درگاه پرداخت مستقیم', 'type' => 'select', 'options' => array('' => 'فقط ووکامرس', 'zarinpal' => 'زرین‌پال', 'mellat' => 'ملت', 'both' => 'زرین‌پال و ملت'), 'description' => 'درگاه‌های پرداخت برای شارژ کیف پول بدون نیاز به ووکامرس'),
                'panex_zarinpal_merchant' => array('title' => 'کد درگاه زرین‌پال', 'type' => 'text', 'placeholder' => 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'),
                'panex_zarinpal_sandbox' => array('title' => 'حالت آزمایشی زرین‌پال', 'type' => 'checkbox', 'label' => 'فعالسازی حالت Sandbox (آزمایشی)'),
                'panex_mellat_terminal' => array('title' => 'کد ترمینال ملت', 'type' => 'text', 'placeholder' => 'کد ترمینال'),
                'panex_mellat_username' => array('title' => 'نام کاربری ملت', 'type' => 'text', 'placeholder' => 'نام کاربری درگاه'),
                'panex_mellat_password' => array('title' => 'رمز عبور ملت', 'type' => 'text', 'placeholder' => 'رمز عبور درگاه'),
            ),
        ),
        'panex_club' => array(
            'title' => 'تنظیمات کلاب',
            'section' => 'panex_club_section',
            'fields' => array(
                'panex_club_enable' => array('title' => 'فعالسازی', 'type' => 'checkbox', 'label' => 'فعالسازی سیستم کلاب (سکه، امتیاز، ستاره)', 'description' => 'کاربران با انجام خرید، شارژ کیف پول و ثبت نظر سکه دریافت می‌کنند و بر اساس کل سکه‌های کسب‌شده (امتیاز مادام‌العمر) سطح‌بندی می‌شوند'),

                'panex_club_coin_name' => array('title' => 'نام سکه', 'type' => 'text', 'default' => 'سکه', 'description' => 'نام واحد سکه که در پنل کاربر نمایش داده می‌شود'),
                'panex_club_point_name' => array('title' => 'نام امتیاز', 'type' => 'text', 'default' => 'امتیاز', 'description' => 'نام واحد امتیاز (XP مادام‌العمر) در پنل کاربر'),

                'panex_club_wallet_enable' => array('title' => 'فعالسازی سکه شارژ', 'type' => 'checkbox', 'label' => 'به ازای شارژ کیف پول به کاربر سکه بدهید'),
                'panex_club_wallet_rate' => array('title' => 'نرخ سکه شارژ', 'type' => 'number', 'default' => 10000, 'description' => 'به ازای هر چند تومان شارژ کیف پول ۱ سکه (مثال: ۱۰۰۰۰ یعنی هر ۱۰ هزار تومان ۱ سکه)'),
                'panex_club_purchase_enable' => array('title' => 'فعالسازی سکه خرید', 'type' => 'checkbox', 'label' => 'به ازای خرید از فروشگاه به کاربر سکه بدهید'),
                'panex_club_purchase_rate' => array('title' => 'نرخ سکه خرید', 'type' => 'number', 'default' => 10000, 'description' => 'به ازای هر چند تومان خرید ۱ سکه (مثال: ۱۰۰۰۰ یعنی هر ۱۰ هزار تومان ۱ سکه)'),
                'panex_club_review_enable' => array('title' => 'فعالسازی سکه ثبت نظر', 'type' => 'checkbox', 'label' => 'به کاربران برای ثبت نظر روی محصول خریداری‌شده سکه بدهید'),
                'panex_club_review_coins' => array('title' => 'سکه ثبت نظر', 'type' => 'number', 'default' => 10, 'description' => 'تعداد سکه ثابت برای ثبت نظر روی محصول خریداری‌شده'),

                'panex_club_tiers' => array('title' => 'سطوح ستاره (پاداش)', 'type' => 'tiers', 'description' => 'هر سطح = چند ستاره. بر اساس امتیاز مادام‌العمر (مجموع کل سکه‌های کسب‌شده) سطح‌بندی می‌شود'),
            ),
        ),
        'panex_access' => array(
            'title' => 'دسترسی پنل',
            'section' => 'panex_access_section',
            'fields' => array(
                'panex_tab_role_access' => array('title' => 'دسترسی تب‌های پنل', 'type' => 'role_tab_access', 'description' => 'مشخص کنید هر تب پنل کاربری برای کدام نقش‌ها نمایش داده شود. اگر هیچ نقشی انتخاب نشود، برای همه قابل مشاهده است.'),
            ),
        ),
        'panex_advanced' => array(
            'title' => 'تنظیمات پیشرفته',
            'section' => 'panex_advanced_section',
                'fields' => array(
                    'panex_custom_css' => array('title' => 'CSS دلخواه', 'type' => 'textarea', 'placeholder' => '/* CSS خود را اینجا بنویسید */', 'description' => 'استایل‌های سفارشی برای فرم ورود و پنل کاربری'),
                    'panex_custom_js' => array('title' => 'JavaScript دلخواه', 'type' => 'textarea', 'placeholder' => '// JavaScript خود را اینجا بنویسید', 'description' => 'اسکریپت‌های سفارشی برای فرم ورود و پنل کاربری'),
                    'panex_export_data' => array('title' => 'خروجی تنظیمات', 'type' => 'export', 'description' => 'خروجی JSON از تمام تنظیمات'),
                    'panex_import_data' => array('title' => 'ورودی تنظیمات', 'type' => 'import', 'description' => 'بارگذاری فایل JSON تنظیمات'),
                    'panex_export_csv' => array('title' => 'خروجی CSV', 'type' => 'export_csv', 'description' => 'خروجی CSV از کاربران، تیکت‌ها و تراکنش‌ها'),
                ),
            ),
        'panex_tracking' => array(
            'title' => 'صفحه پیگیری سفارش',
            'subsections' => array(
                array(
                    'id' => 'panex_tracking_colors',
                    'title' => '🎨 رنگ‌ها',
                    'fields' => array(
                        'panex_tracking_primary_color' => array('title' => 'رنگ اصلی', 'type' => 'color', 'default' => '#4F46E5', 'description' => 'رنگ دکمه اصلی و المان‌های برجسته'),
                        'panex_tracking_primary_hover' => array('title' => 'رنگ هاور دکمه', 'type' => 'color', 'default' => '#4338CA', 'description' => 'رنگ دکمه هنگام هاور'),
                        'panex_tracking_primary_text' => array('title' => 'رنگ متن دکمه', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ متن داخل دکمه‌ها'),
                        'panex_tracking_header_bg' => array('title' => 'رنگ پس‌زمینه هدر', 'type' => 'color', 'default' => '#ffffff', 'description' => 'رنگ پس‌زمینه هدر بالای صفحه'),
                        'panex_tracking_header_text' => array('title' => 'رنگ متن هدر', 'type' => 'color', 'default' => '#1e293b', 'description' => 'رنگ متن هدر'),
                        'panex_tracking_accent_color' => array('title' => 'رنگ تاکید', 'type' => 'color', 'default' => '#f59e0b', 'description' => 'رنگ مرحله جاری در نوار پیشرفت'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_header',
                    'title' => '📋 هدر صفحه',
                    'fields' => array(
                        'panex_tracking_logo_image' => array('title' => 'تصویر لوگو', 'type' => 'image', 'description' => 'تصویر لوگو (با اولویت نسبت به متن پایین)'),
                        'panex_tracking_logo_text' => array('title' => 'متن لوگو/برند', 'type' => 'text', 'default' => 'سامانه پیگیری هوشمند', 'description' => 'متنی که کنار آیکون هدر نمایش داده می‌شود (در صورت نداشتن تصویر)'),
                        'panex_tracking_header_subtitle' => array('title' => 'زیرنویس هدر', 'type' => 'text', 'default' => 'ORDER REPORT DESK v2.5', 'description' => 'متن زیر برند در هدر'),
                        'panex_tracking_show_date' => array('title' => 'نمایش تاریخ', 'type' => 'checkbox', 'label' => 'نمایش تاریخ امروز در هدر', 'default' => '1'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_visibility',
                    'title' => '👁️ نمایش بخش‌ها',
                    'fields' => array(
                        'panex_tracking_show_form' => array('title' => 'فرم جستجو', 'type' => 'checkbox', 'label' => 'نمایش فرم جستجوی سفارش', 'default' => '1'),
                        'panex_tracking_show_support' => array('title' => 'باکس پشتیبانی', 'type' => 'checkbox', 'label' => 'نمایش باکس پشتیبانی', 'default' => '1'),
                        'panex_tracking_show_faq' => array('title' => 'بخش سوالات', 'type' => 'checkbox', 'label' => 'نمایش بخش سوالات رایج', 'default' => '1'),
                        'panex_tracking_show_cancel' => array('title' => 'بخش لغو سفارش', 'type' => 'checkbox', 'label' => 'نمایش باکس لغو سفارش در جزئیات', 'default' => '1'),
                        'panex_tracking_show_badges' => array('title' => 'بخش نمادها', 'type' => 'checkbox', 'label' => 'نمایش بخش نمادهای اطمینان', 'default' => '1'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_form_text',
                    'title' => '✏️ متن‌های فرم جستجو',
                    'fields' => array(
                        'panex_tracking_form_title' => array('title' => 'عنوان فرم', 'type' => 'text', 'default' => 'پیگیری سفارش', 'description' => 'عنوان باکس فرم جستجو'),
                        'panex_tracking_form_desc' => array('title' => 'توضیحات فرم', 'type' => 'text', 'default' => 'وضعیت سفارش خود را با شماره سفارش یا شماره موبایل پیگیری کنید', 'description' => 'متن زیر عنوان فرم'),
                        'panex_tracking_form_placeholder' => array('title' => 'پلیس هولدر', 'type' => 'text', 'default' => 'مثلاً: ۲۹', 'description' => 'متن داخل فیلد شماره سفارش'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_support',
                    'title' => '💬 باکس پشتیبانی',
                    'fields' => array(
                        'panex_tracking_support_title' => array('title' => 'عنوان باکس', 'type' => 'text', 'default' => 'پشتیبانی سفارشات', 'description' => 'عنوان باکس پشتیبانی'),
                        'panex_tracking_support_desc' => array('title' => 'متن توضیحات', 'type' => 'textarea', 'default' => 'در صورت نیاز به بررسی دستی فاکتورها، تعویض آدرس یا لغو سفارشات، همکاران کارشناس ما در هر ساعت آماده پاسخگویی به شما هستند.', 'description' => 'متن توضیحات باکس پشتیبانی'),
                        'panex_tracking_support_phone' => array('title' => 'شماره تلفن', 'type' => 'text', 'default' => '۰۲۱-۹۱۰۰XXXX', 'description' => 'شماره تلفن پشتیبانی'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_faq',
                    'title' => '❓ سوالات رایج',
                    'fields' => array(
                        'panex_tracking_faq_title' => array('title' => 'عنوان بخش', 'type' => 'text', 'default' => 'پاسخ به سوالات رایج مشتریان', 'description' => 'عنوان بخش سوالات'),
                        'panex_tracking_faq_subtitle' => array('title' => 'زیرنویس بخش', 'type' => 'text', 'default' => 'چه اطلاعاتی برای رهگیری دقیق بسته‌ها نیاز است؟', 'description' => 'متن زیر عنوان'),
                        'panex_tracking_faq_1_q' => array('title' => 'سوال ۱', 'type' => 'text', 'default' => 'کد رهگیری پستی را از کجا تفتیش کنم؟', 'description' => 'متن سوال اول'),
                        'panex_tracking_faq_1_a' => array('title' => 'پاسخ ۱', 'type' => 'textarea', 'default' => 'پس از تبدیل وضعیت سفارش به "تحویل پست شد"، یک کد رهگیری ۲۴ رقمی برای شما بر روی همین صفحه نمایش داده شده و همزمان از طریق پیامک ارسال می‌گردد.', 'description' => 'پاسخ سوال اول'),
                        'panex_tracking_faq_2_q' => array('title' => 'سوال ۲', 'type' => 'text', 'default' => 'پردازش سفارشات چقدر زمان می‌برد؟', 'description' => 'متن سوال دوم'),
                        'panex_tracking_faq_2_a' => array('title' => 'پاسخ ۲', 'type' => 'textarea', 'default' => 'سفارشاتِ ثبت‌شده عموماً طی ۲۴ ساعت کاری پردازش، بسته‌بندی و تحویل شرکت فرستنده (پست پیشتاز یا پیک ویژه سازمان) خواهند شد.', 'description' => 'پاسخ سوال دوم'),
                        'panex_tracking_faq_3_q' => array('title' => 'سوال ۳', 'type' => 'text', 'default' => 'آیا امکان تغییر آدرس بعد از ثبت وجود دارد؟', 'description' => 'متن سوال سوم'),
                        'panex_tracking_faq_3_a' => array('title' => 'پاسخ ۳', 'type' => 'textarea', 'default' => 'بله، تا زمانی که سفارش شما در وضعیت "دریافت شد" یا "بسته‌بندی" قرار دارد، می‌توانید از طریق دکمه "پشتیبانی سفارش" در همین صفحه درخواست تغییر آدرس خود را ثبت نمایید تا بلافاصله اعمال شود.', 'description' => 'پاسخ سوال سوم'),
                        'panex_tracking_faq_4_q' => array('title' => 'سوال ۴', 'type' => 'text', 'default' => 'در صورت عدم حضور هنگام تحویل چه رخ می‌دهد؟', 'description' => 'متن سوال چهارم'),
                        'panex_tracking_faq_4_a' => array('title' => 'پاسخ ۴', 'type' => 'textarea', 'default' => 'مامورین پست تا دو مرتبه دیگر جهت توزیع مرسوله به آدرس شما مراجعه خواهند کرد. در غیر این‌صورت بسته به باجه معطله اداره پست منطقه منتقل می‌گردد.', 'description' => 'پاسخ سوال چهارم'),
                    ),
                ),
                array(
                    'id' => 'panex_tracking_empty_state',
                    'title' => '📭 حالت خالی (بدون جستجو)',
                    'fields' => array(
                        'panex_tracking_empty_title' => array('title' => 'عنوان حالت خالی', 'type' => 'text', 'default' => 'آماده رهگیری سفارش شماست', 'description' => 'متن عنوان وقتی سفارشی جستجو نشده'),
                        'panex_tracking_empty_desc' => array('title' => 'توضیحات حالت خالی', 'type' => 'text', 'default' => 'یک شماره سفارش یا شماره موبایل معتبر در بخش سمت راست وارد کنید تا جزئیات پستی و مالی فاکتور نمایان گردد.', 'description' => 'متن توضیحات حالت خالی'),
                    ),
                ),
            ),
        ),
        );
    }

    public function render_field($args) {
        $name = $args['name'];
        $type = $args['type'];
        $value = get_option($name, isset($args['default']) ? $args['default'] : '');

        switch ($type) {
            case 'text':
                echo '<input type="text" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="regular-text" placeholder="' . esc_attr($args['placeholder'] ?? '') . '" />';
                break;
            case 'number':
                echo '<input type="number" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="small-text" />';
                break;
            case 'textarea':
                echo '<textarea name="' . esc_attr($name) . '" class="large-text" rows="5" placeholder="' . esc_attr($args['placeholder'] ?? '') . '">' . esc_textarea($value) . '</textarea>';
                if (!empty($args['link'])) {
                    echo '<p style="margin:6px 0 0;"><a href="' . esc_url($args['link']) . '" target="_blank" class="button button-small">تولید کننده گرادینت</a></p>';
                }
                break;
            case 'checkbox':
                echo '<label><input type="checkbox" name="' . esc_attr($name) . '" value="1" ' . checked($value, '1', false) . ' /> ' . esc_html($args['label']) . '</label>';
                break;
            case 'select':
                echo '<select name="' . esc_attr($name) . '">';
                foreach ($args['options'] as $opt_val => $opt_label) {
                    echo '<option value="' . esc_attr($opt_val) . '" ' . selected($value, $opt_val, false) . '>' . esc_html($opt_label) . '</option>';
                }
                echo '</select>';
                break;
            case 'heading':
                echo '</div><h3 class="panex-section-heading" style="margin:24px 0 6px;padding:0 20px 8px;font-size:14px;font-weight:700;color:#475569;border-bottom:1px solid #e2e8f0;">' . esc_html($args['heading']) . '</h3><div class="panex-card" style="display:none;">';
                break;
            case 'color':
                $default = $args['default'] ?? '#4F46E5';
                $val = $value ?: $default;
                echo '<input type="color" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '" style="width:48px;height:36px;padding:2px;border:1px solid #E5E5E5;border-radius:8px;cursor:pointer;background:none;vertical-align:middle;" />';
                echo ' <code style="font-size:12px;background:#f1f5f9;padding:4px 8px;border-radius:4px;direction:ltr;display:inline-block;">' . esc_html($val) . '</code>';
                break;
            case 'reset_appearance':
                break;
            case 'tiers':
                $tiers = $value ?: '';
                if (is_string($tiers) && !empty($tiers)) {
                    $decoded = json_decode($tiers, true);
                    if (is_array($decoded)) {
                        $tiers = $decoded;
                    } else {
                        $lines = array_filter(explode("\n", str_replace("\r\n", "\n", $tiers)));
                        $parsed = array();
                        foreach ($lines as $line) {
                            $parts = array_map('trim', explode('|', $line));
                            if (count($parts) >= 3) {
                                $parsed[] = array('min' => intval($parts[0]), 'type' => $parts[1], 'value' => floatval($parts[2]));
                            }
                        }
                        $tiers = $parsed;
                    }
                }
                if (!is_array($tiers)) $tiers = array();
                $tiers_json = json_encode($tiers, JSON_UNESCAPED_UNICODE);
                ?>
                <div class="panex-tiers-wrap">
                    <input type="hidden" name="<?php echo esc_attr($name); ?>" class="panex-tiers-json" value='<?php echo esc_attr($tiers_json); ?>' />
                    <table class="panex-tiers-table widefat" style="border-collapse:collapse;font-size:12px;">
                        <thead>
                            <tr style="background:#F1F5F9;">
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;width:40px;">#</th>
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;">ستاره</th>
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;">امتیاز موردنیاز</th>
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;">نوع پاداش</th>
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;">مقدار پاداش</th>
                                <th style="padding:8px 10px;border:1px solid #E5E5E5;text-align:right;width:60px;"></th>
                            </tr>
                        </thead>
                        <tbody class="panex-tiers-body">
                            <?php foreach ($tiers as $i => $t): ?>
                                <tr data-index="<?php echo $i; ?>">
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;text-align:center;font-weight:700;"><?php echo $i + 1; ?></td>
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;">
                                        <span class="panex-tier-stars" style="color:#f59e0b;font-size:16px;"><?php echo str_repeat('★', $i + 1) . str_repeat('☆', max(0, count($tiers) - $i - 1)); ?></span>
                                    </td>
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;">
                                        <input type="number" class="panex-tier-min small-text" value="<?php echo intval($t['min']); ?>" min="1" style="width:100px;" />
                                    </td>
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;">
                                        <select class="panex-tier-type">
                                            <option value="percent" <?php selected($t['type'], 'percent'); ?>>درصدی</option>
                                            <option value="fixed_cart" <?php selected($t['type'], 'fixed_cart'); ?>>مبلغ ثابت</option>
                                        </select>
                                    </td>
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;">
                                        <input type="number" class="panex-tier-value small-text" value="<?php echo floatval($t['value']); ?>" min="0" step="any" style="width:100px;" />
                                    </td>
                                    <td style="padding:8px 10px;border:1px solid #E5E5E5;text-align:center;">
                                        <button type="button" class="button button-small panex-tier-remove" style="color:#ef4444;">✕</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top:8px;display:flex;gap:6px;">
                        <button type="button" class="button panex-tier-add">+ افزودن سطح</button>
                        <button type="button" class="button panex-tier-sort" style="color:#4F46E5;">مرتب‌سازی بر اساس امتیاز</button>
                    </div>
                    <p style="font-size:11px;color:#6b7280;margin:6px 0 0;">هر سطح = تعداد مشخصی ستاره. امتیاز مادام‌العمر (مجموع کل سکه‌های کسب‌شده) تعیین می‌کند کاربر به چه سطحی رسیده. پاداش هر سطح به صورت کوپن تخفیف در ووکامرس ساخته می‌شود.</p>
                </div>
                <?php
                break;
            case 'image':
                $img_src = $value ? wp_get_attachment_image_url($value, 'medium') : '';
                echo '<div class="panex-image-field">';
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" class="panex-image-input" />';
                echo '<div class="panex-image-preview">';
                if ($img_src) echo '<img src="' . esc_url($img_src) . '" style="max-width: 200px; height: auto; border-radius: 8px;" />';
                echo '</div>';
                echo '<button type="button" class="button panex-upload-image">انتخاب تصویر</button> ';
                echo '<button type="button" class="button panex-remove-image">حذف تصویر</button>';
                echo '</div>';
                break;
            case 'export':
                $data = array();
                foreach ($this->get_settings_sections() as $group => $section) {
                    $field_list = array();
                    if (!empty($section['fields'])) {
                        $field_list = $section['fields'];
                    } elseif (!empty($section['subsections'])) {
                        foreach ($section['subsections'] as $sub) {
                            if (!empty($sub['fields'])) {
                                $field_list = array_merge($field_list, $sub['fields']);
                            }
                        }
                    }
                    foreach ($field_list as $fname => $f) {
                        $data[$fname] = get_option($fname);
                    }
                }
                echo '<textarea readonly rows="6" class="large-text" style="direction:ltr;text-align:left;font-family:monospace;font-size:11px;" onclick="this.select()">' . esc_textarea(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</textarea>';
                echo '<p class="description">JSON بالا را کپی کنید. برای وارد کردن، در فیلد ورودی زیر بچسبانید.</p>';
                break;
            case 'import':
                // Rendered as standalone form in render_main_page for advanced tab
                echo '<p class="description" style="font-size:11px;color:#9ca3af;">برای ورود تنظیمات از فرم اختصاصی در انتهای صفحه استفاده کنید.</p>';
                break;
            case 'regenerate':
                break;
            case 'user_select':
                $value = is_string($value) ? $value : '';
                $selected_ids = array_filter(array_map('intval', explode(',', $value)));
                ?>
                <div class="panex-user-select-wrap">
                    <input type="hidden" name="<?php echo esc_attr($name); ?>" class="panex-user-value" value="<?php echo esc_attr($value); ?>" />
                    <input type="text" class="panex-user-search regular-text" placeholder="جستجوی کاربران..." autocomplete="off" style="max-width:350px;" />
                    <div class="panex-user-results" style="display:none;max-height:180px;overflow-y:auto;border:1px solid #E5E5E5;border-radius:8px;margin-top:4px;background:#fff;position:absolute;z-index:100;width:350px;box-shadow:0 4px 12px rgba(0,0,0,0.1);"></div>
                    <div class="panex-user-tags" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                        <?php foreach ($selected_ids as $uid): $u = get_userdata($uid); if ($u): ?>
                            <span class="panex-user-tag" data-id="<?php echo $uid; ?>" style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#4f46e5;padding:4px 10px;border-radius:6px;font-size:12px;border:1px solid #c7d2fe;">
                                <?php echo esc_html($u->display_name . ' (' . $u->user_email . ')'); ?>
                                <a href="#" class="panex-user-remove" style="color:#ef4444;text-decoration:none;font-size:16px;line-height:1;">&times;</a>
                            </span>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
                <?php
                break;
            case 'role_tab_access':
                $saved = get_option('panex_tab_role_access', array());
                $tabs = array(
                    'dashboard' => 'پیشخوان', 'orders' => 'سفارشات', 'downloads' => 'دانلودی‌ها',
                    'wallet' => 'کیف پول', 'club' => 'کلاب', 'support' => 'پشتیبانی',
                    'profile' => 'ویرایش پروفایل', 'addresses' => 'آدرس‌ها',
                );
                $roles = wp_roles()->get_names();
                ?>
                <fieldset style="border:none;padding:0;margin:0;">
                    <p style="font-size:12px;color:#6b7280;margin:0 0 10px;">مشخص کنید هر تب پنل کاربری برای کدام نقش‌ها نمایش داده شود. اگر هیچ نقشی تیک نخورد، همه می‌توانند آن تب را ببینند.</p>
                    <p style="font-size:11px;margin:0 0 8px;">
                        <a href="#" onclick="document.querySelectorAll('.panex-acc-grid input[type=checkbox]').forEach(function(c){c.checked=true});return false;" style="color:#4f46e5;text-decoration:none;">✓ انتخاب همه</a>
                        &nbsp;&nbsp;
                        <a href="#" onclick="document.querySelectorAll('.panex-acc-grid input[type=checkbox]').forEach(function(c){c.checked=false});return false;" style="color:#4f46e5;text-decoration:none;">✗ حذف همه</a>
                    </p>
                    <div style="overflow-x:auto;border:1px solid #e5e7eb;border-radius:8px;">
                        <div class="panex-acc-grid" style="display:grid;grid-template-columns:110px repeat(<?php echo count($roles); ?>,1fr);min-width:600px;font-size:12px;">
                            <div style="background:#F1F5F9;padding:8px 12px;font-weight:700;color:#222;border-bottom:2px solid #e5e7eb;text-align:right;font-size:11px;">تب‌های پنل</div>
                            <?php foreach ($roles as $role_key => $role_name): ?>
                            <div style="background:#F1F5F9;padding:8px 4px;font-weight:700;color:#222;border-bottom:2px solid #e5e7eb;text-align:center;white-space:nowrap;font-size:10px;">
                                <a href="#" onclick="document.querySelectorAll('.panex-acc-grid div[data-role=<?php echo esc_js($role_key); ?>] input[type=checkbox]').forEach(function(c){c.checked=true});return false;" style="color:#4f46e5;text-decoration:none;font-size:10px;" title="انتخاب همه">✓</a>
                                <?php echo esc_html(translate_user_role($role_name)); ?>
                                <a href="#" onclick="document.querySelectorAll('.panex-acc-grid div[data-role=<?php echo esc_js($role_key); ?>] input[type=checkbox]').forEach(function(c){c.checked=false});return false;" style="color:#4f46e5;text-decoration:none;font-size:10px;" title="حذف همه">✗</a>
                            </div>
                            <?php endforeach; ?>

                            <?php foreach ($tabs as $tab_key => $tab_label): ?>
                            <div style="padding:8px 12px;border-bottom:1px solid #f1f5f9;font-weight:700;color:#222;text-align:right;font-size:12px;"><?php echo esc_html($tab_label); ?></div>
                            <?php foreach ($roles as $role_key => $role_name):
                                $checked = isset($saved[$tab_key]) && in_array($role_key, (array) $saved[$tab_key]) ? 'checked' : '';
                            ?>
                            <div data-role="<?php echo esc_attr($role_key); ?>" style="padding:8px 4px;border-bottom:1px solid #f1f5f9;text-align:center;"><input type="checkbox" name="panex_tab_role_access[<?php echo esc_attr($tab_key); ?>][]" value="<?php echo esc_attr($role_key); ?>" <?php echo $checked; ?> style="width:16px;height:16px;cursor:pointer;border-radius:4px;border:2px solid #E5E5E5;margin:0;vertical-align:middle;"></div>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </fieldset>
                <?php
                break;
            case 'export_csv':
                ?>
                <p><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=panex_export_csv&type=users'), 'panex_export_csv'); ?>" class="button">خروجی کاربران (CSV)</a></p>
                <p><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=panex_export_csv&type=tickets'), 'panex_export_csv'); ?>" class="button">خروجی تیکت‌ها (CSV)</a></p>
                <p><a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=panex_export_csv&type=transactions'), 'panex_export_csv'); ?>" class="button">خروجی تراکنش‌های کیف پول (CSV)</a></p>
                <?php
                break;
        }
        if (!empty($args['description'])) {
            echo '<p class="description" style="font-size:11px;color:#9ca3af;margin:4px 0 0;">' . wp_kses($args['description'], array('code' => array(), 'br' => array())) . '</p>';
        }
    }

    public function add_action_links($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=panex') . '">تنظیمات</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function render_main_page() {
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
        $tabs = array(
            'general' => array('label' => 'عمومی', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="2" y1="14" x2="6" y2="14"/><line x1="10" y1="12" x2="14" y2="12"/><line x1="18" y1="16" x2="22" y2="16"/></svg>'),
            'appearance' => array('label' => 'ظاهری', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>'),
            'sms' => array('label' => 'پیامک', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'),
            'security' => array('label' => 'امنیت', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'),
            'email' => array('label' => 'ایمیل', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>'),
            'coupon' => array('label' => 'کوپن تخفیف', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>'),
            'wallet' => array('label' => 'کیف پول', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>'),
            'club' => array('label' => 'کلاب', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>'),
            'access' => array('label' => 'دسترسی', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>'),
            'activity' => array('label' => 'فعالیت کاربران', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>'),
            'advanced' => array('label' => 'پیشرفته', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>'),
            'tracking' => array('label' => 'صفحه پیگیری', 'icon' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>'),
        );
        $tab_map = array(
            'general' => 'panex_general',
            'appearance' => 'panex_appearance',
            'sms' => 'panex_sms',
            'security' => 'panex_security',
            'email' => 'panex_email',
            'coupon' => 'panex_coupon',
            'wallet' => 'panex_wallet',
            'club' => 'panex_club',
            'access' => 'panex_access',
            'advanced' => 'panex_advanced',
            'tracking' => 'panex_tracking',
        );

        ?>
        <div class="wrap panex-admin-wrap">
            <div class="panex-admin-header">
                <div class="panex-admin-brand">
                    <?php
                    $logo_id = get_option('panex_panel_logo', '');
                    if ($logo_id):
                        echo '<img src="' . esc_url(wp_get_attachment_image_url($logo_id, 'full')) . '" style="height:32px;width:auto;border-radius:8px;">';
                    else:
                        echo '<img class="panex-admin-logo" src="' . PANEX_URL . 'assets/images/Logo/Panex_Logo.webp" alt="Panex" style="height:36px;width:auto;object-fit:contain;">';
                    endif;
                    ?>
                    <div>
                        <div class="panex-admin-title">تنظیمات پنل کاربری</div>
                        <div class="panex-admin-subtitle">پَنِکس</div>
                    </div>
                </div>
                <?php
                global $wpdb;
                $users = count_users();
                $tickets = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets");
                $open_tickets = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets WHERE status NOT IN ('closed','answered')");
                ?>
                <div class="panex-admin-stats">
                    <span class="panex-admin-stat"><span class="panex-admin-stat-dot" style="background:#4f46e5;"></span><?php echo $users['total_users']; ?> کاربر</span>
                    <span class="panex-admin-stat"><span class="panex-admin-stat-dot" style="background:#059669;"></span><?php echo (int)$tickets; ?> تیکت</span>
                    <span class="panex-admin-stat"><span class="panex-admin-stat-dot" style="background:#dc2626;"></span><?php echo (int)$open_tickets; ?> باز</span>
                </div>
                <a href="<?php echo esc_url(home_url()); ?>" style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;background:#3D37E6;color:#ffffff;border-radius:12px;text-decoration:none;font-size:12px;font-weight:600;border:1px solid #e2e8f0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></polyline></svg>
                    <?php echo esc_html(get_bloginfo('name')); ?>
                </a>
            </div>

            <div class="panex-admin-body">
                <nav class="panex-admin-nav">
                    <?php foreach ($tabs as $key => $tab): ?>
                        <a href="#" class="panex-admin-nav-item <?php echo $active_tab === $key ? 'active' : ''; ?>" data-tab="<?php echo $key; ?>">
                            <span class="panex-admin-nav-icon"><?php echo $tab['icon']; ?></span>
                            <span class="panex-admin-nav-label"><?php echo $tab['label']; ?></span>
                            <?php if ($key === 'activity'): ?>
                                <span class="panex-admin-nav-badge"><?php echo (int)$open_tickets; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <main class="panex-admin-content">
                    <div id="panex-tab-content">
                        <?php $this->render_tab_content($active_tab, $tab_map); ?>
                    </div>
                </main>
            </div>
        </div>
        <script>
        var panex_load_tab_nonce = '<?php echo wp_create_nonce('panex_load_tab'); ?>';
        </script>
        <?php
    }

    public function render_tab_content($tab, $tab_map) {
        global $wpdb;
        $option_group = isset($tab_map[$tab]) ? $tab_map[$tab] : 'panex_general';
        if ($tab === 'appearance'): ?>
            <form method="post" action="options.php">
                <?php settings_fields($option_group); ?>
        <?php elseif ($tab !== 'activity'): ?>
            <form method="post" action="options.php">
                <?php settings_fields($option_group); ?>
                <div class="panex-form">
                    <?php do_settings_sections($option_group); ?>
                </div>
                <?php submit_button($tab === 'coupon' ? 'ذخیره تنظیمات و هماهنگ‌سازی کوپن‌ها' : null); ?>
            </form>
        <?php endif; ?>
        <?php if ($tab === 'email'): ?>
            <div class="panex-form" style="margin-top:20px;">
                <h2>ارسال ایمیل تست</h2>
                <p class="description" style="padding-right:20px;font-size:11px;color:#9ca3af;margin-top:20px;margin-bottom:12px;">با استفاده از این بخش می‌توانید تنظیمات ایمیل خود را تست کنید.</p>
                <?php if (isset($_GET['test_email']) && $_GET['test_email'] === 'sent'): ?>
                    <div class="notice notice-success inline"><p>ایمیل تست با موفقیت ارسال شد.</p></div>
                <?php elseif (isset($_GET['test_email']) && $_GET['test_email'] === 'fail'): ?>
                    <div class="notice notice-error inline"><p>ارسال ایمیل تست با خطا مواجه شد. تنظیمات ایمیل هاست خود را بررسی کنید.</p></div>
                <?php endif; ?>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="padding-right:20px;">
                    <input type="hidden" name="action" value="panex_test_email">
                    <?php wp_nonce_field('panex_test_email_action'); ?>
                    <p>
                        <input type="email" name="test_email_to" value="<?php echo esc_attr(get_option('admin_email')); ?>" required style="width:300px;max-width:100%;" placeholder="ایمیل دریافت‌کننده">
                        <button type="submit" class="button button-primary">ارسال ایمیل تست</button>
                    </p>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'appearance'): ?>
            <div class="panex-subtab-wrap">
                <div class="panex-subtab-nav">
                    <?php
                    $sections = $this->get_settings_sections();
                    $app = $sections['panex_appearance'] ?? array();
                    $subs = $app['subsections'] ?? array();
                    $first_id = '';
                    foreach ($subs as $i => $sub):
                        $first_id = $first_id ?: $sub['id'];
                    ?>
                        <button class="panex-subtab-btn <?php echo $i === 0 ? 'active' : ''; ?>" data-subtab="<?php echo esc_attr($sub['id']); ?>">
                            <?php echo esc_html(trim($sub['title'])); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="panex-subtab-panels">
                    <?php foreach ($subs as $i => $sub): ?>
                        <div class="panex-subtab-panel <?php echo $i === 0 ? 'active' : ''; ?>" id="panel-<?php echo esc_attr($sub['id']); ?>">
                            <?php foreach ($sub['fields'] as $field_name => $field):
                                if ($field['type'] === 'heading'): ?>
                                <h3 class="panex-section-heading"><?php echo esc_html($field['heading']); ?></h3>
                                <?php continue; endif;
                                $val = get_option($field_name, $field['default'] ?? '');
                            ?>
                            <div class="panex-card">
                                <label for="<?php echo esc_attr($field_name); ?>"><?php echo esc_html($field['title']); ?></label>
                                <?php if (!empty($field['description'])): ?>
                                <p class="description"><?php echo esc_html($field['description']); ?></p>
                                <?php endif; ?>
                                <div class="panex-card-control">
                                    <?php if ($field['type'] === 'color'): ?>
                                    <div class="panex-color-group">
                                        <input type="color" name="<?php echo esc_attr($field_name); ?>" value="<?php echo esc_attr($val ?: ($field['default'] ?? '#4F46E5')); ?>" />
                                        <code><?php echo esc_html($val ?: ($field['default'] ?? '#4F46E5')); ?></code>
                                    </div>
                                    <?php elseif ($field['type'] === 'image'): ?>
                                    <div class="panex-image-field">
                                        <input type="hidden" name="<?php echo esc_attr($field_name); ?>" class="panex-image-input" value="<?php echo esc_attr($val); ?>" />
                                        <button type="button" class="button panex-upload-image">انتخاب تصویر</button>
                                        <button type="button" class="button panex-remove-image">حذف</button>
                                        <div class="panex-image-preview"><?php if ($val) echo '<img src="' . esc_url(wp_get_attachment_image_url($val, 'full')) . '" />'; ?></div>
                                    </div>
                                    <?php elseif ($field['type'] === 'checkbox'): ?>
                                    <label><input type="checkbox" name="<?php echo esc_attr($field_name); ?>" value="1" <?php checked($val, '1'); ?> /> <?php echo esc_html($field['label'] ?? ''); ?></label>
                                    <?php elseif ($field['type'] === 'select'): ?>
                                    <select name="<?php echo esc_attr($field_name); ?>">
                                        <?php foreach (($field['options'] ?? array()) as $opt_val => $opt_label): ?>
                                        <option value="<?php echo esc_attr($opt_val); ?>" <?php selected($val, $opt_val); ?>><?php echo esc_html($opt_label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php elseif ($field['type'] === 'textarea'): ?>
                                    <textarea name="<?php echo esc_attr($field_name); ?>" rows="4" placeholder="<?php echo esc_attr($field['placeholder'] ?? ''); ?>"><?php echo esc_textarea($val); ?></textarea>
                                    <?php if (!empty($field['link'])): ?>
                                    <p style="margin:6px 0 0;"><a href="<?php echo esc_url($field['link']); ?>" target="_blank" class="button button-small">تولید کننده گرادینت</a></p>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <input type="<?php echo $field['type'] === 'number' ? 'number' : 'text'; ?>" name="<?php echo esc_attr($field_name); ?>" value="<?php echo esc_attr($val); ?>" class="regular-text" placeholder="<?php echo esc_attr($field['placeholder'] ?? ''); ?>" />
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="panex-appearance-submit">
                <?php submit_button(); ?>
            </div>
            </form>
            <div class="panex-appearance-reset" style="margin-top:20px;">
                <div class="panex-appearance-reset-label">
                    <strong>بازنشانی تنظیمات</strong>
                    همه تنظیمات ظاهری به حالت پیشفرض بازمی‌گردند.
                </div>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                    <input type="hidden" name="action" value="panex_reset_appearance">
                    <?php wp_nonce_field('panex_reset_action'); ?>
                    <button type="submit" class="button" onclick="return confirm(&quot;همه تنظیمات ظاهری به حالت پیشفرض برگردند؟&quot;);">ریست به حالت پیشفرض</button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'advanced'): ?>
            <div class="panex-form" style="margin-top:20px;">
                <h2>ورودی تنظیمات</h2>
                <p class="description" style="padding-right:20px;font-size:11px;color:#9ca3af;margin-top:20px;margin-bottom:12px;">JSON تنظیمات خروجی را در این بخش وارد کنید.</p>
                <form method="post" action="<?php echo admin_url('admin.php?page=panex&tab=advanced'); ?>" style="padding-right:20px;">
                    <?php wp_nonce_field('panex_import_action'); ?>
                    <textarea name="panex_import_json" class="large-text" rows="4" style="direction:ltr;text-align:left;font-family:monospace;font-size:11px;" placeholder="JSON تنظیمات را اینجا بچسبانید..."></textarea>
                    <p><button type="submit" name="panex_do_import" class="button button-primary" value="1">ورود تنظیمات</button></p>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'sms'): ?>
            <div class="panex-form" style="margin-top:20px;">
                <h2>ارسال پیامک تست</h2>
                <p class="description" style="padding-right:20px;font-size:11px;color:#9ca3af;margin-top:20px;margin-bottom:12px;">با استفاده از این بخش می‌توانید تنظیمات سامانه پیامکی خود را تست کنید.</p>
                <?php if (isset($_GET['test_sms']) && $_GET['test_sms'] === 'sent'): ?>
                    <div class="notice notice-success inline"><p>پیامک تست با موفقیت ارسال شد.</p></div>
                <?php elseif (isset($_GET['test_sms']) && $_GET['test_sms'] === 'fail'): ?>
                    <div class="notice notice-error inline"><p>ارسال پیامک تست با خطا مواجه شد. تنظیمات سامانه پیامکی را بررسی کنید.</p></div>
                <?php endif; ?>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="padding-right:20px;">
                    <input type="hidden" name="action" value="panex_test_sms">
                    <?php wp_nonce_field('panex_test_sms_action'); ?>
                    <p>
                        <input type="tel" name="test_sms_to" value="<?php echo esc_attr(Panex::get_option('admin_phone', '')); ?>" required style="width:300px;max-width:100%;direction:ltr;" placeholder="9123456789">
                        <button type="submit" class="button button-primary">ارسال پیامک تست</button>
                    </p>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'activity'): ?>
            <?php $this->render_activity_log(); ?>
        <?php endif; ?>
    <?php
    }

    public function ajax_load_tab() {
        check_ajax_referer('panex_load_tab', '_wpnonce');
        if (!current_user_can('manage_options')) wp_send_json_error();
        $tab = sanitize_key($_POST['tab']);
        $tab_map = array(
            'general' => 'panex_general', 'appearance' => 'panex_appearance',
            'sms' => 'panex_sms', 'security' => 'panex_security',
            'email' => 'panex_email', 'coupon' => 'panex_coupon',
            'wallet' => 'panex_wallet', 'club' => 'panex_club',
            'access' => 'panex_access', 'advanced' => 'panex_advanced',
            'tracking' => 'panex_tracking',
        );
        // Fix REQUEST_URI so settings_fields() generates correct _wp_http_referer
        // Without this, the form redirects to admin-ajax.php after saving (blank page with "0")
        $orig_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        $admin_url = admin_url('admin.php?page=panex&tab=' . $tab);
        $url_parts = parse_url($admin_url);
        $_SERVER['REQUEST_URI'] = ($url_parts['path'] ?? '/wp-admin/admin.php') . (isset($url_parts['query']) ? '?' . $url_parts['query'] : '');
        ob_start();
        $this->render_tab_content($tab, $tab_map);
        $html = ob_get_clean();
        $_SERVER['REQUEST_URI'] = $orig_uri;
        wp_send_json_success(array('html' => $html));
    }

    private function render_activity_log() {
        global $wpdb;
        $per_page = 30;
        $p = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
        $search = isset($_GET['user_search']) ? trim(sanitize_text_field($_GET['user_search'])) : '';
        $type_filter = isset($_GET['type_filter']) ? sanitize_key($_GET['type_filter']) : '';
        $date_from = '';
        $date_to = '';
        $df_y = isset($_GET['df_y']) ? intval($_GET['df_y']) : 0;
        $df_m = isset($_GET['df_m']) ? intval($_GET['df_m']) : 0;
        $df_d = isset($_GET['df_d']) ? intval($_GET['df_d']) : 0;
        $dt_y = isset($_GET['dt_y']) ? intval($_GET['dt_y']) : 0;
        $dt_m = isset($_GET['dt_m']) ? intval($_GET['dt_m']) : 0;
        $dt_d = isset($_GET['dt_d']) ? intval($_GET['dt_d']) : 0;
        if ($df_y && $df_m && $df_d) {
            $date_from = Panex::jalali_to_gregorian($df_y, $df_m, $df_d);
        }
        if ($dt_y && $dt_m && $dt_d) {
            $date_to = Panex::jalali_to_gregorian($dt_y, $dt_m, $dt_d);
        }

        $type_labels = array(
            'login' => 'ورود',
            'register' => 'ثبت نام',
            'logout' => 'خروج',
            'profile_update' => 'ویرایش پروفایل',
            'password_reset' => 'تغییر رمز عبور',
            'wallet_credit' => 'شارژ کیف پول',
            'wallet_debit' => 'برداشت از کیف پول',
        );
        $type_colors = array(
            'login' => '#059669',
            'register' => '#2563eb',
            'logout' => '#6b7280',
            'profile_update' => '#d97706',
            'password_reset' => '#dc2626',
            'wallet_credit' => '#10b981',
            'wallet_debit' => '#f59e0b',
        );

        $table = $wpdb->prefix . 'panex_activity_log';
        $has_filter = $search !== '' || $type_filter !== '' || $df_y || $dt_y;

        $where = array();
        $params = array();
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[] = "(u.user_login LIKE %s OR u.display_name LIKE %s OR u.user_email LIKE %s)";
            $params = array_merge($params, array($like, $like, $like));
        }
        if ($type_filter !== '') {
            $where[] = 'l.type = %s';
            $params[] = $type_filter;
        }
        if ($date_from !== '') {
            $where[] = 'l.created_at >= %s';
            $params[] = $date_from;
        }
        if ($date_to !== '') {
            $where[] = 'l.created_at <= %s';
            $params[] = $date_to . ' 23:59:59';
        }
        $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count_sql = "SELECT COUNT(*) FROM $table l INNER JOIN {$wpdb->users} u ON u.ID = l.user_id $where_sql";
        $total = $params ? (int) $wpdb->get_var($wpdb->prepare($count_sql, $params)) : (int) $wpdb->get_var($count_sql);

        $total_pages = max(1, ceil($total / $per_page));
        $offset = ($p - 1) * $per_page;

        $data_sql = "SELECT l.*, u.user_login, u.display_name, u.user_email
                     FROM $table l
                     INNER JOIN {$wpdb->users} u ON u.ID = l.user_id
                     $where_sql
                     ORDER BY l.created_at DESC
                     LIMIT $per_page OFFSET $offset";
        $page_entries = $params ? $wpdb->get_results($wpdb->prepare($data_sql, $params)) : $wpdb->get_results($data_sql);
        ?>
        <style>
            .pnx-activity-wrap { background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,0.06); overflow:hidden; margin-top:20px; }
            .pnx-activity-filters { display:flex; gap:10px; padding:16px 20px; background:#F1F5F9; border-bottom:1px solid #E5E5E5; flex-wrap:wrap; align-items:center; }
            .pnx-activity-filters input, .pnx-activity-filters select { padding:7px 12px; border:1px solid #E5E5E5; border-radius:8px; font-size:13px; background:#fff; }
            .pnx-activity-filters input:focus, .pnx-activity-filters select:focus { border-color:#4f46e5; outline:none; box-shadow:0 0 0 3px rgba(79,70,229,0.1); }
            .pnx-activity-filters input[type=number] { -moz-appearance:textfield; padding:7px 6px; text-align:center; }
            .pnx-activity-filters input[type=number]::-webkit-outer-spin-button, .pnx-activity-filters input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
            .pnx-date-group { display:inline-flex; gap:4px; align-items:center; font-size:12px; color:#6b7280; }
            .pnx-activity-count { font-size:12px; color:#6b7280; margin-right:auto; font-weight:600; }
            .pnx-activity-table { width:100%; border-collapse:collapse; }
            .pnx-activity-table th { padding:12px 16px; font-size:11px; font-weight:700; color:#6b7280; text-align:right; border-bottom:2px solid #E5E5E5; background:#fff; white-space:nowrap; }
            .pnx-activity-table td { padding:10px 16px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
            .pnx-activity-table tr:last-child td { border-bottom:none; }
            .pnx-activity-table tr:hover td { background:#F1F5F9; }
            .pnx-badge { display:inline-block; padding:3px 12px; border-radius:20px; font-size:11px; font-weight:700; color:#fff; white-space:nowrap; }
            .pnx-user-info { font-size:13px; font-weight:600; color:#222222; }
            .pnx-user-info small { font-weight:400; color:#9ca3af; font-size:11px; }
            .pnx-user-email { font-size:10px; color:#a0aec0; display:block; margin-top:2px; }
            .pnx-time-cell { font-size:12px; direction:ltr; text-align:left; font-family:monospace; }
            .pnx-time-cell span { font-size:10px; color:#9ca3af; font-family:sans-serif; display:block; margin-top:2px; direction:rtl; text-align:right; }
            .pnx-desc-cell { font-size:11px; color:#6b7280; max-width:260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
            .pnx-pagination { display:flex; gap:4px; justify-content:center; padding:16px 20px; border-top:1px solid #E5E5E5; background:#F1F5F9; }
            .pnx-pagination a, .pnx-pagination span { display:inline-flex; align-items:center; justify-content:center; min-width:36px; height:36px; padding:0 10px; border:1px solid #E5E5E5; border-radius:8px; font-size:13px; text-decoration:none; color:#222222; background:#fff; transition:all .15s; }
            .pnx-pagination a:hover { border-color:#4f46e5; color:#4f46e5; }
            .pnx-pagination .active { background:#4f46e5; color:#fff; border-color:#4f46e5; }
            .pnx-empty { padding:60px 20px; text-align:center; color:#9ca3af; font-size:14px; }
            .pnx-clear-btn { color:#ef4444; border-color:#fecaca; }
            .pnx-clear-btn:hover { background:#fef2f2; }
        </style>
        <div class="pnx-activity-wrap">
            <form method="get" action="">
                <input type="hidden" name="page" value="panex">
                <input type="hidden" name="tab" value="activity">
                <div class="pnx-activity-filters">
                    <input type="text" name="user_search" value="<?php echo esc_attr($search); ?>" placeholder="نام، ایمیل یا نام کاربری..." style="width:220px;">
                    <select name="type_filter">
                        <option value="">همه فعالیت‌ها</option>
                        <?php foreach ($type_labels as $k => $l): ?>
                            <option value="<?php echo esc_attr($k); ?>" <?php selected($type_filter, $k); ?>><?php echo esc_html($l); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="pnx-date-group">از:
                        <input type="number" name="df_y" value="<?php echo $df_y ?: ''; ?>" placeholder="سال" min="1300" max="1500" style="width:70px;">
                        <input type="number" name="df_m" value="<?php echo $df_m ?: ''; ?>" placeholder="ماه" min="1" max="12" style="width:55px;">
                        <input type="number" name="df_d" value="<?php echo $df_d ?: ''; ?>" placeholder="روز" min="1" max="31" style="width:55px;">
                    </span>
                    <span class="pnx-date-group">تا:
                        <input type="number" name="dt_y" value="<?php echo $dt_y ?: ''; ?>" placeholder="سال" min="1300" max="1500" style="width:70px;">
                        <input type="number" name="dt_m" value="<?php echo $dt_m ?: ''; ?>" placeholder="ماه" min="1" max="12" style="width:55px;">
                        <input type="number" name="dt_d" value="<?php echo $dt_d ?: ''; ?>" placeholder="روز" min="1" max="31" style="width:55px;">
                    </span>
                    <button type="submit" class="button button-primary">فیلتر</button>
                    <?php if ($has_filter): ?>
                        <a href="?page=panex&tab=activity" class="button pnx-clear-btn">پاک کردن فیلتر</a>
                    <?php endif; ?>
                    <span class="pnx-activity-count"><?php echo number_format($total); ?> رویداد</span>
                </div>
            </form>
            <table class="pnx-activity-table">
                <thead>
                    <tr>
                        <th>نوع</th>
                        <th>کاربر</th>
                        <th>تاریخ و زمان</th>
                        <th>IP</th>
                        <th>توضیحات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($page_entries)): ?>
                        <tr><td colspan="5" class="pnx-empty">هیچ فعالیتی با این فیلترها یافت نشد.</td></tr>
                    <?php else: foreach ($page_entries as $e):
                        $label = isset($type_labels[$e->type]) ? $type_labels[$e->type] : $e->type;
                        $color = isset($type_colors[$e->type]) ? $type_colors[$e->type] : '#6b7280';
                    ?>
                        <tr>
                            <td><span class="pnx-badge" style="background:<?php echo $color; ?>;"><?php echo esc_html($label); ?></span></td>
                            <td>
                                <span class="pnx-user-info"><?php echo esc_html($e->display_name ?: $e->user_login); ?> <small>(<?php echo esc_html($e->user_login); ?>)</small></span>
                                <span class="pnx-user-email"><?php echo esc_html($e->user_email); ?></span>
                            </td>
                            <td class="pnx-time-cell">
                                <span><?php echo Panex::format_date_persian($e->created_at); ?></span>
                            </td>
                            <td style="font-size:12px;font-family:monospace;"><?php echo esc_html($e->ip); ?></td>
                            <td class="pnx-desc-cell" title="<?php echo esc_attr($e->description ?: $e->user_agent); ?>">
                                <?php echo esc_html($e->description ?: '—'); ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?php if ($total_pages > 1): ?>
                <div class="pnx-pagination">
                    <?php if ($p > 1): ?>
                        <a href="?page=panex&tab=activity&p=<?php echo $p - 1; ?>&user_search=<?php echo urlencode($search); ?>&type_filter=<?php echo urlencode($type_filter); ?>&df_y=<?php echo $df_y; ?>&df_m=<?php echo $df_m; ?>&df_d=<?php echo $df_d; ?>&dt_y=<?php echo $dt_y; ?>&dt_m=<?php echo $dt_m; ?>&dt_d=<?php echo $dt_d; ?>">‹</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i === $p): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=panex&tab=activity&p=<?php echo $i; ?>&user_search=<?php echo urlencode($search); ?>&type_filter=<?php echo urlencode($type_filter); ?>&df_y=<?php echo $df_y; ?>&df_m=<?php echo $df_m; ?>&df_d=<?php echo $df_d; ?>&dt_y=<?php echo $dt_y; ?>&dt_m=<?php echo $dt_m; ?>&dt_d=<?php echo $dt_d; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($p < $total_pages): ?>
                        <a href="?page=panex&tab=activity&p=<?php echo $p + 1; ?>&user_search=<?php echo urlencode($search); ?>&type_filter=<?php echo urlencode($type_filter); ?>&df_y=<?php echo $df_y; ?>&df_m=<?php echo $df_m; ?>&df_d=<?php echo $df_d; ?>&dt_y=<?php echo $dt_y; ?>&dt_m=<?php echo $dt_m; ?>&dt_d=<?php echo $dt_d; ?>">›</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_changelog() {
        $changelog = array(
            '1.3.2' => array(
                '۱۴ فیلد رنگ سفارشی برای پنل کاربری (حالت روشن و تاریک)',
                'اضافه شدن رنگ بخش‌های هدر، پیشخوان (هیرو) و دکمه‌ها',
                'جداسازی بخش‌های تنظیمات رنگ با هدرینگ‌های مجزا در گرید',
                'رفع مشکل فیلتر جستجوی سفارشات در پیگیری سفارش',
                'تبدیل فیلدهای تاریخ میلادی به شمسی در فیلتر سفارشات ادمین',
                'رفع نمایش نوار سفید در انتهای پنل کاربری در حالت تاریک',
                'فیلدهای ثبت‌نام پیشفرض بعد از فعال‌سازی',
            ),
            '1.3.0' => array(
                'رفع تداخل کلاس CSS صفحه تیکت‌ها (panex-tickets-page)',
                'جایگزینی Panex_Tickets::get_instance با آرایه‌های inline در ادمین',
                'بهبود امنیت خروجی (esc_html) در صفحات ادمین',
                'تغییر overflow:hidden به overflow-x:auto برای جلوگیری از برش جدول',
                'رفع وابستگی کلاس Panex_Tickets در متدهای admin',
            ),
            '1.2.0' => array(
                'ثبت نظر و دریافت سکه کلاب (قابلیت فعال/غیرفعال‌سازی در ادمین)',
                'رفع dead code تنظیمات ظاهری (11 گزینه لاگین)',
                'رفع dead code تنظیمات عمومی (پنهان‌سازی نوار ادمین، پنل ووکامرس)',
                'رفع dead code امنیت/ایمیل (کپچای متنی, محدودیت تلاش ورود, ایمیل خوش‌آمدگویی, OTP ایمیلی, فرستنده و فوتر ایمیل)',
                'رفع dead code پیشرفته (CSS و JS دلخواه)',
                'سیستم گرادینت پس‌زمینه صفحه ورود',
                'حذف تور راهنما',
                'تغییرات نسخه‌ها (این صفحه)',
            ),
            '1.1.0' => array(
                'سیستم تیکت پشتیبانی',
                'اعلان‌های سیستمی (پیام خوش‌آمدگویی)',
                'پریست آواتار (4 آواتار پیشفرض)',
                'بازنویسی API ارسال پیامک (Mellipayamak دو-آدرسی)',
                'تغییر ذخیره‌سازی OTP از دیتابیس به transient',
            ),
            '1.0.0' => array(
                'فرم ورود/ثبت‌نام اختصاصی با OTP پیامکی',
                'پنل کاربری اختصاصی (داشبورد, پروفایل, سفارشات, دانلودها)',
                'سیستم کیف پول (شارژ, تراکنش, پرداخت در تسویه حساب)',
                'سیستم کوپن تخفیف (عمومی و اختصاصی)',
                'سیستم کلاب (سکه, امتیاز, سطوح ستاره, پاداش کوپنی)',
                'ساختار تنظیمات ادمین (تب‌بندی)',
            ),
        );
        ?>
        <div class="panex-changelog" style="max-width:700px;">
            <?php foreach ($changelog as $version => $items): ?>
                <div style="background:#fff;border:1px solid #E5E5E5;border-radius:12px;padding:20px 24px;margin-bottom:16px;">
                    <h3 style="margin:0 0 12px;font-size:16px;color:#4f46e5;display:flex;align-items:center;gap:8px;">
                        <span style="background:#4f46e5;color:#fff;padding:2px 10px;border-radius:6px;font-size:12px;">v<?php echo $version; ?></span>
                        <?php echo $version === '1.3.2' ? '(نسخه فعلی)' : ''; ?>
                    </h3>
                    <ul style="margin:0;padding:0;list-style:none;">
                        <?php foreach ($items as $item): ?>
                            <li style="padding:6px 0;font-size:13px;color:#222222;border-bottom:1px solid #f1f5f9;display:flex;gap:8px;">
                                <span style="color:#10b981;flex-shrink:0;">+</span>
                                <?php echo esc_html($item); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public function render_menus_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_menu_items';
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'sidebar';

        if (isset($_POST['save_sections_visibility'])) {
            check_admin_referer('panex_sections_visibility');
            $raw = isset($_POST['panex_sec_vis']) ? $_POST['panex_sec_vis'] : array();
            $clean = array();
            foreach ($raw as $tab => $secs) {
                $clean[sanitize_key($tab)] = array_map('sanitize_key', (array) $secs);
            }
            update_option('panex_sections_visibility', $clean);
            echo '<div class="notice notice-success"><p>تنظیمات بخش‌ها ذخیره شد.</p></div>';
        }

        if (isset($_POST['save_menu_orders'])) {
            check_admin_referer('panex_custom_menu_order');
            if (isset($_POST['menu_orders']) && is_array($_POST['menu_orders'])) {
                foreach ($_POST['menu_orders'] as $id => $order) {
                    $wpdb->update($table, array('menu_order' => intval($order)), array('id' => intval($id)));
                }
                echo '<div class="notice notice-success"><p>ترتیب منوها ذخیره شد.</p></div>';
            }
        }

        if (isset($_POST['save_menu'])) {
            check_admin_referer('panex_menus');
            $wpdb->insert($table, array(
                'menu_title' => sanitize_text_field($_POST['menu_title']),
                'menu_icon' => sanitize_text_field($_POST['menu_icon']),
                'menu_content' => wp_kses_post($_POST['menu_content']),
                'menu_link' => esc_url_raw($_POST['menu_link']),
                'menu_target' => sanitize_text_field($_POST['menu_target']),
                'menu_location' => in_array($_POST['menu_location'], array('sidebar', 'mobile')) ? $_POST['menu_location'] : 'sidebar',
                'menu_order' => intval($_POST['menu_order']),
                'user_roles' => isset($_POST['user_roles']) ? maybe_serialize($_POST['user_roles']) : '',
            ));
            echo '<div class="notice notice-success"><p>منو با موفقیت اضافه شد.</p></div>';
        }

        if (isset($_POST['save_default_menus'])) {
            check_admin_referer('panex_default_menus');
            $order = isset($_POST['default_menus_order']) ? array_map('sanitize_key', $_POST['default_menus_order']) : array();
            $enabled = isset($_POST['default_menus_enabled']) ? array_map('sanitize_key', $_POST['default_menus_enabled']) : array();
            $ordered_enabled = array();
            foreach ($order as $key) {
                if (in_array($key, $enabled)) {
                    $ordered_enabled[] = $key;
                }
            }
            update_option('panex_default_menus', $ordered_enabled);
            echo '<div class="notice notice-success"><p>منوهای پیش‌فرض بروزرسانی شدند.</p></div>';
        }

        if (isset($_POST['save_mobile_default_menus'])) {
            check_admin_referer('panex_mobile_default_menus');
            $order = isset($_POST['mobile_menu_order']) ? array_map('sanitize_key', $_POST['mobile_menu_order']) : array();
            $enabled = isset($_POST['mobile_menu_enabled']) ? array_map('sanitize_key', $_POST['mobile_menu_enabled']) : array();
            $ordered_enabled = array();
            foreach ($order as $key) {
                if (in_array($key, $enabled)) {
                    $ordered_enabled[] = $key;
                }
            }
            update_option('panex_mobile_default_menus', $ordered_enabled);
            echo '<div class="notice notice-success"><p>منوهای پیش‌فرض موبایل بروزرسانی شدند.</p></div>';
        }

        if (isset($_GET['delete'])) {
            $wpdb->delete($table, array('id' => intval($_GET['delete'])));
            echo '<div class="notice notice-success"><p>منو حذف شد.</p></div>';
        }

        $roles = wp_roles()->get_names();
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                مدیریت منوهای پنل کاربری
            </h1>
            <p style="color:#6b7280;font-size:13px;margin-bottom:20px;">مدیریت و ترتیب منوهای پنل کاربری.</p>

            <nav class="panex-menus-tabs" style="display:flex;gap:4px;margin-bottom:24px;border-bottom:2px solid #e5e7eb;padding-bottom:0;">
                <a href="?page=panex-menus&tab=sidebar" class="panex-menus-tab <?php echo $active_tab === 'sidebar' ? 'active' : ''; ?>" data-tab="sidebar" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'sidebar' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">منوهای سایدبار</a>
                <a href="?page=panex-menus&tab=mobile" class="panex-menus-tab <?php echo $active_tab === 'mobile' ? 'active' : ''; ?>" data-tab="mobile" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'mobile' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">منوهای موبایل</a>
                <a href="?page=panex-menus&tab=sections" class="panex-menus-tab <?php echo $active_tab === 'sections' ? 'active' : ''; ?>" data-tab="sections" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'sections' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">بخش‌های قابل نمایش</a>
                <a href="?page=panex-menus&tab=custom" class="panex-menus-tab <?php echo $active_tab === 'custom' ? 'active' : ''; ?>" data-tab="custom" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'custom' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">منوهای سفارشی</a>
            </nav>

            <div id="panex-menus-tab-content">
                <?php $this->render_menus_tab_content($active_tab); ?>
            </div>
        </div>
        <script>
        var panex_menus_tab_nonce = '<?php echo wp_create_nonce('panex_load_menus_tab'); ?>';
        </script>
        <?php
    }

    public function render_menus_tab_content($tab) {
        switch ($tab) {
            case 'sidebar': $this->render_sidebar_menus_tab(); break;
            case 'mobile': $this->render_mobile_menus_tab(); break;
            case 'sections': $this->render_sections_tab(); break;
            case 'custom': $this->render_custom_menus_tab(); break;
        }
    }

    private function render_sidebar_menus_tab() {
        $default_menu_list = array(
            'dashboard' => 'پیشخوان',
            'orders' => 'سفارشات',
            'downloads' => 'دانلودی‌ها',
            'wallet' => 'کیف پول',
            'club' => 'کلاب',
            'support' => 'پشتیبانی',
            'profile' => 'ویرایش پروفایل',
            'addresses' => 'آدرس‌ها',
        );
        $enabled_defaults = get_option('panex_default_menus', array_keys($default_menu_list));
        $all_menus_keys = array_keys($default_menu_list);
        $sorted_defaults = array();
        foreach ($enabled_defaults as $key) {
            if (isset($default_menu_list[$key])) $sorted_defaults[] = $key;
        }
        foreach ($all_menus_keys as $key) {
            if (!in_array($key, $sorted_defaults)) $sorted_defaults[] = $key;
        }
        ?>
        <div class="panex-form">
            <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> نمایش و ترتیب منوهای سایدبار</h2>
            <form method="post">
                <?php wp_nonce_field('panex_default_menus'); ?>
                <p style="font-size:12px;color:#6b7280;margin:0 0 12px;">منوهای سایدبار را با دکمه‌های بالا/پایین مرتب کنید. تیک‌خورده‌ها در پنل کاربری نمایش داده می‌شوند.</p>
                <div class="panex-sortable-menus" style="display:flex;flex-direction:column;gap:6px;max-width:500px;margin-bottom:12px;">
                    <?php foreach ($sorted_defaults as $i => $key):
                        $label = $default_menu_list[$key];
                    ?>
                    <div class="panex-menu-row" data-key="<?php echo $key; ?>" style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#F1F5F9;border:1px solid #E5E5E5;border-radius:10px;transition:all 0.15s;">
                        <span style="color:#9ca3af;font-size:13px;font-weight:700;min-width:24px;"><?php echo $i + 1; ?>.</span>
                        <button type="button" class="panex-menu-up button button-small" <?php echo $i === 0 ? 'disabled' : ''; ?> title="بالا" style="cursor:pointer;">&uarr;</button>
                        <button type="button" class="panex-menu-down button button-small" <?php echo $i === count($sorted_defaults) - 1 ? 'disabled' : ''; ?> title="پایین" style="cursor:pointer;">&darr;</button>
                        <input type="hidden" name="default_menus_order[]" value="<?php echo $key; ?>">
                        <label style="display:flex;align-items:center;gap:8px;flex:1;cursor:pointer;font-size:13px;font-weight:500;color:#222222;">
                            <input type="checkbox" name="default_menus_enabled[]" value="<?php echo $key; ?>" <?php checked(in_array($key, $enabled_defaults)); ?> style="margin:0;">
                            <?php echo $label; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" name="save_default_menus" class="button button-primary">ذخیره تنظیمات منوها</button>
            </form>
        </div>
        <?php
    }

    private function render_mobile_menus_tab() {
        $mobile_defaults = get_option('panex_mobile_default_menus', array('dashboard', 'orders', 'support', 'profile'));
        $all_menu_options = array(
            'dashboard' => 'پیشخوان',
            'orders' => 'سفارشات',
            'downloads' => 'دانلودی‌ها',
            'wallet' => 'کیف پول',
            'club' => 'کلاب',
            'support' => 'پشتیبانی',
            'profile' => 'ویرایش پروفایل',
            'addresses' => 'آدرس‌ها',
            'reviews' => 'نظرات',
        );
        $sorted_mobile = $mobile_defaults;
        foreach (array_keys($all_menu_options) as $key) {
            if (!in_array($key, $sorted_mobile)) $sorted_mobile[] = $key;
        }
        ?>
        <div class="panex-form">
            <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg> نمایش و ترتیب منوهای موبایل (فوتر موبایل)</h2>
            <form method="post">
                <?php wp_nonce_field('panex_mobile_default_menus'); ?>
                <p style="font-size:12px;color:#6b7280;margin:0 0 12px;">منوهای نمایش داده شده در فوتر موبایل را مرتب کنید. گزینه‌های تیک‌خورده در نوار پایین موبایل نمایش داده می‌شوند.</p>
                <div class="panex-sortable-menus" style="display:flex;flex-direction:column;gap:6px;max-width:500px;margin-bottom:12px;">
                    <?php foreach ($sorted_mobile as $i => $key):
                        if (!isset($all_menu_options[$key])) continue;
                        $label = $all_menu_options[$key];
                    ?>
                    <div class="panex-menu-row" data-key="<?php echo $key; ?>" style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#F1F5F9;border:1px solid #E5E5E5;border-radius:10px;transition:all 0.15s;">
                        <span style="color:#9ca3af;font-size:13px;font-weight:700;min-width:24px;"><?php echo $i + 1; ?>.</span>
                        <button type="button" class="panex-menu-up button button-small" <?php echo $i === 0 ? 'disabled' : ''; ?> title="بالا" style="cursor:pointer;">&uarr;</button>
                        <button type="button" class="panex-menu-down button button-small" <?php echo $i === count($sorted_mobile) - 1 ? 'disabled' : ''; ?> title="پایین" style="cursor:pointer;">&darr;</button>
                        <input type="hidden" name="mobile_menu_order[]" value="<?php echo $key; ?>">
                        <label style="display:flex;align-items:center;gap:8px;flex:1;cursor:pointer;font-size:13px;font-weight:500;color:#222222;">
                            <input type="checkbox" name="mobile_menu_enabled[]" value="<?php echo $key; ?>" <?php checked(in_array($key, $mobile_defaults)); ?> style="margin:0;">
                            <?php echo $label; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" name="save_mobile_default_menus" class="button button-primary">ذخیره تنظیمات منوهای موبایل</button>
            </form>
        </div>
        <?php
    }

    private function render_sections_tab() {
        $sections_defs = array(
            'dashboard' => array(
                'title' => 'پیشخوان',
                'sections' => array(
                    'hero' => array('label' => 'بنر خوش‌آمدگویی'),
                    'stats' => array(
                        'label' => 'کارت‌های آمار',
                        'subs' => array(
                            'stat_wallet' => 'موجودی کیف پول',
                            'stat_orders' => 'تعداد کل سفارشات',
                            'stat_membership' => 'مدت عضویت شما',
                            'stat_spent' => 'مجموع خرید موفق',
                            'stat_tickets' => 'تیکت‌های فعال',
                        ),
                    ),
                    'transactions' => array('label' => 'تراکنش‌های اخیر'),
                    'recent_orders' => array('label' => 'آخرین وضعیت سفارش‌ها'),
                ),
            ),
            'club' => array(
                'title' => 'کلاب',
                'sections' => array(
                    'club_hero' => array('label' => 'بنر کلاب (سکه/ستاره/پیشرفت)'),
                    'club_tiers' => array('label' => 'جدول سطوح و پاداش‌ها'),
                    'club_coupons' => array('label' => 'کوپن‌های تخفیف در دسترس'),
                    'club_how_to_earn' => array('label' => 'راه‌های کسب سکه'),
                    'club_review' => array('label' => 'ثبت نظر و دریافت سکه'),
                    'club_transactions' => array('label' => 'تاریخچه تراکنش‌ها'),
                ),
            ),
        );
        $saved = get_option('panex_sections_visibility', array());
        $all_section_keys = array();
        foreach ($sections_defs as $tab_data) {
            foreach ($tab_data['sections'] as $sk => $sv) {
                $all_section_keys[] = $sk;
                if (!empty($sv['subs'])) {
                    foreach ($sv['subs'] as $subk => $subv) {
                        $all_section_keys[] = $subk;
                    }
                }
            }
        }
        ?>
        <div class="panex-form">
            <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg> بخش‌های قابل نمایش هر صفحه</h2>
            <form method="post">
                <?php wp_nonce_field('panex_sections_visibility'); ?>
                <p style="font-size:12px;color:#6b7280;margin:0 0 16px;">بخش‌های هر صفحه را انتخاب کنید. بخش‌های تیک‌خورده در پنل کاربری نمایش داده می‌شوند.</p>
                <div style="display:flex;flex-direction:column;gap:12px;max-width:600px;">
                    <?php foreach ($sections_defs as $tab_key => $tab_data): ?>
                    <div style="border:1px solid #E5E5E5;border-radius:12px;padding:16px;background:#fff;">
                        <h3 style="margin:0 0 12px;font-size:14px;font-weight:700;color:#222222;"><?php echo esc_html($tab_data['title']); ?></h3>
                        <div style="display:flex;flex-direction:column;gap:6px;">
                            <?php foreach ($tab_data['sections'] as $sec_key => $sec_def):
                                $visible = isset($saved[$tab_key]) ? $saved[$tab_key] : $all_section_keys;
                                $is_visible = in_array($sec_key, $visible);
                            ?>
                            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:13px;padding:10px 14px;background:#F1F5F9;border-radius:10px;border:1px solid #E5E5E5;font-weight:600;color:#222222;">
                                <input type="checkbox" name="panex_sec_vis[<?php echo $tab_key; ?>][]" value="<?php echo $sec_key; ?>" <?php checked($is_visible); ?> style="width:16px;height:16px;margin:0;">
                                <?php echo esc_html($sec_def['label']); ?>
                            </label>
                            <?php if (!empty($sec_def['subs'])): ?>
                            <div style="display:flex;flex-direction:column;gap:4px;padding-right:28px;">
                                <?php foreach ($sec_def['subs'] as $sub_key => $sub_label):
                                    $sub_visible = in_array($sub_key, $visible);
                                ?>
                                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:12px;padding:7px 12px;background:#fff;border-radius:8px;border:1px solid #E5E5E5;color:#374151;">
                                    <input type="checkbox" name="panex_sec_vis[<?php echo $tab_key; ?>][]" value="<?php echo $sub_key; ?>" <?php checked($sub_visible); ?> style="width:14px;height:14px;margin:0;">
                                    <?php echo esc_html($sub_label); ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p style="margin-top:16px;"><button type="submit" name="save_sections_visibility" class="button button-primary">ذخیره تنظیمات بخش‌ها</button></p>
            </form>
        </div>
        <?php
    }

    private function render_custom_menus_tab() {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_menu_items';
        $menus = $wpdb->get_results("SELECT * FROM $table ORDER BY menu_order ASC");
        $roles = wp_roles()->get_names();
        ?>
        <div class="panex-form" style="margin-bottom:20px;">
            <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> افزودن منوی جدید</h2>
            <form method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:700px;">
                <?php wp_nonce_field('panex_menus'); ?>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">عنوان منو</label><input type="text" name="menu_title" class="regular-text" required style="width:100%;"></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">آیکون (کلاس Dashicon)</label><input type="text" name="menu_icon" class="regular-text" placeholder="مثال: dashicons-admin-users" style="width:100%;"></div>
                <div style="grid-column:1/-1;"><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">محتوای منو (شورتکد یا HTML)</label><textarea name="menu_content" rows="4" style="width:100%;border:1px solid #E5E5E5;border-radius:8px;padding:8px 10px;font-size:13px;"></textarea></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">لینک (اختیاری)</label><input type="url" name="menu_link" class="regular-text" placeholder="https://" style="width:100%;"></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">باز شدن در</label><select name="menu_target" style="width:100%;padding:7px 12px;border:1px solid #E5E5E5;border-radius:8px;"><option value="_self">همین صفحه</option><option value="_blank">صفحه جدید</option></select></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">محل نمایش</label><select name="menu_location" style="width:100%;padding:7px 12px;border:1px solid #E5E5E5;border-radius:8px;"><option value="sidebar">سایدبار (کناری)</option><option value="mobile">فوتر موبایل</option></select></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">ترتیب</label><input type="number" name="menu_order" value="0" style="width:100%;padding:7px 12px;border:1px solid #E5E5E5;border-radius:8px;"></div>
                <div style="grid-column:1/-1;"><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">نقش‌های کاربری مجاز</label><div style="display:flex;flex-wrap:wrap;gap:6px;"><?php foreach ($roles as $role_key => $role_name): ?><label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;padding:5px 10px;background:#F1F5F9;border:1px solid #E5E5E5;border-radius:6px;cursor:pointer;"><input type="checkbox" name="user_roles[]" value="<?php echo esc_attr($role_key); ?>" checked style="margin:0;"> <?php echo esc_html($role_name); ?></label><?php endforeach; ?></div></div>
                <div style="grid-column:1/-1;"><button type="submit" name="save_menu" class="button button-primary">افزودن منو</button></div>
            </form>
        </div>

        <div class="panex-form">
            <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg> منوهای سفارشی</h2>
            <form method="post">
                <?php wp_nonce_field('panex_custom_menu_order'); ?>
                <table class="wp-list-table widefat fixed striped" style="border-radius:10px;overflow:hidden;border:1px solid #E5E5E5;">
                    <thead>
                        <tr>
                            <th style="width:60px;">ترتیب</th>
                            <th>عنوان</th>
                            <th style="width:70px;">آیکون</th>
                            <th style="width:100px;">نوع</th>
                            <th style="width:100px;">محل نمایش</th>
                            <th style="width:80px;">دسترسی</th>
                            <th style="width:80px;">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($menus): foreach ($menus as $menu):
                            $is_link = !empty($menu->menu_link);
                            $is_mobile = $menu->menu_location === 'mobile';
                            $has_roles = !empty($menu->user_roles);
                        ?>
                        <tr>
                            <td><input type="number" name="menu_orders[<?php echo $menu->id; ?>]" value="<?php echo intval($menu->menu_order); ?>" class="small-text" style="width:55px;text-align:center;border:1px solid #E5E5E5;border-radius:6px;"></td>
                            <td><strong style="font-size:13px;color:#222222;"><?php echo esc_html($menu->menu_title); ?></strong></td>
                            <td>                                <span class="dashicons <?php echo esc_attr($menu->menu_icon ?: 'dashicons-admin-generic'); ?>" style="font-size:20px;width:20px;height:20px;color:#4f46e5;"></span>
                            </td>
                            <td>                                <span style="display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;<?php echo $is_link ? 'background:#eef2ff;color:#4f46e5;' : 'background:#fef3c7;color:#92400e;'; ?>"><?php echo $is_link ? 'لینک' : 'داخلی'; ?></span>
                            </td>
                            <td>                                <span style="display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:500;color:#222222;">
                                    <span class="dashicons <?php echo $is_mobile ? 'dashicons-smartphone' : 'dashicons-menu-alt'; ?>" style="font-size:14px;width:14px;height:14px;color:<?php echo $is_mobile ? '#d97706' : '#4f46e5'; ?>;"></span>
                                    <?php echo $is_mobile ? 'موبایل' : 'سایدبار'; ?>
                                </span>
                            </td>
                            <td>                                <span style="display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;<?php echo $has_roles ? 'background:#ecfdf5;color:#065f46;' : 'background:#F1F5F9;color:#6b7280;'; ?>"><?php echo $has_roles ? 'محدود' : 'همه'; ?></span>
                            </td>
                            <td><a href="?page=panex-menus&delete=<?php echo $menu->id; ?>&tab=custom" class="button button-small" style="color:#dc2626;border-color:#fecaca;" onclick="return confirm('حذف شود؟')">حذف</a></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="7" style="text-align:center;padding:32px;color:#9ca3af;">هیچ منوی سفارشی تعریف نشده است. از فرم بالا یک منو اضافه کنید.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php if ($menus): ?>
                <div style="display:flex;gap:8px;margin-top:12px;">
                    <button type="submit" name="save_menu_orders" class="button button-primary">ذخیره ترتیب</button>
                </div>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    public function ajax_load_menus_tab() {
        check_ajax_referer('panex_load_menus_tab', '_wpnonce');
        if (!current_user_can('manage_options')) wp_send_json_error();
        $tab = sanitize_key($_POST['tab']);
        ob_start();
        $this->render_menus_tab_content($tab);
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }

    public function render_notifications_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'list';
        $edit_id = isset($_GET['edit_notif']) ? intval($_GET['edit_notif']) : 0;
        $edit_data = null;
        if ($edit_id) $edit_data = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $edit_id));

        if (isset($_POST['save_notification'])) {
            check_admin_referer('panex_notifications');
            $data = array('title' => sanitize_text_field($_POST['notif_title']), 'content' => wp_kses_post($_POST['notif_content']), 'user_roles' => isset($_POST['notif_roles']) ? maybe_serialize($_POST['notif_roles']) : '', 'user_ids' => sanitize_text_field($_POST['notif_users']));
            if ($edit_id && $edit_data) {
                $wpdb->update($table, $data, array('id' => $edit_id));
                echo '<div class="notice notice-success"><p>اطلاعیه با موفقیت ویرایش شد.</p></div>';
                $edit_data = (object) array_merge((array) $edit_data, $data);
            } else {
                $wpdb->insert($table, $data);
                echo '<div class="notice notice-success"><p>اطلاعیه با موفقیت اضافه شد.</p></div>';
            }
        }
        if (isset($_GET['delete_notif'])) {
            $wpdb->delete($table, array('id' => intval($_GET['delete_notif'])));
            echo '<div class="notice notice-success"><p>اطلاعیه حذف شد.</p></div>';
        }
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                مدیریت اطلاعیه‌ها
            </h1>
            <p style="color:#6b7280;font-size:13px;margin-bottom:20px;">مدیریت اطلاعیه‌های پنل کاربری.</p>

            <nav class="panex-notif-tabs" style="display:flex;gap:4px;margin-bottom:24px;border-bottom:2px solid #e5e7eb;padding-bottom:0;">
                <a href="?page=panex-notifications&tab=list" class="panex-notif-tab <?php echo $active_tab === 'list' ? 'active' : ''; ?>" data-tab="list" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'list' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">همه اطلاعیه‌ها</a>
                <a href="?page=panex-notifications&tab=new" class="panex-notif-tab <?php echo $active_tab === 'new' ? 'active' : ''; ?>" data-tab="new" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'new' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>"><?php echo $edit_data ? 'ویرایش اطلاعیه' : 'اطلاعیه جدید'; ?></a>
            </nav>

            <div id="panex-notif-tab-content">
                <?php $this->render_notifications_tab_content($active_tab); ?>
            </div>
        </div>
        <script>
        var panex_notif_tab_nonce = '<?php echo wp_create_nonce('panex_load_notifications_tab'); ?>';
        </script>
        <?php
    }

    public function render_notifications_tab_content($tab) {
        switch ($tab) {
            case 'list': $this->render_notifications_list_tab(); break;
            case 'new': $this->render_new_notification_tab(); break;
        }
    }

    private function render_new_notification_tab() {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';
        $edit_id = isset($_GET['edit_notif']) ? intval($_GET['edit_notif']) : 0;
        $edit_data = null;
        if ($edit_id) $edit_data = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $edit_id));
        $roles = wp_roles()->get_names();
        $saved_roles = $edit_data ? (maybe_unserialize($edit_data->user_roles) ?: array()) : array();
        $is_editing = $edit_data ? true : false;
        ?>
        <div class="panex-notif-form-wrap">
            <div class="panex-notif-form-header">
                <div class="panex-notif-form-header-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </div>
                <div>
                    <h2><?php echo $is_editing ? 'ویرایش اطلاعیه' : 'اطلاعیه جدید'; ?></h2>
                    <p><?php echo $is_editing ? 'اطلاعیه مورد نظر را ویرایش کنید.' : 'یک اطلاعیه جدید برای کاربران خود ایجاد کنید.'; ?></p>
                </div>
            </div>

            <form method="post" class="panex-notif-form">
                <?php wp_nonce_field('panex_notifications'); ?>

                <div class="panex-notif-form-body">
                    <div class="panex-notif-form-section">
                        <div class="panex-notif-form-section-title">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            محتوای اطلاعیه
                        </div>
                        <div class="panex-notif-form-group">
                            <label class="panex-notif-form-label">عنوان اطلاعیه <span class="panex-notif-required">*</span></label>
                            <input type="text" name="notif_title" required value="<?php echo $edit_data ? esc_attr($edit_data->title) : ''; ?>" class="panex-notif-form-input" placeholder="مثال: اطلاعیه تخفیف ویژه" autofocus>
                        </div>
                        <div class="panex-notif-form-group">
                            <label class="panex-notif-form-label">متن اطلاعیه</label>
                            <div class="panex-notif-textarea-wrap">
                                <textarea name="notif_content" rows="5" class="panex-notif-form-textarea" placeholder="متن اطلاعیه خود را وارد کنید..." oninput="panexCountChars(this)"><?php echo $edit_data ? esc_textarea($edit_data->content) : ''; ?></textarea>
                                <span class="panex-notif-charcount"><span id="panex-char-count">0</span> کاراکتر</span>
                            </div>
                        </div>
                    </div>

                    <div class="panex-notif-form-section">
                        <div class="panex-notif-form-section-title">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            مخاطبان
                        </div>
                        <div class="panex-notif-form-group">
                            <label class="panex-notif-form-label">نمایش برای نقش‌های کاربری</label>
                            <div style="margin-bottom:10px;">
                                <button type="button" class="panex-notif-btn panex-notif-btn-secondary panex-toggle-roles" style="font-size:11px;padding:5px 14px;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                    انتخاب/لغو همه نقش‌ها
                                </button>
                            </div>
                            <div class="panex-notif-role-grid">
                                <?php foreach ($roles as $key => $name): ?>
                                <label class="panex-notif-role-chip <?php echo in_array($key, $saved_roles) ? 'checked' : ''; ?>">
                                    <input type="checkbox" name="notif_roles[]" value="<?php echo esc_attr($key); ?>" class="panex-role-cb" <?php echo in_array($key, $saved_roles) ? 'checked' : ''; ?> onchange="this.parentElement.classList.toggle('checked',this.checked)">
                                    <span class="panex-notif-role-check">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    </span>
                                    <?php echo esc_html($name); ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="panex-notif-form-group">
                            <label class="panex-notif-form-label">آیدی کاربران خاص</label>
                            <input type="text" name="notif_users" class="panex-notif-form-input" placeholder="1, 2, 3" value="<?php echo $edit_data ? esc_attr($edit_data->user_ids) : ''; ?>" dir="ltr">
                            <span class="panex-notif-form-hint">شناسه کاربرانی که این اطلاعیه را مشاهده کنند. برای چند کاربر با کاما جدا کنید.</span>
                        </div>
                    </div>
                </div>

                <div class="panex-notif-form-footer">
                    <div class="panex-notif-form-footer-left">
                        <button type="submit" name="save_notification" class="panex-notif-btn panex-notif-btn-primary panex-notif-btn-lg">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <?php echo $is_editing ? 'بروزرسانی اطلاعیه' : 'ذخیره اطلاعیه'; ?>
                        </button>
                        <?php if ($is_editing): ?>
                            <a href="?page=panex-notifications" class="panex-notif-btn panex-notif-btn-ghost">انصراف</a>
                        <?php endif; ?>
                    </div>
                    <div class="panex-notif-form-footer-right">
                        <a href="?page=panex-notifications&tab=list" class="panex-notif-btn panex-notif-btn-ghost">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                            بازگشت به لیست
                        </a>
                    </div>
                </div>
            </form>
        </div>
        <style>
        .panex-notif-form-wrap { max-width:720px;font-family:Vazirmatn,system-ui,-apple-system,sans-serif; }
        .panex-notif-form-header { display:flex;align-items:center;gap:14px;margin-bottom:24px;padding:20px 24px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-notif-form-header-icon { width:48px;height:48px;background:#eef2ff;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
        .panex-notif-form-header h2 { margin:0;font-size:16px;color:#0f172a; }
        .panex-notif-form-header p { margin:4px 0 0;font-size:12px;color:#6b7280; }
        .panex-notif-form { }
        .panex-notif-form-body { display:flex;flex-direction:column;gap:20px;margin-bottom:24px; }
        .panex-notif-form-section { background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-notif-form-section-title { display:flex;align-items:center;gap:8px;font-size:14px;font-weight:700;color:#0f172a;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid #f1f5f9; }
        .panex-notif-form-group { margin-bottom:16px; }
        .panex-notif-form-group:last-child { margin-bottom:0; }
        .panex-notif-form-label { display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px; }
        .panex-notif-required { color:#dc2626; }
        .panex-notif-form-input { width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;color:#0f172a;background:#fafbfc;transition:all 0.2s;box-sizing:border-box;font-family:inherit; }
        .panex-notif-form-input:focus { outline:none;border-color:#4f46e5;background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,0.1); }
        .panex-notif-form-input::placeholder { color:#b0b8c4; }
        .panex-notif-textarea-wrap { position:relative; }
        .panex-notif-form-textarea { width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;color:#0f172a;background:#fafbfc;transition:all 0.2s;box-sizing:border-box;font-family:inherit;resize:vertical;min-height:100px;line-height:1.7; }
        .panex-notif-form-textarea:focus { outline:none;border-color:#4f46e5;background:#fff;box-shadow:0 0 0 3px rgba(79,70,229,0.1); }
        .panex-notif-form-textarea::placeholder { color:#b0b8c4; }
        .panex-notif-charcount { position:absolute;bottom:10px;left:14px;font-size:10px;color:#b0b8c4;background:#fff;padding:2px 8px;border-radius:4px; }
        .panex-notif-form-hint { display:block;font-size:11px;color:#9ca3af;margin-top:4px; }
        .panex-notif-role-grid { display:flex;flex-wrap:wrap;gap:8px; }
        .panex-notif-role-chip { display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:500;color:#374151;background:#f1f5f9;border:1.5px solid #e2e8f0;cursor:pointer;transition:all 0.15s;user-select:none; }
        .panex-notif-role-chip:hover { background:#e2e8f0; }
        .panex-notif-role-chip.checked { background:#eef2ff;border-color:#4f46e5;color:#4f46e5; }
        .panex-notif-role-chip input { display:none; }
        .panex-notif-role-check { width:16px;height:16px;border-radius:4px;border:1.5px solid #d1d5db;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all 0.15s;background:#fff; }
        .panex-notif-role-chip.checked .panex-notif-role-check { background:#4f46e5;border-color:#4f46e5; }
        .panex-notif-role-check svg { opacity:0;color:#fff;transition:opacity 0.15s; }
        .panex-notif-role-chip.checked .panex-notif-role-check svg { opacity:1; }
        .panex-notif-form-footer { display:flex;align-items:center;justify-content:space-between;padding:20px 24px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-notif-form-footer-left { display:flex;align-items:center;gap:10px; }
        .panex-notif-form-footer-right { display:flex;align-items:center; }
        .panex-notif-btn { display:inline-flex;align-items:center;gap:6px;text-decoration:none;border-radius:10px;font-weight:600;transition:all 0.2s;border:none;cursor:pointer;font-family:inherit; }
        .panex-notif-btn-primary { background:#4f46e5;color:#fff;padding:10px 22px;font-size:13px; }
        .panex-notif-btn-primary:hover { background:#4338ca;color:#fff; }
        .panex-notif-btn-secondary { background:#fff;color:#374151;border:1px solid #e2e8f0;padding:8px 18px;font-size:12px; }
        .panex-notif-btn-secondary:hover { background:#f1f5f9;border-color:#cbd5e1; }
        .panex-notif-btn-ghost { background:transparent;color:#6b7280;padding:8px 14px;font-size:12px; }
        .panex-notif-btn-ghost:hover { color:#374151;background:#f1f5f9;border-radius:10px; }
        .panex-notif-btn-lg { padding:11px 26px;font-size:13px; }
        </style>
        <script>
        function panexCountChars(el) {
            document.getElementById('panex-char-count').textContent = el.value.length;
        }
        document.addEventListener('DOMContentLoaded', function() {
            var ta = document.querySelector('.panex-notif-form-textarea');
            if (ta) panexCountChars(ta);
        });
        </script>
        <?php
    }

    private function render_notifications_list_tab() {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';
        $notifications = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
        $active_count = count(array_filter($notifications, function($n) { return $n->is_active; }));
        $inactive_count = count($notifications) - $active_count;
        ?>
        <div class="panex-notif-list">
            <div class="panex-notif-list-stats">
                <div class="panex-notif-stat-card">
                    <div class="panex-notif-stat-icon" style="background:#eef2ff;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </div>
                    <div>
                        <strong style="font-size:20px;color:#0f172a;display:block;"><?php echo count($notifications); ?></strong>
                        <span style="font-size:12px;color:#6b7280;">کل اطلاعیه‌ها</span>
                    </div>
                </div>
                <div class="panex-notif-stat-card">
                    <div class="panex-notif-stat-icon" style="background:#ecfdf5;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </div>
                    <div>
                        <strong style="font-size:20px;color:#0f172a;display:block;"><?php echo $active_count; ?></strong>
                        <span style="font-size:12px;color:#6b7280;">فعال</span>
                    </div>
                </div>
                <div class="panex-notif-stat-card">
                    <div class="panex-notif-stat-icon" style="background:#fef2f2;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </div>
                    <div>
                        <strong style="font-size:20px;color:#0f172a;display:block;"><?php echo $inactive_count; ?></strong>
                        <span style="font-size:12px;color:#6b7280;">غیرفعال</span>
                    </div>
                </div>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="panex-notif-empty">
                    <div class="panex-notif-empty-icon">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </div>
                    <h3>هنوز اطلاعیه‌ای ثبت نشده</h3>
                    <p>اولین اطلاعیه را برای کاربران خود ارسال کنید.</p>
                    <a href="?page=panex-notifications&tab=new" class="panex-notif-btn panex-notif-btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        ایجاد اطلاعیه جدید
                    </a>
                </div>
            <?php else: ?>
            <div class="panex-notif-table-wrap">
                <div class="panex-notif-toolbar">
                    <div class="panex-notif-search">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" class="panex-notif-filter-input" placeholder="جستجوی اطلاعیه..." oninput="filterNotifications(this.value)">
                    </div>
                    <a href="?page=panex-notifications&tab=new" class="panex-notif-btn panex-notif-btn-primary" style="font-size:12px;padding:7px 16px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        اطلاعیه جدید
                    </a>
                </div>
                <table class="panex-notif-table">
                    <thead>
                        <tr>
                            <th class="col-id">#</th>
                            <th class="col-title">عنوان</th>
                            <th class="col-audience">مخاطب</th>
                            <th class="col-date">تاریخ</th>
                            <th class="col-status">وضعیت</th>
                            <th class="col-actions">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notifications as $i => $n):
                            $has_roles = !empty(maybe_unserialize($n->user_roles));
                            $has_users = !empty($n->user_ids);
                            if ($has_roles && $has_users) {
                                $audience = 'نقش + کاربر';
                                $audience_class = 'role-user';
                            } elseif ($has_roles) {
                                $audience = 'بر اساس نقش';
                                $audience_class = 'role';
                            } elseif ($has_users) {
                                $audience = 'کاربران خاص';
                                $audience_class = 'user';
                            } else {
                                $audience = 'همه کاربران';
                                $audience_class = 'all';
                            }
                        ?>
                        <tr class="panex-notif-row" data-title="<?php echo esc_attr($n->title); ?>">
                            <td class="col-id"><span class="panex-notif-num"><?php echo $i + 1; ?></span></td>
                            <td class="col-title">
                                <div class="panex-notif-title-row">
                                    <span class="panex-notif-bell <?php echo $n->is_active ? 'active' : ''; ?>">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="<?php echo $n->is_active ? '#4f46e5' : '#d1d5db'; ?>" stroke="none"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                    </span>
                                    <strong><?php echo esc_html($n->title); ?></strong>
                                </div>
                                <?php if (!empty($n->content)): ?>
                                <div class="panex-notif-preview"><?php echo esc_html(mb_substr($n->content, 0, 90)); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="col-audience"><span class="panex-notif-audience panex-audience-<?php echo $audience_class; ?>"><?php echo $audience; ?></span></td>
                            <td class="col-date">
                                <span class="panex-notif-date">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <?php echo Panex::format_date_persian($n->created_at); ?>
                                </span>
                            </td>
                            <td class="col-status">
                                <span class="panex-notif-status <?php echo $n->is_active ? 'active' : 'inactive'; ?>">
                                    <span class="panex-notif-dot"></span>
                                    <?php echo $n->is_active ? 'فعال' : 'غیرفعال'; ?>
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="panex-notif-actions">
                                    <a href="?page=panex-notifications&edit_notif=<?php echo $n->id; ?>&tab=new" class="panex-notif-action-btn edit" title="ویرایش">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </a>
                                    <a href="?page=panex-notifications&delete_notif=<?php echo $n->id; ?>&tab=list" class="panex-notif-action-btn delete" onclick="return confirm('حذف شود؟')" title="حذف">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <style>
        .panex-notif-list { font-family:Vazirmatn,system-ui,-apple-system,sans-serif; }
        .panex-notif-list-stats { display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap; }
        .panex-notif-stat-card { display:flex;align-items:center;gap:14px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 20px;flex:1;min-width:150px;box-shadow:0 1px 3px rgba(0,0,0,0.04);transition:box-shadow 0.2s; }
        .panex-notif-stat-card:hover { box-shadow:0 4px 12px rgba(0,0,0,0.06); }
        .panex-notif-stat-icon { width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
        .panex-notif-empty { text-align:center;padding:60px 20px;background:#fff;border:1px solid #e5e7eb;border-radius:16px; }
        .panex-notif-empty-icon { margin-bottom:16px; }
        .panex-notif-empty h3 { margin:0 0 6px;font-size:16px;color:#0f172a; }
        .panex-notif-empty p { margin:0 0 20px;font-size:13px;color:#6b7280; }
        .panex-notif-btn { display:inline-flex;align-items:center;gap:6px;text-decoration:none;border-radius:10px;font-weight:600;transition:all 0.2s;border:none;cursor:pointer; }
        .panex-notif-btn-primary { background:#4f46e5;color:#fff;padding:10px 22px;font-size:13px; }
        .panex-notif-btn-primary:hover { background:#4338ca;color:#fff; }
        .panex-notif-table-wrap { background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-notif-toolbar { display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb;background:#fafbfc; }
        .panex-notif-search { display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:6px 12px;width:260px; }
        .panex-notif-search input { border:none;outline:none;font-size:13px;width:100%;background:transparent;font-family:inherit; }
        .panex-notif-search input:focus { outline:none; }
        .panex-notif-table { width:100%;border-collapse:collapse; }
        .panex-notif-table th { padding:12px 16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:#6b7280;background:#f8fafc;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap; }
        .panex-notif-table td { padding:14px 16px;font-size:13px;color:#374151;border-bottom:1px solid #f1f5f9;vertical-align:middle; }
        .panex-notif-table tbody tr:hover { background:#f8faff; }
        .panex-notif-table tbody tr:last-child td { border-bottom:none; }
        .panex-notif-num { font-weight:700;color:#cbd5e1;font-size:12px; }
        .panex-notif-title-row { display:flex;align-items:center;gap:8px; }
        .panex-notif-title-row strong { font-size:13px;color:#0f172a; }
        .panex-notif-bell { display:flex;align-items:center;flex-shrink:0; }
        .panex-notif-bell.active svg { animation:panexBellRing 2s ease infinite; }
        @keyframes panexBellRing { 0%,100%{transform:rotate(0)}10%{transform:rotate(15deg)}20%{transform:rotate(-15deg)}30%{transform:rotate(10deg)}40%{transform:rotate(-10deg)}50%,100%{transform:rotate(0)} }
        .panex-notif-preview { font-size:11px;color:#94a3b8;margin-top:3px;max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
        .panex-notif-audience { display:inline-flex;align-items:center;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:600;letter-spacing:0.2px;gap:5px; }
        .panex-audience-all { background:#f0f9ff;color:#0369a1; }
        .panex-audience-role { background:#ecfdf5;color:#065f46; }
        .panex-audience-user { background:#fffbeb;color:#92400e; }
        .panex-audience-role-user { background:#fef2f2;color:#991b1b; }
        .panex-notif-date { display:inline-flex;align-items:center;gap:5px;font-size:12px;color:#6b7280;white-space:nowrap; }
        .panex-notif-status { display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700; }
        .panex-notif-status.active { background:#ecfdf5;color:#065f46; }
        .panex-notif-status.inactive { background:#fef2f2;color:#991b1b; }
        .panex-notif-dot { width:6px;height:6px;border-radius:50%;display:inline-block; }
        .panex-notif-status.active .panex-notif-dot { background:#059669;box-shadow:0 0 6px rgba(5,150,105,0.4); }
        .panex-notif-status.inactive .panex-notif-dot { background:#dc2626; }
        .panex-notif-actions { display:flex;gap:4px; }
        .panex-notif-action-btn { display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;color:#6b7280;text-decoration:none;transition:all 0.15s; }
        .panex-notif-action-btn.edit:hover { background:#eef2ff;color:#4f46e5; }
        .panex-notif-action-btn.delete:hover { background:#fef2f2;color:#dc2626; }
        .col-id { width:45px; }
        .col-audience { width:150px; }
        .col-date { width:150px; }
        .col-status { width:85px; }
        .col-actions { width:80px; }
        </style>
        <script>
        function filterNotifications(q) {
            q = q.trim().toLowerCase();
            document.querySelectorAll('.panex-notif-row').forEach(function(row) {
                var title = (row.getAttribute('data-title') || '').toLowerCase();
                row.style.display = !q || title.indexOf(q) !== -1 ? '' : 'none';
            });
        }
        </script>
        <?php
    }

    public function ajax_load_notifications_tab() {
        check_ajax_referer('panex_load_notifications_tab', '_wpnonce');
        if (!current_user_can('manage_options')) wp_send_json_error();
        $tab = sanitize_key($_POST['tab']);
        ob_start();
        $this->render_notifications_tab_content($tab);
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }

    public function get_default_registration_fields() {
        return array(
            'first_name' => array('id' => 'first_name', 'label' => 'نام', 'type' => 'text', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
            'last_name' => array('id' => 'last_name', 'label' => 'نام خانوادگی', 'type' => 'text', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
            'username' => array('id' => 'username', 'label' => 'نام کاربری', 'type' => 'text', 'width' => 'full', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
            'email' => array('id' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'width' => 'full', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
            'phone' => array('id' => 'phone', 'label' => 'شماره موبایل', 'type' => 'tel', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
            'password' => array('id' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
            'password_confirm' => array('id' => 'password_confirm', 'label' => 'تکرار رمز', 'type' => 'password', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
            'display_name' => array('id' => 'display_name', 'label' => 'نام نمایشی', 'type' => 'text', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => false, 'show_profile' => true, 'options' => ''),
            'description' => array('id' => 'description', 'label' => 'درباره من', 'type' => 'textarea', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => false, 'show_profile' => true, 'options' => ''),
        );
    }

    public function render_fields_page() {
        $fields = get_option('panex_registration_fields');
        if (!$fields) {
            $fields = $this->get_default_registration_fields();
            $custom_fields = get_option('panex_custom_fields', array());
            if (!empty($custom_fields)) {
                foreach ($custom_fields as $cf) {
                    $id = sanitize_title($cf['label']);
                    $fields[$id] = array(
                        'id' => $id,
                        'label' => $cf['label'],
                        'type' => $cf['type'],
                        'width' => 'full',
                        'required' => !empty($cf['required']),
                        'enabled' => true,
                        'builtin' => false,
                        'show_register' => true,
                        'show_profile' => true,
                        'options' => isset($cf['options']) ? $cf['options'] : '',
                    );
                }
            }
            update_option('panex_registration_fields', $fields);
        }

        if (isset($_POST['reset_default_fields'])) {
            $defaults = $this->get_default_registration_fields();
            $custom_fields = array_filter($fields, function($f) { return empty($f['builtin']); });
            $fields = $defaults;
            foreach ($custom_fields as $cf) {
                $fields[$cf['id']] = $cf;
            }
            update_option('panex_registration_fields', $fields);
            echo '<div class="notice notice-success"><p>فیلدهای پیش‌فرض بازنشانی شدند. فیلدهای سفارشی حفظ شدند.</p></div>';
        }

        if (isset($_POST['save_fields'])) {
            check_admin_referer('panex_fields_save');
            $order = isset($_POST['field_order']) ? array_map('sanitize_key', $_POST['field_order']) : array();
            $labels = isset($_POST['field_label']) ? $_POST['field_label'] : array();
            $widths = isset($_POST['field_width']) ? $_POST['field_width'] : array();
            $types = isset($_POST['field_type']) ? $_POST['field_type'] : array();
            $options = isset($_POST['field_options']) ? $_POST['field_options'] : array();
            $enabled = isset($_POST['field_enabled']) ? $_POST['field_enabled'] : array();
            $required = isset($_POST['field_required']) ? $_POST['field_required'] : array();
            $show_register = isset($_POST['field_show_register']) ? $_POST['field_show_register'] : array();
            $show_profile = isset($_POST['field_show_profile']) ? $_POST['field_show_profile'] : array();
            $delete = isset($_POST['field_delete']) ? $_POST['field_delete'] : array();

            $new_fields = array();
            foreach ($order as $id) {
                if (!empty($delete[$id])) continue;
                $label = isset($labels[$id]) ? sanitize_text_field($labels[$id]) : '';
                if (!$label) continue;
                $width = isset($widths[$id]) && $widths[$id] === 'half' ? 'half' : 'full';
                $type = isset($types[$id]) ? sanitize_key($types[$id]) : 'text';
                $opts = isset($options[$id]) ? sanitize_text_field($options[$id]) : '';

                // For built-in fields, preserve original type
                $old = null;
                foreach ($fields as $f) {
                    if ($f['id'] === $id) { $old = $f; break; }
                }

                $new_fields[$id] = array(
                    'id' => $id,
                    'label' => $label,
                    'type' => ($old && !empty($old['builtin'])) ? $old['type'] : $type,
                    'width' => $width,
                    'required' => !empty($required[$id]),
                    'enabled' => !empty($enabled[$id]),
                    'builtin' => $old && !empty($old['builtin']),
                    'show_register' => !empty($show_register[$id]),
                    'show_profile' => !empty($show_profile[$id]),
                    'options' => $opts,
                );
            }
            update_option('panex_registration_fields', $new_fields);
            $fields = $new_fields;
            echo '<div class="notice notice-success"><p>فیلدها با موفقیت ذخیره شدند.</p></div>';
        }

        $field_types = array('text' => 'متن', 'textarea' => 'متن بلند', 'number' => 'عدد', 'email' => 'ایمیل', 'tel' => 'تلفن', 'date' => 'تاریخ', 'password' => 'رمز', 'select' => 'انتخابی', 'radio' => 'رادیویی', 'checkbox' => 'چک باکس', 'file' => 'فایل', 'url' => 'لینک');
        $width_opts = array('full' => 'کامل', 'half' => 'نصف');
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> مدیریت فیلدهای ثبت نام</h1>
            <p style="font-size:13px;color:#6b7280;margin:-12px 0 20px;">فیلدهای فرم ثبت نام و پروفایل را مدیریت کنید. با دکمه‌های بالا/پایین ترتیب را تغییر دهید.</p>
            <div class="panex-form">
                <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> لیست فیلدها</h2>
                <form method="post">
                    <?php wp_nonce_field('panex_fields_save'); ?>
                    <table class="wp-list-table widefat fixed striped" style="border-radius:8px;overflow:hidden;">
                        <thead>
                            <tr>
                                <th style="width:30px;">#</th>
                                <th style="width:60px;">جابجایی</th>
                                <th style="width:40px;">فعال</th>
                                <th style="width:140px;">عنوان</th>
                                <th style="width:90px;">نوع</th>
                                <th style="width:80px;">عرض</th>
                                <th style="width:50px;">ضروری</th>
                                <th style="width:60px;">ثبت نام</th>
                                <th style="width:60px;">پروفایل</th>
                                <th style="width:50px;">حذف</th>
                            </tr>
                        </thead>
                        <tbody id="panex-fields-tbody">
                        <?php $i = 0; foreach ($fields as $f): $i++; $id = $f['id']; ?>
                            <tr class="panex-field-row" data-id="<?php echo esc_attr($id); ?>">
                                <td style="text-align:center;font-weight:700;color:#9ca3af;" class="pnx-field-num"><?php echo $i; ?></td>
                                <td style="white-space:nowrap;text-align:center;">
                                    <button type="button" class="button button-small pnx-field-up" <?php echo $i === 1 ? 'disabled' : ''; ?> title="بالا">&uarr;</button>
                                    <button type="button" class="button button-small pnx-field-down" <?php echo $i === count($fields) ? 'disabled' : ''; ?> title="پایین">&darr;</button>
                                </td>
                                <td style="text-align:center;"><input type="checkbox" name="field_enabled[<?php echo esc_attr($id); ?>]" value="1" <?php checked($f['enabled']); ?>></td>
                                <td>
                                    <input type="hidden" name="field_order[]" value="<?php echo esc_attr($id); ?>">
                                    <input type="text" name="field_label[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr($f['label']); ?>" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:6px 8px;font-size:12px;" placeholder="عنوان فیلد">
                                </td>
                                <td>
                                    <?php if (!empty($f['builtin'])): ?>
                                        <span style="display:inline-block;background:#eef2ff;color:#4f46e5;padding:3px 8px;border-radius:4px;font-size:11px;"><?php echo isset($field_types[$f['type']]) ? $field_types[$f['type']] : $f['type']; ?></span>
                                        <input type="hidden" name="field_type[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr($f['type']); ?>">
                                    <?php else: ?>
                                        <select name="field_type[<?php echo esc_attr($id); ?>]" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:5px 6px;font-size:11px;">
                                            <?php foreach ($field_types as $vk => $vl): ?>
                                                <option value="<?php echo $vk; ?>" <?php selected($f['type'], $vk); ?>><?php echo $vl; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="field_options[<?php echo esc_attr($id); ?>]" value="<?php echo esc_attr($f['options'] ?? ''); ?>" placeholder="گزینه‌ها (با کاما)" style="width:100%;border:1px solid #E5E5E5;border-radius:4px;padding:3px 6px;font-size:10px;margin-top:4px;">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <select name="field_width[<?php echo esc_attr($id); ?>]" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:5px 6px;font-size:11px;">
                                        <?php foreach ($width_opts as $vk => $vl): ?>
                                            <option value="<?php echo $vk; ?>" <?php selected($f['width'], $vk); ?>><?php echo $vl; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td style="text-align:center;"><input type="checkbox" name="field_required[<?php echo esc_attr($id); ?>]" value="1" <?php checked($f['required']); ?>></td>
                                <td style="text-align:center;"><input type="checkbox" name="field_show_register[<?php echo esc_attr($id); ?>]" value="1" <?php checked(!empty($f['show_register'])); ?>></td>
                                <td style="text-align:center;"><input type="checkbox" name="field_show_profile[<?php echo esc_attr($id); ?>]" value="1" <?php checked(!empty($f['show_profile'])); ?>></td>
                                <td style="text-align:center;">
                                    <button type="button" class="button button-small pnx-field-delete" style="color:#ef4444;border-color:#fecaca;" title="حذف فیلد">✕</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="display:flex;gap:10px;padding:12px 24px;align-items:center;border-top:1px solid #f1f5f9;background:#F1F5F9;">
                        <button type="button" class="button" id="panex-add-field-btn" style="display:flex;align-items:center;gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            افزودن فیلد جدید
                        </button>
                        <button type="submit" name="save_fields" class="button button-primary" style="display:flex;align-items:center;gap:6px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            ذخیره فیلدها
                        </button>
                        <button type="submit" name="reset_default_fields" class="button" style="color:#dc2626;border-color:#fecaca;margin-right:auto;" onclick="return confirm('فیلدهای پیش‌فرض بازنشانی میشوند. فیلدهای سفارشی شما باقی می‌مانند. ادامه می‌دهید؟')">
                            بازنشانی فیلدهای پیش‌فرض
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        jQuery(function($) {
            var fieldTypes = <?php echo json_encode($field_types, JSON_UNESCAPED_UNICODE); ?>;
            var widthOpts = <?php echo json_encode($width_opts, JSON_UNESCAPED_UNICODE); ?>;
            var counter = Date.now();

            function renumberRows() {
                $('#panex-fields-tbody .panex-field-row').each(function(i) {
                    $(this).find('.pnx-field-num').text(i + 1);
                    var rows = $('#panex-fields-tbody .panex-field-row');
                    $(this).find('.pnx-field-up').prop('disabled', i === 0);
                    $(this).find('.pnx-field-down').prop('disabled', i === rows.length - 1);
                });
            }

            $(document).on('click', '.pnx-field-up', function() {
                var row = $(this).closest('tr');
                var prev = row.prev();
                if (prev.length) { row.insertBefore(prev); renumberRows(); }
            });
            $(document).on('click', '.pnx-field-down', function() {
                var row = $(this).closest('tr');
                var next = row.next();
                if (next.length) { row.insertAfter(next); renumberRows(); }
            });

            $(document).on('click', '.pnx-field-delete', function() {
                var row = $(this).closest('tr');
                var id = row.data('id');
                if (row.find('input[name^=\"field_delete[\"]').length === 0) {
                    row.append('<input type="hidden" name="field_delete[' + id + ']" value="1">');
                }
                row.css({ opacity: '0.4', background: '#fef2f2' });
                row.find('input, select, button').not('.pnx-field-delete').prop('disabled', true);
                $(this).text('✓').prop('disabled', true).css({ color: '#059669', borderColor: '#a7f3d0' });
            });

            $('#panex-add-field-btn').on('click', function() {
                var id = 'new_' + (counter++);
                var tr = $(
                    '<tr class="panex-field-row" data-id="' + id + '">' +
                        '<td style="text-align:center;font-weight:700;color:#9ca3af;" class="pnx-field-num">&nbsp;</td>' +
                        '<td style="white-space:nowrap;text-align:center;">' +
                            '<button type="button" class="button button-small pnx-field-up">&uarr;</button>' +
                            '<button type="button" class="button button-small pnx-field-down">&darr;</button>' +
                        '</td>' +
                        '<td style="text-align:center;"><input type="checkbox" name="field_enabled[' + id + ']" value="1" checked></td>' +
                        '<td><input type="hidden" name="field_order[]" value="' + id + '"><input type="text" name="field_label[' + id + ']" value="" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:6px 8px;font-size:12px;" placeholder="عنوان فیلد"></td>' +
                        '<td>' +
                            '<select name="field_type[' + id + ']" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:5px 6px;font-size:11px;">' +
                                Object.keys(fieldTypes).map(function(k) { return '<option value="' + k + '">' + fieldTypes[k] + '</option>'; }).join('') +
                            '</select>' +
                            '<input type="text" name="field_options[' + id + ']" value="" placeholder="گزینه‌ها (با کاما)" style="width:100%;border:1px solid #E5E5E5;border-radius:4px;padding:3px 6px;font-size:10px;margin-top:4px;">' +
                        '</td>' +
                        '<td>' +
                            '<select name="field_width[' + id + ']" style="width:100%;border:1px solid #E5E5E5;border-radius:6px;padding:5px 6px;font-size:11px;">' +
                                Object.keys(widthOpts).map(function(k) { return '<option value="' + k + '">' + widthOpts[k] + '</option>'; }).join('') +
                            '</select>' +
                        '</td>' +
                        '<td style="text-align:center;"><input type="checkbox" name="field_required[' + id + ']" value="1"></td>' +
                        '<td style="text-align:center;"><input type="checkbox" name="field_show_register[' + id + ']" value="1" checked></td>' +
                        '<td style="text-align:center;"><input type="checkbox" name="field_show_profile[' + id + ']" value="1" checked></td>' +
                        '<td style="text-align:center;"><button type="button" class="button button-small pnx-field-delete" style="color:#ef4444;border-color:#fecaca;" title="حذف فیلد">✕</button></td>' +
                    '</tr>'
                );
                $('#panex-fields-tbody').append(tr);
                renumberRows();
            });
        });
        </script>
        <?php
    }

    public function render_tickets_page() {
        global $wpdb;
        $tickets_table = $wpdb->prefix . 'panex_tickets';
        $action = isset($_GET['ticket_action']) ? $_GET['ticket_action'] : 'list';
        $ticket_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

        if ($action === 'view' && $ticket_id) {
            $ticket = $wpdb->get_row($wpdb->prepare("SELECT t.*, u.display_name, u.user_email FROM $tickets_table t LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID WHERE t.id = %d", $ticket_id));
            if (!$ticket) { echo '<div class="notice notice-error"><p>تیکت یافت نشد.</p></div>'; return; }

            if (isset($_POST['admin_reply'])) {
                check_admin_referer('panex_ticket_reply');
                $message = sanitize_textarea_field($_POST['reply_message']);
                if ($message) {
                    $wpdb->insert($wpdb->prefix . 'panex_ticket_replies', array('ticket_id' => $ticket_id, 'user_id' => get_current_user_id(), 'message' => $message));
                    $wpdb->update($tickets_table, array('status' => 'answered', 'last_reply_at' => current_time('mysql')), array('id' => $ticket_id));
                    echo '<div class="notice notice-success"><p>پاسخ با موفقیت ثبت شد.</p></div>';
                    $user = get_userdata($ticket->user_id);
                    if ($user) wp_mail($user->user_email, 'پاسخ به تیکت: ' . $ticket->title, "سلام {$user->display_name},\n\nبه تیکت شما با عنوان «{$ticket->title}» پاسخ داده شد.\n\n" . Panex::get_panel_url() . '?tab=support');
                }
            }

            if (isset($_POST['change_status'])) {
                check_admin_referer('panex_ticket_status');
                $wpdb->update($tickets_table, array('status' => sanitize_text_field($_POST['ticket_status'])), array('id' => $ticket_id));
                echo '<div class="notice notice-success"><p>وضعیت تیکت تغییر یافت.</p></div>';
            }

            $replies = $wpdb->get_results($wpdb->prepare("SELECT r.*, u.display_name, u.user_email FROM {$wpdb->prefix}panex_ticket_replies r LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID WHERE r.ticket_id = %d ORDER BY r.created_at ASC", $ticket_id));
            $statuses = array('open' => 'باز', 'in_progress' => 'در حال بررسی', 'answered' => 'پاسخ داده شده', 'closed' => 'بسته شده');
            ?>
            <div class="wrap panex-admin-wrap">
                <div class="panex-view-header">
                    <a href="?page=panex-tickets" class="panex-view-back">&rarr; بازگشت</a>
                    <h1 style="margin:0;">تیکت #<?php echo $ticket_id; ?>: <?php echo esc_html($ticket->title); ?></h1>
                </div>
                <div class="panex-view-meta">
                    <span><span class="panex-view-meta-label">کاربر</span><strong><?php echo esc_html($ticket->display_name); ?></strong></span>
                    <span><span class="panex-view-meta-label">وضعیت</span><strong><?php $vm = $statuses[$ticket->status] ?? $ticket->status; ?><span class="panex-view-status-dot" style="--dot-color:<?php echo $ticket->status === 'open' ? '#dc2626' : ($ticket->status === 'in_progress' ? '#d97706' : ($ticket->status === 'answered' ? '#059669' : '#94a3b8')); ?>"></span><?php echo esc_html($vm); ?></strong></span>
                    <span><span class="panex-view-meta-label">اولویت</span><strong><?php $pl = array('low'=>'کم','normal'=>'معمولی','high'=>'زیاد','urgent'=>'فوری'); echo esc_html($pl[$ticket->priority] ?? $ticket->priority); ?></strong></span>
                    <span><span class="panex-view-meta-label">دپارتمان</span><strong><?php $dl = array('general'=>'عمومی','technical'=>'فنی','financial'=>'مالی','support'=>'پشتیبانی','products'=>'محصولات'); echo esc_html($dl[$ticket->department] ?? $ticket->department); ?></strong></span>
                    <span><span class="panex-view-meta-label">تاریخ ایجاد</span><strong><?php echo Panex::format_date_persian($ticket->created_at); ?></strong></span>
                </div>
                <div class="panex-view-grid">
                    <div class="panex-view-replies">
                        <?php foreach ($replies as $r): $is_admin = user_can($r->user_id, 'manage_options'); ?>
                        <div class="panex-view-msg <?php echo $is_admin ? 'admin' : ''; ?>">
                            <div class="panex-view-msg-hdr">
                                <span class="panex-view-msg-author"><?php echo $is_admin ? 'مدیریت' : esc_html($r->display_name); ?></span>
                                <span class="panex-view-msg-time"><?php echo Panex::format_date_persian($r->created_at); ?></span>
                            </div>
                            <div class="panex-view-msg-body"><?php echo esc_html($r->message); ?></div>
                            <?php if ($r->attachments): $files = maybe_unserialize($r->attachments); if (!empty($files)): ?>
                            <div class="panex-view-attachments">
                                <?php foreach ($files as $f): ?>
                                <a href="<?php echo esc_url($f['url']); ?>" target="_blank" class="panex-view-file">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L18 2a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="12" y2="14"/></svg>
                                    <?php echo esc_html($f['name']); ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($ticket->status !== 'closed'): ?>
                        <form method="post" class="panex-view-reply-form">
                            <h3>ارسال پاسخ</h3>
                            <textarea name="reply_message" rows="5" placeholder="متن پاسخ خود را بنویسید..." required></textarea>
                            <?php wp_nonce_field('panex_ticket_reply'); ?>
                            <button type="submit" name="admin_reply" class="panex-view-submit">ارسال پاسخ</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <div class="panex-view-sidebar">
                        <div class="panex-view-card">
                            <h3>تغییر وضعیت</h3>
                            <form method="post">
                                <select name="ticket_status" class="panex-view-select">
                                    <?php foreach ($statuses as $k => $v): ?>
                                    <option value="<?php echo $k; ?>" <?php selected($ticket->status, $k); ?>><?php echo $v; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php wp_nonce_field('panex_ticket_status'); ?>
                                <button type="submit" name="change_status" class="panex-view-btn">اعمال تغییر</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <style>
            .panex-view-header { display:flex;align-items:center;gap:12px;margin-bottom:20px; }
            .panex-view-back { display:inline-flex;align-items:center;gap:4px;padding:7px 16px;border-radius:10px;background:#fff;border:1px solid #e2e8f0;color:#374151;text-decoration:none;font-size:13px;font-weight:600;transition:all 0.2s; }
            .panex-view-back:hover { background:#f1f5f9;border-color:#cbd5e1; }
            .panex-view-meta { display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;padding:16px 20px;background:#fff;border:1px solid #e5e7eb;border-radius:12px; }
            .panex-view-meta > span { display:flex;align-items:center;gap:6px;background:#f8fafc;padding:6px 14px;border-radius:8px;font-size:12px; }
            .panex-view-meta-label { color:#9ca3af;font-size:11px; }
            .panex-view-meta strong { font-size:12px;color:#0f172a; }
            .panex-view-status-dot { width:8px;height:8px;border-radius:50%;display:inline-block;background:var(--dot-color); }
            .panex-view-grid { display:grid;grid-template-columns:2fr 1fr;gap:20px; }
            .panex-view-msg { background:#f8fafc;border:1px solid #e5e7eb;border-radius:14px;padding:18px;margin-bottom:14px;text-align:right; }
            .panex-view-msg.admin { background:#eef2ff;border-color:#c7d2fe;text-align:left; }
            .panex-view-msg-hdr { display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:12px;color:#9ca3af; }
            .panex-view-msg-author { font-weight:700;color:#0f172a;font-size:13px; }
            .panex-view-msg-time { font-size:11px; }
            .panex-view-msg-body { font-size:13px;line-height:1.8;white-space:pre-wrap;color:#334155; }
            .panex-view-attachments { display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb; }
            .panex-view-file { display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;background:#fff;border:1px solid #e2e8f0;font-size:11px;text-decoration:none;color:#4f46e5;transition:all 0.15s; }
            .panex-view-file:hover { border-color:#a5b4fc;background:#f8faff; }
            .panex-view-reply-form { background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px;margin-top:16px; }
            .panex-view-reply-form h3 { margin:0 0 12px;font-size:14px;color:#0f172a; }
            .panex-view-reply-form textarea { width:100%;min-height:100px;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font-size:13px;font-family:inherit;resize:vertical;box-sizing:border-box;outline:none;transition:border-color 0.15s; }
            .panex-view-reply-form textarea:focus { border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,0.1); }
            .panex-view-submit { display:inline-flex;align-items:center;gap:6px;margin-top:10px;padding:9px 24px;border:none;border-radius:10px;background:#4f46e5;color:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:background 0.15s;font-family:inherit; }
            .panex-view-submit:hover { background:#4338ca; }
            .panex-view-sidebar { display:flex;flex-direction:column;gap:14px; }
            .panex-view-card { background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px; }
            .panex-view-card h3 { margin:0 0 14px;font-size:14px;color:#0f172a; }
            .panex-view-select { width:100%;padding:9px 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;background:#fff;font-family:inherit;outline:none;margin-bottom:10px;box-sizing:border-box; }
            .panex-view-select:focus { border-color:#4f46e5; }
            .panex-view-btn { display:block;width:100%;padding:9px 16px;border:none;border-radius:10px;background:#f1f5f9;color:#374151;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;font-family:inherit; }
            .panex-view-btn:hover { background:#e2e8f0; }
            @media screen and (max-width:782px) {
                .panex-view-grid { grid-template-columns:1fr; }
                .panex-view-meta > span { flex:1;min-width:120px; }
                .panex-view-header { flex-direction:column;align-items:flex-start; }
            }
            </style>
            <?php return;
        }

        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM $tickets_table");
        $offset = ($current_page - 1) * $per_page;
        $tickets = $wpdb->get_results($wpdb->prepare(
            "SELECT t.*, u.display_name FROM $tickets_table t LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID ORDER BY t.updated_at DESC LIMIT %d OFFSET %d",
            $per_page, $offset
        ));
        $statuses = array('open' => 'باز', 'in_progress' => 'در حال بررسی', 'answered' => 'پاسخ داده شده', 'closed' => 'بسته شده');
        $priority_labels = array('low' => 'کم', 'normal' => 'عادی', 'high' => 'زیاد', 'urgent' => 'فوری');
        $dept_labels = array('general' => 'عمومی', 'technical' => 'فنی', 'financial' => 'مالی', 'support' => 'پشتیبانی', 'products' => 'محصولات');
        $status_filter = isset($_GET['filter_status']) ? sanitize_key($_GET['filter_status']) : '';
        if ($status_filter && $status_filter !== 'all' && is_array($tickets)) {
            $tickets = array_filter($tickets, function($t) use ($status_filter) { return $t->status === $status_filter; });
        }
        if (!is_array($tickets)) $tickets = array();
        $total_pages = ceil($total / $per_page);

        // Helper arrays for badges (used inline below)
        $priority_map = array(
            'low' => ['bg'=>'#f0fdf4','c'=>'#166534','icon'=>'<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/></svg>'],
            'normal' => ['bg'=>'#fffbeb','c'=>'#92400e','icon'=>'<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>'],
            'high' => ['bg'=>'#fef2f2','c'=>'#991b1b','icon'=>'<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>'],
            'urgent' => ['bg'=>'#fef2f2','c'=>'#dc2626','icon'=>'<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'],
        );
        $dept_map = array('general' => ['bg'=>'#f0f9ff','c'=>'#0369a1'],'technical' => ['bg'=>'#ecfdf5','c'=>'#065f46'],'financial' => ['bg'=>'#fffbeb','c'=>'#92400e'],'support' => ['bg'=>'#fef2f2','c'=>'#991b1b'],'products' => ['bg'=>'#f5f3ff','c'=>'#6d28d9']);
        $status_badge_map = array(
            'open' => ['bg'=>'#fef2f2','c'=>'#dc2626','dot'=>'#dc2626'],
            'in_progress' => ['bg'=>'#fffbeb','c'=>'#d97706','dot'=>'#d97706'],
            'answered' => ['bg'=>'#ecfdf5','c'=>'#059669','dot'=>'#059669'],
            'closed' => ['bg'=>'#f1f5f9','c'=>'#64748b','dot'=>'#94a3b8'],
        );
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="margin-bottom:10px;">مدیریت تیکت‌ها</h1>
            <div class="panex-tickets-page">
            <div class="panex-tickets-stats">
                <?php
                $counts = array('all' => $total, 'open' => 0, 'in_progress' => 0, 'answered' => 0, 'closed' => 0);
                if ($total) {
                    $status_counts = $wpdb->get_results("SELECT status, COUNT(*) as cnt FROM $tickets_table GROUP BY status", ARRAY_A);
                    if (is_array($status_counts)) {
                        foreach ($status_counts as $row) {
                            if (isset($counts[$row['status']])) {
                                $counts[$row['status']] = (int)$row['cnt'];
                            }
                        }
                    }
                }
                $stat_icons = array(
                    'all' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
                    'open' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                    'in_progress' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                    'answered' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
                    'closed' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
                );
                $stat_bgs = array('all'=>'#eef2ff','open'=>'#fef2f2','in_progress'=>'#fffbeb','answered'=>'#ecfdf5','closed'=>'#f1f5f9');
                $stat_colors = array('all'=>'#4f46e5','open'=>'#dc2626','in_progress'=>'#d97706','answered'=>'#059669','closed'=>'#64748b');
                foreach ($counts as $k => $cnt):
                    $active = (!$status_filter && $k === 'all') || $status_filter === $k;
                ?>
                <a href="?page=panex-tickets<?php echo $k !== 'all' ? '&filter_status='.$k : ''; ?>" class="panex-ticket-stat <?php echo $active ? 'active' : ''; ?>" style="--stat-bg:<?php echo $stat_bgs[$k]; ?>;--stat-color:<?php echo $stat_colors[$k]; ?>;">
                    <span class="panex-ticket-stat-icon"><?php echo $stat_icons[$k]; ?></span>
                    <div>
                        <strong><?php echo (int)$cnt; ?></strong>
                        <span><?php echo $k === 'all' ? 'کل' : ($statuses[$k] ?? $k); ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($tickets)): ?>
            <div class="panex-tickets-empty">
                <div class="panex-tickets-empty-icon">
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
                <h3><?php echo $status_filter ? 'تیکتی با این وضعیت وجود ندارد' : 'هنوز تیکتی ثبت نشده'; ?></h3>
                <p><?php echo $status_filter ? 'همه تیکت‌های با وضعیت «'.$statuses[$status_filter].'» نمایش داده می‌شوند.' : 'تیکت‌ها از سمت کاربران در پنل ثبت می‌شوند.'; ?></p>
                <?php if ($status_filter): ?>
                <a href="?page=panex-tickets" class="panex-ticket-btn panex-ticket-btn-secondary">مشاهده همه تیکت‌ها</a>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="panex-tickets-table-wrap">
                <div class="panex-tickets-toolbar">
                    <div class="panex-tickets-search">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" class="panex-tickets-filter-input" placeholder="جستجوی تیکت..." oninput="filterTickets(this.value)">
                    </div>
                    <span class="panex-tickets-count"><?php echo count($tickets); ?> تیکت</span>
                </div>
                <table class="panex-tickets-table">
                    <thead>
                        <tr>
                            <th class="tcol-id">#</th>
                            <th class="tcol-title">عنوان</th>
                            <th class="tcol-user">کاربر</th>
                            <th class="tcol-dept">دپارتمان</th>
                            <th class="tcol-priority">اولویت</th>
                            <th class="tcol-status">وضعیت</th>
                            <th class="tcol-date">آخرین فعالیت</th>
                            <th class="tcol-actions">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $t): ?>
                        <tr class="panex-ticket-row" data-title="<?php echo esc_attr($t->title); ?>">
                            <td class="tcol-id"><span class="panex-ticket-num">#<?php echo $t->id; ?></span></td>
                            <td class="tcol-title">
                                <strong><?php echo esc_html($t->title); ?></strong>
                                <?php if ($t->display_name): ?>
                                <div class="panex-ticket-meta"><?php echo Panex::format_date_persian($t->last_reply_at ?: $t->created_at); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="tcol-user">
                                <div class="panex-ticket-user">
                                    <span class="panex-ticket-avatar"><?php echo $t->display_name ? (function_exists('mb_substr') ? mb_substr($t->display_name, 0, 1) : $t->display_name[0]) : '?'; ?></span>
                                    <span><?php echo esc_html($t->display_name ?: '—'); ?></span>
                                </div>
                            </td>
                            <td class="tcol-dept"><?php $dm = $dept_map[$t->department] ?? $dept_map['general']; $dl = $dept_labels[$t->department] ?? $t->department; ?><span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:<?php echo $dm['bg']; ?>;color:<?php echo $dm['c']; ?>;"><?php echo $dl; ?></span></td>
                            <td class="tcol-priority"><?php $pm = $priority_map[$t->priority] ?? $priority_map['normal']; $pl = $priority_labels[$t->priority] ?? $t->priority; ?><span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:<?php echo $pm['bg']; ?>;color:<?php echo $pm['c']; ?>;"><?php echo $pm['icon']; ?> <?php echo $pl; ?></span></td>
                            <td class="tcol-status"><?php $sm = $status_badge_map[$t->status] ?? $status_badge_map['open']; $sl = $statuses[$t->status] ?? $t->status; ?><span style="display:inline-flex;align-items:center;gap:5px;padding:3px 12px;border-radius:20px;font-size:11px;font-weight:700;background:<?php echo $sm['bg']; ?>;color:<?php echo $sm['c']; ?>;"><span style="width:6px;height:6px;border-radius:50%;background:<?php echo $sm['dot']; ?>;display:inline-block;"></span><?php echo $sl; ?></span></td>
                            <td class="tcol-date">
                                <span class="panex-ticket-date">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <?php echo Panex::format_date_persian($t->last_reply_at ?: $t->created_at); ?>
                                </span>
                            </td>
                            <td class="tcol-actions">
                                <a href="?page=panex-tickets&ticket_action=view&id=<?php echo $t->id; ?>" class="panex-ticket-action-btn view" title="مشاهده">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_pages > 1): ?>
            <div class="panex-tickets-pagination">
                <span class="panex-tickets-pinfo">صفحه <?php echo $current_page; ?> از <?php echo $total_pages; ?> (<?php echo $total; ?> تیکت)</span>
                <div class="panex-tickets-pages">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=panex-tickets&paged=<?php echo $i; ?><?php echo $status_filter ? '&filter_status='.$status_filter : ''; ?>" class="panex-tickets-page-link <?php echo $i === $current_page ? 'current' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <style>
        .panex-tickets-page { font-family:Vazirmatn,system-ui,-apple-system,sans-serif; }
        .panex-tickets-stats { display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap; }
        .panex-ticket-stat { display:flex;align-items:center;gap:10px;padding:14px 18px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;text-decoration:none;flex:1;min-width:130px;transition:all 0.2s;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-ticket-stat:hover { box-shadow:0 4px 12px rgba(0,0,0,0.08);border-color:var(--stat-color); }
        .panex-ticket-stat.active { border-color:var(--stat-color);background:var(--stat-bg);box-shadow:0 2px 8px rgba(0,0,0,0.06); }
        .panex-ticket-stat-icon { width:40px;height:40px;border-radius:10px;background:var(--stat-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0; }
        .panex-ticket-stat.active .panex-ticket-stat-icon { background:#fff; }
        .panex-ticket-stat strong { display:block;font-size:18px;color:#0f172a;line-height:1.2; }
        .panex-ticket-stat span { font-size:11px;color:#6b7280; }
        .panex-ticket-stat.active strong { color:#0f172a; }
        .panex-tickets-empty { text-align:center;padding:60px 20px;background:#fff;border:1px solid #e5e7eb;border-radius:16px; }
        .panex-tickets-empty-icon { margin-bottom:16px; }
        .panex-tickets-empty h3 { margin:0 0 6px;font-size:16px;color:#0f172a; }
        .panex-tickets-empty p { margin:0 0 20px;font-size:13px;color:#6b7280; }
        .panex-ticket-btn { display:inline-flex;align-items:center;gap:6px;padding:9px 20px;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;transition:all 0.2s; }
        .panex-ticket-btn-secondary { background:#fff;color:#374151;border:1px solid #e2e8f0; }
        .panex-ticket-btn-secondary:hover { background:#f1f5f9;border-color:#cbd5e1; }
        .panex-tickets-table-wrap { background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow-x:auto;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-tickets-toolbar { display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb;background:#fafbfc; }
        .panex-tickets-search { display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:6px 12px;width:260px; }
        .panex-tickets-search input { border:none;outline:none;font-size:13px;width:100%;background:transparent;font-family:inherit; }
        .panex-tickets-search input:focus { outline:none; }
        .panex-tickets-count { font-size:12px;color:#9ca3af; }
        .panex-tickets-table { width:100%;border-collapse:collapse; }
        .panex-tickets-table th { padding:11px 16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.4px;color:#6b7280;background:#f8fafc;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap; }
        .panex-tickets-table td { padding:13px 16px;font-size:13px;color:#374151;border-bottom:1px solid #f1f5f9;vertical-align:middle; }
        .panex-tickets-table tbody tr:hover { background:#f8faff; }
        .panex-tickets-table tbody tr:last-child td { border-bottom:none; }
        .panex-ticket-num { font-weight:700;color:#94a3b8;font-size:12px;direction:ltr;display:inline-block; }
        .panex-ticket-row strong { font-size:13px;color:#0f172a; }
        .panex-ticket-meta { font-size:10px;color:#b0b8c4;margin-top:2px; }
        .panex-ticket-user { display:flex;align-items:center;gap:8px; }
        .panex-ticket-avatar { width:28px;height:28px;border-radius:50%;background:#e2e8f0;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;text-transform:uppercase; }
        .panex-ticket-date { display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;white-space:nowrap;direction:ltr; }
        .panex-ticket-action-btn { display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;color:#6b7280;text-decoration:none;transition:all 0.15s; }
        .panex-ticket-action-btn.view:hover { background:#eef2ff;color:#4f46e5; }
        .panex-tickets-pagination { display:flex;align-items:center;justify-content:space-between;margin-top:16px;padding:14px 18px;background:#fff;border:1px solid #e5e7eb;border-radius:12px; }
        .panex-tickets-pinfo { font-size:12px;color:#6b7280; }
        .panex-tickets-pages { display:flex;gap:4px; }
        .panex-tickets-page-link { display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;color:#6b7280;background:#f1f5f9;transition:all 0.15s; }
        .panex-tickets-page-link:hover { background:#e2e8f0; }
        .panex-tickets-page-link.current { background:#4f46e5;color:#fff; }
        .tcol-id { width:55px; }
        .tcol-user { width:130px; }
        .tcol-dept { width:100px; }
        .tcol-priority { width:95px; }
        .tcol-status { width:110px; }
        .tcol-date { width:140px; }
        .tcol-actions { width:55px; }
        </style>
        <script>
        function filterTickets(q) {
            q = q.trim().toLowerCase();
            document.querySelectorAll('.panex-ticket-row').forEach(function(row) {
                var title = (row.getAttribute('data-title') || '').toLowerCase();
                row.style.display = !q || title.indexOf(q) !== -1 ? '' : 'none';
            });
        }
        </script>
            </div>
        <?php
    }

    public function render_status_page() {
        global $wpdb;
        $users = count_users();
        $tickets_total = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets");
        $tickets_open = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets WHERE status NOT IN ('closed','answered')");
        $otp_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'panex_otp_code_%' AND LENGTH(option_value) > 0");
        $notif_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}panex_notifications WHERE is_active = 1");
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                وضعیت سیستم پنکس
            </h1>
            <div class="panex-status-grid">
                <?php $cards = array(
                    array('svg' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>', 'bg' => '#eef2ff', 'color' => '#4f46e5', 'title' => 'کاربران ثبت نام شده', 'value' => $users['total_users'], 'sub' => 'نقش‌ها: ' . count($users['avail_roles'])),
                    array('svg' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>', 'bg' => '#ecfdf5', 'color' => '#059669', 'title' => 'کل تیکت‌ها', 'value' => (int)$tickets_total, 'sub' => (int)$tickets_open . ' تیکت باز'),
                    array('svg' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>', 'bg' => '#fffbeb', 'color' => '#d97706', 'title' => 'کدهای OTP فعال', 'value' => (int)$otp_count, 'sub' => 'منقضی نشده'),
                    array('svg' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>', 'bg' => '#f0f9ff', 'color' => '#0284c7', 'title' => 'اطلاعیه‌های فعال', 'value' => (int)$notif_count, 'sub' => 'در حال نمایش'),
                    array('svg' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><line x1="8" y1="7" x2="16" y2="7"/><line x1="8" y1="11" x2="14" y2="11"/>', 'bg' => '#fef2f2', 'color' => '#dc2626', 'title' => 'برگه‌های پنکس', 'value' => '2', 'sub' => 'ورود/عضویت + پنل'),
                    array('svg' => '<polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/>', 'bg' => '#EEF2FF', 'color' => '#4F46E5', 'title' => 'نسخه پلاگین', 'value' => PANEX_VERSION, 'sub' => 'آخرین نسخه'),
                );
                foreach ($cards as $c): ?>
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:<?php echo $c['bg']; ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="<?php echo $c['color']; ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $c['svg']; ?></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4><?php echo $c['title']; ?></h4>
                        <strong><?php echo $c['value']; ?></strong>
                        <span><?php echo $c['sub']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="panex-sysinfo">
                <h2>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                    اطلاعات سیستم
                </h2>
                <table>
                    <?php
                    $check_yes = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
                    $check_no  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
                    $check_warn = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
                    $sysinfo = array(
                        'نسخه وردپرس' => get_bloginfo('version'),
                        'نسخه PHP' => PHP_VERSION,
                        'فعال بودن ووکامرس' => Panex::is_woocommerce_active() ? "$check_yes فعال" : "$check_no غیرفعال",
                        'فعال بودن المنتور' => did_action('elementor/loaded') ? "$check_yes فعال" : "$check_no غیرفعال",
                        'برگه ورود/عضویت' => Panex::get_auth_page_url() !== wp_login_url() ? "$check_yes موجود" : "$check_warn استفاده از پیشفرض",
                        'UTF-8 MB4' => $wpdb->has_cap('utf8mb4') ? "$check_yes پشتیبانی" : "$check_no عدم پشتیبانی",
                        'تعداد صفحات' => count(get_pages()),
                        'پایگاه داده' => DB_NAME,
                    );
                    foreach ($sysinfo as $k => $v): ?>
                    <tr>
                        <th><?php echo $k; ?></th>
                        <td><?php echo $v; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <?php $this->render_changelog(); ?>
        </div>
        <?php
    }

    private function get_roles() {
        $roles = wp_roles()->get_names();
        return array_merge(array('' => 'انتخاب کنید'), $roles);
    }

    public function render_reviews_page() {
        $status_filter = isset($_GET['review_status']) ? sanitize_key($_GET['review_status']) : 'all';
        $args_base = array('post_type' => array('product', 'post'), 'comment_parent' => 0, 'number' => 0, 'count' => true);
        $total_all = (int)get_comments(array_merge($args_base, array('status' => 'approve,hold,spam')));
        $total_hold = (int)get_comments(array_merge($args_base, array('status' => 'hold')));
        $total_approve = (int)get_comments(array_merge($args_base, array('status' => 'approve')));
        $total_spam = (int)get_comments(array_merge($args_base, array('status' => 'spam')));
        $stat_counts = array('all' => $total_all, 'hold' => $total_hold, 'approve' => $total_approve, 'spam' => $total_spam);
        $stat_icons = array(
            'all' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
            'hold' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
            'approve' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
            'spam' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        );
        $stat_bgs = array('all'=>'#eef2ff','hold'=>'#fffbeb','approve'=>'#ecfdf5','spam'=>'#fef2f2');
        $stat_colors = array('all'=>'#4f46e5','hold'=>'#d97706','approve'=>'#059669','spam'=>'#dc2626');
        $stat_labels = array('all'=>'کل نظرات','hold'=>'در انتظار','approve'=>'تأیید شده','spam'=>'اسپم');
        $status_labels = array('0'=>'در انتظار','1'=>'تأیید شده','spam'=>'اسپم');
        $status_class = array('0'=>'pending','1'=>'approved','spam'=>'spam');
        ?>
        <div class="panex-reviews-page">
            <div class="panex-reviews-stats">
                <?php foreach ($stat_counts as $k => $cnt):
                    $active = (!$status_filter && $k === 'all') || $status_filter === $k; ?>
                <a href="?page=panex-reviews&review_status=<?php echo $k; ?>" class="panex-review-stat <?php echo $active ? 'active' : ''; ?>" style="--stat-bg:<?php echo $stat_bgs[$k]; ?>;--stat-color:<?php echo $stat_colors[$k]; ?>;">
                    <span class="panex-review-stat-icon"><?php echo $stat_icons[$k]; ?></span>
                    <div>
                        <strong><?php echo $cnt; ?></strong>
                        <span><?php echo $stat_labels[$k]; ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php
            $args = array(
                'post_type' => array('product', 'post'),
                'comment_parent' => 0,
                'status' => $status_filter === 'all' ? 'approve,hold,spam' : $status_filter,
                'number' => 50,
                'orderby' => 'comment_date',
                'order' => 'DESC',
            );
            $reviews = get_comments($args);
            if ($reviews): ?>
            <div class="panex-reviews-table-wrap">
                <div class="panex-reviews-toolbar">
                    <span class="panex-reviews-count"><?php echo count($reviews); ?> نظر</span>
                </div>
                <table class="panex-reviews-table">
                    <thead>
                        <tr>
                            <th class="rcol-id">#</th>
                            <th class="rcol-post">محصول / مقاله</th>
                            <th class="rcol-user">کاربر</th>
                            <th class="rcol-rating">امتیاز</th>
                            <th class="rcol-content">متن نظر</th>
                            <th class="rcol-status">وضعیت</th>
                            <th class="rcol-date">تاریخ</th>
                            <th class="rcol-actions">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review):
                            $is_product = $review->comment_type === 'review';
                            $post_title = get_the_title($review->comment_post_ID);
                            $rating = $is_product ? (int)get_comment_meta($review->comment_ID, 'rating', true) : 0;
                            $current_status = $review->comment_approved;
                            $author_initials = $review->comment_author ? mb_substr($review->comment_author, 0, 1) : '?';
                            $short_content = mb_substr($review->comment_content, 0, 100);
                            $status_dots = array('0'=>'#d97706','1'=>'#059669','spam'=>'#dc2626');
                            $status_bgs = array('0'=>'#fffbeb','1'=>'#ecfdf5','spam'=>'#fef2f2');
                            $status_texts = array('0'=>'#92400e','1'=>'#065f46','spam'=>'#991b1b');
                        ?>
                        <tr id="review-<?php echo $review->comment_ID; ?>">
                            <td class="rcol-id"><span class="panex-review-num">#<?php echo $review->comment_ID; ?></span></td>
                            <td class="rcol-post">
                                <strong><?php echo esc_html($post_title ?: '—'); ?></strong>
                                <div class="panex-review-type"><span style="display:inline-flex;align-items:center;gap:3px;padding:1px 8px;border-radius:4px;font-size:10px;font-weight:600;background:<?php echo $is_product ? '#eef2ff' : '#fef3c7'; ?>;color:<?php echo $is_product ? '#4f46e5' : '#d97706'; ?>;"><?php echo $is_product ? 'محصول' : 'مقاله'; ?></span></div>
                            </td>
                            <td class="rcol-user">
                                <div class="panex-review-user">
                                    <span class="panex-review-avatar"><?php echo esc_html($author_initials); ?></span>
                                    <div>
                                        <span><?php echo esc_html($review->comment_author); ?></span>
                                        <span style="font-size:10px;color:#9ca3af;direction:ltr;display:inline-block;"><?php echo esc_html($review->comment_author_email); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="rcol-rating">
                                <?php if ($is_product && $rating): ?>
                                <span class="panex-review-stars"><?php for ($s = 1; $s <= 5; $s++): ?><span style="color:<?php echo $s <= $rating ? '#f59e0b' : '#e2e8f0'; ?>;">★</span><?php endfor; ?></span>
                                <?php else: ?>
                                <span style="color:#cbd5e1;font-size:13px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="rcol-content">
                                <div class="panex-review-text"><?php echo esc_html($short_content); ?><?php echo mb_strlen($review->comment_content) > 100 ? '...' : ''; ?></div>
                                <?php if (mb_strlen($review->comment_content) > 100): ?>
                                <button type="button" class="panex-review-btn panex-view-review" data-id="<?php echo $review->comment_ID; ?>" data-content="<?php echo esc_attr($review->comment_content); ?>">نمایش کامل</button>
                                <?php endif; ?>
                            </td>
                            <td class="rcol-status">
                                <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 12px;border-radius:20px;font-size:11px;font-weight:700;background:<?php echo $status_bgs[$current_status] ?? '#f1f5f9'; ?>;color:<?php echo $status_texts[$current_status] ?? '#64748b'; ?>;"><span style="width:6px;height:6px;border-radius:50%;background:<?php echo $status_dots[$current_status] ?? '#94a3b8'; ?>;display:inline-block;"></span><?php echo $status_labels[$current_status] ?? '—'; ?></span>
                            </td>
                            <td class="rcol-date"><span class="panex-review-date"><?php echo Panex::format_date_persian($review->comment_date); ?></span></td>
                            <td class="rcol-actions">
                                <div class="panex-review-actions">
                                    <?php if ($current_status !== 'spam'): ?>
                                    <button type="button" class="panex-review-btn-icon panex-toggle-review" data-id="<?php echo $review->comment_ID; ?>" data-status="<?php echo $current_status; ?>" title="<?php echo $current_status === '1' ? 'رد' : 'تأیید'; ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $current_status === '1' ? '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>' : '<polyline points="20 6 9 17 4 12"/>'; ?></svg>
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" class="panex-review-btn-icon panex-reply-review" data-id="<?php echo $review->comment_ID; ?>" title="پاسخ">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                    </button>
                                    <button type="button" class="panex-review-btn-icon panex-delete-review" data-id="<?php echo $review->comment_ID; ?>" title="حذف" style="color:#dc2626;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                                <div class="panex-reply-form" id="reply-<?php echo $review->comment_ID; ?>">
                                    <textarea rows="2" placeholder="پاسخ ادمین..."></textarea>
                                    <button type="button" class="panex-review-btn-sm panex-send-reply" data-id="<?php echo $review->comment_ID; ?>">ارسال</button>
                                    <span class="panex-reply-msg"></span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="panex-reviews-empty">
                <div class="panex-reviews-empty-icon">
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <h3>هیچ نظری یافت نشد</h3>
                <p><?php echo $status_filter !== 'all' ? 'نظری با وضعیت «'.$stat_labels[$status_filter].'» وجود ندارد.' : 'هنوز نظری ثبت نشده است.'; ?></p>
                <?php if ($status_filter !== 'all'): ?>
                <a href="?page=panex-reviews" class="panex-review-btn-link">مشاهده همه نظرات</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <style>
        .panex-reviews-page { font-family:Vazirmatn,system-ui,-apple-system,sans-serif;margin:1rem 0 1rem 1rem; }
        .panex-reviews-stats { display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap; }
        .panex-review-stat { display:flex;align-items:center;gap:10px;padding:14px 18px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;text-decoration:none;flex:1;min-width:130px;transition:all 0.2s;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-review-stat:hover { box-shadow:0 4px 12px rgba(0,0,0,0.08);border-color:var(--stat-color); }
        .panex-review-stat.active { border-color:var(--stat-color);background:var(--stat-bg);box-shadow:0 2px 8px rgba(0,0,0,0.06); }
        .panex-review-stat-icon { width:40px;height:40px;border-radius:10px;background:var(--stat-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0; }
        .panex-review-stat.active .panex-review-stat-icon { background:#fff; }
        .panex-review-stat strong { display:block;font-size:18px;color:#0f172a;line-height:1.2; }
        .panex-review-stat span { font-size:11px;color:#6b7280; }
        .panex-review-stat.active strong { color:#0f172a; }
        .panex-reviews-table-wrap { background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .panex-reviews-toolbar { display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb;background:#fafbfc; }
        .panex-reviews-count { font-size:12px;color:#9ca3af; }
        .panex-reviews-table { width:100%;border-collapse:collapse; }
        .panex-reviews-table th { padding:11px 16px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.4px;color:#6b7280;background:#f8fafc;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap; }
        .panex-reviews-table td { padding:13px 16px;font-size:13px;color:#374151;border-bottom:1px solid #f1f5f9;vertical-align:middle; }
        .panex-reviews-table tbody tr:hover { background:#f8faff; }
        .panex-reviews-table tbody tr:last-child td { border-bottom:none; }
        .panex-review-num { font-weight:700;color:#94a3b8;font-size:12px;direction:ltr;display:inline-block; }
        .panex-review-type { margin-top:3px; }
        .panex-review-user { display:flex;align-items:center;gap:8px; }
        .panex-review-avatar { width:30px;height:30px;border-radius:50%;background:#e2e8f0;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;text-transform:uppercase; }
        .panex-review-user div { display:flex;flex-direction:column;gap:1px; }
        .panex-review-user div span:first-child { font-size:12px;color:#0f172a;font-weight:600; }
        .panex-review-text { font-size:12px;color:#475569;line-height:1.6;max-width:260px; }
        .panex-review-btn { display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 10px;border:none;border-radius:6px;background:#f1f5f9;color:#4f46e5;cursor:pointer;font-size:11px;font-weight:600;transition:background 0.15s;font-family:inherit; }
        .panex-review-btn:hover { background:#eef2ff; }
        .panex-review-stars { display:inline-flex;gap:1px;font-size:15px;direction:ltr;white-space:nowrap; }
        .panex-review-date { display:inline-flex;align-items:center;gap:5px;font-size:11px;color:#6b7280;white-space:nowrap; }
        .panex-review-actions { display:flex;gap:4px; }
        .panex-review-btn-icon { display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:none;background:transparent;cursor:pointer;color:#6b7280;transition:all 0.15s; }
        .panex-review-btn-icon:hover { background:#f1f5f9;color:#0f172a; }
        .panex-review-btn-icon.panex-delete-review:hover { background:#fef2f2; }
        .panex-review-btn-sm { display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border:none;border-radius:6px;background:#4f46e5;color:#fff;cursor:pointer;font-size:11px;font-weight:600;transition:background 0.15s;font-family:inherit; }
        .panex-review-btn-sm:hover { background:#4338ca; }
        .panex-review-btn-link { display:inline-flex;align-items:center;gap:6px;padding:9px 20px;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;background:#fff;color:#374151;border:1px solid #e2e8f0;transition:all 0.2s; }
        .panex-review-btn-link:hover { background:#f1f5f9;border-color:#cbd5e1; }
        .panex-reply-form { display:none;margin-top:8px;padding:10px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px; }
        .panex-reply-form textarea { width:100%;border:1px solid #e2e8f0;border-radius:8px;padding:8px;font-size:12px;resize:vertical;box-sizing:border-box;font-family:inherit;outline:none;transition:border-color 0.15s; }
        .panex-reply-form textarea:focus { border-color:#4f46e5; }
        .panex-reply-form .panex-review-btn-sm { margin-top:6px; }
        .panex-reply-msg { font-size:11px;margin-right:8px;color:#059669; }
        .panex-reviews-empty { text-align:center;padding:60px 20px;background:#fff;border:1px solid #e5e7eb;border-radius:16px; }
        .panex-reviews-empty-icon { margin-bottom:16px; }
        .panex-reviews-empty h3 { margin:0 0 6px;font-size:16px;color:#0f172a; }
        .panex-reviews-empty p { margin:0 0 20px;font-size:13px;color:#6b7280; }
        .rcol-id { width:50px; }
        .rcol-user { width:150px; }
        .rcol-rating { width:80px; }
        .rcol-status { width:95px; }
        .rcol-date { width:100px; }
        .rcol-actions { width:120px; }
        @media screen and (max-width:782px) {
            .panex-reviews-table .rcol-user,
            .panex-reviews-table .rcol-date { display:none; }
        }
        </style>
        <?php
    }

    public function ajax_approve_review() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error();
        $id = intval($_POST['id']);
        if (!empty($_POST['delete'])) {
            wp_delete_comment($id, true);
            wp_send_json_success(array('deleted' => true));
        }
        $comment = get_comment($id);
        if (!$comment) wp_send_json_error(array('message' => 'نظر یافت نشد.'));
        $new_status = $comment->comment_approved === '1' ? '0' : '1';
        wp_set_comment_status($id, $new_status);
        wp_send_json_success(array('status' => $new_status, 'label' => $new_status === '1' ? 'رد' : 'تأیید', 'badge' => $new_status === '1' ? 'تأیید شده' : 'در انتظار'));
    }

    public function ajax_reply_review() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error();
        $review_id = intval($_POST['review_id']);
        $message = sanitize_textarea_field($_POST['message']);
        if (!$review_id || !$message) wp_send_json_error(array('message' => 'متن پاسخ وارد نشده.'));
        $review = get_comment($review_id);
        if (!$review) wp_send_json_error(array('message' => 'نظر یافت نشد.'));
        $replies = get_comment_meta($review_id, 'panex_admin_replies', true) ?: array();
        $replies[] = array(
            'content' => $message,
            'date' => current_time('mysql'),
            'user' => get_current_user_id(),
        );
        update_comment_meta($review_id, 'panex_admin_replies', $replies);
        wp_send_json_success(array('message' => 'پاسخ شما با موفقیت ثبت شد.'));
    }

    public function render_coupons_page() {
        $main = Panex::get_instance();
        $coupon_type = Panex::get_option('coupon_type', 'individual');

        // --- Handle POST: bulk recreate from settings ---
        if (isset($_POST['bulk_recreate']) && check_admin_referer('panex_bulk_coupon')) {
            $count = Panex_WooCommerce::regenerate_all_coupons();
            echo '<div class="notice notice-success"><p>کوپن‌ها بر اساس تنظیمات ساخته/بروزرسانی شدند (' . $count . ').</p></div>';
        }

        // --- Handle POST: save individual coupon edit ---
        if (isset($_POST['save_coupon']) && check_admin_referer('panex_edit_coupon')) {
            $user_id = intval($_POST['uid']);
            $new_code = sanitize_text_field($_POST['coupon_code']);
            $discount_type = sanitize_text_field($_POST['discount_type']);
            $amount = floatval($_POST['amount']);
            $min_amount = floatval($_POST['min_amount']);
            $expiry_days = intval($_POST['expiry_days']);
            $usage_limit = intval($_POST['usage_limit']);

            if (!$new_code || !Panex::is_woocommerce_active()) {
                echo '<div class="notice notice-error"><p>خطا: کد کوپن نمی‌تواند خالی باشد.</p></div>';
            } else {
                $old_code = get_user_meta($user_id, 'panex_coupon_code', true);

                if ($old_code && $old_code !== $new_code) {
                    try { $old_wc = new WC_Coupon($old_code); if ($old_wc->get_id()) wp_delete_post($old_wc->get_id(), true); } catch (Exception $e) {}
                }

                if ($old_code !== $new_code) {
                    try { $test = new WC_Coupon($new_code); if ($test->get_id()) { echo '<div class="notice notice-error"><p>این کد کوپن در ووکامرس وجود دارد. کد دیگری انتخاب کنید.</p></div>'; $duplicate = true; } } catch (Exception $e) {}
                }

                if (empty($duplicate)) {
                    update_user_meta($user_id, 'panex_coupon_code', $new_code);
                    try { $wc = new WC_Coupon($new_code); } catch (Exception $e) { $wc = new WC_Coupon(); }
                    $user = get_userdata($user_id);
                    $display_name = $user ? $user->display_name : 'کاربر#' . $user_id;
                    $wc->set_code($new_code);
                    $wc->set_discount_type($discount_type);
                    $wc->set_amount($amount);
                    $wc->set_minimum_amount($min_amount);
                    $wc->set_individual_use(true);
                    $wc->set_usage_limit_per_user($usage_limit);
                    $wc->set_usage_limit($usage_limit * 1000);
                    if ($expiry_days > 0) $wc->set_date_expires(time() + $expiry_days * DAY_IN_SECONDS);
                    $wc->set_description('کوپن پنل کاربری - ' . $display_name);
                    $wc->save();
                    echo '<div class="notice notice-success"><p>کوپن کاربر با موفقیت ویرایش شد.</p></div>';
                }
            }
        }

        // --- Handle POST: save general coupon edit ---
        if (isset($_POST['save_general']) && check_admin_referer('panex_edit_general')) {
            $new_code = sanitize_text_field($_POST['general_code']);
            $discount_type = sanitize_text_field($_POST['discount_type']);
            $amount = floatval($_POST['amount']);
            $min_amount = floatval($_POST['min_amount']);
            $expiry_days = intval($_POST['expiry_days']);
            $usage_limit = intval($_POST['usage_limit']);

            if ($new_code && Panex::is_woocommerce_active()) {
                $old_code = Panex::get_option('coupon_general_code', '');
                if ($old_code && $old_code !== $new_code) {
                    $old_wc = new WC_Coupon($old_code);
                    if ($old_wc->get_id()) wp_delete_post($old_wc->get_id(), true);
                }

                update_option('panex_coupon_general_code', $new_code);

                $existing_wc = new WC_Coupon($new_code);
                $wc = $existing_wc->get_id() ? $existing_wc : new WC_Coupon();
                $wc->set_code($new_code);
                $wc->set_discount_type($discount_type);
                $wc->set_amount($amount);
                $wc->set_minimum_amount($min_amount);
                $wc->set_individual_use(true);
                $wc->set_usage_limit_per_user($usage_limit);
                $wc->set_usage_limit($usage_limit * 1000);
                if ($expiry_days > 0) $wc->set_date_expires(time() + $expiry_days * DAY_IN_SECONDS);
                $wc->set_description('کوپن عمومی پنل کاربری');
                $wc->save();
                echo '<div class="notice notice-success"><p>کوپن عمومی با موفقیت ویرایش شد.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>خطا: کد کوپن نمی‌تواند خالی باشد.</p></div>';
            }
        }

        // --- Handle GET: toggle status, delete, edit ---
        if (isset($_GET['toggle_coupon']) && check_admin_referer('panex_coupon_action')) {
            $user_id = intval($_GET['user_id']);
            $code = get_user_meta($user_id, 'panex_coupon_code', true);
            if ($code && Panex::is_woocommerce_active()) {
                try {
                    $wc = new WC_Coupon($code);
                    if ($wc->get_id()) {
                        $new_status = $wc->get_status() === 'publish' ? 'draft' : 'publish';
                        wp_update_post(array('ID' => $wc->get_id(), 'post_status' => $new_status));
                        echo '<div class="notice notice-success"><p>وضعیت کوپن تغییر کرد.</p></div>';
                    }
                } catch (Exception $e) {}
            }
        }

        if (isset($_GET['toggle_general']) && check_admin_referer('panex_coupon_action')) {
            $code = Panex::get_option('coupon_general_code', '');
            if ($code && Panex::is_woocommerce_active()) {
                try {
                    $wc = new WC_Coupon($code);
                    if ($wc->get_id()) {
                        $new_status = $wc->get_status() === 'publish' ? 'draft' : 'publish';
                        wp_update_post(array('ID' => $wc->get_id(), 'post_status' => $new_status));
                        echo '<div class="notice notice-success"><p>وضعیت کوپن عمومی تغییر کرد.</p></div>';
                    }
                } catch (Exception $e) {}
            }
        }

        if (isset($_GET['delete_coupon']) && check_admin_referer('panex_coupon_action')) {
            $user_id = intval($_GET['user_id']);
            $code = get_user_meta($user_id, 'panex_coupon_code', true);
            if ($code && Panex::is_woocommerce_active()) {
                try { $wc = new WC_Coupon($code); if ($wc->get_id()) wp_delete_post($wc->get_id(), true); } catch (Exception $e) {}
            }
            delete_user_meta($user_id, 'panex_coupon_code');
            echo '<div class="notice notice-success"><p>کوپن کاربر حذف شد.</p></div>';
        }

        if (isset($_GET['delete_general']) && check_admin_referer('panex_coupon_action')) {
            $code = sanitize_text_field($_GET['code']);
            if ($code && Panex::is_woocommerce_active()) {
                try { $wc = new WC_Coupon($code); if ($wc->get_id()) wp_delete_post($wc->get_id(), true); } catch (Exception $e) {}
            }
            update_option('panex_coupon_general_code', '');
            echo '<div class="notice notice-success"><p>کوپن عمومی حذف شد.</p></div>';
        }

        $edit_user_id = isset($_GET['edit_coupon']) ? intval($_GET['edit_coupon']) : 0;
        $edit_general = isset($_GET['edit_general']) ? true : false;

        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 30;

        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'individual';
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                مدیریت کوپن‌ها
            </h1>
            <p style="color:#6b7280;font-size:13px;margin-bottom:20px;">مدیریت و ویرایش کوپن‌های کاربران.</p>

            <nav class="panex-coupon-tabs" style="display:flex;gap:4px;margin-bottom:24px;border-bottom:2px solid #e5e7eb;padding-bottom:0;">
                <a href="?page=panex-coupons&tab=individual" class="panex-coupon-tab <?php echo $active_tab === 'individual' ? 'active' : ''; ?>" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'individual' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">کوپن‌های فردی</a>
                <a href="?page=panex-coupons&tab=general" class="panex-coupon-tab <?php echo $active_tab === 'general' ? 'active' : ''; ?>" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'general' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">کوپن عمومی</a>
                <a href="?page=panex-coupons&tab=settings" class="panex-coupon-tab <?php echo $active_tab === 'settings' ? 'active' : ''; ?>" style="padding:10px 20px;border-radius:8px 8px 0 0;font-size:13px;font-weight:500;text-decoration:none;<?php echo $active_tab === 'settings' ? 'background:#4f46e5;color:#fff;' : 'color:#6b7280;background:#f9fafb;'; ?>">تنظیمات</a>
            </nav>

            <?php if ($edit_user_id): ?>
                <?php $ec_code = get_user_meta($edit_user_id, 'panex_coupon_code', true); $ec_user = get_userdata($edit_user_id); $ec_wc = null; $ec_type = 'percent'; $ec_amount = 10; $ec_min = 0; $ec_expiry = 365; $ec_limit = 1; if ($ec_code && Panex::is_woocommerce_active()) { try { $ec_wc = new WC_Coupon($ec_code); if ($ec_wc->get_id()) { $ec_type = $ec_wc->get_discount_type(); $ec_amount = $ec_wc->get_amount(); $ec_min = $ec_wc->get_minimum_amount(); $ec_expiry = $ec_wc->get_date_expires() ? max(1, ceil(($ec_wc->get_date_expires()->getTimestamp() - time()) / DAY_IN_SECONDS)) : 365; $ec_limit = $ec_wc->get_usage_limit_per_user(); } } catch (Exception $e) {} } ?>
                <div class="panex-form" style="margin-bottom:20px;border:2px solid #4f46e5;border-radius:12px;padding:20px;">
                    <h2 style="margin-top:0;font-size:15px;">ویرایش کوپن: <?php echo esc_html($ec_user ? $ec_user->display_name : 'کاربر#' . $edit_user_id); ?></h2>
                    <form method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:600px;">
                        <?php wp_nonce_field('panex_edit_coupon'); ?>
                        <input type="hidden" name="uid" value="<?php echo $edit_user_id; ?>">
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">کد کوپن</label><input type="text" name="coupon_code" value="<?php echo esc_attr($ec_code); ?>" class="regular-text" required style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">نوع تخفیف</label><select name="discount_type" style="width:100%;padding:7px 12px;border:1px solid #E5E5E5;border-radius:8px;"><option value="percent" <?php selected($ec_type, 'percent'); ?>>درصدی</option><option value="fixed_cart" <?php selected($ec_type, 'fixed_cart'); ?>>مبلغ ثابت</option></select></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">مقدار تخفیف</label><input type="number" name="amount" value="<?php echo esc_attr($ec_amount); ?>" min="0" step="any" class="regular-text" required style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">حداقل خرید</label><input type="number" name="min_amount" value="<?php echo esc_attr($ec_min); ?>" min="0" step="any" class="regular-text" style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">اعتبار (روز)</label><input type="number" name="expiry_days" value="<?php echo esc_attr($ec_expiry); ?>" min="1" class="regular-text" style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">محدودیت استفاده (هر کاربر)</label><input type="number" name="usage_limit" value="<?php echo esc_attr($ec_limit); ?>" min="1" class="regular-text" style="width:100%;"></div>
                        <div style="grid-column:1/-1;display:flex;gap:8px;margin-top:4px;">
                            <button type="submit" name="save_coupon" class="button button-primary">ذخیره تغییرات</button>
                            <a href="?page=panex-coupons&tab=<?php echo $active_tab; ?>" class="button">انصراف</a>
                        </div>
                    </form>
                </div>
            <?php elseif ($edit_general): ?>
                <?php $eg_code = Panex::get_option('coupon_general_code', ''); $eg_wc = null; $eg_type = 'percent'; $eg_amount = 10; $eg_min = 0; $eg_expiry = 365; $eg_limit = 1; if ($eg_code && Panex::is_woocommerce_active()) { try { $eg_wc = new WC_Coupon($eg_code); if ($eg_wc->get_id()) { $eg_type = $eg_wc->get_discount_type(); $eg_amount = $eg_wc->get_amount(); $eg_min = $eg_wc->get_minimum_amount(); $eg_expiry = $eg_wc->get_date_expires() ? max(1, ceil(($eg_wc->get_date_expires()->getTimestamp() - time()) / DAY_IN_SECONDS)) : 365; $eg_limit = $eg_wc->get_usage_limit_per_user(); } } catch (Exception $e) {} } ?>
                <div class="panex-form" style="margin-bottom:20px;border:2px solid #4f46e5;border-radius:12px;padding:20px;">
                    <h2 style="margin-top:0;font-size:15px;">ویرایش کوپن عمومی</h2>
                    <form method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:600px;">
                        <?php wp_nonce_field('panex_edit_general'); ?>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">کد عمومی</label><input type="text" name="general_code" value="<?php echo esc_attr($eg_code); ?>" class="regular-text" required style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">نوع تخفیف</label><select name="discount_type" style="width:100%;padding:7px 12px;border:1px solid #E5E5E5;border-radius:8px;"><option value="percent" <?php selected($eg_type, 'percent'); ?>>درصدی</option><option value="fixed_cart" <?php selected($eg_type, 'fixed_cart'); ?>>مبلغ ثابت</option></select></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">مقدار تخفیف</label><input type="number" name="amount" value="<?php echo esc_attr($eg_amount); ?>" min="0" step="any" class="regular-text" required style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">حداقل خرید</label><input type="number" name="min_amount" value="<?php echo esc_attr($eg_min); ?>" min="0" step="any" class="regular-text" style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">اعتبار (روز)</label><input type="number" name="expiry_days" value="<?php echo esc_attr($eg_expiry); ?>" min="1" class="regular-text" style="width:100%;"></div>
                        <div><label style="display:block;font-size:12px;font-weight:600;color:#222222;margin-bottom:4px;">محدودیت استفاده (هر کاربر)</label><input type="number" name="usage_limit" value="<?php echo esc_attr($eg_limit); ?>" min="1" class="regular-text" style="width:100%;"></div>
                        <div style="grid-column:1/-1;display:flex;gap:8px;margin-top:4px;">
                            <button type="submit" name="save_general" class="button button-primary">ذخیره تغییرات</button>
                            <a href="?page=panex-coupons&tab=<?php echo $active_tab; ?>" class="button">انصراف</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($active_tab === 'general'): ?>
                <?php
                $general_code = Panex::get_option('coupon_general_code', '');
                $wc_status = '';
                $discount_info = '';
                $usage = '';
                if ($general_code && Panex::is_woocommerce_active()) {
                    try {
                        $wc = new WC_Coupon($general_code);
                        if ($wc->get_id()) {
                            $wc_status = $wc->get_status();
                            $type = $wc->get_discount_type();
                            $amount = $wc->get_amount();
                            $discount_info = ($type === 'percent') ? $amount . '%' : number_format($amount) . ' تومان';
                            $used = $wc->get_usage_count();
                            $limit = $wc->get_usage_limit();
                            $usage = $limit ? ($used . '/' . $limit) : $used . ' بار';
                        }
                    } catch (Exception $e) {}
                }
                ?>

                <div class="panex-form" style="margin-bottom:20px;">
                    <h2>کوپن عمومی</h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead><tr><th>کد</th><th>مقدار تخفیف</th><th>وضعیت</th><th>میزان استفاده</th><th>عملیات</th></tr></thead>
                        <tbody>
                            <?php if ($general_code): ?>
                            <tr>
                                <td><code style="font-size:14px;"><?php echo esc_html($general_code); ?></code></td>
                                <td><?php echo $discount_info ?: '—'; ?></td>
                                <td><?php echo $wc_status === 'publish' ? '<span style="color:#059669;font-weight:600;">&#9679; فعال</span>' : ($wc_status === 'draft' ? '<span style="color:#f59e0b;font-weight:600;">&#9679; غیرفعال</span>' : '<span style="color:#9ca3af;">—</span>'); ?></td>
                                <td style="font-size:12px;"><?php echo $usage ?: '—'; ?></td>
                                <td style="white-space:nowrap;">
                                    <?php $edit_url = add_query_arg(array('edit_general' => 1, 'page' => 'panex-coupons'), admin_url('admin.php')); ?>
                                    <a href="<?php echo $edit_url; ?>" class="button button-small">ویرایش</a>
                                    <?php $toggle_url = wp_nonce_url(add_query_arg(array('toggle_general' => 1, 'page' => 'panex-coupons'), admin_url('admin.php')), 'panex_coupon_action'); ?>
                                    <a href="<?php echo $toggle_url; ?>" class="button button-small"><?php echo $wc_status === 'publish' ? 'غیرفعال' : 'فعال'; ?></a>
                                    <?php $delete_url = wp_nonce_url(add_query_arg(array('delete_general' => 1, 'code' => urlencode($general_code), 'page' => 'panex-coupons'), admin_url('admin.php')), 'panex_coupon_action'); ?>
                                    <a href="<?php echo $delete_url; ?>" class="button button-small" onclick="return confirm('حذف کوپن عمومی؟')">حذف</a>
                                </td>
                            </tr>
                            <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;color:#9ca3af;">هیچ کد عمومی در تنظیمات تعریف نشده است.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($active_tab === 'individual'): ?>
                <?php
                $meta_query = array(array('key' => 'panex_coupon_code', 'compare' => 'EXISTS'));
                $uq = new WP_User_Query(array('meta_query' => $meta_query, 'number' => $per_page, 'paged' => $paged));
                if ($search) $uq = new WP_User_Query(array('meta_query' => $meta_query, 'search' => '*' . $search . '*', 'search_columns' => array('user_login','user_email','display_name'), 'number' => $per_page, 'paged' => $paged));
                $total_users = $uq->get_total();
                $users = $uq->get_results();
                ?>
                <div class="panex-tab-content" id="tab-individual">
                    <form method="get" style="display:flex;gap:10px;align-items:center;margin-bottom:16px;">
                        <input type="hidden" name="page" value="panex-coupons" />
                        <input type="hidden" name="tab" value="individual" />
                        <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="جستجوی کاربر..." class="regular-text" />
                        <button type="submit" class="button">جستجو</button>
                        <a href="?page=panex-coupons&tab=individual" class="button">پاک کردن</a>
                    </form>
                    <form method="post" style="margin-bottom:16px;">
                        <?php wp_nonce_field('panex_bulk_coupon'); ?>
                        <button type="submit" name="bulk_recreate" class="button button-primary">هماهنگ‌سازی با تنظیمات</button>
                    </form>
                    <table class="wp-list-table widefat fixed striped">
                        <thead><tr><th style="width:40px;">#</th><th>کاربر</th><th>کد کوپن</th><th>مقدار تخفیف</th><th>وضعیت</th><th>استفاده</th><th>عملیات</th></tr></thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                            <tr><td colspan="7" style="text-align:center;color:#9ca3af;">هیچ کاربری کد تخفیف ندارد. از دکمه «هماهنگ‌سازی با تنظیمات» استفاده کنید.</td></tr>
                            <?php else: $i = ($paged - 1) * $per_page + 1; foreach ($users as $u):
                                $code = get_user_meta($u->ID, 'panex_coupon_code', true);
                                $wc_exists = false; $wc_active = false; $discount_info = ''; $usage = '';
                                if ($code && Panex::is_woocommerce_active()) {
                                    try {
                                        $wc = new WC_Coupon($code);
                                        if ($wc->get_id()) {
                                            $wc_exists = true;
                                            $wc_active = $wc->get_status() === 'publish';
                                            $type = $wc->get_discount_type(); $amount = $wc->get_amount();
                                            $discount_info = ($type === 'percent') ? $amount . '%' : number_format($amount) . ' تومان';
                                            $used = $wc->get_usage_count(); $limit = $wc->get_usage_limit();
                                            $usage = $limit ? ($used . '/' . $limit) : $used . ' بار';
                                        }
                                    } catch (Exception $e) {}
                                }
                                $toggle_url = wp_nonce_url(add_query_arg(array('toggle_coupon' => 1, 'user_id' => $u->ID, 'page' => 'panex-coupons'), admin_url('admin.php')), 'panex_coupon_action');
                                $delete_url = wp_nonce_url(add_query_arg(array('delete_coupon' => 1, 'user_id' => $u->ID, 'page' => 'panex-coupons'), admin_url('admin.php')), 'panex_coupon_action');
                            ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><strong><?php echo esc_html($u->display_name); ?></strong><div style="font-size:11px;color:#9ca3af;"><?php echo esc_html($u->user_email); ?></div></td>
                                <td><code style="font-size:13px;direction:ltr;display:inline-block;"><?php echo esc_html($code); ?></code></td>
                                <td><?php echo $discount_info ?: '—'; ?></td>
                                <td>
                                    <?php if ($wc_active): ?>
                                        <span style="color:#059669;font-weight:600;">&#9679; فعال</span>
                                    <?php elseif ($wc_exists): ?>
                                        <span style="color:#f59e0b;font-weight:600;">&#9679; غیرفعال</span>
                                    <?php else: ?>
                                        <span style="color:#dc2626;font-weight:600;">&#9679; موجود نیست</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px;"><?php echo $usage ?: '—'; ?></td>
                                <td style="white-space:nowrap;">
                                    <a href="?page=panex-coupons&edit_coupon=<?php echo $u->ID; ?>&tab=individual" class="button button-small">ویرایش</a>
                                    <a href="<?php echo $toggle_url; ?>" class="button button-small"><?php echo $wc_active ? 'غیرفعال' : 'فعال'; ?></a>
                                    <a href="<?php echo $delete_url; ?>" class="button button-small" onclick="return confirm('حذف کوپن این کاربر؟')">حذف</a>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    <?php if ($total_users > $per_page): $total_pages = ceil($total_users / $per_page); ?>
                    <div class="tablenav" style="margin-top:16px;">
                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                            <a href="?page=panex-coupons&tab=individual&paged=<?php echo $p; ?>&s=<?php echo urlencode($search); ?>" class="button button-small <?php echo $p === $paged ? 'button-primary' : ''; ?>"><?php echo $p; ?></a>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($active_tab === 'settings'): ?>
                <div class="panex-tab-content" id="tab-settings">
                    <?php $this->render_tab_content('coupon', array('coupon' => 'panex_coupon')); ?>
                </div>
            <?php endif; ?>
        </div>
        <script>
        jQuery(function($) {
            $('.panex-coupon-tab').on('click', function(e) {
                $('.panex-coupon-tab').removeClass('active').css({background:'#f9fafb',color:'#6b7280'});
                $(this).addClass('active').css({background:'#4f46e5',color:'#fff'});
            });
            var hash = window.location.hash.replace('#','');
            if (hash) {
                var tab = $('.panex-coupon-tab[data-tab="'+hash+'"]');
                if (tab.length) tab.click();
            }
        });
        </script>
        <?php
    }

    public function render_wallet_page() {
        $action = isset($_GET['wallet_action']) ? $_GET['wallet_action'] : 'transactions';

        if ($action === 'user' && isset($_GET['user_id'])) {
            $this->render_wallet_user_detail(intval($_GET['user_id']));
            return;
        }

        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $users = get_users(array(
            'meta_query' => array(
                'relation' => 'OR',
                array('key' => 'panex_wallet', 'compare' => 'EXISTS'),
                array('key' => 'panex_transactions', 'compare' => 'EXISTS'),
            ),
            'search' => $search ? '*' . $search . '*' : '',
            'search_columns' => array('user_login', 'display_name', 'user_email'),
            'number' => 200,
            'fields' => array('ID', 'display_name', 'user_email'),
        ));

        $all_transactions = array();
        $total_balance = 0;
        foreach ($users as $u) {
            $balance = (float) get_user_meta($u->ID, 'panex_wallet', true);
            $total_balance += $balance;
            $txs = get_user_meta($u->ID, 'panex_transactions', true);
            if (is_array($txs)) {
                foreach ($txs as $tx) {
                    $all_transactions[] = array(
                        'user_id' => $u->ID,
                        'user_name' => $u->display_name,
                        'user_email' => $u->user_email,
                        'date' => isset($tx['date']) ? $tx['date'] : '',
                        'amount' => isset($tx['amount']) ? $tx['amount'] : 0,
                        'desc' => isset($tx['desc']) ? $tx['desc'] : '',
                    );
                }
            }
        }
        usort($all_transactions, function($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        $per_page = 30;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $total = count($all_transactions);
        $offset = ($current_page - 1) * $per_page;
        $page_txs = array_slice($all_transactions, $offset, $per_page);
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="margin-bottom:10px;">مدیریت کیف پول</h1>

            <div class="panex-status-grid" style="margin-bottom:20px;">
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:#eef2ff;color:#4f46e5;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4>موجودی کل</h4>
                        <strong><?php echo number_format($total_balance); ?> تومان</strong>
                    </div>
                </div>
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:#ecfdf5;color:#059669;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4>کاربران دارای کیف پول</h4>
                        <strong><?php echo count($users); ?></strong>
                    </div>
                </div>
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:#fffbeb;color:#d97706;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4>تراکنش‌ها</h4>
                        <strong><?php echo $total; ?></strong>
                    </div>
                </div>
            </div>

            <form method="get" style="margin-bottom:16px;display:flex;gap:8px;">
                <input type="hidden" name="page" value="panex-wallet" />
                <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="جستجوی کاربر..." class="regular-text" style="max-width:250px;" />
                <button type="submit" class="button">جستجو</button>
                <?php if ($search): ?><a href="?page=panex-wallet" class="button">پاک کردن</a><?php endif; ?>
            </form>

            <div class="panex-form">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>کاربر</th>
                            <th>تاریخ</th>
                            <th>مقدار</th>
                            <th>شرح</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($page_txs): foreach ($page_txs as $tx): ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($tx['user_name']); ?></strong>
                                <br /><span style="font-size:11px;color:#9ca3af;"><?php echo esc_html($tx['user_email']); ?></span>
                            </td>
                            <td style="font-size:12px;direction:ltr;text-align:left;"><?php echo esc_html($tx['date']); ?></td>
                            <td style="font-weight:600;color:<?php echo $tx['amount'] >= 0 ? '#059669' : '#dc2626'; ?>;">
                                <?php echo ($tx['amount'] >= 0 ? '+' : '') . number_format($tx['amount']); ?>
                            </td>
                            <td><?php echo esc_html($tx['desc']); ?></td>
                            <td><a href="?page=panex-wallet&wallet_action=user&user_id=<?php echo $tx['user_id']; ?>" class="button button-small">مشاهده کاربر</a></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5">هیچ تراکنشی یافت نشد.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php if ($total > $per_page): ?>
                <div style="margin-top:16px;">
                    <?php for ($i = 1; $i <= ceil($total / $per_page); $i++): ?>
                    <a href="?page=panex-wallet&paged=<?php echo $i; ?><?php echo $search ? '&s=' . urlencode($search) : ''; ?>" class="button button-small <?php echo $i === $current_page ? 'button-primary' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function render_wallet_user_detail($user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            echo '<div class="wrap"><h1 style="margin-bottom:10px;">کاربر یافت نشد</h1><a href="?page=panex-wallet" class="button">بازگشت</a></div>';
            return;
        }
        $balance = (float) get_user_meta($user_id, 'panex_wallet', true);
        $transactions = get_user_meta($user_id, 'panex_transactions', true) ?: array();
        $transactions = array_reverse($transactions);
        ?>
        <div class="wrap panex-admin-wrap">
            <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <a href="?page=panex-wallet" style="text-decoration:none;color:#4f46e5;font-size:14px;">&larr; بازگشت</a>
                <span>کیف پول <?php echo esc_html($user->display_name); ?></span>
            </h1>
            <div class="panex-status-grid" style="margin-bottom:20px;">
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:#eef2ff;color:#4f46e5;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4>موجودی</h4>
                        <strong><?php echo number_format($balance); ?> تومان</strong>
                    </div>
                </div>
                <div class="panex-status-card">
                    <div class="panex-status-icon" style="background:#ecfdf5;color:#059669;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <div class="panex-status-info">
                        <h4>تراکنش‌ها</h4>
                        <strong><?php echo count($transactions); ?></strong>
                    </div>
                </div>
            </div>
            <div class="panex-form">
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr><th>تاریخ</th><th>مقدار</th><th>شرح</th></tr></thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td style="font-size:12px;direction:ltr;text-align:left;"><?php echo esc_html($tx['date'] ?? ''); ?></td>
                            <td style="font-weight:600;color:<?php echo ($tx['amount'] ?? 0) >= 0 ? '#059669' : '#dc2626'; ?>;">
                                <?php echo (($tx['amount'] ?? 0) >= 0 ? '+' : '') . number_format($tx['amount'] ?? 0); ?>
                            </td>
                            <td><?php echo esc_html($tx['desc'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?><tr><td colspan="3">هیچ تراکنشی وجود ندارد.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
}

Panex_Admin::get_instance();

