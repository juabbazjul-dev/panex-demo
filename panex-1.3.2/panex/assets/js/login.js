jQuery(function($) {
  // Tab switching with smooth height transition
  $('.pnx-auth-tab').on('click', function() {
    var tab = $(this).data('tab');
    $('.pnx-auth-tab').removeClass('active');
    $(this).addClass('active');
    $('.pnx-auth-panel').removeClass('active');
    $('#pnx-tab-' + tab).addClass('active');
  });

  // Password toggle with icon swap
  $(document).on('click', '.pnx-pass-toggle', function(e) {
    e.preventDefault();
    var input = $(this).siblings('input');
    var isPass = input.attr('type') === 'password';
    input.attr('type', isPass ? 'text' : 'password');
    $(this).find('svg').html(
      isPass
        ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>'
        : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>'
    );
  });

  // Login form
  $(document).on('submit', '#pnx-tab-login .pnx-auth-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var data = form.serialize();
    var btn = form.find('button[type="submit"]');
    var msg = form.closest('.pnx-auth-container').find('.pnx-auth-message');

    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> لطفا صبر کنید...');

    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: data,
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          if (response.data.redirect) {
            setTimeout(function() { window.location.href = response.data.redirect; }, 1000);
          }
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('ورود');
          if (response.data.new_captcha) {
            var box = $('#pnx-tab-login').find('.pnx-captcha');
            box.find('.pnx-captcha-expr').text(response.data.new_captcha.expr);
            box.find('input[name="panex_captcha"]').val('');
            box.find('input[name="panex_captcha_token"]').val(response.data.new_captcha.token);
          }
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('ورود');
      }
    });
  });

  // Register form
  $(document).on('submit', '#pnx-tab-register .pnx-auth-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var data = form.serialize();
    var btn = form.find('button[type="submit"]');
    var msg = form.closest('.pnx-auth-container').find('.pnx-auth-message');
    var pass = form.find('input[name="password"]').val();
    var confirm = form.find('input[name="password_confirm"]').val();

    if (pass !== confirm) {
      msg.html('<div class="pnx-alert pnx-alert-error">رمز عبور و تکرار آن مطابقت ندارند</div>');
      return;
    }

    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> لطفا صبر کنید...');

    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: data,
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          if (response.data.redirect) {
            setTimeout(function() { window.location.href = response.data.redirect; }, 1500);
          }
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('ثبت نام');
          if (response.data.new_captcha) {
            var box = $('#pnx-tab-register').find('.pnx-captcha');
            box.find('.pnx-captcha-expr').text(response.data.new_captcha.expr);
            box.find('input[name="panex_captcha"]').val('');
            box.find('input[name="panex_captcha_token"]').val(response.data.new_captcha.token);
          }
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('ثبت نام');
      }
    });
  });

  // OTP send
  $('#pnx-otp-send').on('click', function() {
    var phone = $('input[name="phone"]', '#pnx-tab-otp').val();
    var btn = $(this);
    var msg = btn.closest('.pnx-auth-container').find('.pnx-auth-message');
    if (!phone || phone.length < 6) {
      msg.html('<div class="pnx-alert pnx-alert-error">شماره موبایل را وارد کنید</div>');
      return;
    }
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال ارسال...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_send_otp', phone: phone, panex_nonce: panex_ajax.nonce },
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          $('.pnx-otp-section').slideDown(300);
          btn.prop('disabled', true);
          startOtpTimer(btn);
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('ارسال کد تایید');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('ارسال کد تایید');
      }
    });
  });

  function startOtpTimer(btn) {
    var time = 120;
    btn.text('ارسال مجدد (' + time + ')');
    var interval = setInterval(function() {
      time--;
      btn.text('ارسال مجدد (' + time + ')');
      if (time <= 0) {
        clearInterval(interval);
        btn.text('ارسال کد تایید').prop('disabled', false);
      }
    }, 1000);
  }

  // OTP digit input
  $(document).on('input', '.pnx-otp-d', function() {
    var val = $(this).val().replace(/[^0-9]/g, '');
    $(this).val(val);
    if (val.length >= 1) {
      $(this).next('.pnx-otp-d').focus();
    } else {
      // If deleted, stay
    }
    var code = '';
    $('.pnx-otp-d').each(function() { code += $(this).val(); });
    if (code.length === 4) {
      $('#pnx-otp-verify').click();
    }
  });

  $(document).on('keydown', '.pnx-otp-d', function(e) {
    if (e.key === 'Backspace' && $(this).val().length === 0) {
      $(this).prev('.pnx-otp-d').focus();
    }
  });

  // OTP verify
  $('#pnx-otp-verify').on('click', function() {
    var phone = $('input[name="phone"]', '#pnx-tab-otp').val();
    var code = '';
    $('.pnx-otp-d').each(function() { code += $(this).val(); });
    var btn = $(this);
    var msg = btn.closest('.pnx-auth-container').find('.pnx-auth-message');
    if (code.length !== 4) {
      msg.html('<div class="pnx-alert pnx-alert-error">کد تایید را وارد کنید</div>');
      return;
    }
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال بررسی...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_verify_otp', phone: phone, otp: code, panex_nonce: panex_ajax.nonce },
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          if (response.data.redirect) setTimeout(function() { window.location.href = response.data.redirect; }, 1000);
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('تایید و ورود');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('تایید و ورود');
      }
    });
  });

  // Forgot password tab switching (email / phone)
  $(document).on('click', '.pnx-forgot-tab', function() {
    var method = $(this).data('method');
    $('.pnx-forgot-tab').removeClass('active');
    $(this).addClass('active');
    $('.pnx-forgot-panel').hide();
    $('#pnx-forgot-' + method).show();
    // Reset
    $('#pnx-forgot-phone-step1, #pnx-forgot-phone-step2, #pnx-forgot-phone-step3').hide();
    $('#pnx-forgot-phone-step1').show();
    $('#pnx-forgot-send-otp').prop('disabled', false).text('ارسال کد تایید');
    // Clear message
    $('.pnx-auth-message', '#pnx-forgot-modal').empty();
  });

  // Email reset
  $(document).on('submit', '#pnx-forgot-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var data = form.serialize();
    var btn = form.find('button[type="submit"]');
    var msg = form.closest('.pnx-modal-content').find('.pnx-auth-message');
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال ارسال...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: data,
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          setTimeout(function() { $('#pnx-forgot-modal').fadeOut(300); }, 2000);
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('ارسال لینک بازیابی');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('ارسال لینک بازیابی');
      }
    });
  });

  // Phone reset: send OTP
  $(document).on('click', '#pnx-forgot-send-otp', function() {
    var phone = $('#pnx-forgot-phone-input').val();
    var btn = $(this);
    var msg = btn.closest('.pnx-modal-content').find('.pnx-auth-message');
    if (!phone || phone.length < 6) {
      msg.html('<div class="pnx-alert pnx-alert-error">شماره موبایل را وارد کنید</div>');
      return;
    }
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال ارسال...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_send_reset_otp', phone: phone, panex_nonce: panex_ajax.nonce },
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          $('#pnx-forgot-phone-step1').hide();
          $('#pnx-forgot-phone-step2').show();
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('ارسال کد تایید');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('ارسال کد تایید');
      }
    });
  });

  // Phone reset: OTP digit input in forgot modal
  $(document).on('input', '#pnx-forgot-otp-digits .pnx-otp-d', function() {
    var val = $(this).val().replace(/[^0-9]/g, '');
    $(this).val(val);
    if (val.length >= 1) {
      $(this).next('.pnx-otp-d').focus();
    }
    var code = '';
    $('#pnx-forgot-otp-digits .pnx-otp-d').each(function() { code += $(this).val(); });
    if (code.length === 4) {
      $('#pnx-forgot-verify-otp').click();
    }
  });

  $(document).on('keydown', '#pnx-forgot-otp-digits .pnx-otp-d', function(e) {
    if (e.key === 'Backspace' && $(this).val().length === 0) {
      $(this).prev('.pnx-otp-d').focus();
    }
  });

  // Phone reset: verify OTP
  $(document).on('click', '#pnx-forgot-verify-otp', function() {
    var phone = $('#pnx-forgot-phone-input').val();
    var code = '';
    $('#pnx-forgot-otp-digits .pnx-otp-d').each(function() { code += $(this).val(); });
    var btn = $(this);
    var msg = btn.closest('.pnx-modal-content').find('.pnx-auth-message');
    if (code.length !== 4) {
      msg.html('<div class="pnx-alert pnx-alert-error">کد تایید را وارد کنید</div>');
      return;
    }
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال بررسی...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_verify_reset_otp', phone: phone, otp: code, panex_nonce: panex_ajax.nonce },
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          $('#pnx-forgot-phone-step2').hide();
          $('#pnx-forgot-phone-step3').show();
          // Store reset_token for next step
          $('#pnx-forgot-change-pass').data('reset-token', response.data.data.reset_token);
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('تایید کد');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('تایید کد');
      }
    });
  });

  // Phone reset: change password
  $(document).on('click', '#pnx-forgot-change-pass', function() {
    var phone = $('#pnx-forgot-phone-input').val();
    var newPass = $('#pnx-forgot-new-pass').val();
    var token = $(this).data('reset-token');
    var btn = $(this);
    var msg = btn.closest('.pnx-modal-content').find('.pnx-auth-message');
    if (!newPass || newPass.length < 6) {
      msg.html('<div class="pnx-alert pnx-alert-error">رمز عبور باید حداقل ۶ کاراکتر باشد</div>');
      return;
    }
    btn.prop('disabled', true).html('<span class="pnx-spinner"></span> در حال تغییر...');
    $.ajax({
      url: panex_ajax.ajax_url,
      type: 'POST',
      data: { action: 'panex_change_password_with_otp', phone: phone, new_password: newPass, reset_token: token, panex_nonce: panex_ajax.nonce },
      success: function(response) {
        if (response.success) {
          msg.html('<div class="pnx-alert pnx-alert-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' + response.data.message + '</div>');
          if (response.data.redirect) {
            setTimeout(function() { window.location.href = response.data.redirect; }, 1500);
          }
        } else {
          msg.html('<div class="pnx-alert pnx-alert-error"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' + response.data.message + '</div>');
          btn.prop('disabled', false).text('تغییر رمز عبور');
        }
      },
      error: function() {
        msg.html('<div class="pnx-alert pnx-alert-error">خطا در ارتباط با سرور</div>');
        btn.prop('disabled', false).text('تغییر رمز عبور');
      }
    });
  });

  // Spinner CSS injection
  if (!$('#pnx-spinner-style').length) {
    $('<style id="pnx-spinner-style">' +
      '.pnx-spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: pnxSpin 0.6s linear infinite; }' +
      '.pnx-auth-dark .pnx-btn-outline .pnx-spinner { border-color: rgba(255,255,255,0.15); border-top-color: #fff; }' +
      '.pnx-btn-outline .pnx-spinner { border-color: rgba(0,0,0,0.1); border-top-color: #4F46E5; }' +
      '@keyframes pnxSpin { to { transform: rotate(360deg); } }' +
      '</style>').appendTo('head');
  }

  // Close modal on Escape
  $(document).on('keydown', function(e) {
    if (e.key === 'Escape') {
      $('.pnx-modal').fadeOut(200);
    }
  });
});
