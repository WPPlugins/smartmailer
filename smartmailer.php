<?php
/*
Plugin Name: SmartMailer
Plugin URI: https://woomoduly.cz/produkt/smartmailer/
Description: Connects WordPress and WooCommerce to the SmartMailer.cz e-mailing service. Contacts (accounts, comments, WooCommerce orders, Contact Form 7, WPForms) are transferred automatically from the moment the plugin is set up. The plugin is free.
Version: 1.1.7
Requires at least: 6.2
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

define('SMARTMAILER_VERSION', '1.1.7');
define('SMARTMAILER_ROOT_DIR', __DIR__);
define('SMARTMAILER_ASSETS_DIR_URL', plugins_url('/assets', __FILE__));

require_once __DIR__ . '/src/SmartMailer.php';

new SmartMailer();

add_action( 'init', function () {
    load_plugin_textdomain( 'smartmailer', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

add_action('admin_notices', 'smartmailer_write_notices');
