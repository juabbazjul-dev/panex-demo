<?php
/**
 * Plugin Name:       پَنِکس - پنل کاربری حرفه‌ای
 * Plugin URI:        https://rizemon.ir
 * Description:       پیشرفته‌ترین افزونه پنل کاربری، ورود و عضویت وردپرس ساخته شده توسط تیم ریزمون
 * Version:           1.3.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            تیم ریزمون
 * Author URI:        https://rizemon.ir
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       panex
 * Domain Path:       /languages
 */

defined('ABSPATH') || exit;

define('PANEX_VERSION', '1.3.2');
define('PANEX_FILE', __FILE__);
define('PANEX_PATH', plugin_dir_path(__FILE__));
define('PANEX_URL', plugin_dir_url(__FILE__));
define('PANEX_ASSETS', PANEX_URL . 'assets/');
define('PANEX_INCLUDES', PANEX_PATH . 'includes/');

// --------------------------------------------------------------------------------------------------- Start RTL License
$rtlLicenseClassName  = 'RTL_License_0508ec26f612f143';
$rtlLicenseFilePath   = __DIR__ . DIRECTORY_SEPARATOR . $rtlLicenseClassName . '.php';
$rtlLicenseFileHash   = @sha1_file($rtlLicenseFilePath);

if ( $rtlLicenseFileHash === 'df45e085e3f7ddc53f09f32cbc51164da9e3e9ed' && file_exists($rtlLicenseFilePath) ) {
	require_once $rtlLicenseFilePath;

	if ( class_exists($rtlLicenseClassName) && method_exists($rtlLicenseClassName, 'isActive') ) {
		$rtlLicenseClass = new $rtlLicenseClassName();

		if ( $rtlLicenseClass->{'isActive'}() === true ) {
			// Product is Active Now, Enable Pro Features
		}
	}
}
// ----------------------------------------------------------------------------------------------------- End RTL License

register_activation_hook(__FILE__, 'panex_activate');
register_deactivation_hook(__FILE__, 'panex_deactivate');

function panex_activate() {
    require_once PANEX_INCLUDES . 'class-panex-activator.php';
    Panex_Activator::activate();
}

function panex_deactivate() {
    require_once PANEX_INCLUDES . 'class-panex-deactivator.php';
    Panex_Deactivator::deactivate();
}

require_once PANEX_INCLUDES . 'class-panex.php';

function panex() {
    return Panex::get_instance();
}

panex();
