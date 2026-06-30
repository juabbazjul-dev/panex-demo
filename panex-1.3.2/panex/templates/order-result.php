<?php defined('ABSPATH') || exit;
$o = isset($o) ? $o : array();
$status = $o['status'];
$stage = $o['stage'];
$stages_data = $o['stages_data'];
?>
<div class="pnx-result-card">
    <!-- Status Bar -->
    <div class="pnx-result-bar">
        <div>
            <div class="pnx-result-bar-start">
                <span class="pnx-result-badge pnx-result-badge-<?php echo esc_attr($status); ?>"><?php echo esc_html($o['status_name']); ?></span>
                <span style="color:var(--pnx-text-tertiary);font-size:13px;">شماره سفارش:</span>
                <strong class="pnx-result-number">#<?php echo esc_html($o['number']); ?></strong>
            </div>
            <div class="pnx-result-date">تاریخ ثبت: <?php echo esc_html($o['date']); ?></div>
        </div>
        <div class="pnx-result-actions">
            <button type="button" class="pnx-result-action-btn pnx-action-print">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                <span>پرینت فاکتور</span>
            </button>
            <button type="button" class="pnx-result-action-btn pnx-result-action-btn-primary pnx-action-support" data-order="<?php echo esc_attr($o['id']); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>پشتیبانی سفارش</span>
            </button>
        </div>
    </div>

    <!-- Stepper -->
    <?php echo Panex_Order_Tracking::render_stages_progress($stage, $stages_data); ?>

    <!-- Details grid -->
    <div class="pnx-result-details">
        <!-- Left: Products + Pricing -->
        <div>
            <h3 class="pnx-products-title">اقلام و محصولات سفارش</h3>
            <div class="pnx-products-list">
                <?php foreach ($o['items'] as $item): ?>
                <div class="pnx-product">
                    <img src="<?php echo esc_url($item['thumb']); ?>" alt="" class="pnx-product-img" loading="lazy">
                    <div class="pnx-product-info">
                        <div class="pnx-product-name"><?php echo esc_html($item['name']); ?></div>
                        <div class="pnx-product-qty"><?php echo $item['qty']; ?> عدد</div>
                        <div class="pnx-product-price">قیمت واحد: <?php echo $item['total']; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="pnx-pricing">
                <div class="pnx-pricing-row">
                    <span>جمع قیمت اقلام</span>
                    <span class="pnx-pricing-value"><?php echo $o['subtotal']; ?></span>
                </div>
                <div class="pnx-pricing-row">
                    <span>هزینه حمل و نقل</span>
                    <span class="pnx-pricing-value" style="color:var(--pnx-success);font-weight:600;">
                        <?php echo $o['shipping_total'] && $o['shipping_total'] !== wc_price(0) ? $o['shipping_total'] : 'رایگان'; ?>
                    </span>
                </div>
                <?php if (!empty($o['coupons'])): ?>
                <div class="pnx-pricing-row" style="color:var(--pnx-error);font-weight:600;">
                    <span>تخفیف (<?php echo esc_html(implode(', ', $o['coupons'])); ?>)</span>
                    <span class="pnx-pricing-value">-<?php echo $o['subtotal']; // subtract placeholder ?></span>
                </div>
                <?php endif; ?>
                <div class="pnx-pricing-row total">
                    <span>قابل پرداخت</span>
                    <span class="pnx-pricing-value"><?php echo $o['total']; ?></span>
                </div>
            </div>
        </div>

        <!-- Right: Customer Info + Cancel/Rating -->
        <div style="display:flex;flex-direction:column;gap:16px;">
            <div class="pnx-customer-card">
                <h3 class="pnx-customer-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    مشخصات تحویل‌گیرنده
                </h3>
                <div class="pnx-customer-row">
                    <span class="pnx-customer-label">نام مشتری:</span>
                    <span class="pnx-customer-value"><?php echo esc_html($o['customer_name']); ?></span>
                </div>
                <?php if (!empty($o['billing']['phone'])): ?>
                <div class="pnx-customer-row">
                    <span class="pnx-customer-label">شماره تماس:</span>
                    <span class="pnx-customer-value" dir="ltr"><?php echo esc_html($o['billing']['phone']); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($o['billing']['email'])): ?>
                <div class="pnx-customer-row">
                    <span class="pnx-customer-label">ایمیل مکاتبه:</span>
                    <span class="pnx-customer-value" dir="ltr"><?php echo esc_html($o['billing']['email']); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($o['shipping']['address']) || !empty($o['billing']['address'])): ?>
                <div class="pnx-customer-address">
                    <span style="font-weight:600;color:var(--pnx-text-tertiary);font-size:10px;display:block;margin-bottom:4px;">آدرس ارسال:</span>
                    <?php echo esc_html(!empty($o['shipping']['address']) ? $o['shipping']['address'] . ' - ' . $o['shipping']['city'] : $o['billing']['address'] . ' - ' . $o['billing']['city']); ?>
                </div>
                <?php endif; ?>
                <div class="pnx-customer-row">
                    <span class="pnx-customer-label">شیوه پرداخت:</span>
                    <span class="pnx-customer-value"><?php echo esc_html($o['payment_method']); ?></span>
                </div>
            </div>

            <!-- Cancel (if processing/completed) -->
            <?php if (in_array($status, array('processing', 'on-hold', 'pending'))): ?>
            <div class="pnx-cancel-box">
                <div class="pnx-cancel-header">
                    <div class="pnx-cancel-header-text">
                        <h4>انصراف از خرید یا لغو سفارش؟</h4>
                        <p>تا قبل از بسته‌بندی یا تحویل پست امکان لغو وجود دارد.</p>
                    </div>
                    <button type="button" class="pnx-cancel-btn pnx-action-cancel" data-order="<?php echo esc_attr($o['id']); ?>">لغو سفارش</button>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rating (if delivered/completed) -->
            <?php if ($status === 'completed'): ?>
            <div class="pnx-rating-box">
                <h4 class="pnx-rating-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    ثبت بازخورد و امتیاز مرسوله
                </h4>
                <p class="pnx-rating-desc">با ثبت تجربه خرید خود به بهبود کیفیت خدمات و جلب اعتماد سایر همراهان ما یاری رسانید.</p>
                <div class="pnx-rating-stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <svg class="pnx-star" data-rating="<?php echo $i; ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <?php endfor; ?>
                </div>
                <textarea class="pnx-rating-textarea" rows="2" placeholder="دیدگاه، پیشنهاد یا انتقاد خود را بنویسید..."></textarea>
                <button type="button" class="pnx-rating-submit" disabled>ارسال دیدگاه</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
