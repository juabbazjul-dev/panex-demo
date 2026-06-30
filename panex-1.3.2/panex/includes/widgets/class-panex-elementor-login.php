<?php
defined('ABSPATH') || exit;

class Panex_Elementor_Login_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'panex_login';
    }

    public function get_title() {
        return 'Panex - فرم ورود';
    }

    public function get_icon() {
        return 'eicon-lock';
    }

    public function get_categories() {
        return array('panex');
    }

    protected function _register_controls() {
        $this->start_controls_section('content_section', array(
            'label' => 'تنظیمات',
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ));

        $this->add_control('show_register_link', array(
            'label' => 'نمایش لینک ثبت نام',
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
        ));

        $this->end_controls_section();
    }

    protected function render() {
        echo do_shortcode('[panex_login_form]');
    }
}
