<?php
defined('ABSPATH') || exit;

class Panex_Activator {

    public static function activate() {
        self::create_tables();
        self::set_default_options();
        self::create_default_pages();
        add_rewrite_rule('^track-order/?$', 'index.php?panex_page=track-order', 'top');
        flush_rewrite_rules();
    }

    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_otp (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_login varchar(100) NOT NULL,
            otp_code varchar(10) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            expires_at datetime NOT NULL,
            is_used tinyint(1) DEFAULT 0,
            PRIMARY KEY (id),
            KEY user_login (user_login),
            KEY otp_code (otp_code)
        ) $charset;";

        $sql2 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_notifications (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            content text NOT NULL,
            user_roles text,
            user_ids text,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset;";

        $sql3 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_menu_items (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            menu_title varchar(255) NOT NULL,
            menu_icon varchar(100) DEFAULT '',
            menu_content longtext,
            menu_link varchar(500) DEFAULT '',
            menu_target varchar(20) DEFAULT '_self',
            menu_location varchar(20) DEFAULT 'sidebar',
            menu_order int(11) DEFAULT 0,
            user_roles text,
            is_active tinyint(1) DEFAULT 1,
            PRIMARY KEY (id)
        ) $charset;";

        $sql4 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_tickets (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            title varchar(255) NOT NULL,
            department varchar(100) DEFAULT 'general',
            priority varchar(20) DEFAULT 'normal',
            status varchar(20) DEFAULT 'open',
            last_reply_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $charset;";

        $sql5 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_ticket_replies (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            ticket_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            message text NOT NULL,
            attachments text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) $charset;";

        $sql6 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}panex_activity_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            type varchar(50) NOT NULL DEFAULT 'login',
            description text,
            ip varchar(45) DEFAULT '',
            user_agent varchar(255) DEFAULT '',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY type (type),
            KEY created_at (created_at)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        dbDelta($sql2);
        dbDelta($sql3);
        dbDelta($sql4);
        dbDelta($sql5);
        dbDelta($sql6);

        self::migrate_activity_log();
    }

    private static function set_default_options() {
        $defaults = array(
            'panex_login_theme' => 'light',
            'panex_panel_theme' => 'theme1',
            'panex_enable_sms' => 0,
            'panex_sms_provider' => 'mellipayamak',
            'panex_sms_username' => '',
            'panex_sms_password' => '',
            'panex_sms_sender' => '',
            'panex_sms_pattern_otp' => '',
            'panex_sms_pattern_password_reset' => '',
            'panex_sms_pattern_new_order_admin' => '',
            'panex_sms_pattern_new_order_customer' => '',
            'panex_admin_phone' => '',
            'panex_enable_captcha' => 1,
            'panex_enable_otp' => 1,
            'panex_auto_verify_users' => 1,
            'panex_allow_registration' => 1,
            'panex_default_role' => 'subscriber',
            'panex_custom_logo' => '',
            'panex_custom_bg' => '',
            'panex_primary_color' => '#4F46E5',
            'panex_secondary_color' => '#a29bfe',
            'panex_enable_woocommerce' => 1,
            'panex_hide_admin_bar' => 1,
            'panex_redirect_after_login' => 'dashboard',
            'panex_login_redirect_custom' => '',
            'panex_use_woocommerce_panel' => 1,
            'panex_auth_page_id' => '',
            'panex_panel_page_id' => '',
            'panex_club_enable' => 0,
            'panex_club_coin_name' => 'سکه',
            'panex_club_point_name' => 'امتیاز',
            'panex_club_wallet_rate' => 10000,
            'panex_club_purchase_rate' => 10000,
            'panex_club_review_enable' => 1,
            'panex_club_review_coins' => 10,
            'panex_club_tiers' => '[{"min":10,"type":"percent","value":5},{"min":50,"type":"percent","value":10},{"min":100,"type":"fixed_cart","value":50000}]',
            'panex_login_dark_bg_color' => '#0c1620',
            'panex_login_dark_container_bg' => '#1e293b',
            'panex_login_dark_btn_color' => '#4F46E5',
            'panex_login_dark_btn_text_color' => '#ffffff',
            'panex_login_dark_field_bg' => '#26344c',
            'panex_login_dark_field_text_color' => '#f1f5f9',
            'panex_login_dark_field_border_color' => '#46546a',
            'panex_login_dark_field_focus_color' => '#818cf8',
            'panex_login_loggedin_title_color' => '#1e293b',
            'panex_login_loggedin_desc_color' => '#64748b',
            'panex_login_loggedin_icon_color' => '#4F46E5',
            'panex_login_backlink_bg' => '#4F46E5',
            'panex_login_backlink_text_color' => '#ffffff',
            'panex_login_dark_loggedin_title_color' => '#f1f5f9',
            'panex_login_dark_loggedin_desc_color' => '#94a3b8',
            'panex_login_dark_loggedin_icon_color' => '#818cf8',
            'panex_login_dark_backlink_bg' => '#4F46E5',
            'panex_login_dark_backlink_text_color' => '#ffffff',
            'panex_registration_fields' => array(
                'first_name' => array('id' => 'first_name', 'label' => 'نام', 'type' => 'text', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
                'last_name' => array('id' => 'last_name', 'label' => 'نام خانوادگی', 'type' => 'text', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
                'username' => array('id' => 'username', 'label' => 'نام کاربری', 'type' => 'text', 'width' => 'full', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
                'email' => array('id' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'width' => 'full', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
                'phone' => array('id' => 'phone', 'label' => 'شماره موبایل', 'type' => 'tel', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => true, 'options' => ''),
                'password' => array('id' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
                'password_confirm' => array('id' => 'password_confirm', 'label' => 'تکرار رمز', 'type' => 'password', 'width' => 'half', 'required' => true, 'enabled' => true, 'builtin' => true, 'show_register' => true, 'show_profile' => false, 'options' => ''),
                'display_name' => array('id' => 'display_name', 'label' => 'نام نمایشی', 'type' => 'text', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => false, 'show_profile' => true, 'options' => ''),
                'description' => array('id' => 'description', 'label' => 'درباره من', 'type' => 'textarea', 'width' => 'full', 'required' => false, 'enabled' => true, 'builtin' => true, 'show_register' => false, 'show_profile' => true, 'options' => ''),
            ),
        );

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }

    private static function create_default_pages() {
        // Remove old separate pages that exist with old shortcodes
        $old_slugs = array('login', 'register', 'edit_profile', 'ورود', 'عضویت', 'ویرایش-پروفایل');
        foreach ($old_slugs as $slug) {
            $old = get_page_by_path($slug, OBJECT, 'page');
            if ($old && (
                strpos($old->post_content, '[panex_login_form]') !== false ||
                strpos($old->post_content, '[panex_register_form]') !== false ||
                strpos($old->post_content, '[panex_edit_profile]') !== false
            )) {
                wp_delete_post($old->ID, true);
            }
        }

        // Unified auth page (login + register)
        $auth_slug = 'ورود-عضویت';
        $existing = get_page_by_path($auth_slug, OBJECT, 'page');
        if ($existing && strpos($existing->post_content, '[panex_auth]') === false) {
            // Page exists but has wrong content - update it
            wp_update_post(array(
                'ID' => $existing->ID,
                'post_content' => '[panex_auth]',
            ));
        }
        if (!$existing) {
            $auth_id = wp_insert_post(array(
                'post_title' => 'ورود / عضویت',
                'post_content' => '[panex_auth]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => $auth_slug,
            ));
            if ($auth_id && !is_wp_error($auth_id)) {
                update_option('panex_auth_page_id', $auth_id);
            }
        } else {
            update_option('panex_auth_page_id', $existing->ID);
        }

        // Panel page (fallback for non-WooCommerce)
        $panel_slug = 'panel';
        $existing_panel = get_page_by_path($panel_slug, OBJECT, 'page');
        if ($existing_panel && strpos($existing_panel->post_content, '[panex_dashboard]') === false) {
            wp_update_post(array(
                'ID' => $existing_panel->ID,
                'post_content' => '[panex_dashboard]',
            ));
        }
        if (!$existing_panel) {
            $panel_id = wp_insert_post(array(
                'post_title' => 'پنل کاربری',
                'post_content' => '[panex_dashboard]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => $panel_slug,
            ));
            if ($panel_id && !is_wp_error($panel_id)) {
                update_option('panex_panel_page_id', $panel_id);
            }
        } else {
            update_option('panex_panel_page_id', $existing_panel->ID);
        }

        // Order tracking page
        $tracking_slug = 'پیگیری-سفارش';
        $existing_tracking = get_page_by_path($tracking_slug, OBJECT, 'page');
        if ($existing_tracking && strpos($existing_tracking->post_content, '[panex_order_tracking]') === false) {
            wp_update_post(array(
                'ID' => $existing_tracking->ID,
                'post_content' => '[panex_order_tracking]',
            ));
        }
        if (!$existing_tracking) {
            $tracking_id = wp_insert_post(array(
                'post_title' => 'پیگیری سفارش',
                'post_content' => '[panex_order_tracking]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => $tracking_slug,
            ));
            if ($tracking_id && !is_wp_error($tracking_id)) {
                update_option('panex_tracking_page_id', $tracking_id);
            }
        } else {
            update_option('panex_tracking_page_id', $existing_tracking->ID);
        }
    }

    public static function migrate_activity_log() {
        if (get_option('panex_activity_migrated')) return;
        global $wpdb;
        $table = $wpdb->prefix . 'panex_activity_log';
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        if ($count > 0) { update_option('panex_activity_migrated', '1'); return; }

        $results = $wpdb->get_results("SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'panex_login_history'");
        $inserted = 0;
        foreach ($results as $row) {
            $history = maybe_unserialize($row->meta_value);
            if (!is_array($history)) continue;
            foreach ($history as $entry) {
                $wpdb->insert($table, array(
                    'user_id' => $row->user_id,
                    'type' => $entry['type'] ?? 'login',
                    'description' => $entry['description'] ?? '',
                    'ip' => $entry['ip'] ?? '',
                    'user_agent' => isset($entry['user_agent']) ? substr($entry['user_agent'], 0, 255) : '',
                    'created_at' => $entry['time'] ?? current_time('mysql'),
                ));
                $inserted++;
            }
        }
        update_option('panex_activity_migrated', '1');
    }
}
