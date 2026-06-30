<?php defined('ABSPATH') || exit;
$font_path = PANEX_ASSETS . 'fonts/Vazirmatn%5Bwght%5D.ttf';
$css_path = PANEX_PATH . 'assets/css/order-tracking.css';
?>
<style>
<?php if (!wp_style_is('panex-fonts', 'enqueued') && !wp_style_is('panex-fonts', 'done')): ?>
@font-face { font-family:'Vazirmatn'; src:url('<?php echo $font_path; ?>') format('truetype-variations'); font-weight:100 900; font-style:normal; font-display:swap; }
<?php endif; ?>
<?php if (!wp_style_is('panex-order-tracking', 'enqueued') && !wp_style_is('panex-order-tracking', 'done') && file_exists($css_path)): ?>
<?php echo file_get_contents($css_path); ?>
<?php endif; ?>
</style>
<div class="pnx-track-page pnx-track-page--embed">
<div class="pnx-track-layout" style="max-width:100%;padding:0;">

    <!-- Search card -->
    <div class="pnx-track-sidebar" style="width:100%;max-width:400px;margin:0 auto;">
        <div class="pnx-track-card pnx-search-card">
            <h2 class="pnx-search-title">پیگیری سفارش</h2>
            <p class="pnx-search-desc">وضعیت سفارش خود را با شماره سفارش یا شماره موبایل پیگیری کنید</p>

            <div class="pnx-search-form">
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

                <div class="pnx-track-panel" id="pnx-track-order_id">
                    <div class="pnx-track-field">
                        <label class="pnx-track-field-label" for="pnx-track-order-input">شماره سفارش</label>
                        <div class="pnx-track-input-wrap">
                            <input type="text" id="pnx-track-order-input" class="pnx-track-input" placeholder="مثلاً: ۲۹" dir="ltr" autocomplete="off">
                            <svg class="pnx-track-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                        </div>
                    </div>
                </div>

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

                <button type="button" class="pnx-track-btn" id="pnx-track-submit">
                    <span>پیگیری سفارش</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
            </div>

            <div class="pnx-track-message"></div>
        </div>

        <div id="pnx-track-result-area" style="margin-top:16px;">
            <div class="pnx-track-empty">
                <div class="pnx-track-empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
                <h3>آماده رهگیری سفارش شماست</h3>
                <p>یک شماره سفارش یا شماره موبایل معتبر وارد کنید تا جزئیات پستی و مالی فاکتور نمایان گردد.</p>
            </div>
        </div>
    </div>

</div>
</div>
