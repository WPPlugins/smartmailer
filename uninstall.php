<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('smartmailer_api_token');
delete_option('smartmailer_subscribe_uuid');
delete_option('smartmailer_unsubscribe_uuid');
delete_option('smartmailer_int_wordpress');
delete_option('smartmailer_int_woocommerce');
delete_option('smartmailer_int_contactform7');
delete_option('smartmailer_int_wpforms');
delete_option('smartmailer_version');
wp_clear_scheduled_hook('smartmailer_conversions');
foreach (array('consent_only', 'consent_review', 'conversion_states', 'cookie_days', 'first_conversion', 'conversion_key', 'cron_token', 'form_uuid', 'form_consent') as $key) {
    delete_option('smartmailer_' . $key);
}

global $wpdb;
$mapping_options = $wpdb->get_col($wpdb->prepare(
    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
    $wpdb->esc_like('smartmailer_cf7_') . '%',
    $wpdb->esc_like('smartmailer_wpforms_') . '%'
));
foreach ($mapping_options as $option_name) {
    if (preg_match('/\Asmartmailer_(?:cf7|wpforms)_[0-9]+\z/', $option_name)) {
        delete_option($option_name);
    }
}
