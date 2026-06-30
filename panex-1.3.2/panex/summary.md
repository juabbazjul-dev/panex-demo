# Summary

## Files
- `class-panex-dashboard.php` — Dashboard pages (club, addresses, reviews, orders)
- `class-panex-admin.php` — Admin menu, settings, review management
- `class-panex.php` — Main plugin class (AJAX handlers, coin rewards)
- `panel.js` — Frontend JS (dashboard tabs, review submission, address CRUD)
- `admin.js` — Admin JS (review approve/unapprove/delete/reply)
- `style.css` — Panel CSS (dark mode, responsive)
- `admin.css` — Admin styles
- `class-panex-activator.php` — DB table creation

## Changes Made

### Global
- PHP 8.2+ compatibility, HPOS support.

### Admin Review Management (`class-panex-admin.php`)
- Submenu "نظرات" under پَنِکس.
- Review table: responsive wrap (`overflow-x:auto`, `clear:both`), compact widths.
- Status filter: all / pending / approved / spam.
- Actions: toggle approve, delete, reply (AJAX).

#### Reply Fixes
- `ajax_reply_review`: `comment_type => ''` explicitly set, `comment_parent => $review_id`.
- Admin query: `comment_parent => 0` so replies don't appear as separate reviews.
- Debugging: response now shows `comment_parent` and `comment_type` in success message.

#### Layout Fix
- `.panex-reviews-table-wrap` has `clear:both` to prevent `.subsubsub` from overlapping.
- Responsive: hide email column on mobile.

### Dashboard Reviews (`class-panex-dashboard.php`)
- `reviews_page()`: lists user's reviews + replies (no type filter, `status => approve`).
- Review submission for purchased products.
- Dark mode via CSS variables.
- Fixed `$replies` initialization before product check.

### Admin JS (`admin.js`)
- Reply handler: sends `review_id`, `message`, `nonce` to `panex_reply_review`.

### Panel CSS (`style.css`)
- Light/dark mode variables, responsive sections.
