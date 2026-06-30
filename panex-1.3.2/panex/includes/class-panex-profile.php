<?php
defined('ABSPATH') || exit;

class Panex_Profile {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_shortcode('panex_edit_profile', array($this, 'render'));
        add_action('wp_ajax_panex_update_profile', array($this, 'handle_update'));
        add_action('wp_ajax_panex_select_avatar_preset', array($this, 'handle_avatar_preset'));
        add_action('user_register', array($this, 'assign_default_avatar'), 10, 1);
        add_filter('get_avatar_url', array($this, 'custom_avatar_url'), 10, 3);
        add_filter('get_avatar', array($this, 'custom_avatar_img'), 10, 5);
    }

    private function preset_url($num) {
        $path = PANEX_PATH . "assets/images/avatars/avatar-{$num}.";
        $url = PANEX_URL . "assets/images/avatars/avatar-{$num}.";
        foreach (array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg') as $ext) {
            if (@is_file("{$path}{$ext}")) {
                return "{$url}{$ext}";
            }
        }
        return "{$url}png";
    }

    private function preset_exists($num) {
        $path = PANEX_PATH . "assets/images/avatars/avatar-{$num}.";
        foreach (array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg') as $ext) {
            if (@is_file("{$path}{$ext}")) {
                return true;
            }
        }
        return false;
    }

    private function get_user_id($id_or_email) {
        if (is_numeric($id_or_email)) {
            return (int) $id_or_email;
        } elseif (is_object($id_or_email) && isset($id_or_email->user_id)) {
            return $id_or_email->user_id;
        } elseif (is_string($id_or_email) && is_email($id_or_email)) {
            $user = get_user_by('email', $id_or_email);
            return $user ? $user->ID : 0;
        }
        return 0;
    }

    public function custom_avatar_url($url, $id_or_email, $args) {
        $user_id = $this->get_user_id($id_or_email);
        if (!$user_id) return $url;

        $preset = get_user_meta($user_id, 'panex_avatar_preset', true);
        if ($preset && in_array($preset, array(1, 2, 3, 4)) && $this->preset_exists($preset)) {
            return $this->preset_url($preset);
        }

        return $url;
    }

    public function custom_avatar_img($avatar, $id_or_email, $size, $default, $alt) {
        $user_id = $this->get_user_id($id_or_email);
        if (!$user_id) return $avatar;

        $preset = get_user_meta($user_id, 'panex_avatar_preset', true);
        if ($preset && in_array($preset, array(1, 2, 3, 4)) && $this->preset_exists($preset)) {
            return '<img src="' . esc_url($this->preset_url($preset)) . '" class="avatar avatar-' . $size . ' photo" height="' . $size . '" width="' . $size . '" alt="' . esc_attr($alt) . '" />';
        }

        return $avatar;
    }

    public function render($atts = array()) {
        if (!is_user_logged_in()) {
            return '<div class="pnx-alert pnx-alert-error">برای ویرایش پروفایل باید <a href="' . Panex::get_auth_page_url() . '" style="color:inherit;text-decoration:underline;">وارد</a> شوید.</div>';
        }

        $embedded = isset($atts['embedded']) && $atts['embedded'] === 'yes';
        $user = wp_get_current_user();
        $avatar = get_avatar_url($user->ID, array('size' => 96));
        $phone = get_user_meta($user->ID, 'panex_phone', true);
        $active_preset = get_user_meta($user->ID, 'panex_avatar_preset', true);
        $profile_fields = Panex::get_registration_fields('profile');

        $presets = array();
        for ($i = 1; $i <= 4; $i++) {
            $presets[] = $this->preset_url($i) ?: '';
        }

        ob_start();
        ?>
        <?php if (!$embedded): ?>
        <div class="pnx-wrapper pnx-animate-in" style="padding:24px;min-height:auto;">
        <?php endif; ?>
            <div class="pnx-message"></div>
            <div class="pnx-profile-grid" style="width:100%;<?php echo !$embedded ? 'max-width:1280px;margin:0 auto;' : ''; ?>">

                <div class="pnx-profile-sidebar">
                    <div class="pnx-avatar-card">
                        <img src="<?php echo esc_url($avatar); ?>" alt="avatar" class="pnx-avatar-main" id="pnx-avatar-img">
                        <h3><?php echo esc_html($user->display_name); ?></h3>
                        <p>عضویت از: <?php echo Panex::format_date_persian($user->user_registered); ?></p>
                        <div class="pnx-avatar-presets">
                            <?php foreach ($presets as $i => $u): $idx = $i + 1; ?>
                                <button type="button" class="pnx-avatar-preset <?php echo $active_preset == $idx ? 'active' : ''; ?>" data-preset="<?php echo $idx; ?>">
                                    <img src="<?php echo esc_url($u); ?>" alt="">
                                </button>
                            <?php endforeach; ?>
                            <input type="hidden" name="panex_avatar_preset" id="panex-avatar-preset-input" value="<?php echo esc_attr($active_preset ?: ''); ?>">
                        </div>
                    </div>


                </div>

                <div class="pnx-profile-main" style="display:flex;flex-direction:column;gap:20px;">
                    <div class="pnx-card">
                        <div class="pnx-card-header">
                            <h3 class="pnx-card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                ویرایش اطلاعات شخصی
                            </h3>
                        </div>
                        <form id="pnx-profile-form" method="post" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <?php if ($profile_fields): foreach ($profile_fields as $pf):
                                $is_custom = empty($pf['builtin']);
                                $name = $is_custom ? 'custom_field[' . $pf['id'] . ']' : $pf['id'];
                                $required = !empty($pf['required']) ? 'required' : '';
                                $req_star = $required ? ' <span style="color:#ef4444;">*</span>' : '';
                                $type = $pf['type'];
                                $options = isset($pf['options']) ? array_map('trim', explode(',', $pf['options'])) : array();
                                $grid_col = $pf['width'] === 'half' ? '' : ' style="grid-column:1/-1;"';
                                $val = '';

                                // Get current value
                                if ($pf['id'] === 'first_name') $val = $user->first_name;
                                elseif ($pf['id'] === 'last_name') $val = $user->last_name;
                                elseif ($pf['id'] === 'display_name') $val = $user->display_name;
                                elseif ($pf['id'] === 'email') $val = $user->user_email;
                                elseif ($pf['id'] === 'phone') $val = $phone;
                                elseif ($pf['id'] === 'description') $val = $user->description;
                                elseif ($is_custom) $val = get_user_meta($user->ID, 'panex_field_' . $pf['id'], true);

                                $ltr = in_array($type, array('tel', 'email', 'url')) ? ' pnx-input-ltr' : '';
                            ?>
                                <div class="pnx-form-group"<?php echo $grid_col; ?>>
                                    <label><?php echo esc_html($pf['label']) . $req_star; ?></label>
                                    <?php if ($type === 'textarea'): ?>
                                        <textarea name="<?php echo $name; ?>" class="pnx-input" <?php echo $required; ?>><?php echo esc_textarea($val); ?></textarea>
                                    <?php elseif ($type === 'select'): ?>
                                        <select name="<?php echo $name; ?>" class="pnx-select" <?php echo $required; ?>>
                                            <option value="">انتخاب کنید</option>
                                            <?php foreach ($options as $opt): ?>
                                                <option value="<?php echo esc_attr($opt); ?>" <?php selected($val, $opt); ?>><?php echo esc_html($opt); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif ($type === 'radio'): ?>
                                        <div style="display:flex;gap:12px;padding-top:4px;">
                                        <?php foreach ($options as $opt): ?>
                                            <label style="display:flex;align-items:center;gap:4px;font-size:12px;cursor:pointer;">
                                                <input type="radio" name="<?php echo $name; ?>" value="<?php echo esc_attr($opt); ?>" <?php checked($val, $opt); ?> <?php echo $required; ?>>
                                                <?php echo esc_html($opt); ?>
                                            </label>
                                        <?php endforeach; ?>
                                        </div>
                                    <?php elseif ($type === 'checkbox'): ?>
                                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;padding-top:4px;">
                                            <input type="checkbox" name="<?php echo $name; ?>" value="1" <?php checked($val, '1'); ?>>
                                            <?php echo esc_html($pf['label']); ?>
                                        </label>
                                    <?php elseif ($type === 'file'): ?>
                                        <input type="file" name="custom_field_file[<?php echo $pf['id']; ?>]" class="pnx-input" <?php echo $required; ?>>
                                        <?php if ($val): $url = wp_get_attachment_url($val); ?>
                                            <a href="<?php echo esc_url($url); ?>" target="_blank" style="font-size:11px;color:var(--pnx-primary);">فایل فعلی</a>
                                        <?php endif; ?>
                                    <?php elseif ($type === 'date'): ?>
                                        <?php $parts = $val ? explode('/', $val) : array('', '', ''); ?>
                                        <div class="pnx-date-selects" style="display:flex;gap:6px;">
                                            <input type="hidden" name="<?php echo $name; ?>" value="<?php echo esc_attr($val); ?>">
                                            <select name="date_year_<?php echo $pf['id']; ?>" class="pnx-select" style="flex:1" <?php echo $required; ?>>
                                                <option value="">سال</option>
                                                <?php for ($y = 1404; $y >= 1300; $y--): ?>
                                                    <option value="<?php echo $y; ?>" <?php selected($parts[0], (string)$y); ?>><?php echo $y; ?></option>
                                                <?php endfor; ?>
                                            </select>
                                            <select name="date_month_<?php echo $pf['id']; ?>" class="pnx-select" style="flex:1" <?php echo $required; ?>>
                                                <option value="">ماه</option>
                                                <?php foreach (array('فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند') as $i => $m): ?>
                                                    <option value="<?php echo $i + 1; ?>" <?php selected($parts[1], (string)($i + 1)); ?>><?php echo $m; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="date_day_<?php echo $pf['id']; ?>" class="pnx-select" style="flex:1" <?php echo $required; ?>>
                                                <option value="">روز</option>
                                                <?php for ($d = 1; $d <= 31; $d++): ?>
                                                    <option value="<?php echo $d; ?>" <?php selected($parts[2], (string)$d); ?>><?php echo $d; ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                    <?php else: ?>
                                        <input type="<?php echo $type === 'number' ? 'number' : ($type === 'url' ? 'url' : ($type === 'tel' ? 'tel' : ($type === 'email' ? 'email' : 'text'))); ?>" name="<?php echo $name; ?>" class="pnx-input<?php echo $ltr; ?>" value="<?php echo esc_attr($val); ?>" <?php echo $required; ?> <?php echo $pf['id'] === 'email' ? 'autocomplete="email"' : ''; ?>>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; endif; ?>

                            <div style="grid-column:1/-1;padding-top:8px;">
                                <button type="submit" class="pnx-btn pnx-btn-primary pnx-btn-submit">ذخیره اطلاعات</button>
                            </div>
                            <input type="hidden" name="action" value="panex_update_profile">
                            <?php wp_nonce_field('panex_profile_nonce', 'panex_nonce'); ?>
                        </form>
                    </div>

                    <div class="pnx-card">
                        <div class="pnx-card-header">
                            <h3 class="pnx-card-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                تغییر رمز عبور
                            </h3>
                        </div>
                        <p style="font-size:12px;color:var(--pnx-text-light);margin:0 0 16px;">اگر قصد تغییر رمز عبور ندارید، این بخش را خالی بگذارید.</p>
                        <form id="pnx-password-form" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div class="pnx-form-group" style="grid-column:1/-1;">
                                <label for="pnx-old-pass">رمز عبور فعلی</label>
                                <input type="password" id="pnx-old-pass" name="old_password" class="pnx-input pnx-input-ltr" autocomplete="current-password">
                            </div>
                            <div class="pnx-form-group">
                                <label for="pnx-new-pass">رمز عبور جدید</label>
                                <input type="password" id="pnx-new-pass" name="new_password" class="pnx-input pnx-input-ltr" autocomplete="new-password">
                            </div>
                            <div class="pnx-form-group">
                                <label for="pnx-confirm-pass">تکرار رمز عبور جدید</label>
                                <input type="password" id="pnx-confirm-pass" name="confirm_password" class="pnx-input pnx-input-ltr" autocomplete="new-password">
                            </div>
                            <div style="grid-column:1/-1;padding-top:8px;">
                                <button type="submit" class="pnx-btn pnx-btn-primary">بروزرسانی رمز عبور</button>
                            </div>
                        </form>
                    </div>
            </div>
        <?php if (!$embedded): ?>
        </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }

    public function handle_update() {
        check_ajax_referer('panex_profile_nonce', 'panex_nonce');
        $user_id = get_current_user_id();
        $userdata = array('ID' => $user_id);

        $profile_fields = Panex::get_registration_fields('profile');
        if (!empty($profile_fields)) {
            foreach ($profile_fields as $pf) {
                $id = $pf['id'];
                $is_custom = empty($pf['builtin']);
                if ($is_custom) {
                    $key = $id;
                    if ($pf['type'] === 'date') {
                        $y = isset($_POST["date_year_$key"]) ? sanitize_text_field($_POST["date_year_$key"]) : '';
                        $m = isset($_POST["date_month_$key"]) ? sanitize_text_field($_POST["date_month_$key"]) : '';
                        $d = isset($_POST["date_day_$key"]) ? sanitize_text_field($_POST["date_day_$key"]) : '';
                        $value = $y && $m && $d ? sprintf('%04d/%02d/%02d', $y, $m, $d) : '';
                        update_user_meta($user_id, 'panex_field_' . $key, $value);
                    } elseif (isset($_POST['custom_field'][$key])) {
                        update_user_meta($user_id, 'panex_field_' . $key, sanitize_text_field($_POST['custom_field'][$key]));
                    }
                } elseif ($id === 'first_name') {
                    if (!empty($_POST['first_name'])) {
                        $userdata['first_name'] = sanitize_text_field($_POST['first_name']);
                        update_user_meta($user_id, 'billing_first_name', $userdata['first_name']);
                    }
                } elseif ($id === 'last_name') {
                    if (!empty($_POST['last_name'])) {
                        $userdata['last_name'] = sanitize_text_field($_POST['last_name']);
                        update_user_meta($user_id, 'billing_last_name', $userdata['last_name']);
                    }
                } elseif ($id === 'display_name') {
                    if (!empty($_POST['display_name'])) $userdata['display_name'] = sanitize_text_field($_POST['display_name']);
                } elseif ($id === 'email') {
                    if (!empty($_POST['email'])) {
                        $email = sanitize_email($_POST['email']);
                        $existing = get_user_by('email', $email);
                        if ($existing && $existing->ID !== $user_id) {
                            wp_send_json_error(array('message' => 'این ایمیل قبلا توسط کاربر دیگری استفاده شده است.'));
                        }
                        $userdata['user_email'] = $email;
                        update_user_meta($user_id, 'billing_email', $email);
                    }
                } elseif ($id === 'description') {
                    if (!empty($_POST['description'])) $userdata['description'] = sanitize_textarea_field($_POST['description']);
                } elseif ($id === 'phone') {
                    if (isset($_POST['phone'])) update_user_meta($user_id, 'panex_phone', sanitize_text_field($_POST['phone']));
                }
            }
        }

        if (!empty($_POST['new_password'])) {
            $new_pass = wp_unslash($_POST['new_password']);
            $confirm_pass = wp_unslash($_POST['confirm_password'] ?? '');
            if ($new_pass !== $confirm_pass) {
                wp_send_json_error(array('message' => 'رمز عبور و تکرار آن مطابقت ندارند.'));
            }
            if (strlen($new_pass) < 6) {
                wp_send_json_error(array('message' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.'));
            }
            $userdata['user_pass'] = $new_pass;
        }

        if (isset($_POST['panex_avatar_preset'])) {
            $p = intval($_POST['panex_avatar_preset']);
            if ($p >= 1 && $p <= 4) {
                update_user_meta($user_id, 'panex_avatar_preset', $p);
                delete_user_meta($user_id, 'panex_avatar_id');
            }
        }

        // Sync WooCommerce billing fields
        $billing_fields = array('billing_state', 'billing_city', 'billing_address_1', 'billing_postcode', 'billing_phone');
        foreach ($billing_fields as $bf) {
            if (isset($_POST[$bf])) {
                update_user_meta($user_id, $bf, sanitize_text_field($_POST[$bf]));
            }
        }

        if (!empty($_FILES['custom_field_file'])) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            foreach ($_FILES['custom_field_file']['name'] as $key => $name) {
                if (!empty($name)) {
                    $file = array(
                        'name' => $_FILES['custom_field_file']['name'][$key],
                        'type' => $_FILES['custom_field_file']['type'][$key],
                        'tmp_name' => $_FILES['custom_field_file']['tmp_name'][$key],
                        'error' => $_FILES['custom_field_file']['error'][$key],
                        'size' => $_FILES['custom_field_file']['size'][$key],
                    );
                    $aid = media_handle_sideload($file, 0);
                    if (!is_wp_error($aid)) update_user_meta($user_id, 'panex_field_' . $key, $aid);
                }
            }
        }

        wp_update_user($userdata);
        do_action('panex_profile_updated', $user_id);
        wp_send_json_success(array('message' => 'پروفایل با موفقیت به روز رسانی شد.'));
    }

    public function assign_default_avatar($user_id) {
        if (get_user_meta($user_id, 'panex_avatar_preset', true)) return;
        $available = array();
        for ($i = 1; $i <= 4; $i++) {
            if ($this->preset_exists($i)) $available[] = $i;
        }
        if (!empty($available)) {
            update_user_meta($user_id, 'panex_avatar_preset', $available[array_rand($available)]);
        }
    }

    public function handle_avatar_preset() {
        check_ajax_referer('panex_nonce', 'nonce');
        $preset = isset($_POST['preset']) ? intval($_POST['preset']) : 0;
        if ($preset < 1 || $preset > 4 || !$this->preset_exists($preset)) {
            wp_send_json_error(array('message' => 'آواتار نامعتبر است.'));
        }
        update_user_meta(get_current_user_id(), 'panex_avatar_preset', $preset);
        delete_user_meta(get_current_user_id(), 'panex_avatar_id');
        wp_send_json_success(array('message' => 'آواتار با موفقیت انتخاب شد.'));
    }
}

Panex_Profile::get_instance();
