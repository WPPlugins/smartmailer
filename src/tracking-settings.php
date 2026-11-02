<?php

defined('ABSPATH') || exit;

function smartmailer_tracking_settings(): void
{
    ?>
    <div class="row mb-3"><div class="col-12">
        <h2 class="h4"><?php esc_html_e('Consent and campaign conversions', 'smartmailer'); ?></h2>
        <p><label><input type="checkbox" name="consentOnly" <?php checked((bool) get_option('smartmailer_consent_only', true)); ?> /> <?php esc_html_e('Send only contacts with marketing consent', 'smartmailer'); ?></label></p>
        <?php if (get_option('smartmailer_consent_review', false)) : ?>
            <p class="notice notice-warning"><?php esc_html_e('After updating, the existing contact transfer remains unchanged. Consider enabling marketing consent before saving.', 'smartmailer'); ?></p>
        <?php endif; ?>
        <p><?php esc_html_e('Comments without consent are skipped. In Contact Form 7 and WPForms, map the marketing checkbox to CONSENT.', 'smartmailer'); ?></p>
        <p><label for="smartmailer-cookie-days"><?php esc_html_e('Campaign cookie lifetime (days)', 'smartmailer'); ?></label> <input id="smartmailer-cookie-days" type="number" name="cookieDays" min="1" max="3650" value="<?php echo (int) get_option('smartmailer_cookie_days', 365); ?>" /></p>
        <p><label><input type="checkbox" name="firstConversion" <?php checked((bool) get_option('smartmailer_first_conversion', false)); ?> /> <?php esc_html_e('Attribute only the first order after a campaign click', 'smartmailer'); ?></label></p>
        <?php if (function_exists('wc_get_order_statuses')) : ?>
            <fieldset><legend class="h6"><?php esc_html_e('Order statuses for sending conversions', 'smartmailer'); ?></legend>
            <?php foreach (wc_get_order_statuses() as $status => $label) : ?>
                <?php $status = preg_replace('/^wc-/', '', $status); ?>
                <label class="me-3"><input type="checkbox" name="conversionStates[]" value="<?php echo esc_attr($status); ?>" <?php checked(in_array($status, (array) get_option('smartmailer_conversion_states', array('processing', 'completed')), true)); ?> /> <?php echo esc_html($label); ?></label>
            <?php endforeach; ?>
            </fieldset>
        <?php endif; ?>
        <p class="mt-3"><?php esc_html_e('Conversions run hourly through WP-Cron. You can also call this protected cron URL:', 'smartmailer'); ?><br /><code><?php echo esc_url(add_query_arg(array('action' => 'smartmailer_cron', 'token' => get_option('smartmailer_cron_token', '')), admin_url('admin-post.php'))); ?></code></p>
    </div></div>
    <?php
}
