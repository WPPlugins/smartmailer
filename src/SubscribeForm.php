<?php

defined('ABSPATH') || exit;

// Formular odberu posila prohlizec navstevnika primo na verejny endpoint SmartMaileru (vzor
// SubscriptionFormSnippet v SmartMaileru): bez API tokenu v HTML a bez odeslani pres server webu,
// protoze limity prihlasek pocita SmartMailer podle IP navstevnika.
final class SmartMailer_SubscribeForm
{
    public static function register(): void
    {
        add_shortcode('smartmailer_form', array(__CLASS__, 'render'));
        // Az po nacteni prekladu pluginu (init 10), nazev a popis bloku se prekladaji pri registraci.
        add_action('init', array(__CLASS__, 'registerBlock'), 20);
    }

    public static function registerBlock(): void
    {
        register_block_type(SMARTMAILER_ROOT_DIR . '/blocks/subscribe-form', array(
            'render_callback' => array(__CLASS__, 'renderBlock'),
        ));
    }

    // V administraci SmartMaileru se kopiruje adresa hostovane stranky formulare, UUID je jeji konec.
    public static function uuidFrom(string $value): string
    {
        return 1 === preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $value, $match) ? strtolower($match[0]) : '';
    }

    public static function defaultConsentText(): string
    {
        return __('I agree to receive newsletters and commercial communications by e-mail. I can withdraw my consent at any time using the link in every e-mail.', 'smartmailer');
    }

    public static function renderBlock(): string
    {
        $form = self::render();
        return '' === $form ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $form . '</div>';
    }

    public static function render(): string
    {
        $uuid = self::uuidFrom((string) get_option('smartmailer_form_uuid', ''));
        if ('' === $uuid) {
            if (!current_user_can('manage_options')) {
                return '';
            }
            return '<p class="smartmailer-form__notice"><a href="' . esc_url(admin_url('admin.php?page=smartmailer-form-settings')) . '">' . esc_html__('SmartMailer: set up the subscription form', 'smartmailer') . '</a></p>';
        }

        // SmartMailer vyzaduje souhlas u kazdeho zapnuteho formulare a u kontaktu uklada sve zneni.
        $consent = trim((string) get_option('smartmailer_form_consent', ''));
        $action = rtrim((string) apply_filters('smartmailer_api_base_url', 'https://smartmailer.cz'), '/') . '/subscribe/' . $uuid;
        $id = wp_unique_id('smartmailer-email-');

        return '<form class="smartmailer-form" action="' . esc_url($action) . '" method="post" accept-charset="UTF-8">'
            . '<p class="smartmailer-form__row"><label for="' . esc_attr($id) . '">' . esc_html__('E-mail', 'smartmailer') . '</label><br />'
            . '<input type="email" id="' . esc_attr($id) . '" name="email" required autocomplete="email" /></p>'
            . '<p><label class="smartmailer-form__consent"><input type="checkbox" name="consent" value="1" required /> '
            . esc_html('' !== $consent ? $consent : self::defaultConsentText()) . '</label></p>'
            . '<div style="position:absolute;left:-10000px;" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off" value="" /></div>'
            . '<p><button type="submit" class="smartmailer-form__submit">' . esc_html__('Subscribe', 'smartmailer') . '</button></p>'
            . '</form>';
    }
}

SmartMailer_SubscribeForm::register();
