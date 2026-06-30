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
            'display:flex;align-items:center;gap:10px;animation:panexToastIn 0.3s ease;' +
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
    if (!$('#panex-toast-style').length) {
        $('<style id="panex-toast-style">@keyframes panexToastIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}@keyframes spinner{to{transform:rotate(360deg)}}</style>').appendTo('head');
    }

    // ========== Skeleton Loading ==========
    function panexSkeleton() {
        return '<div class="panex-skeleton-card">' +
            '<div class="panex-skeleton-title"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '</div><div class="panex-skeleton-card">' +
            '<div class="panex-skeleton-title"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '<div class="panex-skeleton-line"></div>' +
            '</div>';
    }

    // ========== Smooth Tab Switching ==========
    $(document).on('click', '.panex-admin-nav-item', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('.panex-admin-nav-item').removeClass('active');
        $(this).addClass('active');
        var $content = $('#panex-tab-content');
        $content.addClass('panex-tab-loading');
        setTimeout(function() {
            $content.html(panexSkeleton());
        }, 80);
        $.post(ajaxurl, {
            action: 'panex_load_tab',
            tab: tab,
            _wpnonce: panex_load_tab_nonce
        }, function(r) {
            if (r.success) {
                $content.removeClass('panex-tab-loading').html(r.data.html).addClass('panex-tab-loaded');
            } else {
                $content.removeClass('panex-tab-loading').html('<div class="notice notice-error"><p>خطا در بارگذاری تب.</p></div>');
            }
        });
        if (window.history.replaceState) {
            window.history.replaceState({}, '', '?page=panex&tab=' + tab);
        }
    });

    // ========== Coupon Fields Toggle ==========
    function toggleByClass(selector, show) {
        $(selector).each(function() {
            $(this).closest('tr').toggle(show);
        });
    }

    function toggleCouponFields() {
        var $type = $('select[name="panex_coupon_type"]');
        var $eligibility = $('select[name="panex_coupon_eligibility_mode"]');

        if ($type.length) {
            toggleByClass('.coupon-type-general', $type.val() === 'general');
            toggleByClass('.coupon-type-individual', $type.val() === 'individual');
        }
        if ($eligibility.length) {
            toggleByClass('.eligibility-mode-role', $eligibility.val() === 'role');
            toggleByClass('.eligibility-mode-individual', $eligibility.val() === 'individual');
        }
    }

    $(document).on('change', 'select[name="panex_coupon_type"], select[name="panex_coupon_eligibility_mode"]', toggleCouponFields);
    toggleCouponFields();

    // ========== User Search ==========
    function getExcludeIds(wrap) {
        var ids = [];
        wrap.find('.panex-user-tag').each(function() { ids.push($(this).data('id')); });
        return ids.join(',');
    }

    function getValue(wrap) {
        var ids = [];
        wrap.find('.panex-user-tag').each(function() { ids.push($(this).data('id')); });
        return ids.join(',');
    }

    function updateValue(wrap) {
        wrap.find('.panex-user-value').val(getValue(wrap));
    }

    // Debounce helper
    var panexSearchTimers = {};
    $(document).on('input', '.panex-user-search', function() {
        var input = $(this);
        var wrap = input.closest('.panex-user-select-wrap');
        var results = wrap.find('.panex-user-results');
        var q = input.val().trim();
        var key = wrap.get(0) ? $(wrap).index() : 0;

        if (panexSearchTimers[key]) clearTimeout(panexSearchTimers[key]);

        if (q.length < 2) {
            results.hide();
            return;
        }

        panexSearchTimers[key] = setTimeout(function() {
            $.getJSON(panexAdmin.ajaxUrl, {
                action: 'panex_search_users',
                nonce: panexAdmin.searchNonce,
                q: q,
                exclude: getExcludeIds(wrap)
            }, function(data) {
                results.empty().show();
                if (data.length === 0) {
                    results.html('<div style="padding:12px;color:var(--panex-text-muted,#94a3b8);font-size:13px;">نتیجه‌ای یافت نشد</div>');
                    return;
                }
                $.each(data, function(i, user) {
                    var item = $('<div class="panex-user-result-item"></div>');
                    item.text(user.text).data('id', user.id);
                    item.on('click', function() {
                        var tag = $('<span class="panex-user-tag"></span>');
                        tag.data('id', user.id).text(user.text);
                        var remove = $('<a href="#" class="panex-user-remove">&times;</a>');
                        remove.on('click', function(e) {
                            e.preventDefault();
                            tag.remove();
                            updateValue(wrap);
                        });
                        tag.append(remove);
                        wrap.find('.panex-user-tags').append(tag);
                        input.val('');
                        results.hide();
                        updateValue(wrap);
                    });
                    results.append(item);
                });
            });
        }, 200);
    });

    $(document).on('click', '.panex-user-remove', function(e) {
        e.preventDefault();
        var tag = $(this).closest('.panex-user-tag');
        var wrap = tag.closest('.panex-user-select-wrap');
        tag.remove();
        updateValue(wrap);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.panex-user-select-wrap').length) {
            $('.panex-user-results').hide();
        }
    });

    // ========== Media Uploader ==========
    $(document).on('click', '.panex-upload-image', function(e) {
        e.preventDefault();
        var button = $(this);
        var frame = wp.media({
            title: 'انتخاب تصویر',
            button: { text: 'انتخاب' },
            multiple: false
        });
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            button.siblings('.panex-image-input').val(attachment.id);
            button.siblings('.panex-image-preview').html('<img src="' + attachment.url + '" style="max-width:200px;height:auto;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.08);" />');
            panexToast('تصویر با موفقیت انتخاب شد');
        });
        frame.open();
    });

    $(document).on('click', '.panex-remove-image', function(e) {
        e.preventDefault();
        var button = $(this);
        button.siblings('.panex-image-input').val('');
        button.siblings('.panex-image-preview').empty();
        panexToast('تصویر حذف شد', 'info');
    });

    // ========== Club Tier Repeater ==========
    function panexSyncTiers() {
        var wrap = $('.panex-tiers-wrap');
        if (!wrap.length) return;
        var tiers = [];
        wrap.find('.panex-tiers-body tr').each(function() {
            var min = parseInt($(this).find('.panex-tier-min').val()) || 0;
            var type = $(this).find('.panex-tier-type').val();
            var value = parseFloat($(this).find('.panex-tier-value').val()) || 0;
            if (min > 0 && value > 0) { tiers.push({ min: min, type: type, value: value }); }
        });
        wrap.find('.panex-tiers-json').val(JSON.stringify(tiers));
        panexRenderTierStars(wrap);
    }

    function panexRenderTierStars(wrap) {
        var rows = wrap.find('.panex-tiers-body tr');
        var count = rows.length;
        rows.each(function(i) {
            var stars = '';
            for (var s = 0; s < count; s++) { stars += s <= i ? '★' : '☆'; }
            $(this).find('.panex-tier-stars').html(stars);
            $(this).find('td:first').text(i + 1);
        });
    }

    $(document).on('click', '.panex-tier-add', function() {
        var wrap = $(this).closest('.panex-tiers-wrap');
        var tbody = wrap.find('.panex-tiers-body');
        var count = tbody.find('tr').length;
        var row = $(
            '<tr data-index="' + count + '">' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;text-align:center;font-weight:700;">' + (count + 1) + '</td>' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;"><span class="panex-tier-stars" style="color:#f59e0b;font-size:16px;"></span></td>' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;"><input type="number" class="panex-tier-min small-text" value="10" min="1" style="width:100px;" /></td>' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;"><select class="panex-tier-type"><option value="percent">درصدی</option><option value="fixed_cart">مبلغ ثابت</option></select></td>' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;"><input type="number" class="panex-tier-value small-text" value="5" min="0" step="any" style="width:100px;" /></td>' +
                '<td style="padding:8px 10px;border:1px solid #e2e8f0;text-align:center;"><button type="button" class="button button-small panex-tier-remove" style="color:#ef4444;">✕</button></td>' +
            '</tr>'
        );
        tbody.append(row);
        panexSyncTiers();
        panexToast('رتبه جدید اضافه شد', 'info');
    });

    $(document).on('click', '.panex-tier-remove', function() {
        if ($(this).closest('.panex-tiers-body').find('tr').length <= 1) return;
        $(this).closest('tr').remove();
        panexSyncTiers();
    });

    $(document).on('click', '.panex-tier-sort', function() {
        var wrap = $(this).closest('.panex-tiers-wrap');
        var tbody = wrap.find('.panex-tiers-body');
        var rows = tbody.find('tr').get();
        rows.sort(function(a, b) {
            return (parseInt($(a).find('.panex-tier-min').val()) || 0) - (parseInt($(b).find('.panex-tier-min').val()) || 0);
        });
        $.each(rows, function(i, row) { tbody.append(row); });
        panexSyncTiers();
        panexToast('رتبه‌ها مرتب شدند');
    });

    $(document).on('change', '.panex-tier-min, .panex-tier-type, .panex-tier-value', function() { panexSyncTiers(); });
    panexSyncTiers();

    // ========== Menus Tab AJAX Switching ==========
    $(document).on('click', '.panex-menus-tab', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('.panex-menus-tab').removeClass('active').css({background:'#f9fafb',color:'#6b7280'});
        $(this).addClass('active').css({background:'#4f46e5',color:'#fff'});
        var $content = $('#panex-menus-tab-content');
        $content.html('<div style="padding:40px;text-align:center;color:#9ca3af;"><span style="display:inline-block;width:20px;height:20px;border:2px solid #e5e7eb;border-top-color:#4f46e5;border-radius:50%;animation:spinner 0.6s linear infinite;vertical-align:middle;margin-left:8px;"></span> در حال بارگذاری...</div>');
        $.post(ajaxurl, {
            action: 'panex_load_menus_tab',
            tab: tab,
            _wpnonce: panex_menus_tab_nonce
        }, function(r) {
            if (r.success) {
                $content.html(r.data.html);
                renumberMenuRows();
            } else {
                $content.html('<div class="notice notice-error"><p>خطا در بارگذاری تب.</p></div>');
            }
        });
        if (window.history.replaceState) {
            window.history.replaceState({}, '', '?page=panex-menus&tab=' + tab);
        }
    });

    // ========== Notifications: Toggle All Roles ==========
    $(document).on('click', '.panex-toggle-roles', function() {
        var chips = $(this).closest('.panex-notif-form-group').find('.panex-notif-role-chip');
        var allChecked = chips.length === chips.filter('.checked').length;
        chips.each(function() {
            var cb = $(this).find('.panex-role-cb');
            cb.prop('checked', !allChecked);
            $(this).toggleClass('checked', !allChecked);
        });
    });

    // ========== Notifications Tab AJAX Switching ==========
    $(document).on('click', '.panex-notif-tab', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('.panex-notif-tab').removeClass('active').css({background:'#f9fafb',color:'#6b7280'});
        $(this).addClass('active').css({background:'#4f46e5',color:'#fff'});
        var $content = $('#panex-notif-tab-content');
        $content.html('<div style="padding:40px;text-align:center;color:#9ca3af;"><span style="display:inline-block;width:20px;height:20px;border:2px solid #e5e7eb;border-top-color:#4f46e5;border-radius:50%;animation:spinner 0.6s linear infinite;vertical-align:middle;margin-left:8px;"></span> در حال بارگذاری...</div>');
        $.post(ajaxurl, {
            action: 'panex_load_notifications_tab',
            tab: tab,
            _wpnonce: panex_notif_tab_nonce
        }, function(r) {
            if (r.success) {
                $content.html(r.data.html);
            } else {
                $content.html('<div class="notice notice-error"><p>خطا در بارگذاری تب.</p></div>');
            }
        });
        if (window.history.replaceState) {
            window.history.replaceState({}, '', '?page=panex-notifications&tab=' + tab);
        }
    });

    // ========== Menu Reorder (Sidebar & Mobile) ==========
    $(document).on('click', '.panex-menu-up', function() {
        var row = $(this).closest('.panex-menu-row');
        var prev = row.prev('.panex-menu-row');
        if (prev.length) { row.insertBefore(prev); renumberMenuRows(); }
    });

    $(document).on('click', '.panex-menu-down', function() {
        var row = $(this).closest('.panex-menu-row');
        var next = row.next('.panex-menu-row');
        if (next.length) { row.insertAfter(next); renumberMenuRows(); }
    });

    function renumberMenuRows() {
        $('.panex-sortable-menus').each(function() {
            var rows = $(this).find('.panex-menu-row');
            rows.each(function(i) {
                $(this).find('span:first').text((i + 1) + '.');
                $(this).find('.panex-menu-up').prop('disabled', i === 0);
                $(this).find('.panex-menu-down').prop('disabled', i === rows.length - 1);
            });
        });
    }

    if ($('.panex-sortable-menus').length) { renumberMenuRows(); }

    // ========== Review Management (Toast instead of alert) ==========
    $(document).on('click', '.panex-toggle-review', function() {
        var $btn = $(this);
        var id = $btn.data('id');
        $.post(panexAdmin.ajaxUrl, {
            action: 'panex_approve_review',
            id: id,
            nonce: panexAdmin.nonce
        }, function(res) {
            if (res.success) {
                $btn.text(res.data.label);
                $btn.data('status', res.data.status === '1' ? '1' : '0');
                $btn.closest('tr').find('.panex-reviews-badge')
                    .text(res.data.badge)
                    .attr('class', 'panex-reviews-badge ' + (res.data.status === '1' ? 'approved' : 'pending'));
                panexToast('وضعیت نظر با موفقیت تغییر کرد');
            } else {
                panexToast('خطا در تغییر وضعیت نظر', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.panex-reply-review', function() {
        var id = $(this).data('id');
        var $form = $('#reply-' + id);
        $form.toggle(200);
        if ($form.is(':visible')) $form.find('textarea').focus();
    });

    $(document).on('click', '.panex-send-reply', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var id = parseInt($btn.data('id'));
        if (!id) { panexToast('خطا: شناسه نظر نامعتبر است.', 'error'); return; }
        var $form = $('#reply-' + id);
        var $msg = $form.find('.panex-reply-msg');
        var message = $form.find('textarea').val().trim();
        if (!message) { $msg.html('<span style="color:#dc2626;font-size:12px;">متن پاسخ را وارد کنید.</span>'); return; }
        $btn.prop('disabled', true).text('در حال ارسال...');
        $.post(panexAdmin.ajaxUrl, {
            action: 'panex_reply_review',
            review_id: id,
            message: message,
            nonce: panexAdmin.nonce
        }, function(res) {
            if (res.success) {
                $msg.html('<span style="color:#059669;font-size:12px;">' + res.data.message + '</span>');
                $form.find('textarea').val('');
                panexToast('پاسخ با موفقیت ارسال شد');
                setTimeout(function() { $form.hide(200); $msg.empty(); }, 2000);
            } else {
                $msg.html('<span style="color:#dc2626;font-size:12px;">' + (res.data.message || 'خطا') + '</span>');
                panexToast(res.data.message || 'خطا در ارسال پاسخ', 'error');
            }
            $btn.prop('disabled', false).text('ارسال پاسخ');
        }, 'json');
    });

    $(document).on('click', '.panex-delete-review', function() {
        if (!confirm('آیا از حذف این نظر اطمینان دارید؟')) return;
        var $btn = $(this);
        var id = $btn.data('id');
        $.post(panexAdmin.ajaxUrl, {
            action: 'panex_approve_review',
            id: id,
            delete: 1,
            nonce: panexAdmin.nonce
        }, function(res) {
            if (res.success) {
                $('#review-' + id).fadeOut(300, function() { $(this).remove(); });
                panexToast('نظر با موفقیت حذف شد');
            } else {
                panexToast('خطا در حذف نظر', 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.panex-view-review', function() {
        var content = $(this).data('content');
        // Use a proper modal-like display instead of alert
        var $modal = $(
            '<div class="panex-modal-overlay" style="z-index:999999;">' +
            '<div class="panex-modal-box" style="max-width:500px;">' +
            '<div class="panex-modal-header"><h3>متن نظر</h3>' +
            '<button class="panex-modal-close">&times;</button></div>' +
            '<div class="panex-modal-body"><p style="font-size:14px;line-height:1.8;color:#0f172a;margin:0;">' +
            $('<span>').text(content).html() + '</p></div></div></div>'
        ).appendTo('body').hide().fadeIn(200);
        $modal.find('.panex-modal-close').on('click', function() { $modal.fadeOut(200, function() { $modal.remove(); }); });
        $modal.on('click', function(e) { if (e.target === this) { $modal.fadeOut(200, function() { $modal.remove(); }); } });
        $(document).on('keydown.panex-review', function(e) { if (e.key === 'Escape') { $modal.fadeOut(200, function() { $modal.remove(); }); $(document).off('keydown.panex-review'); } });
    });

    // ========== Settings Saved Toast & Notice Cleanup ==========
    // When settings are saved via options.php, WordPress redirects back with settings-updated=true
    // Show a beautiful toast instead of the default notice
    if (window.location.search.indexOf('settings-updated=true') !== -1) {
        panexToast('تنظیمات ذخیره شد');
        if (window.history.replaceState) {
            var url = window.location.pathname + window.location.search.replace(/[?&]settings-updated=true/, '').replace(/^&/, '?');
            window.history.replaceState({}, '', url);
        }
    }
    // Hide default WordPress updated notices on panex admin pages
    if ($('.panex-admin-wrap').length) {
        $('.updated.notice, .notice-success').filter(function() {
            return $(this).find('p').text().trim().indexOf('ذخیره') !== -1 || $(this).text().trim().indexOf('تنظیمات') !== -1;
        }).hide();
    }

    // ========== Appearance Sub-Tabs ==========
    $(document).on('click', '.panex-subtab-btn', function() {
        var $btn = $(this);
        var $wrap = $btn.closest('.panex-subtab-wrap');
        $wrap.find('.panex-subtab-btn').removeClass('active');
        $btn.addClass('active');
        $wrap.find('.panex-subtab-panel').removeClass('active');
        $wrap.find('#panel-' + $btn.data('subtab')).addClass('active');
    });

    // ========== AJAX Settings Form Submit ==========
    $(document).on('submit', '.panex-admin-wrap form[action$="options.php"]', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('.button-primary');
        var origText = $btn.text();
        $btn.prop('disabled', true).text('در حال ذخیره...');

        $.post(ajaxurl, $form.serialize() + '&action=panex_save_settings', function(r) {
            if (r.success) {
                panexToast(r.data.message || 'تنظیمات ذخیره شد.');
            } else {
                panexToast(r.data.message || 'خطا در ذخیره تنظیمات.', 'error');
            }
            $btn.prop('disabled', false).text(origText);
        }).fail(function() {
            panexToast('خطا در ارتباط با سرور.', 'error');
            $btn.prop('disabled', false).text(origText);
        });
    });

    // ========== AJAX Appearance Reset ==========
    $(document).on('submit', '.panex-appearance-reset form', function(e) {
        e.preventDefault();
        if (!confirm('همه تنظیمات ظاهری به حالت پیشفرض برگردند؟')) return;
        var $form = $(this);
        $form.find('button').prop('disabled', true).text('در حال بازنشانی...');

        $.post(ajaxurl, $form.serialize(), function(r) {
            if (r.success) {
                panexToast(r.data.message || 'تنظیمات بازنشانی شد.');
                var $tabBtn = $('.panex-admin-nav-item[data-tab="appearance"]');
                if ($tabBtn.length) {
                    $tabBtn.trigger('click');
                }
            } else {
                panexToast(r.data.message || 'خطا در بازنشانی.', 'error');
                $form.find('button').prop('disabled', false).text('ریست به حالت پیشفرض');
            }
        }).fail(function() {
            panexToast('خطا در ارتباط با سرور.', 'error');
            $form.find('button').prop('disabled', false).text('ریست به حالت پیشفرض');
        });
    });

});
