<?php
defined('ABSPATH') || exit;

if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$site_url = home_url();
$site_name = get_bloginfo('name');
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
    <?php wp_footer(); ?>
</body>
</html>
