<?php
defined('ABSPATH') || exit;

class Panex_Deactivator {

    public static function deactivate() {
        flush_rewrite_rules();
    }
}
