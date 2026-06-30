<?php
defined('ABSPATH') || exit;

class Panex_Elementor_Dashboard_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'panex_dashboard';
    }

    public function get_title() {
        return 'Panex - پنل کاربری';
    }

    public function get_icon() {
        return 'eicon-dashboard';
    }

    public function get_categories() {
        return array('panex');
    }

    protected function _register_controls() {
        $this->start_controls_section('content_section', array(
            'label' => 'تنظیمات',
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ));

        $this->add_control('hide_stats', array(
            'label' => 'مخفی کردن آمار',
            'type' => \Elementor\Controls_Manager::SWITCHER,
        ));

        $this->end_controls_section();
    }

    protected function render() {
        echo do_shortcode('[panex_dashboard]');
    }
}
