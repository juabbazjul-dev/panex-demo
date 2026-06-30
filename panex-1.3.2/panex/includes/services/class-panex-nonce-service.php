<?php
defined('ABSPATH') || exit;

class Panex_Nonce_Service {

    private $prefix = 'panex_';

    public function create($action) {
        return wp_create_nonce($this->prefix . $action);
    }

    public function verify($action, $nonce_value = null, $nonce_key = 'nonce') {
        if ($nonce_value === null) {
            $nonce_value = isset($_REQUEST[$nonce_key]) ? $_REQUEST[$nonce_key] : '';
        }
        return (bool) wp_verify_nonce($nonce_value, $this->prefix . $action);
    }

    public function verify_ajax($action, $nonce_key = 'nonce') {
        return check_ajax_referer($this->prefix . $action, $nonce_key, false);
    }

    public function field($action, $name = '_wpnonce', $echo = true) {
        return wp_nonce_field($this->prefix . $action, $name, true, $echo);
    }

    public function get_actions() {
        return array(
            'admin_order',
            'track_order',
            'create_ticket',
            'reply_ticket',
            'close_ticket',
            'get_ticket',
            'login',
            'register',
            'send_otp',
            'send_reset_otp',
            'verify_reset_otp',
            'change_password_otp',
            'load_tab',
            'submit_review',
            'save_address',
            'delete_address',
            'order_details',
            'dismiss_notification',
            'track_activity',
            'test_sms',
            'admin_get_order',
            'admin_update_status',
            'admin_advance_stage',
            'admin_set_stage',
            'admin_send_sms',
            'admin_get_ticket',
            'admin_reply_ticket',
            'admin_close_ticket',
        );
    }

    public function localize_data() {
        $nonces = array();
        foreach ($this->get_actions() as $action) {
            $nonces[$action . '_nonce'] = $this->create($action);
        }
        return $nonces;
    }
}
