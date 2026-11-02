<?php

defined('ABSPATH') || exit;

require_once SMARTMAILER_ROOT_DIR . '/src/SmartMailerFunctions.php';

add_action('user_register', function ($user_id) {
    if (!get_option('smartmailer_int_wordpress', false)) {
        return;
    }
    $user = get_user_by('ID', $user_id);
    if ($user instanceof WP_User) {
        $data = apply_filters('smartmailer_user_fields', SmartMailerFunctions::getWPUserFields());
        foreach ($data as $key => $field) {
            $data[$key]['value'] = $user->get($field['key']);
        }
        SmartMailerFunctions::sendToSmartMailer($data, '1' === get_user_meta($user_id, SmartMailer_Tracking::CONSENT_META, true));
    }
}, 10, 1);

add_action('comment_post', function ($comment_id, $approved) {
    if ('spam' === $approved || 'trash' === $approved || !get_option('smartmailer_int_wordpress', false)) {
        return;
    }
    $comment = get_comment($comment_id);
    if ($comment instanceof WP_Comment) {
        $name = explode(' ', $comment->comment_author);
        SmartMailerFunctions::sendToSmartMailer(array(
            'FNAME' => array('value' => $name[0]),
            'LNAME' => array('value' => $name[1] ?? null),
            'EMAIL' => array('value' => $comment->comment_author_email),
        ));
    }
}, 10, 2);

function smartmailer_sync_order($order_id): void
{
    if (!get_option('smartmailer_int_woocommerce', false)) {
        return;
    }
    $order = wc_get_order($order_id);
    if (!$order || $order->get_meta('_smartmailer_contact_sent')) {
        return;
    }
    $billing = $order->get_base_data()['billing'];
    $data = apply_filters('smartmailer_wc_fields', SmartMailerFunctions::getWCFields());
    foreach ($data as $key => $field) {
        if (array_key_exists($field['key'], $billing)) {
            $data[$key]['value'] = $billing[$field['key']];
        }
    }
    if (SmartMailerFunctions::sendToSmartMailer($data, '1' === $order->get_meta(SmartMailer_Tracking::CONSENT_META))) {
        $order->update_meta_data('_smartmailer_contact_sent', '1');
        $order->save();
    }
}

add_action('woocommerce_new_order', 'smartmailer_sync_order', 20, 1);
add_action('woocommerce_checkout_order_processed', 'smartmailer_sync_order', 20, 1);

add_filter('wpcf7_before_send_mail', function ($form, $abort, $submission) {
    if (!get_option('smartmailer_int_contactform7', false)) {
        return $form;
    }
    $data = apply_filters('smartmailer_cf7_fields', SmartMailerFunctions::getCF7Fields((int) $form->id()));
    $posted = $submission->get_posted_data();
    $normalized = array();
    foreach ($posted as $key => $value) {
        $normalized[str_ireplace('-', '', sanitize_title($key))] = $value;
    }
    foreach ($data as $key => $field) {
        $value = $posted[$field['key']] ?? $normalized[str_ireplace('-', '', sanitize_title($field['key']))] ?? null;
        if (null !== $value) {
            $data[$key]['value'] = $value;
        }
    }
    SmartMailerFunctions::sendToSmartMailer($data, SmartMailer_Tracking::consented($data['CONSENT']['value'] ?? null));
    return $form;
}, 10, 3);

add_action('wpforms_process_complete', function ($fields, $entry, $form, $entry_id) {
    if (!get_option('smartmailer_int_wpforms', false)) {
        return;
    }
    $data = apply_filters('smartmailer_wpforms_fields', SmartMailerFunctions::getWPFormsFields((int) $form['id']));
    $posted = array();
    foreach ($fields as $field) {
        $posted[str_ireplace('-', '', sanitize_title($field['name']))] = $field['value'];
    }
    $result = array();
    foreach ($data as $key => $field) {
        $normalized = str_ireplace('-', '', sanitize_title($field['key']));
        if (array_key_exists($normalized, $posted)) {
            $result[$key] = array('key' => $field['key'], 'value' => $posted[$normalized]);
        }
    }
    SmartMailerFunctions::sendToSmartMailer($result, SmartMailer_Tracking::consented($result['CONSENT']['value'] ?? null));
}, 10, 4);
