<?php
/*
Plugin Name: SmartMailer
Description: Napojení WordPressu a WooCommerce na e-mailingovou službu SmartMailer.cz. Kontakty (účty, komentáře, objednávky WooCommerce, Contact Form 7, WPForms) se automaticky přenášejí od okamžiku nastavení pluginu. Plugin je zdarma.
Version: 1.1.4
Requires at least: 5.8
Requires PHP: 7.4
Author: SmartMailer.cz
Author URI: https://smartmailer.cz
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: smartmailer
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

if (PHP_SAPI === 'cli') {
    return;
}

if (!defined('SMARTMAILER_PLUGIN_FILE')) {
    define('SMARTMAILER_PLUGIN_FILE', __FILE__);
}

define('SMARTMAILER_VERSION', '1.1.4');
define('SMARTMAILER_ROOT_DIR', __DIR__);
define('SMARTMAILER_ASSETS_DIR_URL', plugins_url('/assets', __FILE__));

require_once __DIR__ . '/src/SmartMailer.php';

new SmartMailer();

add_action('admin_notices', 'smartmailer_write_notices');
