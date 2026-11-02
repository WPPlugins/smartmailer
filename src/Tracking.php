<?php

defined('ABSPATH') || exit;

final class SmartMailer_Tracking
{
    const COOKIE = 'id_smartmailer';
    const CAMPAIGN_META = '_smartmailer_campaign_uuid';
    const SENT_META = '_smartmailer_conversion_sent';
    const CONSENT_META = '_smartmailer_marketing_consent';

    public static function register(): void
    {
        add_action('init', array(__CLASS__, 'initialize'), 5);
        add_filter('woocommerce_order_data_store_cpt_get_orders_query', array(__CLASS__, 'legacyOrderQuery'), 10, 2);
        add_action('template_redirect', array(__CLASS__, 'capture'));
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'checkoutOrder'), 10, 2);
        add_action('woocommerce_store_api_checkout_order_processed', array(__CLASS__, 'blockOrder'));
        add_action('woocommerce_init', array(__CLASS__, 'blockField'));
        add_action('smartmailer_conversions', array(__CLASS__, 'run'));
        add_action('admin_post_smartmailer_cron', array(__CLASS__, 'cron'));
        add_action('admin_post_nopriv_smartmailer_cron', array(__CLASS__, 'cron'));
        add_action('register_form', array(__CLASS__, 'consentField'));
        add_action('woocommerce_register_form', array(__CLASS__, 'consentField'));
        add_action('woocommerce_review_order_before_submit', array(__CLASS__, 'consentField'));
        add_action('user_register', array(__CLASS__, 'saveUserConsent'), 5);
        add_action('woocommerce_created_customer', array(__CLASS__, 'saveUserConsent'), 5);
    }

    public static function initialize(): void
    {
        if (false === get_option('smartmailer_consent_only', false)) {
            $existing = false !== get_option('smartmailer_version', false)
                || false !== get_option('smartmailer_api_token', false)
                || false !== get_option('smartmailer_int_wordpress', false);
            add_option('smartmailer_consent_only', $existing ? '0' : '1', '', false);
            add_option('smartmailer_consent_review', $existing ? '1' : '0', '', false);
        }
        add_option('smartmailer_conversion_states', array('processing', 'completed'), '', false);
        add_option('smartmailer_cookie_days', 365, '', false);
        add_option('smartmailer_first_conversion', '0', '', false);
        self::key();
        if (!get_option('smartmailer_cron_token', '')) {
            add_option('smartmailer_cron_token', bin2hex(random_bytes(32)), '', false);
        }
        if (!wp_next_scheduled('smartmailer_conversions')) {
            wp_schedule_event(time() + 300, 'hourly', 'smartmailer_conversions');
        }
    }

    public static function key(): string
    {
        $key = (string) get_option('smartmailer_conversion_key', '');
        if ('' === $key) {
            add_option('smartmailer_conversion_key', bin2hex(random_bytes(32)), '', false);
            $key = (string) get_option('smartmailer_conversion_key', '');
        }
        return $key;
    }

    public static function enabled(): bool
    {
        return (bool) get_option('smartmailer_int_woocommerce', false)
            && '' !== trim((string) get_option('smartmailer_api_token', ''))
            && function_exists('wc_get_orders');
    }

    public static function validUuid($uuid): bool
    {
        return is_string($uuid) && 1 === preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $uuid);
    }

    private static function marketingAllowed(): bool
    {
        return !function_exists('wp_has_consent') || wp_has_consent('marketing');
    }

    private static function cookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, array(
            'expires' => $expires,
            'path' => '/',
            'secure' => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ));
        if ('' === $value) {
            unset($_COOKIE[self::COOKIE]);
        } else {
            $_COOKIE[self::COOKIE] = $value;
        }
    }

    public static function capture(): void
    {
        if (!self::enabled() || !self::marketingAllowed()) {
            return;
        }
        $uuid = isset($_GET['id_smartmailer']) ? wp_unslash($_GET['id_smartmailer']) : '';
        if (self::validUuid($uuid)) {
            self::cookie(strtolower($uuid), time() + max(1, (int) get_option('smartmailer_cookie_days', 365)) * DAY_IN_SECONDS);
        }
    }

    public static function attribute($order): void
    {
        if (!self::enabled() || !self::marketingAllowed()) {
            return;
        }
        $uuid = $_COOKIE[self::COOKIE] ?? '';
        if (self::validUuid($uuid) && !$order->get_meta(self::CAMPAIGN_META)) {
            $order->update_meta_data(self::CAMPAIGN_META, strtolower($uuid));
            if (get_option('smartmailer_first_conversion', false)) {
                self::cookie('', time() - DAY_IN_SECONDS);
            }
        }
    }

    public static function checkoutOrder($order, $data): void
    {
        $order->update_meta_data(self::CONSENT_META, self::postedConsent() ? '1' : '0');
        self::attribute($order);
    }

    public static function blockOrder($order): void
    {
        $order->update_meta_data(self::CONSENT_META, self::consented($order->get_meta('_wc_other/smartmailer/marketing-consent')) ? '1' : '0');
        self::attribute($order);
        $order->save();
        smartmailer_sync_order($order->get_id());
    }

    public static function blockField(): void
    {
        if (get_option('smartmailer_int_woocommerce', false) && function_exists('woocommerce_register_additional_checkout_field')) {
            woocommerce_register_additional_checkout_field(array(
                'id' => 'smartmailer/marketing-consent',
                'label' => __('I agree to receive marketing e-mails.', 'smartmailer'),
                'location' => 'order',
                'type' => 'checkbox',
                'required' => false,
            ));
        }
    }

    public static function consentField(): void
    {
        if (!get_option('smartmailer_int_wordpress', false) && !get_option('smartmailer_int_woocommerce', false)) {
            return;
        }
        echo '<p class="form-row"><label><input type="checkbox" name="smartmailer_marketing_consent" value="1" /> ';
        echo esc_html__('I agree to receive marketing e-mails.', 'smartmailer');
        echo '</label></p>';
    }

    public static function postedConsent(): bool
    {
        // Registration and checkout requests are validated by their platform handlers.
        return isset($_POST['smartmailer_marketing_consent']) && '1' === $_POST['smartmailer_marketing_consent'];
    }

    public static function saveUserConsent($id): void
    {
        update_user_meta($id, self::CONSENT_META, self::postedConsent() ? '1' : '0');
    }

    public static function consented($value): bool
    {
        if (is_array($value)) {
            return count(array_filter($value, array(__CLASS__, 'consented'))) > 0;
        }
        return is_scalar($value) && !in_array(strtolower(trim((string) $value)), array('', '0', 'false', 'no', 'off'), true);
    }

    public static function run(): int
    {
        if (!self::enabled()) {
            return 0;
        }
        $states = (array) get_option('smartmailer_conversion_states', array('processing', 'completed'));
        if (!$states) {
            return 0;
        }
        $api = new SmartMailer_Api((string) get_option('smartmailer_api_token', ''));
        $query = array(
            'status' => $states,
            'date_modified' => '>=' . (time() - 30 * DAY_IN_SECONDS),
            'meta_query' => self::pendingMetaQuery(),
            'orderby' => 'ID',
            'order' => 'ASC',
        );
        $order_ids = wc_get_orders(array_merge($query, array('return' => 'ids', 'limit' => -1)));
        $sent = 0;
        foreach (array_chunk($order_ids, 500) as $batch) {
            $groups = array();
            foreach ($batch as $order_id) {
                $order = wc_get_order($order_id);
                if (!$order) {
                    continue;
                }
                $uuid = $order->get_meta(self::CAMPAIGN_META);
                if (self::validUuid($uuid) && !$order->get_meta(self::SENT_META)) {
                    $groups[$uuid][] = $order;
                }
            }
            foreach ($groups as $uuid => $campaign_orders) {
                $sent += self::send($api, $uuid, $campaign_orders);
            }
            unset($groups, $campaign_orders, $order);
        }
        return $sent;
    }

    private static function pendingMetaQuery(): array
    {
        return array(
            array('key' => self::CAMPAIGN_META, 'compare' => 'EXISTS'),
            array('key' => self::SENT_META, 'compare' => 'NOT EXISTS'),
        );
    }

    public static function legacyOrderQuery(array $query, array $vars): array
    {
        // The legacy datastore drops meta_query; forward only this plugin's exact filter.
        if (isset($vars['meta_query']) && $vars['meta_query'] === self::pendingMetaQuery()) {
            $query['meta_query'][] = $vars['meta_query'];
        }
        return $query;
    }

    public static function conversionId($id): string
    {
        return hash_hmac('sha256', 'konverze|' . $id, self::key());
    }

    private static function send(SmartMailer_Api $api, string $uuid, array $orders): int
    {
        $ids = array();
        foreach ($orders as $order) {
            $ids[] = self::conversionId($order->get_id());
        }
        $response = $api->insertConversions($uuid, $ids);
        $body = json_decode($response['body'], true);
        if ($response['http_code'] < 200 || $response['http_code'] >= 300 || (is_array($body) && ($body['status'] ?? '') === 'error')) {
            return 0;
        }
        foreach ($orders as $order) {
            $order->update_meta_data(self::SENT_META, '1');
            $order->save();
        }
        return count($orders);
    }

    public static function cron(): void
    {
        $expected = (string) get_option('smartmailer_cron_token', '');
        $token = $_GET['token'] ?? '';
        if ('' === $expected || !is_string($token) || !hash_equals($expected, $token)) {
            wp_die('Forbidden', '', array('response' => 403));
        }
        nocache_headers();
        wp_send_json_success(array('conversions' => self::run()));
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('smartmailer_conversions');
    }
}

SmartMailer_Tracking::register();
