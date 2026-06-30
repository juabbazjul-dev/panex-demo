<template>
## Goal
Complete Panex plugin with club/loyalty system, wallet, SMS OTP auth, full user dashboard, logout button in panel menus, and functional admin settings for appearance/security/email/SMS.

## Constraints & Preferences
- Use /my-account/ endpoint instead of standalone panel page when WC is active
- panel.css must enqueue on the main my-account page (no WC endpoint set)
- Full-width/full-height panel layout, hide WC navigation, no theme chrome
- Elementor requires `the_content()` in page template
- Date fields must use Shamsi (Persian) calendar with three `<select>` dropdowns
- Admin must be able to configure coupon rules (mode, discount, eligibility, prefix)
- Coupon system: general mode (one shared code or per-user suffix) OR individual mode (unique per user with prefix)
- Coupon management page must only reflect/display coupons created by settings, not allow independent editing
- Notifications must filter by `user_ids` so each user only sees their own
- 4 avatar presets stored in `assets/images/avatars/` (user uploads actual images, code detects extension)
- Wallet payment gateway must appear on checkout for logged-in users
- Wallet deposit orders hidden from normal orders list (meta `_panex_wallet_deposit`)
- Addresses stored as `panex_addresses` user meta array (multiple addresses per user)
- Wallet enable/disable toggle in admin settings + admin transaction view page
- Admin can show/hide/reorder default panel menus from "منوهای پنل" page
- Admin can upload custom logo and change header texts via "تنظیمات ظاهری"
- Admin can configure club coin names, earning rates, tier rewards, and enable/disable review/wallet/purchase coins
- When club disabled: club page shows "به زودی" message, hero card shows "به زودی!"
- Each tier gets its own coupon code (`club-{user_id}-t{idx}`) with independent usage limit
- Using a tier coupon deducts coins equal to the tier's `min` value
- Consumed coupons are deleted and recreated when user reaches the same tier again
- Unauthenticated users on `/my-account/` are redirected to the plugin's auth page
- Auth page renders without theme header/footer, full viewport, with "بازگشت به سایت" button
- Panel page renders without theme header/footer, full viewport, with "بازگشت به سایت" button
- SMS/OTP fields must be simple and flat (no provider-specific toggles); only Mellipayamak needed
- OTP must be sent via pattern when pattern code is configured, fallback to simple text
- OTP login (ورود با کد) must only log in existing users — must NOT auto-create accounts
- Changelog displayed on status page (`admin.php?page=panex-status`) below system info table
- Default menus in "منوهای پنل" page must be reorderable with up/down buttons
- Custom menus must also be reorderable with up/down buttons swapping `menu_order`

## Progress
### Done
- Override my-account main dashboard: `template_include` → `templates/dashboard.php` (has `the_content()`), plus `the_content` filter to replace with Panex render
- Panel CSS enqueue: added `$is_myaccount_dashboard` condition in `class-panex-assets.php`
- Title fixes: `document_title_parts`, `the_title`, `woocommerce_page_title` filters → "پنل کاربری"
- Custom fields in registration form, saved in `handle_register()` and `handle_update()`
- Date fields changed to three Persian `<select>` (سال/ماه/روز) combined as YYYY/MM/DD in PHP
- Panex_WooCommerce instantiation moved to `init` hook so WC class exists
- Coupon settings / creation / management (general + individual modes), eligibility, prefix, suffix
- Coupon management page — read-only view, "هماهنگ‌سازی با تنظیمات" button
- Notification list query filters by `user_ids` column
- 4 avatar presets, preset selection AJAX, `custom_avatar_url`/`custom_avatar_img` filters
- Online user tracking, profile card online/offline badge
- Wallet: tab, deposit via WC order, transaction history, payment gateway, admin page
- Wallet deposit orders excluded from orders list via meta_query
- Wallet helper methods: `credit()`, `debit()`, `get_balance()`, `add_transaction()`
- Club system: admin settings, coin earning (purchase/review/wallet), tier coupons (`club-{id}-t{idx}`), club page with tiers grid, coin deduction on coupon use
- Club redesign: removed lifetime points, `panex_coins` determines tiers, each tier gets independent coupon, consumed coupons deleted+recreated
- Panel menus management: "نمایش منوهای پیش‌فرض" checkboxes + reorder up/down buttons in admin
- Appearance settings: panel logo (image/text), title, subtitle
- Unauthenticated my-account redirect to auth page (template_redirect)
- Auth/panel templates stripped of header/footer — full viewport, "بازگشت به سایت" button
- `Mellipayamak API fixed`: Removed broken Console API, uses `rest.payamak-panel.com` (form-urlencoded, username/password, JSON response) as primary, `api.payamak-panel.com` as legacy fallback
- `OTP DB table eliminated`: OTP stored in WordPress transients (`panex_otp_code_`), no custom table
- `login_by_phone()` fixed: strict login-only, no auto-create accounts
- `Header coins widget removed`: Removed `.pnx-coins-widget` HTML block and unused CSS rule
- `Logout button added`: Appended at end of sidebar nav menu with exit icon and `wp_logout_url()`
- `Guided onboarding tour removed entirely`: All tour JS/CSS/PHP/AJAX handlers and user meta deleted from all files
- `Club review system added`: Admin toggle `panex_club_review_enable`, review submission UI in club page with star rating + textarea, `ajax_submit_review()` handler, product filtering (unreviewed from completed orders), `do_action('comment_post')` fix for coin awarding, JS reload club tab on success
- `General settings dead code fixed`: `panex_hide_admin_bar` now has `show_admin_bar` filter; `panex_use_woocommerce_panel` now checked in `get_panel_url()` and `prepare_my_account_dashboard()`
- `Appearance settings dead code fixed`: 11 login appearance options (`login_bg_color`, `login_container_bg`, `login_container_radius`, `login_btn_color`, `login_btn_text_color`, `login_btn_radius`, `login_field_bg`, `login_field_text_color`, `login_field_border_color`, `login_field_radius`, `login_field_focus_color`) now injected as inline CSS via `inline_auth_styles()` with `!important` overrides
- `Security settings fixed`: `captcha_type` text mode now works (displays random 5-char string, case-insensitive verification); `max_login_attempts` now tracks per-IP via transient with 15-min lockout
- `Email settings fixed`: `email_welcome` sends welcome email via `panex_user_registered` hook; `email_otp` sends OTP via `wp_mail()` when SMS disabled; `email_from` and `email_footer` applied via `wp_mail_from`/`wp_mail` filters
- `Advanced settings dead code fixed`: `custom_css` appended to `inline_panel_styles()` and `inline_auth_styles()`; `custom_js` injected via `wp_add_inline_script()` in both frontend and login enqueue
- `Gradient background field`: `panex_login_bg_gradient` textarea in appearance settings, overrides `login_bg_color` when set; includes "تولید کننده گرادینت" button linking to `https://rizemon.ir/tools/gradient-generator`
- `Changelog page`: New `render_changelog()` method displayed on status page (`admin.php?page=panex-status`) below system info table; covers versions 1.0.0/1.1.0/1.2.0 with feature list
- `Redundant reset button removed`: Duplicate reset-appearance form (no confirm dialog) deleted; only the field-based one (with confirm) remains
- `Club wallet/purchase enable toggles`: `panex_club_wallet_enable` and `panex_club_purchase_enable` checkboxes added; `award_club_points()` checks these before awarding coins (same pattern as `club_review_enable`)
- `Addresses tab in panel`: New "آدرس‌ها" tab with CRUD — users can add/edit/delete multiple addresses stored in `panex_addresses` meta; address cards with label, name, state/city, address, postcode, phone, default flag; billing address card removed from profile tab
- `Menu reordering fixed`: Default menus now rendered as single unified list (all menus, checkboxes to enable/disable, JS up/down reorders DOM → form submit saves `default_menus_order[]` order). Custom menus use number inputs + "ذخیره ترتیب" form POST (no more broken AJAX). Missing `wp_ajax_panex_search_users` hook added. Unused `ajax_swap_menu_order` handler removed.

### In Progress
- (none)

### Blocked
- (none)

## Key Decisions
- `template_include` + `templates/dashboard.php` (with `the_content()`) over `template_redirect` `get_header()/get_footer()` to satisfy Elementor
- Native `<select>` dropdowns for Persian date over CDN datepicker library (reliability)
- Coupon types: "general" vs "individual"; management page is read-only view
- Club redesign: removed lifetime points, `panex_coins` solely determines tiers, each tier gets independent coupon code
- `SMS settings`: provider-specific fields removed in favor of flat generic fields; no JS/CSS visibility toggling
- `Mellipayamak API`: Removed broken Console API, uses `rest.payamak-panel.com` (form-urlencoded, username/password, JSON response) as primary, `api.payamak-panel.com` as legacy fallback
- `OTP storage`: Switched to WordPress transients instead of custom DB table
- `login_by_phone()`: Strict login-only — no auto-registration
- `Tour deleted`: Entire system removed upon user request; may revisit later
- `Review coin awarding`: `do_action('comment_post', ...)` fired manually after `wp_insert_comment()` since `wp_insert_comment()` doesn't fire the hook
- `Login appearance CSS override`: Generated as inline `!important` rules in `inline_auth_styles()` per-option (empty options skipped) to override hardcoded login.css values
- `Addresses stored as panex_addresses meta`: Not WooCommerce billing_* fields; multiple addresses with label, default flag; old billing form removed from profile
- `Menu ordering`: Default menus reorder via form submission (JS reorders DOM → `default_menus_order[]` array order); custom menus reorder via form submission (number inputs → `save_menu_orders` POST handler). No AJAX for menu reordering.
- `Changelog on status page`: Not as a settings tab, displayed below system info table for visibility

## Next Steps
- (none)

## Critical Context
- The my-account page override only applies when no WC endpoint query var is active (main dashboard)
- WP hook order: `init` (Panex_WooCommerce instantiated) → `wp` (priority 99, `prepare_my_account_dashboard`) → `template_include` → `the_content` filter
- `Mellipayamak REST API`: base `https://rest.payamak-panel.com/api/SendSMS/`, form-urlencoded POST with `username`, `password`, `to`, `from`, `text`/`bodyId`; returns JSON `{"Result": recId}` (positive = success); legacy `api.payamak-panel.com` returns plain numeric recId
- `mellipayamak_success($res)` handles: HTTP 200 + any valid JSON → success; JSON with `Result` > 0 → success; plain numeric > 0 → success; HTTP >= 400 or empty → failure
- `OTP transients`: `panex_otp_code_{phone}` = OTP (300s), `panex_otp_sent_{phone}` = cooldown flag (60s), `panex_otp_fails_{phone}_{YmdH}` = fail count (3600s); no DB table needed
- `login_by_phone()` now requires existing `panex_phone` meta — returns error if not found
- Register flow uses `handle_register()` which saves `panex_phone` meta (normalized) — OTP tab is login-only
- Club system must be enabled in admin; defaults to disabled
- `Panex::get_option()` prepends `panex_` to the key
- `hide_admin_bar` / `use_woocommerce_panel` options are now functional (previously dead code)
- 11 login appearance options now generate inline CSS per-option only when set (non-empty), skipping defaults
- Review submission creates comment then manually fires `comment_post` hook so `handle_club_review()` awards coins
- Review submission JS: on success button shows "✓ ثبت شد", after 1.2s club tab reloads via `loadTab('club')`
- `get_menus()` now iterates over `$enabled_defaults` order (respects admin-stored order) instead of hardcoded `$default_menus` order
- Address AJAX handlers: `panex_save_address` (form with nonce+action hidden fields), `panex_delete_address` (index param, nonce from `panex_ajax.nonce`)
- Menu ordering: default menus use JS DOM reorder + form POST; custom menus use number input fields + "ذخیره ترتیب" form POST. Both handled by form submission, no AJAX involved.
- User search AJAX handler (`panex_search_users`) now properly registered via `add_action('wp_ajax_panex_search_users', ...)` — was previously implemented but never hooked.

## Relevant Files
- `includes/class-panex-admin.php`: all settings tabs (coupon, wallet, club, SMS, menus, appearance, security, email, advanced), coupon management page, wallet admin page, club tier editor, SMS settings (flat generic fields), `render_field()` handles all field types including `link` param for textareas, `render_menus_page()` with form-based reordering for default/custom menus (no AJAX), `render_changelog()`, `ajax_search_users()` (now properly hooked), OTP count query fixed, duplicate reset button removed
- `includes/class-panex.php`: coupon creation/logic, club functions (`parse_club_tiers()` public, `check_club_tier()`, `ensure_club_coupon()`), wallet gateway loading, auth page URL, `get_panel_url()` (now respects `use_woocommerce_panel`), `handle_admin_bar()` filter, `award_review_points()` (respects `club_review_enable`), `send_welcome_email()` (respects `email_welcome`), email_from filter, email_footer filter
- `includes/class-panex-dashboard.php`: panel render, header/mobile_overlay, nav_sidebar, profile_card, all tab renders (wallet, club with tiers grid + review submission section, dashboard with stats, addresses), `get_menus()` (iterates `$enabled_defaults` order respecting admin-stored order + logout), `track_activity()`, `get_profile()`, `ajax_load_tab()`, `ajax_submit_review()`, `addresses_page()` (CRUD with form and address cards), `ajax_save_address()`, `ajax_delete_address()`
- `includes/class-panex-woocommerce.php`: my-account override, menu/endpoint setup, wallet deposit/order-complete/refund handlers, club purchase award (`award_club_points()` now checks `club_wallet_enable`/`club_purchase_enable`), auth redirect, `prepare_my_account_dashboard()` (respects `use_woocommerce_panel`)
- `includes/class-panex-wallet-gateway.php`: payment gateway class, credit/debit/balance/transaction helpers
- `includes/class-panex-assets.php`: frontend enqueue conditions, `inline_auth_styles()` (now injects all 11 login appearance CSS overrides + gradient + custom_css), `darken_color()` helper, `inline_custom_script()` for custom_js
- `includes/class-panex-login.php`: auth/registration forms, OTP system (transients-based), `login_by_phone()`, `normalize_phone()`, auth template override, captcha rendering (now supports text mode with case-insensitive comparison), `handle_register()`, `handle_login()` (now has login attempt tracking with IP-based transient lockout), `send_otp()` (now supports email OTP), `verify_otp()` (updated for email OTP test mode), `get_redirect_url()`
- `includes/class-panex-sms.php`: Mellipayamak dual-API, generic credential fields, `send()`, `send_pattern()`
- `includes/class-panex-profile.php`: profile edit, avatar presets UI, `assign_default_avatar()` — billing address card removed (functionality moved to addresses tab)
- `includes/class-panex-activator.php`: default options (club settings include `club_review_enable`/`club_wallet_rate`/`club_purchase_rate`, wallet/SMS settings, etc.)
- `includes/class-panex-notifications.php`: welcome notification
- `assets/js/admin.js`: coupon type toggle, user search with results dropdown, media uploader, club tier repeater, default menu up/down JS reorder (no custom menu AJAX - removed)
- `assets/js/panel.js`: panel JS, star rating interaction, `panex-review-submit` AJAX handler, club tab reload on success, address form show/hide/submit/delete/edit handlers
- `assets/css/panel.css`: wallet/club/header styles, WooCommerce overrides, responsive breakpoints
- `assets/css/login.css`: auth full-viewport, gradient, centered card (values overridden by inline CSS from `inline_auth_styles()`)
- `assets/images/avatars/`: `avatar-1.png` through `avatar-4.png`
- `templates/dashboard.php`: blank full-viewport template with `wp_head()`/`wp_footer()`, "بازگشت به سایت" button
- `templates/auth.php`: blank full-viewport template with `wp_head()`/`wp_footer()`, "بازگشت به سایت" button
</template>
