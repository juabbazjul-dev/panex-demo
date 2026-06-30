<?php defined('ABSPATH') || exit;
$site_url = home_url();
$site_name = get_bloginfo('name');
$font_path = PANEX_ASSETS . 'fonts/Vazirmatn%5Bwght%5D.ttf';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        @font-face { font-family:'Vazirmatn'; src:url('<?php echo $font_path; ?>') format('truetype-variations'); font-weight:100 900; font-style:normal; font-display:swap; }
        html,body { margin:0; padding:0; min-height:100vh; background:#F1F5F9; font-family:'Vazirmatn',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif; -webkit-font-smoothing:antialiased; overflow-x:hidden; }
        * { box-sizing:border-box; }
    </style>
</head>
<body>
<div class="pnx-track-page">

    <!-- ═══ Header ═══ -->
    <header class="pnx-track-header">
        <div class="pnx-track-header-start">
            <div class="pnx-track-header-logo">
                <?php
                $logo_id = get_option('panex_tracking_logo_image');
                $logo_url = $logo_id ? wp_get_attachment_image_url((int) $logo_id, 'full') : PANEX_URL . 'assets/images/Logo/Panex_Logo.webp';
                if ($logo_url): ?>
                    <img src="<?php echo esc_url($logo_url); ?>" alt="لوگو" style="height:40px;width:auto;object-fit:contain;" />
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div>
                <div class="pnx-track-header-title"><?php echo esc_html(get_option('panex_tracking_logo_text', 'سامانه پیگیری هوشمند')); ?></div>
                <div class="pnx-track-header-sub"><?php echo esc_html(get_option('panex_tracking_header_subtitle', 'ORDER REPORT DESK v2.5')); ?></div>
            </div>
        </div>
        <div class="pnx-track-header-date">
            <span class="pnx-track-header-date-label">تاریخ امروز:</span>
            <span><?php echo Panex::format_date_persian(current_time('mysql'), false); ?></span>
        </div>
    </header>

    <!-- ═══ Main Layout ═══ -->
    <div class="pnx-track-layout">

        <!-- ═══ Sidebar ═══ -->
        <aside class="pnx-track-sidebar">

            <!-- Search card -->
            <div class="pnx-track-card pnx-search-card">
                <h2 class="pnx-search-title">پیگیری سفارش</h2>
                <p class="pnx-search-desc">وضعیت سفارش خود را با شماره سفارش یا شماره موبایل پیگیری کنید</p>

                <div class="pnx-search-form">
                    <!-- Tabs -->
                    <div class="pnx-track-tabs">
                        <button type="button" class="pnx-track-tab active" data-method="order_id">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                            شماره سفارش
                        </button>
                        <button type="button" class="pnx-track-tab" data-method="phone">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            شماره موبایل
                        </button>
                    </div>

                    <!-- Order ID panel -->
                    <div class="pnx-track-panel" id="pnx-track-order_id">
                        <div class="pnx-track-field">
                            <label class="pnx-track-field-label" for="pnx-track-order-input">شماره سفارش</label>
                            <div class="pnx-track-input-wrap">
                                <input type="text" id="pnx-track-order-input" class="pnx-track-input" placeholder="مثلاً: ۲۹" dir="ltr" autocomplete="off">
                                <svg class="pnx-track-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Phone panel -->
                    <div class="pnx-track-panel" id="pnx-track-phone" style="display:none;">
                        <div class="pnx-track-field">
                            <label class="pnx-track-field-label" for="pnx-track-phone-input">شماره موبایل</label>
                            <div class="pnx-track-phone-group">
                                <span class="pnx-track-phone-prefix">+98</span>
                                <input type="tel" id="pnx-track-phone-input" class="pnx-track-input" placeholder="09121234567" dir="ltr" autocomplete="off">
                            </div>
                        </div>
                        <div class="pnx-track-field" style="margin-top:12px;">
                            <label class="pnx-track-field-label" for="pnx-track-phone-email">ایمیل (اختیاری)</label>
                            <input type="email" id="pnx-track-phone-email" class="pnx-track-input" placeholder="name@example.com" dir="ltr" autocomplete="off">
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="button" class="pnx-track-btn" id="pnx-track-submit">
                        <span>پیگیری سفارش</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                </div>

                <div class="pnx-track-message"></div>
            </div>

            <!-- Support card -->
            <div class="pnx-support-card">
                <h3 class="pnx-support-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    پشتیبانی سفارشات
                </h3>
                <p class="pnx-support-text">در صورت نیاز به بررسی دستی فاکتورها، تعویض آدرس یا لغو سفارشات، همکاران کارشناس ما در هر ساعت آماده پاسخگویی به شما هستند.</p>
                <div class="pnx-support-phone">
                    <span>تلفن تماس:</span>
                    <strong>۰۲۱-۹۱۰۰XXXX</strong>
                </div>
            </div>

        </aside>

        <!-- ═══ Content Area ═══ -->
        <main class="pnx-track-content">

            <!-- Result area (populated by JS) -->
            <div id="pnx-track-result-area">
                <div class="pnx-track-empty">
                    <div class="pnx-track-empty-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </div>
                    <h3>آماده رهگیری سفارش شماست</h3>
                    <p>یک شماره سفارش یا شماره موبایل معتبر در بخش سمت راست وارد کنید تا جزئیات پستی و مالی فاکتور نمایان گردد.</p>
                </div>
            </div>

            <!-- FAQ -->
            <div class="pnx-track-card pnx-faq-card">
                <div class="pnx-faq-header">
                    <div class="pnx-faq-header-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </div>
                    <div>
                        <h3>پاسخ به سوالات رایج مشتریان</h3>
                        <p>چه اطلاعاتی برای رهگیری دقیق بسته‌ها نیاز است؟</p>
                    </div>
                </div>
                <div class="pnx-faq-list">
                    <div class="pnx-faq-item">
                        <button type="button" class="pnx-faq-question">
                            <span>کد رهگیری پستی را از کجا تفتیش کنم؟</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="pnx-faq-answer" style="display:none;">پس از تبدیل وضعیت سفارش به "تحویل پست شد"، یک کد رهگیری ۲۴ رقمی برای شما بر روی همین صفحه نمایش داده شده و همزمان از طریق پیامک ارسال می‌گردد. شما می‌توانید با استفاده از این کد در سامانه رسمی اداره پست (post.ir) وضعیت دقیق مرسوله خود را پیگیری کنید.</div>
                    </div>
                    <div class="pnx-faq-item">
                        <button type="button" class="pnx-faq-question">
                            <span>پردازش سفارشات چقدر زمان می‌برد؟</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="pnx-faq-answer" style="display:none;">سفارشاتِ ثبت‌شده عموماً طی ۲۴ ساعت کاری پردازش، بسته‌بندی و تحویل شرکت فرستنده (پست پیشتاز یا پیک ویژه سازمان) خواهند شد.</div>
                    </div>
                    <div class="pnx-faq-item">
                        <button type="button" class="pnx-faq-question">
                            <span>آیا امکان تغییر آدرس بعد از ثبت وجود دارد؟</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="pnx-faq-answer" style="display:none;">بله، تا زمانی که سفارش شما در وضعیت "دریافت شد" یا "بسته‌بندی" قرار دارد، می‌توانید از طریق دکمه "پشتیبانی سفارش" در همین صفحه درخواست تغییر آدرس خود را ثبت نمایید تا بلافاصله اعمال شود.</div>
                    </div>
                    <div class="pnx-faq-item">
                        <button type="button" class="pnx-faq-question">
                            <span>در صورت عدم حضور هنگام تحویل چه رخ می‌دهد؟</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="pnx-faq-answer" style="display:none;">مامورین پست تا دو مرتبه دیگر جهت توزیع مرسوله به آدرس شما مراجعه خواهند کرد. در غیر این‌صورت بسته به باجه معطله اداره پست منطقه منتقل می‌گردد.</div>
                    </div>
                </div>
            </div>

            <!-- Guarantee badges -->
            <div class="pnx-guarantees">
                <div class="pnx-guarantee">
                    <div class="pnx-guarantee-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#4F46E5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <div>
                        <h4>ارسال روزانه کشوری</h4>
                        <p>تحویل مکانیزه به پست پیشتاز و پردازش در سریع‌ترین زمان.</p>
                    </div>
                </div>
                <div class="pnx-guarantee">
                    <div class="pnx-guarantee-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                    </div>
                    <div>
                        <h4>ضمانت بازگشت وجه</h4>
                        <p>امکان لغو آنی و بازگشت کامل اعتبار در صورت بروز هرگونه مشکل.</p>
                    </div>
                </div>
                <div class="pnx-guarantee">
                    <div class="pnx-guarantee-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <div>
                        <h4>پشتیبانی سریع</h4>
                        <p>پاسخگویی سریع برای حل مشکلات سفارش و مرسوله شما.</p>
                    </div>
                </div>
            </div>

        </main>
    </div>

</div>
<?php wp_footer(); ?>
</body>
</html>
