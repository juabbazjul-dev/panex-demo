<?php defined('ABSPATH') || exit;
$site_url = home_url();
$site_name = get_bloginfo('name');
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        html, body { margin:0; padding:0; min-height:100vh; background:#F1F5F9; overflow-x:hidden; }
    </style>
</head>
<body>
    <div id="root"></div>
    <div style="position:fixed;bottom:16px;right:16px;z-index:9999;">
        <a href="<?php echo esc_url($site_url); ?>" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#fff;color:#1e293b;border-radius:8px;text-decoration:none;font-size:12px;font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,0.08);border:1px solid #e2e8f0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <?php echo esc_html($site_name); ?>
        </a>
    </div>
    <?php wp_footer(); ?>
</body>
</html>
