<?php
defined('ABSPATH') || exit;

class Panex_Elementor {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action('elementor/widgets/register', array($this, 'register_widgets'));
        add_action('elementor/elements/categories_registered', array($this, 'register_category'));
    }

    public function register_category($elements_manager) {
        $elements_manager->add_category('panex', array(
            'title' => 'Panex',
            'icon' => 'fa fa-user',
        ));
    }

    public function register_widgets($widgets_manager) {
        require_once PANEX_INCLUDES . 'widgets/class-panex-elementor-login.php';
        require_once PANEX_INCLUDES . 'widgets/class-panex-elementor-dashboard.php';
        require_once PANEX_INCLUDES . 'widgets/class-panex-elementor-profile.php';

        $widgets_manager->register(new Panex_Elementor_Login_Widget());
        $widgets_manager->register(new Panex_Elementor_Dashboard_Widget());
        $widgets_manager->register(new Panex_Elementor_Profile_Widget());
    }
}

if (did_action('elementor/loaded')) {
    Panex_Elementor::get_instance();
}
