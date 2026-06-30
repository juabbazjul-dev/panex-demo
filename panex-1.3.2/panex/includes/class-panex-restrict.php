<?php
defined('ABSPATH') || exit;

class Panex_Restrict {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_shortcode('panex_restrict', array($this, 'restrict_content'));
        add_shortcode('panex_restrict_role', array($this, 'restrict_by_role'));
        add_shortcode('panex_restrict_user', array($this, 'restrict_by_user'));
        add_filter('the_content', array($this, 'filter_content'));
    }

    public function restrict_content($atts, $content = null) {
        if (!is_user_logged_in()) {
            return '<div class="panex-restrict-message">' .
                sprintf(__('برای مشاهده این محتوا باید <a href="%s">وارد</a> شوید.', 'panex'), Panex::get_auth_page_url()) .
                '</div>';
        }

        $atts = shortcode_atts(array(
            'roles' => '',
            'users' => '',
        ), $atts);

        $user = wp_get_current_user();

        if (!empty($atts['roles'])) {
            $allowed_roles = array_map('trim', explode(',', $atts['roles']));
            if (!array_intersect($user->roles, $allowed_roles)) {
                return '<div class="panex-restrict-message">' . __('شما دسترسی به این محتوا را ندارید.', 'panex') . '</div>';
            }
        }

        if (!empty($atts['users'])) {
            $allowed_users = array_map('trim', explode(',', $atts['users']));
            if (!in_array((string) $user->ID, $allowed_users)) {
                return '<div class="panex-restrict-message">' . __('شما دسترسی به این محتوا را ندارید.', 'panex') . '</div>';
            }
        }

        return do_shortcode($content);
    }

    public function restrict_by_role($atts, $content = null) {
        $atts = shortcode_atts(array(
            'roles' => '',
            'message' => __('شما دسترسی به این محتوا را ندارید.', 'panex'),
        ), $atts);

        if (empty($atts['roles'])) return '';

        if (!is_user_logged_in()) return '<div class="panex-restrict-message">' . esc_html($atts['message']) . '</div>';

        $user = wp_get_current_user();
        $allowed_roles = array_map('trim', explode(',', $atts['roles']));

        if (!array_intersect($user->roles, $allowed_roles)) {
            return '<div class="panex-restrict-message">' . esc_html($atts['message']) . '</div>';
        }

        return do_shortcode($content);
    }

    public function restrict_by_user($atts, $content = null) {
        $atts = shortcode_atts(array(
            'users' => '',
            'message' => __('شما دسترسی به این محتوا را ندارید.', 'panex'),
        ), $atts);

        if (empty($atts['users'])) return '';
        if (!is_user_logged_in()) return '<div class="panex-restrict-message">' . esc_html($atts['message']) . '</div>';

        $user = wp_get_current_user();
        $allowed_users = array_map('trim', explode(',', $atts['users']));

        if (!in_array((string) $user->ID, $allowed_users)) {
            return '<div class="panex-restrict-message">' . esc_html($atts['message']) . '</div>';
        }

        return do_shortcode($content);
    }

    public function filter_content($content) {
        if (is_admin()) return $content;

        static $restricted_posts = null;
        if ($restricted_posts === null) {
            $restricted_posts = get_option('panex_restricted_posts', array());
        }

        if (empty($restricted_posts)) return $content;

        $post_id = get_the_ID();

        if (!isset($restricted_posts[$post_id])) return $content;

        $rules = $restricted_posts[$post_id];

        if (!is_user_logged_in()) {
            return '<div class="panex-restrict-message">' .
                sprintf(__('برای مشاهده این مطلب باید <a href="%s">وارد</a> شوید.', 'panex'), Panex::get_auth_page_url()) .
                '</div>';
        }

        $user = wp_get_current_user();

        if (!empty($rules['roles'])) {
            if (!array_intersect($user->roles, $rules['roles'])) {
                return '<div class="panex-restrict-message">' . __('شما دسترسی به این محتوا را ندارید.', 'panex') . '</div>';
            }
        }

        return $content;
    }
}

Panex_Restrict::get_instance();
