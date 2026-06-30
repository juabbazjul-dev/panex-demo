<?php
defined('ABSPATH') || exit;

class Panex_Ajax {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('wp_ajax_panex_get_user_data', array($this, 'get_user_data'));
        add_action('wp_ajax_nopriv_panex_check_username', array($this, 'check_username'));
        add_action('wp_ajax_nopriv_panex_check_email', array($this, 'check_email'));
    }

    public function get_user_data() {
        check_ajax_referer('panex_nonce', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }

        $user = get_userdata($user_id);
        wp_send_json_success(array(
            'id' => $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'avatar' => get_avatar_url($user_id, array('size' => 80)),
            'registered' => $user->user_registered,
        ));
    }

    public function check_username() {
        check_ajax_referer('panex_nonce', 'nonce');
        $username = sanitize_user($_POST['username']);
        if (username_exists($username)) {
            wp_send_json_error(array('message' => __('این نام کاربری قبلا ثبت شده است.', 'panex')));
        }
        wp_send_json_success(array('message' => __('نام کاربری قابل استفاده است.', 'panex')));
    }

    public function check_email() {
        check_ajax_referer('panex_nonce', 'nonce');
        $email = sanitize_email($_POST['email']);
        if (email_exists($email)) {
            wp_send_json_error(array('message' => __('این ایمیل قبلا ثبت شده است.', 'panex')));
        }
        wp_send_json_success(array('message' => __('ایمیل قابل استفاده است.', 'panex')));
    }
}

Panex_Ajax::get_instance();
