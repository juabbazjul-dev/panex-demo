<?php
defined('ABSPATH') || exit;

class Panex_Elementor_Profile_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'panex_profile';
    }

    public function get_title() {
        return 'Panex - ویرایش پروفایل';
    }

    public function get_icon() {
        return 'eicon-editor-code';
    }

    public function get_categories() {
        return array('panex');
    }

    protected function _register_controls() {
        $this->start_controls_section('content_section', array(
            'label' => 'تنظیمات',
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ));

        $this->add_control('show_password', array(
            'label' => 'نمایش بخش تغییر رمز',
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
        ));

        $this->end_controls_section();
    }

    protected function render() {
        echo do_shortcode('[panex_edit_profile]');
    }
}
