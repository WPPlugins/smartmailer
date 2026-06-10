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
