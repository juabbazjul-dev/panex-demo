<?php
defined('ABSPATH') || exit;

class Panex_Login {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_filter('login_url', array($this, 'custom_login_url'), 10, 3);
        add_action('init', array($this, 'register_shortcodes'));
        add_action('wp_ajax_nopriv_panex_login', array($this, 'handle_login'));
        add_action('wp_ajax_nopriv_panex_register', array($this, 'handle_register'));
        add_action('wp_ajax_nopriv_panex_send_otp', array($this, 'send_otp'));
        add_action('wp_ajax_nopriv_panex_verify_otp', array($this, 'verify_otp'));
        add_action('wp_ajax_nopriv_panex_reset_password', array($this, 'handle_reset_password'));
        add_action('wp_ajax_nopriv_panex_send_reset_otp', array($this, 'send_reset_otp'));
        add_action('wp_ajax_nopriv_panex_verify_reset_otp', array($this, 'verify_reset_otp'));
        add_action('wp_ajax_nopriv_panex_change_password_with_otp', array($this, 'change_password_with_otp'));
        add_filter('authenticate', array($this, 'check_user_verified'), 30, 3);
        add_filter('template_include', array($this, 'auth_template'), 99);
        add_action('wp_login', array($this, 'log_login_activity'), 10, 2);
        add_action('user_register', array($this, 'log_register_activity'), 10, 1);
        add_action('wp_logout', array($this, 'log_logout_activity'), 10);
        add_action('password_reset', array($this, 'log_password_reset'), 10, 2);
        add_action('panex_profile_updated', array($this, 'log_profile_update'), 10, 1);
    }

    public static function log_activity($user_id, $type, $description = '') {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'panex_activity_log', array(
            'user_id' => $user_id,
            'type' => $type,
            'description' => $description,
            'ip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '',
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field($_SERVER['HTTP_USER_AGENT']), 0, 255) : '',
            'created_at' => current_time('mysql'),
        ));
    }

    public function log_login_activity($user_login, $user) {
        self::log_activity($user->ID, 'login');
    }

    public function log_register_activity($user_id) {
        self::log_activity($user_id, 'register');
    }

    public function log_logout_activity() {
        $user_id = get_current_user_id();
        if ($user_id) {
            self::log_activity($user_id, 'logout');
        }
    }

    public function log_password_reset($user, $new_pass) {
        self::log_activity($user->ID, 'password_reset');
    }

    public function log_profile_update($user_id) {
        self::log_activity($user_id, 'profile_update');
    }

    public function register_shortcodes() {
        add_shortcode('panex_auth', array($this, 'render_auth'));
        // Keep old shortcodes for backward compatibility
        add_shortcode('panex_login_form', array($this, 'render_auth'));
        add_shortcode('panex_register_form', array($this, 'render_auth'));
    }

    public function auth_template($template) {
        $post = get_post();
        if ($post && is_page() && (has_shortcode($post->post_content, 'panex_auth') || (int) Panex::get_option('auth_page_id', '') === $post->ID)) {
            $auth_tpl = PANEX_PATH . 'templates/auth.php';
            if (file_exists($auth_tpl)) return $auth_tpl;
        }
        return $template;
    }

    public function render_auth() {
        $theme = Panex::get_option('login_theme', 'light');
        if (is_user_logged_in()) {
            $panel_url = Panex::get_panel_url();
            return '<div class="pnx-auth-wrapper pnx-auth-' . $theme . '"><div class="pnx-auth-container pnx-auth-loggedin"><svg class="pnx-auth-loggedin-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><h2 class="pnx-auth-loggedin-title">شما وارد شده‌اید</h2><p class="pnx-auth-loggedin-desc">برای دسترسی به پنل کاربری کلیک کنید.</p><a href="' . esc_url($panel_url) . '" class="pnx-btn pnx-btn-primary">ورود به پنل کاربری</a></div></div>';
        }

        $enable_otp = Panex::get_option('enable_otp', '1');
        $allow_reg = Panex::get_option('allow_registration', '1');
        $logo_id = Panex::get_option('custom_logo', '');
        $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : '';
        $bg_id = Panex::get_option('custom_bg', '');
        $bg_url = $bg_id ? wp_get_attachment_image_url($bg_id, 'full') : '';

        ob_start();
        ?>
        <div class="pnx-auth-wrapper pnx-auth-<?php echo $theme; ?>" <?php echo $bg_url ? 'style="background-image:url(' . esc_url($bg_url) . ');background-size:cover;background-position:center;"' : ''; ?>>
            <div class="pnx-auth-container">
                <div class="pnx-auth-header">
                    <?php if ($logo_url): ?>
                        <img src="<?php echo esc_url($logo_url); ?>" alt="logo" class="pnx-auth-logo">
                    <?php endif; ?>
                    <h2 class="pnx-auth-brand"><?php echo esc_html(Panex::get_option('login_brand', 'پَنِکس')); ?></h2>
                    <p class="pnx-auth-desc"><?php echo esc_html(Panex::get_option('login_desc', 'پنل کاربری حرفه‌ای | تیم ریزمون')); ?></p>
                </div>

                <div class="pnx-auth-tabs">
                    <button class="pnx-auth-tab active" data-tab="login">ورود</button>
                    <button class="pnx-auth-tab" data-tab="otp">ورود با کد</button>
                    <?php if ($allow_reg === '1'): ?>
                        <button class="pnx-auth-tab" data-tab="register">عضویت</button>
                    <?php endif; ?>
                </div>

                <!-- Login Tab -->
                <div class="pnx-auth-panel active" id="pnx-tab-login">
                    <form class="pnx-auth-form" method="post">
                        <div class="pnx-field">
                            <label class="pnx-label">نام کاربری یا ایمیل</label>
                            <input type="text" name="username" class="pnx-input" required autocomplete="username">
                        </div>
                        <div class="pnx-field">
                            <label class="pnx-label">رمز عبور</label>
                            <div class="pnx-pass-wrap">
                                <input type="password" name="password" class="pnx-input" required autocomplete="current-password">
                                <button type="button" class="pnx-pass-toggle" aria-label="نمایش رمز">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <?php if (Panex::get_option('enable_captcha', '1') === '1'):
                            $captcha_type = Panex::get_option('captcha_type', 'math');
                            if ($captcha_type === 'text'):
                                $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                                $text = '';
                                for ($i = 0; $i < 5; $i++) $text .= $chars[rand(0, strlen($chars) - 1)];
                                $res = strtolower($text);
                            ?>
                            <div class="pnx-field">
                                <label class="pnx-label">کد امنیتی</label>
                                <div class="pnx-captcha">
                                    <span class="pnx-captcha-expr" style="font-family:monospace;letter-spacing:4px;direction:ltr;font-size:18px;font-weight:800;"><?php echo $text; ?></span>
                                    <input type="text" name="panex_captcha" class="pnx-input" required placeholder="کد را وارد کنید" style="direction:ltr;">
                                    <?php $captcha_token = wp_generate_password(16, false); set_transient('panex_captcha_' . $captcha_token, $res, 600); ?>
                                    <input type="hidden" name="panex_captcha_token" value="<?php echo $captcha_token; ?>">
                                </div>
                            </div>
                            <?php else:
                                $n1 = rand(1, 20); $n2 = rand(1, 10);
                                if ($n2 > $n1) { $t = $n1; $n1 = $n2; $n2 = $t; }
                                $op = rand(0, 1) ? '+' : '-';
                                $res = $op === '+' ? $n1 + $n2 : $n1 - $n2;
                            ?>
                            <div class="pnx-field">
                                <label class="pnx-label">کد امنیتی</label>
                                <div class="pnx-captcha">
                                    <span class="pnx-captcha-expr"><?php echo "$n1 $op $n2 = ?"; ?></span>
                                    <input type="text" name="panex_captcha" class="pnx-input" required placeholder="پاسخ">
                                    <?php $captcha_token = wp_generate_password(16, false); set_transient('panex_captcha_' . $captcha_token, $res, 600); ?>
                                    <input type="hidden" name="panex_captcha_token" value="<?php echo $captcha_token; ?>">
                                </div>
                            </div>
                            <?php endif; endif; ?>

                        <div class="pnx-field-row">
                            <label class="pnx-check">
                                <input type="checkbox" name="remember" value="1" checked>
                                <span>مرا به خاطر بسپار</span>
                            </label>
                            <a href="#" class="pnx-forgot" onclick="document.getElementById('pnx-forgot-modal').style.display='flex';return false;">رمز را فراموش کرده‌ام</a>
                        </div>

                        <button type="submit" class="pnx-btn pnx-btn-primary pnx-btn-block">ورود</button>
                        <input type="hidden" name="action" value="panex_login">
                        <?php wp_nonce_field('panex_login_nonce', 'panex_nonce'); ?>
                    </form>
                </div>

                <!-- OTP Tab -->
                <?php if ($enable_otp === '1'): ?>
                <div class="pnx-auth-panel" id="pnx-tab-otp">
                    <form class="pnx-auth-form" id="pnx-otp-form">
                        <div class="pnx-field">
                            <label class="pnx-label">شماره موبایل</label>
                            <div class="pnx-phone-input-wrap">
                                <span class="pnx-phone-prefix"><span class="pnx-flag-ir"><span class="ir-green"></span><span class="ir-white"></span><span class="ir-red"></span></span>+98</span>
                                <input type="tel" name="phone" class="pnx-input" required placeholder="9123456789" style="direction:ltr;text-align:left;padding-left:90px;">
                            </div>
                        </div>
                        <button type="button" class="pnx-btn pnx-btn-outline pnx-btn-block" id="pnx-otp-send">ارسال کد تایید</button>

                        <div class="pnx-otp-section" style="display:none;">
                            <div class="pnx-field" style="text-align:center;">
                                <label class="pnx-label">کد تایید را وارد کنید</label>
                                <div class="pnx-otp-digits">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                </div>
                                <button type="button" class="pnx-btn pnx-btn-primary pnx-btn-block" id="pnx-otp-verify" style="margin-top:12px;">تایید و ورود</button>
                                <button type="button" class="pnx-otp-resend" id="pnx-otp-resend" style="display:none;">ارسال مجدد کد</button>
                            </div>
                        </div>
                        <input type="hidden" name="action" value="panex_verify_otp">
                        <?php wp_nonce_field('panex_nonce', 'panex_nonce'); ?>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Register Tab -->
                <?php if ($allow_reg === '1'): ?>
                <div class="pnx-auth-panel" id="pnx-tab-register">
                    <form class="pnx-auth-form" method="post">
                        <?php $reg_fields = Panex::get_registration_fields('register'); ?>
                        <?php if ($reg_fields):
                            $half_buffer = array();
                            foreach ($reg_fields as $rf):
                                $is_half = $rf['width'] === 'half';
                                if ($is_half) {
                                    $half_buffer[] = $rf;
                                    continue;
                                }
                                // Flush half buffer if we have full-width field
                                if ($half_buffer) {
                                    $this->render_register_field_row($half_buffer);
                                    $half_buffer = array();
                                }
                                $this->render_register_field($rf);
                            endforeach;
                            // Flush remaining half fields
                            if ($half_buffer) $this->render_register_field_row($half_buffer);
                        endif; ?>

                        <?php if (Panex::get_option('enable_captcha', '1') === '1'):
                            $captcha_type = Panex::get_option('captcha_type', 'math');
                            if ($captcha_type === 'text'):
                                $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                                $text = '';
                                for ($i = 0; $i < 5; $i++) $text .= $chars[rand(0, strlen($chars) - 1)];
                                $res = strtolower($text);
                            ?>
                            <div class="pnx-field">
                                <label class="pnx-label">کد امنیتی</label>
                                <div class="pnx-captcha">
                                    <span class="pnx-captcha-expr" style="font-family:monospace;letter-spacing:4px;direction:ltr;font-size:18px;font-weight:800;"><?php echo $text; ?></span>
                                    <input type="text" name="panex_captcha" class="pnx-input" required placeholder="کد را وارد کنید" style="direction:ltr;">
                                    <?php $captcha_token = wp_generate_password(16, false); set_transient('panex_captcha_' . $captcha_token, $res, 600); ?>
                                    <input type="hidden" name="panex_captcha_token" value="<?php echo $captcha_token; ?>">
                                </div>
                            </div>
                            <?php else:
                                $n1 = rand(1, 20); $n2 = rand(1, 10);
                                if ($n2 > $n1) { $t = $n1; $n1 = $n2; $n2 = $t; }
                                $op = rand(0, 1) ? '+' : '-';
                                $res = $op === '+' ? $n1 + $n2 : $n1 - $n2;
                            ?>
                            <div class="pnx-field">
                                <label class="pnx-label">کد امنیتی</label>
                                <div class="pnx-captcha">
                                    <span class="pnx-captcha-expr"><?php echo "$n1 $op $n2 = ?"; ?></span>
                                    <input type="text" name="panex_captcha" class="pnx-input" required placeholder="پاسخ">
                                    <?php $captcha_token = wp_generate_password(16, false); set_transient('panex_captcha_' . $captcha_token, $res, 600); ?>
                                    <input type="hidden" name="panex_captcha_token" value="<?php echo $captcha_token; ?>">
                                </div>
                            </div>
                            <?php endif; endif; ?>

                        <button type="submit" class="pnx-btn pnx-btn-primary pnx-btn-block">ثبت نام</button>
                        <input type="hidden" name="action" value="panex_register">
                        <?php wp_nonce_field('panex_register_nonce', 'panex_nonce'); ?>
                    </form>
                </div>
                <?php endif; ?>

                <div class="pnx-auth-message"></div>
            </div>

            <!-- Forgot Password Modal -->
            <div class="pnx-modal" id="pnx-forgot-modal" style="display:none;">
                <div class="pnx-modal-backdrop" onclick="document.getElementById('pnx-forgot-modal').style.display='none'"></div>
                <div class="pnx-modal-content">
                    <button class="pnx-modal-close" onclick="document.getElementById('pnx-forgot-modal').style.display='none'">&times;</button>
                    <h3>بازیابی رمز عبور</h3>

                    <div class="pnx-forgot-tabs" style="display:flex;gap:8px;margin-bottom:16px;">
                        <button type="button" class="pnx-btn pnx-btn-outline pnx-forgot-tab active" data-method="email" style="flex:1;padding:8px;">ایمیل</button>
                        <button type="button" class="pnx-btn pnx-btn-outline pnx-forgot-tab" data-method="phone" style="flex:1;padding:8px;">پیامک</button>
                    </div>

                    <!-- Email reset -->
                    <div class="pnx-forgot-panel active" id="pnx-forgot-email">
                        <p style="font-size:12px;color:#64748b;margin:0 0 16px;">ایمیل خود را وارد کنید. لینک بازیابی برای شما ارسال خواهد شد.</p>
                        <form id="pnx-forgot-form">
                            <div class="pnx-field">
                                <input type="email" name="email" class="pnx-input" required placeholder="ایمیل خود را وارد کنید" style="direction:ltr;text-align:left;">
                            </div>
                            <button type="submit" class="pnx-btn pnx-btn-primary pnx-btn-block">ارسال لینک بازیابی</button>
                            <input type="hidden" name="action" value="panex_reset_password">
                            <?php wp_nonce_field('panex_nonce', 'panex_nonce'); ?>
                        </form>
                    </div>

                    <!-- Phone SMS reset -->
                    <div class="pnx-forgot-panel" id="pnx-forgot-phone" style="display:none;">
                        <div id="pnx-forgot-phone-step1">
                            <p style="font-size:12px;color:#64748b;margin:0 0 16px;">شماره موبایل خود را وارد کنید. کد تایید برای شما ارسال می‌شود.</p>
                            <div class="pnx-field">
                                <div class="pnx-phone-input-wrap">
                                    <span class="pnx-phone-prefix"><span class="pnx-flag-ir"><span class="ir-green"></span><span class="ir-white"></span><span class="ir-red"></span></span>+98</span>
                                    <input type="tel" id="pnx-forgot-phone-input" class="pnx-input" required placeholder="9123456789" style="direction:ltr;text-align:left;padding-left:90px;">
                                </div>
                            </div>
                            <button type="button" class="pnx-btn pnx-btn-outline pnx-btn-block" id="pnx-forgot-send-otp">ارسال کد تایید</button>
                        </div>

                        <div id="pnx-forgot-phone-step2" style="display:none;">
                            <div class="pnx-field" style="text-align:center;">
                                <label class="pnx-label">کد تایید را وارد کنید</label>
                                <div class="pnx-otp-digits" id="pnx-forgot-otp-digits">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                    <input type="text" maxlength="1" class="pnx-otp-d" inputmode="numeric" pattern="[0-9]">
                                </div>
                                <button type="button" class="pnx-btn pnx-btn-primary pnx-btn-block" id="pnx-forgot-verify-otp" style="margin-top:12px;">تایید کد</button>
                            </div>
                        </div>

                        <div id="pnx-forgot-phone-step3" style="display:none;">
                            <p style="font-size:12px;color:#64748b;margin:0 0 16px;">رمز عبور جدید خود را وارد کنید.</p>
                            <div class="pnx-field">
                                <input type="password" id="pnx-forgot-new-pass" class="pnx-input" required placeholder="رمز عبور جدید (حداقل ۶ کاراکتر)" style="direction:ltr;text-align:left;">
                            </div>
                            <button type="button" class="pnx-btn pnx-btn-primary pnx-btn-block" id="pnx-forgot-change-pass">تغییر رمز عبور</button>
                        </div>
                    </div>

                    <div class="pnx-auth-message" style="margin-top:12px;"></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function generate_captcha_data() {
        $captcha_type = Panex::get_option('captcha_type', 'math');
        if ($captcha_type === 'text') {
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $text = '';
            for ($i = 0; $i < 5; $i++) $text .= $chars[rand(0, strlen($chars) - 1)];
            $res = strtolower($text);
            $expr = $text;
        } else {
            $n1 = rand(1, 20); $n2 = rand(1, 10);
            if ($n2 > $n1) { $t = $n1; $n1 = $n2; $n2 = $t; }
            $op = rand(0, 1) ? '+' : '-';
            $res = $op === '+' ? $n1 + $n2 : $n1 - $n2;
            $expr = "$n1 $op $n2 = ?";
        }
        $token = wp_generate_password(16, false);
        set_transient('panex_captcha_' . $token, strtolower($res), 600);
        return array('token' => $token, 'expr' => $expr);
    }

    public function handle_login() {
        check_ajax_referer('panex_login_nonce', 'panex_nonce');

        // Check login attempts
        $max_attempts = (int) Panex::get_option('max_login_attempts', 5);
        if ($max_attempts > 0) {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
            $attempts_key = 'panex_login_attempts_' . md5($ip);
            $attempts = (int) get_transient($attempts_key);
            if ($attempts >= $max_attempts) {
                wp_send_json_error(array('message' => 'تلاش‌های ناموفق زیاد. لطفاً ۱۵ دقیقه بعد تلاش کنید.'));
            }
        }

        $username = sanitize_user($_POST['username']);
        $password = wp_unslash($_POST['password']);
        $remember = isset($_POST['remember']) ? true : false;

        if (Panex::get_option('enable_captcha', '1') === '1') {
            $captcha = sanitize_text_field($_POST['panex_captcha']);
            $token = sanitize_text_field($_POST['panex_captcha_token']);
            $expected = get_transient('panex_captcha_' . $token);
            delete_transient('panex_captcha_' . $token);
            if ($expected === false || trim(strtolower($captcha)) !== trim(strtolower($expected))) {
                wp_send_json_error(array('message' => 'کد امنیتی اشتباه است.', 'new_captcha' => $this->generate_captcha_data()));
            }
        }

        $user = wp_signon(array(
            'user_login' => $username,
            'user_password' => $password,
            'remember' => $remember,
        ), is_ssl());

        if (is_wp_error($user)) {
            if ($max_attempts > 0) {
                $attempts_key = 'panex_login_attempts_' . md5($ip);
                $attempts = (int) get_transient($attempts_key);
                set_transient($attempts_key, $attempts + 1, 900);
            }
            $err = array('message' => $user->get_error_message());
            if (Panex::get_option('enable_captcha', '1') === '1') {
                $err['new_captcha'] = $this->generate_captcha_data();
            }
            wp_send_json_error($err);
        }

        // Clear attempts on success
        if ($max_attempts > 0) {
            delete_transient('panex_login_attempts_' . md5($ip));
        }

        $redirect = $this->get_redirect_url($user);
        if (!empty($_POST['redirect_to'])) {
            $redirect = wp_validate_redirect($_POST['redirect_to'], $redirect);
        }
        wp_send_json_success(array('message' => 'ورود موفقیت آمیز بود.', 'redirect' => $redirect));
    }

    public function handle_register() {
        check_ajax_referer('panex_register_nonce', 'panex_nonce');
        if (Panex::get_option('allow_registration', '1') !== '1') {
            wp_send_json_error(array('message' => 'ثبت نام غیرفعال است.'));
        }

        if (Panex::get_option('enable_captcha', '1') === '1') {
            $captcha = sanitize_text_field($_POST['panex_captcha']);
            $token = sanitize_text_field($_POST['panex_captcha_token']);
            $expected = get_transient('panex_captcha_' . $token);
            delete_transient('panex_captcha_' . $token);
            if ($expected === false || trim(strtolower($captcha)) !== trim(strtolower($expected))) {
                wp_send_json_error(array('message' => 'کد امنیتی اشتباه است.', 'new_captcha' => $this->generate_captcha_data()));
            }
        }

        $reg_fields = Panex::get_registration_fields('register');
        $username = '';
        $email = '';
        $password = '';
        $first_name = '';
        $last_name = '';
        $phone = '';
        $userdata = array();
        $meta = array();
        $has_password_field = false;

        foreach ($reg_fields as $f) {
            $id = $f['id'];
            $is_custom = empty($f['builtin']);
            $required = !empty($f['required']);

            if ($id === 'username') {
                $username = sanitize_user($_POST['username'] ?? '');
                if ($required && empty($username)) wp_send_json_error(array('message' => 'نام کاربری الزامی است.'));
            } elseif ($id === 'email') {
                $email = sanitize_email($_POST['email'] ?? '');
                if ($required && empty($email)) wp_send_json_error(array('message' => 'ایمیل الزامی است.'));
            } elseif ($id === 'password') {
                $has_password_field = true;
                $password = wp_unslash($_POST['password'] ?? '');
            } elseif ($id === 'password_confirm') {
                if ($has_password_field && $password !== (wp_unslash($_POST['password_confirm'] ?? ''))) {
                    wp_send_json_error(array('message' => 'رمز عبور و تکرار آن مطابقت ندارند.'));
                }
            } elseif ($id === 'first_name') {
                $first_name = sanitize_text_field($_POST['first_name'] ?? '');
            } elseif ($id === 'last_name') {
                $last_name = sanitize_text_field($_POST['last_name'] ?? '');
            } elseif ($id === 'phone') {
                $phone = $this->normalize_phone(sanitize_text_field($_POST['phone'] ?? ''));
            } elseif ($id === 'display_name') {
                if (isset($_POST['display_name'])) $userdata['display_name'] = sanitize_text_field($_POST['display_name']);
            } elseif ($id === 'description') {
                if (isset($_POST['description'])) $userdata['description'] = sanitize_textarea_field($_POST['description']);
            } elseif ($is_custom) {
                $key = $id;
                if ($f['type'] === 'date') {
                    $y = isset($_POST["date_year_$key"]) ? sanitize_text_field($_POST["date_year_$key"]) : '';
                    $m = isset($_POST["date_month_$key"]) ? sanitize_text_field($_POST["date_month_$key"]) : '';
                    $d = isset($_POST["date_day_$key"]) ? sanitize_text_field($_POST["date_day_$key"]) : '';
                    $value = $y && $m && $d ? sprintf('%04d/%02d/%02d', $y, $m, $d) : '';
                    $meta['panex_field_' . $key] = $value;
                } elseif ($f['type'] === 'file') {
                } elseif (isset($_POST['custom_field'][$key])) {
                    $meta['panex_field_' . $key] = sanitize_text_field($_POST['custom_field'][$key]);
                }
            }
        }

        // Smart fallbacks for missing required fields
        $auto_password = false;
        if (empty($username) && !empty($phone)) {
            $username = 'user_' . $phone;
        } elseif (empty($username) && !empty($email)) {
            $username = sanitize_user(explode('@', $email)[0]);
        } elseif (empty($username)) {
            $username = 'user_' . uniqid();
        }

        if (empty($email) && !empty($phone)) {
            $domain = sanitize_title(str_replace(' ', '-', get_bloginfo('name')));
            if (!$domain) $domain = 'site';
            $email = $phone . '@' . $domain . '.ir';
            $email = sanitize_email($email);
        } elseif (empty($email)) {
            $email = uniqid() . '@' . sanitize_title(get_bloginfo('name')) . '.ir';
            $email = sanitize_email($email);
        }

        if (empty($password) && !$has_password_field) {
            $password = wp_generate_password(16, true, true);
            $auto_password = true;
        } elseif (!empty($password) && strlen($password) < 6) {
            $err = array('message' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.');
            if (Panex::get_option('enable_captcha', '1') === '1') $err['new_captcha'] = $this->generate_captcha_data();
            wp_send_json_error($err);
        }

        // Make username unique
        if (username_exists($username)) {
            $username = $username . '_' . rand(100, 999);
            while (username_exists($username)) {
                $username = $username . '_' . rand(100, 999);
            }
        }

        // Make email unique
        if (email_exists($email)) {
            $parts = explode('@', $email);
            $email = $parts[0] . '+' . rand(100, 999) . '@' . $parts[1];
            while (email_exists($email)) {
                $email = $parts[0] . '+' . rand(100, 999) . '@' . $parts[1];
            }
        }

        $role = Panex::get_option('default_role', 'subscriber');
        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            $err = array('message' => $user_id->get_error_message());
            if (Panex::get_option('enable_captcha', '1') === '1') $err['new_captcha'] = $this->generate_captcha_data();
            wp_send_json_error($err);
        }

        if (empty($userdata['display_name'])) {
            if ($first_name && $last_name) {
                $userdata['display_name'] = $first_name . ' ' . $last_name;
            } elseif ($first_name) {
                $userdata['display_name'] = $first_name;
            } elseif ($phone) {
                $userdata['display_name'] = $phone;
            }
        }
        $userdata['ID'] = $user_id;
        $userdata['role'] = $role;
        if ($first_name) $userdata['first_name'] = $first_name;
        if ($last_name) $userdata['last_name'] = $last_name;
        wp_update_user($userdata);

        if ($phone) update_user_meta($user_id, 'panex_phone', $phone);
        update_user_meta($user_id, 'panex_verified', '1');
        if ($auto_password) update_user_meta($user_id, 'panex_otp_only', '1');

        foreach ($meta as $mk => $mv) {
            if ($mv !== '') update_user_meta($user_id, $mk, $mv);
        }

        do_action('panex_user_registered', $user_id);

        $login_method = $auto_password ? 'otp' : 'password';
        wp_send_json_success(array(
            'message' => 'ثبت نام با موفقیت انجام شد.' . ($auto_password ? ' برای ورود از کد تایید استفاده کنید.' : ''),
            'redirect' => Panex::get_auth_page_url(),
        ));
    }

    private function normalize_phone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = ltrim($phone, '0');
        $phone = preg_replace('/^98/', '', $phone);
        return $phone;
    }

    public function send_otp() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $phone = $this->normalize_phone(sanitize_text_field($_POST['phone']));
        if (empty($phone)) wp_send_json_error(array('message' => 'شماره موبایل را وارد کنید.'));

        // Rate limit: 60s cooldown
        $sent_key = 'panex_otp_sent_' . $phone;
        if (get_transient($sent_key)) {
            wp_send_json_error(array('message' => 'لطفاً ۶۰ ثانیه صبر کنید.'));
        }

        $sms_enabled = Panex::get_option('enable_sms', '0') === '1';
        $email_otp_enabled = Panex::get_option('email_otp', '') === '1';
        $otp = sprintf('%04d', rand(1000, 9999));

        // Send OTP
        if ($sms_enabled) {
            $sent = Panex_SMS::get_instance()->send_pattern($phone, 'otp', array($otp));
            if (!$sent) {
                wp_send_json_error(array('message' => 'خطا در ارسال پیامک. تنظیمات سامانه پیامکی را بررسی کنید.'));
            }
        } elseif ($email_otp_enabled) {
            $user = get_users(array('meta_key' => 'panex_phone', 'meta_value' => $phone, 'number' => 1));
            if (!empty($user)) {
                $to = $user[0]->user_email;
                $subject = 'کد تایید ' . get_bloginfo('name');
                $message = 'کد تایید شما: ' . $otp;
                $footer = Panex::get_option('email_footer', '');
                if (!empty($footer)) $message .= "\n\n" . $footer;
                $sent = wp_mail($to, $subject, $message);
                if (!$sent) {
                    wp_send_json_error(array('message' => 'خطا در ارسال ایمیل.'));
                }
            } else {
                wp_send_json_error(array('message' => 'کاربری با این شماره یافت نشد.'));
            }
        }

        // Store OTP in transient (5 minutes)
        set_transient('panex_otp_code_' . $phone, $otp, 300);
        set_transient($sent_key, true, 60);

        // Reset fail counter
        delete_transient('panex_otp_fails_' . $phone . '_' . date('YmdH'));

        wp_send_json_success(array('message' => 'کد تایید ارسال شد.'));
    }

    public function verify_otp() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $phone = $this->normalize_phone(sanitize_text_field($_POST['phone']));
        $otp = sanitize_text_field($_POST['otp']);

        // Rate limit: max 3 failed attempts per hour
        $fails_key = 'panex_otp_fails_' . $phone . '_' . date('YmdH');
        $fails = (int) get_transient($fails_key);
        if ($fails >= 3) {
            wp_send_json_error(array('message' => 'تلاش‌های ناموفق زیاد. لطفاً ۱ ساعت صبر کنید.'));
        }

        $sms_enabled = Panex::get_option('enable_sms', '0') === '1';
        $email_otp_enabled = Panex::get_option('email_otp', '') === '1';
        $test_mode = !$sms_enabled && !$email_otp_enabled;

        // Accept 1234 only in test mode (both SMS and email OTP disabled)
        if ($test_mode && $otp === '1234') {
            delete_transient($fails_key);
            $this->login_by_phone($phone);
            return;
        }

        $stored = get_transient('panex_otp_code_' . $phone);

        if ($stored === false || $stored !== $otp) {
            set_transient($fails_key, $fails + 1, HOUR_IN_SECONDS);
            wp_send_json_error(array('message' => 'کد تایید نامعتبر یا منقضی شده است.'));
        }

        // Success
        delete_transient('panex_otp_code_' . $phone);
        delete_transient($fails_key);
        $this->login_by_phone($phone);
    }

    private function login_by_phone($phone) {
        $users = get_users(array('meta_key' => 'panex_phone', 'meta_value' => $phone, 'number' => 1));
        if (empty($users)) {
            wp_send_json_error(array('message' => 'حساب کاربری با این شماره یافت نشد. لطفاً ابتدا ثبت نام کنید.'));
        }

        $user = $users[0];
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID);
        wp_send_json_success(array(
            'message' => 'ورود موفقیت آمیز بود.',
            'redirect' => Panex::get_panel_url(),
        ));
    }

    public function send_reset_otp() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $phone = $this->normalize_phone(sanitize_text_field($_POST['phone']));
        if (empty($phone)) wp_send_json_error(array('message' => 'شماره موبایل را وارد کنید.'));

        $users = get_users(array('meta_key' => 'panex_phone', 'meta_value' => $phone, 'number' => 1));
        if (empty($users)) wp_send_json_error(array('message' => 'کاربری با این شماره یافت نشد.'));

        $sent_key = 'panex_reset_otp_sent_' . $phone;
        if (get_transient($sent_key)) {
            wp_send_json_error(array('message' => 'لطفاً ۶۰ ثانیه صبر کنید.'));
        }

        $otp = sprintf('%04d', rand(1000, 9999));
        $sms_enabled = Panex::get_option('enable_sms', '0') === '1';

        if ($sms_enabled) {
            $sent = Panex_SMS::get_instance()->send_pattern($phone, 'password_reset', array($otp));
            if (!$sent) {
                wp_send_json_error(array('message' => 'خطا در ارسال پیامک. تنظیمات سامانه پیامکی را بررسی کنید.'));
            }
        } else {
            wp_send_json_error(array('message' => 'سامانه پیامکی فعال نیست. لطفاً از گزینه ایمیل استفاده کنید.'));
        }

        set_transient('panex_reset_otp_code_' . $phone, $otp, 300);
        set_transient($sent_key, true, 60);
        delete_transient('panex_reset_otp_fails_' . $phone . '_' . date('YmdH'));

        wp_send_json_success(array('message' => 'کد تایید بازیابی رمز ارسال شد.'));
    }

    public function verify_reset_otp() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $phone = $this->normalize_phone(sanitize_text_field($_POST['phone']));
        $otp = sanitize_text_field($_POST['otp']);

        $fails_key = 'panex_reset_otp_fails_' . $phone . '_' . date('YmdH');
        $fails = (int) get_transient($fails_key);
        if ($fails >= 3) {
            wp_send_json_error(array('message' => 'تلاش‌های ناموفق زیاد. لطفاً ۱ ساعت صبر کنید.'));
        }

        $stored = get_transient('panex_reset_otp_code_' . $phone);
        if ($stored === false || $stored !== $otp) {
            set_transient($fails_key, $fails + 1, HOUR_IN_SECONDS);
            wp_send_json_error(array('message' => 'کد تایید نامعتبر یا منقضی شده است.'));
        }

        delete_transient('panex_reset_otp_code_' . $phone);
        delete_transient($fails_key);

        $token = wp_generate_password(32, false);
        set_transient('panex_reset_token_' . $phone, $token, 600);

        wp_send_json_success(array('message' => 'کد تایید شد. رمز جدید را وارد کنید.', 'data' => array('reset_token' => $token)));
    }

    public function change_password_with_otp() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $phone = $this->normalize_phone(sanitize_text_field($_POST['phone']));
        $token = sanitize_text_field($_POST['reset_token']);
        $new_password = $_POST['new_password'];

        $stored_token = get_transient('panex_reset_token_' . $phone);
        if ($stored_token === false || $stored_token !== $token) {
            wp_send_json_error(array('message' => 'توکن نامعتبر است. لطفاً دوباره تلاش کنید.'));
        }

        if (empty($new_password) || strlen($new_password) < 6) {
            wp_send_json_error(array('message' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.'));
        }

        $users = get_users(array('meta_key' => 'panex_phone', 'meta_value' => $phone, 'number' => 1));
        if (empty($users)) {
            wp_send_json_error(array('message' => 'کاربری با این شماره یافت نشد.'));
        }

        $user = $users[0];
        wp_set_password($new_password, $user->ID);
        delete_transient('panex_reset_token_' . $phone);

        do_action('panex_profile_updated', $user->ID);
        self::log_activity($user->ID, 'password_reset', 'بازیابی رمز از طریق پیامک');

        wp_send_json_success(array('message' => 'رمز عبور با موفقیت تغییر کرد. اکنون می‌توانید وارد شوید.', 'redirect' => Panex::get_auth_page_url()));
    }

    public function handle_reset_password() {
        check_ajax_referer('panex_nonce', 'panex_nonce');
        $email = sanitize_email($_POST['email']);
        if (!email_exists($email)) wp_send_json_error(array('message' => 'ایمیل یافت نشد.'));

        $user = get_user_by('email', $email);
        $key = get_password_reset_key($user);
        if (is_wp_error($key)) wp_send_json_error(array('message' => 'خطا در تولید کلید بازیابی.'));

        $url = network_site_url("wp-login.php?action=rp&key=$key&login=" . rawurlencode($user->user_login));
        wp_mail($email, 'بازیابی رمز عبور', 'برای بازیابی رمز عبور روی لینک زیر کلیک کنید:' . "\n" . $url);

        wp_send_json_success(array('message' => 'لینک بازیابی به ایمیل شما ارسال شد.'));
    }

    public function check_user_verified($user, $username, $password) {
        if ($user instanceof WP_User) {
            if (get_user_meta($user->ID, 'panex_verified', true) === '0') {
                return new WP_Error('not_verified', 'حساب کاربری شما هنوز تایید نشده است.');
            }
        }
        return $user;
    }

    public function custom_login_url($url, $redirect, $force_reauth) {
        $auth_url = Panex::get_auth_page_url();
        if ($auth_url) {
            $url = $auth_url;
            if ($redirect) {
                $url = add_query_arg('redirect_to', urlencode($redirect), $url);
            }
        }
        return $url;
    }

    public function get_redirect_url($user) {
        $type = Panex::get_option('redirect_after_login', 'dashboard');
        switch ($type) {
            case 'home': return home_url();
            case 'custom': $c = Panex::get_option('login_redirect_custom', ''); return $c ?: Panex::get_panel_url();
            default: return Panex::get_panel_url();
        }
    }

    private function render_register_field_row($fields) {
        if (empty($fields)) return;
        $count = count($fields);
        if ($count % 2 !== 0 && $count > 1) {
            // Pair all but last, render last as full width
            $paired = array_slice($fields, 0, $count - 1);
            $last = $fields[$count - 1];
            echo '<div class="pnx-field-row">';
            foreach ($paired as $f) $this->render_register_field($f, true);
            echo '</div>';
            $this->render_register_field($last);
        } elseif ($count === 1) {
            $this->render_register_field($fields[0]);
        } else {
            echo '<div class="pnx-field-row">';
            foreach ($fields as $f) $this->render_register_field($f, true);
            echo '</div>';
        }
    }

    private function render_register_field($field, $in_row = false) {
        $is_custom = !empty($field['builtin']) ? false : true;
        $name = $is_custom ? 'custom_field[' . $field['id'] . ']' : $field['id'];
        $required = !empty($field['required']) ? 'required' : '';
        $req_star = $required ? ' <span style="color:#ef4444;">*</span>' : '';
        $type = $field['type'];
        $options = isset($field['options']) ? array_map('trim', explode(',', $field['options'])) : array();

        // Password fields need ltr direction
        $ltr = in_array($type, array('tel', 'email', 'url', 'password')) ? ' style="direction:ltr;text-align:left;"' : '';
        $css_class = in_array($type, array('tel', 'email', 'url')) ? ' pnx-input-ltr' : '';
        $placeholder = $type === 'tel' ? '9123456789' : '';

        echo '<div class="pnx-field">';
        echo '<label class="pnx-label">' . esc_html($field['label']) . $req_star . '</label>';

        if ($type === 'textarea') {
            echo '<textarea name="' . $name . '" class="pnx-input" ' . $required . '></textarea>';
        } elseif ($type === 'select') {
            echo '<select name="' . $name . '" class="pnx-select" ' . $required . '>';
            echo '<option value="">انتخاب کنید</option>';
            foreach ($options as $opt) {
                echo '<option value="' . esc_attr($opt) . '">' . esc_html($opt) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'radio') {
            echo '<div style="display:flex;gap:12px;padding-top:4px;">';
            foreach ($options as $opt) {
                echo '<label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer;">';
                echo '<input type="radio" name="' . $name . '" value="' . esc_attr($opt) . '" ' . $required . '>';
                echo esc_html($opt);
                echo '</label>';
            }
            echo '</div>';
        } elseif ($type === 'checkbox') {
            echo '<label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;padding-top:4px;">';
            echo '<input type="checkbox" name="' . $name . '" value="1">';
            echo esc_html($field['label']);
            echo '</label>';
        } elseif ($type === 'date') {
            $key = $field['id'];
            echo '<div class="pnx-date-selects" style="display:flex;gap:6px;">';
            echo '<input type="hidden" name="' . $name . '">';
            echo '<select name="date_year_' . $key . '" class="pnx-select" style="flex:1" ' . $required . '><option value="">سال</option>';
            for ($y = 1404; $y >= 1300; $y--) echo '<option value="' . $y . '">' . $y . '</option>';
            echo '</select>';
            echo '<select name="date_month_' . $key . '" class="pnx-select" style="flex:1" ' . $required . '><option value="">ماه</option>';
            foreach (array('فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند') as $i => $m) {
                echo '<option value="' . ($i + 1) . '">' . $m . '</option>';
            }
            echo '</select>';
            echo '<select name="date_day_' . $key . '" class="pnx-select" style="flex:1" ' . $required . '><option value="">روز</option>';
            for ($d = 1; $d <= 31; $d++) echo '<option value="' . $d . '">' . $d . '</option>';
            echo '</select></div>';
        } elseif ($type === 'password') {
            echo '<input type="password" name="' . $name . '" class="pnx-input" ' . $required . ' autocomplete="new-password"' . $ltr . '>';
        } elseif ($type === 'file') {
            echo '<input type="file" name="custom_field_file[' . $field['id'] . ']" class="pnx-input" ' . $required . '>';
        } else {
            $input_type = $type === 'number' ? 'number' : ($type === 'url' ? 'url' : ($type === 'tel' ? 'tel' : ($type === 'email' ? 'email' : 'text')));
            echo '<input type="' . $input_type . '" name="' . $name . '" class="pnx-input' . $css_class . '" ' . $required . $ltr . ($placeholder ? ' placeholder="' . $placeholder . '"' : '') . ' autocomplete="' . ($field['id'] === 'email' ? 'email' : ($field['id'] === 'username' ? 'username' : 'off')) . '">';
        }

        echo '</div>';
    }
}

Panex_Login::get_instance();
