<?php
defined('ABSPATH') || exit;

$site_url = home_url();
$site_name = get_bloginfo('name');
$theme = \Panex::get_option('login_theme', 'light');
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
    <style>
        html, body { margin:0; padding:0; min-height:100vh; width:100%; }
    </style>
</head>
<body>
    <?php while (have_posts()) { the_post(); the_content(); } ?>
    <div class="pnx-back-link-wrapper pnx-auth-<?php echo $theme; ?>" style="position:fixed;bottom:20px;right:20px;z-index:9999;">
        <a href="<?php echo esc_url($site_url); ?>" class="pnx-back-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <?php echo esc_html($site_name); ?>
        </a>
    </div>
    <?php wp_footer(); ?>
</body>
</html>
