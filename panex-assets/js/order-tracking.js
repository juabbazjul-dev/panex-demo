jQuery(function($) {
  'use strict';

  // ═══ Tabs ═══
  $(document).on('click', '.pnx-track-tab', function() {
    var $tab = $(this);
    var method = $tab.data('method');
    $('.pnx-track-tab').removeClass('active');
    $tab.addClass('active');
    $('.pnx-track-panel').hide();
    $('#pnx-track-' + method).fadeIn(200);
    $('.pnx-track-message, #pnx-track-result-area .pnx-result-card').remove();
    var $msg = $('.pnx-track-message');
    $msg.empty().hide();
  });

  // ═══ Search submit ═══
  $(document).on('click', '#pnx-track-submit', function() {
    var btn = $(this);
    var $msg = $('.pnx-track-message');
    var $resultArea = $('#pnx-track-result-area');
    var method = $('.pnx-track-tab.active').data('method');
    var data = { action: 'panex_track_order', track_method: method };

    if (method === 'order_id') {
      data.order_id = $('#pnx-track-order-input').val();
      if (!data.order_id) { showError($msg, 'لطفاً شماره سفارش خود را وارد کنید.'); return; }
    } else {
      data.phone = $('#pnx-track-phone-input').val();
      data.email = $('#pnx-track-phone-email').val();
      if (!data.phone) { showError($msg, 'لطفاً شماره موبایل خود را وارد کنید.'); return; }
    }

    btn.prop('disabled', true).html('<div class="pnx-spinner"></div><span>درحال پیگیری...</span>');
    $msg.empty().hide();

    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: data,
      success: function(r) {
        btn.prop('disabled', false).html('<span>پیگیری سفارش</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>');
        if (r.success) {
          $resultArea.html(r.data.html);
          if (r.data.count > 1) { /* multi-result list already in HTML */ }
        } else {
          showError($msg, r.data.message);
        }
      },
      error: function() {
        btn.prop('disabled', false).html('<span>پیگیری سفارش</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>');
        showError($msg, 'خطا در ارتباط با سرور');
      }
    });
  });

  $(document).on('keydown', '.pnx-track-input', function(e) {
    if (e.key === 'Enter') $('#pnx-track-submit').click();
  });

  // ═══ FAQ Accordion ═══
  $(document).on('click', '.pnx-faq-question', function() {
    var $btn = $(this);
    var $answer = $btn.next('.pnx-faq-answer');
    var isOpen = $answer.is(':visible');
    $('.pnx-faq-answer').slideUp(200);
    $('.pnx-faq-question').removeClass('open');
    if (!isOpen) {
      $btn.addClass('open');
      $answer.slideDown(200);
    }
  });

  // ═══ Print ═══
  $(document).on('click', '.pnx-action-print', function() {
    var $card = $(this).closest('.pnx-result-card');
    var w = window.open('', '_blank');
    if (!w) return;
    var styles = document.querySelectorAll('style, link[rel=stylesheet]');
    var css = '';
    styles.forEach(function(s) { css += s.outerHTML || s.textContent; });
    w.document.write('<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>فاکتور سفارش</title>' + css + '</head><body style="padding:40px;background:#fff;font-family:Vazirmatn,sans-serif;">' + $card.prop('outerHTML') + '<script>window.onload=function(){window.print();window.close()}<\/script></body></html>');
    w.document.close();
  });

  // ═══ Support Modal ═══
  $(document).on('click', '.pnx-action-support', function() {
    var orderId = $(this).data('order');
    showSupportModal(orderId);
  });

  function showSupportModal(orderId) {
    var overlay = $('<div class="pnx-modal-overlay"><div class="pnx-modal"><div class="pnx-modal-header"><div><h3>ارتباط با کارشناس پشتیبان</h3><p>سفارش #' + orderId + '</p></div><button type="button" class="pnx-modal-close">&times;</button></div><div class="pnx-modal-body"><div class="pnx-modal-field"><label>موضوع مشکل:</label><select><option>تغییر آدرس یا تلفن تحویل</option><option>تاخیر در ارسال پستی</option><option>تغییر در محصولات سفارش</option><option>مشکل در درگاه یا کسر هزینه</option><option>سایر موارد</option></select></div><div class="pnx-modal-field"><label>توضیحات تکمیلی شما:</label><textarea rows="4" placeholder="لطفاً جزییات درخواست خود را یادداشت نمایید..."></textarea></div><button type="button" class="pnx-track-btn pnx-modal-submit">ثبت و ارسال پیام به پشتیبانی</button></div></div></div>');
    $('body').append(overlay);

    overlay.on('click', function(e) {
      if ($(e.target).closest('.pnx-modal').length === 0) overlay.remove();
    });
    overlay.find('.pnx-modal-close').on('click', function() { overlay.remove(); });

    overlay.find('.pnx-modal-submit').on('click', function() {
      var $body = overlay.find('.pnx-modal-body');
      $body.html('<div class="pnx-modal-success"><div class="pnx-modal-success-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></div><h4>پیام شما با موفقیت دریافت شد!</h4><p>شماره تیکت پشتیبانی شما ثبت شد. کارشناسان ما تا حداکثر یک ساعت کاری آینده با شما تماس خواهند گرفت.</p></div>');
      setTimeout(function() { overlay.remove(); }, 3000);
    });
  }

  // ═══ Cancel order ═══
  $(document).on('click', '.pnx-action-cancel', function() {
    var $box = $(this).closest('.pnx-cancel-box');
    var orderId = $(this).data('order');
    $box.find('.pnx-cancel-header').hide();
    $box.append('<div class="pnx-cancel-confirm"><p><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>آیا واقعاً قصد لغو این سفارش را دارید؟</p><p style="font-weight:400;color:var(--pnx-text-secondary);font-size:11px;margin-bottom:8px;">مبلغ پرداخت‌شده پس از بررسی کارشناسان پشتیبان طی ۲۴ الی ۴۸ ساعت آینده به حساب مبدا عودت خواهد خورد.</p><div class="pnx-cancel-confirm-actions"><button type="button" class="pnx-cancel-btn-secondary">انصراف</button><button type="button" class="pnx-cancel-btn-danger" data-order="' + orderId + '">بله، لغو کن</button></div></div>');
  });

  // Cancel secondary (back)
  $(document).on('click', '.pnx-cancel-btn-secondary', function() {
    var $box = $(this).closest('.pnx-cancel-box');
    $box.find('.pnx-cancel-confirm').remove();
    $box.find('.pnx-cancel-header').show();
  });

  // Cancel confirm (real)
  $(document).on('click', '.pnx-cancel-btn-danger', function() {
    var orderId = $(this).data('order');
    var $box = $(this).closest('.pnx-cancel-box');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_track_cancel_order', order_id: orderId, _wpnonce: panex_ajax.nonce },
      success: function(r) {
        if (r.success) {
          $box.html('<div style="padding:8px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;color:#059669;font-weight:600;font-size:12px;text-align:center;">سفارش با موفقیت لغو شد.</div>');
          setTimeout(function() { $('#pnx-track-submit').click(); }, 2000);
        } else {
          $box.html('<div style="padding:8px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#dc2626;font-weight:600;font-size:12px;text-align:center;">' + (r.data && r.data.message ? r.data.message : 'خطا در لغو سفارش') + '</div>');
        }
      },
      error: function() {
        $box.html('<div style="padding:8px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#dc2626;font-weight:600;font-size:12px;text-align:center;">خطا در ارتباط با سرور</div>');
      }
    });
  });

  // ═══ Rating ═══
  $(document).on('click', '.pnx-star', function() {
    var rating = $(this).data('rating');
    var $stars = $(this).closest('.pnx-rating-stars').find('.pnx-star');
    $stars.removeClass('active');
    $stars.each(function() {
      if ($(this).data('rating') <= rating) $(this).addClass('active');
    });
    var $submit = $(this).closest('.pnx-rating-box').find('.pnx-rating-submit');
    $submit.prop('disabled', false).addClass('active').text('ارسال دیدگاه');
    $submit.data('rating', rating);
  });

  $(document).on('click', '.pnx-rating-submit.active', function() {
    var $box = $(this).closest('.pnx-rating-box');
    var rating = $(this).data('rating') || 0;
    var comment = $box.find('.pnx-rating-textarea').val();
    var orderId = $box.closest('.pnx-result-card').find('.pnx-action-support').data('order') || 0;
    if (rating < 1) return;

    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_track_rate_order', order_id: orderId, rating: rating, comment: comment, _wpnonce: panex_ajax.nonce },
      success: function(r) {
        $box.html('<div class="pnx-rating-success">بازخورد ارزشمند شما ثبت شد. سپاسگزاریم!</div>');
      },
      error: function() {
        $box.find('.pnx-rating-submit').text('خطا، دوباره تلاش کنید');
      }
    });
  });

  // ═══ Copy tracking code ═══
  $(document).on('click', '.pnx-postal-copy', function() {
    var $btn = $(this);
    var code = $btn.closest('.pnx-postal-bar').find('.pnx-postal-code').text();
    if (navigator.clipboard) {
      navigator.clipboard.writeText(code).then(function() {
        $btn.addClass('done').html('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>کپی شد!');
        setTimeout(function() { $btn.removeClass('done').html('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>کپی کد رهگیری'); }, 2000);
      });
    }
  });

  // ═══ Helpers ═══
  function showError($container, text) {
    $container.html('<div class="pnx-track-error"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><div><div class="pnx-track-error-title">یافت نشد!</div><div class="pnx-track-error-desc">' + text + '</div></div></div>').show();
  }
});
