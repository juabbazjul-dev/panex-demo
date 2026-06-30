<?php
defined('ABSPATH') || exit;

class Panex_Assets {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin'));
        add_action('login_enqueue_scripts', array($this, 'enqueue_login'));
    }

    private function is_panex_page() {
        global $post;
        if (!$post) return false;
        $panex_content = array('[panex_auth]', '[panex_dashboard]', '[panex_edit_profile]', '[panex_login_form]', '[panex_register_form]', '[panex_order_tracking]');
        foreach ($panex_content as $sc) {
            if (strpos($post->post_content, $sc) !== false) return true;
        }
        return false;
    }

    private function is_tracking_page() {
        if (get_query_var('panex_page') === 'track-order') return true;
        global $post;
        if ($post && has_shortcode($post->post_content, 'panex_order_tracking')) return true;
        return false;
    }

    public function enqueue_frontend() {
        $is_wc_endpoint = function_exists('is_wc_endpoint_url') && (is_wc_endpoint_url('panex-dashboard') || is_wc_endpoint_url('panex-orders') || is_wc_endpoint_url('panex-downloads') || is_wc_endpoint_url('panex-support') || is_wc_endpoint_url('panex-profile'));

        $is_myaccount_dashboard = function_exists('is_account_page') && is_account_page() && !get_query_var('orders') && !get_query_var('downloads') && !get_query_var('edit-account') && !get_query_var('edit-address') && !get_query_var('payment-methods') && !get_query_var('lost-password') && !get_query_var('customer-logout') && !get_query_var('panex-orders') && !get_query_var('panex-downloads') && !get_query_var('panex-support') && !get_query_var('panex-profile');

        $is_panex_page = $this->is_panex_page();

        // Tracking page
        if ($this->is_tracking_page()) {
            $this->enqueue_fonts();
            $react_js = PANEX_PATH . 'assets/orderqa/orderqa.js';
            if (file_exists($react_js)) {
                $js_ver = PANEX_VERSION;
                $css_ver = PANEX_VERSION;
                wp_enqueue_style('panex-orderqa', PANEX_ASSETS . 'orderqa/orderqa.css', array(), $css_ver);
                wp_enqueue_script('panex-orderqa', PANEX_ASSETS . 'orderqa/orderqa.js', array(), $js_ver, true);
                wp_add_inline_script('panex-orderqa', 'window.panexRestUrl=' . wp_json_encode(untrailingslashit(rest_url('panex/v1'))) . ';', 'before');
            } else {
                $css_ver = PANEX_VERSION;
                $js_ver = PANEX_VERSION;
                wp_enqueue_style('panex-order-tracking', PANEX_ASSETS . 'css/order-tracking.css', array(), $css_ver);
                wp_enqueue_script('panex-order-tracking', PANEX_ASSETS . 'js/order-tracking.js', array('jquery'), $js_ver, true);
                $this->localize('panex-order-tracking');
            }
            return;
        }

        if (!$is_panex_page && !get_query_var('panex_page') && !$is_wc_endpoint && !$is_myaccount_dashboard) return;

        $this->enqueue_fonts();

        if ($this->is_panex_auth_page()) {
            $css_ver = PANEX_VERSION;
            $js_ver = PANEX_VERSION;
            wp_enqueue_style('panex-login', PANEX_ASSETS . 'css/login.css', array(), $css_ver);
            wp_enqueue_script('panex-login', PANEX_ASSETS . 'js/login.js', array('jquery'), $js_ver, true);
            $this->localize('panex-login');
            $this->inline_auth_styles();
            $this->inline_custom_script('panex-login');
            return;
        }

        wp_enqueue_style('panex-panel', PANEX_ASSETS . 'css/panel.css', array(), PANEX_VERSION);
        wp_enqueue_script('panex-panel', PANEX_ASSETS . 'js/panel.js', array('jquery'), PANEX_VERSION, true);
        $this->localize('panex-panel');
        $this->inline_panel_styles();
        $this->inline_custom_script('panex-panel');
    }



    private function is_panex_auth_page() {
        global $post;
        if (!$post) return false;
        $auth_content = array('[panex_auth]', '[panex_login_form]', '[panex_register_form]');
        foreach ($auth_content as $sc) {
            if (strpos($post->post_content, $sc) !== false) return true;
        }
        return false;
    }

    public function enqueue_admin($hook) {
        if (strpos($hook, 'panex') === false) return;

        $this->enqueue_fonts();
        wp_enqueue_style('panex-admin', PANEX_ASSETS . 'css/admin.css', array(), PANEX_VERSION);
        wp_enqueue_script('panex-admin', PANEX_ASSETS . 'js/admin.js', array('jquery'), PANEX_VERSION, true);

        $this->localize('panex-admin');
    }

    public function enqueue_login() {
        $is_panex_login = false;
        if (isset($_GET['redirect_to']) && strpos($_GET['redirect_to'], 'panex') !== false) {
            $is_panex_login = true;
        }
        $referrer = wp_get_referer();
        if ($referrer && strpos($referrer, 'panex') !== false) {
            $is_panex_login = true;
        }
        if ($is_panex_login) {
            $this->enqueue_fonts();
            $css_ver = PANEX_VERSION;
            $js_ver = PANEX_VERSION;
            wp_enqueue_style('panex-login', PANEX_ASSETS . 'css/login.css', array(), $css_ver);
            wp_enqueue_script('panex-login', PANEX_ASSETS . 'js/login.js', array('jquery'), $js_ver, true);
            $this->localize('panex-login');
            $this->inline_auth_styles();
            $this->inline_custom_script('panex-login');
        }
    }

    private function localize($handle) {
        $nonce_svc = Panex::service('nonce');
        $data = array(
            'ajax_url' => site_url('/wp-admin/admin-ajax.php'),
            'rest_url' => rest_url('panex/v1/load-tab'),
            'nonce' => wp_create_nonce('panex_nonce'),
            'rest_nonce' => wp_create_nonce('wp_rest'),
            'is_rtl' => is_rtl() ? '1' : '0',
            'auth_url' => Panex::get_auth_page_url(),
            'panel_url' => Panex::get_panel_url(),
            'track_url' => Panex::get_tracking_url(),
        );
        if ($nonce_svc) {
            $data = array_merge($data, $nonce_svc->localize_data());
        }
        wp_localize_script($handle, 'panex_ajax', $data);
    }

    private function inline_auth_styles() {
        $cached = get_transient('panex_auth_inline_css');
        if ($cached !== false) {
            wp_add_inline_style('panex-login', $cached);
            return;
        }
        $primary = Panex::get_option('primary_color', '');
        if (empty($primary)) {
            $primary = '#4F46E5';
        } elseif (strpos($primary, '#') !== 0) {
            $primary = '#' . $primary;
        }

        $css = '';

        // ===== Light Mode Colors =====
        $bg_color = Panex::get_option('login_bg_color', '');
        if ($bg_color) {
            $css .= ".pnx-auth-light{background:{$bg_color}!important}";
        }
        $bg_gradient = Panex::get_option('login_bg_gradient', '');
        if (!empty($bg_gradient)) {
            $css .= ".pnx-auth-light{background:{$bg_gradient}!important}";
        }
        $container_bg = Panex::get_option('login_container_bg', '');
        if ($container_bg) {
            $css .= ".pnx-auth-light .pnx-auth-container{background:{$container_bg}!important}";
        }
        $btn_color = Panex::get_option('login_btn_color', '');
        if ($btn_color) {
            $shadow = $this->hex_to_rgba($btn_color, 0.25);
            $shadow_hover = $this->hex_to_rgba($btn_color, 0.3);
            $css .= "html body .pnx-auth-light .pnx-btn.pnx-btn-primary{background:{$btn_color}!important;background-color:{$btn_color}!important;box-shadow:0 4px 16px {$shadow}!important}";
            $hover = $this->darken_color($btn_color, 15);
            $css .= "html body .pnx-auth-light .pnx-btn.pnx-btn-primary:hover:not(:disabled){background-color:{$hover}!important;background:{$hover}!important;box-shadow:0 8px 28px {$shadow_hover}!important}";
        }
        $btn_text_color = Panex::get_option('login_btn_text_color', '');
        if ($btn_text_color) {
            $css .= "html body .pnx-auth-light .pnx-btn.pnx-btn-primary{color:{$btn_text_color}!important}";
        }
        $field_bg = Panex::get_option('login_field_bg', '');
        if ($field_bg) {
            $css .= ".pnx-auth-light .pnx-input{background:{$field_bg}!important}";
        }
        $field_text_color = Panex::get_option('login_field_text_color', '');
        if ($field_text_color) {
            $css .= ".pnx-auth-light .pnx-input{color:{$field_text_color}!important}";
        }
        $field_border_color = Panex::get_option('login_field_border_color', '');
        if ($field_border_color) {
            $css .= ".pnx-auth-light .pnx-input{border-color:{$field_border_color}!important}";
        }
        $field_focus_color = Panex::get_option('login_field_focus_color', '');
        if ($field_focus_color) {
            $css .= ".pnx-auth-light .pnx-input:focus{border-color:{$field_focus_color}!important}";
        }

        // ===== Dark Mode Colors =====
        $dark_bg_color = Panex::get_option('login_dark_bg_color', '');
        if ($dark_bg_color) {
            $css .= ".pnx-auth-dark{background:{$dark_bg_color}!important}";
        }
        $dark_bg_gradient = Panex::get_option('login_dark_bg_gradient', '');
        if (!empty($dark_bg_gradient)) {
            $css .= ".pnx-auth-dark{background:{$dark_bg_gradient}!important}";
        }
        $dark_container_bg = Panex::get_option('login_dark_container_bg', '');
        if ($dark_container_bg) {
            $css .= ".pnx-auth-dark .pnx-auth-container{background:{$dark_container_bg}!important}";
        }
        $dark_btn_color = Panex::get_option('login_dark_btn_color', '');
        if ($dark_btn_color) {
            $shadow = $this->hex_to_rgba($dark_btn_color, 0.25);
            $shadow_hover = $this->hex_to_rgba($dark_btn_color, 0.3);
            $css .= "html body .pnx-auth-dark .pnx-btn.pnx-btn-primary{background:{$dark_btn_color}!important;background-color:{$dark_btn_color}!important;box-shadow:0 4px 20px {$shadow}!important}";
            $hover = $this->darken_color($dark_btn_color, 15);
            $css .= "html body .pnx-auth-dark .pnx-btn.pnx-btn-primary:hover:not(:disabled){background-color:{$hover}!important;background:{$hover}!important;box-shadow:0 8px 32px {$shadow_hover}!important}";
        }
        $dark_btn_text_color = Panex::get_option('login_dark_btn_text_color', '');
        if ($dark_btn_text_color) {
            $css .= "html body .pnx-auth-dark .pnx-btn.pnx-btn-primary{color:{$dark_btn_text_color}!important}";
        }
        $dark_field_bg = Panex::get_option('login_dark_field_bg', '#26344c');
        if ($dark_field_bg) {
            $css .= ".pnx-auth-dark .pnx-input{background:{$dark_field_bg}!important}";
        }
        $dark_field_text_color = Panex::get_option('login_dark_field_text_color', '#f1f5f9');
        if ($dark_field_text_color) {
            $css .= ".pnx-auth-dark .pnx-input{color:{$dark_field_text_color}!important}";
        }
        $dark_field_border_color = Panex::get_option('login_dark_field_border_color', '#46546a');
        if ($dark_field_border_color) {
            $css .= ".pnx-auth-dark .pnx-input{border-color:{$dark_field_border_color}!important}";
        }
        $dark_field_focus_color = Panex::get_option('login_dark_field_focus_color', '#4F46E5');
        if ($dark_field_focus_color) {
            $css .= ".pnx-auth-dark .pnx-input:focus{border-color:{$dark_field_focus_color}!important}";
        }

        // ===== Shared Styles (applies to both themes) =====
        $container_radius = Panex::get_option('login_container_radius', '');
        if ($container_radius) {
            $css .= ".pnx-auth-light .pnx-auth-container,.pnx-auth-dark .pnx-auth-container{border-radius:{$container_radius}px!important}";
        }
        $btn_radius = Panex::get_option('login_btn_radius', '');
        if ($btn_radius) {
            $css .= "html body .pnx-auth-light .pnx-btn.pnx-btn-primary,html body .pnx-auth-dark .pnx-btn.pnx-btn-primary{border-radius:{$btn_radius}px!important}";
        }
        $field_radius = Panex::get_option('login_field_radius', '');
        if ($field_radius) {
            $css .= ".pnx-auth-light .pnx-input,.pnx-auth-dark .pnx-input{border-radius:{$field_radius}px!important}";
        }

        $arrow = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='#9ca3af' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
        $arrow_focus = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='{$primary}' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
        $dark_arrow = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='#94a3b8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
        $dark_arrow_focus = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='{$primary}' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");

        $css .= ".pnx-date-selects{display:flex;gap:8px;width:100%}.pnx-date-selects select{flex:1;padding:12px 14px;padding-left:36px;border:1.5px solid var(--pnx-border,#E5E5E5);border-radius:10px;font-size:13px;font-weight:500;background:#fff url(\"data:image/svg+xml,{$arrow}\") left 12px center no-repeat;background-size:14px;color:var(--pnx-text,#222222);cursor:pointer;transition:all .2s ease;appearance:none;-webkit-appearance:none;-moz-appearance:none}.pnx-date-selects select:focus{border-color:{$primary};box-shadow:0 0 0 3px {$primary}1a;outline:none;background-image:url(\"data:image/svg+xml,{$arrow_focus}\")}.pnx-date-selects select:hover{border-color:#E5E5E5;box-shadow:0 1px 3px rgba(0,0,0,.04)}";

        // Dark mode date selectors
        $dark_sel_bg = $dark_field_bg ?: '#26344c';
        $dark_sel_border = $dark_field_border_color ?: '#46546a';
        $dark_sel_text = $dark_field_text_color ?: '#f1f5f9';
        $css .= ".pnx-auth-dark .pnx-date-selects select{background:{$dark_sel_bg} url(\"data:image/svg+xml,{$dark_arrow}\") left 12px center no-repeat;background-size:14px;border-color:{$dark_sel_border};color:{$dark_sel_text}}";
        $css .= ".pnx-auth-dark .pnx-date-selects select:focus{border-color:{$primary};background-image:url(\"data:image/svg+xml,{$dark_arrow_focus}\")}";
        $css .= ".pnx-auth-dark .pnx-date-selects select:hover{border-color:{$dark_sel_border}}";

        // ===== Logged-in Page Styles =====
        $loggedin_style = 'text-align:center;padding:60px 40px;';
        $css .= ".pnx-auth-loggedin{{$loggedin_style}}";
        $icon_color = Panex::get_option('login_loggedin_icon_color', '#4F46E5');
        $css .= ".pnx-auth-loggedin-icon{margin-bottom:16px;stroke:{$icon_color}!important}";
        $dark_icon_color = Panex::get_option('login_dark_loggedin_icon_color', '#818cf8');
        $css .= ".pnx-auth-dark .pnx-auth-loggedin-icon{stroke:{$dark_icon_color}!important}";
        $title_color = Panex::get_option('login_loggedin_title_color', '#1e293b');
        $css .= ".pnx-auth-light .pnx-auth-loggedin-title{color:{$title_color}!important}";
        $desc_color = Panex::get_option('login_loggedin_desc_color', '#64748b');
        $css .= ".pnx-auth-light .pnx-auth-loggedin-desc{color:{$desc_color}!important}";
        $dark_title_color = Panex::get_option('login_dark_loggedin_title_color', '#f1f5f9');
        $css .= ".pnx-auth-dark .pnx-auth-loggedin-title{color:{$dark_title_color}!important}";
        $dark_desc_color = Panex::get_option('login_dark_loggedin_desc_color', '#94a3b8');
        $css .= ".pnx-auth-dark .pnx-auth-loggedin-desc{color:{$dark_desc_color}!important}";

        // ===== Back-link Styles =====
        $bl_bg = Panex::get_option('login_backlink_bg', '#4F46E5');
        $bl_color = Panex::get_option('login_backlink_text_color', '#ffffff');
        $bl_shadow = $this->hex_to_rgba($bl_bg, 0.2);
        $bl_shadow_hover = $this->hex_to_rgba($bl_bg, 0.3);
        $css .= ".pnx-back-link{background-color:{$bl_bg}!important;color:{$bl_color}!important;box-shadow:0 4px 6px -1px {$bl_shadow},0 2px 4px -1px {$this->hex_to_rgba($bl_bg,0.1)}!important}";
        $css .= ".pnx-back-link svg{stroke:{$bl_color}!important}";
        $bl_hover = $this->darken_color($bl_bg, 15);
        $css .= ".pnx-back-link:hover{background-color:{$bl_hover}!important;box-shadow:0 10px 15px -3px {$bl_shadow_hover}!important;color:{$bl_color}!important}";
        $dark_bl_bg = Panex::get_option('login_dark_backlink_bg', '#4F46E5');
        $dark_bl_color = Panex::get_option('login_dark_backlink_text_color', '#ffffff');
        $dark_bl_shadow = $this->hex_to_rgba($dark_bl_bg, 0.3);
        $dark_bl_shadow_hover = $this->hex_to_rgba($dark_bl_bg, 0.4);
        $dark_bl_hover = $this->darken_color($dark_bl_bg, 15);
        $css .= ".pnx-back-link-wrapper.pnx-auth-dark .pnx-back-link{background-color:{$dark_bl_bg}!important;box-shadow:0 4px 6px -1px {$dark_bl_shadow}!important}";
        $css .= ".pnx-back-link-wrapper.pnx-auth-dark .pnx-back-link:hover{background-color:{$dark_bl_hover}!important;box-shadow:0 10px 15px -3px {$dark_bl_shadow_hover}!important}";

        $extra_css = Panex::get_option('custom_css', '');
        if (!empty($extra_css)) $css .= "\n" . $extra_css;

        set_transient('panex_auth_inline_css', $css, DAY_IN_SECONDS);
        wp_add_inline_style('panex-login', $css);
    }

    private function inline_custom_script($handle) {
        $custom_js = Panex::get_option('custom_js', '');
        if (!empty($custom_js)) {
            wp_add_inline_script($handle, $custom_js);
        }
    }

    private function darken_color($hex, $percent) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $r = max(0, min(255, $r - ($r * $percent / 100)));
        $g = max(0, min(255, $g - ($g * $percent / 100)));
        $b = max(0, min(255, $b - ($b * $percent / 100)));
        return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
    }

    private function hex_to_rgba($hex, $opacity) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "rgba({$r},{$g},{$b},{$opacity})";
    }

    private function inline_panel_styles() {
        $cached = get_transient('panex_panel_inline_css');
        if ($cached !== false) {
            wp_add_inline_style('panex-panel', $cached);
            return;
        }
        $primary = Panex::get_option('primary_color', '');
        if (empty($primary)) {
            $primary = '#4F46E5';
        } elseif (strpos($primary, '#') !== 0) {
            $primary = '#' . $primary;
        }
        $secondary = Panex::get_option('secondary_color', '#a29bfe');
        $panel_theme = Panex::get_option('panel_theme', 'theme1');
        $arrow = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='#9ca3af' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
        $arrow_focus = urlencode("<svg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='{$primary}' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");

        $panel_bg = Panex::get_option('panel_bg', '');
        $panel_card_bg = Panex::get_option('panel_card_bg', '');
        $panel_header_bg = Panex::get_option('panel_header_bg', '');
        $panel_text_color = Panex::get_option('panel_text_color', '');
        $panel_text_muted = Panex::get_option('panel_text_muted', '');
        $panel_border_color = Panex::get_option('panel_border_color', '');

        $panel_dark_bg = Panex::get_option('panel_dark_bg', '');
        $panel_dark_card_bg = Panex::get_option('panel_dark_card_bg', '');
        $panel_dark_text_color = Panex::get_option('panel_dark_text_color', '');
        $panel_dark_text_muted = Panex::get_option('panel_dark_text_muted', '');
        $panel_dark_border_color = Panex::get_option('panel_dark_border_color', '');
        $panel_dark_header_bg = Panex::get_option('panel_dark_header_bg', '');
        $panel_hero_bg = Panex::get_option('panel_hero_bg', '');
        $panel_dark_hero_bg = Panex::get_option('panel_dark_hero_bg', '');
        $panel_btn_primary = Panex::get_option('panel_btn_primary', '');
        $panel_dark_btn_primary = Panex::get_option('panel_dark_btn_primary', '');
        $panel_btn_outline = Panex::get_option('panel_btn_outline', '');
        $panel_dark_btn_outline = Panex::get_option('panel_dark_btn_outline', '');

        $light_vars = '';
        if (!empty($panel_bg)) $light_vars .= "--pnx-bg:{$panel_bg};";
        if (!empty($panel_card_bg)) $light_vars .= "--pnx-card:{$panel_card_bg};";
        if (!empty($panel_header_bg)) {
            $light_vars .= "--pnx-secondary:{$panel_header_bg};";
            $light_vars .= "--panex-secondary:{$panel_header_bg};";
        }
        if (!empty($panel_text_color)) $light_vars .= "--pnx-text:{$panel_text_color};";
        if (!empty($panel_text_muted)) $light_vars .= "--pnx-text-muted:{$panel_text_muted};";
        if (!empty($panel_border_color)) $light_vars .= "--pnx-border:{$panel_border_color};";

        $dark_vars = '';
        if (!empty($panel_dark_bg)) $dark_vars .= "--pnx-bg:{$panel_dark_bg};";
        if (!empty($panel_dark_card_bg)) $dark_vars .= "--pnx-card:{$panel_dark_card_bg};";
        if (!empty($panel_dark_text_color)) $dark_vars .= "--pnx-text:{$panel_dark_text_color};";
        if (!empty($panel_dark_text_muted)) $dark_vars .= "--pnx-text-muted:{$panel_dark_text_muted};";
        if (!empty($panel_dark_border_color)) $dark_vars .= "--pnx-border:{$panel_dark_border_color};";

        $element_overrides = '';
        if (!empty($panel_dark_header_bg)) {
            $element_overrides .= "body.pnx-dark-mode .pnx-profile-card{background:linear-gradient(135deg,{$panel_dark_header_bg},{$panel_dark_header_bg})!important}";
        }
        if (!empty($panel_hero_bg)) {
            $h1 = $this->darken_color($panel_hero_bg, 10);
            $h2 = $this->darken_color($panel_hero_bg, 5);
            $h3 = $this->darken_color($panel_hero_bg, 15);
            $element_overrides .= ".pnx-hero{background:linear-gradient(135deg,{$h1} 0%,{$panel_hero_bg} 40%,{$h2} 70%,{$h3} 100%)}";
        }
        if (!empty($panel_dark_hero_bg)) {
            $dh1 = $this->darken_color($panel_dark_hero_bg, 10);
            $dh2 = $this->darken_color($panel_dark_hero_bg, 5);
            $dh3 = $this->darken_color($panel_dark_hero_bg, 15);
            $element_overrides .= "body.pnx-dark-mode .pnx-hero{background:linear-gradient(135deg,{$dh1} 0%,{$panel_dark_hero_bg} 40%,{$dh2} 70%,{$dh3} 100%)!important}";
        }

        if (!empty($panel_btn_primary)) {
            $b1 = $this->darken_color($panel_btn_primary, 10);
            $b2 = $this->darken_color($panel_btn_primary, 15);
            $element_overrides .= ".pnx-wrapper .pnx-btn-primary{background:linear-gradient(135deg,{$panel_btn_primary},{$b1})!important;box-shadow:0 2px 8px {$panel_btn_primary}33!important}";
            $element_overrides .= ".pnx-wrapper .pnx-btn-primary:hover{box-shadow:0 8px 24px {$panel_btn_primary}4D!important}";
            $element_overrides .= ".pnx-wrapper .pnx-btn-primary:active,.pnx-wrapper .pnx-btn-primary.active,.pnx-wrapper .pnx-btn-primary:focus:active{background:linear-gradient(135deg,{$b2},{$panel_btn_primary})!important;box-shadow:0 2px 4px {$panel_btn_primary}26!important}";
            $element_overrides .= ".pnx-wrapper .pnx-btn-primary:focus-visible{box-shadow:0 0 0 3px {$panel_btn_primary}33!important}";
        }

        if (!empty($panel_dark_btn_primary)) {
            $db1 = $this->darken_color($panel_dark_btn_primary, 10);
            $db2 = $this->darken_color($panel_dark_btn_primary, 15);
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-primary{background:linear-gradient(135deg,{$panel_dark_btn_primary},{$db1})!important;box-shadow:0 2px 8px {$panel_dark_btn_primary}33!important}";
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-primary:hover{box-shadow:0 8px 24px {$panel_dark_btn_primary}4D!important}";
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-primary:active,body.pnx-dark-mode .pnx-wrapper .pnx-btn-primary.active,body.pnx-dark-mode .pnx-wrapper .pnx-btn-primary:focus:active{background:linear-gradient(135deg,{$db2},{$panel_dark_btn_primary})!important;box-shadow:0 2px 4px {$panel_dark_btn_primary}26!important}";
        }

        if (!empty($panel_btn_outline)) {
            $o1 = $this->darken_color($panel_btn_outline, 10);
            $element_overrides .= ".pnx-wrapper .pnx-btn-outline{background:linear-gradient(135deg,{$panel_btn_outline},{$o1})!important;box-shadow:0 4px 16px {$panel_btn_outline}33!important}";
            $element_overrides .= ".pnx-wrapper .pnx-btn-outline:hover{box-shadow:0 8px 24px {$panel_btn_outline}59!important}";
            $element_overrides .= ".pnx-wrapper .pnx-btn-outline:active{box-shadow:0 2px 8px {$panel_btn_outline}26!important}";
        }

        if (!empty($panel_dark_btn_outline)) {
            $do1 = $this->darken_color($panel_dark_btn_outline, 10);
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-outline{background:linear-gradient(135deg,{$panel_dark_btn_outline},{$do1})!important;box-shadow:0 4px 16px {$panel_dark_btn_outline}33!important}";
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-outline:hover{box-shadow:0 8px 24px {$panel_dark_btn_outline}59!important}";
            $element_overrides .= "body.pnx-dark-mode .pnx-wrapper .pnx-btn-outline:active{box-shadow:0 2px 8px {$panel_dark_btn_outline}26!important}";
        }

        $theme_css = '';
        if ($panel_theme === 'theme2') {
            $theme_css = '.pnx-wrapper { --pnx-radius: 8px; --pnx-radius-sm: 6px; --pnx-radius-xs: 4px; } .pnx-hero { border-radius: 0; } .pnx-stat-card, .pnx-card, .pnx-nav, .pnx-profile-card { border-radius: 8px; } .pnx-nav-item { border-radius: 6px; }';
        } elseif ($panel_theme === 'theme3') {
            $theme_css = '.pnx-wrapper { --pnx-radius: 20px; --pnx-radius-sm: 16px; --pnx-radius-xs: 12px; } .pnx-hero { background: linear-gradient(135deg, #222222, #1e1b4b); border-radius: 24px; } .pnx-nav-item { border-radius: 10px; } .pnx-stat-card, .pnx-card, .pnx-nav, .pnx-profile-card { border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }';
        }

        $custom_css = ":root { --panex-primary:{$primary}; --panex-secondary:{$secondary}; {$light_vars} } ";
        if (!empty($dark_vars)) $custom_css .= "body.pnx-dark-mode{{$dark_vars}} ";
        $custom_css .= $element_overrides . $theme_css;
        $custom_css .= ".pnx-date-selects{display:flex;gap:8px;width:100%}.pnx-date-selects select{flex:1;padding:12px 14px;padding-left:36px;border:1.5px solid var(--pnx-border,#E5E5E5);border-radius:10px;font-size:13px;font-weight:500;background:#fff url(\"data:image/svg+xml,{$arrow}\") left 12px center no-repeat;background-size:14px;color:var(--pnx-text,#222222);cursor:pointer;transition:all .2s ease;appearance:none;-webkit-appearance:none;-moz-appearance:none}.pnx-date-selects select:focus{border-color:{$primary};box-shadow:0 0 0 3px {$primary}1a;outline:none;background-image:url(\"data:image/svg+xml,{$arrow_focus}\")}.pnx-date-selects select:hover{border-color:#E5E5E5;box-shadow:0 1px 3px rgba(0,0,0,.04)}";

        $extra_css = Panex::get_option('custom_css', '');
        if (!empty($extra_css)) $custom_css .= "\n" . $extra_css;

        set_transient('panex_panel_inline_css', $custom_css, DAY_IN_SECONDS);
        wp_add_inline_style('panex-panel', $custom_css);
    }

    private function enqueue_fonts() {
        if (Panex::get_option('disable_fonts', '0') !== '1') {
            $css_ver = PANEX_VERSION;
            wp_enqueue_style('panex-fonts', PANEX_ASSETS . 'css/fonts.css', array(), $css_ver);
        }
    }
}

Panex_Assets::get_instance();
