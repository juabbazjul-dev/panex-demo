<?php
defined('ABSPATH') || exit;

class Panex_Notifications {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('panex_user_registered', array($this, 'welcome_notification'));
        add_action('user_register', array($this, 'admin_new_user_notification'));
    }

    public function welcome_notification($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';

        $wpdb->insert($table, array(
            'title' => __('خوش آمدید!', 'panex'),
            'content' => sprintf(
                __('به سایت ما خوش آمدید %s! از این به بعد می‌توانید از پنل کاربری خود استفاده کنید.', 'panex'),
                get_userdata($user_id)->display_name
            ),
            'user_ids' => (string) $user_id,
        ));
    }

    public function admin_new_user_notification($user_id) {
        $admin_email = get_option('admin_email');
        $user = get_userdata($user_id);

        $subject = sprintf(__('کاربر جدید ثبت نام کرد: %s', 'panex'), $user->user_login);
        $message = sprintf(
            __('کاربر جدیدی در سایت ثبت نام کرد.' . "\n\n" . 'نام کاربری: %s' . "\n" . 'ایمیل: %s', 'panex'),
            $user->user_login,
            $user->user_email
        );

        wp_mail($admin_email, $subject, $message);
    }
}

Panex_Notifications::get_instance();
