<?php
defined('ABSPATH') || exit;

class Panex_Dashboard {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_shortcode('panex_dashboard', array($this, 'render'));
        add_action('wp_ajax_panex_dismiss_notification', array($this, 'dismiss_notification'));
        add_action('wp_ajax_panex_load_tab', array($this, 'ajax_load_tab'));
        add_action('wp_ajax_panex_submit_review', array($this, 'ajax_submit_review'));
        add_action('wp_ajax_panex_save_address', array($this, 'ajax_save_address'));
        add_action('wp_ajax_panex_delete_address', array($this, 'ajax_delete_address'));
        add_action('wp_ajax_panex_order_details', array($this, 'ajax_order_details'));
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_action('wp', array($this, 'track_activity'));
    }

    public function register_rest_routes() {
        register_rest_route('panex/v1', '/load-tab', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_load_tab'),
            'permission_callback' => function() {
                return is_user_logged_in();
            },
        ));
    }

    public function rest_load_tab($request) {
        $tab = $request->get_param('tab');
        $tab = $tab ? sanitize_key($tab) : 'dashboard';
        $user = wp_get_current_user();
        ob_start();
        try {
            $this->render_tab($tab, $user);
        } catch (Throwable $e) {
            ob_end_clean();
            return new WP_Error('render_error', $e->getMessage(), array('status' => 500));
        }
        $html = ob_get_clean();
        return array('html' => $html);
    }

    public function track_activity() {
        if (!is_user_logged_in()) return;
        $is_panex = has_shortcode(get_post_field('post_content', get_queried_object_id()), 'panex_dashboard');
        if (!$is_panex && !get_query_var('panex_page')) return;
        $user_id = get_current_user_id();
        $last = get_user_meta($user_id, 'panex_last_activity', true);
        if (!$last || (time() - $last) > 60) {
            update_user_meta($user_id, 'panex_last_activity', time());
        }
    }

    // Full panel render (for standalone page / shortcode)
    public function render() {
        if (!is_user_logged_in()) {
            return '<div class="pnx-alert pnx-alert-error">برای دسترسی به پنل کاربری باید <a href="' . Panex::get_auth_page_url() . '" style="color:inherit;text-decoration:underline;">وارد</a> شوید.</div>';
        }

        $user = wp_get_current_user();
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'dashboard';
        $dark_mode_setting = Panex::get_option('dark_mode', 'light');
        ob_start();
        ?>
        <?php if ($dark_mode_setting === 'dark'): ?>
        <script>document.body.classList.add('pnx-dark-mode');</script>
        <?php elseif ($dark_mode_setting === 'auto'): ?>
        <script>if(window.matchMedia('(prefers-color-scheme:dark)').matches){document.body.classList.add('pnx-dark-mode')}</script>
        <?php endif; ?>
        <div class="pnx-wrapper pnx-animate-in" data-pnx-dark-mode="<?php echo esc_attr($dark_mode_setting); ?>">
            <?php $this->header($user); ?>
            <?php $this->mobile_overlay($user); ?>
            <div class="pnx-main-grid">
                <aside class="pnx-sidebar">
                    <?php $this->nav_sidebar($user); ?>
                    <?php $this->support_card(); ?>
                </aside>
                <main class="pnx-content" id="pnx-content-area">
                    <?php $this->render_tab($tab, $user); ?>
                </main>
            </div>
            <?php $this->mobile_nav($tab); ?>
            <div class="pnx-message" id="pnx-message-area"></div>

            <!-- Order detail modal -->
            <div id="pnx-order-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;z-index:99999;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);align-items:center;justify-content:center;">
                <div style="background:var(--pnx-card,#fff);border-radius:20px;max-width:520px;width:90%;max-height:85vh;overflow-y:auto;padding:28px 24px 20px;box-shadow:0 25px 50px rgba(0,0,0,0.2);position:relative;direction:rtl;">
                    <button id="pnx-order-modal-close" style="position:absolute;top:12px;left:16px;background:none;border:none;font-size:22px;cursor:pointer;color:var(--pnx-text-muted,#9ca3af);line-height:1;" aria-label="بستن">&times;</button>
                    <h3 style="margin:0 0 16px;font-size:16px;font-weight:800;color:var(--pnx-text,#222222);display:flex;align-items:center;gap:8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        جزئیات سفارش
                    </h3>
                    <div id="pnx-order-modal-body" style="font-size:13px;line-height:1.7;color:var(--pnx-text,#222222);">در حال بارگذاری...</div>
                </div>
            </div>
            <script>
            jQuery(function($) {
                var modal = $('#pnx-order-modal');
                var body = $('#pnx-order-modal-body');

                $(document).on('click', '.pnx-order-detail', function() {
                    var oid = $(this).data('order');
                    body.html('<div style="text-align:center;padding:24px;"><span class="pnx-spinner" style="border-color:rgba(79,70,229,0.2);border-top-color:#4f46e5;"></span><p style="margin-top:12px;font-size:12px;color:#9ca3af;">در حال بارگذاری...</p></div>');
                    modal.css('display', 'flex');

                    $.ajax({
                        url: panex_ajax.ajax_url,
                        type: 'POST',
                        data: { action: 'panex_order_details', order_id: oid, nonce: panex_ajax.nonce },
                        success: function(res) {
                            if (res.success) {
                                body.html(res.data.html);
                            } else {
                                body.html('<div style="text-align:center;padding:24px;color:#ef4444;">' + res.data.message + '</div>');
                            }
                        },
                        error: function() {
                            body.html('<div style="text-align:center;padding:24px;color:#ef4444;">خطا در دریافت اطلاعات</div>');
                        }
                    });
                });

                $('#pnx-order-modal-close').on('click', function() {
                    modal.hide();
                });

                $(document).on('click', function(e) {
                    if ($(e.target).is(modal)) {
                        modal.hide();
                    }
                });
            });
            </script>
        </div>
        <script>
        jQuery(function($) {
            $(document).on('click', '.pnx-nav-item:not([target="_blank"])', function(e) {
                var href = $(this).attr('href');
                if (href && href.indexOf('tab=') > -1) {
                    var tab = href.split('tab=')[1].split('&')[0];
                    if (window.loadTab) {
                        e.preventDefault();
                        loadTab(tab);
                    }
                }
            });
            $(document).on('click', '.pnx-mobile-nav-item', function(e) {
                var href = $(this).data('href');
                if (href && window.loadTab) {
                    e.preventDefault();
                    loadTab(href);
                }
            });
            if (typeof panex_ajax !== 'undefined' && (panex_ajax.ajax_url || panex_ajax.rest_url)) {
                window.loadTab = function(tab) {
                    var $area = $('#pnx-content-area');
                    $area.html('<div class="pnx-skeleton-wrap"><div class="pnx-skeleton pnx-skeleton-hero"></div><div class="pnx-skeleton-row"><div class="pnx-skeleton pnx-skeleton-card"></div><div class="pnx-skeleton pnx-skeleton-card"></div></div><div class="pnx-skeleton pnx-skeleton-table"></div></div>');
                    var url = panex_ajax.rest_url || panex_ajax.ajax_url;
                    var data = panex_ajax.rest_url ? { tab: tab } : { action: 'panex_load_tab', tab: tab, nonce: panex_ajax.nonce };
                    var jqxhr = $.ajax({
                        url: url,
                        type: 'POST',
                        data: data,
                        dataType: 'json',
                        beforeSend: function(xhr) {
                            if (panex_ajax.rest_nonce) {
                                xhr.setRequestHeader('X-WP-Nonce', panex_ajax.rest_nonce);
                            }
                        }
                    });
                    jqxhr.done(function(response) {
                        if (response.html) {
                            $area.html(response.html);
                            history.replaceState(null, '', '?tab=' + tab);
                            $('.pnx-nav-item').removeClass('active');
                            $('.pnx-nav-item[href*="tab=' + tab + '"]').addClass('active');
                            $('.pnx-mobile-nav-item').removeClass('active');
                            $('.pnx-mobile-nav-item[data-href="' + tab + '"]').addClass('active');
                        } else if (response.data && response.data.html) {
                            $area.html(response.data.html);
                            history.replaceState(null, '', '?tab=' + tab);
                            $('.pnx-nav-item').removeClass('active');
                            $('.pnx-nav-item[href*="tab=' + tab + '"]').addClass('active');
                            $('.pnx-mobile-nav-item').removeClass('active');
                            $('.pnx-mobile-nav-item[data-href="' + tab + '"]').addClass('active');
                        } else {
                            var msg = response.message || (response.data && response.data.message) || 'خطا در بارگذاری';
                            $area.html('<div class="pnx-alert pnx-alert-error" style="margin:20px;">' + msg + '</div>');
                        }
                    });
                    jqxhr.fail(function(jqXHR, status, err) {
                        $area.html('<div class="pnx-alert pnx-alert-error" style="margin:20px;">خطا در ارتباط با سرور (HTTP ' + jqXHR.status + ')<br><small>URL: ' + url + '</small></div>');
                    });
                };
            }
        });
        </script>
        <?php
        return ob_get_clean();
    }

    // WC Dashboard
    public function render_wc_dashboard() {
        if (!is_user_logged_in()) return;
        $user = wp_get_current_user();
        $this->hero($user);
        $this->stats($user);
        $this->transactions_card($user);
        $this->recent_orders($user);
    }

    public function render_wc_orders() {
        if (!is_user_logged_in()) return;
        $user = wp_get_current_user();
        $this->orders_page($user);
    }

    public function render_wc_downloads() {
        if (!is_user_logged_in()) return;
        $user = wp_get_current_user();
        $this->downloads_page($user);
    }

    // AJAX handler
    public function ajax_load_tab() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }
        $tab = isset($_POST['tab']) ? sanitize_key($_POST['tab']) : 'dashboard';
        $user = wp_get_current_user();
        ob_start();
        try {
            $this->render_tab($tab, $user);
        } catch (Throwable $e) {
            ob_end_clean();
            wp_send_json_error(array('message' => 'Render error: ' . $e->getMessage()));
        }
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }

    public function ajax_submit_review() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'Not logged in'));

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';

        if (!$product_id || $rating < 1 || $rating > 5 || empty($content)) {
            wp_send_json_error(array('message' => 'لطفا امتیاز و نظر خود را وارد کنید.'));
        }

        $user_id = get_current_user_id();
        $product = wc_get_product($product_id);
        if (!$product) wp_send_json_error(array('message' => 'محصول یافت نشد.'));

        if (!function_exists('wc_customer_bought_product')) wp_send_json_error(array('message' => 'خطا در بررسی خرید.'));

        if (!wc_customer_bought_product($user_id, $user_id, $product_id)) {
            wp_send_json_error(array('message' => 'شما این محصول را خریداری نکرده‌اید.'));
        }

        // Check if already reviewed
        $existing = get_comments(array(
            'user_id' => $user_id,
            'post_id' => $product_id,
            'post_type' => 'product',
            'status' => 'approve',
            'count' => true,
        ));
        if ($existing > 0) wp_send_json_error(array('message' => 'شما قبلاً برای این محصول نظر ثبت کرده‌اید.'));

        $commentdata = array(
            'comment_post_ID' => $product_id,
            'comment_author' => wp_get_current_user()->display_name,
            'comment_author_email' => wp_get_current_user()->user_email,
            'comment_content' => $content,
            'comment_type' => 'review',
            'user_id' => $user_id,
            'comment_approved' => 1,
        );

        $comment_id = wp_insert_comment($commentdata);
        if (!$comment_id) wp_send_json_error(array('message' => 'خطا در ثبت نظر.'));

        update_comment_meta($comment_id, 'rating', $rating);
        do_action('comment_post', $comment_id, 1, $commentdata);

        wp_send_json_success(array('message' => 'نظر شما با موفقیت ثبت شد و سکه به حساب شما اضافه شد.'));
    }

    private function render_tab($tab, $user) {
        $sec_vis = get_option('panex_sections_visibility', array());
        $tab_vis = isset($sec_vis[$tab]) ? $sec_vis[$tab] : null;

        if ($tab === 'dashboard') {
            if ($tab_vis === null || in_array('hero', $tab_vis)) $this->hero($user);
            $this->stats($user, $tab_vis);
            if ($tab_vis === null || in_array('transactions', $tab_vis)) $this->transactions_card($user);
            if ($tab_vis === null || in_array('recent_orders', $tab_vis)) $this->recent_orders($user);
        } elseif ($tab === 'orders') {
            $this->orders_page($user);
        } elseif ($tab === 'downloads') {
            $this->downloads_page($user);
        } elseif ($tab === 'support') {
            $this->support_page($user);
        } elseif ($tab === 'wallet') {
            $this->wallet_page($user);
        } elseif ($tab === 'club') {
            $this->club_page($user, $tab_vis);
        } elseif ($tab === 'addresses') {
            $this->addresses_page($user);
        } elseif ($tab === 'reviews') {
            $this->reviews_page($user);
        } elseif ($tab === 'profile') {
            $profile = $this->get_profile($user);
            $coupon_code = Panex::get_instance()->get_coupon_code_for_user($user->ID);
            $coupon_meta = array();

            if ($coupon_code && Panex::is_woocommerce_active()) {
                try {
                    $wc_coupon = new WC_Coupon($coupon_code);
                    if (!$wc_coupon->get_id()) {
                        Panex::get_instance()->ensure_user_coupon($user->ID);
                        $wc_coupon = new WC_Coupon($coupon_code);
                    }
                    if ($wc_coupon->get_id()) {
                        $type = $wc_coupon->get_discount_type();
                        $amount = $wc_coupon->get_amount();
                        $min = $wc_coupon->get_minimum_amount();
                        $expires = $wc_coupon->get_date_expires();

                        if ($type === 'percent') {
                            $coupon_meta[] = $amount . '٪ تخفیف';
                        } else {
                            $coupon_meta[] = number_format($amount) . ' تومان تخفیف';
                        }
                        if ($min > 0) {
                            $coupon_meta[] = 'حداقل خرید: ' . number_format($min) . ' تومان';
                        }
                        if ($expires) {
                            $coupon_meta[] = 'اعتبار تا ' . Panex::format_date_persian($expires->getTimestamp(), false);
                        }
                    }
                } catch (Exception $e) {}
            }

            if ($coupon_code && !empty($coupon_meta)):
            ?>
            <div class="pnx-coupon-card">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    کد تخفیف شما
                </h3>
                <?php if (!empty($coupon_meta)): ?>
                    <div class="pnx-coupon-meta">
                        <?php foreach ($coupon_meta as $meta): ?>
                            <span class="pnx-coupon-badge"><?php echo $meta; ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p>از این کد تخفیف در خریدهای خود استفاده کنید.</p>
                <div class="pnx-coupon-code" onclick="var e=this;navigator.clipboard.writeText('<?php echo esc_js($coupon_code); ?>').then(function(){e.style.borderColor='#34d399';e.style.background='rgba(52,211,153,0.2)';setTimeout(function(){e.style.borderColor='';e.style.background=''},1500)})">
                    <?php echo esc_html($coupon_code); ?>
                    <span class="pnx-coupon-copy">کپی</span>
                </div>
            </div>
            <?php endif;
            echo do_shortcode('[panex_edit_profile embedded="yes"]');
        } else {
            $this->hero($user);
            $this->stats($user);
            $this->transactions_card($user);
            $this->recent_orders($user);
        }
    }

    private function header($user) {
        $avatar = get_avatar_url($user->ID, array('size' => 36));
        $profile = $this->get_profile($user);
        $logo_id = get_option('panex_panel_logo', '');
        $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : PANEX_URL . 'assets/images/Logo/Panex_Logo.webp';
        $logo_text = Panex::get_option('panel_logo_text', 'PNX');
        $panel_title = Panex::get_option('panel_title', 'پنل کاربری پَنِکس');
        $panel_subtitle = Panex::get_option('panel_subtitle', 'طراحی شده توسط تیم ریزمون');
        $notif_count = $this->get_notification_count($user);
        ?>
        <header class="pnx-header">
            <div class="pnx-header-inner">
                <div class="pnx-header-left">
                    <button class="pnx-hamburger">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <?php if ($logo_url): ?>
                        <img src="<?php echo esc_url($logo_url); ?>" alt="" style="height:48px;width:auto;border-radius:12px;">
                    <?php else: ?>
                        <span class="pnx-header-logo"><?php echo esc_html($logo_text); ?></span>
                    <?php endif; ?>
                    <div>
                        <div class="pnx-header-title"><?php echo esc_html($panel_title); ?></div>
                        <div class="pnx-header-subtitle"><?php echo esc_html($panel_subtitle); ?></div>
                    </div>
                </div>
                <div class="pnx-header-right">
                    <div class="pnx-wallet-widget">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        <span>موجودی</span>
                        <strong><?php echo number_format($profile['wallet'], 0); ?> تومان</strong>
                    </div>

                    <div class="pnx-notif-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        <?php if ($notif_count > 0): ?><span class="pnx-notif-count"><?php echo $notif_count > 99 ? '99+' : $notif_count; ?></span><?php endif; ?>
                        <div class="pnx-notif-dropdown" style="display:none;">
                            <h4>اعلان‌های اخیر</h4>
                            <?php $this->notification_list($user); ?>
                        </div>
                    </div>
                    <a href="<?php echo esc_url(Panex::get_panel_url() . '?tab=profile'); ?>" style="display:flex;align-items:center;line-height:0;"><img src="<?php echo esc_url($avatar); ?>" alt="" class="pnx-avatar-sm"></a>
                </div>
            </div>
        </header>
        <?php
    }

    private function mobile_overlay($user) {
        $logo_id = get_option('panex_panel_logo', '');
        $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : PANEX_URL . 'assets/images/Logo/Panex_Logo.webp';
        $logo_text = Panex::get_option('panel_logo_text', 'PNX');
        ?>
        <div class="pnx-mobile-overlay" style="display:none;">
            <div class="pnx-mobile-backdrop"></div>
            <div class="pnx-mobile-sidebar">
                <div class="pnx-mobile-sidebar-header">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <?php if ($logo_url): ?>
                            <img src="<?php echo esc_url($logo_url); ?>" alt="" style="height:32px;width:auto;border-radius:8px;">
                        <?php else: ?>
                            <span class="pnx-header-logo"><?php echo esc_html($logo_text); ?></span>
                        <?php endif; ?>
                        <span class="pnx-header-title">منوی پنل</span>
                    </div>
                    <button class="pnx-mobile-close">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <?php $this->nav_sidebar($user); ?>
            </div>
        </div>
        <?php
    }

    private function nav_sidebar($user) {
        $menus = $this->get_menus($user);
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'dashboard';
        $bottom_ids = array('logout');
        $main_items = array();
        $bottom_items = array();
        foreach ($menus as $menu) {
            if (in_array($menu['tab_id'], $bottom_ids)) {
                $bottom_items[] = $menu;
            } else {
                $main_items[] = $menu;
            }
        }
        ?>
        <nav class="pnx-nav">
            <?php foreach ($main_items as $menu):
                $is_active = ($tab === 'dashboard' && $menu['is_first']) || ($tab === $menu['tab_id']);
                if ($menu['link']): ?>
                    <a href="<?php echo esc_url($menu['link']); ?>" target="<?php echo esc_attr($menu['target']); ?>" class="pnx-nav-item <?php echo $is_active ? 'active' : ''; ?>">
                        <span class="pnx-nav-icon"><?php echo $menu['icon']; ?><span><?php echo esc_html($menu['title']); ?></span></span>
                    </a>
                <?php else: ?>
                    <a href="?tab=<?php echo $menu['tab_id']; ?>" class="pnx-nav-item <?php echo $is_active ? 'active' : ''; ?>">
                        <span class="pnx-nav-icon"><?php echo $menu['icon']; ?><span><?php echo esc_html($menu['title']); ?></span></span>
                        <?php if ($menu['badge']): ?><span class="<?php echo $menu['badge_class']; ?>"><?php echo $menu['badge']; ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="pnx-nav-divider"></div>
            <?php foreach ($bottom_items as $menu):
                $is_active = ($tab === 'dashboard' && $menu['is_first']) || ($tab === $menu['tab_id']);
                if ($menu['link']): ?>
                    <a href="<?php echo esc_url($menu['link']); ?>" target="<?php echo esc_attr($menu['target']); ?>" class="pnx-nav-item pnx-nav-bottom <?php echo $is_active ? 'active' : ''; ?>">
                        <span class="pnx-nav-icon"><?php echo $menu['icon']; ?><span><?php echo esc_html($menu['title']); ?></span></span>
                    </a>
                <?php else: ?>
                    <a href="?tab=<?php echo $menu['tab_id']; ?>" class="pnx-nav-item pnx-nav-bottom <?php echo $is_active ? 'active' : ''; ?>">
                        <span class="pnx-nav-icon"><?php echo $menu['icon']; ?><span><?php echo esc_html($menu['title']); ?></span></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    private function profile_card($user) {
        $avatar = get_avatar_url($user->ID, array('size' => 48));
        $is_online = $this->is_user_online($user->ID);
        ?>
        <div class="pnx-profile-card">
            <img src="<?php echo esc_url($avatar); ?>" alt="" class="pnx-avatar-sm">
            <div>
                <h3><?php echo esc_html($user->display_name); ?></h3>
                <span class="pnx-badge <?php echo $is_online ? 'pnx-badge-online' : 'pnx-badge-offline'; ?>"><span class="pnx-badge-dot"></span> <?php echo $is_online ? 'آنلاین' : 'آفلاین'; ?></span>
            </div>
        </div>
        <?php
    }

    private function is_user_online($user_id) {
        $last = get_user_meta($user_id, 'panex_last_activity', true);
        return $last && (time() - $last) < 300;
    }

    private function support_card() {
        ?>
        <div class="pnx-support-card">
            <div class="pnx-agent-orb pnx-agent-orb-1"></div>
            <div class="pnx-agent-orb pnx-agent-orb-2"></div>
            <div class="pnx-agent-grid"></div>
            <div class="pnx-agent-header">
                <div class="pnx-agent-info">
                    <h4>پشتیبان هوشمند</h4>
                    <div class="pnx-agent-online">
                        <span class="pnx-agent-dot"></span>
                        آنلاین
                    </div>
                </div>
            </div>
            <p class="pnx-agent-message">سلام! چطور می‌تونم کمکت کنم؟ تیکت بزن تا در سریع‌ترین زمان پاسخ بگیری.</p>
            <button class="pnx-agent-btn" onclick="if(window.loadTab){loadTab('support')}else{location.href='?tab=support'}">
                شروع مکالمه
                <div class="pnx-agent-typing">
                    <span class="pnx-typing-dot"></span>
                    <span class="pnx-typing-dot"></span>
                    <span class="pnx-typing-dot"></span>
                </div>
            </button>
        </div>
        <?php
    }

    private function hero($user) {
        $profile = $this->get_profile($user);
        $hour = current_time('H');
        if ($hour < 12 && $hour >= 5) $greeting = 'صبح زیبایتان بخیر';
        elseif ($hour < 17) $greeting = 'ظهر بخیر و خدا قوت';
        elseif ($hour < 21) $greeting = 'عصر عالی به خیر';
        else $greeting = 'شب شما آرام و بخیر';
        $avatar = get_avatar_url($user->ID, array('size' => 80));
        $registered = strtotime($user->user_registered);
        $membership_days = floor((time() - $registered) / DAY_IN_SECONDS);
        ?>
        <div class="pnx-hero">
            <div class="pnx-hero-orb pnx-hero-orb-1"></div>
            <div class="pnx-hero-orb pnx-hero-orb-2"></div>
            <div class="pnx-hero-orb pnx-hero-orb-3"></div>
            <div class="pnx-hero-grid"></div>
            <div class="pnx-hero-content">
                <div class="pnx-hero-main">
                    <div class="pnx-hero-avatar-wrap">
                        <img src="<?php echo esc_url($avatar); ?>" alt="" class="pnx-hero-avatar">
                        <span class="pnx-hero-online online"></span>
                    </div>
                    <div class="pnx-hero-text">
                        <div class="pnx-hero-greeting"><?php echo $greeting; ?></div>
                        <h1><?php echo esc_html($user->display_name); ?></h1>
                        <p><?php echo esc_html(get_bloginfo('description') ?: 'به پنل کاربری خود خوش آمدید. از اینجا می‌توانید سفارشات، دانلودی‌ها، پروفایل و سایر بخش‌ها را مدیریت کنید.'); ?></p>
                        <div class="pnx-hero-meta">
                            <span class="pnx-hero-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <?php echo number_format($membership_days); ?> روز عضویت
                            </span>
                            <span class="pnx-hero-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="17"/></svg>
                                <?php echo number_format($profile['order_count']); ?> سفارش
                            </span>
                            <span class="pnx-hero-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>
                                <?php if (Panex::get_option('club_enable', '0') === '1'): ?><?php echo number_format($profile['club_coins']); ?> <?php echo esc_html(Panex::get_option('club_coin_name', 'امتیاز')); ?><?php else: ?>عضویت<?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="pnx-hero-stats">
                    <div class="pnx-hero-stat-card">
                        <div class="pnx-hero-stat-icon" style="background:rgba(16,185,129,0.15);color:#10b981;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        </div>
                        <div>
                            <span class="pnx-hero-stat-label">کیف پول</span>
                            <span class="pnx-hero-stat-value"><?php echo number_format($profile['wallet']); ?> <small>تومان</small></span>
                        </div>
                    </div>
                    <div class="pnx-hero-stat-card">
                        <div class="pnx-hero-stat-icon" style="background:rgba(245,158,11,0.15);color:#f59e0b;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>
                        </div>
                        <div>
                            <span class="pnx-hero-stat-label">نظرات</span>
                            <span class="pnx-hero-stat-value"><?php echo $profile['review_count']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function stats($user, $tab_vis = null) {
        $profile = $this->get_profile($user);
        $stats = array(
            'stat_wallet' => array('value' => number_format($profile['wallet']) . ' تومان', 'label' => 'موجودی کیف پول', 'action' => 'افزایش اعتبار', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>', 'icon_bg' => '#ecfdf5', 'icon_color' => '#059669', 'tab' => 'wallet'),
            'stat_orders' => array('value' => $profile['order_count'] . ' سفارش', 'label' => 'تعداد کل سفارشات', 'action' => 'مشاهده همه', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>', 'icon_bg' => '#eef2ff', 'icon_color' => '#4f46e5', 'tab' => 'orders'),
            'stat_reviews' => array('value' => $profile['review_count'] . ' نظر', 'label' => 'نظرات ثبت شده', 'action' => '', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>', 'icon_bg' => '#fffbeb', 'icon_color' => '#f59e0b'),
            'stat_tickets' => array('value' => $profile['ticket_count'] . ' مورد', 'label' => 'تیکت‌های فعال', 'action' => 'پشتیبانی فوری', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>', 'icon_bg' => '#fef2f2', 'icon_color' => '#dc2626', 'tab' => 'support'),
        );

        if ($tab_vis !== null) {
            $stats = array_intersect_key($stats, array_flip($tab_vis));
        }

        echo '<div class="pnx-stats">';
        foreach ($stats as $key => $s) {
            echo '<div class="pnx-stat-card" style="--stat-accent:' . $s['icon_color'] . ';">';
            echo '<div class="pnx-stat-icon" style="background:' . $s['icon_bg'] . ';color:' . $s['icon_color'] . ';">';
            echo $s['icon'];
            echo '</div>';
            echo '<div class="pnx-stat-info">';
            echo '<p class="pnx-stat-label">' . $s['label'] . '</p>';
            echo '<p class="pnx-stat-value">' . $s['value'] . '</p>';
            if ($s['action']) {
            }
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }

    private function wallet_page($user) {
        $profile = $this->get_profile($user);
        $balance = $profile['wallet'];
        $transactions = $profile['transactions'];
        $wc_gateway = Panex::is_woocommerce_active() && WC()->payment_gateways() && !empty(WC()->payment_gateways()->get_available_payment_gateways());
        $ir_gateway = Panex::get_option('wallet_gateway', '');
        $has_gateway = $wc_gateway || !empty($ir_gateway);
        ?>
        <div class="pnx-wallet-page">
            <?php if (isset($_GET['payment_success'])): ?>
                <div class="pnx-alert pnx-alert-success" style="text-align:center;padding:14px;border-radius:10px;background:#ecfdf5;color:#065f46;font-size:13px;font-weight:600;margin-bottom:16px;"><?php echo esc_html(get_transient('panex_payment_notice_payment_success') ?: 'کیف پول شما با موفقیت شارژ شد.'); ?></div>
            <?php elseif (isset($_GET['payment_error'])): ?>
                <div class="pnx-alert pnx-alert-error" style="text-align:center;padding:14px;border-radius:10px;background:#fef2f2;color:#991b1b;font-size:13px;font-weight:600;margin-bottom:16px;"><?php echo esc_html(get_transient('panex_payment_notice_payment_error') ?: 'پرداخت ناموفق بود.'); ?></div>
            <?php endif; ?>
            <div class="pnx-wallet-balance-card">
                <div class="pnx-wallet-balance-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                </div>
                <div>
                    <p class="pnx-wallet-balance-label">موجودی کیف پول</p>
                    <p class="pnx-wallet-balance-amount"><?php echo number_format($balance); ?> <span>تومان</span></p>
                </div>
            </div>

            <div class="pnx-card pnx-card-noshadow" style="padding:24px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">افزایش اعتبار</h3>
                <label style="display:block;font-size:11px;font-weight:600;color:var(--pnx-text-light);margin-bottom:8px;">مبلغ شارژ:</label>
                <div class="pnx-amount-presets" style="margin-bottom:12px;">
                    <button type="button" class="pnx-amount-btn active" data-amount="50000">۵۰,۰۰۰</button>
                    <button type="button" class="pnx-amount-btn" data-amount="100000">۱۰۰,۰۰۰</button>
                    <button type="button" class="pnx-amount-btn" data-amount="200000">۲۰۰,۰۰۰</button>
                    <button type="button" class="pnx-amount-btn" data-amount="500000">۵۰۰,۰۰۰</button>
                </div>
                <input type="number" id="pnx-deposit-amount" value="50000" min="1000" max="10000000" step="10000" class="pnx-input" style="text-align:center;margin-bottom:16px;direction:ltr;">
                <?php if (!empty($ir_gateway) && ($ir_gateway === 'both' || in_array($ir_gateway, array('zarinpal', 'mellat')))): ?>
                    <label style="display:block;font-size:11px;font-weight:600;color:var(--pnx-text-light);margin-bottom:8px;">درگاه پرداخت:</label>
                    <select id="pnx-deposit-gateway" class="pnx-input" style="margin-bottom:12px;text-align:center;">
                        <?php if ($ir_gateway === 'both' || $ir_gateway === 'zarinpal'): ?>
                            <option value="zarinpal">زرین‌پال</option>
                        <?php endif; ?>
                        <?php if ($ir_gateway === 'both' || $ir_gateway === 'mellat'): ?>
                            <option value="mellat">ملت</option>
                        <?php endif; ?>
                    </select>
                <?php endif; ?>
                <?php if (!$has_gateway): ?>
                    <div class="pnx-alert pnx-alert-warning" style="text-align:center;padding:16px;border-radius:10px;background:#fef3c7;color:#92400e;font-size:13px;font-weight:600;">روش پرداختی فعال نیست. لطفاً بعداً تلاش کنید.</div>
                <?php else: ?>
                    <button type="button" class="pnx-btn pnx-btn-primary pnx-btn-block" id="pnx-deposit-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        پرداخت و افزایش اعتبار
                    </button>
                <?php endif; ?>
            </div>

            <div class="pnx-card pnx-card-noshadow" style="padding:24px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">تاریخچه تراکنش‌ها</h3>
                <?php if (empty($transactions)): ?>
                    <p style="text-align:center;padding:32px;color:var(--pnx-text-muted);font-size:13px;">هنوز تراکنشی انجام نشده است.</p>
                <?php else:
                    $transactions = array_reverse($transactions);
                    ?>
                    <div class="pnx-transaction-list">
                        <?php foreach ($transactions as $tx): ?>
                            <div class="pnx-transaction-item">
                                <div class="pnx-transaction-info">
                                    <span class="pnx-transaction-desc"><?php echo esc_html($tx['desc']); ?></span>
                                    <span class="pnx-transaction-date"><?php echo Panex::format_date_persian($tx['date']); ?></span>
                                </div>
                                <span class="pnx-transaction-amount <?php echo $tx['amount'] > 0 ? 'pnx-transaction-positive' : 'pnx-transaction-negative'; ?>">
                                    <?php echo $tx['amount'] > 0 ? '+' : ''; ?><?php echo number_format($tx['amount']); ?> تومان
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function club_page($user, $tab_vis = null) {
        if (Panex::get_option('club_enable', '0') !== '1') {
            echo '<div class="pnx-card" style="padding:48px;text-align:center;"><h3 style="margin:0 0 8px;font-size:18px;color:#9ca3af;">باشگاه مشتریان</h3><p style="color:#9ca3af;">این بخش به زودی فعال خواهد شد.</p></div>';
            return;
        }

        Panex::get_instance()->check_club_tier($user->ID);

        $profile = $this->get_profile($user);
        $coins = $profile['club_coins'];
        $transactions = $profile['club_transactions'];
        $coin_name = Panex::get_option('club_coin_name', 'سکه');

        $tiers = array();
        $tiers_data = get_option('panex_club_tiers', '');
        if (!empty($tiers_data)) {
            $decoded = json_decode($tiers_data, true);
            if (is_array($decoded)) {
                $tiers = $decoded;
            } else {
                $lines = array_filter(explode("\n", str_replace("\r\n", "\n", $tiers_data)));
                foreach ($lines as $line) {
                    $parts = array_map('trim', explode('|', $line));
                    if (count($parts) >= 3) {
                        $tiers[] = array('min' => intval($parts[0]), 'type' => $parts[1], 'value' => floatval($parts[2]));
                    }
                }
            }
            usort($tiers, function($a, $b) { return $a['min'] - $b['min']; });
        }

        // Current tier based on coins
        $current_tier_idx = -1;
        foreach ($tiers as $i => $t) {
            if ($coins >= $t['min']) $current_tier_idx = $i;
        }

        $next_tier = ($current_tier_idx + 1 < count($tiers)) ? $tiers[$current_tier_idx + 1] : null;
        $current_tier_display = $current_tier_idx >= 0 ? $current_tier_idx + 1 : 0;
        $total_tiers = count($tiers);

        // Progress
        $progress = 0;
        $progress_label = '';
        $remaining = 0;
        if ($next_tier) {
            $prev_min = $current_tier_idx >= 0 ? $tiers[$current_tier_idx]['min'] : 0;
            $range = $next_tier['min'] - $prev_min;
            $progress = $range > 0 ? min(100, round(($coins - $prev_min) / $range * 100)) : 0;
            $remaining = $next_tier['min'] - $coins;
            $progress_label = number_format($remaining) . ' ' . $coin_name . ' تا سطح بعدی';
        } elseif ($total_tiers > 0) {
            $progress = 100;
            $progress_label = 'به بالاترین سطح رسیده‌اید';
        }

        // Stars
        $star_count = max($total_tiers, 1);
        ?>
        <div class="pnx-club-page">
            <!-- Hero Banner -->
            <?php if ($tab_vis === null || in_array('club_hero', $tab_vis)): ?>
            <div class="pnx-club-hero">
                <div class="pnx-club-orb pnx-club-orb-1"></div>
                <div class="pnx-club-orb pnx-club-orb-2"></div>

                <div class="pnx-club-hero-content">
                    <div class="pnx-club-coins-card">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        <div>
                            <div class="pnx-club-coins-label"><?php echo esc_html($coin_name); ?> های من</div>
                            <div class="pnx-club-coins-amount"><?php echo number_format($coins); ?> <span><?php echo esc_html($coin_name); ?></span></div>
                        </div>
                    </div>

                    <div class="pnx-club-hero-stats">
                        <?php if ($total_tiers > 0): ?>
                            <div class="pnx-club-stars">
                                <?php for ($s = 0; $s < $star_count; $s++): ?>
                                    <span class="pnx-club-star <?php echo $s <= $current_tier_idx ? 'active' : ''; ?>">
                                        <?php if ($s <= $current_tier_idx): ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        <?php else: ?>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        <?php endif; ?>
                                    </span>
                                <?php endfor; ?>
                            </div>
                            <div class="pnx-club-level-text">سطح <?php echo $current_tier_display; ?> از <?php echo $total_tiers; ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Progress Bar -->
                <?php if ($next_tier): ?>
                    <div class="pnx-club-progress">
                        <div class="pnx-club-progress-labels">
                            <span><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> سطح <?php echo $current_tier_display; ?></span>
                            <span><?php echo $progress_label; ?></span>
                            <span><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> سطح <?php echo $current_tier_display + 1; ?></span>
                        </div>
                        <div class="pnx-club-progress-bar">
                            <div class="pnx-club-progress-fill" style="width:<?php echo $progress; ?>%;"></div>
                        </div>
                    </div>
                <?php elseif ($total_tiers > 0): ?>
                    <div class="pnx-club-max-text"><?php echo $progress_label; ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Tiers Table -->
            <?php if ($tab_vis === null || in_array('club_tiers', $tab_vis)): ?>
            <?php if (!empty($tiers)): ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;margin-bottom:20px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    سطوح ستاره و پاداش‌ها
                </h3>
                <div class="pnx-table-wrap">
                    <table class="pnx-table">
                        <thead><tr><th>ستاره</th><th><?php echo esc_html($coin_name); ?> موردنیاز</th><th>پاداش</th><th>وضعیت</th></tr></thead>
                        <tbody>
                            <?php foreach ($tiers as $i => $t):
                                $unlocked = $coins >= $t['min'];
                                $stars_str = '';
                                for ($s = 0; $s < count($tiers); $s++) {
                                    if ($s <= $i) {
                                        $stars_str .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="#fbbf24" stroke="#fbbf24" stroke-width="1" style="vertical-align:middle;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
                                    } else {
                                        $stars_str .= '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5" style="vertical-align:middle;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
                                    }
                                }
                                $reward = $t['type'] === 'percent' ? $t['value'] . '% تخفیف' : number_format($t['value']) . ' تومان تخفیف';
                            ?>
                                <tr class="<?php echo $unlocked ? 'pnx-tier-unlocked' : ''; ?>">
                                    <td class="pnx-tier-stars"><?php echo $stars_str; ?></td>
                                    <td class="pnx-tier-coins"><?php echo number_format($t['min']); ?> <?php echo esc_html($coin_name); ?></td>
                                    <td class="pnx-tier-reward"><?php echo $reward; ?></td>
                                    <td><?php if ($unlocked): ?><span class="pnx-tier-status-unlocked">باز شده</span><?php else: ?><span class="pnx-tier-status-locked">قفل</span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- All Unlocked Coupons -->
            <?php if ($tab_vis === null || in_array('club_coupons', $tab_vis)): ?>
            <?php if ($current_tier_idx >= 0): ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;margin-bottom:20px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    کوپن‌های تخفیف در دسترس
                </h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
                    <?php foreach ($tiers as $i => $t):
                        if ($coins < $t['min']) continue;
                        $code = 'club-' . $user->ID . '-t' . $i;
                        $reward = $t['type'] === 'percent' ? $t['value'] . '٪ تخفیف' : number_format($t['value']) . ' تومان تخفیف';
                    ?>
                        <div class="pnx-coupon-card" style="margin:0;">
                            <div class="pnx-coupon-meta">
                                <span class="pnx-coupon-badge"><?php echo $reward; ?></span>
                                <span class="pnx-coupon-badge">سطح <?php echo $i + 1; ?></span>
                            </div>
                            <h4 style="margin:0 0 6px;font-size:14px;color:#fff;">پاداش سطح <?php echo $i + 1; ?></h4>
                            <p style="margin:0 0 8px;font-size:12px;color:#c7d2fe;">برای استفاده در سفارش خود کد را کپی کنید:</p>
                            <div class="pnx-coupon-code" onclick="var e=this;navigator.clipboard.writeText('<?php echo esc_js($code); ?>').then(function(){e.style.borderColor='#34d399';e.style.background='rgba(52,211,153,0.2)';setTimeout(function(){e.style.borderColor='';e.style.background=''},1500)})" style="direction:ltr;text-align:left;">
                                <?php echo esc_html($code); ?>
                                <span class="pnx-coupon-copy">کپی</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- How to earn -->
            <?php if ($tab_vis === null || in_array('club_how_to_earn', $tab_vis)): ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;margin-bottom:20px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                    چگونه <?php echo esc_html($coin_name); ?> کسب کنیم؟
                </h3>
                <div class="pnx-earn-grid">
                    <div class="pnx-earn-item">
                        <div class="pnx-earn-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        </div>
                        <div class="pnx-earn-title">خرید از فروشگاه</div>
                        <div class="pnx-earn-desc">به ازای هر مبلغ خرید</div>
                    </div>
                    <div class="pnx-earn-item">
                        <div class="pnx-earn-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </div>
                        <div class="pnx-earn-title">شارژ کیف پول</div>
                        <div class="pnx-earn-desc">به ازای هر مبلغ شارژ</div>
                    </div>
                    <?php if (Panex::get_option('club_review_enable', '1') === '1'): ?>
                    <div class="pnx-earn-item">
                        <div class="pnx-earn-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </div>
                        <div class="pnx-earn-title">ثبت نظر</div>
                        <div class="pnx-earn-desc">برای محصول خریداری‌شده</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Review Submission -->
            <?php if ($tab_vis === null || in_array('club_review', $tab_vis)): ?>
            <?php if (Panex::get_option('club_review_enable', '1') === '1'): ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;margin-bottom:20px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>
                    ثبت نظر و دریافت <?php echo esc_html($coin_name); ?>
                </h3>
                <?php
                $reviewed_products = array();
                $user_reviews = get_comments(array('user_id' => $user->ID, 'post_type' => 'product', 'status' => 'approve', 'fields' => 'ids'));
                if (!empty($user_reviews)) {
                    foreach ($user_reviews as $cid) {
                        $pid = get_comment($cid)->comment_post_ID;
                        $reviewed_products[$pid] = true;
                    }
                }

                $orders = wc_get_orders(array(
                    'customer_id' => $user->ID,
                    'status' => array('completed', 'processing'),
                    'limit' => 20,
                    'orderby' => 'date',
                    'order' => 'DESC',
                ));
                $products = array();
                foreach ($orders as $order) {
                    foreach ($order->get_items() as $item) {
                        $pid = $item->get_product_id();
                        if (!isset($products[$pid]) && !isset($reviewed_products[$pid])) {
                            $product = wc_get_product($pid);
                            if ($product) $products[$pid] = $product;
                        }
                    }
                }

                if (empty($products)):
                ?>
                    <p style="text-align:center;padding:20px;color:var(--pnx-text-muted);font-size:13px;">محصولی برای ثبت نظر وجود ندارد. پس از خرید می‌توانید نظر خود را ثبت کنید.</p>
                <?php else: ?>
                    <div style="display:grid;gap:16px;">
                    <?php foreach ($products as $pid => $product): ?>
                        <div class="pnx-review-item" data-product="<?php echo $pid; ?>" style="background:#F1F5F9;border-radius:12px;padding:16px;border:1px solid #E5E5E5;display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
                            <div style="width:60px;height:60px;border-radius:8px;overflow:hidden;flex-shrink:0;background:#E5E5E5;">
                                <?php echo $product->get_image('thumbnail', array('style' => 'width:100%;height:100%;object-fit:cover;')); ?>
                            </div>
                            <div style="flex:1;min-width:160px;">
                                <div style="font-size:13px;font-weight:700;margin-bottom:6px;"><?php echo esc_html($product->get_name()); ?></div>
                                <div class="pnx-star-rating" style="display:flex;gap:4px;margin-bottom:8px;font-size:22px;cursor:pointer;direction:ltr;">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span data-value="<?php echo $s; ?>" style="color:#E5E5E5;transition:color 0.15s;">★</span>
                                    <?php endfor; ?>
                                </div>
                                <textarea class="pnx-review-text" rows="3" style="width:100%;border:1px solid #E5E5E5;border-radius:8px;padding:10px;font-size:12px;font-family:inherit;resize:vertical;box-sizing:border-box;" placeholder="نظر خود را بنویسید..."></textarea>
                                <button class="pnx-btn pnx-btn-primary pnx-review-submit" style="margin-top:8px;padding:8px 24px;font-size:12px;">ثبت نظر و دریافت <?php echo esc_html($coin_name); ?></button>
                                <div class="pnx-review-msg" style="margin-top:6px;font-size:11px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Transaction History -->
            <?php if ($tab_vis === null || in_array('club_transactions', $tab_vis)): ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    تاریخچه تراکنش‌ها
                </h3>
                <?php if (empty($transactions)): ?>
                    <p style="text-align:center;padding:32px;color:var(--pnx-text-muted);font-size:13px;">هنوز تراکنشی انجام نشده است.</p>
                <?php else:
                    $transactions = array_reverse($transactions);
                    ?>
                    <div class="pnx-transaction-list">
                        <?php foreach ($transactions as $tx): ?>
                            <div class="pnx-transaction-item">
                                <div class="pnx-transaction-info">
                                    <span class="pnx-transaction-desc"><?php echo esc_html($tx['desc']); ?></span>
                                    <span class="pnx-transaction-date"><?php echo Panex::format_date_persian($tx['date']); ?></span>
                                </div>
                                <span class="pnx-transaction-amount" style="color:<?php echo $tx['amount'] > 0 ? '#059669' : '#dc2626'; ?>;font-weight:700;">
                                    <?php echo $tx['amount'] > 0 ? '+' : ''; ?><?php echo number_format(abs($tx['amount'])); ?> <?php echo esc_html($coin_name); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function transactions_card($user) {
        $profile = $this->get_profile($user);
        ?>
        <div class="pnx-card" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <div class="pnx-card-header">
                    <h3 class="pnx-card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        تراکنش‌های اخیر
                    </h3>
                </div>
                <div class="pnx-tx-list">
                    <?php $txs = $profile['transactions']; ?>
                    <?php if (empty($txs)): ?>
                        <div class="pnx-tx-item" style="justify-content:center;color:var(--pnx-text-muted);font-size:12px;">هیچ تراکنشی وجود ندارد.</div>
                    <?php else: foreach (array_slice($txs, 0, 4) as $tx): ?>
                        <div class="pnx-tx-item">
                            <div class="pnx-tx-info">
                                <p class="pnx-tx-desc"><?php echo esc_html($tx['desc']); ?></p>
                                <span class="pnx-tx-date"><?php echo Panex::format_date_persian($tx['date']); ?></span>
                            </div>
                            <span class="pnx-tx-amount <?php echo $tx['amount'] > 0 ? 'pnx-tx-positive' : 'pnx-tx-negative'; ?>">
                                <?php echo $tx['amount'] > 0 ? '+' : ''; ?><?php echo number_format(abs($tx['amount'])); ?> تومان
                            </span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div style="text-align:center;margin-top:12px;"><button class="pnx-btn pnx-btn-outline" onclick="window.location.href='?tab=wallet'">مشاهده همه تراکنش‌ها</button></div>
        </div>
        <?php
    }

    private function recent_orders($user) {
        $profile = $this->get_profile($user);
        $orders = $profile['orders'];
        ?>
        <div class="pnx-card">
            <div class="pnx-card-header">
                <h3 class="pnx-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    آخرین وضعیت سفارش‌ها
                </h3>
                <button class="pnx-card-action" onclick="window.location.href='?tab=orders'">مدیریت کامل سفارشات</button>
            </div>
            <?php if (empty($orders)): ?>
                <div class="pnx-empty">
                    <div class="pnx-empty-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></div>
                    <h3>هیچ سفارشی وجود ندارد</h3>
                    <p>شما هنوز سفارشی ثبت نکرده‌اید.</p>
                </div>
            <?php else: ?>
            <div class="pnx-table-wrap">
                <table class="pnx-table">
                    <thead>
                        <tr><th scope="col">کد سفارش</th><th scope="col">محصول</th><th scope="col">تاریخ ثبت</th><th scope="col">وضعیت</th><th scope="col">مبلغ نهایی</th><th scope="col">جزئیات</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                            <tr>
                                <td class="pnx-table-id">#<?php echo esc_html($order['id']); ?></td>
                                <td class="pnx-table-product"><?php echo esc_html($order['products']); ?></td>
                                <td class="pnx-table-date"><?php echo esc_html($order['date']); ?></td>
                                <td><span class="pnx-status pnx-status-<?php echo $order['status']; ?>"><?php echo $this->status_label($order['status']); ?></span></td>
                                <td class="pnx-table-price"><?php echo number_format($order['total']); ?> <small>تومان</small></td>
                                <td><button class="pnx-btn pnx-btn-outline pnx-btn-sm pnx-order-detail" data-order="<?php echo esc_attr($order['id']); ?>">جزئیات</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function orders_page($user) {
        $profile = $this->get_profile($user);
        $orders = $profile['orders'];
        ?>
        <div class="pnx-card">
            <div class="pnx-card-header">
                <h3 class="pnx-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    لیست سفارشات
                </h3>
            </div>
            <?php if (empty($orders)): ?>
                <div class="pnx-empty">
                    <div class="pnx-empty-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></div>
                    <h3>هیچ سفارشی وجود ندارد</h3>
                    <p>شما هنوز سفارشی ثبت نکرده‌اید.</p>
                </div>
            <?php else: ?>
            <div class="pnx-table-wrap">
                    <table class="pnx-table">
                        <thead>
                            <tr><th scope="col">کد سفارش</th><th scope="col">محصول</th><th scope="col">تاریخ ثبت</th><th scope="col">وضعیت</th><th scope="col">مبلغ نهایی</th><th scope="col">جزئیات</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td data-label="کد سفارش" class="pnx-table-id">#<?php echo esc_html($order['id']); ?></td>
                                    <td data-label="محصول" class="pnx-table-product"><?php echo esc_html($order['products']); ?></td>
                                    <td data-label="تاریخ ثبت" class="pnx-table-date"><?php echo esc_html($order['date']); ?></td>
                                    <td data-label="وضعیت"><span class="pnx-status pnx-status-<?php echo $order['status']; ?>"><?php echo $this->status_label($order['status']); ?></span></td>
                                    <td data-label="مبلغ نهایی" class="pnx-table-price"><?php echo number_format($order['total']); ?> <small>تومان</small></td>
                                    <td data-label="جزئیات"><button class="pnx-btn pnx-btn-outline pnx-btn-sm pnx-order-detail" data-order="<?php echo esc_attr($order['id']); ?>">جزئیات</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function downloads_page($user) {
        ?>
        <div class="pnx-card">
            <div class="pnx-card-header">
                <h3 class="pnx-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    دانلودی‌ها
                </h3>
            </div>
            <div class="pnx-empty">
                <div class="pnx-empty-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></div>
                <h3>دانلودی وجود ندارد</h3>
                <p>محصولات دانلودی خریداری شده در این بخش نمایش داده می‌شوند.</p>
            </div>
        </div>
        <?php
    }

    private function support_page($user) {
        $tickets = Panex_Tickets::get_instance();
        $tickets->render($user);
    }

    private static $mobile_menu_cache = null;

    private function mobile_nav($tab = 'dashboard') {
        global $wpdb;
        $all_mobile_icons = array(
            'dashboard' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
            'orders' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
            'downloads' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
            'wallet' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>',
            'club' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
            'support' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
            'profile' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
            'addresses' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
            'reviews' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>',
        );
        $all_labels = array(
            'dashboard' => 'پیشخوان', 'orders' => 'سفارشات', 'downloads' => 'دانلودها',
            'wallet' => 'کیف پول', 'club' => 'کلاب', 'support' => 'پشتیبانی',
            'profile' => 'پروفایل', 'addresses' => 'آدرس‌ها', 'reviews' => 'نظرات',
        );
        if (self::$mobile_menu_cache === null) {
            self::$mobile_menu_cache = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}panex_menu_items WHERE is_active = 1 AND menu_location = 'mobile' ORDER BY menu_order ASC");
        }
        $db_menus = self::$mobile_menu_cache;
        $items = array();
        if (!empty($db_menus)) {
            foreach ($db_menus as $m) {
                $items[] = array(
                    'id' => 'menu_' . $m->id,
                    'label' => $m->menu_title,
                    'icon' => $m->menu_icon ? '<span class="dashicons ' . esc_attr($m->menu_icon) . '" style="font-size:16px;width:16px;height:16px;"></span>' : $all_mobile_icons['support'],
                    'link' => $m->menu_link,
                );
            }
        } else {
            $mobile_defaults = get_option('panex_mobile_default_menus', array('dashboard', 'orders', 'support', 'profile'));
            foreach ($mobile_defaults as $id) {
                if (!isset($all_mobile_icons[$id])) continue;
                $items[] = array(
                    'id' => $id,
                    'label' => $all_labels[$id],
                    'icon' => $all_mobile_icons[$id],
                    'link' => null,
                );
            }
        }
        ?>
        <nav class="pnx-mobile-nav">
            <?php foreach ($items as $item): ?>
                <?php if (!empty($item['link'])): ?>
                    <a href="<?php echo esc_url($item['link']); ?>" class="pnx-mobile-nav-item <?php echo $item['id'] === $tab ? 'active' : ''; ?>">
                        <?php echo $item['icon']; ?>
                        <span><?php echo $item['label']; ?></span>
                    </a>
                <?php else: ?>
                    <button class="pnx-mobile-nav-item <?php echo $item['id'] === $tab ? 'active' : ''; ?>" data-href="<?php echo $item['id']; ?>">
                        <?php echo $item['icon']; ?>
                        <span><?php echo $item['label']; ?></span>
                    </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    private function get_notification_count($user) {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';
        $dismissed = get_user_meta($user->ID, 'panex_dismissed_notifications', true) ?: array();
        $uid = (int) $user->ID;
        $notifications = $wpdb->get_results($wpdb->prepare(
            "SELECT id, user_roles FROM $table WHERE is_active = 1 AND (user_ids = '' OR user_ids = %d OR FIND_IN_SET(%d, user_ids)) ORDER BY created_at DESC",
            $uid, $uid
        ));
        $count = 0;
        foreach ($notifications as $n) {
            if (in_array($n->id, $dismissed)) continue;
            $roles = maybe_unserialize($n->user_roles);
            if (!empty($roles) && !array_intersect($user->roles, $roles)) continue;
            $count++;
        }
        return $count;
    }

    private function notification_list($user) {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_notifications';
        $dismissed = get_user_meta($user->ID, 'panex_dismissed_notifications', true) ?: array();
        $uid = (int) $user->ID;
        $notifications = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE is_active = 1 AND (user_ids = '' OR user_ids = %d OR FIND_IN_SET(%d, user_ids)) ORDER BY created_at DESC LIMIT 10",
            $uid, $uid
        ));

        if (empty($notifications)) {
            echo '<p style="text-align:center;color:var(--pnx-text-muted);font-size:12px;margin:16px 0;">هیچ اعلانی وجود ندارد.</p>';
            return;
        }

        $shown = 0;
        foreach ($notifications as $n) {
            if (in_array($n->id, $dismissed)) continue;
            $roles = maybe_unserialize($n->user_roles);
            if (!empty($roles) && !array_intersect($user->roles, $roles)) continue;
            $shown++;
            echo '<div class="pnx-notification" data-id="' . $n->id . '">';
            echo '<strong class="pnx-notification-title">' . esc_html($n->title) . '</strong>';
            echo '<span class="pnx-notification-text">' . esc_html(wp_trim_words($n->content, 12)) . '</span>';
            echo '<button class="pnx-notif-dismiss">خوانده شد</button>';
            echo '</div>';
        }
        if ($shown === 0) {
            echo '<p style="text-align:center;color:var(--pnx-text-muted);font-size:12px;margin:16px 0;">هیچ اعلانی وجود ندارد.</p>';
        }
    }

    private function get_menus($user) {
        global $wpdb;
        $table = $wpdb->prefix . 'panex_menu_items';
        $db_menus = $wpdb->get_results("SELECT * FROM $table WHERE is_active = 1 AND (menu_location = '' OR menu_location = 'sidebar') ORDER BY menu_order ASC");

        $ticket_badge = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets WHERE user_id = %d AND status != 'closed'",
            $user->ID
        ));

        $order_badge = 0;
        if (Panex::is_woocommerce_active()) {
            $order_badge = (int) wc_get_customer_order_count($user->ID);
            $deposit_ids = wc_get_orders(array(
                'customer' => $user->ID, 'limit' => -1, 'return' => 'ids',
                'meta_query' => array(array('key' => '_panex_wallet_deposit', 'compare' => 'EXISTS')),
            ));
            $order_badge = max(0, $order_badge - count($deposit_ids));
        }

        $default_menus = array(
            'dashboard' => array('title' => 'پیشخوان', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>'),
            'orders' => array('title' => 'سفارشات', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>'),
            'downloads' => array('title' => 'دانلودی‌ها', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>'),
            'wallet' => array('title' => 'کیف پول', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>'),
            'club' => array('title' => 'کلاب', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>'),
            'support' => array('title' => 'پشتیبانی', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'),
            'profile' => array('title' => 'ویرایش پروفایل', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="12" r="4"/></svg>'),
            'addresses' => array('title' => 'آدرس‌ها', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>'),
            'reviews' => array('title' => 'نظرات', 'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>'),
        );

        $saved = get_option('panex_default_menus', null);
        if ($saved === null) {
            $enabled_defaults = array_keys($default_menus);
        } else {
            // Merge saved with all current defaults so new menus (e.g. club) are always available
            $enabled_defaults = array_unique(array_merge($saved, array_keys($default_menus)));
        }
        $role_access = get_option('panex_tab_role_access', array());
        $user_roles = $user->roles;

        $menus = array();
        $first = true;

        foreach ($enabled_defaults as $tab_id) {
            if (!isset($default_menus[$tab_id])) continue;
            if (array_key_exists($tab_id, $role_access) && !empty($role_access[$tab_id])) {
                if (!array_intersect($user_roles, (array) $role_access[$tab_id])) continue;
            }
            $m = $default_menus[$tab_id];
            $badge = '';
            $badge_class = 'pnx-nav-badge';
            if ($tab_id === 'support' && $ticket_badge > 0) {
                $badge = $ticket_badge;
            } elseif ($tab_id === 'orders' && $order_badge > 0) {
                $badge = $order_badge;
                $badge_class = 'pnx-nav-badge pnx-nav-badge-orders';
            }
            $menus[] = array(
                'tab_id' => $tab_id,
                'title' => $m['title'],
                'icon' => $m['icon'],
                'link' => '',
                'target' => '_self',
                'badge' => $badge,
                'badge_class' => $badge_class,
                'is_first' => $first,
            );
            $first = false;
        }

        if (!empty($db_menus)) {
            foreach ($db_menus as $m) {
                $roles = maybe_unserialize($m->user_roles);
                if (!empty($roles) && !array_intersect($user->roles, $roles)) continue;
                $menus[] = array(
                    'tab_id' => 'menu_' . $m->id,
                    'title' => $m->menu_title,
                    'icon' => $m->menu_icon ? '<span class="dashicons ' . esc_attr($m->menu_icon) . '" style="font-size:18px;width:18px;height:18px;"></span>' : '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>',
                    'link' => $m->menu_link,
                    'target' => $m->menu_target,
                    'badge' => '',
                    'is_first' => false,
                );
            }
        }

        $menus[] = array(
            'tab_id' => 'logout',
            'title' => 'خروج',
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
            'link' => wp_logout_url(home_url()),
            'target' => '_self',
            'badge' => '',
            'is_first' => false,
        );

        return $menus;
    }

    private function get_profile($user) {
        static $cache = array();
        $uid = $user->ID;
        if (isset($cache[$uid])) return $cache[$uid];

        $wallet = get_user_meta($uid, 'panex_wallet', true) ?: 0;
        $points = get_user_meta($user->ID, 'panex_loyalty_points', true) ?: 0;
        $order_count = 0;
        $total_spent = 0;
        $review_count = 0;
        $orders = array();

        if (Panex::is_woocommerce_active()) {
            $order_count = wc_get_customer_order_count($user->ID);
            $deposit_ids = wc_get_orders(array(
                'customer' => $user->ID, 'limit' => -1, 'return' => 'ids',
                'meta_query' => array(array('key' => '_panex_wallet_deposit', 'compare' => 'EXISTS')),
            ));
            $order_count = max(0, $order_count - count($deposit_ids));
            $customer_orders = wc_get_orders(array(
                'customer' => $user->ID, 'limit' => 10, 'orderby' => 'date', 'order' => 'DESC',
                'meta_query' => array(array('key' => '_panex_wallet_deposit', 'compare' => 'NOT EXISTS')),
            ));
            foreach ($customer_orders as $o) {
                $product_names = array();
                foreach ($o->get_items() as $item) {
                    $product_names[] = $item->get_name();
                }
                $orders[] = array(
                    'id' => $o->get_order_number(),
                    'date' => Panex::format_date_persian($o->get_date_created()->getTimestamp(), false),
                    'status' => $o->get_status(),
                    'total' => $o->get_total(),
                    'products' => implode('، ', $product_names),
                );
                if ($o->get_status() === 'completed') {
                    $total_spent += $o->get_total();
                }
            }
        }

        $review_count = 0;
        if (Panex::is_woocommerce_active()) {
            global $wpdb;
            $review_count = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->comments} WHERE user_id = %d AND comment_type = 'review' AND comment_approved = 1",
                $user->ID
            ));
        }

        $transactions = get_user_meta($user->ID, 'panex_transactions', true) ?: array();

        global $wpdb;
        $ticket_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}panex_tickets WHERE user_id = %d AND status != 'closed'",
            $user->ID
        ));

        $club_coins = (int) get_user_meta($uid, 'panex_coins', true);
        $club_transactions = get_user_meta($uid, 'panex_point_transactions', true) ?: array();

        $result = array(
            'wallet' => $wallet,
            'points' => $points,
            'club_coins' => $club_coins,
            'club_lifetime' => $club_coins,
            'club_transactions' => $club_transactions,
            'order_count' => $order_count,
            'total_spent' => $total_spent,
            'ticket_count' => $ticket_count,
            'review_count' => $review_count,
            'coupon_code' => get_user_meta($uid, 'panex_coupon_code', true) ?: '',
            'orders' => $orders,
            'transactions' => $transactions,
        );
        $cache[$uid] = $result;
        return $result;
    }

    private function status_label($status) {
        $labels = array(
            'completed' => 'تکمیل شده',
            'processing' => 'در حال انجام',
            'pending' => 'در انتظار پرداخت',
            'cancelled' => 'لغو شده',
            'on-hold' => 'معلق',
        );
        return isset($labels[$status]) ? $labels[$status] : $status;
    }

    private function reviews_page($user) {
        $coin_name = Panex::get_option('club_coin_name', 'سکه');
        $club_enabled = Panex::get_option('club_enable', '0') === '1';
        ?>
        <div class="pnx-reviews-page">
            <!-- My Reviews -->
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;margin-bottom:20px;">
                <div class="pnx-card-header">
                    <h3 class="pnx-card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>
                        نظرات من
                    </h3>
                </div>
                <?php
                $user_reviews = get_comments(array(
                    'user_id' => $user->ID,
                    'post_type' => array('product', 'post'),
                    'status' => 'approve',
                    'orderby' => 'comment_date',
                    'order' => 'DESC',
                ));

                if (empty($user_reviews)):
                ?>
                    <p style="text-align:center;padding:20px;color:var(--pnx-text-muted);font-size:13px;">شما هنوز نظری ثبت نکرده‌اید.</p>
                <?php else: ?>
                    <div style="display:grid;gap:16px;">
                    <?php foreach ($user_reviews as $review):
                        $is_product = $review->comment_type === 'review';
                        $post_title = get_the_title($review->comment_post_ID);
                        $rating = $is_product ? get_comment_meta($review->comment_ID, 'rating', true) : 0;
                        $replies = get_comment_meta($review->comment_ID, 'panex_admin_replies', true) ?: array();
                        $thumbnail = '';
                        if ($is_product) {
                            $product = wc_get_product($review->comment_post_ID);
                            if ($product) {
                                $thumbnail = $product->get_image('thumbnail');
                                $post_title = $product->get_name();
                            }
                        } else {
                            $thumb_id = get_post_thumbnail_id($review->comment_post_ID);
                            if ($thumb_id) $thumbnail = wp_get_attachment_image($thumb_id, 'thumbnail');
                        }
                    ?>
                        <div class="pnx-review-card">
                            <div class="pnx-review-header">
                                <div class="pnx-review-thumb">
                                    <?php echo $thumbnail; ?>
                                </div>
                                <div class="pnx-review-body">
                                    <div class="pnx-review-title">
                                        <span class="pnx-review-badge <?php echo $is_product ? 'pnx-review-badge-product' : 'pnx-review-badge-post'; ?>"><?php echo $is_product ? 'محصول' : 'مقاله'; ?></span>
                                        <?php echo esc_html($post_title); ?>
                                    </div>
                                    <?php if ($is_product): ?>
                                    <div class="pnx-review-stars">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <span class="pnx-review-star <?php echo $s <= $rating ? 'filled' : ''; ?>">★</span>
                                        <?php endfor; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="pnx-review-date"><?php echo Panex::format_date_persian($review->comment_date); ?></div>
                                    <div class="pnx-review-content"><?php echo esc_html($review->comment_content); ?></div>
                                </div>
                            </div>

                            <?php if (!empty($replies)): foreach (array_reverse($replies) as $reply): ?>
                                <div class="pnx-review-reply">
                                    <div class="pnx-review-reply-label">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        پاسخ ادمین
                                    </div>
                                    <div class="pnx-review-reply-date"><?php echo Panex::format_date_persian($reply['date']); ?></div>
                                    <div class="pnx-review-reply-text"><?php echo esc_html($reply['content']); ?></div>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Submit Review for Purchased Products -->
            <?php
            $reviewed_ids = array();
            foreach ($user_reviews as $r) {
                $reviewed_ids[$r->comment_post_ID] = true;
            }

            $orders = wc_get_orders(array(
                'customer_id' => $user->ID,
                'status' => array('completed', 'processing'),
                'limit' => 20,
                'orderby' => 'date',
                'order' => 'DESC',
            ));
            $reviewable = array();
            foreach ($orders as $order) {
                foreach ($order->get_items() as $item) {
                    $pid = $item->get_product_id();
                    if (!isset($reviewed_ids[$pid])) {
                        $product = wc_get_product($pid);
                        if ($product) $reviewable[$pid] = $product;
                    }
                }
            }

            if (!empty($reviewable)):
            ?>
            <div class="pnx-card pnx-card-noshadow" style="padding:24px;">
                <h3 style="margin:0 0 16px;font-size:15px;font-weight:700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-left:6px;"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>
                    ثبت نظر برای محصولات خریداری‌شده
                    <?php if ($club_enabled): ?>
                        <span style="font-size:12px;font-weight:400;color:var(--pnx-text-muted,#9ca3af);">(دریافت <?php echo esc_html($coin_name); ?>)</span>
                    <?php endif; ?>
                </h3>
                <div style="display:grid;gap:16px;">
                    <?php foreach ($reviewable as $pid => $product): ?>
                        <div class="pnx-review-item" data-product="<?php echo $pid; ?>" style="background:var(--pnx-border-light,#F1F5F9);border-radius:12px;padding:16px;border:1px solid var(--pnx-border,#E5E5E5);display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
                            <div style="width:60px;height:60px;border-radius:8px;overflow:hidden;flex-shrink:0;background:var(--pnx-border,#E5E5E5);">
                                <?php echo $product->get_image('thumbnail', array('style' => 'width:100%;height:100%;object-fit:cover;')); ?>
                            </div>
                            <div style="flex:1;min-width:160px;">
                                <div style="font-size:13px;font-weight:700;margin-bottom:6px;color:var(--pnx-text);"><?php echo esc_html($product->get_name()); ?></div>
                                <div class="pnx-star-rating" style="display:flex;gap:4px;margin-bottom:8px;font-size:22px;cursor:pointer;direction:ltr;">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span data-value="<?php echo $s; ?>" style="color:var(--pnx-text-muted,#E5E5E5);transition:color 0.15s;">★</span>
                                    <?php endfor; ?>
                                </div>
                                <textarea class="pnx-review-text" rows="3" style="width:100%;border:1px solid var(--pnx-border,#E5E5E5);border-radius:8px;padding:10px;font-size:12px;font-family:inherit;resize:vertical;box-sizing:border-box;background:var(--pnx-card-bg);color:var(--pnx-text);" placeholder="نظر خود را بنویسید..."></textarea>
                                <button class="pnx-btn pnx-btn-primary pnx-review-submit" style="margin-top:8px;padding:8px 24px;font-size:12px;">ثبت نظر<?php echo $club_enabled ? ' و دریافت ' . esc_html($coin_name) : ''; ?></button>
                                <div class="pnx-review-msg" style="margin-top:6px;font-size:11px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function addresses_page($user) {
        $addresses = get_user_meta($user->ID, 'panex_addresses', true) ?: array();
        if (!is_array($addresses)) $addresses = array();
        ?>
        <script>window.panex_addresses_data = <?php echo json_encode($addresses, JSON_UNESCAPED_UNICODE); ?>;</script>
        <div class="pnx-card">
            <div class="pnx-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="pnx-card-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    آدرس‌های صورت‌حساب
                </h3>
                <button type="button" class="pnx-btn pnx-btn-primary pnx-btn-sm pnx-add-address-btn">+ افزودن آدرس</button>
            </div>
            <p style="font-size:12px;color:var(--pnx-text-light);margin:0 0 16px;">آدرس‌های خود را ثبت کنید. هنگام تسویه حساب می‌توانید یکی را انتخاب کنید.</p>

            <div id="pnx-addresses-list">
                <?php if (empty($addresses)): ?>
                    <p style="text-align:center;padding:24px;color:var(--pnx-text-light);">هیچ آدرسی ثبت نشده است.</p>
                <?php else: ?>
                    <?php foreach ($addresses as $i => $addr): ?>
                        <div class="pnx-address-card" data-index="<?php echo $i; ?>">
                            <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:8px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <strong style="font-size:14px;"><?php echo esc_html($addr['label'] ?: 'آدرس ' . ($i + 1)); ?></strong>
                                    <?php if (!empty($addr['is_default'])): ?>
                                        <span class="pnx-address-default">پیشفرض</span>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex;gap:6px;">
                                    <button type="button" class="pnx-btn pnx-btn-sm pnx-edit-address">ویرایش</button>
                                    <button type="button" class="pnx-btn pnx-btn-sm pnx-delete-address">حذف</button>
                                </div>
                            </div>
                            <div class="pnx-address-details">
                                <div><?php echo esc_html(($addr['first_name'] ?? '') . ' ' . ($addr['last_name'] ?? '')); ?></div>
                                <div><?php echo esc_html(($addr['state'] ?? '') . ' - ' . ($addr['city'] ?? '')); ?></div>
                                <div><?php echo esc_html($addr['address_1'] ?? ''); ?></div>
                                <?php if (!empty($addr['postcode'])): ?><div>کد پستی: <?php echo esc_html($addr['postcode']); ?></div><?php endif; ?>
                                <?php if (!empty($addr['phone'])): ?><div>تلفن: <?php echo esc_html($addr['phone']); ?></div><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Address form modal/inline -->
        <div id="pnx-address-form-wrap" style="display:none;margin-top:16px;">
            <div class="pnx-card">
                <div class="pnx-card-header">
                    <h3 class="pnx-card-title" id="pnx-address-form-title">افزودن آدرس جدید</h3>
                </div>
                <form id="pnx-address-form" class="pnx-address-form">
                    <div class="pnx-form-group" style="grid-column:1/-1;">
                        <label for="addr_label">عنوان آدرس</label>
                        <select id="addr_label" name="addr_label" class="pnx-select">
                            <option value="خانه">خانه</option>
                            <option value="محل کار">محل کار</option>
                            <option value="سایر">سایر</option>
                        </select>
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_first_name">نام</label>
                        <input type="text" id="addr_first_name" name="addr_first_name" class="pnx-input">
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_last_name">نام خانوادگی</label>
                        <input type="text" id="addr_last_name" name="addr_last_name" class="pnx-input">
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_state">استان</label>
                        <input type="text" id="addr_state" name="addr_state" class="pnx-input">
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_city">شهر</label>
                        <input type="text" id="addr_city" name="addr_city" class="pnx-input">
                    </div>
                    <div class="pnx-form-group" style="grid-column:1/-1;">
                        <label for="addr_address_1">آدرس</label>
                        <textarea id="addr_address_1" name="addr_address_1" class="pnx-input" rows="2"></textarea>
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_postcode">کد پستی</label>
                        <input type="text" id="addr_postcode" name="addr_postcode" class="pnx-input pnx-input-ltr">
                    </div>
                    <div class="pnx-form-group">
                        <label for="addr_phone">تلفن</label>
                        <input type="tel" id="addr_phone" name="addr_phone" class="pnx-input pnx-input-ltr">
                    </div>
                    <div class="pnx-form-group" style="grid-column:1/-1;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="addr_is_default" value="1">
                            <span style="font-size:13px;">آدرس پیشفرض</span>
                        </label>
                    </div>
                    <input type="hidden" name="addr_index" value="">
                    <input type="hidden" name="action" value="panex_save_address">
                    <?php wp_nonce_field('panex_nonce', 'nonce'); ?>
                    <div style="grid-column:1/-1;display:flex;gap:8px;padding-top:8px;">
                        <button type="submit" class="pnx-btn pnx-btn-primary">ذخیره آدرس</button>
                        <button type="button" class="pnx-btn pnx-btn-cancel" style="background:#f1f5f9;color:#6b7280;border:1px solid #E5E5E5;">انصراف</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }

    public function ajax_save_address() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'Not logged in'));
        $user_id = get_current_user_id();

        $addresses = get_user_meta($user_id, 'panex_addresses', true) ?: array();
        if (!is_array($addresses)) $addresses = array();

        $address = array(
            'label' => sanitize_text_field($_POST['addr_label'] ?? ''),
            'first_name' => sanitize_text_field($_POST['addr_first_name'] ?? ''),
            'last_name' => sanitize_text_field($_POST['addr_last_name'] ?? ''),
            'state' => sanitize_text_field($_POST['addr_state'] ?? ''),
            'city' => sanitize_text_field($_POST['addr_city'] ?? ''),
            'address_1' => sanitize_textarea_field($_POST['addr_address_1'] ?? ''),
            'postcode' => sanitize_text_field($_POST['addr_postcode'] ?? ''),
            'phone' => sanitize_text_field($_POST['addr_phone'] ?? ''),
            'is_default' => !empty($_POST['addr_is_default']),
        );

        $index = isset($_POST['addr_index']) && $_POST['addr_index'] !== '' ? intval($_POST['addr_index']) : null;

        if ($address['is_default']) {
            foreach ($addresses as $i => $a) {
                $addresses[$i]['is_default'] = false;
            }
        }

        if ($index !== null && isset($addresses[$index])) {
            $addresses[$index] = $address;
        } else {
            $addresses[] = $address;
            if (count($addresses) === 1) {
                $addresses[0]['is_default'] = true;
            }
        }

        update_user_meta($user_id, 'panex_addresses', $addresses);
        wp_send_json_success(array('message' => 'آدرس ذخیره شد.'));
    }

    public function ajax_delete_address() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'Not logged in'));
        $user_id = get_current_user_id();

        $addresses = get_user_meta($user_id, 'panex_addresses', true) ?: array();
        if (!is_array($addresses)) $addresses = array();

        $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
        if ($index >= 0 && isset($addresses[$index])) {
            array_splice($addresses, $index, 1);
            update_user_meta($user_id, 'panex_addresses', $addresses);
            wp_send_json_success(array('message' => 'آدرس حذف شد.'));
        }
        wp_send_json_error(array('message' => 'آدرس یافت نشد.'));
    }

    public function ajax_order_details() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) wp_send_json_error(array('message' => 'Not logged in'));
        $order_id = intval($_POST['order_id']);
        $order = wc_get_order($order_id);
        if (!$order || $order->get_customer_id() !== get_current_user_id()) {
            wp_send_json_error(array('message' => 'سفارش یافت نشد.'));
        }

        $items_html = '';
        foreach ($order->get_items() as $item) {
            $qty = $item->get_quantity();
            $subtotal = $item->get_subtotal();
            $items_html .= '<div class="pnx-om-item">';
            $items_html .= '<span>' . esc_html($item->get_name()) . ' <strong style="color:var(--pnx-text-muted,#9ca3af);">×' . $qty . '</strong></span>';
            $items_html .= '<span class="pnx-om-price">' . number_format($subtotal) . ' تومان</span>';
            $items_html .= '</div>';
        }

        $shipping_total = $order->get_shipping_total();
        $discount_total = $order->get_discount_total();
        $payment_method = $order->get_payment_method_title();
        $billing = $order->get_address('billing');

        $billing_html = '';
        if (!empty($billing['first_name']) || !empty($billing['last_name'])) {
            $billing_html .= '<div class="pnx-om-name">' . esc_html(($billing['first_name'] ?? '') . ' ' . ($billing['last_name'] ?? '')) . '</div>';
        }
        if (!empty($billing['state'])) {
            $billing_html .= '<div class="pnx-om-muted">' . esc_html($billing['state']) . (!empty($billing['city']) ? ' - ' . esc_html($billing['city']) : '') . '</div>';
        }
        if (!empty($billing['address_1'])) {
            $billing_html .= '<div class="pnx-om-muted">' . esc_html($billing['address_1']) . '</div>';
        }
        if (!empty($billing['postcode'])) {
            $billing_html .= '<div class="pnx-om-muted">کد پستی: ' . esc_html($billing['postcode']) . '</div>';
        }

        $note = $order->get_customer_note();

        $html = '<div style="padding:4px 0;">';

        $html .= '<div class="pnx-om-grid">';
        $html .= '<div><div class="pnx-om-label">کد سفارش</div><div class="pnx-om-value-mono">#' . esc_html($order->get_order_number()) . '</div></div>';
        $html .= '<div><div class="pnx-om-label">تاریخ ثبت</div><div class="pnx-om-value">' . Panex::format_date_persian($order->get_date_created()->getTimestamp()) . '</div></div>';
        $html .= '<div><div class="pnx-om-label">وضعیت</div><div><span class="pnx-status pnx-status-' . esc_attr($order->get_status()) . '">' . $this->status_label($order->get_status()) . '</span></div></div>';
        $html .= '<div><div class="pnx-om-label">روش پرداخت</div><div class="pnx-om-value">' . esc_html($payment_method ?: '—') . '</div></div>';
        $html .= '</div>';

        $html .= '<div class="pnx-om-section-title">محصولات</div>';
        $html .= $items_html;

        if ($shipping_total > 0) {
            $html .= '<div class="pnx-om-row"><span>هزینه ارسال</span><span>' . number_format($shipping_total) . ' تومان</span></div>';
        }
        if ($discount_total > 0) {
            $html .= '<div class="pnx-om-row pnx-om-discount"><span>تخفیف</span><span>−' . number_format($discount_total) . ' تومان</span></div>';
        }
        $html .= '<div class="pnx-om-total"><span>مبلغ کل</span><span>' . number_format($order->get_total()) . ' تومان</span></div>';

        if (!empty($billing_html)) {
            $html .= '<div class="pnx-om-section-title">آدرس صورت‌حساب</div>';
            $html .= '<div class="pnx-om-address">' . $billing_html . '</div>';
        }

        if (!empty($note)) {
            $html .= '<div class="pnx-om-section-title">یادداشت مشتری</div>';
            $html .= '<div class="pnx-om-note">' . esc_html($note) . '</div>';
        }

        $html .= '</div>';

        wp_send_json_success(array('html' => $html));
    }

    public function dismiss_notification() {
        check_ajax_referer('panex_nonce', 'nonce');
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Not logged in'));
        }
        $id = intval($_POST['notification_id']);
        $user_id = get_current_user_id();
        $dismissed = get_user_meta($user_id, 'panex_dismissed_notifications', true) ?: array();
        $dismissed[] = $id;
        update_user_meta($user_id, 'panex_dismissed_notifications', array_unique($dismissed));
        wp_send_json_success();
    }
}

Panex_Dashboard::get_instance();
