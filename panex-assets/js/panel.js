jQuery(function($) {
  // ========== Toast Notification System ==========
  function panexToast(message, type) {
    type = type || 'success';
    var colors = {
      success: { bg: '#ecfdf5', text: '#065f46', border: '#a7f3d0', icon: '✓' },
      error: { bg: '#fef2f2', text: '#991b1b', border: '#fecaca', icon: '✕' },
      info: { bg: '#eff6ff', text: '#075985', border: '#bfdbfe', icon: 'ℹ' }
    };
    var c = colors[type] || colors.info;
    var $toast = $(
      '<div style="position:fixed;bottom:24px;right:24px;z-index:999999;background:' + c.bg +
      ';color:' + c.text + ';border:1px solid ' + c.border +
      ';border-radius:12px;padding:14px 20px;font-size:13px;font-weight:600;' +
      'font-family:Vazirmatn,sans-serif;box-shadow:0 8px 32px rgba(0,0,0,0.12);' +
      'display:flex;align-items:center;gap:10px;animation:pnxToastIn 0.3s ease;' +
      'max-width:360px;direction:rtl;">' +
      '<span style="width:22px;height:22px;border-radius:50%;display:flex;align-items:center;' +
      'justify-content:center;font-size:12px;font-weight:700;background:' + c.text + ';color:' + c.bg + ';">' + c.icon + '</span>' +
      '<span style="flex:1;">' + message + '</span></div>'
    ).appendTo('body');
    $toast.css({ transform: 'translateY(20px)', opacity: 0 });
    setTimeout(function() { $toast.css({ transform: 'translateY(0)', opacity: 1 }); }, 10);
    setTimeout(function() {
      $toast.css({ transform: 'translateY(20px)', opacity: 0 });
      setTimeout(function() { $toast.remove(); }, 300);
    }, 3500);
  }

  // Inject toast animation keyframes once
  if (!$('#pnx-toast-style').length) {
    $('<style id="pnx-toast-style">@keyframes pnxToastIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}</style>').appendTo('head');
  }

  // ========== Layout ==========
  // Move mobile nav to body to avoid transform conflicts
  $(document).ready(function() {
    var $nav = $('nav.pnx-mobile-nav');
    if ($nav.length) { $nav.appendTo('body'); }
  });

  // Mobile hamburger toggle
  $('.pnx-hamburger').on('click', function() {
    $('.pnx-mobile-overlay').fadeIn(200);
  });
  $('.pnx-mobile-close, .pnx-mobile-backdrop').on('click', function() {
    $('.pnx-mobile-overlay').fadeOut(200);
  });

  // Mobile nav item click
  $(document).on('click', '.pnx-mobile-nav-item', function() {
    $('.pnx-mobile-nav-item').removeClass('active');
    $(this).addClass('active');
  });

  // Close mobile sidebar when nav item clicked
  $(document).on('click', '.pnx-nav-item', function() {
    if ($(window).width() <= 1024) { $('.pnx-mobile-overlay').fadeOut(200); }
  });

  // ========== Notifications ==========
  $('.pnx-notif-btn').on('click', function(e) {
    e.stopPropagation();
    $('.pnx-notif-dropdown').toggle();
  });
  $(document).on('click', function() { $('.pnx-notif-dropdown').hide(); });

  $('.pnx-notif-dismiss').on('click', function() {
    var notif = $(this).closest('.pnx-notification');
    var id = notif.data('id');
    if (id) {
      $.ajax({
        url: panex_ajax.ajax_url,
        type: 'POST',
        data: { action: 'panex_dismiss_notification', notification_id: id, nonce: panex_ajax.nonce },
        success: function() {
          notif.fadeOut(300, function() {
            $(this).remove();
            var badge = $('.pnx-notif-count');
            var num = parseInt(badge.text());
            if (num > 1) {
              badge.text(num - 1);
            } else {
              badge.remove();
            }
          });
        }
      });
    } else { notif.fadeOut(300); }
  });

  // ========== Accordion ==========
  $(document).on('click', '.pnx-accordion-header', function() {
    var body = $(this).next('.pnx-accordion-body');
    var icon = $(this).find('.pnx-chevron');
    body.slideToggle(200);
    icon.toggleClass('open');
  });

  // ========== Avatar Upload ==========
  $('#pnx-avatar-input').on('change', function() {
    var file = this.files[0];
    if (!file) return;
    var formData = new FormData();
    formData.append('action', 'panex_upload_avatar');
    formData.append('nonce', panex_ajax.nonce);
    formData.append('avatar', file);
    var btn = $(this).siblings('.pnx-avatar-upload-btn');
    btn.prop('disabled', true);
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function(response) {
        if (response.success) {
          $('.pnx-avatar-main, .pnx-avatar-sm').attr('src', response.data.avatar_url);
          panexToast(response.data.message);
        } else { panexToast(response.data.message, 'error'); }
        btn.prop('disabled', false);
      },
      error: function() { panexToast('خطا در آپلود', 'error'); btn.prop('disabled', false); }
    });
  });

  // ========== Profile Form ==========
  $(document).on('submit', '#pnx-profile-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var btn = form.find('.pnx-btn-submit');
    var origText = btn.text();
    btn.prop('disabled', true).text('در حال ذخیره...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false,
      success: function(response) {
        if (response.success) { panexToast(response.data.message); }
        else { panexToast(response.data.message, 'error'); }
        btn.prop('disabled', false).text(origText);
      },
      error: function() { panexToast('خطا در ارتباط با سرور', 'error'); btn.prop('disabled', false).text(origText); }
    });
  });

  // ========== Wallet ==========
  $(document).on('click', '.pnx-amount-btn', function() {
    $('.pnx-amount-btn').removeClass('active');
    $(this).addClass('active');
    $('#pnx-deposit-amount').val($(this).data('amount'));
  });

  $(document).on('click', '#pnx-deposit-btn', function() {
    var btn = $(this);
    var amount = $('#pnx-deposit-amount').val();
    if (!amount || parseInt(amount) < 1000) { panexToast('مبلغ وارد شده معتبر نیست.', 'error'); return; }
    btn.prop('disabled', true).html('در حال اتصال به درگاه...');
    var gateway = $('#pnx-deposit-gateway').val();
    var action = gateway ? 'panex_wallet_deposit_ir' : 'panex_wallet_deposit';
    var data = { action: action, amount: amount, nonce: panex_ajax.nonce };
    if (gateway) data.gateway = gateway;
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: data,
      success: function(response) {
        if (response.success) {
          if (response.data.redirect) { window.location.href = response.data.redirect; }
          else { panexToast(response.data.message); window.location.href = response.data.pay_url; }
        } else {
          panexToast(response.data.message, 'error');
          btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> پرداخت و افزایش اعتبار');
        }
      },
      error: function() {
        panexToast('خطا در ارتباط با سرور', 'error');
        btn.prop('disabled', false).html('<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> پرداخت و افزایش اعتبار');
      }
    });
  });

  // ========== Avatar Preset ==========
  $(document).on('click', '.pnx-avatar-preset', function() {
    var preset = $(this).data('preset');
    var src = $(this).find('img').attr('src');
    if (!src) return;
    $('.pnx-avatar-preset').removeClass('active');
    $(this).addClass('active');
    $('.pnx-avatar-main, .pnx-avatar-sm').attr('src', src);
    $('#panex-avatar-preset-input').val(preset);
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_select_avatar_preset', preset: preset, nonce: panex_ajax.nonce }
    });
  });

  // ========== Password Toggle ==========
  $(document).on('click', '.pnx-toggle-pass', function(e) {
    e.preventDefault();
    var input = $(this).siblings('input');
    var type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
  });

  // ========== Star Rating ==========
  $(document).on('mouseenter', '.pnx-star-rating span', function() {
    var val = parseInt($(this).data('value'));
    $(this).parent().find('span').each(function() {
      $(this).css('color', parseInt($(this).data('value')) <= val ? '#f59e0b' : '#cbd5e1');
    });
  }).on('mouseleave', '.pnx-star-rating', function() {
    var active = $(this).data('active') || 0;
    $(this).find('span').each(function() {
      $(this).css('color', parseInt($(this).data('value')) <= active ? '#f59e0b' : '#cbd5e1');
    });
  }).on('click', '.pnx-star-rating span', function() {
    var val = parseInt($(this).data('value'));
    $(this).parent().data('active', val);
    $(this).parent().find('span').each(function() {
      $(this).css('color', parseInt($(this).data('value')) <= val ? '#f59e0b' : '#cbd5e1');
    });
  });

  // ========== Review Submit ==========
  $(document).on('click', '.pnx-review-submit', function() {
    var $item = $(this).closest('.pnx-review-item');
    var productId = $item.data('product');
    var rating = $item.find('.pnx-star-rating').data('active') || 0;
    var content = $item.find('.pnx-review-text').val().trim();
    var $msg = $item.find('.pnx-review-msg');

    if (!rating) { $msg.html('<span style="color:#dc2626;">لطفا امتیاز را انتخاب کنید.</span>'); return; }
    if (!content) { $msg.html('<span style="color:#dc2626;">لطفا نظر خود را بنویسید.</span>'); return; }

    var $btn = $(this);
    var originalText = $btn.text();
    $btn.prop('disabled', true).text('در حال ثبت...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_submit_review', product_id: productId, rating: rating, content: content, nonce: panex_ajax.nonce },
      success: function(res) {
        if (res.success) {
          $btn.text('✓ ثبت شد');
          $msg.html('<span style="color:#059669;">' + res.data.message + '</span>');
          panexToast('نظر شما با موفقیت ثبت شد');
          setTimeout(function() {
            var curTab = new URLSearchParams(window.location.search).get('tab') || 'dashboard';
            if (curTab === 'reviews') { $item.fadeOut(300); }
            else if (typeof loadTab === 'function') { loadTab('club'); }
          }, 1200);
        } else {
          $msg.html('<span style="color:#dc2626;">' + (res.data.message || 'خطا') + '</span>');
          $btn.prop('disabled', false).text(originalText);
        }
      },
      error: function() {
        $msg.html('<span style="color:#dc2626;">خطا در ارتباط با سرور</span>');
        $btn.prop('disabled', false).text(originalText);
      }
    });
  });

  // ========== Address Management ==========
  $(document).on('click', '.pnx-add-address-btn', function() {
    $('#pnx-address-form')[0].reset();
    $('#pnx-address-form input[name="addr_index"]').val('');
    $('#pnx-address-form-title').text('افزودن آدرس جدید');
    $('#pnx-address-form-wrap').slideDown(200);
  });

  $(document).on('click', '.pnx-btn-cancel', function() { $('#pnx-address-form-wrap').slideUp(200); });

  $(document).on('click', '.pnx-edit-address', function() {
    var card = $(this).closest('.pnx-address-card');
    var idx = card.data('index');
    var addr = window.panex_addresses_data && window.panex_addresses_data[idx];
    if (!addr) return;
    $('#pnx-address-form input[name="addr_index"]').val(idx);
    $('#pnx-address-form select[name="addr_label"]').val(addr.label || '');
    $('#pnx-address-form input[name="addr_first_name"]').val(addr.first_name || '');
    $('#pnx-address-form input[name="addr_last_name"]').val(addr.last_name || '');
    $('#pnx-address-form input[name="addr_state"]').val(addr.state || '');
    $('#pnx-address-form input[name="addr_city"]').val(addr.city || '');
    $('#pnx-address-form textarea[name="addr_address_1"]').val(addr.address_1 || '');
    $('#pnx-address-form input[name="addr_postcode"]').val(addr.postcode || '');
    $('#pnx-address-form input[name="addr_phone"]').val(addr.phone || '');
    $('#pnx-address-form input[name="addr_is_default"]').prop('checked', !!addr.is_default);
    $('#pnx-address-form-title').text('ویرایش آدرس');
    $('#pnx-address-form-wrap').slideDown(200);
  });

  $(document).on('click', '.pnx-delete-address', function() {
    if (!confirm('آدرس حذف شود؟')) return;
    var card = $(this).closest('.pnx-address-card');
    var idx = card.data('index');
    var btn = $(this);
    btn.prop('disabled', true);
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_delete_address', index: idx, nonce: panex_ajax.nonce },
      success: function(res) {
        if (res.success) {
          if (typeof loadTab === 'function') loadTab('addresses');
          panexToast('آدرس حذف شد');
        } else { panexToast(res.data.message, 'error'); btn.prop('disabled', false); }
      },
      error: function() { panexToast('خطا در ارتباط با سرور', 'error'); btn.prop('disabled', false); }
    });
  });

  $(document).on('submit', '#pnx-address-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var btn = form.find('button[type="submit"]');
    var origText = btn.text();
    btn.prop('disabled', true).text('در حال ذخیره...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false,
      success: function(res) {
        if (res.success) {
          panexToast(res.data.message);
          if (typeof loadTab === 'function') loadTab('addresses');
        } else { panexToast(res.data.message, 'error'); btn.prop('disabled', false).text(origText); }
      },
      error: function() { panexToast('خطا در ارتباط با سرور', 'error'); btn.prop('disabled', false).text(origText); }
    });
  });
});
