<?php
defined('ABSPATH') || exit;

class Panex_SMS {

    private static $instance = null;
    private $provider;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->provider = Panex::get_option('sms_provider', 'mellipayamak');
    }

    public function send($to, $message) {
        $method = 'send_' . $this->provider;
        if (method_exists($this, $method)) {
            return $this->$method($to, $message);
        }
        return false;
    }

    public function send_pattern($to, $type, $args = array()) {
        $pattern_map = array(
            'otp'               => 'sms_pattern_otp',
            'password_reset'    => 'sms_pattern_password_reset',
            'new_order_admin'   => 'sms_pattern_new_order_admin',
            'new_order_customer'=> 'sms_pattern_new_order_customer',
        );
        $opt_key = isset($pattern_map[$type]) ? $pattern_map[$type] : '';
        $pattern = $opt_key ? Panex::get_option($opt_key, '') : '';
        if (!empty($pattern)) {
            $method = 'send_pattern_' . $this->provider;
            if (method_exists($this, $method)) {
                return $this->$method($to, $pattern, $args);
            }
        }
        return $this->send($to, implode("\n", $args));
    }

    private function http_post($url, $data, $headers = array()) {
        $args = array(
            'body' => is_string($data) ? $data : json_encode($data),
            'timeout' => 15,
            'headers' => array_merge(array(
                'Content-Type' => 'application/json',
            ), $headers),
        );
        $response = wp_remote_post($url, $args);
        if (is_wp_error($response)) return false;
        return wp_remote_retrieve_body($response);
    }

    /* ===== Kavehnegar ===== */

    private function send_kavehnegar($to, $message) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $data = array('receptor' => $to, 'message' => $message);
        return $this->http_post('https://api.kavenegar.com/v1/' . $api_key . '/sms/send.json', $data);
    }

    private function send_pattern_kavehnegar($to, $pattern, $args) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $data = array('receptor' => $to, 'template' => $pattern);
        foreach ($args as $i => $arg) {
            $data['token' . ($i === 0 ? '' : ($i + 1))] = $arg;
        }
        return $this->http_post('https://api.kavenegar.com/v1/' . $api_key . '/verify/lookup.json', $data);
    }

    /* ===== Sabanovin ===== */

    private function send_sabanovin($to, $message) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $sender = Panex::get_option('sms_sender', '');
        $data = array('gateway' => $sender, 'to' => $to, 'text' => $message);
        return $this->http_post('https://api.sabanovin.com/v1/' . $api_key . '/sms/send.json', $data);
    }

    /* ===== sms.ir ===== */

    private function send_smsir($to, $message) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $sender = Panex::get_option('sms_sender', '');
        $data = array('mobile' => $to, 'message' => $message, 'sender' => $sender);
        return $this->http_post('https://api.sms.ir/v1/send', $data, array('X-API-KEY' => $api_key));
    }

    private function send_pattern_smsir($to, $pattern, $args) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $data = array('mobile' => $to, 'templateId' => $pattern, 'parameter' => $args);
        return $this->http_post('https://api.sms.ir/v1/send/verify', $data, array('X-API-KEY' => $api_key));
    }

    /* ===== MelliPayamak ===== */

    private function mellipayamak_post($url, $data) {
        $args = array(
            'body' => http_build_query($data),
            'timeout' => 20,
            'headers' => array('Content-Type' => 'application/x-www-form-urlencoded'),
        );
        $response = wp_remote_post($url, $args);
        if (is_wp_error($response)) return false;
        return array(
            'code' => wp_remote_retrieve_response_code($response),
            'body' => wp_remote_retrieve_body($response),
        );
    }

    private function mellipayamak_success($res) {
        if ($res === false || empty($res['body'])) return false;
        // HTTP non-200 → definitely failed
        if ($res['code'] >= 400) return false;

        // Try JSON
        $json = json_decode($res['body'], true);
        if ($json !== null) {
            // REST API: {"Result": recId} with recId > 0
            if (isset($json['Result'])) return intval($json['Result']) > 0;
            // If we got valid JSON with a 200 status, assume success
            return true;
        }

        // Plain text response (old API): numeric recId > 0
        $body = trim($res['body']);
        if (is_numeric($body)) return intval($body) > 0;

        // Non-empty response with 200 → likely sent
        return true;
    }

    private function send_mellipayamak($to, $message) {
        $username = Panex::get_option('sms_username', '');
        $password = Panex::get_option('sms_password', '');
        if (empty($username) || empty($password)) return false;

        $data = array(
            'username' => $username,
            'password' => $password,
            'to' => $to,
            'from' => Panex::get_option('sms_sender', ''),
            'text' => $message,
        );

        // Try REST API
        $res = $this->mellipayamak_post('https://rest.payamak-panel.com/api/SendSMS/SendSMS', $data);
        if ($this->mellipayamak_success($res)) return true;

        // Fallback: old API
        $res = $this->mellipayamak_post('https://api.payamak-panel.com/api/SendSMS/SendSMS', $data);
        return $this->mellipayamak_success($res);
    }

    private function send_pattern_mellipayamak($to, $pattern, $args) {
        $username = Panex::get_option('sms_username', '');
        $password = Panex::get_option('sms_password', '');
        if (empty($username) || empty($password)) return false;

        $data = array(
            'username' => $username,
            'password' => $password,
            'to' => $to,
            'bodyId' => (int)$pattern,
            'text' => implode(';', $args),
        );

        // Try REST API
        $res = $this->mellipayamak_post('https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', $data);
        if ($this->mellipayamak_success($res)) return true;

        // Fallback: old API
        $res = $this->mellipayamak_post('https://api.payamak-panel.com/api/SendSMS/BaseServiceNumber', $data);
        return $this->mellipayamak_success($res);
    }

    /* ===== ippanel ===== */

    private function send_ippanel($to, $message) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $sender = Panex::get_option('sms_sender', '');
        $data = array('recipient' => $to, 'message' => $message, 'sender' => $sender);
        return $this->http_post('https://api.ippanel.com/v1/sms/send', $data, array('Authorization' => 'AccessKey ' . $api_key));
    }

    private function send_pattern_ippanel($to, $pattern, $args) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $sender = Panex::get_option('sms_sender', '');
        $data = array('recipient' => $to, 'sender' => $sender, 'pattern_code' => $pattern, 'variable' => $args);
        return $this->http_post('https://api.ippanel.com/v1/sms/pattern/normal/send', $data, array('Authorization' => 'AccessKey ' . $api_key));
    }

    /* ===== Farazsms ===== */

    private function send_farazsms($to, $message) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $sender = Panex::get_option('sms_sender', '');
        $data = array('to' => $to, 'text' => $message, 'sender' => $sender);
        return $this->http_post('https://api.farazsms.com/v1/send', $data, array('Authorization' => 'Bearer ' . $api_key));
    }

    private function send_pattern_farazsms($to, $pattern, $args) {
        $api_key = Panex::get_option('sms_password', '');
        if (empty($api_key)) return false;
        $data = array('to' => $to, 'pattern_code' => $pattern, 'values' => $args);
        return $this->http_post('https://api.farazsms.com/v1/send/pattern', $data, array('Authorization' => 'Bearer ' . $api_key));
    }
}
